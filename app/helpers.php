<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('storage_url')) {
    /**
     * Return a public URL for a file stored on the public disk.
     * Falls back to a placeholder when no path is given.
     */
    function storage_url(?string $path): string
    {
        if ($path === null || $path === '') {
            return asset('images/product-placeholder.svg');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}

if (! function_exists('rupiah')) {
    /**
     * Format a numeric amount as Indonesian Rupiah.
     */
    function rupiah(float|int|string|null $amount): string
    {
        return 'Rp '.number_format((float) ($amount ?? 0), 0, ',', '.');
    }
}
