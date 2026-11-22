<?php

use App\Actions\Cart\AddToCartAction;
use App\Actions\Checkout\CreateOrderAction;
use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\CompleteOrderAction;
use App\Actions\Orders\ConfirmOrderAction;
use App\Actions\Orders\MarkReadyAction;
use App\Actions\Orders\PayOrderAction;
use App\Actions\Orders\StartProcessingAction;
use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Exceptions\OutOfStockException;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('student can see active orders with queue number and estimate on the dashboard', function () {
    $vendor = User::factory()->vendor()->create();
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create([
        'vendor_id' => $vendor->id,
        'name' => 'Es jeruk',
        'price' => 15000.00,
        'stock' => 10,
        'preparing_time' => 20,
    ]);

    $this->actingAs($mahasiswa);

    (new AddToCartAction)($mahasiswa, $product->id, 1);
    $order = (new CreateOrderAction)($mahasiswa)->first();

    $this->get(route('mahasiswa.dashboard'))
        ->assertOk()
        ->assertSee('Es jeruk')
        ->assertSee('A001')
        ->assertSee('Pending')
        ->assertSee('Perkiraan siap');
});

test('full student flow: cart, checkout, payment, vendor lifecycle, history and notifications', function () {
    $vendor = User::factory()->vendor()->create();
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create([
        'vendor_id' => $vendor->id,
        'name' => 'Es jeruk',
        'price' => 15000.00,
        'stock' => 10,
        'preparing_time' => 20,
    ]);

    $this->actingAs($mahasiswa);

    // 1. Add to cart
    (new AddToCartAction)($mahasiswa, $product->id, 2);
    $cartItem = $mahasiswa->carts()->first()->items()->first();
    expect($cartItem->quantity)->toBe(2);

    // Cart persists on the student cart page
    $this->get(route('mahasiswa.cart'))
        ->assertOk()
        ->assertSee('Es jeruk');

    // 2. Checkout creates the order, snapshots the price and reserves the queue number
    $orders = (new CreateOrderAction)($mahasiswa);
    expect($orders)->toHaveCount(1);

    $order = $orders->first();
    expect($order->status)->toBe(OrderStatus::Pending);
    expect($order->queue_number)->toBe('A001');
    expect((float) $order->totalAmount())->toBe(30000.00);
    expect((float) $order->items->first()->price)->toBe(15000.0);
    expect($order->items->first()->quantity)->toBe(2);

    // Cart is cleared after checkout
    expect($mahasiswa->carts()->first()->items()->count())->toBe(0);

    // Stock is only decremented once confirmed
    $product->refresh();
    expect($product->stock)->toBe(10);

    // 3. Student pays
    (new PayOrderAction)($mahasiswa, $order, 'qris');
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Paid);
    expect($order->payment->status->value)->toBe('paid');

    // 4. Vendor confirms: stock is decremented, student is notified
    $this->actingAs($vendor);
    (new ConfirmOrderAction)($vendor, $order);
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Confirmed);

    $product->refresh();
    expect($product->stock)->toBe(8);

    expect($mahasiswa->notifications()->where('type', NotificationType::OrderConfirmed)->exists())->toBeTrue();

    // 5. Vendor starts processing
    (new StartProcessingAction)($vendor, $order);
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Preparing);
    expect($mahasiswa->notifications()->where('type', NotificationType::OrderStarted)->exists())->toBeTrue();

    // 6. Vendor marks ready
    (new MarkReadyAction)($vendor, $order);
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Ready);
    expect($mahasiswa->notifications()->where('type', NotificationType::OrderReady)->exists())->toBeTrue();

    // 7. Vendor completes
    (new CompleteOrderAction)($vendor, $order);
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Completed);
    expect($mahasiswa->notifications()->where('type', NotificationType::OrderCompleted)->exists())->toBeTrue();

    // 8. Student sees the order in the history page and the detail page
    $this->actingAs($mahasiswa);
    $this->get(route('mahasiswa.orders'))
        ->assertOk()
        ->assertSee('A001')
        ->assertSee('Completed');

    $this->get(route('mahasiswa.orders.detail', $order))
        ->assertOk()
        ->assertSee('Es jeruk')
        ->assertSee('A001')
        ->assertSee('qris');
});

test('student dashboard shows notifications and can mark them read', function () {
    $mahasiswa = User::factory()->create();
    $notification = Notification::createForUser($mahasiswa, NotificationType::OrderConfirmed, ['order_id' => 1]);

    $this->actingAs($mahasiswa);

    $this->get(route('mahasiswa.dashboard'))
        ->assertOk()
        ->assertSee('Pesanan dikonfirmasi');

    Livewire::test('pages::mahasiswa.dashboard')
        ->call('markNotificationRead', $notification->id);

    expect($notification->refresh()->read_at)->not->toBeNull();
});

test('queue numbers are sequential per seller', function () {
    $vendor = User::factory()->vendor()->create();
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 1000.00, 'stock' => 10]);

    (new AddToCartAction)($mahasiswa, $product->id, 1);
    $first = (new CreateOrderAction)($mahasiswa)->first();

    (new AddToCartAction)($mahasiswa, $product->id, 1);
    $second = (new CreateOrderAction)($mahasiswa)->first();

    expect($first->queue_number)->toBe('A001');
    expect($second->queue_number)->toBe('A002');
});

test('double payment is prevented', function () {
    $vendor = User::factory()->vendor()->create();
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 1000.00, 'stock' => 10]);

    $this->actingAs($mahasiswa);

    (new AddToCartAction)($mahasiswa, $product->id, 1);
    $order = (new CreateOrderAction)($mahasiswa)->first();
    (new PayOrderAction)($mahasiswa, $order, 'cash');

    expect(fn () => (new PayOrderAction)($mahasiswa, $order, 'cash'))->toThrow(AuthorizationException::class);
});

test('double checkout is prevented when the cart is empty', function () {
    $mahasiswa = User::factory()->create();

    $this->actingAs($mahasiswa);

    expect(fn () => (new CreateOrderAction)($mahasiswa))->toThrow(HttpException::class);
});

test('overselling is prevented: second checkout fails when stock is exhausted', function () {
    $vendor = User::factory()->vendor()->create();
    $mahasiswaA = User::factory()->create();
    $mahasiswaB = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 1000.00, 'stock' => 1]);

    $this->actingAs($mahasiswaA);
    (new AddToCartAction)($mahasiswaA, $product->id, 1);
    $this->actingAs($mahasiswaB);
    (new AddToCartAction)($mahasiswaB, $product->id, 1);

    (new CreateOrderAction)($mahasiswaA);
    $orderA = Order::query()->where('user_id', $mahasiswaA->id)->first();
    (new PayOrderAction)($mahasiswaA, $orderA, 'cash');
    (new ConfirmOrderAction)($vendor, $orderA);
    $product->refresh();
    expect($product->stock)->toBe(0);

    expect(fn () => (new CreateOrderAction)($mahasiswaB))->toThrow(OutOfStockException::class);
});

test('vendor cancel restores stock after confirmation and notifies the student', function () {
    $vendor = User::factory()->vendor()->create();
    $mahasiswa = User::factory()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'price' => 1000.00, 'stock' => 5]);

    $this->actingAs($mahasiswa);

    (new AddToCartAction)($mahasiswa, $product->id, 2);
    $order = (new CreateOrderAction)($mahasiswa)->first();
    (new PayOrderAction)($mahasiswa, $order, 'cash');

    $this->actingAs($vendor);
    (new ConfirmOrderAction)($vendor, $order);

    $product->refresh();
    expect($product->stock)->toBe(3);

    (new CancelOrderAction)($vendor, $order);

    $product->refresh();
    expect($product->stock)->toBe(5);
    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled);
    expect($mahasiswa->notifications()->where('type', NotificationType::OrderCancelled)->exists())->toBeTrue();
});

test('order estimate adds time of queued-ahead orders', function () {
    $vendor = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'preparing_time' => 20]);

    $older = Order::create([
        'user_id' => $vendor->id,
        'seller_id' => $vendor->id,
        'status' => OrderStatus::Pending,
        'queue_number' => 'A001',
    ]);
    OrderItem::create(['order_id' => $older->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => $product->price]);

    $newer = Order::create([
        'user_id' => $vendor->id,
        'seller_id' => $vendor->id,
        'status' => OrderStatus::Pending,
        'queue_number' => 'A002',
    ]);
    OrderItem::create(['order_id' => $newer->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => $product->price]);

    expect($newer->estimateTotalMinutes())->toBe(40);
    expect($newer->sellerOrdersAhead())->toHaveCount(1);
    expect($newer->estimateReadyAt()->gte(now()->addMinutes(40)))->toBeTrue();
});

test('estimated ready time uses product preparing times from the database', function () {
    $vendor = User::factory()->vendor()->create();
    $product = Product::factory()->create(['vendor_id' => $vendor->id, 'preparing_time' => 15]);

    $order = Order::create([
        'user_id' => $vendor->id,
        'seller_id' => $vendor->id,
        'status' => OrderStatus::Preparing,
        'queue_number' => 'A001',
    ]);
    OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => $product->price]);

    expect($order->estimateTotalMinutes())->toBe(15);
});
