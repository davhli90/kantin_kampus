<?php

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\CompleteOrderAction;
use App\Actions\Orders\ConfirmOrderAction;
use App\Actions\Orders\MarkReadyAction;
use App\Actions\Orders\StartProcessingAction;
use App\Actions\Stock\AdjustStockAction;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    public int $productsCount = 0;

    public int $outOfStockCount = 0;

    public int $incomingOrders = 0;

    public int $processingOrders = 0;

    public int $readyOrders = 0;

    public float $salesToday = 0;

    public float $totalSales = 0;

    public int $lowStockCount = 0;

    public int $soldTodayCount = 0;

    /**
     * @var Collection<int, array{date: string, total: float}>
     */
    public Collection $salesChart;

    /**
     * @var Collection<int, Order>
     */
    public Collection $orders;

    /**
     * @var Collection<int, Product>
     */
    public Collection $products;

    public string $stockProductId = '';

    public int $stockAmount = 0;

    public string $stockReason = '';

    public function mount(): void
    {
        $this->refreshAll();
    }

    public function refreshAll(): void
    {
        $user = auth()->user();

        $this->products = $user->products()->get();
        $this->productsCount = $this->products->count();
        $this->outOfStockCount = $user->products()->where('stock', '=', 0)->count();
        $this->lowStockCount = $user->products()
            ->whereColumn('stock', '<=', 'min_stock')
            ->where('stock', '>', 0)
            ->count();

        $this->soldTodayCount = (int) OrderItem::query()
            ->whereHas('order', fn ($query) => $query
                ->where('seller_id', $user->id)
                ->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Completed])
                ->where('created_at', '>=', now()->startOfDay()))
            ->sum('quantity');

        $this->orders = $user->sellerOrders()
            ->whereIn('status', [
                OrderStatus::Pending,
                OrderStatus::Paid,
                OrderStatus::Confirmed,
                OrderStatus::Preparing,
                OrderStatus::Ready,
            ])
            ->with(['items.product'])
            ->orderByDesc('id')
            ->take(20)
            ->get();

        $this->incomingOrders = $user->sellerOrders()->whereIn('status', [OrderStatus::Pending, OrderStatus::Paid])->count();
        $this->processingOrders = $user->sellerOrders()->where('status', OrderStatus::Confirmed)->count();
        $this->readyOrders = $user->sellerOrders()->where('status', OrderStatus::Ready)->count();

        $this->salesToday = $user->sellerOrders()
            ->where('created_at', '>=', now()->startOfDay())
            ->get()
            ->sum(fn (Order $order) => $order->totalAmount());

        $this->totalSales = $user->sellerOrders()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->get()
            ->sum(fn (Order $order) => $order->totalAmount());

        $daily = OrderItem::query()
            ->whereHas('order', fn ($query) => $query
                ->where('seller_id', $user->id)
                ->where('status', '!=', OrderStatus::Cancelled))
            ->with('order')
            ->get()
            ->groupBy(fn (OrderItem $item) => $item->order->created_at?->format('Y-m-d') ?? '?');

        $this->salesChart = collect(range(6, 0))->map(function (int $daysAgo) use ($daily): array {
            $date = now()->subDays($daysAgo)->format('Y-m-d');

            return [
                'date' => $date,
                'total' => (float) ($daily->get($date)?->sum(fn (OrderItem $item) => $item->price * $item->quantity) ?? 0),
            ];
        });
    }

    public function confirmOrder(Order $order): void
    {
        $this->authorize('confirm', $order);
        (new ConfirmOrderAction)(auth()->user(), $order);
        $this->refreshAll();
        Flux::toast(variant: 'success', text: __('Pesanan dikonfirmasi.'));
    }

    public function startProcessing(Order $order): void
    {
        $this->authorize('startProcessing', $order);
        (new StartProcessingAction)(auth()->user(), $order);
        $this->refreshAll();
        Flux::toast(variant: 'success', text: __('Pesanan mulai diproses.'));
    }

    public function markReady(Order $order): void
    {
        $this->authorize('markReady', $order);
        (new MarkReadyAction)(auth()->user(), $order);
        $this->refreshAll();
        Flux::toast(variant: 'success', text: __('Pesanan siap diambil.'));
    }

    public function completeOrder(Order $order): void
    {
        $this->authorize('complete', $order);
        (new CompleteOrderAction)(auth()->user(), $order);
        $this->refreshAll();
        Flux::toast(variant: 'success', text: __('Pesanan selesai.'));
    }

    public function cancelOrder(Order $order): void
    {
        $this->authorize('cancel', $order);
        (new CancelOrderAction)(auth()->user(), $order);
        $this->refreshAll();
        Flux::toast(variant: 'warning', text: __('Pesanan dibatalkan.'));
    }

    public function adjustStock(): void
    {
        $amount = (int) $this->stockAmount;

        if ($amount === 0) {
            $this->stockReason = '';

            return;
        }

        (new AdjustStockAction)(auth()->user(), (int) $this->stockProductId, $amount, $this->stockReason !== '' ? $this->stockReason : __('Penyesuaian manual'));
        $this->stockProductId = '';
        $this->stockAmount = 0;
        $this->stockReason = '';
        $this->refreshAll();
        Flux::toast(variant: 'success', text: __('Stok diperbarui.'));
    }
}; ?>

<div class="min-h-screen space-y-6">
        <x-ui.page-header
            eyebrow="Dashboard Penjual"
            :title="__('Selamat datang, :name', ['name' => auth()->user()->name])"
            :description="__('Pantau pesanan, stok, dan penjualan kantin Anda secara real-time.')"
            icon="building-storefront"
        >
            <a href="{{ route('vendor.products.create') }}" wire:navigate class="kk-btn-primary">
                <flux:icon name="plus-circle" class="size-4" /> {{ __('Tambah Produk') }}
            </a>
            <a href="{{ route('vendor.reports') }}" wire:navigate class="kk-btn-ghost">
                <flux:icon name="chart-bar" class="size-4" /> {{ __('Laporan') }}
            </a>
        </x-ui.page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.stat-card :label="__('Total produk')" :value="$productsCount" icon="squares-2x2" tone="brand" />
            <x-dashboard.stat-card :label="__('Stok menipis')" :value="$lowStockCount" icon="archive-box" tone="amber" :hint="__('Segera lakukan penambahan stok.')" />
            <x-dashboard.stat-card :label="__('Stok habis')" :value="$outOfStockCount" icon="x-circle" tone="rose" />
            <x-dashboard.stat-card :label="__('Pesanan masuk')" :value="$incomingOrders" icon="inbox-arrow-down" tone="blue" :hint="__('Menunggu konfirmasi Anda.')" />
            <x-dashboard.stat-card :label="__('Diproses')" :value="$processingOrders" icon="clock" tone="violet" />
            <x-dashboard.stat-card :label="__('Siap diambil')" :value="$readyOrders" icon="check-circle" tone="brand" />
            <x-dashboard.stat-card :label="__('Terjual hari ini')" :value="$soldTodayCount" icon="shopping-bag" tone="amber" />
            <x-dashboard.stat-card :label="__('Penjualan hari ini')" :value="rupiah($salesToday)" icon="banknotes" tone="brand" />
        </div>

        <section class="kk-card animate-fade-up p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="kk-section-title">{{ __('Grafik Penjualan 7 Hari') }}</h2>
                    <p class="kk-muted mt-0.5">{{ __('Total omzet harian dari transaksi yang berhasil.') }}</p>
                </div>
                <span class="kk-chip bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">
                    {{ __('Total') }}: {{ rupiah($totalSales) }}
                </span>
            </div>
            <div class="mt-6 flex h-40 items-end gap-2 sm:gap-4">
                @php $maxChart = max(1, (float) $salesChart->max('total')); @endphp
                @foreach ($salesChart as $point)
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2" wire:key="chart-{{ $point['date'] }}">
                        <span class="text-[10px] font-semibold text-zinc-500 opacity-0 transition group-hover:opacity-100 dark:text-zinc-400">
                            {{ $point['total'] > 0 ? rupiah($point['total']) : '-' }}
                        </span>
                        <div
                            class="w-full max-w-12 rounded-t-lg bg-gradient-to-t from-brand-600 to-brand-400 transition-all duration-500 group-hover:from-brand-500 group-hover:to-brand-300"
                            style="height: {{ max(3, (int) round(($point['total'] / $maxChart) * 100)) }}%"
                            title="{{ $point['date'] }}"
                        ></div>
                        <span class="text-[10px] font-medium text-zinc-400">{{ \Illuminate\Support\Str::limit($point['date'], 5, '') }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="grid gap-4 xl:grid-cols-3">
            <div class="space-y-4">
                <section class="kk-card animate-fade-up p-5 sm:p-6" wire:poll="refreshAll">
                    <flux:heading size="lg">{{ __('Pesanan Masuk') }}</flux:heading>
                    <div class="mt-5 divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($orders as $order)
                            @php
                                $itemsLabel = $order->items->map(fn ($item) => $item->product->name.' ×'.$item->quantity)->join(', ');
                            @endphp

                            <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($order->queue_number)
                                            <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-bold tracking-wide text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">#{{ $order->queue_number }}</span>
                                        @endif
                                        <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ __('Pesanan :id', ['id' => $order->id]) }}</span>
                                    </div>
                                    <p class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $itemsLabel }}</p>
                                    <p class="mt-1 text-xs font-medium {{ $order->status->labelColor() }}">
                                        {{ $order->status->label() }}
                                        @if (in_array($order->status, [OrderStatus::Pending, OrderStatus::Paid, OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Ready], true))
                                            · {{ __('Perkiraan siap: :time', ['time' => $order->estimateReadyAt()->format('H:i')]) }}
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-zinc-900 dark:text-zinc-100">
                                        {{ __('Rp ') }}{{ number_format($order->totalAmount(), 0, ',', '.') }}
                                    </span>
                                    <div class="flex gap-2">
                                        @if ($order->status === OrderStatus::Paid)
                                            <button type="button" wire:click="confirmOrder({{ $order->id }})"
                                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                                            >
                                                {{ __('Konfirmasi') }}
                                            </button>
                                        @elseif ($order->status === OrderStatus::Confirmed)
                                            <button type="button" wire:click="startProcessing({{ $order->id }})"
                                                class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-500"
                                            >
                                                {{ __('Mulai') }}
                                            </button>
                                        @elseif ($order->status === OrderStatus::Preparing)
                                            <button type="button" wire:click="markReady({{ $order->id }})"
                                                class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500"
                                            >
                                                {{ __('Siap') }}
                                            </button>
                                        @elseif ($order->status === OrderStatus::Ready)
                                            <button type="button" wire:click="completeOrder({{ $order->id }})"
                                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                                            >
                                                {{ __('Selesai') }}
                                            </button>
                                        @endif
                                        @if ($order->isCancellable())
                                            <button type="button" wire:click="cancelOrder({{ $order->id }})"
                                                class="rounded-lg border border-red-300 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30"
                                            >
                                                {{ __('Batalkan') }}
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($orders->isEmpty())
                        <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Tidak ada pesanan yang masuk sekarang.') }}</p>
                    @endif
                </section>
            </div>

            <div class="space-y-4">
                <section class="kk-card animate-fade-up p-5 sm:p-6">
                    <flux:heading size="lg">{{ __('Ringkasan Produk') }}</flux:heading>
                    <div class="mt-5 divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($products as $product)
                            <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $product->name }}</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $product->category->name }} · {{ __('Harga: Rp ') . number_format((float) $product->price, 0, ',', '.') }}
                                    </p>
                                </div>
                                <span class="text-sm font-medium {{ $product->stock > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ __('Stok: :stock', ['stock' => $product->stock]) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                    @if ($products->isEmpty())
                        <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Belum ada produk. Tambahkan produk terlebih dahulu.') }}</p>
                    @endif
                </section>

                <section class="kk-card animate-fade-up p-5 sm:p-6">
                    <flux:heading size="lg">{{ __('Laporan Penjualan') }}</flux:heading>
                    <div class="mt-5 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <span class="text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ __('Total') }}</span>
                            <span class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ __('Rp ') }}{{ number_format($totalSales, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <span class="text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ __('Sedang dikerjakan') }}</span>
                            <span class="text-sm font-semibold {{ $processingOrders > 0 ? 'text-blue-600 dark:text-blue-400' : 'text-zinc-400' }}">{{ $processingOrders }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <span class="text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ __('Siap diambil') }}</span>
                            <span class="text-sm font-semibold {{ $readyOrders > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-400' }}">{{ $readyOrders }}</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <section class="kk-card animate-fade-up p-5 sm:p-6">
            <flux:heading size="lg">{{ __('Atur Stok') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Tambah atau kurangi stok produk Anda (nol terbatas produk yang bisa dipesan).') }}</flux:text>

            <form wire:submit="adjustStock" class="mt-5 grid gap-4 sm:grid-cols-[1fr_140px_1fr_auto]">
                <flux:select wire:model="stockProductId" class="w-full">
                    <flux:select.option value=""></flux:select.option>
                    @foreach ($products as $product)
                        <flux:select.option value="{{ $product->id }}">
                            {{ $product->name }} (Stok: {{ $product->stock }})
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input type="number" wire:model="stockAmount" placeholder="{{ __('Jumlah') }}" min="-1000" class="w-full" />
                <flux:input type="text" wire:model="stockReason" placeholder="{{ __('Alasan') }}" class="w-full" />

                <button type="submit"
                    class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-50"
                >
                    {{ __('Atur') }}
                </button>
            </form>

            <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($products->filter(fn ($product) => $product->stockMovements()->count() > 0)->take(10) as $product)
                    <div class="flex flex-wrap items-center justify-between gap-4 py-3">
                        <p class="text-sm text-zinc-700 dark:text-zinc-200">{{ $product->name }}</p>
                        <div class="space-y-1 text-xs">
                            @foreach ($product->stockMovements()->orderByDesc('id')->limit(5)->get() as $movement)
                                <p class="flex gap-3 text-zinc-500 dark:text-zinc-400">
                                    <span class="font-medium {{ $movement->quantity > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                        {{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}
                                    </span>
                                    <span>{{ $movement->reason }}</span>
                                    <span>{{ $movement->created_at?->format('d M Y H:i') }}</span>
                                </p>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
</div>
