<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    public float $totalRevenue = 0;

    public float $revenueToday = 0;

    public int $orderCount = 0;

    public int $productsSold = 0;

    public int $vendorCount = 0;

    /**
     * @var Collection<int, array{vendor: string, orders: int, qty: int, total: float}>
     */
    public Collection $salesPerVendor;

    /**
     * @var Collection<int, array{product: string, qty: int, total: float}>
     */
    public Collection $topProducts;

    /**
     * @var Collection<int, array{date: string, qty: int, total: float}>
     */
    public Collection $salesByDay;

    /**
     * @var Collection<int, array{status: string, count: int}>
     */
    public Collection $statusDistribution;

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $orders = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->get();

        $today = now()->startOfDay();

        $this->totalRevenue = (float) $orders->sum(fn (Order $order) => $order->totalAmount());
        $this->revenueToday = (float) $orders
            ->filter(fn (Order $order) => $order->created_at !== null && $order->created_at->gte($today))
            ->sum(fn (Order $order) => $order->totalAmount());
        $this->orderCount = Order::query()->count();
        $this->vendorCount = User::query()->where('role', UserRole::Vendor)->count();

        $items = OrderItem::query()
            ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::Cancelled))
            ->with(['order.seller', 'product'])
            ->get();

        $this->productsSold = (int) $items->sum('quantity');

        $this->salesPerVendor = $items
            ->groupBy(fn (OrderItem $item) => $item->order->seller_id)
            ->map(fn (Collection $group, int $sellerId) => [
                'vendor' => $group->first()->order->seller?->name ?? '#'.$sellerId,
                'orders' => $group->pluck('order_id')->unique()->count(),
                'qty' => (int) $group->sum('quantity'),
                'total' => (float) $group->sum(fn (OrderItem $item) => $item->price * $item->quantity),
            ])
            ->sortByDesc('total')
            ->values();

        $this->topProducts = $items
            ->groupBy('product_id')
            ->map(fn (Collection $group, int $productId) => [
                'product' => $group->first()->product?->name ?? '#'.$productId,
                'qty' => (int) $group->sum('quantity'),
                'total' => (float) $group->sum(fn (OrderItem $item) => $item->price * $item->quantity),
            ])
            ->sortByDesc('qty')
            ->take(10)
            ->values();

        $salesByDate = $items->groupBy(
            fn (OrderItem $item) => $item->order->created_at?->toDateString() ?? '?'
        );
        $start = now()->startOfDay()->subDays(13);

        $this->salesByDay = collect(range(0, 13))
            ->map(function (int $offset) use ($start, $salesByDate): array {
                $date = $start->copy()->addDays($offset)->toDateString();
                $dayItems = $salesByDate->get($date, collect());

                return [
                    'date' => $date,
                    'qty' => (int) $dayItems->sum('quantity'),
                    'total' => (float) $dayItems->sum(fn (OrderItem $item) => $item->price * $item->quantity),
                ];
            })
            ->values();

        $this->statusDistribution = Order::query()
            ->get()
            ->groupBy(fn (Order $order) => $order->status->label())
            ->map(fn (Collection $group, string $status) => [
                'status' => $status,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values();
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Admin"
        :title="__('Laporan')"
        :description="__('Ringkasan performa penjualan global KantinKampus.')"
        icon="chart-bar"
    />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-dashboard.stat-card :label="__('Total pendapatan')" :value="rupiah($totalRevenue)" icon="banknotes" :hint="__('Tidak termasuk pesanan dibatalkan.')" />
        <x-dashboard.stat-card :label="__('Pendapatan hari ini')" :value="rupiah($revenueToday)" icon="sparkles" tone="amber" />
        <x-dashboard.stat-card :label="__('Jumlah pesanan')" :value="$orderCount" icon="clipboard-document-list" tone="blue" />
        <x-dashboard.stat-card :label="__('Produk terjual')" :value="$productsSold" icon="shopping-bag" tone="violet" />
        <x-dashboard.stat-card :label="__('Jumlah vendor')" :value="$vendorCount" icon="building-storefront" tone="brand" />
    </div>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Penjualan per Vendor') }}</h2>
            <p class="kk-muted mt-0.5">{{ __('Total omzet dari transaksi yang tidak dibatalkan.') }}</p>
        </div>
        @php($maxVendor = max(1.0, (float) $salesPerVendor->max('total')))
        @if ($salesPerVendor->isEmpty())
            <div class="p-5"><p class="kk-muted text-sm">{{ __('Belum ada data penjualan vendor.') }}</p></div>
        @else
            <div class="space-y-4 px-5 py-5">
                @foreach ($salesPerVendor as $item)
                    <div wire:key="vendor-{{ $item['vendor'] }}">
                        <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                            <span class="font-semibold text-zinc-800 dark:text-zinc-100">{{ $item['vendor'] }}</span>
                            <span class="shrink-0 font-bold tabular-nums text-zinc-900 dark:text-white">{{ rupiah($item['total']) }}</span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div class="h-2.5 rounded-full bg-gradient-to-r from-brand-500 to-emerald-500" style="width: {{ round(($item['total'] / $maxVendor) * 100, 2) }}%"></div>
                        </div>
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                            {{ __(':orders pesanan · :qty produk', ['orders' => $item['orders'], 'qty' => $item['qty']]) }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="kk-card animate-fade-up overflow-hidden">
            <div class="border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                <h2 class="kk-section-title">{{ __('Produk Terlaris') }}</h2>
                <p class="kk-muted mt-0.5">{{ __('10 produk dengan penjualan terbanyak.') }}</p>
            </div>
            @php($maxProduct = max(1, (int) $topProducts->max('qty')))
            @if ($topProducts->isEmpty())
                <div class="p-5"><p class="kk-muted text-sm">{{ __('Belum ada produk terjual.') }}</p></div>
            @else
                <div class="space-y-4 px-5 py-5">
                    @foreach ($topProducts as $item)
                        <div wire:key="product-{{ $item['product'] }}">
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                <span class="truncate font-medium text-zinc-800 dark:text-zinc-100">{{ $item['product'] }}</span>
                                <span class="shrink-0 font-semibold tabular-nums text-zinc-600 dark:text-zinc-300">{{ $item['qty'] }}×</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-2 rounded-full bg-violet-500" style="width: {{ round(($item['qty'] / $maxProduct) * 100, 2) }}%"></div>
                            </div>
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ rupiah($item['total']) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="kk-card animate-fade-up overflow-hidden">
            <div class="border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                <h2 class="kk-section-title">{{ __('Distribusi Status Pesanan') }}</h2>
                <p class="kk-muted mt-0.5">{{ __('Jumlah pesanan pada tiap tahap.') }}</p>
            </div>
            @php($maxStatus = max(1, (int) $statusDistribution->max('count')))
            @if ($statusDistribution->isEmpty())
                <div class="p-5"><p class="kk-muted text-sm">{{ __('Belum ada pesanan.') }}</p></div>
            @else
                <div class="space-y-4 px-5 py-5">
                    @foreach ($statusDistribution as $item)
                        <div wire:key="status-{{ $item['status'] }}">
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                <span class="font-medium text-zinc-800 dark:text-zinc-100">{{ $item['status'] }}</span>
                                <span class="font-semibold tabular-nums text-zinc-600 dark:text-zinc-300">{{ $item['count'] }}</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-2 rounded-full bg-sky-500" style="width: {{ round(($item['count'] / $maxStatus) * 100, 2) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Penjualan 14 Hari Terakhir') }}</h2>
            <p class="kk-muted mt-0.5">{{ __('Total omzet harian dari transaksi yang tidak dibatalkan.') }}</p>
        </div>
        @php($maxDay = max(1.0, (float) $salesByDay->max('total')))
        <div class="kk-scroll overflow-x-auto px-5 py-5">
            <div class="flex min-w-[720px] items-end gap-2">
                @foreach ($salesByDay as $item)
                    <div class="flex flex-1 flex-col items-center gap-2" wire:key="day-{{ $item['date'] }}">
                        <span class="text-[10px] font-semibold tabular-nums text-zinc-600 dark:text-zinc-300">
                            {{ $item['total'] > 0 ? number_format($item['total'] / 1000, 0, ',', '.') : '' }}
                        </span>
                        <div class="flex h-32 w-full items-end rounded-lg bg-zinc-100 dark:bg-zinc-800">
                            <div class="w-full rounded-lg bg-gradient-to-t from-brand-600 to-emerald-400" style="height: {{ $item['total'] > 0 ? max(4, round(($item['total'] / $maxDay) * 100, 2)) : 0 }}%"></div>
                        </div>
                        <span class="text-[10px] text-zinc-500 dark:text-zinc-400">{{ \Illuminate\Support\Carbon::parse($item['date'])->format('d/m') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>
