<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function addToCart(User $user, Product $product): bool
    {
        return $user->isMahasiswa();
    }

    public function create(User $user): bool
    {
        return $user->isVendor();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isVendor() && $product->vendor_id === $user->id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isVendor() && $product->vendor_id === $user->id;
    }

    public function adjustStock(User $user, Product $product): bool
    {
        return $user->isVendor() && $product->vendor_id === $user->id;
    }
}
