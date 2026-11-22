<?php

use App\Actions\Cart\AddToCartAction;
use App\Actions\Checkout\CreateOrderAction;
use App\Actions\Orders\CancelOrderAction;
use App\Actions\Products\UpdateProductAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

test('vendors cannot access student pages', function () {
    $vendor = User::factory()->vendor()->create();

    $this->actingAs($vendor);

    $this->get(route('mahasiswa.dashboard'))->assertForbidden();
    $this->get(route('mahasiswa.catalog'))->assertForbidden();
    $this->get(route('mahasiswa.cart'))->assertForbidden();
    $this->get(route('mahasiswa.orders'))->assertForbidden();

    $order = Order::create([
        'user_id' => User::factory()->create()->id,
        'seller_id' => $vendor->id,
        'status' => OrderStatus::Pending,
    ]);
    $this->get(route('mahasiswa.orders.detail', $order))->assertForbidden();
});

test('mahasiswa cannot access vendor or admin pages', function () {
    $mahasiswa = User::factory()->create();

    $this->actingAs($mahasiswa);

    $this->get(route('vendor.dashboard'))->assertForbidden();
    $this->get(route('vendor.products'))->assertForbidden();
    $this->get(route('admin.dashboard'))->assertForbidden();
});

test('admin cannot access vendor or student pages', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    $this->get(route('vendor.dashboard'))->assertForbidden();
    $this->get(route('vendor.products'))->assertForbidden();
    $this->get(route('mahasiswa.dashboard'))->assertForbidden();
    $this->get(route('mahasiswa.catalog'))->assertForbidden();
});

test('disabled accounts are blocked from accessing pages', function () {
    $mahasiswa = User::factory()->create();

    $mahasiswa->forceFill(['status' => 'disabled'])->save();

    $this->actingAs($mahasiswa);

    $this->get(route('mahasiswa.dashboard'))->assertForbidden();
    $this->get(route('mahasiswa.catalog'))->assertForbidden();
});

test('vendor cannot cancel another seller\'s order', function () {
    $vendorA = User::factory()->vendor()->create();
    $vendorB = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $vendorB->id]);
    $order = Order::create([
        'user_id' => User::factory()->create()->id,
        'seller_id' => $vendorB->id,
        'status' => OrderStatus::Pending,
    ]);
    OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => $product->price]);

    expect(fn () => (new CancelOrderAction)($vendorA, $order))->toThrow(AuthorizationException::class);
});

test('checkout uses the database price at creation time (snapshot)', function () {
    $vendor = User::factory()->vendor()->create();
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 10000.00, 'stock' => 10]);

    $this->actingAs($mahasiswa);

    (new AddToCartAction)($mahasiswa, $product->id, 2);
    $order = (new CreateOrderAction)($mahasiswa)->first();

    $this->actingAs($vendor);
    (new UpdateProductAction)($vendor, $product->id, [
        'name' => $product->name,
        'category_id' => $product->category_id,
        'price' => 5000.00,
        'stock' => 10,
        'preparing_time' => 0,
        'available' => true,
        'image_path' => null,
    ]);

    expect((float) $order->totalAmount())->toBe(20000.0);
    expect((float) $order->items->first()->price)->toBe(10000.0);
    expect((float) $product->refresh()->price)->toBe(5000.0);
});

test('admin can view the admin dashboard with real data', function () {
    $admin = User::factory()->admin()->create();
    Product::factory()->create();

    $this->actingAs($admin);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Transaksi');
});

test('vendor can view the vendor dashboard with real data', function () {
    $vendor = User::factory()->vendor()->create();
    Product::factory()->create(['vendor_id' => $vendor->id]);

    $this->actingAs($vendor);

    $this->get(route('vendor.dashboard'))
        ->assertOk()
        ->assertSee('Total produk');
});

test('admin can toggle user accounts', function () {
    $mahasiswa = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.dashboard')
        ->call('toggleUserStatus', $mahasiswa->id);

    expect($mahasiswa->refresh()->isActive())->toBeFalse();

    Livewire::test('pages::admin.dashboard')
        ->call('toggleUserStatus', $mahasiswa->id);

    expect($mahasiswa->refresh()->isActive())->toBeTrue();
});

test('admin can create a mahasiswa account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.dashboard')
        ->set('newUserName', 'Pengguna Baru')
        ->set('newUserEmail', 'baru@contoh.test')
        ->set('newUserPassword', 'password123')
        ->call('createUser');

    $user = User::query()->where('email', 'baru@contoh.test')->first();

    expect($user)->not->toBeNull();
    expect($user->role->value)->toBe('mahasiswa');
    expect($user->name)->toBe('Pengguna Baru');
    expect($user->isActive())->toBeTrue();
});

test('admin rejects duplicate emails', function () {
    $existing = User::factory()->create(['email' => 'duplikat@contoh.test']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.dashboard')
        ->set('newUserName', 'Pengguna')
        ->set('newUserEmail', 'DUPLIKAT@contoh.test')
        ->set('newUserPassword', 'password123')
        ->call('createUser')
        ->assertHasErrors('email');

    expect(User::query()->where('email', 'duplikat@contoh.test')->first()->id)->toBe($existing->id);
});
