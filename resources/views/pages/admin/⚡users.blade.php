<?php

use App\Enums\UserRole;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Collection<int, User>
     */
    public Collection $users;

    public string $search = '';

    public string $newName = '';

    public string $newEmail = '';

    public string $newPassword = '';

    public string $newRole = 'mahasiswa';

    public bool $showEditModal = false;

    public int $editingUserId = 0;

    public string $editName = '';

    public string $editEmail = '';

    public string $editRole = 'mahasiswa';

    public function mount(): void
    {
        $this->refreshUsers();
    }

    public function updatedSearch(): void
    {
        $this->refreshUsers();
    }

    public function refreshUsers(): void
    {
        $search = trim($this->search);

        $this->users = User::query()
            ->withCount(['products', 'orders'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('id')
            ->get();
    }

    public function createUser(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $email = Str::lower(trim($this->newEmail));

        $validated = Validator::make([
            'name' => $this->newName,
            'email' => $email,
            'password' => $this->newPassword,
            'role' => $this->newRole,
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
            'status' => 'active',
            'email_verified_at' => now(),
        ])->save();

        $this->newName = '';
        $this->newEmail = '';
        $this->newPassword = '';
        $this->newRole = UserRole::Mahasiswa->value;

        $this->refreshUsers();

        Flux::toast(variant: 'success', text: __('Akun :name dibuat.', ['name' => $user->name]));
    }

    public function openEditModal(User $user): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $this->editingUserId = $user->id;
        $this->editName = $user->name;
        $this->editEmail = $user->email;
        $this->editRole = $user->role->value;
        $this->showEditModal = true;
    }

    public function updateUser(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $user = User::query()->findOrFail($this->editingUserId);
        $email = Str::lower(trim($this->editEmail));

        $validated = Validator::make([
            'name' => $this->editName,
            'email' => $email,
            'role' => $this->editRole,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(UserRole::values())],
        ])->validate();

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => UserRole::from($validated['role']),
        ])->save();

        $this->showEditModal = false;
        $this->refreshUsers();

        Flux::toast(variant: 'success', text: __('Akun :name diperbarui.', ['name' => $user->name]));
    }

    public function toggleUserStatus(User $user): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $user->forceFill([
            'status' => $user->isActive() ? 'disabled' : 'active',
        ])->save();

        $this->refreshUsers();

        Flux::toast(variant: 'success', text: __('Status akun :name diperbarui.', ['name' => $user->name]));
    }

    public function deleteUser(User $user): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        abort_if($user->id === auth()->id(), 403, __('Akun sendiri tidak dapat dihapus.'));

        if ($user->orders()->exists() || $user->sellerOrders()->exists() || $user->products()->exists()) {
            Flux::toast(variant: 'warning', text: __('Pengguna masih memiliki data terkait dan tidak dapat dihapus.'));

            return;
        }

        $name = $user->name;
        $user->delete();

        $this->refreshUsers();

        Flux::toast(variant: 'success', text: __('Akun :name dihapus.', ['name' => $name]));
    }
}; ?>

<div class="min-h-screen space-y-6 bg-white dark:bg-zinc-900">
    <x-ui.page-header
        eyebrow="Admin"
        :title="__('Manajemen Pengguna')"
        :description="__('Kelola seluruh akun mahasiswa, vendor, dan admin beserta statusnya.')"
        icon="users"
    >
        <button type="button" wire:click="$set('showCreateModal', true)" class="kk-btn-primary">
            <flux:icon name="plus" class="size-4" /> {{ __('Tambah Pengguna') }}
        </button>
    </x-ui.page-header>

    <section class="kk-card animate-fade-up overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
            <div>
                <h2 class="kk-section-title">{{ __('Daftar Pengguna') }}</h2>
                <p class="kk-muted mt-0.5">{{ __(':count akun terdaftar.', ['count' => $users->count()]) }}</p>
            </div>
            <div class="w-full sm:w-72">
                <flux:input wire:model.live="search" icon="magnifying-glass" :placeholder="__('Cari nama atau email...')" />
            </div>
        </div>

        @if ($users->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="users" :title="__('Tidak ada pengguna')" :description="__('Coba ubah kata kunci pencarian atau tambahkan akun baru.')" />
            </div>
        @else
            <div class="kk-scroll overflow-x-auto">
                <table class="w-full min-w-[980px] text-sm">
                    <thead>
                        <tr class="border-b border-zinc-100 bg-zinc-50/70 text-left text-xs font-bold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/30">
                            <th class="px-5 py-3">{{ __('Nama') }}</th>
                            <th class="px-4 py-3">{{ __('Email') }}</th>
                            <th class="px-4 py-3">{{ __('Role') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Bergabung') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Produk') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('Pesanan') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($users as $user)
                            <tr class="transition-colors hover:bg-brand-50/40 dark:hover:bg-brand-500/5" wire:key="user-{{ $user->id }}">
                                <td class="px-5 py-3 font-semibold text-zinc-900 dark:text-white">{{ $user->name }}</td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $user->email }}</td>
                                <td class="px-4 py-3">
                                    <span class="kk-chip bg-indigo-100 text-indigo-700 ring-1 ring-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-500/25">
                                        {{ $user->role->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3"><x-ui.status-badge :status="$user->status" /></td>
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">{{ $user->created_at?->format('d M Y') ?? '—' }}</td>
                                <td class="px-4 py-3 text-center font-semibold tabular-nums text-zinc-800 dark:text-zinc-100">{{ $user->products_count }}</td>
                                <td class="px-4 py-3 text-center font-semibold tabular-nums text-zinc-800 dark:text-zinc-100">{{ $user->orders_count }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" wire:click="openEditModal({{ $user->id }})" class="kk-btn-ghost !px-3 !py-1.5 !text-xs">
                                            <flux:icon name="pencil" class="size-3.5" /> {{ __('Edit') }}
                                        </button>
                                        <button type="button" wire:click="toggleUserStatus({{ $user->id }})" class="kk-btn-soft !px-3 !py-1.5 !text-xs">
                                            {{ $user->isActive() ? __('Nonaktifkan') : __('Aktifkan') }}
                                        </button>
                                        <button type="button" wire:click="deleteUser({{ $user->id }})"
                                            wire:confirm="{{ __('Yakin hapus akun :name?', ['name' => $user->name]) }}"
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

    <flux:modal wire:model="showCreateModal" class="max-w-xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading level="3">{{ __('Tambah Pengguna') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Buat akun baru dengan peran tertentu.') }}</flux:text>
            </div>
            <button type="button" wire:click="$set('showCreateModal', false)" aria-label="{{ __('Tutup') }}" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <flux:icon name="x-mark" class="size-5" />
            </button>
        </div>

        <form wire:submit="createUser" class="mt-6 grid gap-4">
            <flux:field>
                <flux:label>{{ __('Nama') }}</flux:label>
                <flux:input wire:model="newName" :placeholder="__('Nama lengkap')" required />
                <flux:error name="name" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Email') }}</flux:label>
                <flux:input wire:model="newEmail" type="email" :placeholder="__('nama@kampus.ac.id')" required />
                <flux:error name="email" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Password') }}</flux:label>
                <flux:input wire:model="newPassword" type="password" :placeholder="__('Minimal 8 karakter')" required />
                <flux:error name="password" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Role') }}</flux:label>
                <flux:select wire:model="newRole">
                    @foreach (UserRole::cases() as $role)
                        <flux:select.option value="{{ $role->value }}">{{ $role->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="role" />
            </flux:field>
            <div class="flex justify-end gap-3">
                <button type="button" wire:click="$set('showCreateModal', false)" class="kk-btn-ghost">{{ __('Batal') }}</button>
                <button type="submit" class="kk-btn-primary" data-test="create-user-button">
                    <flux:icon name="check" class="size-4" /> {{ __('Buat Akun') }}
                </button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showEditModal" class="max-w-xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <flux:heading level="3">{{ __('Edit Pengguna') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Perbarui nama, email, dan peran akun.') }}</flux:text>
            </div>
            <button type="button" wire:click="$set('showEditModal', false)" aria-label="{{ __('Tutup') }}" class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <flux:icon name="x-mark" class="size-5" />
            </button>
        </div>

        <form wire:submit="updateUser" class="mt-6 grid gap-4">
            <flux:field>
                <flux:label>{{ __('Nama') }}</flux:label>
                <flux:input wire:model="editName" required />
                <flux:error name="name" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Email') }}</flux:label>
                <flux:input wire:model="editEmail" type="email" required />
                <flux:error name="email" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Role') }}</flux:label>
                <flux:select wire:model="editRole">
                    @foreach (UserRole::cases() as $role)
                        <flux:select.option value="{{ $role->value }}">{{ $role->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="role" />
            </flux:field>
            <div class="flex justify-end gap-3">
                <button type="button" wire:click="$set('showEditModal', false)" class="kk-btn-ghost">{{ __('Batal') }}</button>
                <button type="submit" class="kk-btn-primary" data-test="update-user-button">
                    <flux:icon name="check" class="size-4" /> {{ __('Simpan Perubahan') }}
                </button>
            </div>
        </form>
    </flux:modal>
</div>
