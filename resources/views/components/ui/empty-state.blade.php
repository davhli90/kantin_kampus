@props(['icon' => 'inbox', 'title', 'description' => null])

<div class="kk-card animate-fade-up flex flex-col items-center justify-center px-6 py-14 text-center">
    <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-500 dark:bg-brand-500/10 dark:text-brand-400">
        <flux:icon :name="$icon" class="size-7" />
    </span>
    <p class="mt-4 text-base font-bold text-zinc-800 dark:text-white">{{ $title }}</p>
    @if ($description)
        <p class="mt-1.5 max-w-md text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
    @endif
    @if (isset($slot) && trim($slot) !== '')
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
