<span class="relative inline-flex items-center" aria-label="{{ __('Jumlah barang di keranjang: :count', ['count' => $count]) }}">
    @if ($count > 0)
        <span
            wire:key="badge-{{ $count }}"
            class="kk-badge-pop absolute -top-2 -right-2 inline-flex min-w-5 items-center justify-center rounded-full bg-emerald-500 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-sm ring-2 ring-white dark:ring-zinc-900"
        >
            {{ $count > 99 ? '99+' : $count }}
        </span>
    @endif
</span>
