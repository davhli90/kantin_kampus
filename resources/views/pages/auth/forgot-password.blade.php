<x-layouts::auth :title="__('Lupa password')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Lupa password?')" :description="__('Masukkan email Anda untuk menerima tautan pengaturan ulang password.')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Alamat email')"
                type="email"
                required
                autofocus
                placeholder="email@example.com"
            />

            <button type="submit" class="kk-btn-primary w-full !py-3" data-test="email-password-reset-link-button">
                <flux:icon name="envelope" class="size-4" /> {{ __('Kirim Tautan Reset') }}
            </button>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-400">
            <span>{{ __('Atau kembali ke') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('halaman masuk') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
