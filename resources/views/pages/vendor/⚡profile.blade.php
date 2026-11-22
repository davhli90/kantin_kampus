<?php

use App\Concerns\ProfileValidationRules;
use App\Enums\OrderStatus;
use App\Models\Order;
use Flux\Flux;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    public int $productCount = 0;

    public int $orderCount = 0;

    public float $revenue = 0;

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = $user->name;
        $this->email = $user->email;

        $this->refreshStats();
    }

    public function refreshStats(): void
    {
        $user = auth()->user();

        $this->productCount = $user->products()->count();
        $this->orderCount = $user->sellerOrders()->count();
        $this->revenue = (float) $user->sellerOrders()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->get()
            ->sum(fn (Order $order) => $order->totalAmount());
    }

    public function updateProfileInformation(): void
    {
        $user = auth()->user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->refreshStats();

        Flux::toast(variant: 'success', text: __('Profil kantin berhasil diperbarui.'));
    }
}; ?>

<div class="min-h-screen space-y-6 bg-zinc-50 p-4 dark:bg-zinc-950 sm:p-6 lg:p-8">
    <x-ui.page-header
        :eyebrow="__('Vendor / Pengaturan')"
        :title="__('Profil Kantin')"
        :description="__('Lihat identitas kantin Anda dan perbarui informasi kontak yang tampil kepada mahasiswa.')"
        icon="building-storefront"
    >
        <a href="{{ route('vendor.dashboard') }}" wire:navigate class="kk-btn-ghost">
            <flux:icon name="arrow-left-start-on-rectangle" class="size-4" />
            {{ __('Kembali ke Dashboard') }}
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat-card :label="__('Produk')" :value="$productCount" icon="tag" tone="brand" />
        <x-dashboard.stat-card :label="__('Total Pesanan')" :value="$orderCount" icon="shopping-bag" tone="blue" />
        <x-dashboard.stat-card :label="__('Pendapatan')" :value="rupiah($revenue)" icon="credit-card" tone="violet" :hint="__('Tidak termasuk pesanan dibatalkan.')" />
        <x-dashboard.stat-card :label="__('Status Akun')" :value="auth()->user()->isActive() ? __('Aktif') : __('Nonaktif')" icon="check-circle" :tone="auth()->user()->isActive() ? 'brand' : 'rose'" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="kk-card animate-fade-up p-6">
            <div class="flex flex-col items-center text-center">
                <div class="flex size-20 items-center justify-center rounded-3xl bg-gradient-to-br from-brand-500 to-emerald-600 text-2xl font-extrabold text-white shadow-lg shadow-brand-600/20">
                    {{ auth()->user()->initials() }}
                </div>
                <h2 class="mt-4 text-xl font-extrabold text-zinc-900 dark:text-white">{{ auth()->user()->name }}</h2>
                <p class="kk-muted mt-1 text-sm">{{ auth()->user()->email }}</p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <span class="kk-chip bg-brand-100 text-brand-700 ring-1 ring-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-500/25">
                        {{ auth()->user()->role->label() }}
                    </span>
                    <x-ui.status-badge :status="auth()->user()->isActive() ? 'active' : 'disabled'" />
                </div>
            </div>

            <dl class="mt-6 divide-y divide-zinc-100 border-t border-zinc-100 pt-4 text-sm dark:divide-zinc-800 dark:border-zinc-800">
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Bergabung sejak') }}</dt>
                    <dd class="font-semibold text-zinc-800 dark:text-zinc-100">{{ auth()->user()->created_at?->format('d M Y') ?? '-' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Peran') }}</dt>
                    <dd class="font-semibold text-zinc-800 dark:text-zinc-100">{{ auth()->user()->role->label() }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Email terverifikasi') }}</dt>
                    <dd class="font-semibold text-zinc-800 dark:text-zinc-100">
                        {{ auth()->user()->email_verified_at ? __('Ya') : __('Belum') }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="kk-card animate-fade-up p-6 lg:col-span-2">
            <h2 class="kk-section-title">{{ __('Ubah Informasi Kantin') }}</h2>
            <p class="kk-muted mt-1">{{ __('Perbarui nama tampilan dan alamat email yang digunakan untuk masuk.') }}</p>

            <form wire:submit="updateProfileInformation" class="mt-6 max-w-xl space-y-5">
                <flux:field>
                    <flux:label>{{ __('Nama Kantin') }}</flux:label>
                    <flux:input wire:model="name" type="text" required autocomplete="name" />
                    @error('name') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Email') }}</flux:label>
                    <flux:input wire:model="email" type="email" required autocomplete="email" />
                    @error('email') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
                </flux:field>

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary" data-test="update-profile-button">
                        {{ __('Simpan Perubahan') }}
                    </flux:button>
                </div>
            </form>
        </section>
    </div>
</div>
