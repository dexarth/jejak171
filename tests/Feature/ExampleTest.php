<?php

use Illuminate\Support\Facades\Route;

test('the home page sends visitors to the dashboard', function () {
    $this->get(route('home'))->assertRedirect(route('dashboard'));
});

test('a signed-out visitor ends up at the login page', function () {
    $this->followingRedirects()->get(route('home'))->assertOk();
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('registration is not available', function () {
    expect(Route::has('register'))->toBeFalse();
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.test', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertNotFound();
});

test('there is no route for a user to delete their own account', function () {
    expect(Route::has('profile.destroy'))->toBeFalse();
});
