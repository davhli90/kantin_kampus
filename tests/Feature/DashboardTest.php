<?php

use App\Enums\UserRole;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('users are redirected to their role dashboard', function (UserRole $role, string $dashboardRoute) {
    $user = User::factory()->create(['role' => $role]);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route($dashboardRoute));
})->with([
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa.dashboard'],
    'vendor' => [UserRole::Vendor, 'vendor.dashboard'],
    'admin' => [UserRole::Admin, 'admin.dashboard'],
]);
