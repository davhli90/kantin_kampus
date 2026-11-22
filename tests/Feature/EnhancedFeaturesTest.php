<?php

use App\Actions\Cart\AddToCartAction;
use App\Actions\Checkout\CreateOrderAction;
use App\Actions\Orders\ConfirmOrderAction;
use App\Actions\Orders\PayOrderAction;
use App\Actions\Products\CreateProductAction;
use App\Actions\Products\UpdateProductAction;
use App\Actions\Products\UploadProductImageAction;
use App\Actions\Stock\AdjustStockAction;
use App\Enums\StockMovementType;
use App\Exceptions\OutOfStockException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('product photo upload stores a validated image on the public disk', function () {
    Storage::fake('public');

    $path = (new UploadProductImageAction)(UploadedFile::fake()->image('nasi.jpg', 120, 120), 'Nasi Goreng');

    expect($path)->toStartWith('products/');
    expect(Storage::disk('public')->exists($path))->toBeTrue();
});

test('product photo upload rejects invalid mime types and oversized files', function () {
    Storage::fake('public');

    expect(fn () => (new UploadProductImageAction)(
        UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        'Produk'
    ))->toThrow(ValidationException::class);

    expect(fn () => (new UploadProductImageAction)(
        UploadedFile::fake()->image('besar.png')->size(3000),
        'Produk'
    ))->toThrow(ValidationException::class);
});

test('replacing a product photo removes the old file when no longer used', function () {
    Storage::fake('public');

    $vendor = User::factory()->vendor()->create();
    $category = Category::factory()->create();
    $oldPath = (new UploadProductImageAction)(UploadedFile::fake()->image('lama.png'), 'Menu Lama');

    $product = (new CreateProductAction)($vendor, [
        'name' => 'Menu Lama',
        'category_id' => $category->id,
        'price' => 10000,
        'stock' => 20,
        'preparing_time' => 10,
        'image_path' => $oldPath,
    ]);

    expect(Storage::disk('public')->exists($oldPath))->toBeTrue();

    $newPath = (new UploadProductImageAction)(UploadedFile::fake()->image('baru.webp'), 'Menu Baru');

    (new UpdateProductAction)($vendor, $product->id, [
        'name' => 'Menu Baru',
        'category_id' => $category->id,
        'price' => 12000,
        'stock' => 20,
        'preparing_time' => 10,
        'image_path' => $newPath,
    ]);

    expect(Storage::disk('public')->exists($oldPath))->toBeFalse();
    expect(Storage::disk('public')->exists($newPath))->toBeTrue();
});

test('product creation saves cost price, minimum stock and status', function () {
    $vendor = User::factory()->vendor()->create();
    $category = Category::factory()->create();

    $product = (new CreateProductAction)($vendor, [
        'name' => 'Ayam Bakar',
        'category_id' => $category->id,
        'price' => 10000,
        'cost_price' => 7000,
        'stock' => 20,
        'min_stock' => 5,
        'preparing_time' => 15,
        'status' => 'active',
        'available' => true,
    ]);

    expect((float) $product->cost_price)->toBe(7000.0);
    expect($product->min_stock)->toBe(5);
    expect($product->status)->toBe('active');
    expect($product->isLowStock())->toBeFalse();

    $product->update(['stock' => 5]);
    expect($product->fresh()->isLowStock())->toBeTrue();
});

test('stock adjustment rejects negative results, zero amounts and missing reasons', function () {
    $vendor = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'stock' => 2]);

    expect(fn () => (new AdjustStockAction)($vendor, $product->id, -3, 'stok habis'))
        ->toThrow(HttpException::class);

    expect(fn () => (new AdjustStockAction)($vendor, $product->id, 0, 'nol'))
        ->toThrow(ValidationException::class);

    expect(fn () => (new AdjustStockAction)($vendor, $product->id, 1, ''))
        ->toThrow(ValidationException::class);

    expect($product->fresh()->stock)->toBe(2);
});

test('stock movement records the user who made the adjustment', function () {
    $vendor = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'stock' => 20]);

    (new AdjustStockAction)($vendor, $product->id, 10, 'restock supplier');
    (new AdjustStockAction)($vendor, $product->id, -5, 'pemeriksaan stok');

    expect($product->fresh()->stock)->toBe(25);

    $movements = StockMovement::query()->where('product_id', $product->id)->orderBy('id')->get();
    expect($movements)->toHaveCount(2);
    expect($movements->last()->user_id)->toBe($vendor->id);
    expect($movements->last()->type)->toBe(StockMovementType::Adjust);
    expect($movements->last()->reason)->toBe('pemeriksaan stok');
});

test('checkout rejects a quantity greater than the available stock', function () {
    $vendor = User::factory()->vendor()->create();
    $student = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 10000, 'stock' => 2]);

    $cart = Cart::create(['user_id' => $student->id]);
    CartItem::create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'quantity' => 3,
        'price' => 10000,
    ]);

    expect(fn () => (new CreateOrderAction)($student))->toThrow(OutOfStockException::class);
    expect($product->fresh()->stock)->toBe(2);
});

test('double checkout is prevented because the cart is cleared after the first order', function () {
    $vendor = User::factory()->vendor()->create();
    $student = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 10000, 'stock' => 10]);

    (new AddToCartAction)($student, $product->id, 2);

    expect((new CreateOrderAction)($student)->count())->toBe(1);
    expect(fn () => (new CreateOrderAction)($student))->toThrow(HttpException::class);
});

test('concurrent style checkouts cannot oversell the same product', function () {
    $vendor = User::factory()->vendor()->create();
    $studentA = User::factory()->create();
    $studentB = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 10000, 'stock' => 1]);

    (new AddToCartAction)($studentA, $product->id, 1);
    (new AddToCartAction)($studentB, $product->id, 1);

    $orderA = (new CreateOrderAction)($studentA)->first();
    $orderB = (new CreateOrderAction)($studentB)->first();

    (new PayOrderAction)($studentA, $orderA, 'cash');
    (new PayOrderAction)($studentB, $orderB, 'cash');

    // Stock is committed when the seller confirms the order, guarded by
    // lockForUpdate() plus a fresh stock check inside the transaction.
    (new ConfirmOrderAction)($vendor, $orderA);
    expect($product->fresh()->stock)->toBe(0);

    expect(fn () => (new ConfirmOrderAction)($vendor, $orderB))->toThrow(HttpException::class);
    expect($product->fresh()->stock)->toBe(0);
});

test('another vendor cannot edit or adjust a sellers product', function () {
    $owner = User::factory()->vendor()->create();
    $other = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $owner->id]);

    expect(fn () => (new UpdateProductAction)($other, $product->id, [
        'name' => 'Dicuri',
        'category_id' => $product->category_id,
        'price' => 1,
        'stock' => 1,
        'preparing_time' => 1,
    ]))->toThrow(AuthorizationException::class);

    expect(fn () => (new AdjustStockAction)($other, $product->id, 5, 'tidak sah'))
        ->toThrow(AuthorizationException::class);
});

test('all role specific pages are reachable only by their own role', function (string $route, string $role) {
    $user = User::factory()->{$role === 'vendor' ? 'vendor' : ($role === 'admin' ? 'admin' : 'mahasiswa')}()->create();

    $this->actingAs($user)->get(route($route))->assertOk();

    $wrongRole = $role === 'mahasiswa' ? 'vendor' : 'mahasiswa';
    $intruder = User::factory()->{$wrongRole === 'vendor' ? 'vendor' : 'mahasiswa'}()->create();

    $this->actingAs($intruder)->get(route($route))->assertForbidden();
})->with([
    ['mahasiswa.categories', 'mahasiswa'],
    ['mahasiswa.notifications', 'mahasiswa'],
    ['vendor.products.create', 'vendor'],
    ['vendor.stock', 'vendor'],
    ['vendor.orders', 'vendor'],
    ['vendor.queue', 'vendor'],
    ['vendor.ready', 'vendor'],
    ['vendor.sales', 'vendor'],
    ['vendor.reports', 'vendor'],
    ['vendor.profile', 'vendor'],
    ['admin.users', 'admin'],
    ['admin.sellers', 'admin'],
    ['admin.kantin', 'admin'],
    ['admin.products', 'admin'],
    ['admin.categories', 'admin'],
    ['admin.transactions', 'admin'],
    ['admin.reports', 'admin'],
]);

test('guests are redirected to login from all role specific pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with([
    'mahasiswa.categories',
    'mahasiswa.notifications',
    'vendor.products.create',
    'vendor.stock',
    'vendor.orders',
    'vendor.queue',
    'vendor.ready',
    'vendor.sales',
    'vendor.reports',
    'vendor.profile',
    'admin.users',
    'admin.sellers',
    'admin.kantin',
    'admin.products',
    'admin.categories',
    'admin.transactions',
    'admin.reports',
]);
