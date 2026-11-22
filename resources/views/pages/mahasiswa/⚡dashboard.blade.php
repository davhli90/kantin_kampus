<?php

use App\Enums\OrderStatus;
use App\Models\Notification;
use App\Models\Order;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /**
     * Active (non-terminal) orders of the student, newest first.
     *
     * @var Collection<int, Order>
     */
    public Collection $activeOrders;

    /**
     * The last three completed orders for the dashboard.
     *
     * @var Collection<int, Order>
     */
    public Collection $recentCompletedOrders;

    public int $cartItemCount = 0;

    public int $activeOrderCount = 0;

    public int $completedOrderCount = 0;

    /**
     * @var Collection<int, Notification>
     */
    public Collection $notifications;

    public int $unreadNotifications = 0;

    public function mount(): void
    {
        $this->refreshData();
        $this->refreshNotifications();
    }

    public function refreshNotifications(): void
    {
        $user = auth()->user();

        $this->notifications = $user->notifications()
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $this->unreadNotifications = $user->notifications()->whereNull('read_at')->count();
    }

    public function markNotificationRead(int $id): void
    {
        auth()->user()->notifications()->where('id', $id)->update(['read_at' => now()]);

        $this->refreshNotifications();
    }

    public function refreshData(): void
    {
        $user = auth()->user();

        $this->activeOrders = $user->orders()
            ->whereIn('status', [
                OrderStatus::Pending,
                OrderStatus::Paid,
                OrderStatus::Confirmed,
                OrderStatus::Preparing,
                OrderStatus::Ready,
            ])
            ->orderByDesc('id')
            ->get();

        $this->recentCompletedOrders = $user->orders()
            ->where('status', OrderStatus::Completed)
            ->orderByDesc('id')
            ->take(3)
            ->get();

        $this->activeOrderCount = $this->activeOrders->count();
        $this->completedOrderCount = $user->orders()->where('status', OrderStatus::Completed)->count();
        $this->cartItemCount = $user->carts()->first()?->items()->count() ?? 0;
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
        <x-dashboard.hero
            eyebrow="Mahasiswa"
            :title="__('Halo, :name', ['name' => auth()->user()->name])"
            :description="__('Jelajahi menu dari kantin kampus dan beli tanpa antre. Pesananmu ditampilkan di sini.')"
            icon="academic-cap"
        />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-dashboard.stat-card
                :label="__('Pesanan aktif')"
                :value="$activeOrderCount"
                :hint="__('Pesanan yang sedang diproses atau menunggu pembayaran.')"
                icon="inbox"
            />
            <x-dashboard.stat-card
                :label="__('Barang di keranjang')"
                :value="$cartItemCount"
                :hint="__('Produk yang belum dipesan.')"
                icon="shopping-bag"
            />
            <x-dashboard.stat-card
                :label="__('Pesanan selesai')"
                :value="$completedOrderCount"
                :hint="__('Histori pesananmu tersimpan penuh.')"
                icon="check-badge"
            />
        </div>

        @if ($activeOrders->isNotEmpty() || $recentCompletedOrders->isNotEmpty())
            <section class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <flux:heading size="lg">{{ __('Pesanan Terbaru') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Status, antrean, dan estimasi ditampilkan dari database.') }}</flux:text>

                <div class="mt-5 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($activeOrders as $order)
                        @include('pages.mahasiswa.dashboard.order-row', ['order' => $order, 'active' => true])
                    @endforeach
                    @foreach ($recentCompletedOrders as $order)
                        @include('pages.mahasiswa.dashboard.order-row', ['order' => $order, 'active' => false])
                    @endforeach
                </div>

                <div class="mt-4">
                    <a href="{{ route('mahasiswa.orders') }}" wire:navigate
                        class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-50 dark:border-zinc-700 dark:text-emerald-300 dark:hover:bg-zinc-800"
                    >
                        {{ __('Semua pesanan') }}
                    </a>
                </div>
            </section>
        @else
            <section class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <flux:heading size="lg">{{ __('Katalog & Pesanan') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Belum ada pesanan. Mulai jelajahi katalog kantin kampus sekarang.') }}</flux:text>
            </section>
        @endif

        <section class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">{{ __('Notifikasi') }}</flux:heading>
                @if ($unreadNotifications > 0)
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                        {{ $unreadNotifications }} {{ __('belum dibaca') }}
                    </span>
                @endif
            </div>

            <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800" wire:poll="refreshNotifications">
                @if ($notifications->isEmpty())
                    <p class="py-3 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Tidak ada notifikasi.') }}</p>
                @else
                    @foreach ($notifications as $notification)
                        <div class="flex flex-wrap items-center justify-between gap-4 py-3" wire:key="{{ $notification->id }}">
                            <div>
                                <p class="text-sm {{ $notification->read_at ? 'text-zinc-500 dark:text-zinc-400' : 'font-medium text-zinc-900 dark:text-zinc-100' }}">
                                    {{ $notification->type->label() }}
                                </p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $notification->created_at?->format('d M Y H:i') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                @if (isset($notification->data['order_id']))
                                    <a href="{{ route('mahasiswa.orders.detail', $notification->data['order_id']) }}" wire:navigate
                                        class="text-xs font-medium text-emerald-600 hover:underline"
                                    >
                                        {{ __('Lihat pesanan') }}
                                    </a>
                                @endif
                                @if (! $notification->read_at)
                                    <button type="button" wire:click="markNotificationRead({{ $notification->id }})"
                                        class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:text-emerald-300"
                                    >
                                        {{ __('Tandai dibaca') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </section>

        <section class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Akses Cepat') }}</flux:heading>
            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                <a href="{{ route('mahasiswa.catalog') }}" wire:navigate
                    class="rounded-xl border border-zinc-200 p-4 text-center hover:border-emerald-200"
                >
                    <flux:icon name="squares-2x2" class="mx-auto size-6 text-emerald-600" />
                    <p class="mt-2 text-sm font-medium text-zinc-700">{{ __('Katalog') }}</p>
                </a>
                <a href="{{ route('mahasiswa.cart') }}" wire:navigate
                    class="rounded-xl border border-zinc-200 p-4 text-center hover:border-emerald-200"
                >
                    <flux:icon name="shopping-bag" class="mx-auto size-6 text-emerald-600" />
                    <p class="mt-2 text-sm font-medium text-zinc-700">{{ __('Keranjang') }}</p>
                </a>
                <a href="{{ route('mahasiswa.orders') }}" wire:navigate
                    class="rounded-xl border border-zinc-200 p-4 text-center hover:border-emerald-200"
                >
                    <flux:icon name="clipboard-document-list" class="mx-auto size-6 text-emerald-600" />
                    <p class="mt-2 text-sm font-medium text-zinc-700">{{ __('Pesanan') }}</p>
                </a>
            </div>
        </section>
</div>
