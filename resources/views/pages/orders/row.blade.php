<a href="{{ route('mahasiswa.orders.detail', $order) }}" wire:navigate
    class="block rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 dark:border-zinc-700 dark:bg-zinc-900"
>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                @if ($order->queue_number)
                    <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-bold tracking-wide text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">#{{ $order->queue_number }}</span>
                @endif
                <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ __('Pesanan :id', ['id' => $order->id]) }}</span>
            </div>
            <p class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400">
                @foreach ($order->items as $item)
                    {{ $item->product->name }} ×{{ $item->quantity }}@if (! $loop->last), @endif
                @endforeach
            </p>
            <p class="mt-1 text-xs font-medium {{ $order->status->labelColor() }}">{{ $order->status->label() }}</p>
        </div>
        <div class="text-right">
            <p class="text-sm font-bold text-zinc-900 dark:text-zinc-100">
                {{ __('Rp ') }}{{ number_format($order->totalAmount(), 2, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $order->created_at?->format('d M Y H:i') }}</p>
        </div>
    </div>
</a>
