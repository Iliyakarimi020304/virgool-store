<?php

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

test('authenticated user can view cart page', function () {
    $response = $this->get('/cart');

    $response->assertStatus(200)->assertSee('سبد خرید');
});

test('authenticated user can add item to cart', function () {
    $product = Product::factory()->create();

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock_quantity' => 10,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->post('/cart/items', [
        'variant_id' => $variant->id,
        'quantity' => 2,
    ]);

    $response->assertSessionHas('cart_status', 'محصول به سبد خرید اضافه شد.');

    $response = $this->get('/cart');

    $response->assertSee($product->name);
});

test('authenticated user cannot add item exceeding stock', function () {
    $product = Product::factory()->create();

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock_quantity' => 2,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->post('/cart/items', [
        'variant_id' => $variant->id,
        'quantity' => 5,
    ]);

    $response->assertSessionHasErrors(['cart' => 'تعداد درخواستی از موجودی فعلی بیشتر است.']);

    $response = $this->get('/cart');

    $response->assertDontSee($product->name);
});

test('authenticated user can update cart item quantity', function () {
    $product = Product::factory()->create();

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock_quantity' => 10,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user);

    // Add item first
    $this->post('/cart/items', [
        'variant_id' => $variant->id,
        'quantity' => 3,
    ]);

    // Then update quantity
    $response = $this->patch("/cart/items/{$variant->id}", [
        'quantity' => 5,
    ]);

    $response->assertSessionHas('cart_status', 'تعداد محصول به‌روزرسانی شد.');

    $response = $this->get('/cart');

    $response->assertSee('5');
});

test('authenticated user cannot update quantity exceeding stock', function () {
    $product = Product::factory()->create();

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock_quantity' => 3,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user);

    // Add item first
    $this->post('/cart/items', [
        'variant_id' => $variant->id,
        'quantity' => 1,
    ]);

    // Try to update to exceed stock
    $response = $this->patch("/cart/items/{$variant->id}", [
        'quantity' => 5,
    ]);

    $response->assertSessionHasErrors(['cart' => 'تعداد درخواستی از موجودی فعلی بیشتر است یا محصول دیگر قابل خرید نیست.']);
});

test('authenticated user can remove item from cart', function () {
    $product = Product::factory()->create();

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock_quantity' => 10,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user);

    // Add item
    $this->post('/cart/items', [
        'variant_id' => $variant->id,
        'quantity' => 2,
    ]);

    // Remove item
    $response = $this->delete("/cart/items/{$variant->id}");

    $response->assertSessionHas('cart_status', 'محصول از سبد خرید حذف شد.');

    $response = $this->get('/cart');

    $response->assertDontSee($product->name)
        ->assertSee('سبد خریدت هنوز خالی است.');
});

test('cart validates correctly on store with invalid variant', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->post('/cart/items', [
        'variant_id' => 9999,
        'quantity' => 1,
    ]);

    $response->assertSessionHasErrors(['variant_id' => 'این ترکیب محصول دیگر در دسترس نیست.']);
});

test('checkout create requires authentication', function () {
    $response = $this->get('/checkout');

    $response->assertRedirect('/cart');
});

test('authenticated user can access checkout page', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $product = Product::factory()->create();

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock_quantity' => 5,
    ]);

    // Add item to cart
    $this->post('/cart/items', [
        'variant_id' => $variant->id,
        'quantity' => 2,
    ]);

    // Access checkout
    $response = $this->get('/checkout');

    $response->assertStatus(200)->assertSee('ثبت سفارش');
});

test('authenticated user cannot checkout with empty cart', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->get('/checkout');

    $response->assertRedirect('/cart');
});

test('authenticated user cannot checkout with unpurchasable items', function () {
    $product = Product::factory()->create();

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock_quantity' => 2,
    ]);

    $user = User::factory()->create();

    $this->actingAs($user);

    // Add item with quantity exceeding available stock
    $this->post('/cart/items', [
        'variant_id' => $variant->id,
        'quantity' => 5,
    ]);

    // Get checkout - cart is empty/unpurchasable so redirects to cart
    $response = $this->get('/checkout');

    $response->assertRedirect('/cart');
});

test('authenticated user can complete checkout', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $product = Product::factory()->create();

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'stock_quantity' => 5,
    ]);

    // Add item to cart
    $this->post('/cart/items', [
        'variant_id' => $variant->id,
        'quantity' => 2,
    ]);

    // Access checkout to set session prices
    $response = $this->get('/checkout');
    $response->assertStatus(200);

    // Submit order
    $response = $this->post('/checkout', [
        'recipient_name' => 'Test User',
        'recipient_phone' => '09123456789',
        'province' => 'test province',
        'city' => 'test city',
        'shipping_address' => 'test address',
    ]);

    $response->assertRedirect();
});
