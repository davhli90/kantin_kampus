<x-layouts::auth :title="__('Masuk')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Selamat datang kembali')" :description="__('Masuk dengan email dan password Anda untuk melanjutkan.')" />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="email"
                :label="__('Alamat email')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@kampus.ac.id"
                icon="envelope"
            />

            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Masukkan password')"
                    viewable
                    icon="lock-closed"
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Lupa password?') }}
                    </flux:link>
                @endif
            </div>

            <flux:checkbox name="remember" :label="__('Ingat saya')" :checked="old('remember')" />

            <button type="submit" class="kk-btn-primary w-full !py-3" data-test="login-button">
                <flux:icon name="arrow-right-end-on-rectangle" class="size-4" /> {{ __('Masuk ke Akun') }}
            </button>
        </form>

        @if (Route::has('register'))
            <div class="text-center text-sm text-zinc-500 dark:text-zinc-400">
                <span>{{ __('Belum punya akun?') }}</span>
                <flux:link :href="route('register')" wire:navigate>{{ __('Daftar sebagai mahasiswa') }}</flux:link>
            </div>
        @endif
    </div>
</x-layouts::auth>
