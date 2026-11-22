<?php

use App\Actions\Products\DeleteProductAction;
use App\Actions\Products\UpdateProductAction;
use App\Actions\Stock\AdjustStockAction;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /** @var Collection<int, Product> */
    public Collection $products;

    /** @var Collection<int, int> */
    public Collection $soldByProduct;

    /** @var Collection<int, StockMovement> */
    public Collection $movements;

    public string $adjustProductId = '';

    public string $adjustAmount = '';

    public string $adjustReason = '';

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $user = auth()->user();

        $this->products = $user->products()
            ->with('category')
            ->orderBy('name')
            ->get();

        $this->soldByProduct = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.seller_id', $user->id)
            ->whereIn('orders.status', [
                OrderStatus::Confirmed,
                OrderStatus::Preparing,
                OrderStatus::Ready,
                OrderStatus::Completed,
            ])
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as sold')
            ->groupBy('order_items.product_id')
            ->pluck('sold', 'order_items.product_id');

        $this->movements = StockMovement::query()
            ->whereHas('product', fn (Builder $query) => $query->where('vendor_id', $user->id))
            ->with(['product', 'user'])
            ->orderByDesc('id')
            ->limit(20)
            ->get();
    }

    public function adjustStock(): void
    {
        if ($this->adjustProductId === '' || (int) $this->adjustProductId === 0) {
            $this->addError('adjustProductId', __('Pilih produk terlebih dahulu.'));

            return;
        }

        $amount = (int) $this->adjustAmount;

        if ($amount === 0) {
            $this->addError('adjustAmount', __('Jumlah perubahan tidak boleh nol.'));

            return;
        }

        $reason = trim($this->adjustReason);

        (new AdjustStockAction)(auth()->user(), (int) $this->adjustProductId, $amount, $reason !== '' ? $reason : __('Penyesuaian manual'));

        $this->adjustProductId = '';
        $this->adjustAmount = '';
        $this->adjustReason = '';
        $this->resetErrorBag();
        $this->refreshData();

        Flux::toast(variant: 'success', text: __('Stok produk berhasil diperbarui.'));
    }

    public function toggleAvailability(Product $product): void
    {
        $this->authorize('update', $product);

        (new UpdateProductAction)(auth()->user(), $product->id, [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'cost_price' => $product->cost_price,
            'stock' => $product->stock,
            'min_stock' => $product->min_stock,
            'preparing_time' => $product->preparing_time,
            'status' => $product->status,
            'available' => ! $product->available,
            'image_path' => $product->image_path,
        ]);

        $this->refreshData();

        Flux::toast(
            variant: $product->available ? 'warning' : 'success',
            text: $product->available ? __('Produk :name dinonaktifkan.', ['name' => $product->name]) : __('Produk :name diaktifkan.', ['name' => $product->name]),
        );
    }

    public function deleteProduct(Product $product): void
    {
        $this->authorize('delete', $product);

        (new DeleteProductAction)(auth()->user(), $product->id);
        $this->refreshData();

        Flux::toast(variant: 'warning', text: __('Produk :name dihapus.', ['name' => $product->name]));
    }

    public function movementTypeLabel(StockMovement $movement): string
    {
        return match ($movement->type) {
            StockMovementType::In => __('Stok masuk'),
            StockMovementType::Out => __('Stok keluar'),
            StockMovementType::Adjust => __('Penyesuaian'),
        };
    }
}; ?>

<div class="min-h-screen space-y-6 bg-zinc-50 p-4 dark:bg-zinc-950 sm:p-6 lg:p-8">
    <x-ui.page-header
        :eyebrow="__('Vendor / Inventaris')"
        :title="__('Manajemen Stok')"
        :description="__('Pantau stok, catat perubahan, dan kelola ketersediaan produk kantin Anda.')"
        icon="archive-box"
    >
        <a href="{{ route('vendor.products.create') }}" wire:navigate class="kk-btn-primary">
            <flux:icon name="plus" class="size-4" />
            {{ __('Tambah Produk') }}
        </a>
    </x-ui.page-header>

    <section class="kk-card animate-fade-up p-6">
        <h2 class="kk-section-title">{{ __('Ubah Stok') }}</h2>
        <p class="kk-muted mt-1">{{ __('Gunakan angka positif untuk menambah dan angka negatif untuk mengurangi stok.') }}</p>

        <form wire:submit="adjustStock" class="mt-5 grid gap-4 md:grid-cols-[1.4fr_0.7fr_1.4fr_auto] md:items-start">
            <flux:field>
                <flux:label>{{ __('Produk') }}</flux:label>
                <flux:select wire:model="adjustProductId">
                    <flux:select.option value="">{{ __('Pilih produk') }}</flux:select.option>
                    @foreach ($products as $product)
                        <flux:select.option value="{{ $product->id }}">{{ $product->name }} ({{ $product->stock }})</flux:select.option>
                    @endforeach
                </flux:select>
                @error('adjustProductId') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Jumlah') }}</flux:label>
                <flux:input type="number" wire:model="adjustAmount" :placeholder="__('Contoh: 10 atau -5')" />
                @error('adjustAmount') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Alasan (wajib)') }}</flux:label>
                <flux:input type="text" wire:model="adjustReason" :placeholder="__('Contoh: Restok pagi')" />
                <p class="kk-muted mt-1 text-xs">{{ __('Jika kosong, akan dicatat sebagai "Penyesuaian manual".') }}</p>
            </flux:field>

            <flux:button type="submit" variant="primary" class="md:mt-6">
                {{ __('Simpan Perubahan') }}
            </flux:button>
        </form>
    </section>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="border-b border-zinc-200 p-6 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Daftar Stok Produk') }}</h2>
            <p class="kk-muted mt-1">{{ __(':count produk terdaftar.', ['count' => $products->count()]) }}</p>
        </div>

        @if ($products->isEmpty())
            <x-ui.empty-state icon="archive-box" :title="__('Belum ada produk')" :description="__('Tambahkan produk terlebih dahulu untuk mengelola stoknya.')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <th class="px-6 py-3">{{ __('Produk') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Harga') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Stok') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Min.') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Terjual') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($products as $product)
                            <tr wire:key="product-{{ $product->id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-11 shrink-0 rounded-xl object-cover" />
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-zinc-900 dark:text-white">{{ $product->name }}</p>
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $product->category->name ?? '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-right font-semibold text-zinc-800 dark:text-zinc-100">{{ rupiah($product->price) }}</td>
                                <td class="px-4 py-4 text-center">
                                    @php
                                        $stockLabel = $product->stockStatusLabel();
                                        $stockClass = $product->stock <= 0
                                            ? 'bg-red-100 text-red-700 ring-red-200 dark:bg-red-500/15 dark:text-red-300 dark:ring-red-500/25'
                                            : ($product->isLowStock()
                                                ? 'bg-amber-100 text-amber-700 ring-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/25'
                                                : 'bg-emerald-100 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/25');
                                    @endphp
                                    <span class="kk-chip ring-1 {{ $stockClass }}">
                                        <span class="size-1.5 rounded-full bg-current"></span>
                                        {{ $product->stock }} &middot; {{ $stockLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center text-zinc-600 dark:text-zinc-300">{{ $product->min_stock }}</td>
                                <td class="px-4 py-4 text-center font-semibold text-zinc-700 dark:text-zinc-200">{{ $soldByProduct->get($product->id, 0) }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('vendor.products') }}" wire:navigate class="kk-btn-ghost !px-3 !py-1.5 !text-xs">
                                            <flux:icon name="pencil" class="size-3.5" />
                                            {{ __('Edit') }}
                                        </a>
                                        <flux:button
                                            type="button"
                                            size="xs"
                                            :variant="$product->available ? 'outline' : 'primary'"
                                            wire:click="toggleAvailability({{ $product->id }})"
                                            wire:confirm="{{ $product->available ? __('Nonaktifkan produk ini?') : __('Aktifkan kembali produk ini?') }}"
                                        >
                                            {{ $product->available ? __('Nonaktifkan') : __('Aktifkan') }}
                                        </flux:button>
                                        <flux:button
                                            type="button"
                                            size="xs"
                                            variant="danger"
                                            wire:click="deleteProduct({{ $product->id }})"
                                            wire:confirm="{{ __('Hapus produk ini? Tindakan ini tidak dapat dibatalkan.') }}"
                                        >
                                            {{ __('Hapus') }}
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="border-b border-zinc-200 p-6 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Riwayat Perubahan Stok') }}</h2>
            <p class="kk-muted mt-1">{{ __('20 perubahan stok terbaru dari seluruh produk Anda.') }}</p>
        </div>

        @if ($movements->isEmpty())
            <x-ui.empty-state icon="clipboard-document-list" :title="__('Belum ada riwayat stok')" :description="__('Perubahan stok akan tercatat otomatis di sini.')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <th class="px-6 py-3">{{ __('Produk') }}</th>
                            <th class="px-4 py-3">{{ __('Jenis') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Jumlah') }}</th>
                            <th class="px-4 py-3">{{ __('Alasan') }}</th>
                            <th class="px-4 py-3">{{ __('Oleh') }}</th>
                            <th class="px-6 py-3">{{ __('Waktu') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($movements as $movement)
                            <tr wire:key="movement-{{ $movement->id }}">
                                <td class="px-6 py-3 font-medium text-zinc-800 dark:text-zinc-100">{{ $movement->product->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $this->movementTypeLabel($movement) }}</td>
                                <td class="px-4 py-3 text-right font-bold {{ $movement->quantity > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}
                                </td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $movement->reason }}</td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $movement->user?->name ?? '-' }}</td>
                                <td class="px-6 py-3 text-xs text-zinc-500 dark:text-zinc-400">{{ $movement->created_at?->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
