<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSee('شماره موبایل')
        ->assertDontSee('name="email"');
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'phone' => '۰۹۱۲۳۴۵۶۷۸۹',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email' => null,
        'phone' => '09123456789',
    ]);
});

test('registration rejects an invalid mobile number', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'phone' => '12345',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('phone');
    $this->assertGuest();
});

test('registration rejects a mobile number already used in local format', function () {
    User::factory()->create(['phone' => '09123456789']);

    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'phone' => '+98 912 345 6789',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('phone');
    $this->assertGuest();
});
