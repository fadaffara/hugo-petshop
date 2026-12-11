<?php

use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Senin pagi, sebelum toko buka.
    $this->travelTo(Carbon::parse('2026-12-14 07:00:00'));
});

test('jadwal endpoint returns settings, active grooming packages, and upcoming closures', function () {
    ScheduleSetting::create(ScheduleSetting::defaults());
    $grooming = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'target_pet' => 'Kucing', 'price' => 65000, 'dp_amount' => 20000, 'duration_note' => '± 45 menit', 'features' => ['Mandi', 'Potong kuku']]);
    Service::create(['name' => 'Paket Lama', 'category' => 'grooming', 'price' => 50000, 'is_active' => false]);
    Service::create(['name' => 'Hotel Kucing', 'category' => 'pet-hotel', 'price' => 40000]);
    ScheduleClosure::create(['tanggal' => '2026-12-10', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Sudah lewat']);
    ScheduleClosure::create(['tanggal' => '2026-12-25', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Natal']);
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'grooming', 'jam' => '10:00', 'tutup' => false, 'kuota' => 2]);

    $this->getJson(route('api.jadwal.index'))
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'pengaturan' => [
                    'kuota_grooming_per_jam',
                    'durasi_slot_menit',
                    'jam_buka' => [['hari', 'buka', 'mulai', 'selesai']],
                    'istirahat' => ['mulai', 'selesai'],
                    'slot_terakhir' => ['senin_sabtu', 'minggu'],
                ],
                'layanan' => [['id', 'nama', 'target_hewan', 'harga', 'dp', 'durasi', 'fitur']],
                'penutupan' => [['id', 'tanggal', 'layanan', 'jam', 'jenis_hewan', 'tutup', 'tutup_tanggal', 'kuota', 'alasan']],
            ],
        ])
        ->assertJsonPath('data.pengaturan.kuota_grooming_per_jam', 4)
        ->assertJsonPath('data.pengaturan.jam_buka.0', ['hari' => 'Senin', 'buka' => true, 'mulai' => '09:00', 'selesai' => '20:00'])
        ->assertJsonPath('data.pengaturan.istirahat', ['mulai' => '12:00', 'selesai' => '13:00'])
        ->assertJsonCount(1, 'data.layanan')
        ->assertJsonPath('data.layanan.0', [
            'id' => $grooming->id,
            'nama' => 'Paket Kucing',
            'target_hewan' => 'Kucing',
            'harga' => 65000,
            'dp' => 20000,
            'durasi' => '± 45 menit',
            'fitur' => ['Mandi', 'Potong kuku'],
        ])
        ->assertJsonCount(2, 'data.penutupan')
        ->assertJsonPath('data.penutupan.0.tanggal', '2026-12-15')
        ->assertJsonPath('data.penutupan.0.jam', '10:00')
        ->assertJsonPath('data.penutupan.0.tutup_tanggal', false)
        ->assertJsonPath('data.penutupan.0.kuota', 2)
        ->assertJsonPath('data.penutupan.1.tanggal', '2026-12-25')
        ->assertJsonPath('data.penutupan.1.tutup_tanggal', true)
        ->assertJsonPath('data.penutupan.1.alasan', 'Natal');
});

test('jadwal endpoint works with default settings and no data', function () {
    $this->getJson(route('api.jadwal.index'))
        ->assertOk()
        ->assertJsonPath('data.pengaturan.durasi_slot_menit', 60)
        ->assertJsonCount(7, 'data.pengaturan.jam_buka')
        ->assertJsonPath('data.layanan', [])
        ->assertJsonPath('data.penutupan', []);
});

test('slots endpoint returns each slot with remaining quota and availability', function () {
    $service = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 65000]);
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'grooming', 'jam' => '13:00', 'tutup' => true]);

    foreach (['menunggu_verifikasi', 'disetujui', 'dibatalkan'] as $status) {
        Reservation::create([
            'service_id' => $service->id,
            'nama_pemilik' => 'Rina',
            'no_hp_pemilik' => '081234567890',
            'nama_hewan' => 'Momo',
            'jenis_hewan' => 'kucing',
            'berat_kg' => 3.5,
            'tanggal' => '2026-12-15',
            'jam' => '10:00',
            'harga_satuan' => 65000,
            'total_biaya' => 65000,
            'dp_persen' => 31,
            'nominal_dp' => 20000,
            'sisa_bayar' => 45000,
            'status' => $status,
        ]);
    }

    $response = $this->getJson(route('api.grooming.slots', ['tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'tanggal',
                'tutup',
                'alasan',
                'jumlah_tersedia',
                'slot' => [['jam', 'label', 'kuota', 'terisi', 'sisa', 'tutup', 'lewat', 'tersedia']],
            ],
        ])
        ->assertJsonPath('data.tanggal', '2026-12-15')
        ->assertJsonPath('data.tutup', false)
        ->assertJsonPath('data.alasan', null)
        ->assertJsonPath('data.jumlah_tersedia', 8)
        ->assertJsonCount(9, 'data.slot');

    $slots = collect($response->json('data.slot'))->keyBy('jam');

    expect($slots->keys()->all())->toBe(['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'])
        ->and($slots['10:00'])->toBe(['jam' => '10:00', 'label' => '10.00', 'kuota' => 4, 'terisi' => 2, 'sisa' => 2, 'tutup' => false, 'lewat' => false, 'tersedia' => true])
        ->and($slots['13:00']['tutup'])->toBeTrue()
        ->and($slots['13:00']['tersedia'])->toBeFalse();
});

test('slots endpoint matches the availability used by the booking page', function () {
    $this->travelTo(Carbon::parse('2026-12-14 10:30:00'));

    $apiSlots = $this->getJson(route('api.grooming.slots', ['tanggal' => '2026-12-14']))
        ->assertOk()
        ->json('data.slot');

    expect($apiSlots)->toBe(ScheduleSetting::current()->groomingAvailability(today())['slot'])
        ->and(collect($apiSlots)->firstWhere('jam', '10:00')['lewat'])->toBeTrue()
        ->and(collect($apiSlots)->firstWhere('jam', '11:00')['tersedia'])->toBeTrue();
});

test('slots endpoint reports a closed date with its reason', function () {
    ScheduleClosure::create(['tanggal' => '2026-12-25', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Natal']);

    $response = $this->getJson(route('api.grooming.slots', ['tanggal' => '2026-12-25']))
        ->assertOk()
        ->assertJsonPath('data.tutup', true)
        ->assertJsonPath('data.alasan', 'Natal')
        ->assertJsonPath('data.jumlah_tersedia', 0);

    expect(collect($response->json('data.slot'))->every(fn (array $slot) => $slot['tutup'] && ! $slot['tersedia']))->toBeTrue();
});

test('slots endpoint reports a day the shop is closed in the weekly schedule', function () {
    $defaults = ScheduleSetting::defaults();
    $defaults['jam_buka']['2']['buka'] = false;
    ScheduleSetting::create($defaults);

    $this->getJson(route('api.grooming.slots', ['tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertJsonPath('data.tutup', true)
        ->assertJsonPath('data.alasan', 'Toko tutup')
        ->assertJsonPath('data.slot', []);
});

test('slots endpoint rejects a missing or malformed date with 422', function (array $query, string $message) {
    $this->getJson(route('api.grooming.slots', $query))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['tanggal' => $message]);
})->with([
    'missing' => [[], 'Parameter tanggal wajib diisi.'],
    'day first' => [['tanggal' => '15-12-2026'], 'Format tanggal harus YYYY-MM-DD.'],
    'impossible date' => [['tanggal' => '2026-02-30'], 'Format tanggal harus YYYY-MM-DD.'],
    'text' => [['tanggal' => 'besok'], 'Format tanggal harus YYYY-MM-DD.'],
]);

test('slots endpoint returns a json 422 even without an accept header', function () {
    $this->get('/api/grooming/slots?tanggal=2026/12/15')
        ->assertUnprocessable()
        ->assertJsonPath('errors.tanggal.0', 'Format tanggal harus YYYY-MM-DD.');
});
