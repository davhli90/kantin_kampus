<?php

namespace App\Actions\Cart;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class RemoveItemAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, int $productId): void
    {
        $cart = $user->carts()->firstOrFail();

        $this->authorizeForUser($user, 'view', $cart);

        $item = $cart->items()->where('product_id', $productId)->firstOrFail();

        $this->authorizeForUser($user, 'delete', $item);

        $item->delete();
    }
}
