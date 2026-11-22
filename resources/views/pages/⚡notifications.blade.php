<?php

use App\Models\Notification;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, Notification>
     */
    public Collection $notifications;

    public int $unreadCount = 0;

    public function mount(): void
    {
        $this->refreshNotifications();
    }

    public function refreshNotifications(): void
    {
        $user = auth()->user();

        $this->notifications = $user->notifications()
            ->orderByDesc('id')
            ->get();

        $this->unreadCount = $user->notifications()->whereNull('read_at')->count();
    }

    public function markNotificationRead(int $id): void
    {
        auth()->user()->notifications()->where('id', $id)->update(['read_at' => now()]);

        $this->refreshNotifications();
    }

    public function markAllRead(): void
    {
        auth()->user()->notifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->refreshNotifications();
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900" wire:poll.15s="refreshNotifications">
    <x-ui.page-header
        eyebrow="Pesanan"
        :title="__('Notifikasi')"
        :description="__('Pantau perkembangan pesananmu. Notifikasi diperbarui otomatis setiap beberapa detik.')"
        icon="bell"
    >
        @if ($unreadCount > 0)
            <button type="button" wire:click="markAllRead" class="kk-btn kk-btn-soft">
                <flux:icon name="check-circle" class="size-4" />
                {{ __('Tandai semua dibaca') }}
            </button>
        @endif
    </x-ui.page-header>

    <div class="kk-card animate-fade-up flex flex-wrap items-center justify-between gap-3 p-4">
        <p class="kk-muted text-sm">
            {{ __('Semua kabar terbaru tentang pesananmu dikumpulkan di sini.') }}
        </p>
        <span class="kk-chip bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">
            <flux:icon name="bell" class="size-3.5" />
            {{ $unreadCount }} {{ __('belum dibaca') }}
        </span>
    </div>

    @if ($notifications->isEmpty())
        <x-ui.empty-state
            icon="bell"
            :title="__('Belum ada notifikasi')"
            :description="__('Kabar tentang pesananmu akan muncul di sini setelah kamu memesan.')"
        >
            <a href="{{ route('mahasiswa.catalog') }}" wire:navigate class="kk-btn kk-btn-primary">
                {{ __('Jelajahi Menu') }}
            </a>
        </x-ui.empty-state>
    @else
        <div class="space-y-3">
            @foreach ($notifications as $notification)
                <div
                    wire:key="{{ $notification->id }}"
                    class="kk-card kk-card-hover group animate-fade-up relative overflow-hidden p-5"
                >
                    @if (! $notification->read_at)
                        <span class="absolute inset-y-0 left-0 w-1 bg-brand-500"></span>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-xl {{ $notification->read_at ? 'bg-zinc-100 text-zinc-400 dark:bg-zinc-800' : 'bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400' }}">
                                    <flux:icon name="bell" class="size-4" />
                                </span>
                                <p class="text-sm {{ $notification->read_at ? 'text-zinc-500 dark:text-zinc-400' : 'font-bold text-zinc-900 dark:text-white' }}">
                                    {{ $notification->type->label() }}
                                </p>
                                @if (! $notification->read_at)
                                    <span class="kk-chip bg-saffron-100 text-saffron-700 dark:bg-saffron-500/15 dark:text-saffron-300">
                                        {{ __('Baru') }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-2 inline-flex items-center gap-1.5 text-xs text-zinc-400">
                                <flux:icon name="clock" class="size-3.5" />
                                {{ $notification->created_at?->format('d M Y H:i') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if (isset($notification->data['order_id']))
                                <a
                                    href="{{ route('mahasiswa.orders.detail', $notification->data['order_id']) }}"
                                    wire:navigate
                                    class="kk-btn kk-btn-soft text-xs"
                                >
                                    {{ __('Lihat pesanan') }}
                                </a>
                            @endif
                            @if (! $notification->read_at)
                                <button
                                    type="button"
                                    wire:click="markNotificationRead({{ $notification->id }})"
                                    class="kk-btn kk-btn-ghost text-xs"
                                >
                                    <flux:icon name="check-circle" class="size-3.5" />
                                    {{ __('Tandai dibaca') }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
