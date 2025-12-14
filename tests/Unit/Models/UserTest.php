<?php

use App\Models\User;

test('user has fillable attributes', function () {
    $user = new User();
    
    expect($user->getFillable())->toContain('name', 'email', 'password');
});

test('user hides password and remember_token', function () {
    $user = new User();
    
    expect($user->getHidden())->toContain('password', 'remember_token');
});

test('user casts email_verified_at to datetime', function () {
    $user = new User();
    
    expect($user->getCasts())->toHaveKey('email_verified_at');
});

test('user can be created with factory', function () {
    $user = User::factory()->create();
    
    expect($user)->toBeInstanceOf(User::class)
        ->and($user->email)->toBeString()
        ->and($user->name)->toBeString();
});

