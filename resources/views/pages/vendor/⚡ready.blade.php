<?php

use App\Actions\Orders\CompleteOrderAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /** @var Collection<int, Order> */
    public Collection $readyOrders;

    /** @var Collection<int, Order> */
    public Collection $recentCompleted;

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->readyOrders = auth()->user()->sellerOrders()
            ->where('status', OrderStatus::Ready)
            ->with(['items.product', 'user'])
            ->orderBy('id')
            ->get();

        $this->recentCompleted = auth()->user()->sellerOrders()
            ->where('status', OrderStatus::Completed)
            ->with(['items.product', 'user'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }

    public function completeOrder(Order $order): void
    {
        $this->authorize('complete', $order);

        (new CompleteOrderAction)(auth()->user(), $order);
        $this->refreshData();

        Flux::toast(variant: 'success', text: __('Pesanan :queue selesai. Untuk :name.', [
            'queue' => $order->queue_number ?? $order->id,
            'name' => $order->user->name ?? '-',
        ]));
    }
}; ?>

<div class="min-h-screen space-y-6 bg-zinc-50 p-4 dark:bg-zinc-950 sm:p-6 lg:p-8">
    <x-ui.page-header
        :eyebrow="__('Vendor / Penyelesaian')"
        :title="__('Pesanan Siap Diambil')"
        :description="__('Pesanan yang sudah siap diserahkan kepada mahasiswa. Selesaikan setelah barang diambil.')"
        icon="check-circle"
    >
        <a href="{{ route('vendor.queue') }}" wire:navigate class="kk-btn-ghost">
            <flux:icon name="queue-list" class="size-4" />
            {{ __('Antrean Pesanan') }}
        </a>
        <a href="{{ route('vendor.sales') }}" wire:navigate class="kk-btn-soft">
            <flux:icon name="clipboard-document-list" class="size-4" />
            {{ __('Riwayat Penjualan') }}
        </a>
    </x-ui.page-header>

    <section class="space-y-4">
        <div class="flex items-center gap-3">
            <h2 class="kk-section-title">{{ __('Menunggu Diambil') }}</h2>
            <span class="kk-chip bg-brand-100 text-brand-700 ring-1 ring-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-500/25">
                {{ $readyOrders->count() }}
            </span>
        </div>

        @if ($readyOrders->isEmpty())
            <x-ui.empty-state icon="check-circle" :title="__('Tidak ada pesanan siap diambil')" :description="__('Pesanan yang dinyatakan siap akan tampil di sini.')" />
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($readyOrders as $order)
                    <article wire:key="ready-{{ $order->id }}" class="kk-card kk-card-hover animate-fade-up animate-pop flex flex-col gap-4 p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-600 text-sm font-extrabold tracking-wide text-white">
                                    {{ $order->queue_number ?? '#'.$order->id }}
                                </span>
                                <div>
                                    <h3 class="font-bold text-zinc-900 dark:text-white">{{ $order->user->name ?? __('Mahasiswa') }}</h3>
                                    <p class="kk-muted text-xs">{{ __('Pesanan #:id', ['id' => $order->id]) }} &middot; {{ $order->created_at?->format('H:i') ?? '-' }}</p>
                                </div>
                            </div>
                            <x-ui.status-badge :status="$order->status" />
                        </div>

                        <ul class="space-y-1 rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800/50">
                            @foreach ($order->items as $item)
                                <li wire:key="ready-{{ $order->id }}-item-{{ $item->id }}" class="flex justify-between text-sm text-zinc-700 dark:text-zinc-200">
                                    <span>{{ $item->quantity }}&times; {{ $item->product->name ?? __('Produk') }}</span>
                                    <span class="font-semibold">{{ rupiah($item->price * $item->quantity) }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="flex items-center justify-between gap-3">
                            <p class="text-lg font-extrabold text-zinc-900 dark:text-white">{{ rupiah($order->totalAmount()) }}</p>
                            <flux:button variant="primary" size="sm" wire:click="completeOrder({{ $order->id }})" data-test="complete-order-button">
                                <flux:icon name="check-circle" class="size-4" />
                                {{ __('Selesaikan') }}
                            </flux:button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="border-b border-zinc-200 p-6 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Pesanan Baru Selesai') }}</h2>
            <p class="kk-muted mt-1">{{ __('10 pesanan terakhir yang telah diselesaikan.') }}</p>
        </div>

        @if ($recentCompleted->isEmpty())
            <x-ui.empty-state icon="clipboard-document-list" :title="__('Belum ada pesanan selesai')" :description="__('Riwayat penyelesaian pesanan akan tampil di sini.')" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <th class="px-6 py-3">{{ __('Antrean') }}</th>
                            <th class="px-4 py-3">{{ __('Pembeli') }}</th>
                            <th class="px-4 py-3">{{ __('Item') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Total') }}</th>
                            <th class="px-6 py-3">{{ __('Waktu') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($recentCompleted as $order)
                            <tr wire:key="completed-{{ $order->id }}">
                                <td class="px-6 py-3 font-bold text-zinc-800 dark:text-zinc-100">{{ $order->queue_number ?? '#'.$order->id }}</td>
                                <td class="px-4 py-3 text-zinc-700 dark:text-zinc-200">{{ $order->user->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-xs text-zinc-500 dark:text-zinc-400">
                                    @foreach ($order->items as $item)
                                        {{ $item->quantity }}&times; {{ $item->product->name ?? __('Produk') }}@if (! $loop->last), @endif
                                    @endforeach
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-zinc-800 dark:text-zinc-100">{{ rupiah($order->totalAmount()) }}</td>
                                <td class="px-6 py-3 text-xs text-zinc-500 dark:text-zinc-400">{{ $order->created_at?->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
