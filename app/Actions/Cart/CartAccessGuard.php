<?php

namespace App\Actions\Cart;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class CartAccessGuard
{
    use AuthorizesRequests;

    public function __invoke(User $user): ?Cart
    {
        $cart = $user->carts()->first();

        if (! $cart) {
            return null;
        }

        $this->authorizeForUser($user, 'view', $cart);

        return $cart;
    }
}
