<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, array{vendor: User, products_count: int, in_stock: int, low_stock: int, out_of_stock: int, orders_count: int, revenue: float, products: Collection<int, Product>}>
     */
    public Collection $kantins;

    /**
     * @var Collection<int, User>
     */
    public Collection $vendors;

    public int $vendorFilter = 0;

    /**
     * @var array<int, bool>
     */
    public array $expandedVendors = [];

    public function mount(): void
    {
        $this->vendors = User::query()
            ->where('role', UserRole::Vendor)
            ->orderBy('name')
            ->get();

        $this->vendorFilter = (int) request()->query('vendor', 0);

        $this->refreshKantins();
    }

    public function updatedVendorFilter(): void
    {
        $this->refreshKantins();
    }

    public function refreshKantins(): void
    {
        $this->kantins = User::query()
            ->where('role', UserRole::Vendor)
            ->when($this->vendorFilter > 0, fn ($query) => $query->where('id', $this->vendorFilter))
            ->orderBy('name')
            ->get()
            ->map(function (User $vendor) {
                $products = $vendor->products()->orderBy('name')->get();

                return [
                    'vendor' => $vendor,
                    'products_count' => $products->count(),
                    'in_stock' => $products->filter(fn (Product $product) => $product->stock > 0 && $product->stock > $product->min_stock)->count(),
                    'low_stock' => $products->filter(fn (Product $product) => $product->isLowStock())->count(),
                    'out_of_stock' => $products->filter(fn (Product $product) => $product->stock <= 0)->count(),
                    'orders_count' => Order::query()->where('seller_id', $vendor->id)->count(),
                    'revenue' => $this->revenueFor($vendor->id),
                    'products' => $products,
                ];
            })
            ->values();
    }

    public function toggleProducts(int $vendorId): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $this->expandedVendors[$vendorId] = ! ($this->expandedVendors[$vendorId] ?? false);
    }

    private function revenueFor(int $sellerId): float
    {
        $revenue = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.seller_id', $sellerId)
            ->where('orders.status', '!=', OrderStatus::Cancelled)
            ->selectRaw('SUM(order_items.price * order_items.quantity) as revenue')
            ->value('revenue');

        return (float) ($revenue ?? 0);
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Admin"
        :title="__('Manajemen Kantin')"
        :description="__('Ringkasan tenant kantin beserta katalog, stok, dan performa penjualannya.')"
        icon="building-storefront"
    >
        <a href="{{ route('admin.sellers') }}" wire:navigate class="kk-btn-ghost">
            <flux:icon name="user-group" class="size-4" /> {{ __('Kelola Penjual') }}
        </a>
    </x-ui.page-header>

    <section class="kk-card animate-fade-up flex flex-wrap items-center justify-between gap-3 px-5 py-4">
        <div>
            <h2 class="kk-section-title">{{ __('Daftar Kantin') }}</h2>
            <p class="kk-muted mt-0.5">{{ __(':count tenant ditampilkan.', ['count' => $kantins->count()]) }}</p>
        </div>
        <div class="w-full sm:w-64">
            <flux:select wire:model.live="vendorFilter" :label="__('Filter penjual')">
                <flux:select.option value="0">{{ __('Semua penjual') }}</flux:select.option>
                @foreach ($vendors as $vendor)
                    <flux:select.option value="{{ $vendor->id }}">{{ $vendor->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </section>

    @if ($kantins->isEmpty())
        <x-ui.empty-state icon="building-storefront" :title="__('Belum ada kantin')" :description="__('Tambahkan akun vendor untuk membuka tenant kantin baru.')" />
    @else
        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($kantins as $kantin)
                @php($vendor = $kantin['vendor'])
                <section class="kk-card kk-card-hover animate-fade-up overflow-hidden" wire:key="kantin-{{ $vendor->id }}">
                    <div class="flex items-start justify-between gap-4 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                        <div class="flex items-center gap-3">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-emerald-600 text-white">
                                <flux:icon name="building-storefront" class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-bold text-zinc-900 dark:text-white">{{ $vendor->name }}</h3>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $vendor->email }}</p>
                            </div>
                        </div>
                        <x-ui.status-badge :status="$vendor->status" />
                    </div>

                    <div class="grid grid-cols-2 gap-3 px-5 py-4 sm:grid-cols-4">
                        <div class="rounded-xl bg-zinc-50 px-3 py-2.5 dark:bg-zinc-800/50">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">{{ __('Produk') }}</p>
                            <p class="mt-1 text-lg font-extrabold tabular-nums text-zinc-900 dark:text-white">{{ $kantin['products_count'] }}</p>
                        </div>
                        <div class="rounded-xl bg-emerald-50 px-3 py-2.5 dark:bg-emerald-500/10">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">{{ __('Stok aman') }}</p>
                            <p class="mt-1 text-lg font-extrabold tabular-nums text-emerald-700 dark:text-emerald-300">{{ $kantin['in_stock'] }}</p>
                        </div>
                        <div class="rounded-xl bg-amber-50 px-3 py-2.5 dark:bg-amber-500/10">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">{{ __('Stok menipis') }}</p>
                            <p class="mt-1 text-lg font-extrabold tabular-nums text-amber-700 dark:text-amber-300">{{ $kantin['low_stock'] }}</p>
                        </div>
                        <div class="rounded-xl bg-rose-50 px-3 py-2.5 dark:bg-rose-500/10">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">{{ __('Stok habis') }}</p>
                            <p class="mt-1 text-lg font-extrabold tabular-nums text-rose-700 dark:text-rose-300">{{ $kantin['out_of_stock'] }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 px-5 py-3 text-sm dark:border-zinc-800">
                        <p class="text-zinc-500 dark:text-zinc-400">
                            {{ __(':count pesanan', ['count' => $kantin['orders_count']]) }}
                        </p>
                        <p class="font-bold tabular-nums text-zinc-900 dark:text-white">{{ rupiah($kantin['revenue']) }}</p>
                    </div>

                    <div class="px-5 pb-5">
                        <button type="button" wire:click="toggleProducts({{ $vendor->id }})" class="kk-btn-soft w-full justify-center !py-2 !text-xs">
                            <flux:icon name="squares-2x2" class="size-4" />
                            {{ ($expandedVendors[$vendor->id] ?? false) ? __('Sembunyikan Produk') : __('Lihat Produk') }}
                        </button>

                        @if ($expandedVendors[$vendor->id] ?? false)
                            <div class="mt-4 space-y-2" wire:key="products-{{ $vendor->id }}">
                                @forelse ($kantin['products'] as $product)
                                    <div class="flex items-center gap-3 rounded-xl border border-zinc-100 px-3 py-2 dark:border-zinc-800">
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-10 rounded-lg object-cover ring-1 ring-zinc-200 dark:ring-zinc-700" />
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $product->name }}</p>
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $product->category?->name ?? '—' }} · {{ rupiah($product->price) }}</p>
                                        </div>
                                        <span class="kk-chip {{ $product->isLowStock() || $product->stock <= 0 ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' }}">
                                            {{ $product->stockStatusLabel() }}
                                        </span>
                                    </div>
                                @empty
                                    <p class="py-3 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('Vendor ini belum memiliki produk.') }}</p>
                                @endforelse
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</div>
