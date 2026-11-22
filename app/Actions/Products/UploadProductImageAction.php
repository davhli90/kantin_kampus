<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UploadProductImageAction
{
    /**
     * Validate and store a product photo on the public disk.
     *
     * @throws ValidationException
     */
    public function __invoke(UploadedFile $file, string $name = 'produk'): string
    {
        Validator::make(['image' => $file], Product::imageValidationRules())->validate();

        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, Product::IMAGE_EXTENSIONS, true)) {
            $extension = $file->guessExtension() ?: 'jpg';
        }

        $filename = Str::slug($name !== '' ? $name : 'produk').'-'.Str::random(10).'.'.$extension;

        $path = $file->storeAs('products', $filename, 'public');

        if ($path === false) {
            throw new \RuntimeException(__('Gagal menyimpan foto produk.'));
        }

        return $path;
    }
}
