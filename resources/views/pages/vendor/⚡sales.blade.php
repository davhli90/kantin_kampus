<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /** @var Collection<int, Order> */
    public Collection $orders;

    public float $totalRevenue = 0;

    public int $completedCount = 0;

    public int $cancelledCount = 0;

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->orders = auth()->user()->sellerOrders()
            ->whereIn('status', [OrderStatus::Completed, OrderStatus::Cancelled])
            ->with(['items.product', 'user'])
            ->orderByDesc('id')
            ->get();

        $completed = $this->orders->filter(fn (Order $order) => $order->status !== OrderStatus::Cancelled);

        $this->completedCount = $completed->count();
        $this->cancelledCount = $this->orders->count() - $this->completedCount;
        $this->totalRevenue = (float) $completed->sum(fn (Order $order) => $order->totalAmount());
    }
}; ?>

<div class="min-h-screen space-y-6 bg-zinc-50 p-4 dark:bg-zinc-950 sm:p-6 lg:p-8">
    <x-ui.page-header
        :eyebrow="__('Vendor / Riwayat')"
        :title="__('Riwayat Penjualan')"
        :description="__('Catatan transaksi yang selesai maupun dibatalkan dari kantin Anda.')"
        icon="clipboard-document-list"
    >
        <a href="{{ route('vendor.reports') }}" wire:navigate class="kk-btn-soft">
            <flux:icon name="chart-bar" class="size-4" />
            {{ __('Laporan Penjualan') }}
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-dashboard.stat-card :label="__('Total Pendapatan')" :value="rupiah($totalRevenue)" icon="credit-card" tone="brand" :hint="__('Dari pesanan selesai, tidak termasuk yang dibatalkan.')" />
        <x-dashboard.stat-card :label="__('Pesanan Selesai')" :value="$completedCount" icon="check-circle" tone="blue" />
        <x-dashboard.stat-card :label="__('Pesanan Dibatalkan')" :value="$cancelledCount" icon="x-mark" tone="rose" />
    </div>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="border-b border-zinc-200 p-6 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Daftar Transaksi') }}</h2>
            <p class="kk-muted mt-1">{{ __('Menampilkan :count transaksi terakhir.', ['count' => $orders->count()]) }}</p>
        </div>

        @if ($orders->isEmpty())
            <x-ui.empty-state icon="clipboard-document-list" :title="__('Belum ada riwayat penjualan')" :description="__('Transaksi selesai atau dibatalkan akan tampil di sini.')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <th class="px-6 py-3">{{ __('Tanggal') }}</th>
                            <th class="px-4 py-3">{{ __('Antrean') }}</th>
                            <th class="px-4 py-3">{{ __('Pembeli') }}</th>
                            <th class="px-4 py-3">{{ __('Item') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Total') }}</th>
                            <th class="px-6 py-3">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($orders as $order)
                            <tr wire:key="sale-{{ $order->id }}">
                                <td class="px-6 py-3 text-xs text-zinc-500 dark:text-zinc-400">{{ $order->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td class="px-4 py-3 font-bold text-zinc-800 dark:text-zinc-100">{{ $order->queue_number ?? '#'.$order->id }}</td>
                                <td class="px-4 py-3 text-zinc-700 dark:text-zinc-200">{{ $order->user->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-xs text-zinc-500 dark:text-zinc-400">
                                    @foreach ($order->items as $item)
                                        {{ $item->quantity }}&times; {{ $item->product->name ?? __('Produk') }}@if (! $loop->last), @endif
                                    @endforeach
                                </td>
                                <td class="px-4 py-3 text-right font-semibold {{ $order->status === OrderStatus::Cancelled ? 'text-zinc-400 line-through dark:text-zinc-500' : 'text-zinc-900 dark:text-white' }}">
                                    {{ rupiah($order->totalAmount()) }}
                                </td>
                                <td class="px-6 py-3"><x-ui.status-badge :status="$order->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
