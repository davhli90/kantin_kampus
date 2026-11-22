@props(['title', 'description' => null, 'eyebrow' => null, 'icon' => null, 'back' => null])

<div class="mb-6 animate-fade-up">
    @if ($back)
        <a href="{{ $back }}" wire:navigate
            class="mb-3 inline-flex items-center gap-1.5 text-sm font-medium text-brand-600 transition hover:gap-2.5 hover:text-brand-700 dark:text-brand-400"
        >
            <flux:icon name="arrow-left-start-on-rectangle" class="size-4" /> {{ __('Kembali') }}
        </a>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            @if ($eyebrow)
                <p class="mb-1.5 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-brand-600 dark:text-brand-400">
                    @if ($icon) <flux:icon :name="$icon" class="size-4" /> @endif
                    {{ $eyebrow }}
                </p>
            @endif

            <h1 class="text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">{{ $title }}</h1>

            @if ($description)
                <p class="mt-1.5 max-w-2xl text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
            @endif
        </div>

        @if (isset($slot) && trim($slot) !== '')
            <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $slot }}</div>
        @endif
    </div>
</div>
