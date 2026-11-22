<?php

namespace App\Actions\Products;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateCategoryAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, string $name, ?string $slug = null): Category
    {
        $this->authorizeForUser($user, 'createCategory', Category::class);

        Validator::make([
            'name' => $name,
            'slug' => $slug,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:categories,slug'],
        ])->validate();

        $slug = Str::slug($slug !== null && $slug !== '' ? $slug : $name);
        $base = $slug;
        $i = 2;

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return Category::create(['name' => $name, 'slug' => $slug]);
    }
}
