@props(['status'])

@php
    $value = $status instanceof \App\Enums\OrderStatus ? $status->value : (string) $status;
    $styles = [
        'pending' => 'bg-saffron-100 text-saffron-700 ring-saffron-200 dark:bg-saffron-500/15 dark:text-saffron-300 dark:ring-saffron-500/25',
        'paid' => 'bg-sky-100 text-sky-700 ring-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-sky-500/25',
        'confirmed' => 'bg-indigo-100 text-indigo-700 ring-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-500/25',
        'preparing' => 'bg-violet-100 text-violet-700 ring-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:ring-violet-500/25',
        'ready' => 'bg-brand-100 text-brand-700 ring-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-500/25',
        'completed' => 'bg-emerald-100 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/25',
        'cancelled' => 'bg-red-100 text-red-700 ring-red-200 dark:bg-red-500/15 dark:text-red-300 dark:ring-red-500/25',
        'active' => 'bg-brand-100 text-brand-700 ring-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-500/25',
        'disabled' => 'bg-zinc-200 text-zinc-600 ring-zinc-300 dark:bg-zinc-700 dark:text-zinc-300 dark:ring-zinc-600',
    ];
    $class = $styles[$value] ?? $styles['pending'];
    $label = $status instanceof \App\Enums\OrderStatus ? $status->label() : ucfirst(str_replace('_', ' ', $value));
@endphp

<span {{ $attributes->merge(['class' => 'kk-chip ring-1 '.$class]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>
    {{ $label }}
</span>
