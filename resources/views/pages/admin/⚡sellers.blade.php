<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\OrderItem;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, array{vendor: User, revenue: float}>
     */
    public Collection $sellers;

    public string $search = '';

    public string $newName = '';

    public string $newEmail = '';

    public string $newPassword = '';

    public bool $showCreateModal = false;

    public function mount(): void
    {
        $this->refreshSellers();
    }

    public function updatedSearch(): void
    {
        $this->refreshSellers();
    }

    public function refreshSellers(): void
    {
        $search = trim($this->search);

        $this->sellers = User::query()
            ->where('role', UserRole::Vendor)
            ->withCount(['products', 'sellerOrders'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->get()
            ->map(fn (User $vendor) => [
                'vendor' => $vendor,
                'revenue' => $this->revenueFor($vendor->id),
            ])
            ->values();
    }

    public function createSeller(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $email = Str::lower(trim($this->newEmail));

        $validated = Validator::make([
            'name' => $this->newName,
            'email' => $email,
            'password' => $this->newPassword,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ])->validate();

        $vendor = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $vendor->forceFill([
            'role' => UserRole::Vendor,
            'status' => 'active',
            'email_verified_at' => now(),
        ])->save();

        $this->newName = '';
        $this->newEmail = '';
        $this->newPassword = '';
        $this->showCreateModal = false;

        $this->refreshSellers();

        Flux::toast(variant: 'success', text: __('Penjual :name dibuat.', ['name' => $vendor->name]));
    }

    public function toggleSellerStatus(User $vendor): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        abort_unless($vendor->isVendor(), 404);

        $vendor->forceFill([
            'status' => $vendor->isActive() ? 'disabled' : 'active',
        ])->save();

        $this->refreshSellers();

        Flux::toast(variant: 'success', text: __('Status penjual :name diperbarui.', ['name' => $vendor->name]));
    }

    private function revenueFor(int $sellerId): float
    {
        $revenue = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.seller_id', $sellerId)
            ->where('orders.status', '!=', OrderStatus::Cancelled)
            ->selectRaw('SUM(order_items.price * order_items.quantity) as revenue')
            ->value('revenue');

        return (float) ($revenue ?? 0);
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Admin"
        :title="__('Manajemen Penjual')"
        :description="__('Pantau tenant kantin, performa penjualan, dan status akun vendor.')"
        icon="user-group"
    >
        <button type="button" wire:click="$set('showCreateModal', true)" class="kk-btn-primary">
            <flux:icon name="plus" class="size-4" /> {{ __('Tambah Penjual') }}
        </button>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-dashboard.stat-card :label="__('Total penjual')" :value="$sellers->count()" icon="user-group" />
        <x-dashboard.stat-card :label="__('Penjual aktif')" :value="$sellers->filter(fn (array $seller) => $seller['vendor']->isActive())->count()" icon="check" tone="brand" />
        <x-dashboard.stat-card
            :label="__('Total omzet')"
            :value="rupiah($sellers->sum('revenue'))"
            icon="banknotes"
            tone="amber"
            :hint="__('Dari transaksi yang tidak dibatalkan.')"
        />
    </div>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <div>
                <h2 class="kk-section-title">{{ __('Daftar Penjual') }}</h2>
                <p class="kk-muted mt-0.5">{{ __(':count vendor terdaftar.', ['count' => $sellers->count()]) }}</p>
            </div>
            <div class="w-full sm:w-72">
                <flux:input wire:model.live="search" icon="magnifying-glass" :placeholder="__('Cari nama atau email...')" />
            </div>
        </div>

        @if ($sellers->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="user-group" :title="__('Belum ada penjual')" :description="__('Tambahkan akun vendor untuk mulai membuka kantin.')" />
            </div>
        @else
            <div class="kk-scroll overflow-x-auto">
                <table class="w-full min-w-[900px] text-sm">
                    <thead>
                        <tr class="border-b border-zinc-100 bg-zinc-50/70 text-left text-xs font-bold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/30">
                            <th class="px-5 py-3">{{ __('Penjual') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Produk') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Pesanan') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Omzet') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($sellers as $seller)
                            @php($vendor = $seller['vendor'])
                            <tr class="transition-colors hover:bg-brand-50/40 dark:hover:bg-brand-500/5" wire:key="seller-{{ $vendor->id }}">
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-zinc-900 dark:text-white">{{ $vendor->name }}</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $vendor->email }}</p>
                                </td>
                                <td class="px-4 py-3"><x-ui.status-badge :status="$vendor->status" /></td>
                                <td class="px-4 py-3 text-center font-semibold tabular-nums text-zinc-800 dark:text-zinc-100">{{ $vendor->products_count }}</td>
                                <td class="px-4 py-3 text-center font-semibold tabular-nums text-zinc-800 dark:text-zinc-100">{{ $vendor->seller_orders_count }}</td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums text-zinc-900 dark:text-white">{{ rupiah($seller['revenue']) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.kantin', ['vendor' => $vendor->id]) }}" wire:navigate class="kk-btn-soft !px-3 !py-1.5 !text-xs">
                                            <flux:icon name="eye" class="size-3.5" /> {{ __('Detail Kantin') }}
                                        </a>
                                        <button type="button" wire:click="toggleSellerStatus({{ $vendor->id }})" class="kk-btn-ghost !px-3 !py-1.5 !text-xs">
                                            {{ $vendor->isActive() ? __('Nonaktifkan') : __('Aktifkan') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <flux:modal wire:model="showCreateModal" class="max-w-xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading level="3">{{ __('Tambah Penjual') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Akun baru dibuat dengan peran vendor dan email terverifikasi.') }}</flux:text>
            </div>
            <button type="button" wire:click="$set('showCreateModal', false)" aria-label="{{ __('Tutup') }}" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <flux:icon name="x-mark" class="size-5" />
            </button>
        </div>

        <form wire:submit="createSeller" class="mt-6 grid gap-4">
            <flux:field>
                <flux:label>{{ __('Nama penjual') }}</flux:label>
                <flux:input wire:model="newName" :placeholder="__('Nama tenant atau pemilik')" required />
                <flux:error name="name" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Email') }}</flux:label>
                <flux:input wire:model="newEmail" type="email" :placeholder="__('vendor@kampus.ac.id')" required />
                <flux:error name="email" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Password') }}</flux:label>
                <flux:input wire:model="newPassword" type="password" :placeholder="__('Minimal 8 karakter')" required />
                <flux:error name="password" />
            </flux:field>
            <div class="flex justify-end gap-3">
                <button type="button" wire:click="$set('showCreateModal', false)" class="kk-btn-ghost">{{ __('Batal') }}</button>
                <button type="submit" class="kk-btn-primary" data-test="create-seller-button">
                    <flux:icon name="check" class="size-4" /> {{ __('Buat Penjual') }}
                </button>
            </div>
        </form>
    </flux:modal>
</div>
