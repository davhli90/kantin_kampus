<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, Category>
     */
    public Collection $categories;

    public int $totalProducts = 0;

    public int $totalCategories = 0;

    public function mount(): void
    {
        $this->categories = Category::query()
            ->with(['products' => fn ($query) => $query->orderBy('id')])
            ->orderBy('name')
            ->get();

        $this->totalProducts = Product::query()->count();
        $this->totalCategories = $this->categories->count();
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Jelajahi menu"
        :title="__('Kategori')"
        :description="__('Temukan menu favoritmu berdasarkan kategori. Setiap kategori menampilkan pilihan dari seluruh kantin kampus.')"
        icon="tag"
    >
        <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-soft">
            <flux:icon name="squares-2x2" class="size-4" />
            {{ __('Lihat semua menu') }}
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-dashboard.stat-card
            :label="__('Total kategori')"
            :value="$totalCategories"
            :hint="__('Kategori menu yang tersedia di kampus.')"
            icon="tag"
        />
        <x-dashboard.stat-card
            :label="__('Total produk')"
            :value="$totalProducts"
            :hint="__('Seluruh menu dari berbagai kantin.')"
            icon="squares-2x2"
            tone="amber"
        />
    </div>

    @if ($categories->isEmpty())
        <x-ui.empty-state
            icon="tag"
            :title="__('Belum ada kategori')"
            :description="__('Kategori menu belum tersedia. Silakan lihat seluruh menu di katalog.')"
        >
            <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-primary">
                {{ __('Lihat Katalog') }}
            </a>
        </x-ui.empty-state>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                @php
                    $product = $category->products->first();
                @endphp

                <a
                    href="{{ route('mahasiswa.catalog', ['category' => $category->slug]) }}"
                    wire:navigate
                    wire:key="{{ $category->id }}"
                    class="kk-card kk-card-hover group animate-fade-up overflow-hidden"
                >
                    <div class="relative h-36 overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                        @if ($product)
                            <img
                                src="{{ $product->imageUrl() }}"
                                alt="{{ $category->name }}"
                                class="kk-product-image size-full object-cover"
                            />
                        @else
                            <div class="flex size-full items-center justify-center text-zinc-400 dark:text-zinc-500">
                                <flux:icon name="photo" class="size-8" />
                            </div>
                        @endif
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-zinc-950/50 via-transparent to-transparent"></div>
                        <span class="absolute bottom-3 right-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-bold text-zinc-800 shadow-sm backdrop-blur dark:bg-zinc-900/90 dark:text-zinc-100">
                            {{ $category->products->count() }} {{ __('produk') }}
                        </span>
                    </div>

                    <div class="p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="kk-section-title transition-colors group-hover:text-brand-600 dark:group-hover:text-brand-400">
                                {{ $category->name }}
                            </h2>
                            <span aria-hidden="true" class="text-lg font-bold text-brand-500 transition-transform group-hover:translate-x-1">&rarr;</span>
                        </div>
                        <p class="kk-muted mt-2 line-clamp-2">
                            {{ $product ? $product->name : __('Belum ada menu pada kategori ini.') }}
                        </p>
                        <p class="mt-3 text-xs font-semibold text-brand-600 dark:text-brand-400">
                            {{ __('Jelajahi kategori') }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
