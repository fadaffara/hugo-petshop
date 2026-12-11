<?php

use App\Models\Pet;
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

    // Halaman pemesanan khusus pelanggan yang sudah login.
    $this->actingAs(User::factory()->create(['role' => 'user']));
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

    $owner = User::factory()->create(['role' => 'user']);
    $owner->pets()->create(['name' => 'Luna', 'species' => 'Kucing', 'gender' => 'Betina', 'breed' => 'Persia', 'weight_kg' => 3, 'hotel_size' => 'Kucing']);
    User::factory()->create(['role' => 'user'])->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden Retriever', 'weight_kg' => 28, 'hotel_size' => 'Large (> 10 kg)']);

    $this->get(route('grooming.create'))
        ->assertOk()
        ->assertViewHas('pets', fn ($pets) => $pets->isEmpty())
        ->assertSee('Belum ada anabul terdaftar.')
        ->assertDontSee('Bruno');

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

/**
 * @return array{0: User, 1: Pet, 2: Service}
 */
function groomingBookingFixture(): array
{
    $customer = User::factory()->create(['role' => 'user', 'phone' => '081234567890']);
    $pet = $customer->pets()->create([
        'name' => 'Luna',
        'species' => 'Kucing',
        'gender' => 'Betina',
        'breed' => 'Persia',
        'age_years' => 2,
        'weight_kg' => 3.5,
        'hotel_size' => 'Kucing',
    ]);
    $service = Service::create([
        'name' => 'Paket Kucing',
        'category' => 'grooming',
        'target_pet' => 'Kucing',
        'price' => 65000,
        'dp_amount' => 20000,
    ]);

    return [$customer, $pet, $service];
}

/**
 * @return array<string, mixed>
 */
function groomingBookingPayload(Pet $pet, Service $service, array $overrides = []): array
{
    return array_replace([
        'service_id' => $service->id,
        'pet_id' => $pet->id,
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
        'no_hp_pemilik' => '0812-3456-7890',
        'ada_kutu' => '0',
        'galak_agresif' => '0',
        'catatan_pemilik' => 'Takut hair dryer',
    ], $overrides);
}

test('customer can book a grooming slot with booking code, cost, and deposit', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $response = $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service));

    $response->assertRedirect(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', fn (string $message) => str_contains($message, 'Bayar DP Rp 20.000'));

    $reservation = Reservation::query()->sole();

    expect($reservation->kode_booking)->toMatch('/^GRM-261215-[A-Z0-9]{4}$/')
        ->and($response->getSession()->get('kode_booking'))->toBe($reservation->kode_booking)
        ->and($reservation->user_id)->toBe($customer->id)
        ->and($reservation->pet_id)->toBe($pet->id)
        ->and($reservation->service_id)->toBe($service->id)
        ->and($reservation->tanggal->toDateString())->toBe('2026-12-15')
        ->and(substr((string) $reservation->jam, 0, 5))->toBe('10:00')
        ->and($reservation->nama_hewan)->toBe('Luna')
        ->and($reservation->jenis_hewan)->toBe('kucing')
        ->and($reservation->jenis_kelamin)->toBe('betina')
        ->and($reservation->nama_pemilik)->toBe($customer->name)
        ->and($reservation->no_hp_pemilik)->toBe('0812-3456-7890')
        ->and($reservation->total_biaya)->toBe(65000)
        ->and($reservation->nominal_dp)->toBe(20000)
        ->and($reservation->sisa_bayar)->toBe(45000)
        ->and($reservation->dp_persen)->toBe(31)
        ->and($reservation->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->and($reservation->batas_bayar_at->equalTo(now()->addHours(2)))->toBeTrue()
        ->and($reservation->catatan_pemilik)->toBe('Takut hair dryer')
        ->and($reservation->perlu_pertimbangan)->toBeFalse();

    $slots = slotsByTime($this->get(route('grooming.create', ['tanggal' => '2026-12-15']))->viewData('slots'));

    expect($slots['10:00']['sisa'])->toBe(3);
});

test('a package without deposit is approved immediately and screening concerns are flagged', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    $service->update(['dp_amount' => 0]);

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['ada_kutu' => '1']))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', fn (string $message) => str_contains($message, 'langsung disetujui'));

    $reservation = Reservation::query()->sole();

    expect($reservation->status)->toBe(Reservation::DISETUJUI)
        ->and($reservation->nominal_dp)->toBe(0)
        ->and($reservation->sisa_bayar)->toBe(65000)
        ->and($reservation->batas_bayar_at)->toBeNull()
        ->and($reservation->ada_kutu)->toBeTrue()
        ->and($reservation->perlu_pertimbangan)->toBeTrue();
});

test('booking is rejected when the date is closed', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Libur nasional']);

    $this->actingAs($customer)
        ->from(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service))
        ->assertRedirect(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertSessionHasErrors(['tanggal' => 'Grooming tutup pada tanggal ini: Libur nasional. Pilih tanggal lain.']);

    expect(Reservation::query()->count())->toBe(0);
});

test('booking is rejected when the slot quota is full', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    foreach (range(1, 4) as $_) {
        createGroomingReservation($service, '2026-12-15', '10:00', Reservation::DISETUJUI);
    }

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service))
        ->assertSessionHasErrors(['jam' => 'Jam 10.00 sudah penuh. Pilih jam lain.']);

    expect(Reservation::query()->count())->toBe(4);
});

test('the last seat of a slot can only be booked once', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'grooming', 'jam' => '10:00', 'tutup' => false, 'kuota' => 1]);

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service))
        ->assertSessionHasNoErrors();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service))
        ->assertSessionHasErrors(['jam' => 'Jam 10.00 sudah penuh. Pilih jam lain.']);

    expect(Reservation::query()->count())->toBe(1);
});

test('booking is rejected for closed, past, or unknown slot times', function (array $overrides, string $expectedError) {
    [$customer, $pet, $service] = groomingBookingFixture();
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'grooming', 'jam' => '13:00', 'tutup' => true]);
    $this->travelTo(Carbon::parse('2026-12-14 10:30:00'));

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, $overrides))
        ->assertSessionHasErrors(['jam' => $expectedError]);

    expect(Reservation::query()->count())->toBe(0);
})->with([
    'closed slot' => [['jam' => '13:00'], 'Jam 13.00 ditutup. Pilih jam lain.'],
    'slot already started today' => [['tanggal' => '2026-12-14', 'jam' => '10:00'], 'Jam 10.00 sudah lewat. Pilih jam lain.'],
    'time outside the slot list' => [['jam' => '12:00'], 'Jam 12.00 bukan jadwal grooming pada tanggal ini.'],
]);

test('booking validates package, pet ownership, date, and input format', function (Closure $makeOverrides, string $errorField) {
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, $makeOverrides()))
        ->assertSessionHasErrors($errorField);

    expect(Reservation::query()->count())->toBe(0);
})->with([
    'inactive package' => [fn () => ['service_id' => Service::create(['name' => 'Lama', 'category' => 'grooming', 'price' => 50000, 'is_active' => false])->id], 'service_id'],
    'pet hotel package' => [fn () => ['service_id' => Service::create(['name' => 'Hotel', 'category' => 'pet-hotel', 'price' => 40000])->id], 'service_id'],
    'package for another species' => [fn () => ['service_id' => Service::create(['name' => 'Paket Anjing', 'category' => 'grooming', 'target_pet' => 'Anjing', 'price' => 75000])->id], 'service_id'],
    'another customer pet' => [fn () => ['pet_id' => User::factory()->create(['role' => 'user'])->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden', 'weight_kg' => 28, 'hotel_size' => 'Large (> 10 kg)'])->id], 'pet_id'],
    'past date' => [fn () => ['tanggal' => '2026-12-13'], 'tanggal'],
    'beyond booking window' => [fn () => ['tanggal' => '2027-01-14'], 'tanggal'],
    'bad time format' => [fn () => ['jam' => '10.00'], 'jam'],
    'missing phone' => [fn () => ['no_hp_pemilik' => ''], 'no_hp_pemilik'],
    'bad phone' => [fn () => ['no_hp_pemilik' => 'telepon saya'], 'no_hp_pemilik'],
]);

test('guests are sent to login for both the booking page and booking submit', function () {
    [, $pet, $service] = groomingBookingFixture();
    $this->app['auth']->forgetGuards();

    $this->get(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertRedirect(route('login'));

    $this->post(route('grooming.store'), groomingBookingPayload($pet, $service))
        ->assertRedirect(route('login'));

    $this->getJson(route('grooming.create'))
        ->assertUnauthorized();

    expect(Reservation::query()->count())->toBe(0);
});

test('admins cannot open the booking page or book', function () {
    [, $pet, $service] = groomingBookingFixture();

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get(route('grooming.create'))
        ->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service))
        ->assertForbidden();

    expect(Reservation::query()->count())->toBe(0);
});

test('booking form renders as a plain html form for a signed in customer', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $response = $this->actingAs($customer)
        ->get(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertSee('action="'.route('grooming.store').'"', false)
        ->assertSee('value="081234567890"', false)
        ->assertSee('Kirim reservasi')
        ->assertDontSee('<script', false);

    expect($response->getContent())
        ->toMatch('/name="tanggal"\s+value="2026-12-15"/')
        ->toMatch('/name="jam"\s+value="10:00"/')
        ->toMatch('/name="service_id"\s+value="'.$service->id.'"/')
        ->toMatch('/name="pet_id"\s+value="'.$pet->id.'"/');
});

test('booking page renders every step of the plain html booking flow', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    ScheduleClosure::create(['tanggal' => '2026-12-16', 'layanan' => 'grooming', 'tutup' => true]);

    $response = $this->actingAs($customer)
        ->get(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertSee('Pesan Grooming')
        ->assertSee($customer->name)
        ->assertSee('Senin, 14 Desember 2026')
        ->assertSee('data-step="tanggal"', false)
        ->assertSee('data-step="jam"', false)
        ->assertSee('data-step="paket"', false)
        ->assertSee('data-step="anabul"', false)
        ->assertSee('data-step="kondisi"', false)
        ->assertSee('action="'.route('grooming.create').'" method="GET"', false)
        ->assertSee('action="'.route('grooming.store').'" method="POST"', false)
        ->assertSee('Cek jam kosong')
        ->assertSee('Hari ini · 14 Des')
        ->assertSee('Besok · 15 Des')
        ->assertSee('Paket Kucing')
        ->assertSee('Rp 65.000')
        ->assertSee('DP Rp 20.000')
        ->assertSee('Luna')
        ->assertSee('+ Tambah anabul lain')
        ->assertSee('href="'.route('anabul.create').'"', false)
        ->assertSee('name="catatan_pemilik"', false)
        ->assertSee('Anabul sehat (tidak demam, diare, atau luka terbuka)')
        ->assertSee('Ada kutu / caplak')
        ->assertSee('Mudah galak atau agresif saat dipegang')
        ->assertSee('Dipakai admin untuk konfirmasi jadwal lewat WhatsApp.')
        ->assertSee('Kirim reservasi')
        ->assertDontSee('<script', false)
        ->assertDontSee('onclick', false);

    $html = $response->getContent();

    expect(substr_count($html, 'data-date-option='))->toBe(7)
        ->and(substr_count($html, 'aria-current="date"'))->toBe(1)
        ->and($html)->toMatch('/data-variant="step-active"[^>]*>\s*<span[^>]*>\s*<span[^>]*>Besok · 15 Des/')
        ->and($html)->toMatch('/data-date-option="2026-12-16"[^>]*>\s*<span[^>]*>\s*<span[^>]*>[^<]*<\/span>\s*<span[^>]*>Tutup<\/span>/')
        ->and($html)->toMatch('/name="kondisi_sehat"\s+value="1"\s+checked/')
        ->and($html)->toMatch('/name="ada_kutu"\s+value="1"\s+class/')
        ->and($html)->toMatch('/name="service_id"\s+value="'.$service->id.'"\s+checked/')
        ->and($html)->toMatch('/name="pet_id"\s+value="'.$pet->id.'"\s+checked/')
        ->and($html)->not->toMatch('/<button[^>]*type="submit"[^>]*\sdisabled[\s>=]/')
        ->and($html)->not->toMatch('/#[0-9a-fA-F]{6}\b/');
});

test('customer without pets gets a quick link to add one and cannot submit yet', function () {
    [$customer, $pet] = groomingBookingFixture();
    $pet->delete();

    $response = $this->actingAs($customer)
        ->get(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertSee('data-empty-pets', false)
        ->assertSee('Belum ada anabul terdaftar. Tambahkan anabul dulu supaya bisa memesan.')
        ->assertSee('Tambah anabul')
        ->assertSee('href="'.route('anabul.create').'"', false);

    expect($response->getContent())->toMatch('/<button[^>]*type="submit"[^>]*\sdisabled[\s>=]/');
});

test('signed in customer sees the reservation menu linked and active in the sidebar', function () {
    $this->get(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertSee('data-step="kondisi"', false)
        ->assertDontSee('Masuk untuk memesan')
        ->assertSee('href="'.route('grooming.create').'"', false);

    $html = $this->get(route('grooming.create'))->getContent();

    expect($html)->toMatch('/href="'.preg_quote(route('grooming.create'), '/').'"\s+data-state="active"/')
        ->and($html)->toMatch('/href="'.preg_quote(route('anabul.index'), '/').'"\s+data-state="default"/');
});

test('successful booking shows a summary card with the reservation status badge', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $response = $this->actingAs($customer)
        ->followingRedirects()
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service))
        ->assertOk()
        ->assertSee('data-booking-success', false)
        ->assertSee('Reservasi terkirim')
        ->assertSee(Reservation::query()->sole()->kode_booking)
        ->assertSee('15 Des 2026, 10.00')
        ->assertSee('Menunggu Pembayaran')
        ->assertSee('Rp 20.000');

    expect($response->getContent())->toContain('bg-status-waiting-bg');
});

test('booking summary is not shown for a reservation owned by someone else', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    $other = createGroomingReservation($service, '2026-12-15', '10:00', Reservation::DISETUJUI, ['kode_booking' => 'GRM-261215-ABCD']);

    $this->actingAs($customer)
        ->withSession(['kode_booking' => $other->kode_booking])
        ->get(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertViewHas('latestReservation', null)
        ->assertDontSee('GRM-261215-ABCD');
});

test('validation errors are shown next to each step and the entered values are kept', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $response = $this->actingAs($customer)
        ->from(route('grooming.create', ['tanggal' => '2026-12-15']))
        ->followingRedirects()
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, [
            'service_id' => '',
            'no_hp_pemilik' => 'telepon',
            'kondisi_sehat' => '0',
            'galak_agresif' => '1',
            'catatan_pemilik' => 'Takut suara gunting',
        ]))
        ->assertOk()
        ->assertSee('Reservasi belum terkirim. Periksa lagi:')
        ->assertSee('data-field-error="service_id"', false)
        ->assertSee('Pilih paket grooming.')
        ->assertSee('Nomor HP hanya berisi angka, spasi, +, atau -, 8–20 karakter.')
        ->assertSee('Takut suara gunting')
        ->assertSee('value="telepon"', false);

    expect($response->getContent())
        ->toMatch('/name="jam"\s+value="10:00"[^>]*checked/')
        ->toMatch('/name="kondisi_sehat"\s+value="1"\s+class/')
        ->toMatch('/name="galak_agresif"\s+value="1"\s+checked/');

    expect(Reservation::query()->count())->toBe(0);
});

test('an unchecked healthy condition is stored and flagged for review', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['kondisi_sehat' => '0']))
        ->assertSessionHasNoErrors();

    $reservation = Reservation::query()->sole();

    expect($reservation->kondisi_sehat)->toBeFalse()
        ->and($reservation->perlu_pertimbangan)->toBeTrue();
});
