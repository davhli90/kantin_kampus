<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('registration screen can be rendered', function () {
    $this->get(route('register'))->assertOk();
});

test('new users are registered as students', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Budi Santoso',
        'email' => 'Budi@Kampus.ac.id',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $user = User::query()->where('email', 'budi@kampus.ac.id')->firstOrFail();

    expect($user->name)->toBe('Budi Santoso')
        ->and($user->role)->toBe(UserRole::Mahasiswa);

    expect(Hash::check('password', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

test('role cannot be self-assigned during registration', function () {
    $this->post(route('register.store'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@kampus.ac.id',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => UserRole::Admin->value,
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'budi@kampus.ac.id')->firstOrFail()->role)
        ->toBe(UserRole::Mahasiswa);
});
