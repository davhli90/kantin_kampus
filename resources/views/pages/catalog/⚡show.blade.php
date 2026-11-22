<?php

use App\Models\Product;
use Livewire\Component;

new class extends Component
{
    public Product $product;
}; ?>

<div class="space-y-6">
    <div class="flex items-start justify-between gap-4">
        <div>
            <a
                href="{{ route('mahasiswa.catalog') }}"
                wire:navigate
                class="inline-flex items-center gap-2 text-sm font-medium text-emerald-600 hover:text-emerald-500 dark:text-emerald-400 dark:hover:text-emerald-300"
            >
                <flux:icon name="arrow-left" class="size-4" />
                {{ __('Kembali ke katalog') }}
            </a>
            <h1 class="mt-3 text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $product->name }}</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ $product->vendor->name }} · {{ $product->category->name }}
            </p>
        </div>

        <flux:badge variant="solid" :color="$product->available && $product->stock > 0 ? 'emerald' : null">
            {{ $product->available && $product->stock > 0 ? __('Tersedia') : __('Tidak tersedia') }}
        </flux:badge>
    </div>

    @if ($product->image_path)
        <img
            src="{{ storage_url($product->image_path) }}"
            alt="{{ $product->name }}"
            class="h-64 w-full rounded-2xl object-cover"
        />
    @endif

    <div class="space-y-4">
        <p class="text-sm font-bold text-emerald-700 dark:text-emerald-300">
            {{ __('Rp ') }}{{ number_format((float) $product->price, 2, ',', '.') }}
        </p>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-zinc-600 dark:text-zinc-300">
            <span class="font-medium text-zinc-700 dark:text-zinc-200">
                {{ __('Stok: :stock', ['stock' => $product->stock]) }}
            </span>
        </div>

        @if ($product->description)
            <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                {{ $product->description }}
            </p>
        @endif
    </div>
</div>
