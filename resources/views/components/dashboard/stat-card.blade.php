@props([
    'label',
    'value',
    'icon',
    'hint' => null,
    'tone' => 'brand',
    'trend' => null,
])

@php
    $tones = [
        'brand' => 'from-brand-500 to-emerald-600',
        'amber' => 'from-saffron-400 to-orange-500',
        'blue' => 'from-sky-500 to-blue-600',
        'rose' => 'from-rose-400 to-red-500',
        'violet' => 'from-violet-500 to-purple-600',
    ];
    $gradient = $tones[$tone] ?? $tones['brand'];
@endphp

<div class="kk-card kk-card-hover group animate-fade-up p-5">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="truncate text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
            <p class="mt-2 text-2xl font-extrabold tracking-tight text-zinc-900 tabular-nums dark:text-white">{{ $value }}</p>

            @if ($hint)
                <p class="mt-1.5 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
            @endif

            @if ($trend)
                <p class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-400">
                    <flux:icon name="sparkles" class="size-3" /> {{ $trend }}
                </p>
            @endif
        </div>

        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br {{ $gradient }} text-white shadow-md shadow-brand-600/15 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-6">
            <flux:icon :name="$icon" class="size-5" />
        </span>
    </div>
</div>
