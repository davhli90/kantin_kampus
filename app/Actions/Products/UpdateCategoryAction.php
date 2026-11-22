<?php

namespace App\Actions\Products;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;

class UpdateCategoryAction
{
    use AuthorizesRequests;

    /**
     * @param  array<string, string>  $attributes
     */
    public function __invoke(User $user, Category $category, array $attributes): Category
    {
        $this->authorizeForUser($user, 'updateCategory', $category);

        $validated = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:categories,slug,'.$category->id],
        ])->validate();

        $category->fill($validated)->save();

        return $category;
    }
}
