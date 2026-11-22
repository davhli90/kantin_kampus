<?php

use App\Models\User;

test('landing page shows the brand and guest calls to action', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('KantinKampus')
        ->assertSee('Daftar sebagai mahasiswa')
        ->assertSee('Lihat cara kerja')
        ->assertSee(route('login'), false)
        ->assertSee(route('register'), false);
});

test('landing page shows the dashboard link for authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(route('dashboard'), false)
        ->assertSee('Buka dashboard');
});
