<?php

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->gallery = Gallery::create([
        'title' => 'Area grooming',
        'category' => 'grooming',
        'image' => 'images/landing/gallery-grooming-2.png',
        'alt' => 'Area grooming',
        'visible' => true,
        'sort_order' => 1,
    ]);
});

dataset('halaman admin', [
    'lihat galeri' => ['GET', '/admin/galeri'],
    'form tambah galeri' => ['GET', '/admin/galeri/create'],
    'form ubah galeri' => ['GET', '/admin/galeri/{id}/edit'],
    'upload galeri' => ['POST', '/admin/galeri'],
    'ubah galeri' => ['PUT', '/admin/galeri/{id}'],
    'sembunyikan galeri' => ['PATCH', '/admin/galeri/{id}/visibility'],
    'hapus galeri' => ['DELETE', '/admin/galeri/{id}'],
    'lihat pengaturan' => ['GET', '/admin/pengaturan'],
    'ubah profil' => ['PUT', '/admin/pengaturan/profil'],
    'ubah pembayaran' => ['PUT', '/admin/pengaturan/pembayaran'],
    'ubah password' => ['PUT', '/admin/pengaturan/password'],
]);

dataset('api yang mengubah data', [
    'upload galeri' => ['POST', '/api/galeri'],
    'ubah galeri' => ['PUT', '/api/galeri/{id}'],
    'sembunyikan galeri' => ['PATCH', '/api/galeri/{id}/visibility'],
    'hapus galeri' => ['DELETE', '/api/galeri/{id}'],
    'ubah profil' => ['PUT', '/api/pengaturan/profil'],
    'ubah pembayaran' => ['PUT', '/api/pengaturan/pembayaran'],
    'ubah password' => ['PUT', '/api/pengaturan/password'],
]);

test('guests are sent to login and customers are refused on the admin pages', function (string $method, string $uri) {
    $uri = str_replace('{id}', (string) $this->gallery->id, $uri);

    $this->call($method, $uri)->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->call($method, $uri)
        ->assertForbidden();

    expect($this->gallery->fresh()->visible)->toBeTrue();
})->with('halaman admin');

test('api changes are refused without login and for customers', function (string $method, string $uri) {
    $uri = str_replace('{id}', (string) $this->gallery->id, $uri);
    $customer = User::factory()->create(['role' => 'user', 'password' => 'rahasia123']);

    $this->json($method, $uri)->assertUnauthorized();
    $this->withBasicAuth($customer->email, 'rahasia123')->json($method, $uri)->assertForbidden();

    expect($this->gallery->fresh()->visible)->toBeTrue();
})->with('api yang mengubah data');

test('gallery and settings can still be read from the api without login', function (string $uri) {
    $this->getJson($uri)->assertOk();
})->with(['/api/galeri', '/api/pengaturan']);

test('admin can change data through the api with basic auth', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'rahasia123']);

    $this->withBasicAuth($admin->email, 'rahasia123')
        ->patchJson("/api/galeri/{$this->gallery->id}/visibility")
        ->assertOk()
        ->assertJson(['visible' => false]);
});

test('changing the password only affects the signed in admin', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'rahasia123']);
    $otherAdmin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'rahasia123']);

    $this->actingAs($admin)
        ->put(route('admin.pengaturan.password'), [
            'current_password' => 'rahasia123',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ])
        ->assertRedirect(route('admin.pengaturan.index'));

    expect(Hash::check('passwordbaru', $admin->fresh()->password))->toBeTrue()
        ->and(Hash::check('rahasia123', $otherAdmin->fresh()->password))->toBeTrue();
});
