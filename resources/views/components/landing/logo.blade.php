@props([
    'compact' => false,
])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 dark:bg-emerald-500 dark:text-emerald-950">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-5">
            <path d="M4 10h16v.75A8.25 8.25 0 0 1 11.75 19h-.5A8.25 8.25 0 0 1 4 10.75V10Z" />
            <path d="M2.5 10h19" />
            <path d="M9 6.5c0-1 .9-1.35.9-2.5" />
            <path d="M13 6.5c0-1 .9-1.35.9-2.5" />
        </svg>
    </span>

    @unless ($compact)
        <span class="text-lg font-semibold tracking-tight text-emerald-950 dark:text-emerald-50">
            Kantin<span class="text-emerald-600 dark:text-emerald-400">Kampus</span>
        </span>
    @endunless
</span>
