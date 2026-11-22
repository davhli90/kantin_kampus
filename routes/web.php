<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

Route::prefix('mahasiswa')->name('mahasiswa.')->middleware(['auth', 'verified', 'role:mahasiswa'])->group(function () {
    Route::livewire('dashboard', 'pages::mahasiswa.dashboard')->name('dashboard');
    Route::livewire('catalog', 'pages::catalog')->name('catalog');
    Route::livewire('catalog/{product}', 'pages::catalog.show')->name('catalog.show');
    Route::livewire('kategori', 'pages::categories')->name('categories');
    Route::livewire('cart', 'pages::cart')->name('cart');
    Route::livewire('checkout', 'pages::checkout')->name('checkout');
    Route::livewire('orders', 'pages::orders')->name('orders');
    Route::livewire('orders/{order}', 'pages::orders.detail')->name('orders.detail');
    Route::livewire('notifikasi', 'pages::notifications')->name('notifications');
});

Route::prefix('vendor')->name('vendor.')->middleware(['auth', 'verified', 'role:vendor'])->group(function () {
    Route::livewire('dashboard', 'pages::vendor.dashboard')->name('dashboard');
    Route::livewire('products', 'pages::vendor.products')->name('products');
    Route::livewire('products/create', 'pages::vendor.product-create')->name('products.create');
    Route::livewire('stock', 'pages::vendor.stock')->name('stock');
    Route::livewire('orders', 'pages::vendor.orders')->name('orders');
    Route::livewire('queue', 'pages::vendor.queue')->name('queue');
    Route::livewire('ready', 'pages::vendor.ready')->name('ready');
    Route::livewire('sales', 'pages::vendor.sales')->name('sales');
    Route::livewire('reports', 'pages::vendor.reports')->name('reports');
    Route::livewire('profile', 'pages::vendor.profile')->name('profile');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::livewire('dashboard', 'pages::admin.dashboard')->name('dashboard');
    Route::livewire('users', 'pages::admin.users')->name('users');
    Route::livewire('sellers', 'pages::admin.sellers')->name('sellers');
    Route::livewire('kantin', 'pages::admin.kantin')->name('kantin');
    Route::livewire('products', 'pages::admin.products')->name('products');
    Route::livewire('categories', 'pages::admin.categories')->name('categories');
    Route::livewire('transactions', 'pages::admin.transactions')->name('transactions');
    Route::livewire('reports', 'pages::admin.reports')->name('reports');
});

require __DIR__.'/settings.php';
