@props([
    'href',
    'variant' => 'primary',
    'size' => 'md',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600';

    $variants = [
        'primary' => 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/20 hover:bg-emerald-700 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400',
        'secondary' => 'border border-emerald-950/10 bg-white/70 text-emerald-950 hover:bg-white dark:border-white/15 dark:bg-white/5 dark:text-emerald-50 dark:hover:bg-white/10',
        'white' => 'bg-white text-emerald-700 shadow-lg shadow-emerald-950/10 hover:bg-emerald-50',
        'ghost' => 'text-emerald-900 hover:bg-emerald-950/5 dark:text-emerald-100 dark:hover:bg-white/10',
    ];

    $sizes = [
        'sm' => 'px-4 py-2 text-sm',
        'md' => 'px-5 py-2.5 text-sm',
        'lg' => 'px-6 py-3 text-base',
    ];
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => $base.' '.$variants[$variant].' '.$sizes[$size]]) }}>
    {{ $slot }}
</a>
