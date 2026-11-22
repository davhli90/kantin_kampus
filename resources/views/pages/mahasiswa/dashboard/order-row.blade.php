<div class="py-4" wire:key="{{ $order->id }}">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0 space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                @if ($order->queue_number)
                    <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-bold tracking-wide text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">#{{ $order->queue_number }}</span>
                @endif
                <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ __('Pesanan :id', ['id' => $order->id]) }}</span>
            </div>
            <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                @foreach ($order->items as $item)
                    {{ $item->product->name }} ×{{ $item->quantity }}@if (! $loop->last), @endif
                @endforeach
            </p>
            <p class="text-xs font-medium {{ $order->status->labelColor() }}">
                {{ $order->status->label() }}
                @if ($active && in_array($order->status, [
                    \App\Enums\OrderStatus::Pending,
                    \App\Enums\OrderStatus::Paid,
                    \App\Enums\OrderStatus::Confirmed,
                    \App\Enums\OrderStatus::Preparing,
                    \App\Enums\OrderStatus::Ready,
                ], true))
                    · {{ __('Perkiraan siap: :time', ['time' => $order->estimateReadyAt()->format('H:i')]) }}
                @endif
            </p>
        </div>
        <a href="{{ route('mahasiswa.orders.detail', $order) }}" wire:navigate
            class="rounded-lg px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-zinc-800"
        >
            {{ __('Detail') }}
        </a>
    </div>
</div>
