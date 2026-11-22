<?php

use App\Actions\Cart\AddToCartAction;
use App\Actions\Cart\RemoveItemAction;
use App\Actions\Cart\UpdateQuantityAction;
use App\Actions\Checkout\CreateOrderAction;
use App\Exceptions\OutOfStockException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, CartItem>
     */
    public Collection $items;

    /**
     * @var array<int, int>
     */
    public array $quantities = [];

    public string $cartError = '';

    public function mount(): void
    {
        $this->refreshItems();
    }

    protected function cart(): ?Cart
    {
        return auth()->user()->carts()->first();
    }

    public function refreshItems(): void
    {
        $this->items = $this->cart()?->items()->with('product')->get() ?? new Collection;

        $this->quantities = $this->items
            ->mapWithKeys(fn (CartItem $item) => [$item->product_id => $item->quantity])
            ->all();
    }

    public function addToCart(int $productId, int $quantity = 1): void
    {
        try {
            (new AddToCartAction)(auth()->user(), $productId, $quantity);
            $this->cartError = '';
            $this->refreshItems();
            Flux::toast(variant: 'success', text: __('Produk ditambahkan ke keranjang.'));
        } catch (OutOfStockException $e) {
            $this->cartError = $e->getMessage();
        }
    }

    public function updateQuantity(int $productId): void
    {
        $quantity = (int) ($this->quantities[$productId] ?? 1);

        try {
            (new UpdateQuantityAction)(auth()->user(), $productId, $quantity);
            $this->cartError = '';
            $this->refreshItems();
            Flux::toast(variant: 'success', text: __('Jumlah produk diperbarui.'));
        } catch (OutOfStockException $e) {
            $this->cartError = $e->getMessage();
        }
    }

    public function changeQuantity(int $productId, int $delta): void
    {
        $product = Product::query()->find($productId);

        if (! $product) {
            return;
        }

        $next = max(1, min((int) ($this->quantities[$productId] ?? 1) + $delta, (int) $product->stock));

        $this->quantities[$productId] = $next;
        $this->updateQuantity($productId);
    }

    public function removeItem(int $productId): void
    {
        (new RemoveItemAction)(auth()->user(), $productId);
        $this->refreshItems();
        Flux::toast(variant: 'warning', text: __('Produk dihapus dari keranjang.'));
    }

    public function checkout(): void
    {
        if ($this->items->isEmpty()) {
            $this->cartError = __('Keranjang belum ada yang dipesan.');

            return;
        }

        (new CreateOrderAction)(auth()->user());

        $this->redirect(route('mahasiswa.orders'));
    }

    public function hasItems(): bool
    {
        return $this->items->isNotEmpty();
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Belanja"
        :title="__('Keranjang Belanja')"
        :description="__('Periksa kembali menu pilihanmu sebelum memesan.')"
        icon="shopping-cart"
    >
        <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-ghost">
            <flux:icon name="arrow-left-start-on-rectangle" class="size-4" />
            {{ __('Katalog') }}
        </a>
    </x-ui.page-header>

    @if (! $this->hasItems())
        <x-ui.empty-state
            icon="shopping-cart"
            :title="__('Keranjangmu kosong')"
            :description="__('Silakan pesan menu favoritmu dari katalog kantin kampus.')"
        >
            <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-primary">
                {{ __('Lihat Katalog') }}
            </a>
        </x-ui.empty-state>
    @else
        @if ($cartError !== '')
            <div class="animate-pop rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300">
                {{ $cartError }}
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_330px]">
            <div class="space-y-4">
                @foreach ($items as $item)
                    @php
                        $product = $item->product;
                    @endphp

                    <div
                        wire:key="{{ $item->id }}"
                        class="kk-card kk-card-hover group animate-fade-up flex flex-col gap-4 p-4 sm:flex-row sm:items-center"
                    >
                        <a
                            href="{{ route('mahasiswa.catalog.show', $product) }}"
                            wire:navigate
                            class="relative size-20 shrink-0 overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800"
                        >
                            <img
                                src="{{ $product->imageUrl() }}"
                                alt="{{ $product->name }}"
                                class="kk-product-image size-full object-cover"
                            />
                        </a>

                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">
                                {{ $product->category->name }}
                            </p>
                            <a
                                href="{{ route('mahasiswa.catalog.show', $product) }}"
                                wire:navigate
                                class="font-bold text-zinc-900 transition-colors hover:text-brand-600 dark:text-white"
                            >
                                {{ $product->name }}
                            </a>
                            <p class="kk-muted mt-1 text-xs">
                                {{ $product->vendor->name }} · {{ $product->stockStatusLabel() }}
                            </p>
                            <p class="mt-1.5 text-sm font-extrabold text-brand-600 dark:text-brand-400">
                                {{ rupiah($item->price) }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="flex items-center rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                                <button
                                    type="button"
                                    wire:click="changeQuantity({{ $item->product_id }}, -1)"
                                    wire:loading.attr="disabled"
                                    class="rounded-s-xl px-2.5 py-2 text-zinc-500 transition hover:bg-zinc-100 dark:hover:bg-zinc-800"
                                    aria-label="{{ __('Kurangi') }}"
                                >
                                    <flux:icon name="minus" class="size-4" />
                                </button>
                                <flux:input
                                    type="number"
                                    min="1"
                                    max="{{ $product->stock }}"
                                    wire:model="quantities.{{ $item->product_id }}"
                                    class="h-9 w-16 border-0 bg-transparent px-0 text-center font-bold text-zinc-800 dark:text-zinc-100"
                                    aria-label="{{ __('Jumlah') }}"
                                    data-test="qty-{{ $item->product_id }}"
                                />
                                <button
                                    type="button"
                                    wire:click="changeQuantity({{ $item->product_id }}, 1)"
                                    wire:loading.attr="disabled"
                                    class="rounded-e-xl px-2.5 py-2 text-zinc-500 transition hover:bg-zinc-100 disabled:opacity-40 dark:hover:bg-zinc-800"
                                    aria-label="{{ __('Tambah') }}"
                                >
                                    <flux:icon name="plus" class="size-4" />
                                </button>
                            </div>

                            <button
                                type="button"
                                wire:click="updateQuantity({{ $item->product_id }})"
                                wire:loading.attr="disabled"
                                class="kk-btn kk-btn-soft px-3 py-2 text-xs"
                            >
                                {{ __('Update') }}
                            </button>

                            <button
                                type="button"
                                wire:click="removeItem({{ $item->product_id }})"
                                wire:loading.attr="disabled"
                                class="kk-btn kk-btn-danger px-3 py-2"
                                aria-label="{{ __('Hapus') }}"
                            >
                                <flux:icon name="trash" class="size-4" />
                            </button>
                        </div>

                        <div class="text-right sm:min-w-28">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">{{ __('Subtotal') }}</p>
                            <p class="font-extrabold text-zinc-900 dark:text-white">
                                {{ rupiah((float) $item->price * $item->quantity) }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>

            <aside class="kk-card h-fit animate-fade-up p-5 lg:sticky lg:top-6">
                <h2 class="kk-section-title">{{ __('Ringkasan Belanja') }}</h2>

                <div class="mt-5 space-y-3 border-b border-zinc-100 pb-5 dark:border-zinc-800">
                    @foreach ($items as $item)
                        <div class="flex items-start justify-between gap-3 text-sm">
                            <span class="min-w-0 truncate text-zinc-600 dark:text-zinc-300">
                                {{ $item->product->name }}
                                <span class="text-zinc-400">&times;{{ $item->quantity }}</span>
                            </span>
                            <span class="shrink-0 font-semibold text-zinc-800 dark:text-zinc-100">
                                {{ rupiah((float) $item->price * $item->quantity) }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 flex items-end justify-between gap-3">
                    <div>
                        <p class="kk-muted text-sm">{{ __('Total') }}</p>
                        <p class="mt-0.5 text-[11px] text-zinc-400">{{ __(':count menu', ['count' => $items->count()]) }}</p>
                    </div>
                    <p class="text-2xl font-extrabold tracking-tight text-brand-600 dark:text-brand-400">
                        {{ rupiah($items->sum(fn (CartItem $item) => (float) $item->price * $item->quantity)) }}
                    </p>
                </div>

                <p class="mt-2 text-[11px] leading-relaxed text-zinc-400">
                    {{ __('Total dapat berubah jika harga atau stok menu diperbarui.') }}
                </p>

                <div class="mt-6 grid gap-2">
                    <button
                        type="button"
                        wire:click="checkout"
                        wire:loading.attr="disabled"
                        class="kk-btn kk-btn-primary w-full"
                    >
                        {{ __('Pesankan') }}
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                    <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-ghost w-full">
                        {{ __('Lanjut Belanja') }}
                    </a>
                </div>
            </aside>
        </div>
    @endif
</div>
