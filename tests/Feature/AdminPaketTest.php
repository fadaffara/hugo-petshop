<?php

use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    Storage::disk('public')->put('services/kucing.jpg', 'foto');

    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'rahasia123']);
    $this->paket = Service::create([
        'name' => 'Paket Kucing',
        'category' => 'grooming',
        'price' => 80000,
        'photo_path' => 'storage/services/kucing.jpg',
    ]);
});

test('a package with reservations is kept together with its photo', function () {
    Reservation::factory()->create(['service_id' => $this->paket->id]);

    $this->actingAs($this->admin)
        ->delete(route('admin.paket.destroy', $this->paket))
        ->assertRedirect(route('admin.paket.index'))
        ->assertSessionHas('error', 'Paket "Paket Kucing" sudah dipakai di reservasi, jadi tidak bisa dihapus. Nonaktifkan saja supaya tidak bisa dipesan lagi.');

    $this->assertModelExists($this->paket);
    Storage::disk('public')->assertExists('services/kucing.jpg');
});

test('the api refuses to delete a package with reservations', function () {
    Reservation::factory()->create(['service_id' => $this->paket->id]);

    $this->withBasicAuth($this->admin->email, 'rahasia123')
        ->deleteJson("/api/paket/{$this->paket->id}")
        ->assertUnprocessable()
        ->assertJson(['success' => false]);

    $this->assertModelExists($this->paket);
    Storage::disk('public')->assertExists('services/kucing.jpg');
});

test('a package without reservations is deleted together with its photo', function () {
    $this->actingAs($this->admin)
        ->delete(route('admin.paket.destroy', $this->paket))
        ->assertRedirect(route('admin.paket.index'))
        ->assertSessionHas('success');

    $this->assertModelMissing($this->paket);
    Storage::disk('public')->assertMissing('services/kucing.jpg');
});
