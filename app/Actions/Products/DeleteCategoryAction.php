<?php

namespace App\Actions\Products;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class DeleteCategoryAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, Category $category): void
    {
        $this->authorizeForUser($user, 'deleteCategory', $category);

        if ($category->products()->exists()) {
            abort(422, __('Kategori masih memiliki produk.'));
        }

        $category->delete();
    }
}
