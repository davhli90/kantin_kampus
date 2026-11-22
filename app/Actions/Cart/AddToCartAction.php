<?php

namespace App\Actions\Cart;

use App\Exceptions\OutOfStockException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;

class AddToCartAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, int $productId, int $quantity = 1): CartItem
    {
        $product = Product::query()->findOrFail($productId);

        $this->authorizeForUser($user, 'addToCart', $product);

        return DB::transaction(function () use ($user, $product, $quantity) {
            $cart = $user->carts()->firstOrCreate(['user_id' => $user->id]);

            $locked = Product::query()->lockForUpdate()->find($product->id);

            $existing = $cart->items()->where('product_id', $product->id)->first();
            $total = $existing ? $existing->quantity + $quantity : $quantity;

            if ($locked->stock < $total) {
                throw new OutOfStockException(
                    __('Stok untuk :name tidak mencukupi (tersedia: :available).', [
                        'name' => $product->name,
                        'available' => $locked->stock,
                    ])
                );
            }

            return $cart->items()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'quantity' => $total,
                    'price' => $locked->price,
                ],
            );
        });
    }
}
