<?php

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Senin pagi, sebelum toko buka.
    $this->travelTo(Carbon::parse('2026-12-14 07:00:00'));
    $this->customer = User::factory()->create(['role' => 'user', 'password' => 'rahasia123']);
    $this->pet = $this->customer->pets()->create([
        'name' => 'Luna',
        'species' => 'Kucing',
        'gender' => 'Betina',
        'breed' => 'Persia',
        'age_years' => 2,
        'weight_kg' => 3.5,
        'hotel_size' => 'Kucing',
    ]);
    $this->grooming = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'target_pet' => 'Kucing', 'price' => 65000, 'dp_amount' => 20000]);
});

/**
 * @return array<string, mixed>
 */
function customerGroomingApiPayload(Pet $pet, Service $service, array $overrides = []): array
{
    return array_replace([
        'service_id' => $service->id,
        'pet_id' => $pet->id,
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
        'ada_kutu' => false,
        'galak_agresif' => false,
        'catatan_pemilik' => 'Takut hair dryer',
    ], $overrides);
}

test('customer books grooming through the api and sees it in their reservation list', function () {
    $api = $this->withBasicAuth($this->customer->email, 'rahasia123');

    $api->postJson('/api/grooming/pesan', customerGroomingApiPayload($this->pet, $this->grooming))
        ->assertCreated()
        ->assertJsonPath('data.status', Reservation::MENUNGGU_PEMBAYARAN)
        ->assertJsonPath('data.user_id', $this->customer->id)
        ->assertJsonPath('data.total_biaya', 65000)
        ->assertJsonPath('data.nominal_dp', 20000);

    $reservation = Reservation::query()->sole();

    expect($reservation->kode_booking)->toMatch('/^GRM-261215-[A-Z0-9]{4}$/')
        ->and($reservation->sumber)->toBe('online');

    $api->getJson('/api/reservasi')
        ->assertOk()
        ->assertJsonPath('data.0.kode_booking', $reservation->kode_booking);
});

test('customer books a pet hotel stay through the api', function () {
    Service::create(['name' => 'Pet Hotel', 'category' => 'pet-hotel', 'target_pet' => 'Anjing & Kucing', 'price' => 40000, 'dp_amount' => 25000, 'price_cat' => 45000]);

    $this->withBasicAuth($this->customer->email, 'rahasia123')
        ->postJson('/api/grooming/pesan', [
            'layanan' => 'pet-hotel',
            'pet_id' => $this->pet->id,
            'checkin' => '2026-12-15',
            'checkout' => '2026-12-17',
            'syarat_disetujui' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.jenis_layanan', Reservation::LAYANAN_PET_HOTEL)
        ->assertJsonPath('data.jumlah_hari', 2)
        ->assertJsonPath('data.total_biaya', 90000);
});

test('booking through the api needs a customer login', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'rahasia123']);
    $payload = customerGroomingApiPayload($this->pet, $this->grooming);

    $this->postJson('/api/grooming/pesan', $payload)->assertUnauthorized();
    $this->withBasicAuth($admin->email, 'rahasia123')->postJson('/api/grooming/pesan', $payload)->assertForbidden();

    expect(Reservation::query()->count())->toBe(0);
});

test('customer cannot book through the api with another customer pet', function () {
    $otherPet = User::factory()->create(['role' => 'user'])->pets()->create([
        'name' => 'Milo', 'species' => 'Kucing', 'gender' => 'Jantan', 'breed' => 'Kampung', 'weight_kg' => 4, 'hotel_size' => 'Kucing',
    ]);

    $this->withBasicAuth($this->customer->email, 'rahasia123')
        ->postJson('/api/grooming/pesan', customerGroomingApiPayload($otherPet, $this->grooming))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pet_id');

    expect(Reservation::query()->count())->toBe(0);
});
