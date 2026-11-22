<?php

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\CompleteOrderAction;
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
    public Collection $orders;

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->orders = auth()->user()->sellerOrders()
            ->whereIn('status', [
                OrderStatus::Pending,
                OrderStatus::Paid,
                OrderStatus::Confirmed,
                OrderStatus::Preparing,
                OrderStatus::Ready,
            ])
            ->with(['items.product', 'user'])
            ->orderBy('id')
            ->get();
    }

    public function confirmOrder(Order $order): void
    {
        $this->authorize('confirm', $order);

        (new ConfirmOrderAction)(auth()->user(), $order);
        $this->refreshData();

        Flux::toast(variant: 'success', text: __('Pesanan :queue dikonfirmasi.', ['queue' => $order->queue_number ?? __('Pesanan :id', ['id' => $order->id])]));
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

    public function completeOrder(Order $order): void
    {
        $this->authorize('complete', $order);

        (new CompleteOrderAction)(auth()->user(), $order);
        $this->refreshData();

        Flux::toast(variant: 'success', text: __('Pesanan selesai.'));
    }

    public function cancelOrder(Order $order): void
    {
        $this->authorize('cancel', $order);

        (new CancelOrderAction)(auth()->user(), $order);
        $this->refreshData();

        Flux::toast(variant: 'warning', text: __('Pesanan dibatalkan.'));
    }
}; ?>

<div class="min-h-screen space-y-6 bg-zinc-50 p-4 dark:bg-zinc-950 sm:p-6 lg:p-8" wire:poll.10s="refreshData">
    <x-ui.page-header
        :eyebrow="__('Vendor / Pesanan')"
        :title="__('Pesanan Masuk')"
        :description="__('Kelola pesanan mahasiswa dari menunggu pembayaran hingga siap diambil. Datenya diperbarui otomatis.')"
        icon="inbox-arrow-down"
    >
        <a href="{{ route('vendor.queue') }}" wire:navigate class="kk-btn-soft">
            <flux:icon name="queue-list" class="size-4" />
            {{ __('Lihat Antrean') }}
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat-card :label="__('Menunggu')" :value="$orders->filter(fn (Order $o) => in_array($o->status, [OrderStatus::Pending, OrderStatus::Paid], true))->count()" icon="clock" tone="amber" />
        <x-dashboard.stat-card :label="__('Dikonfirmasi')" :value="$orders->where('status', OrderStatus::Confirmed)->count()" icon="check-circle" tone="blue" />
        <x-dashboard.stat-card :label="__('Diproses')" :value="$orders->where('status', OrderStatus::Preparing)->count()" icon="cog" tone="violet" />
        <x-dashboard.stat-card :label="__('Siap Diambil')" :value="$orders->where('status', OrderStatus::Ready)->count()" icon="shopping-bag" tone="brand" />
    </div>

    @if ($orders->isEmpty())
        <x-ui.empty-state icon="inbox" :title="__('Belum ada pesanan aktif')" :description="__('Pesanan baru akan muncul di sini secara otomatis.')" />
    @else
        <div class="space-y-4">
            @foreach ($orders as $order)
                <article wire:key="order-{{ $order->id }}" class="kk-card kk-card-hover animate-fade-up p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($order->queue_number)
                                    <span class="rounded-lg bg-zinc-900 px-2.5 py-1 text-xs font-extrabold tracking-widest text-white dark:bg-white dark:text-zinc-900">{{ $order->queue_number }}</span>
                                @endif
                                <h2 class="text-base font-bold text-zinc-900 dark:text-white">{{ __('Pesanan #:id', ['id' => $order->id]) }}</h2>
                                <x-ui.status-badge :status="$order->status" />
                            </div>
                            <p class="kk-muted mt-2 text-xs">
                                {{ __('Pembeli: :name', ['name' => $order->user->name ?? '-']) }}
                                &middot; {{ $order->created_at?->format('d M Y H:i') ?? '-' }}
                            </p>
                            <ul class="mt-3 space-y-1">
                                @foreach ($order->items as $item)
                                    <li wire:key="order-{{ $order->id }}-item-{{ $item->id }}" class="text-sm text-zinc-700 dark:text-zinc-200">
                                        <span class="font-semibold">{{ $item->quantity }}&times;</span>
                                        {{ $item->product->name ?? __('Produk') }}
                                        <span class="text-zinc-400 dark:text-zinc-500">({{ rupiah($item->price) }})</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-extrabold text-zinc-900 dark:text-white">{{ rupiah($order->totalAmount()) }}</p>
                            <p class="kk-muted mt-1 text-xs">{{ __('Estimasi siap: :time', ['time' => $order->estimateReadyAt()->format('H:i')]) }}</p>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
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
                        @elseif ($order->status === OrderStatus::Ready)
                            <flux:button variant="primary" size="sm" wire:click="completeOrder({{ $order->id }})">
                                <flux:icon name="check-circle" class="size-4" /> {{ __('Selesaikan') }}
                            </flux:button>
                        @endif

                        @if ($order->isCancellable())
                            <flux:button variant="danger" size="sm" wire:click="cancelOrder({{ $order->id }})" wire:confirm="{{ __('Batalkan pesanan ini?') }}">
                                <flux:icon name="x-mark" class="size-4" /> {{ __('Batalkan') }}
                            </flux:button>
                        @endif

                        @if (in_array($order->status, [OrderStatus::Pending, OrderStatus::Paid], true))
                            <p class="kk-muted self-center text-xs">{{ __('Menunggu pembayaran mahasiswa.') }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
