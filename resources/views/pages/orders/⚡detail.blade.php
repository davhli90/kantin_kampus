<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Pesanan')] class extends Component
{
    public Order $order;

    public function mount(): void
    {
        $this->authorize('view', $this->order);
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Pesanan"
        :title="__('Detail Pesanan')"
        :description="__('Pantau status dan perkembangan pesananmu.')"
        icon="clipboard-document-list"
        back="{{ route('mahasiswa.orders') }}"
    />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <section class="kk-card animate-fade-up p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($order->queue_number)
                            <span class="kk-chip bg-brand-600 text-white shadow-sm shadow-brand-600/25">
                                <flux:icon name="inbox" class="size-3.5" />
                                {{ __('Antrean :number', ['number' => $order->queue_number]) }}
                            </span>
                        @endif
                        <h2 class="text-xl font-extrabold tracking-tight text-zinc-900 dark:text-white">
                            {{ __('Pesanan :id', ['id' => $order->id]) }}
                        </h2>
                    </div>
                    <p class="kk-muted mt-1.5 inline-flex items-center gap-1.5 text-sm">
                        <flux:icon name="clock" class="size-4" />
                        {{ $order->created_at?->format('d M Y H:i') }}
                    </p>
                </div>
                <x-ui.status-badge :status="$order->status" />
            </div>

            <div class="mt-6 divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($order->items as $item)
                    <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                        <div class="min-w-0">
                            <p class="font-bold text-zinc-900 dark:text-white">{{ $item->product->name }}</p>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $item->product->vendor->name }} · {{ $item->product->category->name }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="kk-chip bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ __('x :qty', ['qty' => $item->quantity]) }}
                            </span>
                            <span class="font-extrabold text-zinc-900 dark:text-white">
                                {{ rupiah($item->price) }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 space-y-3 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="kk-muted text-sm">{{ __('Total') }}</span>
                    <span class="text-2xl font-extrabold tracking-tight text-brand-600 dark:text-brand-400">
                        {{ rupiah($order->totalAmount()) }}
                    </span>
                </div>

                @if ($order->payment)
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="kk-muted text-sm">{{ __('Pembayaran') }}</span>
                        <span class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                            {{ $order->payment->method }} · {{ $order->payment->status->label() }}
                        </span>
                    </div>
                @endif

                @if (in_array($order->status, [
                    OrderStatus::Pending,
                    OrderStatus::Paid,
                    OrderStatus::Confirmed,
                    OrderStatus::Preparing,
                    OrderStatus::Ready,
                ], true))
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="kk-muted text-sm">{{ __('Estimasi siap') }}</span>
                        <span class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                            {{ $order->estimateReadyAt()->format('d M Y H:i') }}
                            <span class="ml-1 text-xs font-normal text-zinc-400">{{ __('(perkiraan)') }}</span>
                        </span>
                    </div>
                @endif
            </div>
        </section>

        <aside class="space-y-6">
            <section class="kk-card animate-fade-up p-5 sm:p-6">
                <h2 class="kk-section-title">{{ __('Status Pesanan') }}</h2>

                @php
                    $steps = array_values(array_filter(
                        OrderStatus::cases(),
                        fn (OrderStatus $status) => $status !== OrderStatus::Cancelled,
                    ));
                    $currentIndex = array_search($order->status, $steps, true);
                @endphp

                <ol class="mt-5">
                    @foreach ($steps as $step)
                        @php
                            $reached = $currentIndex !== false && $loop->index <= $currentIndex;
                        @endphp
                        <li class="flex gap-3">
                            <div class="flex flex-col items-center">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full {{ $reached ? 'bg-brand-600 text-white shadow-md shadow-brand-600/20' : 'bg-zinc-100 text-zinc-400 dark:bg-zinc-800' }}">
                                    @if ($reached)
                                        <flux:icon name="check-circle" class="size-4" />
                                    @else
                                        <span class="size-1.5 rounded-full bg-current"></span>
                                    @endif
                                </span>
                                @if (! $loop->last)
                                    <span class="my-1 w-0.5 flex-1 rounded {{ $reached && $currentIndex !== false && $loop->index < $currentIndex ? 'bg-brand-500' : 'bg-zinc-200 dark:bg-zinc-700' }}"></span>
                                @endif
                            </div>
                            <div class="pb-5">
                                <p class="text-sm font-semibold {{ $loop->index === $currentIndex ? 'text-brand-600 dark:text-brand-400' : ($reached ? 'text-zinc-800 dark:text-zinc-100' : 'text-zinc-400') }}">
                                    {{ $step->label() }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-zinc-400">{{ __('Tahap :step', ['step' => $loop->iteration]) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                @if ($order->status === OrderStatus::Cancelled)
                    <div class="animate-pop mt-2 rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300">
                        {{ __('Pesanan ini dibatalkan.') }}
                    </div>
                @endif
            </section>

            <section class="kk-card animate-fade-up p-5 sm:p-6">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                    <flux:icon name="sparkles" class="size-5" />
                </span>
                <h2 class="kk-section-title mt-3">{{ __('Butuh bantuan?') }}</h2>
                <p class="kk-muted mt-1.5 text-xs leading-relaxed">
                    {{ __('Pesanan disiapkan oleh vendor kantin. Nomor antrean digunakan untuk mengambil pesananmu.') }}
                </p>
                <a href="{{ route('mahasiswa.orders') }}" wire:navigate class="kk-btn kk-btn-ghost mt-4 w-full text-xs">
                    {{ __('Semua Pesanan') }}
                </a>
            </section>
        </aside>
    </div>
</div>
