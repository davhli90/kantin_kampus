<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class DeleteProductAction
{
    use AuthorizesRequests;

    public function __invoke(User $user, int $productId): void
    {
        $product = Product::query()->findOrFail($productId);

        $this->authorizeForUser($user, 'delete', $product);

        $imagePath = $product->image_path;

        $product->delete();

        (new DeleteProductImageAction)($imagePath);
    }
}
