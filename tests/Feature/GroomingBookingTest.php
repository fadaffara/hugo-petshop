<?php

use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Senin pagi, sebelum toko buka.
    $this->travelTo(Carbon::parse('2026-12-14 07:00:00'));
});

function createGroomingReservation(Service $service, string $date, string $time, string $status, array $overrides = []): Reservation
{
    return Reservation::create(array_replace([
        'service_id' => $service->id,
        'nama_pemilik' => 'Rina',
        'no_hp_pemilik' => '081234567890',
        'nama_hewan' => 'Momo',
        'jenis_hewan' => 'kucing',
        'berat_kg' => 3.5,
        'tanggal' => $date,
        'jam' => $time,
        'harga_satuan' => 60000,
        'total_biaya' => 60000,
        'dp_persen' => 50,
        'nominal_dp' => 30000,
        'sisa_bayar' => 30000,
        'status' => $status,
    ], $overrides));
}

/**
 * @return array<string, array<string, mixed>>
 */
function slotsByTime(array $slots): array
{
    return collect($slots)->keyBy('jam')->all();
}

test('normal weekday lists hourly slots from settings and skips the break', function () {
    $response = $this->get(route('grooming.create', ['tanggal' => '2026-12-15']));

    $response->assertOk()
        ->assertViewIs('grooming.create')
        ->assertViewHas('selectedDate', '2026-12-15')
        ->assertViewHas('isClosed', false)
        ->assertSee('Selasa, 15 Desember 2026')
        ->assertSee('Sisa 4')
        ->assertDontSee('<script', false);

    $slots = $response->viewData('slots');

    expect(array_column($slots, 'jam'))->toBe(['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'])
        ->and(collect($slots)->every(fn (array $slot) => $slot['tersedia'] && $slot['sisa'] === 4))->toBeTrue();
});

test('sunday stops at the sunday last slot', function () {
    $slots = $this->get(route('grooming.create', ['tanggal' => '2026-12-20']))->viewData('slots');

    expect(array_column($slots, 'jam'))->toBe(['09:00', '10:00', '11:00', '13:00', '14:00', '15:00']);
});

test('slot duration and break from settings change the slot list', function () {
    ScheduleSetting::current()->update([
        'durasi_slot_menit' => 90,
        'istirahat_mulai' => null,
        'istirahat_selesai' => null,
        'last_slot_weekday' => '15:00',
    ]);

    $slots = $this->get(route('grooming.create', ['tanggal' => '2026-12-15']))->viewData('slots');

    expect(array_column($slots, 'jam'))->toBe(['09:00', '10:30', '12:00', '13:30', '15:00']);
});

test('a fully closed date is marked closed with its reason and no bookable slot', function () {
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Libur nasional']);

    $response = $this->get(route('grooming.create', ['tanggal' => '2026-12-15']));

    $response->assertOk()
        ->assertViewHas('isClosed', true)
        ->assertViewHas('closedReason', 'Libur nasional')
        ->assertSee('Grooming tutup pada tanggal ini: Libur nasional');

    expect(collect($response->viewData('slots'))->contains('tersedia', true))->toBeFalse();
});

test('a day switched off in opening hours is closed', function () {
    $setting = ScheduleSetting::current();
    $openingHours = $setting->jam_buka;
    $openingHours['2']['buka'] = false;
    $setting->update(['jam_buka' => $openingHours]);

    $response = $this->get(route('grooming.create', ['tanggal' => '2026-12-15']));

    $response->assertViewHas('isClosed', true)
        ->assertViewHas('closedReason', 'Toko tutup')
        ->assertViewHas('slots', []);
});

test('pet hotel only closures do not close grooming', function () {
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'pet_hotel', 'tutup' => true]);

    $this->get(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertViewHas('isClosed', false);
});

test('slot closures close one hour or override its quota', function () {
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'grooming', 'jam' => '10:00', 'tutup' => true]);
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'grooming', 'jam' => '13:00', 'tutup' => false, 'kuota' => 2]);

    $slots = slotsByTime($this->get(route('grooming.create', ['tanggal' => '2026-12-15']))->viewData('slots'));

    expect($slots['10:00']['tutup'])->toBeTrue()
        ->and($slots['10:00']['tersedia'])->toBeFalse()
        ->and($slots['13:00']['kuota'])->toBe(2)
        ->and($slots['13:00']['sisa'])->toBe(2)
        ->and($slots['13:00']['tersedia'])->toBeTrue()
        ->and($slots['09:00']['kuota'])->toBe(4);
});

test('active reservations reduce the remaining quota while cancelled and expired ones do not', function () {
    $grooming = Service::create(['name' => 'Mandi', 'category' => 'grooming', 'price' => 60000]);
    $petHotel = Service::create(['name' => 'Pet Hotel', 'category' => 'pet-hotel', 'price' => 40000, 'price_cat' => 45000]);

    createGroomingReservation($grooming, '2026-12-15', '10:00', Reservation::MENUNGGU_VERIFIKASI);
    createGroomingReservation($grooming, '2026-12-15', '10:00', Reservation::DISETUJUI);
    createGroomingReservation($grooming, '2026-12-15', '10:00', Reservation::MENUNGGU_PEMBAYARAN, ['batas_bayar_at' => now()->addHours(2)]);
    createGroomingReservation($grooming, '2026-12-15', '10:00', Reservation::MENUNGGU_PEMBAYARAN, ['batas_bayar_at' => now()->subMinute()]);
    createGroomingReservation($grooming, '2026-12-15', '10:00', Reservation::DIBATALKAN);
    createGroomingReservation($petHotel, '2026-12-15', '10:00', Reservation::DISETUJUI);
    createGroomingReservation($grooming, '2026-12-16', '10:00', Reservation::DISETUJUI);

    foreach (range(1, 4) as $_) {
        createGroomingReservation($grooming, '2026-12-15', '11:00', Reservation::DISETUJUI);
    }

    $response = $this->get(route('grooming.create', ['tanggal' => '2026-12-15']));
    $slots = slotsByTime($response->viewData('slots'));

    expect($slots['10:00']['terisi'])->toBe(3)
        ->and($slots['10:00']['sisa'])->toBe(1)
        ->and($slots['10:00']['tersedia'])->toBeTrue()
        ->and($slots['11:00']['sisa'])->toBe(0)
        ->and($slots['11:00']['tersedia'])->toBeFalse()
        ->and($slots['09:00']['sisa'])->toBe(4);

    $response->assertSee('Sisa 1')->assertSee('Penuh');
});

test('slots that already started today are marked as past', function () {
    $this->travelTo(Carbon::parse('2026-12-14 10:30:00'));

    $slots = slotsByTime($this->get(route('grooming.create', ['tanggal' => '2026-12-14']))->viewData('slots'));

    expect($slots['09:00']['lewat'])->toBeTrue()
        ->and($slots['10:00']['lewat'])->toBeTrue()
        ->and($slots['10:00']['tersedia'])->toBeFalse()
        ->and($slots['11:00']['lewat'])->toBeFalse()
        ->and($slots['11:00']['tersedia'])->toBeTrue();
});

test('default date is today while slots remain and tomorrow after the last slot', function () {
    $this->get(route('grooming.create'))->assertViewHas('selectedDate', '2026-12-14');

    $this->travelTo(Carbon::parse('2026-12-14 19:00:00'));

    $this->get(route('grooming.create'))->assertViewHas('selectedDate', '2026-12-15');
});

test('invalid, past, or too distant dates fall back to the default date', function (string $requestedDate) {
    $this->get(route('grooming.create', ['tanggal' => $requestedDate]))
        ->assertOk()
        ->assertViewHas('selectedDate', '2026-12-14');
})->with([
    'bad format' => ['15-12-2026'],
    'impossible date' => ['2026-02-30'],
    'past date' => ['2026-12-13'],
    'beyond booking window' => ['2027-01-14'],
]);

test('page lists active grooming packages and only the signed in user pets', function () {
    Service::create(['name' => 'Mandi Sehat Kucing', 'category' => 'grooming', 'price' => 60000]);
    Service::create(['name' => 'Paket Lama', 'category' => 'grooming', 'price' => 50000, 'is_active' => false]);
    Service::create(['name' => 'Penitipan Hotel', 'category' => 'pet-hotel', 'price' => 40000, 'price_cat' => 45000]);

    $owner = User::factory()->create();
    $owner->pets()->create(['name' => 'Luna', 'species' => 'Kucing', 'gender' => 'Betina', 'breed' => 'Persia', 'weight_kg' => 3, 'hotel_size' => 'Kucing']);
    User::factory()->create()->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden Retriever', 'weight_kg' => 28, 'hotel_size' => 'Large (> 10 kg)']);

    $this->get(route('grooming.create'))
        ->assertOk()
        ->assertViewHas('pets', fn ($pets) => $pets->isEmpty())
        ->assertSee('Masuk untuk melihat anabul kamu.');

    $this->actingAs($owner)
        ->get(route('grooming.create'))
        ->assertOk()
        ->assertSee('Mandi Sehat Kucing')
        ->assertSee('Rp 60.000')
        ->assertDontSee('Paket Lama')
        ->assertDontSee('Penitipan Hotel')
        ->assertSee('Luna')
        ->assertSee('Kucing · 3 kg')
        ->assertDontSee('Bruno');
});
