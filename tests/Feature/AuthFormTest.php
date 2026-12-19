<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a logged in user who opens an auth page goes to the home page of their role', function (string $role, string $uri, string $homeRoute) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get($uri)->assertRedirect(route($homeRoute));
})->with([
    'admin, login' => [User::ROLE_ADMIN, '/login', 'admin.dashboard'],
    'admin, register' => [User::ROLE_ADMIN, '/register', 'admin.dashboard'],
    'pelanggan, login' => ['user', '/login', 'dashboard'],
    'pelanggan, register' => ['user', '/register', 'dashboard'],
]);

test('the register form shows why an empty registration failed', function () {
    $response = $this->from('/register')->followingRedirects()->post('/register', []);

    $response->assertOk()->assertSee([
        'Nama lengkap wajib diisi.',
        'No. HP wajib diisi.',
        'Email wajib diisi.',
        'Password wajib diisi.',
        'Centang persetujuan syarat &amp; ketentuan terlebih dahulu.',
    ], false);
    $this->assertDatabaseCount('users', 0);
});

test('the register form explains invalid values', function (array $input, string $message) {
    User::factory()->create(['email' => 'sari@email.com']);

    $response = $this->from('/register')->followingRedirects()->post('/register', array_replace([
        'name' => 'Sari Dolar',
        'phone' => '081234567890',
        'email' => 'baru@email.com',
        'password' => 'rahasia1',
        'terms' => '1',
    ], $input));

    $response->assertOk()->assertSee($message);
    $this->assertDatabaseCount('users', 1);
})->with([
    'email sudah terdaftar' => [['email' => 'sari@email.com'], 'Email ini sudah terdaftar.'],
    'format email salah' => [['email' => 'bukan-email'], 'Format email tidak valid.'],
    'password 7 karakter' => [['password' => 'rahasia'], 'Password minimal 8 karakter.'],
]);

test('a customer can register with an 8 character password', function () {
    $this->post('/register', [
        'name' => 'Sari Dolar',
        'phone' => '081234567890',
        'email' => 'sari@email.com',
        'password' => 'rahasia1',
        'terms' => '1',
    ])->assertRedirect(route('login'));

    $this->assertDatabaseHas('users', ['email' => 'sari@email.com', 'role' => 'user']);
});
