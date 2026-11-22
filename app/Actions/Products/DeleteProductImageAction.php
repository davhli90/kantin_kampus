<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

class DeleteProductImageAction
{
    /**
     * Remove a stored product photo when no product references it anymore.
     */
    public function __invoke(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (Product::withTrashed()->where('image_path', $path)->exists()) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }
}
