<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
        @php
            $user = auth()->user();
            $role = $user?->role?->value;
            $unreadCount = $user?->notifications()->whereNull('read_at')->count() ?? 0;
            $cartCount = $user?->carts()->first()?->items()->count() ?? 0;
        @endphp

        <flux:sidebar sticky collapsible="mobile" class="kk-scroll border-e border-zinc-200/80 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <flux:sidebar.header>
                <a href="{{ route('dashboard') }}" wire:navigate
                    class="group flex items-center gap-3 rounded-xl px-2 py-1 transition-transform duration-200 active:scale-95"
                >
                    <span class="flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-emerald-700 text-white shadow-lg shadow-brand-600/25 transition-transform duration-300 group-hover:rotate-6">
                        <flux:icon name="sparkles" class="size-5" />
                    </span>
                    <span class="grid leading-tight">
                        <span class="text-sm font-extrabold tracking-tight text-zinc-900 dark:text-white">{{ config('app.name') }}</span>
                        <span class="text-[10px] font-medium uppercase tracking-widest text-brand-600 dark:text-brand-400">Food ordering</span>
                    </span>
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <div class="mx-3 mb-2 mt-4 rounded-xl bg-gradient-to-br from-brand-50 to-saffron-50 p-3 dark:from-brand-500/10 dark:to-saffron-500/5">
                <p class="text-[10px] font-bold uppercase tracking-widest text-brand-700 dark:text-brand-300">{{ __('Akun aktif') }}</p>
                <p class="mt-0.5 truncate text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $user?->name }}</p>
                <flux:badge size="sm" color="emerald" class="mt-2">{{ $user?->role?->label() }}</flux:badge>
            </div>

            <flux:sidebar.nav>
                @if ($role === 'mahasiswa')
                    <flux:sidebar.group :heading="__('Belanja')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('mahasiswa.dashboard')" :current="request()->routeIs('mahasiswa.dashboard')" wire:navigate class="kk-nav-link">{{ __('Beranda') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="squares-2x2" :href="route('mahasiswa.catalog')" :current="request()->routeIs('mahasiswa.catalog*')" wire:navigate class="kk-nav-link">{{ __('Menu Makanan') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="tag" :href="route('mahasiswa.categories')" :current="request()->routeIs('mahasiswa.categories')" wire:navigate class="kk-nav-link">{{ __('Kategori') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="shopping-cart" :href="route('mahasiswa.cart')" :current="request()->routeIs('mahasiswa.cart', 'mahasiswa.checkout')" wire:navigate class="kk-nav-link">
                            {{ __('Keranjang') }}
                            @if ($cartCount > 0)
                                <span class="kk-badge-pop ms-auto rounded-full bg-brand-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                            @endif
                        </flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Pesanan')" class="grid">
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('mahasiswa.orders')" :current="request()->routeIs('mahasiswa.orders*')" wire:navigate class="kk-nav-link">{{ __('Pesanan Saya') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="clock" :href="route('mahasiswa.orders')" wire:navigate class="kk-nav-link">{{ __('Riwayat Pembelian') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="bell" :href="route('mahasiswa.notifications')" :current="request()->routeIs('mahasiswa.notifications')" wire:navigate class="kk-nav-link">
                            {{ __('Notifikasi') }}
                            @if ($unreadCount > 0)
                                <span class="kk-badge-pop ms-auto rounded-full bg-saffron-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
                            @endif
                        </flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Akun')" class="grid">
                        <flux:sidebar.item icon="user-circle" :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate class="kk-nav-link">{{ __('Profil') }}</flux:sidebar.item>
                    </flux:sidebar.group>
                @elseif ($role === 'vendor')
                    <flux:sidebar.group :heading="__('Ringkasan')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('vendor.dashboard')" :current="request()->routeIs('vendor.dashboard')" wire:navigate class="kk-nav-link">{{ __('Dashboard') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="chart-bar" :href="route('vendor.reports')" :current="request()->routeIs('vendor.reports')" wire:navigate class="kk-nav-link">{{ __('Laporan Penjualan') }}</flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Katalog & Stok')" class="grid">
                        <flux:sidebar.item icon="squares-2x2" :href="route('vendor.products')" :current="request()->routeIs('vendor.products')" wire:navigate class="kk-nav-link">{{ __('Kelola Produk') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="plus-circle" :href="route('vendor.products.create')" :current="request()->routeIs('vendor.products.create')" wire:navigate class="kk-nav-link">{{ __('Tambah Produk') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="archive-box" :href="route('vendor.stock')" :current="request()->routeIs('vendor.stock')" wire:navigate class="kk-nav-link">{{ __('Manajemen Stok') }}</flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Pesanan')" class="grid">
                        <flux:sidebar.item icon="inbox-arrow-down" :href="route('vendor.orders')" :current="request()->routeIs('vendor.orders')" wire:navigate class="kk-nav-link">{{ __('Pesanan Masuk') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="queue-list" :href="route('vendor.queue')" :current="request()->routeIs('vendor.queue')" wire:navigate class="kk-nav-link">{{ __('Antrean Pesanan') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="check-circle" :href="route('vendor.ready')" :current="request()->routeIs('vendor.ready')" wire:navigate class="kk-nav-link">{{ __('Siap Diambil') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('vendor.sales')" :current="request()->routeIs('vendor.sales')" wire:navigate class="kk-nav-link">{{ __('Riwayat Penjualan') }}</flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Akun')" class="grid">
                        <flux:sidebar.item icon="building-storefront" :href="route('vendor.profile')" :current="request()->routeIs('vendor.profile')" wire:navigate class="kk-nav-link">{{ __('Profil Kantin') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="cog" :href="route('profile.edit')" wire:navigate class="kk-nav-link">{{ __('Pengaturan') }}</flux:sidebar.item>
                    </flux:sidebar.group>
                @elseif ($role === 'admin')
                    <flux:sidebar.group :heading="__('Ringkasan')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate class="kk-nav-link">{{ __('Dashboard Admin') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="chart-bar" :href="route('admin.reports')" :current="request()->routeIs('admin.reports')" wire:navigate class="kk-nav-link">{{ __('Laporan') }}</flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Manajemen')" class="grid">
                        <flux:sidebar.item icon="users" :href="route('admin.users')" :current="request()->routeIs('admin.users')" wire:navigate class="kk-nav-link">{{ __('Manajemen Pengguna') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="user-group" :href="route('admin.sellers')" :current="request()->routeIs('admin.sellers')" wire:navigate class="kk-nav-link">{{ __('Manajemen Penjual') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="building-storefront" :href="route('admin.kantin')" :current="request()->routeIs('admin.kantin')" wire:navigate class="kk-nav-link">{{ __('Manajemen Kantin') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="squares-2x2" :href="route('admin.products')" :current="request()->routeIs('admin.products')" wire:navigate class="kk-nav-link">{{ __('Manajemen Produk') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="tag" :href="route('admin.categories')" :current="request()->routeIs('admin.categories')" wire:navigate class="kk-nav-link">{{ __('Kategori') }}</flux:sidebar.item>
                    </flux:sidebar.group>

                    <flux:sidebar.group :heading="__('Pemantauan')" class="grid">
                        <flux:sidebar.item icon="credit-card" :href="route('admin.transactions')" :current="request()->routeIs('admin.transactions')" wire:navigate class="kk-nav-link">{{ __('Semua Transaksi') }}</flux:sidebar.item>
                        <flux:sidebar.item icon="cog" :href="route('profile.edit')" wire:navigate class="kk-nav-link">{{ __('Pengaturan Sistem') }}</flux:sidebar.item>
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <div class="mx-3 mb-3 rounded-xl border border-brand-100 bg-brand-50/60 p-3 text-xs text-brand-800 dark:border-brand-500/20 dark:bg-brand-500/5 dark:text-brand-200">
                <flux:icon name="sparkles" class="mb-1 size-4" />
                <p class="font-semibold">{{ __('KantinKampus') }}</p>
                <p class="mt-0.5 opacity-80">{{ __('Pesan lebih cepat, tanpa antre.') }}</p>
            </div>

            <x-desktop-user-menu class="hidden lg:block" :name="$user?->name ?? ''" />
        </flux:sidebar>

        <flux:header class="sticky top-0 z-30 border-b border-zinc-200/80 bg-white/85 backdrop-blur-xl dark:border-zinc-800 dark:bg-zinc-900/85">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2 lg:hidden">
                <span class="flex size-8 items-center justify-center rounded-lg bg-brand-600 text-white"><flux:icon name="sparkles" class="size-4" /></span>
                <span class="text-sm font-bold text-zinc-900 dark:text-white">{{ config('app.name') }}</span>
            </a>

            <flux:spacer />

            <div class="flex items-center gap-1.5">
                @if ($role === 'mahasiswa')
                    <a href="{{ route('mahasiswa.cart') }}" wire:navigate
                        class="relative flex size-10 items-center justify-center rounded-xl text-zinc-500 transition hover:bg-brand-50 hover:text-brand-600 active:scale-95 dark:text-zinc-400 dark:hover:bg-brand-500/10"
                        aria-label="{{ __('Keranjang') }}"
                    >
                        <flux:icon name="shopping-cart" class="size-5" />
                        @if ($cartCount > 0)
                            <span class="kk-badge-pop absolute top-0.5 right-0.5 inline-flex min-w-4 items-center justify-center rounded-full bg-brand-500 px-1 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                        @endif
                    </a>
                @endif

                <a href="{{ $role === 'mahasiswa' ? route('mahasiswa.notifications') : route('profile.edit') }}" wire:navigate
                    class="relative flex size-10 items-center justify-center rounded-xl text-zinc-500 transition hover:bg-brand-50 hover:text-brand-600 active:scale-95 dark:text-zinc-400 dark:hover:bg-brand-500/10"
                    aria-label="{{ __('Notifikasi') }}"
                >
                    <flux:icon name="bell" class="size-5" />
                    @if ($unreadCount > 0)
                        <span class="kk-badge-pop absolute top-0.5 right-0.5 inline-flex min-w-4 items-center justify-center rounded-full bg-saffron-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
                    @endif
                </a>

                <flux:dropdown position="bottom" align="end" class="lg:hidden">
                    <flux:button variant="ghost" size="sm" class="!size-10 !p-0">
                        <flux:avatar :name="$user?->name ?? ''" :initials="$user?->initials() ?? ''" class="size-8" />
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>{{ __('Pengaturan') }}</flux:menu.item>
                        <flux:menu.separator />
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer">{{ __('Log out') }}</flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </div>
        </flux:header>

        <flux:main class="kk-scroll mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="animate-fade-up">
                {{ $slot }}
            </div>
        </flux:main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
