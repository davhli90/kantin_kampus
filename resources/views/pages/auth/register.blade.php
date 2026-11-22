<x-layouts::auth :title="__('Daftar Mahasiswa')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Buat akun mahasiswa')"
            :description="__('Daftar untuk mulai memesan makanan dan minuman di kantin kampus.')"
        />

        <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="name"
                :label="__('Nama lengkap')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                placeholder="Nama lengkap"
            />

            <flux:input
                name="email"
                :label="__('Email')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="nama@kampus.ac.id"
            />

            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                viewable
            />

            <flux:input
                name="password_confirmation"
                :label="__('Konfirmasi password')"
                type="password"
                required
                autocomplete="new-password"
                placeholder="Ulangi password"
                viewable
            />

            <button type="submit" class="kk-btn-primary w-full !py-3" data-test="register-button">
                <flux:icon name="user-plus" class="size-4" /> {{ __('Daftar sebagai mahasiswa') }}
            </button>
        </form>

        <div class="space-x-1 text-center text-sm text-zinc-500 dark:text-zinc-400 rtl:space-x-reverse">
            <span>{{ __('Sudah punya akun?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Masuk') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
