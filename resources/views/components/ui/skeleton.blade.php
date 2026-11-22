@props(['rows' => 3])

<div class="space-y-3" aria-hidden="true">
    @for ($i = 0; $i < $rows; $i++)
        <div class="kk-card flex items-center gap-4 p-4">
            <div class="kk-skeleton size-12 shrink-0 rounded-xl"></div>
            <div class="flex-1 space-y-2">
                <div class="kk-skeleton h-3.5 w-2/5"></div>
                <div class="kk-skeleton h-3 w-3/5"></div>
            </div>
            <div class="kk-skeleton hidden h-8 w-20 rounded-lg sm:block"></div>
        </div>
    @endfor
</div>
