<?php

use App\Actions\Products\CreateCategoryAction;
use App\Actions\Products\CreateProductAction;
use App\Actions\Products\DeleteCategoryAction;
use App\Actions\Products\DeleteProductAction;
use App\Actions\Products\UpdateProductAction;
use App\Actions\Stock\AdjustStockAction;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('vendor can view the products page listing their products', function () {
    $vendor = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id]);

    $this->actingAs($vendor);

    $this->get(route('vendor.products'))
        ->assertOk()
        ->assertSee($product->name);
});

test('vendor can create a product and it appears in the student catalog', function () {
    $vendor = User::factory()->vendor()->create();
    $category = Category::factory()->create();
    $mahasiswa = User::factory()->create();

    $this->actingAs($vendor);

    Livewire::test('pages::vendor.products')
        ->set('formName', 'Es jeruk segar')
        ->set('formCategoryId', (string) $category->id)
        ->set('formDescription', 'Fresh orange drink')
        ->set('formPrice', '10000.50')
        ->set('formStock', '5')
        ->set('formPreparingTime', '10')
        ->call('createProduct');

    $product = Product::query()->where('name', 'Es jeruk segar')->first();

    expect($product)->not->toBeNull();
    expect($product->vendor_id)->toBe($vendor->id);
    expect($product->category_id)->toBe($category->id);
    expect((float) $product->price)->toBe(10000.50);
    expect($product->stock)->toBe(5);
    expect($product->preparing_time)->toBe(10);
    expect($product->available)->toBeTrue();

    expect(StockMovement::query()->where('product_id', $product->id)->count())->toBe(1);

    $this->actingAs($mahasiswa);

    $this->get(route('mahasiswa.catalog'))
        ->assertOk()
        ->assertSee('Es jeruk segar');
});

test('product without a name is rejected', function () {
    $vendor = User::factory()->vendor()->create();
    $category = Category::factory()->create();

    $this->actingAs($vendor);

    Livewire::test('pages::vendor.products')
        ->set('formCategoryId', (string) $category->id)
        ->set('formPrice', '10000.00')
        ->set('formStock', '5')
        ->set('formPreparingTime', '10')
        ->call('createProduct')
        ->assertHasErrors('name');

    expect(Product::query()->where('vendor_id', $vendor->id)->exists())->toBeFalse();
});

test('product with negative price is rejected', function () {
    $vendor = User::factory()->vendor()->create();
    $category = Category::factory()->create();

    $this->actingAs($vendor);

    Livewire::test('pages::vendor.products')
        ->set('formName', 'Es jeruk')
        ->set('formCategoryId', (string) $category->id)
        ->set('formPrice', '-10000.00')
        ->set('formStock', '5')
        ->set('formPreparingTime', '10')
        ->call('createProduct')
        ->assertHasErrors('price');

    expect(Product::query()->where('vendor_id', $vendor->id)->exists())->toBeFalse();
});

test('vendor can edit product details and stock, recording the stock change', function () {
    $vendor = User::factory()->vendor()->create();
    $product = Product::factory()->create([
        'vendor_id' => $vendor->id,
        'price' => 10000.00,
        'stock' => 5,
    ]);

    $this->actingAs($vendor);

    Livewire::test('pages::vendor.products')
        ->set('editingProductId', $product->id)
        ->set('formName', 'Es jeruk segar')
        ->set('formCategoryId', (string) $product->category_id)
        ->set('formPrice', '15000.00')
        ->set('formStock', '2')
        ->set('formPreparingTime', '12')
        ->call('updateProduct');

    $product->refresh();

    expect($product->name)->toBe('Es jeruk segar');
    expect((float) $product->price)->toBe(15000.00);
    expect($product->stock)->toBe(2);
    expect($product->preparing_time)->toBe(12);

    $movement = StockMovement::query()->where('product_id', $product->id)->orderByDesc('id')->first();
    expect($movement->type)->toBe(StockMovementType::Out);
    expect($movement->quantity)->toBe(3);
});

test('vendor can soft delete a product', function () {
    $vendor = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id]);

    $this->actingAs($vendor);

    Livewire::test('pages::vendor.products')
        ->call('deleteProduct', $product->id);

    expect(Product::query()->where('id', $product->id)->exists())->toBeFalse();
    expect(Product::withTrashed()->find($product->id))->not->toBeNull();
});

test('another vendor cannot edit or delete another vendor\'s product', function () {
    $product = Product::factory()->create();
    $otherVendor = User::factory()->vendor()->create();

    $this->actingAs($otherVendor);

    expect(fn () => (new UpdateProductAction)($otherVendor, $product->id, [
        'name' => 'Hacked',
        'category_id' => $product->category_id,
        'price' => '1.00',
        'stock' => 1,
        'preparing_time' => 0,
        'available' => true,
        'image_path' => null,
    ]))->toThrow(AuthorizationException::class);

    expect(fn () => (new DeleteProductAction)($otherVendor, $product->id))->toThrow(AuthorizationException::class);
});

test('non-vendor cannot create products', function () {
    $mahasiswa = User::factory()->create();
    $category = Category::factory()->create();

    $this->actingAs($mahasiswa);

    expect(fn () => (new CreateProductAction)($mahasiswa, [
        'name' => 'Es jeruk',
        'category_id' => $category->id,
        'price' => '10000.00',
        'stock' => 5,
        'preparing_time' => 10,
        'available' => true,
        'image_path' => null,
    ]))->toThrow(AuthorizationException::class);
});

test('vendor can create categories', function () {
    $vendor = User::factory()->vendor()->create();

    $this->actingAs($vendor);

    $category = (new CreateCategoryAction)($vendor, 'Makanan Sehat');

    expect($category->name)->toBe('Makanan Sehat');
    expect($category->slug)->toBe('makanan-sehat');
});

test('vendor can delete a category without products', function () {
    $vendor = User::factory()->vendor()->create();

    $this->actingAs($vendor);

    $category = (new CreateCategoryAction)($vendor, 'Kategori Baru');

    (new DeleteCategoryAction)($vendor, $category);

    expect(Category::query()->where('slug', 'kategori-baru')->exists())->toBeFalse();
});

test('vendor cannot delete a category with products', function () {
    $vendor = User::factory()->vendor()->create();
    $category = Category::factory()->create();
    Product::factory()->create(['vendor_id' => $vendor->id, 'category_id' => $category->id]);

    $this->actingAs($vendor);

    expect(fn () => (new DeleteCategoryAction)($vendor, $category))->toThrow(HttpException::class);
});

test('adjust stock records movement and never goes negative', function () {
    $vendor = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'stock' => 5]);

    $this->actingAs($vendor);

    (new AdjustStockAction)($vendor, $product->id, -3, 'vendor adjustment');

    $product->refresh();
    expect($product->stock)->toBe(2);

    $movement = StockMovement::query()->where('product_id', $product->id)->orderByDesc('id')->first();
    expect($movement->product_id)->toBe($product->id);
    expect($movement->type)->toBe(StockMovementType::Adjust);
    expect($movement->quantity)->toBe(-3);
    expect($movement->reason)->toBe('vendor adjustment');

    expect(fn () => (new AdjustStockAction)($vendor, $product->id, -3, 'should fail'))->toThrow(HttpException::class);
});

test('non-vendor cannot adjust stock', function () {
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($mahasiswa);

    expect(fn () => (new AdjustStockAction)($mahasiswa, $product->id, 1))->toThrow(AuthorizationException::class);
});

test('product creation rejects invalid input', function () {
    $vendor = User::factory()->vendor()->create();
    $category = Category::factory()->create();

    $this->actingAs($vendor);

    expect(fn () => (new CreateProductAction)($vendor, [
        'category_id' => $category->id,
        'price' => '-100.00',
        'stock' => 5,
        'preparing_time' => 10,
        'available' => true,
        'image_path' => null,
    ]))->toThrow(ValidationException::class);
});
