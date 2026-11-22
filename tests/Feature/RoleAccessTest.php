<?php

use App\Enums\UserRole;
use App\Models\User;

test('guests are redirected to the login page from role dashboards', function (string $dashboardRoute) {
    $this->get(route($dashboardRoute))->assertRedirect(route('login'));
})->with([
    'mahasiswa dashboard' => 'mahasiswa.dashboard',
    'vendor dashboard' => 'vendor.dashboard',
    'admin dashboard' => 'admin.dashboard',
]);

test('users can access their own role dashboard', function (UserRole $role, string $dashboardRoute) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route($dashboardRoute))
        ->assertOk();
})->with([
    'mahasiswa' => [UserRole::Mahasiswa, 'mahasiswa.dashboard'],
    'vendor' => [UserRole::Vendor, 'vendor.dashboard'],
    'admin' => [UserRole::Admin, 'admin.dashboard'],
]);

test('users cannot access dashboards for another role', function (UserRole $role, string $dashboardRoute) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route($dashboardRoute))
        ->assertForbidden();
})->with([
    'mahasiswa cannot access vendor' => [UserRole::Mahasiswa, 'vendor.dashboard'],
    'mahasiswa cannot access admin' => [UserRole::Mahasiswa, 'admin.dashboard'],
    'vendor cannot access mahasiswa' => [UserRole::Vendor, 'mahasiswa.dashboard'],
    'vendor cannot access admin' => [UserRole::Vendor, 'admin.dashboard'],
    'admin cannot access mahasiswa' => [UserRole::Admin, 'mahasiswa.dashboard'],
    'admin cannot access vendor' => [UserRole::Admin, 'vendor.dashboard'],
]);
