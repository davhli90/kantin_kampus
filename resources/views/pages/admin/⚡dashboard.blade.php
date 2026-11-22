<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public int $userCount = 0;

    public int $mahasiswaCount = 0;

    public int $vendorCount = 0;

    public int $adminCount = 0;

    public int $productCount = 0;

    public int $orderCount = 0;

    public float $totalSales = 0;

    /**
     * @var Collection<int, User>
     */
    public Collection $users;

    /**
     * @var Collection<int, Category>
     */
    public Collection $categories;

    public string $newUserName = '';

    public string $newUserEmail = '';

    public string $newUserPassword = '';

    public string $newUserRole = 'mahasiswa';

    public string $statusMessage = '';

    public string $categoryName = '';

    public string $categorySlug = '';

    /**
     * @var Collection<int, array{product: string, qty: int, total: float}>
     */
    public Collection $salesByProduct;

    /**
     * @var Collection<int, array{date: string, qty: int, total: float}>
     */
    public Collection $salesByDay;

    /**
     * @var Collection<int, array{status: string, count: int}>
     */
    public Collection $statusDistribution;

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->userCount = User::query()->count();
        $this->mahasiswaCount = User::query()->where('role', UserRole::Mahasiswa->value)->count();
        $this->vendorCount = User::query()->where('role', UserRole::Vendor->value)->count();
        $this->adminCount = User::query()->where('role', UserRole::Admin->value)->count();
        $this->productCount = Product::query()->count();
        $this->orderCount = Order::query()->count();
        $this->totalSales = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->get()
            ->sum(fn (Order $order) => $order->totalAmount());

        $this->users = User::query()->orderBy('id')->get();
        $this->categories = Category::query()->orderBy('name')->get();

        $sales = OrderItem::query()
            ->whereHas('order', fn ($query) => $query->where('status', '!=', OrderStatus::Cancelled))
            ->with('product');

        $this->salesByProduct = $sales
            ->get()
            ->groupBy('product_id')
            ->map(fn ($items, $productId) => [
                'product' => $items->first()->product?->name ?? '#'.$productId,
                'qty' => $items->sum('quantity'),
                'total' => (float) $items->sum(fn ($item) => $item->price * $item->quantity),
            ])
            ->sortByDesc('total')
            ->take(10)
            ->values();

        $this->salesByDay = $sales
            ->get()
            ->groupBy(fn ($item) => $item->order->created_at?->format('Y-m-d') ?? '?')
            ->map(fn ($items, $date) => [
                'date' => $date,
                'qty' => $items->sum('quantity'),
                'total' => (float) $items->sum(fn ($item) => $item->price * $item->quantity),
            ])
            ->sortKeys()
            ->take(30)
            ->values();

        $this->statusDistribution = Order::query()
            ->groupBy('status')
            ->get()
            ->map(fn ($group) => ['status' => $group->first()->status->label(), 'count' => $group->count()])
            ->sortByDesc('count');
    }

    public function createUser(): void
    {
        $email = Str::lower($this->newUserEmail);

        $validated = Validator::make([
            'name' => $this->newUserName,
            'email' => $email,
            'password' => $this->newUserPassword,
            'role' => $this->newUserRole,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(UserRole::values())],
        ])->validate();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->forceFill([
            'role' => UserRole::from($validated['role']),
            'email_verified_at' => now(),
        ])->save();

        $this->statusMessage = __('Akun :name dibuat.', ['name' => $user->name]);
        $this->newUserName = '';
        $this->newUserEmail = '';
        $this->newUserPassword = '';
        $this->newUserRole = UserRole::Mahasiswa->value;

        $this->refreshData();
    }

    public function toggleUserStatus(User $user): void
    {
        $user->forceFill([
            'status' => $user->isActive() ? 'disabled' : 'active',
        ])->save();

        $this->refreshData();
    }

    public function createCategory(): void
    {
        $validated = Validator::make([
            'name' => $this->categoryName,
            'slug' => $this->categorySlug,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:categories,slug'],
        ])->validate();

        $slug = Str::slug($validated['slug'] !== '' ? $validated['slug'] : $validated['name']);
        $base = $slug;
        $i = 2;

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        Category::create(['name' => $validated['name'], 'slug' => $slug]);

        $this->categoryName = '';
        $this->categorySlug = '';

        $this->refreshData();
    }

    public function deleteCategory(Category $category): void
    {
        if ($category->products()->exists()) {
            abort(422, __('Kategori masih memiliki produk.'));
        }

        $category->delete();

        $this->refreshData();
    }
}; ?>

<div class="min-h-screen space-y-6">
        <x-ui.page-header
            eyebrow="Dashboard Admin"
            :title="__('Pusat Kendali KantinKampus')"
            :description="__('Awasi pengguna, tenant, kategori, produk, pesanan, dan laporan transaksi.')"
            icon="shield-check"
        >
            <a href="{{ route('admin.reports') }}" wire:navigate class="kk-btn-primary">
                <flux:icon name="chart-bar" class="size-4" /> {{ __('Lihat Laporan') }}
            </a>
            <a href="{{ route('admin.transactions') }}" wire:navigate class="kk-btn-ghost">
                <flux:icon name="credit-card" class="size-4" /> {{ __('Transaksi') }}
            </a>
        </x-ui.page-header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.stat-card :label="__('Mahasiswa')" :value="$mahasiswaCount" icon="users" tone="blue" />
            <x-dashboard.stat-card :label="__('Vendor')" :value="$vendorCount" icon="building-storefront" tone="violet" />
            <x-dashboard.stat-card :label="__('Produk')" :value="$productCount" icon="squares-2x2" tone="amber" />
            <x-dashboard.stat-card :label="__('Transaksi')" :value="$orderCount" icon="receipt-percent" tone="brand" />
            <x-dashboard.stat-card :label="__('Total penjualan')" :value="rupiah($totalSales)" icon="banknotes" tone="brand" />
        </div>

        @if ($salesByDay->isNotEmpty())
            <section class="kk-card animate-fade-up p-5 sm:p-6">
                <h2 class="kk-section-title">{{ __('Tren Penjualan') }}</h2>
                <p class="kk-muted mt-0.5">{{ __('Omzet harian dari seluruh kantin.') }}</p>
                @php $maxDay = max(1, (float) $salesByDay->max('total')); @endphp
                <div class="mt-6 flex h-36 items-end gap-1.5 overflow-x-auto kk-scroll">
                    @foreach ($salesByDay as $item)
                        <div class="group flex h-full min-w-6 flex-1 flex-col items-center justify-end gap-2" wire:key="day-{{ $item['date'] }}">
                            <span class="text-[9px] font-semibold text-zinc-500 opacity-0 transition group-hover:opacity-100">{{ rupiah($item['total']) }}</span>
                            <div class="w-full rounded-t-md bg-gradient-to-t from-brand-600 to-brand-400 transition-all duration-500 group-hover:from-saffron-500 group-hover:to-saffron-400" style="height: {{ max(3, (int) round(($item['total'] / $maxDay) * 100)) }}%"></div>
                            <span class="text-[9px] text-zinc-400">{{ \Illuminate\Support\Str::limit($item['date'], 5, '') }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid gap-4 lg:grid-cols-[1.2fr_1fr]">
            <div class="space-y-4">
                <section class="kk-card animate-fade-up p-5 sm:p-6">
                    <flux:heading size="lg">{{ __('Kelola Pengguna') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Mahasiswa, vendor, dan admin. Status akun dapat diganti.') }}</flux:text>

                    <form wire:submit="createUser" class="mt-5 grid gap-4 sm:grid-cols-[1.3fr_1.3fr_1fr_auto]">
                        <flux:input wire:model="newUserName" :placeholder="__('Nama')" />
                        <flux:input wire:model="newUserEmail" type="email" :placeholder="__('Email')" />
                        <flux:input wire:model="newUserPassword" type="password" :placeholder="__('Password')" />
                        <flux:select wire:model="newUserRole" class="w-full">
                            @foreach (UserRole::cases() as $role)
                                <flux:select.option value="{{ $role->value }}">{{ $role->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <button type="submit" class="kk-btn-primary">
                            {{ __('Buat Akun') }}
                        </button>
                    </form>

                    @if ($statusMessage !== '')
                        <p class="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                            {{ $statusMessage }}
                        </p>
                    @endif

                    <table class="mt-5 w-full text-sm">
                        <thead>
                            <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                                <th class="py-3 pe-4">{{ __('Nama') }}</th>
                                <th class="py-3 pe-4">{{ __('Email') }}</th>
                                <th class="py-3 pe-4">{{ __('Role') }}</th>
                                <th class="py-3 pe-4">{{ __('Status') }}</th>
                                <th class="py-3 pe-4">{{ __('Di buat') }}</th>
                                <th class="py-3 pe-4">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-800" wire:key="{{ $user->id }}">
                                    <td class="py-3 pe-4 font-medium text-zinc-900 dark:text-zinc-100">{{ $user->name }}</td>
                                    <td class="py-3 pe-4 text-zinc-500 dark:text-zinc-400">{{ $user->email }}</td>
                                    <td class="py-3 pe-4">{{ $user->role->label() }}</td>
                                    <td class="py-3 pe-4">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $user->isActive() ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300' }}">
                                            {{ $user->isActive() ? __('Active') : __('Disabled') }}
                                        </span>
                                    </td>
                                    <td class="py-3 pe-4 text-zinc-500 dark:text-zinc-400">{{ $user->created_at?->format('d M Y') }}</td>
                                    <td class="py-3 pe-4">
                                        <button type="button" wire:click="toggleUserStatus({{ $user->id }})"
                                            class="rounded-lg border px-3 py-1.5 text-xs font-medium {{ $user->isActive() ? 'border-red-300 text-red-600 hover:bg-red-50 dark:border-red-500/30' : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-500/30' }}"
                                        >
                                            {{ $user->isActive() ? __('Nonaktifkan') : __('Aktifkan') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            </div>

            <div class="space-y-4">
                <section class="kk-card animate-fade-up p-5 sm:p-6">
                    <flux:heading size="lg">{{ __('Kelola Kategori') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Kategori untuk kurasi katalog kampus.') }}</flux:text>

                    <form wire:submit="createCategory" class="mt-5 flex flex-wrap gap-3">
                        <flux:input wire:model="categoryName" placeholder="{{ __('Nama') }}" class="w-full sm:max-w-[180px]" />
                        <flux:input wire:model="categorySlug" placeholder="{{ __('Slug (opsional)') }}" class="w-full sm:max-w-[160px]" />
                        <button type="submit" class="kk-btn-primary">
                            {{ __('Tambah Kategori') }}
                        </button>
                    </form>

                    <table class="mt-5 w-full text-sm">
                        <thead>
                            <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                                <th class="py-3 pe-4">{{ __('Nama') }}</th>
                                <th class="py-3 pe-4">{{ __('Slug') }}</th>
                                <th class="py-3 pe-4">{{ __('Produk') }}</th>
                                <th class="py-3 pe-4">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-800" wire:key="{{ $category->id }}">
                                    <td class="py-3 pe-4 font-medium text-zinc-900 dark:text-zinc-100">{{ $category->name }}</td>
                                    <td class="py-3 pe-4 font-mono text-zinc-500 dark:text-zinc-400">{{ $category->slug }}</td>
                                    <td class="py-3 pe-4">{{ $category->products()->count() }}</td>
                                    <td class="py-3 pe-4">
                                        <button type="button" wire:click="deleteCategory({{ $category->id }})"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30"
                                        >
                                            {{ __('Hapus') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="kk-card animate-fade-up p-5 sm:p-6">
                <flux:heading size="lg">{{ __('Produk Terlaris') }}</flux:heading>
                <table class="mt-5 w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                            <th class="py-3 pe-4">{{ __('Produk') }}</th>
                            <th class="py-3 pe-4 text-right">{{ __('Qty') }}</th>
                            <th class="py-3 pe-4 text-right">{{ __('Total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($salesByProduct as $item)
                            <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-800" wire:key="{{ $item['product'] }}">
                                <td class="py-3 pe-4">{{ $item['product'] }}</td>
                                <td class="py-3 pe-4 text-right font-medium text-zinc-900 dark:text-zinc-100">{{ $item['qty'] }}</td>
                                <td class="py-3 pe-4 text-right font-bold text-zinc-900 dark:text-zinc-100">
                                    {{ __('Rp ') }}{{ number_format($item['total'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($salesByProduct->isEmpty())
                    <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Belum ada penjualan.') }}</p>
                @endif
            </section>

            <section class="kk-card animate-fade-up p-5 sm:p-6">
                <flux:heading size="lg">{{ __('Pesanan per Hari') }}</flux:heading>
                <table class="mt-5 w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                            <th class="py-3 pe-4">{{ __('Tanggal') }}</th>
                            <th class="py-3 pe-4 text-right">{{ __('Qty') }}</th>
                            <th class="py-3 pe-4 text-right">{{ __('Total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($salesByDay as $item)
                            <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-800" wire:key="{{ $item['date'] }}">
                                <td class="py-3 pe-4">{{ \Illuminate\Support\Carbon::parse($item['date'])->format('d M Y') }}</td>
                                <td class="py-3 pe-4 text-right font-medium text-zinc-900 dark:text-zinc-100">{{ $item['qty'] }}</td>
                                <td class="py-3 pe-4 text-right font-bold text-zinc-900 dark:text-zinc-100">
                                    {{ __('Rp ') }}{{ number_format($item['total'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($salesByDay->isEmpty())
                    <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Belum ada data penjualan.') }}</p>
                @endif
            </section>
        </div>

        <section class="kk-card animate-fade-up p-5 sm:p-6">
            <flux:heading size="lg">{{ __('Distribusi Status') }}</flux:heading>
            <table class="mt-5 w-full text-sm">
                <thead>
                    <tr class="border-b border-zinc-200 text-left text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                        <th class="py-3 pe-4">{{ __('Status') }}</th>
                        <th class="py-3 pe-4 text-right">{{ __('Jumlah') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($statusDistribution as $item)
                        <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-800" wire:key="{{ $item['status'] }}">
                            <td class="py-3 pe-4">{{ $item['status'] }}</td>
                            <td class="py-3 pe-4 text-right font-semibold text-zinc-900 dark:text-zinc-100">{{ $item['count'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
</div>
