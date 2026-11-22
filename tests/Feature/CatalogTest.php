<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

test('mahasiswa can view the catalog page listing products from the database', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'price' => 12345.67,
        'stock' => 7,
    ]);
    Product::factory()->create(['available' => false]);

    $this->actingAs(User::factory()->create());

    $this->get(route('mahasiswa.catalog'))
        ->assertOk()
        ->assertSee($product->name)
        ->assertSee('Rp '.number_format((float) $product->price, 2, ',', '.'))
        ->assertSee('Stok: 7');
});

test('catalog search filters products by name', function () {
    $wanted = Product::factory()->create(['name' => 'Es Jeruk Segar']);
    $other = Product::factory()->create(['name' => 'Nasi Goreng']);

    $this->actingAs(User::factory()->create());

    $this->get(route('mahasiswa.catalog', ['q' => 'es jeruk']))
        ->assertOk()
        ->assertSee($wanted->name)
        ->assertDontSee($other->name);
});

test('catalog can be filtered by category slug', function () {
    $category = Category::factory()->create();
    $inCategory = Product::factory()->create(['category_id' => $category->id]);
    $otherCategory = Category::factory()->create();
    $outOfCategory = Product::factory()->create(['category_id' => $otherCategory->id]);

    $this->actingAs(User::factory()->create());

    $this->get(route('mahasiswa.catalog', ['category' => $category->slug]))
        ->assertOk()
        ->assertSee($inCategory->name)
        ->assertDontSee($outOfCategory->name);
});

test('product detail page shows price, stock and description from the database', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'price' => 35000.00,
        'stock' => 12,
        'description' => 'Mantap banget',
    ]);

    $this->actingAs(User::factory()->create());

    $this->get(route('mahasiswa.catalog.show', $product))
        ->assertOk()
        ->assertSee($product->name)
        ->assertSee('Rp '.number_format((float) $product->price, 2, ',', '.'))
        ->assertSee('Stok: 12')
        ->assertSee('Mantap banget');
});

test('product detail page returns 404 for an unknown product', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('mahasiswa.catalog.show', 99999))
        ->assertNotFound();
});

test('vendors and admins cannot access the student catalog', function (UserRole $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->get(route('mahasiswa.catalog'))
        ->assertForbidden();

    $this->get(route('mahasiswa.catalog.show', Product::factory()->create()))
        ->assertForbidden();
})->with([
    'vendor' => UserRole::Vendor,
    'admin' => UserRole::Admin,
]);

test('guests are redirected to login from the student catalog pages', function () {
    $this->get(route('mahasiswa.catalog'))
        ->assertRedirect(route('login'));

    $this->get(route('mahasiswa.catalog.show', Product::factory()->create()))
        ->assertRedirect(route('login'));
});

test('catalog updates the product list when the search input changes', function () {
    $wanted = Product::factory()->create(['name' => 'Es Jeruk Segar']);
    $other = Product::factory()->create(['name' => 'Nasi Goreng']);

    Livewire::test('pages::catalog')
        ->set('q', 'es jeruk')
        ->assertSee($wanted->name)
        ->assertDontSee($other->name);
});

test('product relations link to its vendor and category', function () {
    $vendor = User::factory()->vendor()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'vendor_id' => $vendor->id,
        'category_id' => $category->id,
    ]);

    expect($product->vendor->id)->toBe($vendor->id);
    expect($product->category->id)->toBe($category->id);
    expect($vendor->products()->pluck('id'))->toContain($product->id);
});
