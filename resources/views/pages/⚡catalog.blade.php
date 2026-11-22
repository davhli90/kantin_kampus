<?php

use App\Actions\Cart\AddToCartAction;
use App\Exceptions\OutOfStockException;
use App\Models\Category;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url]
    public string $q = '';

    #[Url]
    public ?string $category = null;

    public Collection $products;

    public Collection $categories;

    public string $cartError = '';

    public bool $loading = false;

    public function mount(): void
    {
        $this->categories = Category::all();
        $this->products = $this->fetchProducts();
    }

    public function updated(string $name, mixed $value = null): void
    {
        if (in_array($name, ['q', 'category'], true)) {
            $this->loading = true;
            $this->products = $this->fetchProducts();
        }
    }

    public function addToCart(int $productId, int $quantity = 1): void
    {
        try {
            (new AddToCartAction)(auth()->user(), $productId, $quantity);
            $this->cartError = '';
            Flux::toast(variant: 'success', text: __('Produk ditambahkan ke keranjang.'));
        } catch (OutOfStockException $e) {
            $this->cartError = $e->getMessage();
        }
    }

    public function fetchProducts(): Collection
    {
        $categoryId = $this->category
            ? Category::query()->where('slug', $this->category)->value('id')
            : null;

        $search = '%'.$this->q.'%';

        $products = Product::with(['vendor', 'category'])
            ->when($this->q !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', $search)
                        ->orWhere('description', 'like', $search);
                });
            })
            ->when($categoryId !== null, fn ($query) => $query->where('category_id', $categoryId))
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $this->loading = false;

        return $products;
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <section class="kk-card animate-fade-up relative overflow-hidden p-6 sm:p-8">
        <div class="pointer-events-none absolute -right-16 -top-16 size-56 rounded-full bg-brand-100/60 blur-3xl dark:bg-brand-500/10"></div>
        <div class="pointer-events-none absolute -bottom-20 left-1/3 size-48 rounded-full bg-saffron-100/50 blur-3xl dark:bg-saffron-500/5"></div>

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-xl">
                <p class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-brand-600 dark:text-brand-400">
                    <flux:icon name="sparkles" class="size-4" />
                    {{ __('Menu Kantin Kampus') }}
                </p>
                <h1 class="text-3xl font-extrabold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">
                    {{ __('Mau makan apa hari ini?') }}
                </h1>
                <p class="kk-muted mt-2">
                    {{ __('Jelajahi menu, pilih favoritmu, dan pesan tanpa perlu antre.') }}
                </p>
            </div>

            <div class="w-full lg:max-w-md">
                <flux:input
                    wire:model.live.debounce="q"
                    placeholder="{{ __('Cari makanan atau minuman...') }}"
                    icon="magnifying-glass"
                />
            </div>
        </div>

        <div class="relative mt-6 flex flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="$set('category', null)"
                class="kk-chip {{ $category === null ? 'bg-brand-600 text-white shadow-sm shadow-brand-600/25' : 'bg-zinc-100 text-zinc-600 hover:bg-brand-50 hover:text-brand-700 dark:bg-zinc-800 dark:text-zinc-300' }}"
            >
                {{ __('Semua menu') }}
            </button>

            @foreach ($categories as $option)
                <button
                    type="button"
                    wire:click="$set('category', '{{ $option->slug }}')"
                    class="kk-chip {{ $category === $option->slug ? 'bg-brand-600 text-white shadow-sm shadow-brand-600/25' : 'bg-zinc-100 text-zinc-600 hover:bg-brand-50 hover:text-brand-700 dark:bg-zinc-800 dark:text-zinc-300' }}"
                >
                    {{ $option->name }}
                </button>
            @endforeach
        </div>
    </section>

    @if ($cartError !== '')
        <div class="animate-pop rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300">
            {{ $cartError }}
        </div>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="kk-section-title">{{ __('Menu Tersedia') }}</h2>
            <p class="kk-muted mt-1 text-sm">{{ __(':count menu ditemukan.', ['count' => $products->count()]) }}</p>
        </div>
        <a href="{{ route('mahasiswa.categories') }}" wire:navigate class="kk-btn kk-btn-ghost">
            <flux:icon name="tag" class="size-4" />
            {{ __('Lihat Kategori') }}
        </a>
    </div>

    @if ($loading)
        <x-ui.skeleton :rows="6" />
    @elseif ($products->isEmpty())
        <x-ui.empty-state
            icon="magnifying-glass"
            :title="__('Menu tidak ditemukan')"
            :description="__('Belum ada menu yang cocok. Coba kata kunci lain atau bersihkan filter kategori.')"
        >
            <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-primary">
                {{ __('Bersihkan filter') }}
            </a>
        </x-ui.empty-state>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($products as $product)
                @php
                    $canOrder = $product->available && $product->stock > 0;
                @endphp

                <article
                    wire:key="{{ $product->id }}"
                    class="kk-card kk-card-hover group animate-fade-up flex flex-col overflow-hidden"
                >
                    <a
                        href="{{ route('mahasiswa.catalog.show', $product) }}"
                        wire:navigate
                        class="relative block h-44 overflow-hidden bg-zinc-100 dark:bg-zinc-800"
                    >
                        <img
                            src="{{ $product->imageUrl() }}"
                            alt="{{ $product->name }}"
                            class="kk-product-image size-full object-cover"
                        />
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-zinc-950/40 via-transparent to-transparent"></div>
                        <span class="kk-chip absolute left-3 top-3 bg-white/90 text-zinc-700 shadow-sm backdrop-blur dark:bg-zinc-900/90 dark:text-zinc-200">
                            <flux:icon name="clock" class="size-3.5" />
                            {{ __(':time mnt', ['time' => $product->preparing_time]) }}
                        </span>
                        @if (! $product->available)
                            <span class="kk-chip absolute bottom-3 left-3 bg-red-500/90 text-white">{{ __('Tidak tersedia') }}</span>
                        @elseif ($product->stock <= 0)
                            <span class="kk-chip absolute bottom-3 left-3 bg-zinc-700/90 text-white">{{ __('Stok habis') }}</span>
                        @endif
                    </a>

                    <div class="flex flex-1 flex-col p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">
                            {{ $product->category->name }} · {{ $product->vendor->name }}
                        </p>
                        <h3 class="mt-1.5 font-bold leading-snug text-zinc-900 transition-colors group-hover:text-brand-600 dark:text-white dark:group-hover:text-brand-400">
                            <a href="{{ route('mahasiswa.catalog.show', $product) }}" wire:navigate>{{ $product->name }}</a>
                        </h3>
                        @if ($product->description)
                            <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                                {{ $product->description }}
                            </p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="kk-chip {{ $canOrder ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400' }}">
                                <span class="size-1.5 rounded-full bg-current"></span>
                                {{ $product->stockStatusLabel() }}
                            </span>
                            <span class="text-xs {{ $product->isLowStock() ? 'font-semibold text-saffron-600 dark:text-saffron-400' : 'text-zinc-500 dark:text-zinc-400' }}">
                                {{ __('Stok: :stock', ['stock' => $product->stock]) }}
                            </span>
                        </div>

                        <div class="mt-auto pt-4">
                            <p
                                class="text-lg font-extrabold text-brand-600 dark:text-brand-400"
                                title="{{ __('Rp ') }}{{ number_format((float) $product->price, 2, ',', '.') }}"
                            >
                                {{ rupiah($product->price) }}
                                <span class="text-xs font-medium text-zinc-400">{{ __('/porsi') }}</span>
                            </p>

                            <button
                                type="button"
                                wire:click="addToCart({{ $product->id }})"
                                wire:loading.attr="disabled"
                                data-test="add-to-cart-{{ $product->id }}"
                                @disabled(! $canOrder)
                                class="kk-btn kk-btn-primary mt-3 w-full text-xs disabled:opacity-40"
                            >
                                @if ($canOrder)
                                    <flux:icon name="shopping-cart" class="size-4" />
                                    {{ __('Tambah ke Keranjang') }}
                                @else
                                    <flux:icon name="x-circle" class="size-4" />
                                    {{ __('Stok habis') }}
                                @endif
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
