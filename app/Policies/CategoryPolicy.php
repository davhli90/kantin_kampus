<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function createCategory(User $user): bool
    {
        return $user->isVendor() || $user->isAdmin();
    }

    public function updateCategory(User $user, Category $category): bool
    {
        return $user->isVendor() || $user->isAdmin();
    }

    public function deleteCategory(User $user, Category $category): bool
    {
        return $user->isVendor() || $user->isAdmin();
    }
}
