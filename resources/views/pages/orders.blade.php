<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, Order>
     */
    public Collection $orders;

    public function mount(): void
    {
        $this->orders = auth()->user()->orders()
            ->with(['items.product', 'payment'])
            ->orderByDesc('id')
            ->take(20)
            ->get();
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Pesanan"
        :title="__('Riwayat Pesanan')"
        :description="__('Semua pesananmu tersimpan penuh dengan status, antrean, dan estimasi.')"
        icon="clipboard-document-list"
    >
        <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-soft">
            <flux:icon name="plus" class="size-4" />
            {{ __('Pesan Lagi') }}
        </a>
    </x-ui.page-header>

    @if ($orders->isEmpty())
        <x-ui.empty-state
            icon="clipboard-document-list"
            :title="__('Belum ada pesanan')"
            :description="__('Mulai jelajahi katalog dan pesan menu favoritmu dari kantin kampus.')"
        >
            <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-primary">
                {{ __('Pesankan dari Katalog') }}
            </a>
        </x-ui.empty-state>
    @else
        <div class="space-y-4">
            @foreach ($orders as $order)
                @php
                    $steps = array_values(array_filter(
                        OrderStatus::cases(),
                        fn (OrderStatus $status) => $status !== OrderStatus::Cancelled,
                    ));
                    $currentIndex = array_search($order->status, $steps, true);
                @endphp

                <a
                    href="{{ route('mahasiswa.orders.detail', $order) }}"
                    wire:navigate
                    wire:key="{{ $order->id }}"
                    class="kk-card kk-card-hover group animate-fade-up block overflow-hidden"
                >
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-zinc-100 p-5 dark:border-zinc-800">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($order->queue_number)
                                    <span class="kk-chip bg-brand-600 text-white shadow-sm shadow-brand-600/25">
                                        <flux:icon name="inbox" class="size-3.5" />
                                        #{{ $order->queue_number }}
                                    </span>
                                @endif
                                <h2 class="text-base font-extrabold text-zinc-900 dark:text-white">
                                    {{ __('Pesanan :id', ['id' => $order->id]) }}
                                </h2>
                            </div>
                            <p class="kk-muted mt-1.5 inline-flex items-center gap-1.5 text-xs">
                                <flux:icon name="clock" class="size-3.5" />
                                {{ $order->created_at?->format('d M Y H:i') }}
                            </p>
                        </div>

                        <div class="flex flex-col items-end gap-2">
                            <x-ui.status-badge :status="$order->status" />
                            <span class="text-lg font-extrabold text-zinc-900 dark:text-white">
                                {{ rupiah($order->totalAmount()) }}
                            </span>
                        </div>
                    </div>

                    <div class="p-5">
                        <div class="flex items-center gap-1">
                            @foreach ($steps as $step)
                                @php
                                    $reached = $currentIndex !== false && $loop->index <= $currentIndex;
                                @endphp
                                <div class="flex flex-1 items-center gap-1">
                                    <span class="size-2.5 shrink-0 rounded-full {{ $reached ? 'bg-brand-500 ring-4 ring-brand-500/15' : 'bg-zinc-200 dark:bg-zinc-700' }}"></span>
                                    @if (! $loop->last)
                                        <span class="h-0.5 flex-1 rounded {{ $reached && $currentIndex !== false && $loop->index < $currentIndex ? 'bg-brand-500' : 'bg-zinc-200 dark:bg-zinc-700' }}"></span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-2 flex justify-between gap-1 text-[10px] font-medium">
                            @foreach ($steps as $step)
                                <span class="{{ $loop->index === $currentIndex ? 'text-brand-600 dark:text-brand-400' : 'text-zinc-400' }}">
                                    {{ $step->label() }}
                                </span>
                            @endforeach
                        </div>

                        <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1">
                            @foreach ($order->items as $item)
                                <span class="text-xs text-zinc-600 dark:text-zinc-300">
                                    {{ $item->product->name }}
                                    <span class="text-zinc-400">&times;{{ $item->quantity }}</span>
                                </span>
                            @endforeach
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                            @if (in_array($order->status, [
                                OrderStatus::Pending,
                                OrderStatus::Paid,
                                OrderStatus::Confirmed,
                                OrderStatus::Preparing,
                                OrderStatus::Ready,
                            ], true))
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-brand-600 dark:text-brand-400">
                                    <flux:icon name="clock" class="size-3.5" />
                                    {{ __('Estimasi siap: :time', ['time' => $order->estimateReadyAt()->format('H:i')]) }}
                                </span>
                            @else
                                <span class="text-xs text-zinc-400">
                                    {{ __('Lihat rincian pesanan') }}
                                </span>
                            @endif

                            <span class="inline-flex items-center gap-1 text-xs font-bold text-brand-600 transition-all group-hover:gap-2 dark:text-brand-400">
                                {{ __('Detail') }}
                                <span aria-hidden="true">&rarr;</span>
                            </span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
