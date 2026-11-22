<x-layouts::auth :title="__('Atur ulang password')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Atur ulang password')" :description="__('Masukkan password baru Anda di bawah ini.')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-6">
            @csrf
            <!-- Token -->
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <!-- Email Address -->
            <flux:input
                name="email"
                value="{{ request('email') }}"
                :label="__('Email')"
                type="email"
                required
                autocomplete="email"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Konfirmasi password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Ulangi password baru')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <button type="submit" class="kk-btn-primary w-full !py-3" data-test="reset-password-button">
                    <flux:icon name="check-circle" class="size-4" /> {{ __('Simpan Password Baru') }}
                </button>
            </div>
        </form>
    </div>
</x-layouts::auth>
