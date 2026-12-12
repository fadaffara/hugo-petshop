<?php

use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->paket = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000]);
    $this->owner = User::factory()->create(['role' => 'user', 'password' => 'rahasia123']);
    $this->pet = apiPet($this->owner, 'Kiko');
});

function apiPet(User $owner, string $name): Pet
{
    return Pet::create(['user_id' => $owner->id, 'hotel_size' => 'Kucing'] + apiPetPayload($name));
}

/**
 * @return array<string, mixed>
 */
function apiPetPayload(string $name): array
{
    return ['name' => $name, 'species' => 'Kucing', 'gender' => 'Jantan', 'breed' => 'Domestik', 'weight_kg' => 3];
}

test('package api changes are refused without login and for customers', function (string $method, string $uri) {
    $uri = str_replace('{id}', (string) $this->paket->id, $uri);

    $this->json($method, $uri)->assertUnauthorized();
    $this->withBasicAuth($this->owner->email, 'rahasia123')->json($method, $uri)->assertForbidden();

    expect($this->paket->fresh())->not->toBeNull();
})->with([
    'tambah paket' => ['POST', '/api/paket'],
    'ubah paket' => ['PUT', '/api/paket/{id}'],
    'hapus paket' => ['DELETE', '/api/paket/{id}'],
    'tambah services' => ['POST', '/api/services'],
    'ubah services' => ['PUT', '/api/services/{id}'],
    'hapus services' => ['DELETE', '/api/services/{id}'],
]);

test('packages can still be read from the api without login', function (string $uri) {
    $this->getJson(str_replace('{id}', (string) $this->paket->id, $uri))->assertOk();
})->with(['/api/paket', '/api/paket/{id}', '/api/services', '/api/services/{id}']);

test('admin can delete a package through the api with basic auth', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'rahasia123']);

    $this->withBasicAuth($admin->email, 'rahasia123')
        ->deleteJson("/api/paket/{$this->paket->id}")
        ->assertSuccessful();

    expect($this->paket->fresh())->toBeNull();
});

test('every pet api route needs a login', function (string $method, string $uri) {
    $this->json($method, str_replace('{id}', (string) $this->pet->id, $uri))->assertUnauthorized();

    expect($this->pet->fresh())->not->toBeNull();
})->with([
    'daftar' => ['GET', '/api/pets'],
    'detail' => ['GET', '/api/pets/{id}'],
    'tambah' => ['POST', '/api/pets'],
    'ubah' => ['PUT', '/api/pets/{id}'],
    'hapus' => ['DELETE', '/api/pets/{id}'],
]);

test('customers only see and change their own pets through the api', function () {
    $otherPet = apiPet(User::factory()->create(['role' => 'user']), 'Bruno');
    $this->withBasicAuth($this->owner->email, 'rahasia123');

    $this->getJson('/api/pets')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Kiko');
    $this->getJson("/api/pets/{$otherPet->id}")->assertForbidden();
    $this->putJson("/api/pets/{$otherPet->id}", apiPetPayload('Diganti'))->assertForbidden();
    $this->deleteJson("/api/pets/{$otherPet->id}")->assertForbidden();
    $this->putJson("/api/pets/{$this->pet->id}", apiPetPayload('Kiko Baru'))->assertOk();

    expect($otherPet->fresh()->name)->toBe('Bruno')
        ->and($this->pet->fresh()->name)->toBe('Kiko Baru');
});

test('a pet added through the api belongs to the signed in customer', function () {
    $this->withBasicAuth($this->owner->email, 'rahasia123')
        ->postJson('/api/pets', apiPetPayload('Momo'))
        ->assertCreated();

    expect(Pet::firstWhere('name', 'Momo')->user_id)->toBe($this->owner->id);
});
