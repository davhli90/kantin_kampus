<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, Product>
     */
    public Collection $products;

    /**
     * @var Collection<int, User>
     */
    public Collection $vendors;

    /**
     * @var Collection<int, Category>
     */
    public Collection $categories;

    public string $search = '';

    public int $vendorFilter = 0;

    public int $categoryFilter = 0;

    public function mount(): void
    {
        $this->vendors = User::query()
            ->where('role', UserRole::Vendor)
            ->orderBy('name')
            ->get();

        $this->categories = Category::query()->orderBy('name')->get();

        $this->refreshProducts();
    }

    public function updatedSearch(): void
    {
        $this->refreshProducts();
    }

    public function updatedVendorFilter(): void
    {
        $this->refreshProducts();
    }

    public function updatedCategoryFilter(): void
    {
        $this->refreshProducts();
    }

    public function refreshProducts(): void
    {
        $search = trim($this->search);

        $this->products = Product::query()
            ->with(['vendor', 'category'])
            ->when($this->vendorFilter > 0, fn ($query) => $query->where('vendor_id', $this->vendorFilter))
            ->when($this->categoryFilter > 0, fn ($query) => $query->where('category_id', $this->categoryFilter))
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->get();
    }

    public function toggleAvailable(Product $product): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $product->forceFill([
            'available' => ! $product->available,
        ])->save();

        $this->refreshProducts();

        Flux::toast(variant: 'success', text: __('Ketersediaan produk :name diperbarui.', ['name' => $product->name]));
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Admin"
        :title="__('Manajemen Produk')"
        :description="__('Kelola seluruh produk dari semua vendor, termasuk harga, stok, dan ketersediaan.')"
        icon="squares-2x2"
    >
        <a href="{{ route('admin.kantin') }}" wire:navigate class="kk-btn-ghost">
            <flux:icon name="building-storefront" class="size-4" /> {{ __('Lihat Kantin') }}
        </a>
    </x-ui.page-header>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="flex flex-wrap items-end gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <div class="min-w-[180px] flex-1">
                <flux:input wire:model.live="search" icon="magnifying-glass" :placeholder="__('Cari nama produk...')" />
            </div>
            <div class="w-full sm:w-52">
                <flux:select wire:model.live="vendorFilter" :label="__('Vendor')">
                    <flux:select.option value="0">{{ __('Semua vendor') }}</flux:select.option>
                    @foreach ($vendors as $vendor)
                        <flux:select.option value="{{ $vendor->id }}">{{ $vendor->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-full sm:w-52">
                <flux:select wire:model.live="categoryFilter" :label="__('Kategori')">
                    <flux:select.option value="0">{{ __('Semua kategori') }}</flux:select.option>
                    @foreach ($categories as $category)
                        <flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-3 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Daftar Produk') }}</h2>
            <p class="kk-muted text-xs">{{ __(':count produk ditemukan.', ['count' => $products->count()]) }}</p>
        </div>

        @if ($products->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="squares-2x2" :title="__('Tidak ada produk')" :description="__('Coba ubah filter atau kata kunci pencarian.')" />
            </div>
        @else
            <div class="kk-scroll overflow-x-auto">
                <table class="w-full min-w-[1080px] text-sm">
                    <thead>
                        <tr class="border-b border-zinc-100 bg-zinc-50/70 text-left text-xs font-bold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/30">
                            <th class="px-5 py-3">{{ __('Produk') }}</th>
                            <th class="px-4 py-3">{{ __('Vendor') }}</th>
                            <th class="px-4 py-3">{{ __('Kategori') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Harga') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Modal') }}</th>
                            <th class="px-4 py-3">{{ __('Stok') }}</th>
                            <th class="px-4 py-3">{{ __('Status produk') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($products as $product)
                            <tr class="transition-colors hover:bg-brand-50/40 dark:hover:bg-brand-500/5" wire:key="product-{{ $product->id }}">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-11 rounded-xl object-cover ring-1 ring-zinc-200 dark:ring-zinc-700" />
                                        <p class="max-w-[220px] truncate font-semibold text-zinc-900 dark:text-white">{{ $product->name }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $product->vendor?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $product->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums text-zinc-900 dark:text-white">{{ rupiah($product->price) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-zinc-500 dark:text-zinc-400">{{ rupiah($product->cost_price) }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold tabular-nums {{ $product->stock <= 0 || $product->isLowStock() ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-800 dark:text-zinc-100' }}">
                                        {{ $product->stock }}
                                    </p>
                                    <p class="text-xs {{ $product->stock <= 0 || $product->isLowStock() ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-400' }}">
                                        {{ $product->stockStatusLabel() }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="kk-chip {{ $product->status === Product::STATUS_ACTIVE ? 'bg-brand-100 text-brand-700 ring-1 ring-brand-200 dark:bg-brand-500/15 dark:text-brand-300' : 'bg-zinc-200 text-zinc-600 ring-1 ring-zinc-300 dark:bg-zinc-700 dark:text-zinc-300' }}">
                                        {{ $product->status === Product::STATUS_ACTIVE ? __('Aktif') : __('Draft') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="toggleAvailable({{ $product->id }})" class="kk-btn-soft !px-3 !py-1.5 !text-xs">
                                            {{ $product->available ? __('Nonaktifkan') : __('Aktifkan') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
