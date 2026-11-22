<?php

namespace App\Actions\Checkout;

use App\Actions\Cart\CartAccessGuard;
use App\Enums\OrderStatus;
use App\Exceptions\OutOfStockException;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateOrderAction
{
    /**
     * @return Collection<int, Order>
     */
    public function __invoke(User $user): Collection
    {
        $cart = (new CartAccessGuard)($user);

        if (! $cart) {
            abort(422, __('Keranjang belum ada yang dipesan.'));
        }

        $cartItems = $cart->items()->with('product')->get();

        if ($cartItems->isEmpty()) {
            abort(422, __('Keranjang belum ada yang dipesan.'));
        }

        $key = "checkout:{$user->id}";

        $rateLimiter = app(RateLimiter::class);
        $rateLimiter->hit($key, 600);

        if ($rateLimiter->tooManyAttempts($key, 10)) {
            abort(429);
        }

        return DB::transaction(function () use ($user, $cart, $cartItems) {
            $orders = new Collection;

            foreach ($cartItems->groupBy(fn (CartItem $item) => $item->product->vendor_id) as $vendorId => $items) {
                $lockedProducts = [];

                foreach ($items as $item) {
                    $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);

                    if ($product->stock < $item->quantity) {
                        throw new OutOfStockException(
                            __('Stok untuk :name tidak mencukupi (tersedia: :available).', [
                                'name' => $product->name,
                                'available' => $product->stock,
                            ])
                        );
                    }

                    $lockedProducts[$product->id] = $product;
                }

                $order = $this->createOrder($user, (int) $vendorId);

                foreach ($items as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'price' => $lockedProducts[$item->product_id]->price,
                    ]);
                }

                $order->update(['total_amount' => $order->totalAmount()]);

                $orders->push($order);
            }

            $cart->items()->delete();

            return $orders;
        });
    }

    protected function createOrder(User $user, int $vendorId): Order
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $max = Order::query()
                ->where('seller_id', $vendorId)
                ->whereNotNull('queue_number')
                ->pluck('queue_number')
                ->map(fn (?string $queueNumber) => $queueNumber !== null ? (int) Str::after($queueNumber, 'A') : 0)
                ->max() ?? 0;

            $candidate = 'A'.str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);

            try {
                // The (seller_id, queue_number) unique constraint guarantees no
                // collisions; the retry loop covers a concurrent checkout that
                // reserves the same number first.
                return Order::create([
                    'user_id' => $user->id,
                    'seller_id' => $vendorId,
                    'queue_number' => $candidate,
                    'status' => OrderStatus::Pending,
                    'total_amount' => 0,
                ]);
            } catch (QueryException $e) {
                if ($attempt === 19) {
                    throw $e;
                }
            }
        }

        // Unreachable, but PHP needs a return on every path.
        abort(500, __('Gagal membuat pesanan.'));
    }
}
