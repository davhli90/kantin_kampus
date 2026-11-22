<?php

use App\Actions\Products\CreateCategoryAction;
use App\Actions\Products\CreateProductAction;
use App\Actions\Products\DeleteProductAction;
use App\Actions\Products\UploadProductImageAction;
use App\Actions\Products\UpdateProductAction;
use App\Models\Category;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Livewire\Component;

new class extends Component
{
    /** @var Collection<int, Product> */
    public Collection $products;

    /** @var Collection<int, Category> */
    public Collection $categories;

    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public int $editingProductId = 0;

    public string $formName = '';

    public string $formCategoryId = '';

    public string $formDescription = '';

    public string $formPrice = '';

    public string $formCostPrice = '';

    public string $formStock = '';

    public string $formMinStock = '';

    public string $formPreparingTime = '';

    public string $formStatus = Product::STATUS_ACTIVE;

    public bool $formAvailable = true;

    public ?UploadedFile $formImage = null;

    public string $newImagePath = '';

    public string $existingImagePath = '';

    public string $newCategoryName = '';

    public function mount(): void
    {
        $this->categories = Category::query()->orderBy('name')->get();
        $this->refreshProducts();
    }

    public function refreshProducts(): void
    {
        $this->products = auth()->user()->products()->with(['category'])->orderBy('name')->get();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function openEditModal(Product $product): void
    {
        $this->authorize('update', $product);

        $this->formName = $product->name;
        $this->formCategoryId = (string) $product->category_id;
        $this->formDescription = (string) ($product->description ?? '');
        $this->formPrice = (string) $product->price;
        $this->formCostPrice = (string) ($product->cost_price ?? '0');
        $this->formStock = (string) $product->stock;
        $this->formMinStock = (string) ($product->min_stock ?? '0');
        $this->formPreparingTime = (string) $product->preparing_time;
        $this->formStatus = $product->status ?: Product::STATUS_ACTIVE;
        $this->formAvailable = (bool) $product->available;
        $this->existingImagePath = (string) ($product->image_path ?? '');
        $this->newImagePath = '';
        $this->editingProductId = $product->id;
        $this->showEditModal = true;
    }

    protected function resetForm(): void
    {
        $this->formName = '';
        $this->formCategoryId = '';
        $this->formDescription = '';
        $this->formPrice = '';
        $this->formCostPrice = '';
        $this->formStock = '';
        $this->formMinStock = '';
        $this->formPreparingTime = '';
        $this->formStatus = Product::STATUS_ACTIVE;
        $this->formAvailable = true;
        $this->formImage = null;
        $this->newImagePath = '';
        $this->existingImagePath = '';
        $this->editingProductId = 0;
    }

    /**
     * Upload, validate and store a product photo.
     */
    public function uploadImage(): void
    {
        if (! $this->formImage instanceof UploadedFile) {
            Flux::toast(variant: 'warning', text: __('Pilih foto terlebih dahulu.'));

            return;
        }

        $this->newImagePath = (new UploadProductImageAction)(
            $this->formImage,
            $this->formName
        );

        $this->formImage = null;

        Flux::toast(variant: 'success', text: __('Foto produk berhasil diunggah.'));
    }

    /**
     * Remove the staged or existing photo of the product being edited.
     */
    public function removeImage(): void
    {
        $this->formImage = null;
        $this->newImagePath = '';
        $this->existingImagePath = '';

        Flux::toast(variant: 'warning', text: __('Foto akan dihapus saat produk disimpan.'));
    }

    public function createProduct(): void
    {
        $attributes = $this->formAttributes();

        (new CreateProductAction)(auth()->user(), $attributes);

        $this->showCreateModal = false;
        $this->resetForm();
        $this->refreshProducts();

        Flux::toast(variant: 'success', text: __('Produk :name ditambahkan.', ['name' => $attributes['name']]));
    }

    public function updateProduct(): void
    {
        $product = Product::query()->findOrFail($this->editingProductId);

        (new UpdateProductAction)(auth()->user(), $product->id, $this->formAttributes());

        $this->showEditModal = false;
        $this->resetForm();
        $this->refreshProducts();

        Flux::toast(variant: 'success', text: __('Produk :name diperbarui.', ['name' => $product->name]));
    }

    public function createCategory(): void
    {
        $category = (new CreateCategoryAction)(auth()->user(), $this->newCategoryName);

        $this->formCategoryId = (string) $category->id;
        $this->newCategoryName = '';
        $this->categories = Category::query()->orderBy('name')->get();

        Flux::toast(variant: 'success', text: __('Kategori :name dibuat.', ['name' => $category->name]));
    }

    public function deleteProduct(Product $product): void
    {
        (new DeleteProductAction)(auth()->user(), $product->id);
        $this->refreshProducts();

        Flux::toast(variant: 'warning', text: __('Produk :name dinonaktifkan.', ['name' => $product->name]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function formAttributes(): array
    {
        return [
            'category_id' => (int) $this->formCategoryId,
            'name' => $this->formName,
            'description' => $this->formDescription !== '' ? $this->formDescription : null,
            'price' => $this->formPrice,
            'cost_price' => $this->formCostPrice !== '' ? $this->formCostPrice : 0,
            'stock' => (int) $this->formStock,
            'min_stock' => (int) $this->formMinStock,
            'preparing_time' => (int) $this->formPreparingTime,
            'status' => $this->formStatus,
            'available' => $this->formAvailable,
            'image_path' => $this->newImagePath !== ''
                ? $this->newImagePath
                : ($this->existingImagePath !== '' ? $this->existingImagePath : null),
        ];
    }
}; ?>

<div class="min-h-screen space-y-6">
    <x-ui.page-header
        eyebrow="Katalog"
        :title="__('Manajemen Produk')"
        :description="__('Kelola produk, harga, stok, dan ketersediaan menu kantin Anda.')"
        icon="squares-2x2"
    >
        <a href="{{ route('vendor.stock') }}" wire:navigate class="kk-btn-ghost">
            <flux:icon name="archive-box" class="size-4" /> {{ __('Manajemen Stok') }}
        </a>
        <a href="{{ route('vendor.products.create') }}" wire:navigate class="kk-btn-primary">
            <flux:icon name="plus-circle" class="size-4" /> {{ __('Tambah Produk') }}
        </a>
        <button type="button" wire:click="openCreateModal" class="kk-btn-soft" data-test="open-create-modal">
            <flux:icon name="plus" class="size-4" /> {{ __('Tambah Cepat') }}
        </button>
    </x-ui.page-header>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <div>
                <h2 class="kk-section-title">{{ __('Daftar Produk') }}</h2>
                <p class="kk-muted mt-0.5">{{ __(':count produk terdaftar.', ['count' => $products->count()]) }}</p>
            </div>
        </div>

        @if ($products->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="squares-2x2" :title="__('Belum ada produk')" :description="__('Tambahkan produk pertama Anda untuk mulai berjualan.')">
                    <button type="button" wire:click="openCreateModal" class="kk-btn-primary">{{ __('Tambah Produk') }}</button>
                </x-ui.empty-state>
            </div>
        @else
            <div class="kk-scroll overflow-x-auto">
                <table class="w-full min-w-[820px] text-sm">
                    <thead>
                        <tr class="border-b border-zinc-100 bg-zinc-50/70 text-left text-xs font-bold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/30">
                            <th class="px-5 py-3">{{ __('Produk') }}</th>
                            <th class="px-4 py-3">{{ __('Harga') }}</th>
                            <th class="px-4 py-3">{{ __('Stok') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($products as $product)
                            <tr class="transition-colors hover:bg-brand-50/40 dark:hover:bg-brand-500/5" wire:key="product-{{ $product->id }}">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="size-12 rounded-xl object-cover ring-1 ring-zinc-200 dark:ring-zinc-700" />
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-zinc-900 dark:text-white">{{ $product->name }}</p>
                                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $product->category->name }} · {{ $product->preparing_time }} {{ __('menit') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-zinc-900 dark:text-white">{{ rupiah($product->price) }}</p>
                                    <p class="text-xs text-zinc-400">{{ __('Modal') }}: {{ rupiah($product->cost_price) }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold tabular-nums text-zinc-800 dark:text-zinc-100">{{ $product->stock }}</p>
                                    <p class="text-xs {{ $product->isLowStock() || $product->stock <= 0 ? 'text-saffron-600 dark:text-saffron-400' : 'text-zinc-400' }}">
                                        {{ $product->stockStatusLabel() }} · {{ __('min') }} {{ $product->min_stock }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="kk-chip {{ $product->available && $product->status === Product::STATUS_ACTIVE ? 'bg-brand-100 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'bg-zinc-200 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300' }}">
                                        {{ $product->available && $product->status === Product::STATUS_ACTIVE ? __('Aktif') : __('Nonaktif') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="openEditModal({{ $product->id }})" class="kk-btn-ghost !px-3 !py-1.5 !text-xs">
                                            <flux:icon name="pencil" class="size-3.5" /> {{ __('Edit') }}
                                        </button>
                                        <button type="button" wire:click="deleteProduct({{ $product->id }})"
                                            wire:confirm="{{ __('Yakin nonaktifkan produk :name?', ['name' => $product->name]) }}"
                                            class="kk-btn-danger !px-3 !py-1.5 !text-xs"
                                        >
                                            <flux:icon name="trash" class="size-3.5" /> {{ __('Hapus') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <flux:modal wire:model="showCreateModal" class="max-w-3xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading level="3">{{ __('Tambah Produk Baru') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Lengkapi detail menu Anda.') }}</flux:text>
            </div>
            <button type="button" wire:click="$set('showCreateModal', false)" aria-label="{{ __('Tutup') }}" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <flux:icon name="x-mark" class="size-5" />
            </button>
        </div>

        <form wire:submit="createProduct" class="mt-6 grid gap-4 sm:grid-cols-2">
            <flux:field class="sm:col-span-2">
                <flux:label>{{ __('Nama produk') }}</flux:label>
                <flux:input wire:model="formName" :placeholder="__('Contoh: Nasi Goreng Spesial')" required />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Kategori') }}</flux:label>
                <flux:select wire:model="formCategoryId">
                    <flux:select.option value="">{{ __('Pilih kategori') }}</flux:select.option>
                    @foreach ($categories as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="mt-2 flex gap-2">
                    <flux:input wire:model="newCategoryName" :placeholder="__('Kategori baru')" />
                    <button type="button" wire:click="createCategory" class="kk-btn-soft !px-3 !py-2 !text-xs">{{ __('Buat') }}</button>
                </div>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Foto produk') }}</flux:label>
                <flux:input type="file" wire:model="formImage" accept="image/jpeg,image/png,image/webp" />
                <p class="text-xs text-zinc-400">{{ __('JPG, PNG, WEBP · maks. 2 MB') }}</p>
                <div class="mt-2 flex items-center gap-3">
                    @if ($newImagePath !== '')
                        <img src="{{ storage_url($newImagePath) }}" alt="{{ $formName }}" class="size-14 rounded-xl object-cover ring-1 ring-brand-200" />
                    @endif
                    <button type="button" wire:click="uploadImage" class="kk-btn-soft !px-3 !py-2 !text-xs" data-test="upload-image-button">
                        <flux:icon name="photo" class="size-4" /> {{ $newImagePath !== '' ? __('Ganti Foto') : __('Unggah Foto') }}
                    </button>
                    @if ($newImagePath !== '')
                        <button type="button" wire:click="removeImage" class="kk-btn-danger !px-3 !py-2 !text-xs">{{ __('Hapus') }}</button>
                    @endif
                </div>
                <div wire:loading wire:target="formImage" class="kk-muted text-xs">{{ __('Mengunggah...') }}</div>
            </flux:field>

            <flux:field class="sm:col-span-2">
                <flux:label>{{ __('Deskripsi') }}</flux:label>
                <flux:textarea wire:model="formDescription" :placeholder="__('Ceritakan tentang menu ini...')" rows="2" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Harga jual (Rp)') }}</flux:label>
                <flux:input type="number" min="0" step="0.01" wire:model="formPrice" required />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Harga modal (Rp)') }}</flux:label>
                <flux:input type="number" min="0" step="0.01" wire:model="formCostPrice" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Stok awal') }}</flux:label>
                <flux:input type="number" min="0" wire:model="formStock" required />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Stok minimum') }}</flux:label>
                <flux:input type="number" min="0" wire:model="formMinStock" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Estimasi persiapan (menit)') }}</flux:label>
                <flux:input type="number" min="0" wire:model="formPreparingTime" required />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Status produk') }}</flux:label>
                <flux:select wire:model="formStatus">
                    <flux:select.option value="active">{{ __('Aktif') }}</flux:select.option>
                    <flux:select.option value="draft">{{ __('Draft') }}</flux:select.option>
                </flux:select>
            </flux:field>

            <flux:field class="sm:col-span-2">
                <div class="flex items-center justify-between rounded-xl bg-zinc-50 px-4 py-3 dark:bg-zinc-800/50">
                    <div>
                        <p class="text-sm font-semibold text-zinc-800 dark:text-white">{{ __('Tersedia untuk dipesan') }}</p>
                        <p class="text-xs text-zinc-500">{{ __('Nonaktifkan jika stok habis atau menu libur.') }}</p>
                    </div>
                    <flux:switch wire:model="formAvailable" />
                </div>
            </flux:field>

            <div class="flex justify-end gap-3 sm:col-span-2">
                <button type="button" wire:click="$set('showCreateModal', false)" class="kk-btn-ghost">{{ __('Batal') }}</button>
                <button type="submit" class="kk-btn-primary" data-test="create-product-button">
                    <flux:icon name="check" class="size-4" /> {{ __('Simpan Produk') }}
                </button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showEditModal" class="max-w-3xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading level="3">{{ __('Edit Produk') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Perbarui detail produk Anda.') }}</flux:text>
            </div>
            <button type="button" wire:click="$set('showEditModal', false)" aria-label="{{ __('Tutup') }}" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <flux:icon name="x-mark" class="size-5" />
            </button>
        </div>

        <form wire:submit="updateProduct" class="mt-6 grid gap-4 sm:grid-cols-2">
            <flux:field class="sm:col-span-2">
                <flux:label>{{ __('Nama produk') }}</flux:label>
                <flux:input wire:model="formName" required />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Kategori') }}</flux:label>
                <flux:select wire:model="formCategoryId">
                    @foreach ($categories as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Foto produk') }}</flux:label>
                <flux:input type="file" wire:model="formImage" accept="image/jpeg,image/png,image/webp" />
                <div class="mt-2 flex items-center gap-3">
                    @if ($newImagePath !== '' || $existingImagePath !== '')
                        <img src="{{ $newImagePath !== '' ? storage_url($newImagePath) : storage_url($existingImagePath) }}" alt="{{ $formName }}" class="size-14 rounded-xl object-cover" />
                    @endif
                    <button type="button" wire:click="uploadImage" class="kk-btn-soft !px-3 !py-2 !text-xs" data-test="upload-image-button">{{ __('Ganti Foto') }}</button>
                    @if ($newImagePath !== '' || $existingImagePath !== '')
                        <button type="button" wire:click="removeImage" class="kk-btn-danger !px-3 !py-2 !text-xs">{{ __('Hapus Foto') }}</button>
                    @endif
                </div>
            </flux:field>

            <flux:field class="sm:col-span-2">
                <flux:label>{{ __('Deskripsi') }}</flux:label>
                <flux:textarea wire:model="formDescription" rows="2" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Harga jual (Rp)') }}</flux:label>
                <flux:input type="number" min="0" step="0.01" wire:model="formPrice" required />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Harga modal (Rp)') }}</flux:label>
                <flux:input type="number" min="0" step="0.01" wire:model="formCostPrice" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Stok') }}</flux:label>
                <flux:input type="number" min="0" wire:model="formStock" required />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Stok minimum') }}</flux:label>
                <flux:input type="number" min="0" wire:model="formMinStock" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Estimasi persiapan (menit)') }}</flux:label>
                <flux:input type="number" min="0" wire:model="formPreparingTime" required />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Status produk') }}</flux:label>
                <flux:select wire:model="formStatus">
                    <flux:select.option value="active">{{ __('Aktif') }}</flux:select.option>
                    <flux:select.option value="draft">{{ __('Draft') }}</flux:select.option>
                </flux:select>
            </flux:field>

            <flux:field class="sm:col-span-2">
                <div class="flex items-center justify-between rounded-xl bg-zinc-50 px-4 py-3 dark:bg-zinc-800/50">
                    <p class="text-sm font-semibold text-zinc-800 dark:text-white">{{ __('Tersedia untuk dipesan') }}</p>
                    <flux:switch wire:model="formAvailable" />
                </div>
            </flux:field>

            <div class="flex justify-end gap-3 sm:col-span-2">
                <button type="button" wire:click="$set('showEditModal', false)" class="kk-btn-ghost">{{ __('Batal') }}</button>
                <button type="submit" class="kk-btn-primary">{{ __('Simpan Perubahan') }}</button>
            </div>
        </form>
    </flux:modal>
</div>
