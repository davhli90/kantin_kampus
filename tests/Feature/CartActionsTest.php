<?php

use App\Actions\Cart\AddToCartAction;
use App\Actions\Cart\RemoveItemAction;
use App\Actions\Cart\UpdateQuantityAction;
use App\Exceptions\OutOfStockException;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

test('adding a product to the cart creates a per-user cart item', function () {
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['stock' => 10]);

    $this->actingAs($mahasiswa);

    $item = (new AddToCartAction)($mahasiswa, $product->id, 2);

    expect($item->quantity)->toBe(2);
    expect((float) $item->price)->toBe((float) $product->refresh()->price);
    expect($mahasiswa->carts()->first())->not->toBeNull();

    // The cart is bound to the user
    $other = User::factory()->create();
    expect($other->carts()->first())->toBeNull();
});

test('adding the same product again merges quantities instead of duplicating', function () {
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['stock' => 10]);

    $this->actingAs($mahasiswa);

    (new AddToCartAction)($mahasiswa, $product->id, 2);
    (new AddToCartAction)($mahasiswa, $product->id, 3);

    $cartItems = $mahasiswa->carts()->first()->items;

    expect($cartItems)->toHaveCount(1);
    expect($cartItems->first()->quantity)->toBe(5);
});

test('adding beyond stock throws an OutOfStockException', function () {
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['stock' => 1]);

    $this->actingAs($mahasiswa);

    (new AddToCartAction)($mahasiswa, $product->id, 1);

    expect(fn () => (new AddToCartAction)($mahasiswa, $product->id, 2))->toThrow(OutOfStockException::class);
});

test('mahasiswa can update quantities up to the stock limit', function () {
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['stock' => 3]);

    $this->actingAs($mahasiswa);

    (new AddToCartAction)($mahasiswa, $product->id, 1);
    $item = (new UpdateQuantityAction)($mahasiswa, $product->id, 3);

    expect($item->quantity)->toBe(3);

    expect(fn () => (new UpdateQuantityAction)($mahasiswa, $product->id, 4))->toThrow(OutOfStockException::class);
});

test('mahasiswa can remove products from the cart', function () {
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($mahasiswa);

    $item = (new AddToCartAction)($mahasiswa, $product->id, 1);
    (new RemoveItemAction)($mahasiswa, $product->id);

    expect($mahasiswa->carts()->first()->items()->count())->toBe(0);
});

test('student can interact with the cart page', function () {
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Es jeruk segar', 'stock' => 5]);

    $this->actingAs($mahasiswa);

    Livewire::test('pages::cart')
        ->call('addToCart', $product->id)
        ->assertSee('Es jeruk segar');

    Livewire::test('pages::cart')
        ->call('updateQuantity', $product->id)
        ->assertSee('Es jeruk segar');

    Livewire::test('pages::cart')
        ->call('removeItem', $product->id)
        ->assertSee('Keranjangmu kosong');
});
