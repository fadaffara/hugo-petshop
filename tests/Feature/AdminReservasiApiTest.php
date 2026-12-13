<?php

use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Senin pagi, sebelum toko buka.
    $this->travelTo(Carbon::parse('2026-12-14 07:00:00'));
    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Julio', 'password' => 'rahasia123']);
    $this->customer = User::factory()->create(['role' => 'user', 'password' => 'rahasia123']);
});

test('reservation actions and rekap in the api need an admin login', function (string $method, string $uri) {
    $reservation = Reservation::factory()->menungguVerifikasi()->create();
    $uri = str_replace('{id}', (string) $reservation->id, $uri);

    $this->json($method, $uri)->assertUnauthorized();
    $this->withBasicAuth($this->customer->email, 'rahasia123')->json($method, $uri)->assertForbidden();

    expect($reservation->fresh()->status)->toBe(Reservation::MENUNGGU_VERIFIKASI);
})->with([
    'tambah reservasi' => ['POST', '/api/reservasi'],
    'setujui' => ['PATCH', '/api/reservasi/{id}/setujui'],
    'tolak' => ['PATCH', '/api/reservasi/{id}/tolak'],
    'tandai bayar' => ['PATCH', '/api/reservasi/{id}/tandai-bayar'],
    'batalkan' => ['PATCH', '/api/reservasi/{id}/batalkan'],
    'selesai' => ['PATCH', '/api/reservasi/{id}/selesai'],
    'rekap' => ['GET', '/api/rekap'],
]);

test('admin records a paid walk-in pet hotel stay through the api, the same request as in postman', function () {
    Service::create(['name' => 'Pet Hotel', 'category' => 'pet-hotel', 'price' => 40000, 'dp_amount' => 25000, 'price_cat' => 45000]);

    $this->withBasicAuth($this->admin->email, 'rahasia123')
        ->postJson('/api/reservasi', [
            'sumber' => 'datang_langsung',
            'nama_pemilik' => 'Pelanggan Postman',
            'no_hp_pemilik' => '081234567890',
            'nama_hewan' => 'Momo',
            'jenis_hewan' => 'kucing',
            'jenis_kelamin' => 'jantan',
            'berat_kg' => 3.5,
            'kondisi_sehat' => true,
            'vaksin_valid' => true,
            'ada_kutu' => false,
            'galak_agresif' => false,
            'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
            'tanggal' => '2026-12-14',
            'tanggal_checkout' => '2026-12-15',
            'jam_checkout' => '12:00',
            'pembayaran' => 'tunai',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', Reservation::DISETUJUI)
        ->assertJsonPath('data.disetujui_oleh', 'Julio')
        ->assertJsonPath('data.total_biaya', 45000);

    expect(Reservation::query()->sole()->nama_pemilik)->toBe('Pelanggan Postman');
});

test('admin approves a deposit and finishes the reservation through the api', function () {
    $reservation = Reservation::factory()->menungguVerifikasi()->create(['tanggal' => '2026-12-14']);
    $api = $this->withBasicAuth($this->admin->email, 'rahasia123');

    $api->patchJson("/api/reservasi/{$reservation->id}/setujui")
        ->assertOk()
        ->assertJsonPath('data.status', Reservation::DISETUJUI)
        ->assertJsonPath('data.dp_dibayar', true)
        ->assertJsonPath('data.disetujui_oleh', 'Julio');

    $api->patchJson("/api/reservasi/{$reservation->id}/selesai")
        ->assertOk()
        ->assertJsonPath('data.status', Reservation::SELESAI)
        ->assertJsonPath('data.lunas', true);
});

test('api actions answer with json errors when the status or input does not fit', function () {
    $reservation = Reservation::factory()->selesai()->create();
    $api = $this->withBasicAuth($this->admin->email, 'rahasia123');

    $api->patchJson("/api/reservasi/{$reservation->id}/setujui")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    $api->patchJson('/api/reservasi/'.Reservation::factory()->menungguVerifikasi()->create()->id.'/tolak', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tindakan', 'catatan']);

    $api->patchJson('/api/reservasi/9999/setujui')->assertNotFound();
});

test('admin reads the rekap rows as json through the api', function () {
    $reservation = Reservation::factory()->create(['tanggal' => '2026-12-14', 'nama_pemilik' => 'Sari']);
    $api = $this->withBasicAuth($this->admin->email, 'rahasia123');

    $api->getJson('/api/rekap?format=json&rekap_dari=2026-12-01&rekap_sampai=2026-12-31')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.no_reservasi', $reservation->nomorTampil())
        ->assertJsonPath('data.0.pelanggan', 'Sari');

    $api->getJson('/api/rekap?format=json&rekap_dari=2027-01-01&rekap_sampai=2027-01-31')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rekap');
});
