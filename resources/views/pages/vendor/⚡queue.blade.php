<?php

use App\Actions\Orders\ConfirmOrderAction;
use App\Actions\Orders\MarkReadyAction;
use App\Actions\Orders\StartProcessingAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /** @var Collection<int, Order> */
    public Collection $activeOrders;

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->activeOrders = auth()->user()->sellerOrders()
            ->whereIn('status', [
                OrderStatus::Pending,
                OrderStatus::Paid,
                OrderStatus::Confirmed,
                OrderStatus::Preparing,
            ])
            ->with(['items.product', 'user'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Posisi pesanan di dalam antrean aktif penjual yang sama (1-based).
     */
    public function queuePosition(Order $order): int
    {
        return 1 + $this->activeOrders->filter(fn (Order $other) => $other->id < $order->id)->count();
    }

    /**
     * Estimasi waktu pesanan mulai diproses, yaitu setelah antrean sebelumnya selesai.
     */
    public function estimateStartAt(Order $order): string
    {
        $minutesAhead = $this->activeOrders
            ->filter(fn (Order $other) => $other->id < $order->id)
            ->sum(fn (Order $other) => $other->estimateTotalMinutes());

        return now()->addMinutes($minutesAhead)->format('H:i');
    }

    public function confirmOrder(Order $order): void
    {
        $this->authorize('confirm', $order);

        (new ConfirmOrderAction)(auth()->user(), $order);
        $this->refreshData();

        Flux::toast(variant: 'success', text: __('Pesanan :queue dikonfirmasi.', ['queue' => $order->queue_number ?? $order->id]));
    }

    public function startProcessing(Order $order): void
    {
        $this->authorize('startProcessing', $order);

        (new StartProcessingAction)(auth()->user(), $order);
        $this->refreshData();

        Flux::toast(variant: 'success', text: __('Pesanan mulai diproses.'));
    }

    public function markReady(Order $order): void
    {
        $this->authorize('markReady', $order);

        (new MarkReadyAction)(auth()->user(), $order);
        $this->refreshData();

        Flux::toast(variant: 'success', text: __('Pesanan dinyatakan siap diambil.'));
    }
}; ?>

<div class="min-h-screen space-y-6 bg-zinc-50 p-4 dark:bg-zinc-950 sm:p-6 lg:p-8" wire:poll.10s="refreshData">
    <x-ui.page-header
        :eyebrow="__('Vendor / Antrean')"
        :title="__('Antrean Pesanan')"
        :description="__('Urutan pengerjaan pesanan aktif beserta estimasi waktu mulai dan selesai.')"
        icon="queue-list"
    >
        <a href="{{ route('vendor.orders') }}" wire:navigate class="kk-btn-ghost">
            <flux:icon name="inbox-arrow-down" class="size-4" />
            {{ __('Pesanan Masuk') }}
        </a>
        <a href="{{ route('vendor.ready') }}" wire:navigate class="kk-btn-soft">
            <flux:icon name="check-circle" class="size-4" />
            {{ __('Siap Diambil') }}
        </a>
    </x-ui.page-header>

    <div class="kk-card animate-fade-up flex flex-wrap items-center justify-between gap-3 p-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 dark:text-brand-400">{{ __('Total antrean aktif') }}</p>
            <p class="mt-1 text-3xl font-extrabold tabular-nums text-zinc-900 dark:text-white">{{ $activeOrders->count() }}</p>
        </div>
        <p class="kk-muted max-w-sm text-xs">{{ __('Antrean diurutkan berdasarkan pesanan terlama yang belum selesai. Estimasi dapat berubah saat ada pesanan baru.') }}</p>
    </div>

    @if ($activeOrders->isEmpty())
        <x-ui.empty-state icon="queue-list" :title="__('Antrean kosong')" :description="__('Tidak ada pesanan yang sedang menunggu atau diproses saat ini.')">
            <a href="{{ route('vendor.orders') }}" wire:navigate class="kk-btn-soft">{{ __('Lihat Pesanan Masuk') }}</a>
        </x-ui.empty-state>
    @else
        <div class="space-y-4">
            @foreach ($activeOrders as $order)
                @php
                    $position = $this->queuePosition($order);
                    $isCurrent = $position === 1;
                @endphp
                <article wire:key="queue-{{ $order->id }}" class="kk-card kk-card-hover animate-fade-up flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:p-6 {{ $isCurrent ? 'ring-2 ring-brand-500/40' : '' }}">
                    <div class="flex items-center gap-4 sm:w-64">
                        <div class="{{ $isCurrent ? 'bg-brand-600 text-white' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200' }} flex size-16 shrink-0 flex-col items-center justify-center rounded-2xl">
                            <span class="text-[10px] font-bold uppercase tracking-widest opacity-80">{{ __('Antrean') }}</span>
                            <span class="text-lg font-extrabold tabular-nums">{{ $order->queue_number ?? '#'.$order->id }}</span>
                        </div>
                        <div>
                            <p class="kk-muted text-xs">{{ __('Posisi ke') }}</p>
                            <p class="text-2xl font-extrabold tabular-nums text-zinc-900 dark:text-white">{{ $position }}</p>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-zinc-900 dark:text-white">{{ __('Pesanan #:id', ['id' => $order->id]) }}</h2>
                            <x-ui.status-badge :status="$order->status" />
                            @if ($isCurrent)
                                <span class="kk-chip bg-brand-100 text-brand-700 ring-1 ring-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-500/25">{{ __('Sedang diproses') }}</span>
                            @endif
                        </div>
                        <p class="kk-muted mt-2 truncate text-xs">
                            {{ $order->user->name ?? '-' }} &middot;
                            @foreach ($order->items as $item)
                                {{ $item->quantity }}&times; {{ $item->product->name ?? __('Produk') }}@if (! $loop->last), @endif
                            @endforeach
                        </p>
                        <div class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-xs">
                            <p class="text-zinc-600 dark:text-zinc-300">
                                <flux:icon name="clock" class="mr-1 inline size-3.5" />
                                {{ __('Mulai diproses: :time', ['time' => $this->estimateStartAt($order)]) }}
                            </p>
                            <p class="text-zinc-600 dark:text-zinc-300">
                                <flux:icon name="check-circle" class="mr-1 inline size-3.5" />
                                {{ __('Estimasi siap: :time', ['time' => $order->estimateReadyAt()->format('H:i')]) }}
                            </p>
                            <p class="text-zinc-600 dark:text-zinc-300">
                                <flux:icon name="clock" class="mr-1 inline size-3.5" />
                                {{ __(':minutes menit pengerjaan', ['minutes' => $order->estimateTotalMinutes()]) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:justify-end">
                        @if ($order->status === OrderStatus::Paid)
                            <flux:button variant="primary" size="sm" wire:click="confirmOrder({{ $order->id }})">
                                <flux:icon name="check" class="size-4" /> {{ __('Konfirmasi') }}
                            </flux:button>
                        @elseif ($order->status === OrderStatus::Confirmed)
                            <flux:button variant="primary" size="sm" wire:click="startProcessing({{ $order->id }})">
                                <flux:icon name="sparkles" class="size-4" /> {{ __('Mulai Proses') }}
                            </flux:button>
                        @elseif ($order->status === OrderStatus::Preparing)
                            <flux:button variant="primary" size="sm" wire:click="markReady({{ $order->id }})">
                                <flux:icon name="check-circle" class="size-4" /> {{ __('Tandai Siap') }}
                            </flux:button>
                        @else
                            <p class="kk-muted self-center text-xs">{{ __('Menunggu pembayaran.') }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
