<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 antialiased dark:bg-zinc-950">
        <div class="grid min-h-svh lg:grid-cols-2">
            <div class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-emerald-950 p-10 text-white lg:flex lg:flex-col">
                <div class="pointer-events-none absolute -right-20 -top-20 size-80 rounded-full bg-brand-400/20 blur-3xl animate-float"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-16 size-72 rounded-full bg-saffron-400/15 blur-3xl animate-float" style="animation-delay: -3s"></div>
                <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px"></div>

                <a href="{{ route('home') }}" wire:navigate class="relative z-10 flex items-center gap-3 self-start">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/20 backdrop-blur">
                        <flux:icon name="sparkles" class="size-5" />
                    </span>
                    <span class="text-lg font-extrabold tracking-tight">{{ config('app.name', 'Laravel') }}</span>
                </a>

                <div class="relative z-10 my-auto max-w-lg space-y-6">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold uppercase tracking-widest text-brand-100 ring-1 ring-white/10">
                        <flux:icon name="sparkles" class="size-3.5" /> Kantin kampus modern
                    </span>
                    <h2 class="text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl">
                        {{ __('Pesan makanan kantin, tanpa antre panjang.') }}
                    </h2>
                    <p class="text-base leading-relaxed text-brand-100/80">
                        {{ __('Jelajahi menu, pesan dalam hitungan detik, dan pantau antrean pesanan secara real-time bersama KantinKampus.') }}
                    </p>

                    <div class="grid grid-cols-3 gap-3 pt-4">
                        @foreach ([['sparkles', __('Cepat')], ['clipboard-document-list', __('Terpantau')], ['check-circle', __('Mudah')]] as [$icon, $label])
                            <div class="rounded-2xl bg-white/10 p-3 text-center ring-1 ring-white/10 backdrop-blur transition-transform duration-300 hover:-translate-y-1">
                                <flux:icon :name="$icon" class="mx-auto size-5 text-brand-100" />
                                <p class="mt-2 text-xs font-semibold">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <p class="relative z-10 text-xs text-brand-200/70">&copy; {{ now()->year }} {{ config('app.name') }}. {{ __('Dibangun untuk kampus.') }}</p>
            </div>

            <div class="flex flex-col items-center justify-center px-6 py-10 sm:px-12">
                <div class="w-full max-w-md animate-fade-up">
                    <a href="{{ route('home') }}" wire:navigate class="mb-8 flex items-center justify-center gap-2 lg:hidden">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-brand-600 text-white"><flux:icon name="sparkles" class="size-5" /></span>
                        <span class="text-lg font-extrabold text-zinc-900 dark:text-white">{{ config('app.name') }}</span>
                    </a>

                    <div class="kk-card p-6 sm:p-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
