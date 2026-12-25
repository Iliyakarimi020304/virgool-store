<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProductController::class, 'index'])->name('home');
Route::get('/search/suggestions', [ProductController::class, 'suggestions'])->name('search.suggestions');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('/cart/items/{variantId}', [CartController::class, 'update'])->whereNumber('variantId')->name('cart.items.update');
Route::delete('/cart/items/{variantId}', [CartController::class, 'destroy'])->whereNumber('variantId')->name('cart.items.destroy');
Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/orders/{orderNumber}/confirmation', [CheckoutController::class, 'confirmation'])
    ->whereUuid('orderNumber')
    ->name('orders.confirmation');

Route::middleware(['auth', 'can:manage-store'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::livewire('orders', 'pages::admin.orders.index')->name('orders.index');
        Route::livewire('products', 'pages::admin.products.index')->name('products.index');
        Route::livewire('hero-images', 'pages::admin.hero-images.index')->name('hero-images.index');
    });

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
