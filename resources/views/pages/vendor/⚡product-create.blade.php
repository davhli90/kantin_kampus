<?php

use App\Actions\Products\CreateCategoryAction;
use App\Actions\Products\CreateProductAction;
use App\Actions\Products\UploadProductImageAction;
use App\Models\Category;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    /** @var Collection<int, Category> */
    public Collection $categories;

    public string $name = '';

    public ?UploadedFile $formImage = null;

    public string $imagePath = '';

    public string $description = '';

    public string $categoryId = '';

    public string $newCategoryName = '';

    public string $price = '';

    public string $costPrice = '';

    public string $stock = '0';

    public string $minStock = '0';

    public string $preparingTime = '15';

    public string $status = Product::STATUS_ACTIVE;

    public bool $available = true;

    public function mount(): void
    {
        $this->categories = Category::query()->orderBy('name')->get();
    }

    public function uploadImage(): void
    {
        if (! $this->formImage instanceof UploadedFile) {
            return;
        }

        try {
            $this->imagePath = (new UploadProductImageAction)($this->formImage, $this->name);
            $this->formImage = null;
            Flux::toast(variant: 'success', text: __('Foto produk berhasil diunggah.'));
        } catch (ValidationException $e) {
            $this->addError('formImage', $e->validator->errors()->first('image') ?? __('Foto produk tidak valid.'));
        }
    }

    public function createCategory(): void
    {
        $category = (new CreateCategoryAction)(auth()->user(), $this->newCategoryName);

        $this->categoryId = (string) $category->id;
        $this->newCategoryName = '';
        $this->categories = Category::query()->orderBy('name')->get();

        Flux::toast(variant: 'success', text: __('Kategori :name dibuat.', ['name' => $category->name]));
    }

    public function createProduct(): void
    {
        $attributes = [
            'category_id' => (int) $this->categoryId,
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
            'price' => $this->price,
            'cost_price' => $this->costPrice !== '' ? $this->costPrice : 0,
            'stock' => (int) $this->stock,
            'min_stock' => (int) $this->minStock,
            'preparing_time' => (int) $this->preparingTime,
            'status' => $this->status,
            'available' => $this->available,
            'image_path' => $this->imagePath !== '' ? $this->imagePath : null,
        ];

        (new CreateProductAction)(auth()->user(), $attributes);

        Flux::toast(variant: 'success', text: __('Produk :name ditambahkan.', ['name' => $attributes['name']]));

        $this->redirect(route('vendor.products'));
    }
}; ?>

<div class="min-h-screen space-y-6 bg-zinc-50 p-4 dark:bg-zinc-950 sm:p-6 lg:p-8">
    <x-ui.page-header
        :eyebrow="__('Vendor / Produk')"
        :title="__('Tambah Produk')"
        :description="__('Lengkapi detail produk baru untuk ditawarkan kepada mahasiswa.')"
        icon="plus-circle"
    >
        <a href="{{ route('vendor.products') }}" wire:navigate class="kk-btn-ghost">
            <flux:icon name="arrow-left-start-on-rectangle" class="size-4" />
            {{ __('Kembali ke Produk') }}
        </a>
    </x-ui.page-header>

    <form wire:submit="createProduct" class="kk-card animate-fade-up grid gap-6 p-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div>
                <h2 class="kk-section-title">{{ __('Informasi Produk') }}</h2>
                <p class="kk-muted mt-1">{{ __('Nama, foto, dan deskripsi yang tampil di katalog.') }}</p>
            </div>

            <flux:field>
                <flux:label>{{ __('Nama Produk') }}</flux:label>
                <flux:input wire:model="name" :placeholder="__('Contoh: Nasi Ayam Geprek')" required />
                @error('name') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Foto Produk') }}</flux:label>
                <div class="flex flex-wrap items-start gap-4">
                    <div class="flex size-28 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                        @if ($imagePath !== '')
                            <img src="{{ storage_url($imagePath) }}" alt="{{ $name }}" class="size-full object-cover" />
                        @else
                            <flux:icon name="photo" class="size-8 text-zinc-400" />
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <flux:input type="file" wire:model="formImage" accept=".jpg,.jpeg,.png,.webp" />
                        <flux:button type="button" wire:click="uploadImage" variant="primary" size="sm" class="mt-3" data-test="upload-image-button">
                            {{ $imagePath !== '' ? __('Ganti Foto') : __('Unggah Foto') }}
                        </flux:button>
                        <p class="kk-muted mt-2 text-xs">{{ __('Format JPG, PNG, atau WebP, maksimal 2 MB.') }}</p>
                        @error('formImage') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
                    </div>
                </div>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Deskripsi') }}</flux:label>
                <flux:textarea wire:model="description" :placeholder="__('Ceritakan isi dan rasa produk ini...')" rows="4" />
                @error('description') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Kategori') }}</flux:label>
                <flux:select wire:model="categoryId" :placeholder="__('Pilih kategori')">
                    @foreach ($categories as $category)
                        <flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                @error('category_id') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror

                <div class="mt-3 rounded-xl border border-dashed border-zinc-300 p-3 dark:border-zinc-700">
                    <p class="kk-muted text-xs font-semibold uppercase tracking-wide">{{ __('Buat kategori baru') }}</p>
                    <div class="mt-2 flex gap-2">
                        <flux:input wire:model="newCategoryName" :placeholder="__('Nama kategori')" class="flex-1" />
                        <flux:button type="button" wire:click="createCategory" variant="outline" size="sm">
                            {{ __('Buat') }}
                        </flux:button>
                    </div>
                </div>
            </flux:field>
        </div>

        <div class="space-y-5">
            <div>
                <h2 class="kk-section-title">{{ __('Harga & Stok') }}</h2>
                <p class="kk-muted mt-1">{{ __('Atur harga, stok awal, dan estimasi persiapan.') }}</p>
            </div>

            <flux:field>
                <flux:label>{{ __('Harga Jual (Rp)') }}</flux:label>
                <flux:input type="number" min="0" step="0.01" wire:model="price" :placeholder="__('15000')" required />
                @error('price') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Harga Modal (Rp)') }}</flux:label>
                <flux:input type="number" min="0" step="0.01" wire:model="costPrice" :placeholder="__('10000')" />
                @error('cost_price') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
            </flux:field>

            <div class="grid grid-cols-2 gap-3">
                <flux:field>
                    <flux:label>{{ __('Stok Awal') }}</flux:label>
                    <flux:input type="number" min="0" wire:model="stock" required />
                    @error('stock') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Stok Minimum') }}</flux:label>
                    <flux:input type="number" min="0" wire:model="minStock" />
                    @error('min_stock') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
                </flux:field>
            </div>

            <flux:field>
                <flux:label>{{ __('Estimasi Waktu Persiapan (menit)') }}</flux:label>
                <flux:input type="number" min="0" wire:model="preparingTime" required />
                @error('preparing_time') <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text> @enderror
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Status Produk') }}</flux:label>
                <flux:select wire:model="status">
                    <flux:select.option value="{{ Product::STATUS_ACTIVE }}">{{ __('Aktif') }}</flux:select.option>
                    <flux:select.option value="{{ Product::STATUS_DRAFT }}">{{ __('Draft') }}</flux:select.option>
                </flux:select>
            </flux:field>

            <div class="flex items-center justify-between rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                <div>
                    <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ __('Ketersediaan') }}</p>
                    <p class="kk-muted text-xs">{{ __('Produk dapat dipesan mahasiswa.') }}</p>
                </div>
                <flux:switch wire:model="available" />
            </div>

            <div class="flex flex-col gap-2 pt-2 sm:flex-row sm:justify-end">
                <a href="{{ route('vendor.products') }}" wire:navigate class="kk-btn-ghost">{{ __('Batal') }}</a>
                <flux:button type="submit" variant="primary" data-test="create-product-button">
                    {{ __('Simpan Produk') }}
                </flux:button>
            </div>
        </div>
    </form>
</div>
