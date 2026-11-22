<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, Order>
     */
    public Collection $orders;

    public string $statusFilter = '';

    public string $search = '';

    public int $expandedOrderId = 0;

    public function mount(): void
    {
        $this->refreshOrders();
    }

    public function updatedStatusFilter(): void
    {
        $this->refreshOrders();
    }

    public function updatedSearch(): void
    {
        $this->refreshOrders();
    }

    public function refreshOrders(): void
    {
        $search = trim($this->search);

        $this->orders = Order::query()
            ->with(['user', 'seller', 'payment', 'items.product'])
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('queue_number', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->get();
    }

    public function toggleDetail(int $orderId): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $this->expandedOrderId = $this->expandedOrderId === $orderId ? 0 : $orderId;
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Admin"
        :title="__('Semua Transaksi')"
        :description="__('Pantau seluruh pesanan dari semua tenant, lengkap dengan pembayaran dan detail item.')"
        icon="credit-card"
    />

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="flex flex-wrap items-end gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <div class="min-w-[180px] flex-1">
                <flux:input wire:model.live="search" icon="magnifying-glass" :placeholder="__('Cari nomor antrean atau pembeli...')" />
            </div>
            <div class="w-full sm:w-56">
                <flux:select wire:model.live="statusFilter" :label="__('Status pesanan')">
                    <flux:select.option value="">{{ __('Semua status') }}</flux:select.option>
                    @foreach (OrderStatus::cases() as $status)
                        <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-3 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Daftar Transaksi') }}</h2>
            <p class="kk-muted text-xs">{{ __(':count transaksi ditemukan.', ['count' => $orders->count()]) }}</p>
        </div>

        @if ($orders->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="credit-card" :title="__('Belum ada transaksi')" :description="__('Coba ubah filter atau kata kunci pencarian.')" />
            </div>
        @else
            <div class="kk-scroll overflow-x-auto">
                <table class="w-full min-w-[1120px] text-sm">
                    <thead>
                        <tr class="border-b border-zinc-100 bg-zinc-50/70 text-left text-xs font-bold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/30">
                            <th class="px-5 py-3">{{ __('Antrean') }}</th>
                            <th class="px-4 py-3">{{ __('Pembeli') }}</th>
                            <th class="px-4 py-3">{{ __('Penjual') }}</th>
                            <th class="px-4 py-3">{{ __('Item') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Total') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Pembayaran') }}</th>
                            <th class="px-4 py-3">{{ __('Tanggal') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($orders as $order)
                            <tr class="transition-colors hover:bg-brand-50/40 dark:hover:bg-brand-500/5" wire:key="order-{{ $order->id }}">
                                <td class="px-5 py-3 font-mono font-semibold text-zinc-900 dark:text-white">{{ $order->queue_number ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-zinc-800 dark:text-zinc-100">{{ $order->user?->name ?? '—' }}</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $order->user?->email ?? '' }}</p>
                                </td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $order->seller?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-center font-semibold tabular-nums text-zinc-800 dark:text-zinc-100">{{ $order->items->count() }}</td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums text-zinc-900 dark:text-white">{{ rupiah($order->totalAmount()) }}</td>
                                <td class="px-4 py-3"><x-ui.status-badge :status="$order->status" /></td>
                                <td class="px-4 py-3">
                                    <p class="text-xs font-semibold uppercase text-zinc-700 dark:text-zinc-200">{{ strtoupper($order->payment?->method ?? '—') }}</p>
                                    <p class="text-xs {{ $order->payment?->status?->value === 'paid' ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-400' }}">
                                        {{ $order->payment?->status?->label() ?? '—' }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $order->created_at?->format('d M Y, H:i') ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="toggleDetail({{ $order->id }})" class="kk-btn-ghost !px-3 !py-1.5 !text-xs">
                                        <flux:icon name="eye" class="size-3.5" />
                                        {{ $expandedOrderId === $order->id ? __('Tutup') : __('Detail') }}
                                    </button>
                                </td>
                            </tr>
                            @if ($expandedOrderId === $order->id)
                                <tr class="bg-zinc-50/70 dark:bg-zinc-800/30" wire:key="order-detail-{{ $order->id }}">
                                    <td colspan="9" class="px-5 py-4">
                                        <div class="grid gap-4 md:grid-cols-2">
                                            <div>
                                                <p class="kk-section-title">{{ __('Item Pesanan') }}</p>
                                                <div class="mt-2 space-y-2">
                                                    @forelse ($order->items as $item)
                                                        <div class="flex items-center justify-between gap-3 rounded-xl border border-zinc-100 bg-white px-3 py-2 text-xs dark:border-zinc-700 dark:bg-zinc-900">
                                                            <span class="min-w-0 truncate font-medium text-zinc-800 dark:text-zinc-100">
                                                                {{ $item->quantity }}× {{ $item->product?->name ?? '#'.$item->product_id }}
                                                            </span>
                                                            <span class="shrink-0 tabular-nums text-zinc-600 dark:text-zinc-300">{{ rupiah($item->price * $item->quantity) }}</span>
                                                        </div>
                                                    @empty
                                                        <p class="text-xs text-zinc-500">{{ __('Tidak ada item.') }}</p>
                                                    @endforelse
                                                </div>
                                            </div>
                                            <div>
                                                <p class="kk-section-title">{{ __('Ringkasan') }}</p>
                                                <dl class="mt-2 space-y-1.5 text-xs text-zinc-600 dark:text-zinc-300">
                                                    <div class="flex justify-between gap-3"><dt>{{ __('Nomor pesanan') }}</dt><dd class="font-semibold">#{{ $order->id }}</dd></div>
                                                    <div class="flex justify-between gap-3"><dt>{{ __('Pembeli') }}</dt><dd class="font-semibold">{{ $order->user?->name ?? '—' }}</dd></div>
                                                    <div class="flex justify-between gap-3"><dt>{{ __('Penjual') }}</dt><dd class="font-semibold">{{ $order->seller?->name ?? '—' }}</dd></div>
                                                    <div class="flex justify-between gap-3"><dt>{{ __('Metode pembayaran') }}</dt><dd class="font-semibold">{{ strtoupper($order->payment?->method ?? '—') }}</dd></div>
                                                    <div class="flex justify-between gap-3"><dt>{{ __('Status pembayaran') }}</dt><dd class="font-semibold">{{ $order->payment?->status?->label() ?? '—' }}</dd></div>
                                                    <div class="flex justify-between gap-3 border-t border-zinc-200 pt-2 dark:border-zinc-700"><dt class="font-semibold">{{ __('Total') }}</dt><dd class="font-bold text-zinc-900 dark:text-white">{{ rupiah($order->totalAmount()) }}</dd></div>
                                                </dl>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
