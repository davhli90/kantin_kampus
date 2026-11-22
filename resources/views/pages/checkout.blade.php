<?php

use App\Actions\Cart\CartAccessGuard;
use App\Actions\Checkout\CreateOrderAction;
use App\Actions\Orders\PayOrderAction;
use App\Exceptions\OutOfStockException;
use App\Models\CartItem;
use App\Models\Order;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

new class extends Component
{
    /**
     * @var Collection<int, CartItem>
     */
    public Collection $items;

    public string $paymentMethod = 'qris';

    public string $payError = '';

    public function mount(): void
    {
        $this->items = (new CartAccessGuard)(auth()->user())->items()->with('product')->get();

        if ($this->items->isEmpty()) {
            $this->redirect(route('mahasiswa.cart'));
        }
    }

    public function confirmOrder(): Redirector
    {
        (new CreateOrderAction)(auth()->user());

        $this->redirect(route('mahasiswa.orders'));
    }

    public function payOrder(): Redirector
    {
        try {
            $orders = (new CreateOrderAction)(auth()->user());
            $order = $orders->first();

            if (! $order) {
                $this->payError = __('Keranjang belum ada yang dipesan.');

                return $this;
            }

            (new PayOrderAction)(auth()->user(), $order, $this->paymentMethod);

            $this->redirect(route('mahasiswa.orders'));

            return $this;
        } catch (OutOfStockException $e) {
            $this->payError = $e->getMessage();

            return $this;
        }
    }

    public function subtotal(): float
    {
        return (float) $this->items->sum(fn (CartItem $item) => (float) $item->price * $item->quantity);
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Checkout"
        :title="__('Ringkasan Pesanan')"
        :description="__('Periksa daftar menu dan pilih metode pembayaran.')"
        icon="credit-card"
    >
        <a href="{{ route('mahasiswa.cart') }}" wire:navigate class="kk-btn kk-btn-ghost">
            <flux:icon name="arrow-left-start-on-rectangle" class="size-4" />
            {{ __('Keranjang') }}
        </a>
    </x-ui.page-header>

    <div class="kk-card animate-fade-up flex flex-col gap-3 border-saffron-200 bg-saffron-50/70 p-4 sm:flex-row sm:items-center dark:border-saffron-500/25 dark:bg-saffron-500/10">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-saffron-100 text-saffron-600 dark:bg-saffron-500/20 dark:text-saffron-300">
            <flux:icon name="credit-card" class="size-5" />
        </span>
        <div>
            <p class="text-sm font-bold text-saffron-800 dark:text-saffron-200">
                {{ __('Pembayaran simulasi — tidak terhubung ke payment gateway.') }}
            </p>
            <p class="mt-0.5 text-xs text-saffron-700/80 dark:text-saffron-300/80">
                {{ __('Status pesanan akan diperbarui secara manual oleh kantin setelah pesanan dibuat.') }}
            </p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <section class="kk-card animate-fade-up p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="kk-section-title">{{ __('Daftar Pesanan') }}</h2>
                <span class="kk-chip bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                    {{ __(':count menu', ['count' => $items->count()]) }}
                </span>
            </div>

            <div class="mt-5 divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($items as $item)
                    @php
                        $product = $item->product;
                    @endphp

                    <div class="flex flex-wrap items-center justify-between gap-4 py-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="size-14 shrink-0 overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800">
                                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-full object-cover" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-bold text-zinc-900 dark:text-white">{{ $product->name }}</p>
                                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $product->vendor->name }} · {{ $product->category->name }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="kk-chip bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ __('x :qty', ['qty' => $item->quantity]) }}
                            </span>
                            <span class="font-extrabold text-zinc-900 dark:text-white">
                                {{ rupiah((float) $item->price * $item->quantity) }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="kk-card h-fit animate-fade-up p-5 sm:p-6 lg:sticky lg:top-6">
            <h2 class="kk-section-title">{{ __('Pembayaran') }}</h2>
            <p class="kk-muted mt-1 text-xs">{{ __('Pilih metode pembayaran simulasi di bawah ini.') }}</p>

            @php
                $methodLabels = [
                    'qris' => __('QRIS'),
                    'transfer' => __('Transfer Bank'),
                    'cash' => __('Tunai / Di Tempat'),
                ];
            @endphp

            <div class="mt-5 grid gap-2">
                @foreach (Order::PAYMENT_METHODS as $method)
                    <label
                        class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition-all duration-200 {{ $paymentMethod === $method ? 'border-brand-500 bg-brand-50 shadow-sm dark:bg-brand-500/10' : 'border-zinc-200 hover:border-brand-200 dark:border-zinc-700' }}"
                    >
                        <input type="radio" wire:model="paymentMethod" value="{{ $method }}" class="sr-only" />
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $paymentMethod === $method ? 'bg-brand-600 text-white' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800' }}">
                            <flux:icon name="credit-card" class="size-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                                {{ $methodLabels[$method] ?? $method }}
                            </span>
                            <span class="block text-[11px] text-zinc-400">{{ __('Simulasi') }}</span>
                        </span>
                        <span class="flex size-4 shrink-0 items-center justify-center rounded-full border-2 {{ $paymentMethod === $method ? 'border-brand-600' : 'border-zinc-300 dark:border-zinc-600' }}">
                            @if ($paymentMethod === $method)
                                <span class="size-2 rounded-full bg-brand-600"></span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="mt-6 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <p class="kk-muted text-sm">{{ __('Total Pembayaran') }}</p>
                        <p class="mt-0.5 text-[11px] text-zinc-400">{{ __('Sudah termasuk seluruh menu pesanan.') }}</p>
                    </div>
                    <p class="text-right text-2xl font-extrabold tracking-tight text-brand-600 dark:text-brand-400">
                        {{ rupiah($this->subtotal()) }}
                    </p>
                </div>
            </div>

            @if ($payError !== '')
                <div class="animate-pop mt-4 rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300">
                    {{ $payError }}
                </div>
            @endif

            <div class="mt-6 grid gap-2">
                <button
                    type="button"
                    wire:click="confirmOrder"
                    wire:loading.attr="disabled"
                    class="kk-btn kk-btn-ghost w-full"
                >
                    {{ __('Pesankan') }}
                </button>
                <button
                    type="button"
                    wire:click="payOrder"
                    wire:loading.attr="disabled"
                    class="kk-btn kk-btn-primary w-full"
                >
                    <span wire:loading.remove.delay class="inline-flex items-center gap-2">
                        <flux:icon name="check-circle" class="size-4" />
                        {{ __('Pesankan & Bayar') }}
                    </span>
                    <span wire:loading.delay class="inline-flex items-center gap-2">
                        <span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        {{ __('Memproses...') }}
                    </span>
                </button>
            </div>
        </aside>
    </div>
</div>
