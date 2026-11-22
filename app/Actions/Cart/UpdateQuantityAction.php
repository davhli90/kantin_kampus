<?php

namespace App\Actions\Cart;

use App\Exceptions\OutOfStockException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;

class UpdateQuantityAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, int $productId, int $quantity): CartItem
    {
        $cart = $user->carts()->firstOrFail();

        $this->authorizeForUser($user, 'view', $cart);

        return DB::transaction(function () use ($user, $cart, $productId, $quantity) {
            $item = $cart->items()->where('product_id', $productId)->firstOrFail();

            $this->authorizeForUser($user, 'update', $item);

            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            if ($product->stock < $quantity) {
                throw new OutOfStockException(
                    __('Stok untuk :name tidak mencukupi (tersedia: :available).', [
                        'name' => $product->name,
                        'available' => $product->stock,
                    ])
                );
            }

            $item->fill([
                'quantity' => $quantity,
                'price' => (float) $product->price,
            ])->save();

            return $item;
        });
    }
}
