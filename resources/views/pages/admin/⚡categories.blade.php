<?php

use App\Actions\Products\CreateCategoryAction;
use App\Actions\Products\DeleteCategoryAction;
use App\Actions\Products\UpdateCategoryAction;
use App\Models\Category;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, Category>
     */
    public Collection $categories;

    public string $name = '';

    public string $slug = '';

    public bool $showEditModal = false;

    public int $editingCategoryId = 0;

    public function mount(): void
    {
        $this->refreshCategories();
    }

    public function refreshCategories(): void
    {
        $this->categories = Category::query()
            ->withCount('products')
            ->orderBy('name')
            ->get();
    }

    public function createCategory(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $category = (new CreateCategoryAction)(
            auth()->user(),
            $this->name,
            $this->slug !== '' ? $this->slug : null
        );

        $this->name = '';
        $this->slug = '';

        $this->refreshCategories();

        Flux::toast(variant: 'success', text: __('Kategori :name dibuat.', ['name' => $category->name]));
    }

    public function openEditModal(Category $category): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $this->editingCategoryId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->showEditModal = true;
    }

    public function updateCategory(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $category = Category::query()->findOrFail($this->editingCategoryId);

        $base = Str::slug($this->slug !== '' ? $this->slug : $this->name);
        $slug = $base;
        $suffix = 2;

        while (Category::query()->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        (new UpdateCategoryAction)(auth()->user(), $category, [
            'name' => $this->name,
            'slug' => $slug,
        ]);

        $this->showEditModal = false;
        $this->refreshCategories();

        Flux::toast(variant: 'success', text: __('Kategori :name diperbarui.', ['name' => $category->name]));
    }

    public function deleteCategory(Category $category): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $name = $category->name;

        (new DeleteCategoryAction)(auth()->user(), $category);

        $this->refreshCategories();

        Flux::toast(variant: 'warning', text: __('Kategori :name dihapus.', ['name' => $name]));
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Admin"
        :title="__('Kategori')"
        :description="__('Kurasi kategori katalog kantin. Kategori yang masih memiliki produk tidak dapat dihapus.')"
        icon="tag"
    >
        <span class="kk-chip bg-brand-100 text-brand-700 ring-1 ring-brand-200 dark:bg-brand-500/15 dark:text-brand-300">
            {{ __(':count kategori', ['count' => $categories->count()]) }}
        </span>
    </x-ui.page-header>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <h2 class="kk-section-title">{{ __('Tambah Kategori') }}</h2>
            <form wire:submit="createCategory" class="mt-4 flex flex-wrap items-end gap-3">
                <div class="min-w-[180px] flex-1">
                    <flux:input wire:model="name" :label="__('Nama kategori')" :placeholder="__('Contoh: Makanan Berat')" required />
                    <flux:error name="name" />
                </div>
                <div class="w-full sm:w-56">
                    <flux:input wire:model="slug" :label="__('Slug (opsional)')" :placeholder="__('makanan-berat')" />
                    <flux:error name="slug" />
                </div>
                <button type="submit" class="kk-btn-primary" data-test="create-category-button">
                    <flux:icon name="plus" class="size-4" /> {{ __('Tambah Kategori') }}
                </button>
            </form>
        </div>

        @if ($categories->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="tag" :title="__('Belum ada kategori')" :description="__('Buat kategori pertama untuk mengelompokkan produk.')" />
            </div>
        @else
            <div class="kk-scroll overflow-x-auto">
                <table class="w-full min-w-[620px] text-sm">
                    <thead>
                        <tr class="border-b border-zinc-100 bg-zinc-50/70 text-left text-xs font-bold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/30">
                            <th class="px-5 py-3">{{ __('Nama') }}</th>
                            <th class="px-4 py-3">{{ __('Slug') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Jumlah produk') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($categories as $category)
                            <tr class="transition-colors hover:bg-brand-50/40 dark:hover:bg-brand-500/5" wire:key="category-{{ $category->id }}">
                                <td class="px-5 py-3 font-semibold text-zinc-900 dark:text-white">{{ $category->name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ $category->slug }}</td>
                                <td class="px-4 py-3 text-center font-semibold tabular-nums text-zinc-800 dark:text-zinc-100">{{ $category->products_count }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="openEditModal({{ $category->id }})" class="kk-btn-ghost !px-3 !py-1.5 !text-xs">
                                            <flux:icon name="pencil" class="size-3.5" /> {{ __('Edit') }}
                                        </button>
                                        <button type="button" wire:click="deleteCategory({{ $category->id }})"
                                            wire:confirm="{{ __('Yakin hapus kategori :name?', ['name' => $category->name]) }}"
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

    <flux:modal wire:model="showEditModal" class="max-w-lg">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading level="3">{{ __('Edit Kategori') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Perbarui nama dan slug kategori.') }}</flux:text>
            </div>
            <button type="button" wire:click="$set('showEditModal', false)" aria-label="{{ __('Tutup') }}" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <flux:icon name="x-mark" class="size-5" />
            </button>
        </div>

        <form wire:submit="updateCategory" class="mt-6 grid gap-4">
            <flux:field>
                <flux:label>{{ __('Nama kategori') }}</flux:label>
                <flux:input wire:model="name" required />
                <flux:error name="name" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Slug') }}</flux:label>
                <flux:input wire:model="slug" />
                <flux:error name="slug" />
            </flux:field>
            <div class="flex justify-end gap-3">
                <button type="button" wire:click="$set('showEditModal', false)" class="kk-btn-ghost">{{ __('Batal') }}</button>
                <button type="submit" class="kk-btn-primary" data-test="update-category-button">
                    <flux:icon name="check" class="size-4" /> {{ __('Simpan Perubahan') }}
                </button>
            </div>
        </form>
    </flux:modal>
</div>
