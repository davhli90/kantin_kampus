@props([
    'eyebrow',
    'title',
    'description',
    'icon' => 'sparkles',
])

<section class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-800 to-emerald-950 px-6 py-8 text-white shadow-xl shadow-brand-900/15 sm:px-8">
    <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-brand-400/25 blur-3xl animate-float"></div>
    <div class="pointer-events-none absolute -bottom-28 left-1/3 size-64 rounded-full bg-saffron-400/15 blur-3xl animate-float" style="animation-delay: -3s"></div>
    <div class="pointer-events-none absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 22px 22px"></div>

    <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
        <div class="max-w-2xl space-y-3">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-100 ring-1 ring-white/10 backdrop-blur">
                <flux:icon :name="$icon" class="size-4" />
                {{ $eyebrow }}
            </span>

            <flux:heading size="xl" level="1" class="text-white">{{ $title }}</flux:heading>
            <flux:text class="text-brand-100/80">{{ $description }}</flux:text>
        </div>

        <flux:badge variant="solid" color="emerald" rounded class="self-start shadow-lg sm:self-auto">
            {{ auth()->user()->role->label() }}
        </flux:badge>
    </div>
</section>
