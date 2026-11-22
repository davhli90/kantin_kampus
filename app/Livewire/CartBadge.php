<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class CartBadge extends Component
{
    public int $count = 0;

    public function mount(): void
    {
        $this->refresh();
    }

    public function refresh(): void
    {
        $this->count = auth()->check()
            ? (auth()->user()->carts()->first()?->items()->count() ?? 0)
            : 0;
    }

    public function render(): View
    {
        return view('livewire.cart-badge');
    }
}
