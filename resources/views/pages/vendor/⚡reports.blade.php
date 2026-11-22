<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Livewire\Component;

new class extends Component
{
    /** @var array<int, array{date: string, total: float, percent: float}> */
    public array $dailySales = [];

    /** @var array<int, array{name: string, quantity: int, revenue: float, percent: float}> */
    public array $topProducts = [];

    /** @var array<string, int> */
    public array $statusCounts = [];

    public float $totalRevenue = 0;

    public float $averageOrderValue = 0;

    public int $orderCount = 0;

    public function mount(): void
    {
        $user = auth()->user();
        $today = now()->startOfDay();

        $salesByDay = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.seller_id', $user->id)
            ->where('orders.status', '!=', OrderStatus::Cancelled)
            ->where('orders.created_at', '>=', $today->copy()->subDays(13))
            ->selectRaw('date(orders.created_at) as day, SUM(order_items.price * order_items.quantity) as total')
            ->groupByRaw('date(orders.created_at)')
            ->get()
            ->mapWithKeys(fn ($row) => [(string) $row->day => (float) $row->total]);

        $this->dailySales = [];

        for ($i = 13; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);

            $this->dailySales[] = [
                'date' => $date->format('d M'),
                'total' => (float) ($salesByDay->get($date->toDateString()) ?? 0),
                'percent' => 0.0,
            ];
        }

        $maxDaily = max(1.0, ...array_column($this->dailySales, 'total'));

        foreach ($this->dailySales as &$day) {
            $day['percent'] = round($day['total'] / $maxDaily * 100, 1);
        }
        unset($day);

        $topRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.seller_id', $user->id)
            ->where('orders.status', '!=', OrderStatus::Cancelled)
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as qty, SUM(order_items.price * order_items.quantity) as revenue')
            ->groupBy('order_items.product_id')
            ->orderByDesc('qty')
            ->limit(8)
            ->get();

        $productNames = Product::withTrashed()
            ->whereIn('id', $topRows->pluck('product_id'))
            ->pluck('name', 'id');

        $this->topProducts = $topRows->map(fn ($row) => [
            'name' => (string) ($productNames->get($row->product_id) ?? __('Produk #:id', ['id' => $row->product_id])),
            'quantity' => (int) $row->qty,
            'revenue' => (float) $row->revenue,
            'percent' => 0.0,
        ])->all();

        $maxQuantity = max(1, (int) (collect($this->topProducts)->max('quantity') ?? 0));

        foreach ($this->topProducts as &$product) {
            $product['percent'] = round($product['quantity'] / $maxQuantity * 100, 1);
        }
        unset($product);

        $this->statusCounts = $user->sellerOrders()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $completedOrders = $user->sellerOrders()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->with('items')
            ->get();

        $this->orderCount = $completedOrders->count();
        $this->totalRevenue = (float) $completedOrders->sum(fn (Order $order) => $order->totalAmount());
        $this->averageOrderValue = $this->orderCount > 0 ? $this->totalRevenue / $this->orderCount : 0.0;
    }
}; ?>

<div class="min-h-screen space-y-6 bg-zinc-50 p-4 dark:bg-zinc-950 sm:p-6 lg:p-8">
    <x-ui.page-header
        :eyebrow="__('Vendor / Analitik')"
        :title="__('Laporan Penjualan')"
        :description="__('Ringkasan performa penjualan kantin Anda berdasarkan data transaksi sebenarnya.')"
        icon="chart-bar"
    >
        <a href="{{ route('vendor.sales') }}" wire:navigate class="kk-btn-ghost">
            <flux:icon name="clipboard-document-list" class="size-4" />
            {{ __('Riwayat Penjualan') }}
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-dashboard.stat-card :label="__('Total Pendapatan')" :value="rupiah($totalRevenue)" icon="credit-card" tone="brand" :hint="__('Pesanan non-batal.')" />
        <x-dashboard.stat-card :label="__('Rata-rata per Pesanan')" :value="rupiah($averageOrderValue)" icon="shopping-bag" tone="violet" :hint="__('Dari :count pesanan.', ['count' => $orderCount])" />
        <x-dashboard.stat-card :label="__('Jumlah Pesanan')" :value="$orderCount" icon="clipboard-document-list" tone="blue" />
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="kk-card animate-fade-up p-6">
            <h2 class="kk-section-title">{{ __('Penjualan 14 Hari Terakhir') }}</h2>
            <p class="kk-muted mt-1">{{ __('Total nilai pesanan per hari (tidak termasuk yang dibatalkan).') }}</p>

            <div class="mt-6 space-y-3">
                @foreach ($dailySales as $day)
                    <div wire:key="daily-{{ $day['date'] }}" class="flex items-center gap-3">
                        <span class="w-14 shrink-0 text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $day['date'] }}</span>
                        <div class="h-3 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-emerald-500 transition-all duration-500" style="width: {{ $day['percent'] }}%"></div>
                        </div>
                        <span class="w-24 shrink-0 text-right text-xs font-semibold tabular-nums text-zinc-700 dark:text-zinc-200">{{ rupiah($day['total']) }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="kk-card animate-fade-up p-6">
            <h2 class="kk-section-title">{{ __('Produk Terlaris') }}</h2>
            <p class="kk-muted mt-1">{{ __('Produk dengan jumlah item terjual paling banyak.') }}</p>

            @if ($topProducts === [])
                <x-ui.empty-state icon="shopping-bag" :title="__('Belum ada penjualan')" :description="__('Data produk terlaris akan muncul setelah ada pesanan selesai.')" />
            @else
                <div class="mt-6 space-y-4">
                    @foreach ($topProducts as $product)
                        <div wire:key="top-{{ $product['name'] }}" class="space-y-1.5">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="truncate font-semibold text-zinc-800 dark:text-zinc-100">{{ $product['name'] }}</span>
                                <span class="shrink-0 text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $product['quantity'] }} {{ __('terjual') }} &middot; {{ rupiah($product['revenue']) }}
                                </span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-blue-600 transition-all duration-500" style="width: {{ $product['percent'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="kk-card animate-fade-up p-6">
        <h2 class="kk-section-title">{{ __('Distribusi Status Pesanan') }}</h2>
        <p class="kk-muted mt-1">{{ __('Komposisi seluruh pesanan yang pernah masuk ke kantin Anda.') }}</p>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (OrderStatus::cases() as $status)
                @php
                    $count = (int) ($statusCounts[$status->value] ?? 0);
                    $allOrders = array_sum($statusCounts);
                    $percent = $allOrders > 0 ? round($count / $allOrders * 100, 1) : 0.0;
                @endphp
                <div wire:key="status-{{ $status->value }}" class="rounded-2xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <x-ui.status-badge :status="$status" />
                    <p class="mt-3 text-2xl font-extrabold tabular-nums text-zinc-900 dark:text-white">{{ $count }}</p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                        <div class="h-full rounded-full bg-brand-500" style="width: {{ $percent }}%"></div>
                    </div>
                    <p class="kk-muted mt-1.5 text-xs">{{ $percent }}%</p>
                </div>
            @endforeach
        </div>
    </section>
</div>
