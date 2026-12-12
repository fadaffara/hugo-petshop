<?php

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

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
        ->assertViewHas('closedReason', 'Libur nasional');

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
        'ada_kutu' => '0',
        'galak_agresif' => '0',
        'catatan_pemilik' => 'Takut hair dryer',
    ], $overrides);
}

test('step 1 shows the header, stepper, service cards, and only the signed in user pets without javascript', function () {
    Service::create(['name' => 'Mandi Sehat Kucing', 'category' => 'grooming', 'price' => 60000]);
    Service::create(['name' => 'Paket Lama', 'category' => 'grooming', 'price' => 30000, 'is_active' => false]);
    Service::create(['name' => 'Penitipan Hotel', 'category' => 'pet-hotel', 'price' => 50000, 'price_cat' => 45000]);

    $owner = User::factory()->create(['role' => 'user']);
    $owner->pets()->create(['name' => 'Luna', 'species' => 'Kucing', 'gender' => 'Betina', 'breed' => 'Persia', 'weight_kg' => 3, 'hotel_size' => 'Kucing']);
    User::factory()->create(['role' => 'user'])->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden Retriever', 'weight_kg' => 28, 'hotel_size' => 'Large (> 10 kg)']);

    $this->get(route('grooming.create'))
        ->assertOk()
        ->assertViewHas('pets', fn ($pets) => $pets->isEmpty())
        ->assertSee('Belum ada anabul di akunmu.')
        ->assertDontSee('Bruno');

    $html = $this->actingAs($owner)
        ->get(route('grooming.create'))
        ->assertOk()
        ->assertViewIs('grooming.create')
        ->assertViewHas('step', 1)
        ->assertSee('Buat reservasi')
        ->assertSee('4 langkah singkat. Slot terkunci setelah DP diverifikasi admin.')
        ->assertSeeInOrder(['Layanan &amp; anabul', 'Paket &amp; jadwal', 'Skrining awal', 'Bayar DP'], false)
        ->assertSeeInOrder(['Pilih layanan', 'Grooming', 'Mandi &amp; perawatan · ± 60 menit', 'Mulai Rp 60.000', 'Pet Hotel', 'Menginap · dihitung per hari', 'Mulai Rp 45.000 / hari'], false)
        ->assertSee('Data ras, berat &amp; catatan diambil dari Anabul Saya.', false)
        ->assertSee('Tambah anabul +')
        ->assertSee('step=1&amp;modal=tambah-anabul', false)
        ->assertSee('Luna')
        ->assertSee('Kucing · Betina')
        ->assertSeeInOrder(['Ras', 'Persia', 'Berat', '3 kg'])
        ->assertDontSee('Bruno')
        ->assertSee('Langkah 1 dari 4')
        ->assertSee('Lanjut')
        ->assertSeeInOrder(['Ringkasan', 'Layanan', 'Anabul', 'Paket', 'Jadwal', 'Total', 'DP dibayar sekarang', 'Sisa bayar di toko'])
        ->assertDontSee('<script', false)
        ->assertDontSee('onclick', false)
        ->getContent();

    expect($html)->toMatch('/data-step-state="active"[^>]*>\s*<span[^>]*aria-current="step"/')
        ->and(substr_count($html, 'data-step-state="todo"'))->toBe(3)
        ->and($html)->toMatch('/data-choice="layanan-grooming"\s+aria-current="true"/')
        ->and($html)->toContain('data-icon="scissors"')
        ->and($html)->toContain('data-icon="house"')
        ->and($html)->toMatch('/data-pet-id="\d+"\s+aria-current="true"/')
        ->and($html)->not->toMatch('/#[0-9a-fA-F]{6}\b/');
});

test('choosing pet hotel is a link that keeps the pet and opens the pet hotel flow', function () {
    [$customer, $pet] = groomingBookingFixture();
    petHotelService();

    $html = $this->actingAs($customer)
        ->get(route('grooming.create'))
        ->assertViewHas('wizard', fn (array $wizard) => $wizard['layanan'] === 'grooming' && $wizard['pet_id'] === $pet->id)
        ->assertSeeInOrder(['Ringkasan', 'Layanan', 'Grooming', 'Anabul', 'Luna · Persia'])
        ->assertDontSee('segera aktif')
        ->getContent();

    expect($html)->toMatch('/href="[^"]*layanan=pet-hotel[^"]*"\s+class="[^"]*"\s+data-choice="layanan-pet-hotel"/');

    $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'pet-hotel', 'pet_id' => $pet->id]))
        ->assertOk()
        ->assertViewHas('step', 2)
        ->assertSee('Harga per hari')
        ->assertSeeInOrder(['Ringkasan', 'Layanan', 'Pet Hotel', 'Anabul', 'Luna · Persia', 'Paket', 'Kucing · Rp 45.000 / malam', 'Menginap']);
});

test('continuing from step 1 without a pet stays on step 1 with an error', function () {
    [$customer] = groomingBookingFixture();
    $customer->pets()->create(['name' => 'Milo', 'species' => 'Kucing', 'gender' => 'Jantan', 'breed' => 'Kampung', 'weight_kg' => 4, 'hotel_size' => 'Kucing']);

    $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'grooming']))
        ->assertOk()
        ->assertViewHas('step', 1)
        ->assertSee('Pilih anabul untuk reservasi ini.');
});

test('another customer pet cannot be carried into the wizard', function () {
    [$customer, $pet] = groomingBookingFixture();
    $customer->pets()->create(['name' => 'Mochi', 'species' => 'Kucing', 'gender' => 'Betina', 'breed' => 'Anggora', 'weight_kg' => 4, 'hotel_size' => 'Kucing']);
    $strangerPet = User::factory()->create(['role' => 'user'])->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden', 'weight_kg' => 28, 'hotel_size' => 'Large (> 10 kg)']);

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'grooming', 'pet_id' => $strangerPet->id]))
        ->assertViewHas('step', 1)
        ->assertViewHas('wizard', fn (array $wizard) => $wizard['pet_id'] === null)
        ->assertDontSee('Bruno')
        ->getContent();

    expect($html)->not->toContain('pet_id='.$strangerPet->id);
});

test('a stranger pet_id is dropped so the only own pet is selected instead', function () {
    [$customer, $pet] = groomingBookingFixture();
    $strangerPet = User::factory()->create(['role' => 'user'])->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden', 'weight_kg' => 28, 'hotel_size' => 'Large (> 10 kg)']);

    $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 1, 'pet_id' => $strangerPet->id]))
        ->assertViewHas('wizard', fn (array $wizard) => $wizard['pet_id'] === $pet->id)
        ->assertDontSee('Bruno');
});

test('service cards on step 1 link with only the service and the chosen pet', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 1, 'pet_id' => $pet->id, 'service_id' => $service->id, 'tanggal' => '2026-12-15', 'jam' => '10:00', 'max_step' => 3]))
        ->assertOk()
        ->getContent();

    foreach (['grooming', 'pet-hotel'] as $layanan) {
        expect($html)->toContain('href="'.e(route('grooming.create', ['layanan' => $layanan, 'pet_id' => $pet->id])).'"');
    }
});

test('customer can book a grooming slot with booking code, cost, and deposit', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    Setting::current()->update(['dp_deadline' => '2 jam setelah reservasi']);

    $response = $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service));

    $response->assertRedirect(route('grooming.create'))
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
        ->and($reservation->no_hp_pemilik)->toBe('081234567890')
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

/**
 * Query string wizard sampai langkah tertentu untuk fixture Luna + Paket Kucing.
 *
 * @return array<string, mixed>
 */
function groomingWizardQuery(Pet $pet, Service $service, array $overrides = []): array
{
    return array_replace([
        'layanan' => 'grooming',
        'pet_id' => $pet->id,
        'service_id' => $service->id,
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
    ], $overrides);
}

test('step 2 lists packages for the pet species, seven date cards, and slot buttons', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    $service->update(['features' => ['Mandi 2x', 'Potong kuku'], 'duration_note' => '± 60 menit']);
    Service::create(['name' => 'Cukur Bulu', 'category' => 'grooming', 'target_pet' => 'Anjing & Kucing', 'price' => 90000, 'dp_amount' => 30000]);
    Service::create(['name' => 'Paket Umum', 'category' => 'grooming', 'price' => 70000]);
    Service::create(['name' => 'Paket Anjing', 'category' => 'grooming', 'target_pet' => 'Anjing', 'price' => 75000]);
    Service::create(['name' => 'Paket Lama', 'category' => 'grooming', 'price' => 40000, 'is_active' => false]);
    ScheduleClosure::create(['tanggal' => '2026-12-16', 'layanan' => 'grooming', 'tutup' => true]);

    foreach (range(1, 4) as $_) {
        createGroomingReservation($service, '2026-12-15', '11:00', Reservation::DISETUJUI);
    }

    createGroomingReservation($service, '2026-12-15', '10:00', Reservation::DISETUJUI);

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'grooming', 'pet_id' => $pet->id, 'tanggal' => '2026-12-15']))
        ->assertOk()
        ->assertViewHas('step', 2)
        ->assertSee('Paket ditampilkan sesuai jenis anabul (Luna · Kucing).')
        ->assertSee('Paket Kucing')
        ->assertSee('Cukur Bulu')
        ->assertSee('Paket Umum')
        ->assertDontSee('Paket Anjing')
        ->assertDontSee('Paket Lama')
        ->assertSee('Mandi 2x')
        ->assertSeeInOrder(['Harga', 'Rp 65.000', 'DP', 'Rp 20.000', 'Durasi', '± 60 menit'])
        ->assertSee('Senin–Sabtu 09.00–20.00 · Minggu 09.00–17.00')
        ->assertSee('Selasa, 15 Desember 2026 · Istirahat 12.00–13.00 · Reservasi terakhir 18.00 (Minggu 15.00)')
        ->assertSeeInOrder(['SEN', '14', 'Des', 'SEL', '15', 'Des', 'RAB', '16', 'Tutup'])
        ->assertSeeInOrder(['09.00', '4 sisa', '10.00', '3 sisa', '11.00', 'Penuh'])
        ->assertSeeInOrder(['Kembali', 'Langkah 2 dari 4', 'Lanjut'])
        ->assertDontSee('← Kembali')
        ->assertDontSee('Lanjut →')
        ->assertDontSee('<script', false)
        ->getContent();

    expect(substr_count($html, 'data-date="'))->toBe(7)
        ->and($html)->toContain('<div class="flex flex-wrap gap-2" data-date-options>')
        ->and($html)->toMatch('/class="flex w-\[72px\] flex-col[^"]*" data-date="2026-12-14"/')
        ->and($html)->toContain('grid grid-cols-3 gap-2 sm:grid-cols-7')
        ->and($html)->toMatch('/class="[^"]*bg-bg-inverse[^"]*" data-date="2026-12-15"\s+aria-current="date"/')
        ->and($html)->toMatch('/<span class="[^"]*" data-date="2026-12-16" aria-disabled="true">/')
        ->and($html)->toMatch('/<span class="[^"]*" data-slot="11:00" aria-disabled="true">/')
        ->and($html)->toMatch('/href="[^"]*jam=09%3A00[^"]*" class="[^"]*" data-slot="09:00"/')
        ->and($html)->toMatch('/href="[^"]*service_id='.$service->id.'[^"]*"\s+class="[^"]*"\s+data-service-id="'.$service->id.'"/');
});

test('date cards link back to step 2 keeping the package and clearing the time, and the summary follows the choice', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 2])))
        ->getContent();

    expect($html)->toMatch('/href="[^"]*service_id='.$service->id.'[^"]*tanggal=2026-12-17[^"]*" class="[^"]*" data-date="2026-12-17"/')
        ->and($html)->not->toMatch('/href="[^"]*tanggal=2026-12-17[^"]*jam=[^"]*" class="[^"]*" data-date="2026-12-17"/');

    $response = $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 2, 'tanggal' => '2026-12-17', 'jam' => null])))
        ->assertOk()
        ->assertViewHas('step', 2)
        ->assertViewHas('selectedDate', '2026-12-17')
        ->assertSeeInOrder(['Ringkasan', 'Paket Kucing', 'Jadwal', '—', 'Total', 'Rp 65.000', 'DP dibayar sekarang', 'Rp 20.000', 'Sisa bayar di toko', 'Rp 45.000']);

    expect($response->viewData('wizard'))->toMatchArray(['service_id' => $service->id, 'jam' => null])
        ->and($response->getContent())->toMatch('/data-service-id="'.$service->id.'"\s+aria-current="true"/');
});

test('continuing from step 2 needs a package and an available time', function (array $overrides, string $expectedError) {
    [$customer, $pet, $service] = groomingBookingFixture();

    foreach (range(1, 4) as $_) {
        createGroomingReservation($service, '2026-12-15', '11:00', Reservation::DISETUJUI);
    }

    $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, $overrides + ['step' => 3])))
        ->assertOk()
        ->assertViewHas('step', 2)
        ->assertSee($expectedError);
})->with([
    'no package' => [['service_id' => null], 'Pilih paket grooming yang sesuai.'],
    'package for another species' => [['service_id' => 999], 'Pilih paket grooming yang sesuai.'],
    'no time' => [['jam' => null], 'Pilih jam yang masih tersedia.'],
    'full time' => [['jam' => '11:00'], 'Pilih jam yang masih tersedia.'],
]);

test('a closed date in step 2 explains why and blocks continuing', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Libur nasional']);

    $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 3])))
        ->assertViewHas('step', 2)
        ->assertSee('Grooming tutup pada tanggal ini: Libur nasional. Pilih tanggal lain.');
});

test('step 3 shows screening questions with defaults and the pet note prefilled', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    $pet->update(['notes' => 'Takut hair dryer']);

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 3])))
        ->assertOk()
        ->assertViewHas('step', 3)
        ->assertSee('Jawab sesuai kondisi Luna saat ini. Groomer tetap cek ulang saat anabul datang.')
        ->assertSeeInOrder(['Kondisi sehat', 'Vaksin ≤ 1 tahun', 'Ada kutu / caplak', 'Galak / agresif'])
        ->assertSee('Catatan pemilik untuk groomer (opsional)')
        ->assertSee('name="catatan_pemilik"', false)
        ->assertSee('value="Takut hair dryer"', false)
        ->assertSee('placeholder="Takut hair dryer, lebih tenang kalau dipegang pelan"', false)
        ->assertSee('text-text-tertiary transition-colors group-focus-within:text-text-primary', false)
        ->assertSee('data-icon="clipboard"', false)
        ->assertDontSee('Syarat penitipan')
        ->assertSeeInOrder(['Sel, 15 Des · 10.00', 'Rp 65.000', 'Rp 20.000', 'Rp 45.000'])
        ->assertSee('Langkah 3 dari 4')
        ->getContent();

    expect($html)->toMatch('/name="kondisi_sehat" value="1" class="peer sr-only"\s+checked/')
        ->and($html)->toMatch('/name="vaksin_valid" value="1" class="peer sr-only"\s+checked/')
        ->and($html)->toMatch('/name="ada_kutu" value="0" class="peer sr-only"\s+checked/')
        ->and($html)->toMatch('/name="galak_agresif" value="0" class="peer sr-only"\s+checked/')
        ->and(substr_count($html, 'data-step-state="done"'))->toBe(2);
});

test('step 3 keeps answers and a note edited for this reservation only', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    $pet->update(['notes' => 'Takut hair dryer']);

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 3, 'ada_kutu' => '1', 'catatan_pemilik' => 'Kulit sensitif'])))
        ->assertSee('value="Kulit sensitif"', false)
        ->getContent();

    expect($html)->toMatch('/name="ada_kutu" value="1" class="peer sr-only"\s+checked/')
        ->and($pet->refresh()->notes)->toBe('Takut hair dryer');
});

test('step 4 shows qris and bank transfer panels, the deadline banner, upload, and three actions', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    Setting::current()->update(['qris_image' => 'storage/settings/qris.png', 'dp_deadline' => '2 jam setelah reservasi']);

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 4, 'ada_kutu' => '1', 'catatan_pemilik' => 'Kulit sensitif'])))
        ->assertOk()
        ->assertViewHas('step', 4)
        ->assertSee('action="'.route('grooming.store').'" method="POST" enctype="multipart/form-data"', false)
        ->assertSeeInOrder(['Metode bayar DP', 'Nominal DP tetap sesuai paket. Sisa dibayar di toko saat layanan.', 'QRIS', 'GoPay, OVO, DANA, ShopeePay, m-banking', 'Transfer bank', 'Transfer manual ke rekening Hugo Petshop'])
        ->assertSee('src="'.asset('storage/settings/qris.png').'"', false)
        ->assertSeeInOrder(['QR dari Hugo', 'Scan pakai e-wallet atau m-banking', 'Hugo Petshop Banyumas', 'Nominal DP', 'Rp 20.000', 'Unduh QR ↓'])
        ->assertSeeInOrder(['Transfer ke', 'BCA', '1234 5678 90', 'a.n. Julio Adinugroho', 'Salin', 'Nominal DP', 'Rp 20.000'])
        ->assertSee('Bayar sebelum 2 jam.')
        ->assertSee('Lewat batas, reservasi otomatis dibatalkan dan slot dilepas.')
        ->assertSeeInOrder(['Upload bukti bayar', 'Klik atau seret screenshot bukti bayar', 'JPG / PNG · maks 2 MB'])
        ->assertSee('Bisa juga upload nanti dari Riwayat.')
        ->assertSee('name="bukti_bayar"', false)
        ->assertSeeInOrder(['Kembali', 'Bayar nanti', 'Kirim bukti &amp; selesai ✓'], false)
        ->assertDontSee('Langkah 4 dari 4')
        ->assertDontSee('onclick', false)
        ->assertDontSee('onchange', false)
        ->getContent();

    expect($html)->toMatch('/<input type="radio" name="metode_bayar" id="metode_qris" value="qris" class="peer\/qris sr-only"\s+checked>\s*<input type="radio" name="metode_bayar" id="metode_transfer" value="transfer" class="peer\/transfer sr-only"\s*>\s*<div class="grid/')
        ->and($html)->toMatch('/<label for="metode_qris" class="[^"]*\[#metode\\\\_qris:checked~\*_&amp;\]:border-border-strong/')
        ->and($html)->toMatch('/<label for="metode_transfer" class="[^"]*\[#metode\\\\_transfer:checked~\*_&amp;\]:border-border-strong/')
        ->and($html)->toMatch('/<div class="hidden rounded-2xl bg-neutral-100 p-6 peer-checked\/qris:block" data-payment-panel="qris">/')
        ->and($html)->toMatch('/<div class="hidden rounded-2xl bg-neutral-100 p-6 peer-checked\/transfer:block" data-payment-panel="transfer">/')
        ->and($html)->toMatch('/<label for="metode_qris" [^>]*>\s*<span [^>]*data-radio-dot><\/span>\s*<span class="inline-flex h-10 w-10[^"]*"[^>]*>\s*<svg[^>]*data-icon="qr"/')
        ->and($html)->toContain('<span class="cursor-text select-all" data-account-number>')
        ->and($html)->toMatch('/<button type="button"[^>]*data-copy-text="1234567890"[^>]*>Salin<\/button>/')
        ->and($html)->toContain('data-file-name-for="bukti-bayar"')
        ->and(substr_count($html, '<script>'))->toBe(1)
        ->and($html)->toContain('navigator.clipboard.writeText(text)')
        ->and($html)->toContain("'Tersalin ✓'")
        ->and($html)->toContain('File dipilih: ${file.name}')
        ->and($html)->toMatch('/data-payment-deadline>\s*<svg[^>]*data-icon="clock"/')
        ->and($html)->toContain('<input id="bukti-bayar" type="file" name="bukti_bayar" accept="image/png,image/jpeg" class="hidden">')
        ->and($html)->toContain('data-icon="qr"')
        ->and($html)->toContain('data-icon="bank"')
        ->and($html)->toContain('<label for="bukti-bayar" class="block w-full cursor-pointer rounded-2xl border border-dashed')
        ->and($html)->toMatch('/href="[^"]*storage\/settings\/qris.png"[^>]*download/')
        ->and($html)->toContain('<input type="hidden" name="ada_kutu" value="1">')
        ->and($html)->toContain('<input type="hidden" name="catatan_pemilik" value="Kulit sensitif">')
        ->and($html)->toMatch('/name="aksi" value="bayar_nanti"/')
        ->and($html)->toMatch('/name="aksi" value="kirim_bukti"/')
        ->and($html)->not->toContain('name="no_hp_pemilik"');
});

test('step 4 shows a qris placeholder when the shop has not uploaded one', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 4])))
        ->assertSee('QRIS belum diunggah toko.')
        ->assertDontSee('Unduh QR');
});

test('tambah anabul modal renders every field without javascript', function () {
    [$customer, $pet] = groomingBookingFixture();

    $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 1, 'modal' => 'tambah-anabul']))
        ->assertOk()
        ->assertSee('data-modal="tambah-anabul"', false)
        ->assertSee('Tersimpan ke Anabul Saya dan langsung terpilih di reservasi ini.')
        ->assertSee('action="'.route('grooming.pets.store').'"', false)
        ->assertSeeInOrder(['Foto (opsional)', 'Nama anabul', 'Jenis', 'Anjing', 'Kucing', 'Jenis kelamin', 'Jantan', 'Betina', 'Ras / breed', 'Umur', 'Berat (kg)', 'Catatan pemilik (opsional)'])
        ->assertSee('Berat menentukan ukuran &amp; harga Pet Hotel anjing (Small &lt; 4 kg · Medium 4–10 kg · Large &gt; 10 kg).', false)
        ->assertSeeInOrder(['Batal', 'Simpan &amp; pilih ✓'], false)
        ->assertSee('max-h-[90vh]', false)
        ->assertSee('<label for="pet_photo" class="', false)
        ->assertSee('<input id="pet_photo" type="file" name="photo" accept="image/*"', false)
        ->assertSee('data-preview-for="pet_photo"', false)
        ->assertSee('URL.createObjectURL(file)', false)
        ->assertDontSee('onchange', false);

    $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'grooming', 'pet_id' => $pet->id, 'modal' => 'tambah-anabul']))
        ->assertViewHas('step', 2)
        ->assertDontSee('data-modal="tambah-anabul"', false);
});

test('saving a pet from the modal adds it to Anabul Saya and selects it on step 1', function () {
    Storage::fake('public');
    [$customer] = groomingBookingFixture();

    $response = $this->actingAs($customer)->post(route('grooming.pets.store'), [
        'photo' => UploadedFile::fake()->image('bruno.jpg'),
        'name' => 'Bruno',
        'species' => 'Anjing',
        'gender' => 'Jantan',
        'breed' => 'Pomeranian',
        'age_years' => '3',
        'weight_kg' => '6.5',
        'notes' => 'Suka menggonggong',
    ]);

    $pet = $customer->pets()->where('name', 'Bruno')->sole();

    $response->assertRedirect(route('grooming.create', ['step' => 1, 'layanan' => 'grooming', 'pet_id' => $pet->id]))
        ->assertSessionHas('success', 'Bruno tersimpan ke Anabul Saya dan langsung terpilih.');

    expect($pet->age_years)->toBe(3)
        ->and($pet->hotel_size)->toBe('Medium (4–10 kg)')
        ->and($pet->notes)->toBe('Suka menggonggong')
        ->and($pet->photo_path)->toStartWith('storage/pets/');

    Storage::disk('public')->assertExists(substr($pet->photo_path, 8));

    $html = $this->actingAs($customer)
        ->withSession(['success' => 'Bruno tersimpan ke Anabul Saya dan langsung terpilih.'])
        ->get(route('grooming.create', ['step' => 1, 'layanan' => 'grooming', 'pet_id' => $pet->id]))
        ->assertSee('Bruno tersimpan ke Anabul Saya dan langsung terpilih.')
        ->getContent();

    expect($html)->toMatch('/data-pet-id="'.$pet->id.'"\s+aria-current="true"/');
});

test('the pet modal accepts a comma as the decimal separator for weight', function () {
    [$customer] = groomingBookingFixture();

    $this->actingAs($customer)->post(route('grooming.pets.store'), [
        'name' => 'Bruno',
        'species' => 'Anjing',
        'gender' => 'Jantan',
        'breed' => 'Pomeranian',
        'age_years' => '3',
        'weight_kg' => '5,6',
    ])->assertSessionHasNoErrors();

    expect($customer->pets()->where('name', 'Bruno')->sole())
        ->weight_kg->toEqual(5.6)
        ->hotel_size->toBe('Medium (4–10 kg)');
});

test('pet modal validation errors keep the modal open with the entered values', function () {
    [$customer] = groomingBookingFixture();
    $modalUrl = route('grooming.create', ['step' => 1, 'modal' => 'tambah-anabul']);

    $this->actingAs($customer)
        ->from($modalUrl)
        ->followingRedirects()
        ->post(route('grooming.pets.store'), ['name' => 'Bruno', 'species' => 'Kelinci', 'gender' => 'Jantan', 'breed' => '', 'age_years' => '2', 'weight_kg' => '0'])
        ->assertOk()
        ->assertSee('data-modal="tambah-anabul"', false)
        ->assertSee('Jenis anabul harus Anjing atau Kucing.')
        ->assertSee('Ras / breed wajib diisi.')
        ->assertSee('Berat minimal 0,1 kg.')
        ->assertSee('value="Bruno"', false);

    expect($customer->pets()->count())->toBe(1);
});

test('only customers can add a pet from the booking wizard', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->post(route('grooming.pets.store'), ['name' => 'Bruno'])
        ->assertForbidden();

    $this->app['auth']->forgetGuards();

    $this->post(route('grooming.pets.store'), ['name' => 'Bruno'])
        ->assertRedirect(route('login'));

    expect(Pet::query()->count())->toBe(0);
});

test('sending the deposit proof stores the file and waits for admin verification', function () {
    Storage::fake('public');
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, [
            'metode_bayar' => 'transfer',
            'aksi' => 'kirim_bukti',
            'bukti_bayar' => UploadedFile::fake()->image('bukti.png'),
            'vaksin_valid' => '0',
        ]))
        ->assertRedirect(route('grooming.create'))
        ->assertSessionHas('success', fn (string $message) => str_contains($message, 'Bukti DP sedang diverifikasi admin.'));

    $reservation = Reservation::query()->sole();

    expect($reservation->status)->toBe(Reservation::MENUNGGU_VERIFIKASI)
        ->and($reservation->metode_bayar)->toBe('transfer_bank')
        ->and($reservation->bukti_path)->toStartWith('storage/bukti-dp/')
        ->and($reservation->bukti_uploaded_at)->not->toBeNull()
        ->and($reservation->vaksin_valid)->toBeFalse()
        ->and($reservation->perlu_pertimbangan)->toBeTrue();

    Storage::disk('public')->assertExists(substr($reservation->bukti_path, 8));
});

test('paying later saves the reservation without proof and waits for payment', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['metode_bayar' => 'qris', 'aksi' => 'bayar_nanti']))
        ->assertSessionHasNoErrors();

    expect(Reservation::query()->sole())
        ->status->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->metode_bayar->toBe('qris')
        ->bukti_path->toBeNull()
        ->vaksin_valid->toBeTrue();
});

test('sending proof requires a jpg or png image of at most 2 MB', function (Closure $makeFile, string $expectedError) {
    Storage::fake('public');
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['metode_bayar' => 'qris', 'aksi' => 'kirim_bukti', 'bukti_bayar' => $makeFile()]))
        ->assertSessionHasErrors(['bukti_bayar' => $expectedError]);

    expect(Reservation::query()->count())->toBe(0);
})->with([
    'missing file' => [fn () => null, 'Unggah bukti bayar DP, atau pilih Bayar nanti.'],
    'pdf file' => [fn () => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'), 'Bukti bayar harus berupa gambar.'],
    'too large' => [fn () => UploadedFile::fake()->image('bukti.jpg')->size(3000), 'Ukuran bukti bayar maksimal 2 MB.'],
]);

test('the phone number is taken from the profile and step 4 has no whatsapp field', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['no_hp_pemilik' => '0899-0000-1111']))
        ->assertSessionHasNoErrors();

    expect(Reservation::query()->sole()->no_hp_pemilik)->toBe('081234567890');

    $customer->update(['phone' => null]);

    $this->actingAs($customer->refresh())
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['jam' => '11:00']))
        ->assertSessionHasNoErrors();

    expect(Reservation::query()->latest('id')->first()->no_hp_pemilik)->toBe('-');

    $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 4])))
        ->assertOk()
        ->assertDontSee('name="no_hp_pemilik"', false)
        ->assertDontSee('Nomor WhatsApp');
});

test('opening the page with a pet_id from Anabul Saya selects that pet on step 1', function () {
    [$customer, $pet] = groomingBookingFixture();
    $bruno = $customer->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden', 'weight_kg' => 28, 'hotel_size' => 'Large (> 10 kg)']);

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', ['pet_id' => $bruno->id]))
        ->assertOk()
        ->assertViewHas('wizard', fn (array $wizard) => $wizard['pet_id'] === $bruno->id)
        ->assertSeeInOrder(['Ringkasan', 'Anabul', 'Bruno · Golden'])
        ->getContent();

    expect($html)->toMatch('/data-pet-id="'.$bruno->id.'"\s+aria-current="true"/')
        ->and($html)->not->toMatch('/data-pet-id="'.$pet->id.'"\s+aria-current="true"/');
});

test('booking errors from step 4 are shown on the page they came from', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    $stepFourUrl = route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 4]));

    $this->actingAs($customer)
        ->from($stepFourUrl)
        ->followingRedirects()
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['aksi' => 'kirim_bukti']))
        ->assertOk()
        ->assertViewHas('step', 4)
        ->assertSee('data-booking-errors', false)
        ->assertSee('Unggah bukti bayar DP, atau pilih Bayar nanti.');

    expect(Reservation::query()->count())->toBe(0);
});

test('signed in customer sees the reservation menu linked and active in the sidebar', function () {
    $html = $this->get(route('grooming.create'))->assertOk()->getContent();

    expect($html)->toContain('Buat Reservasi')
        ->and($html)->toMatch('/href="'.preg_quote(route('grooming.create'), '/').'"\s+data-state="active"/')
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

test('an unchecked healthy condition is stored and flagged for review', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['kondisi_sehat' => '0']))
        ->assertSessionHasNoErrors();

    $reservation = Reservation::query()->sole();

    expect($reservation->kondisi_sehat)->toBeFalse()
        ->and($reservation->perlu_pertimbangan)->toBeTrue();
});

function petHotelService(array $overrides = []): Service
{
    return Service::create(array_replace([
        'name' => 'Pet Hotel',
        'category' => 'pet-hotel',
        'target_pet' => 'Anjing & Kucing',
        'price' => 40000,
        'dp_amount' => 25000,
        'price_cat' => 45000,
        'price_dog_small' => 40000,
        'price_dog_medium' => 60000,
        'price_dog_large' => 80000,
    ], $overrides));
}

/**
 * @return array{0: User, 1: Pet, 2: Service}
 */
function petHotelFixture(): array
{
    $customer = User::factory()->create(['role' => 'user', 'phone' => '081234567890']);
    $dog = $customer->pets()->create([
        'name' => 'Yoyo',
        'species' => 'Anjing',
        'gender' => 'Jantan',
        'breed' => 'Shih Tzu',
        'age_years' => 3,
        'weight_kg' => 4.4,
        'hotel_size' => 'Medium (4–10 kg)',
    ]);

    return [$customer, $dog, petHotelService()];
}

function createPetHotelStay(Service $service, string $checkIn, string $checkOut, string $species = 'anjing', string $status = Reservation::DISETUJUI): Reservation
{
    return createGroomingReservation($service, $checkIn, '09:00', $status, [
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'jenis_hewan' => $species,
        'tanggal_checkout' => $checkOut,
    ]);
}

/**
 * @return array<string, mixed>
 */
function petHotelPayload(Pet $pet, array $overrides = []): array
{
    return array_replace([
        'layanan' => 'pet-hotel',
        'pet_id' => $pet->id,
        'checkin' => '2026-12-15',
        'checkout' => '2026-12-17',
        'syarat_disetujui' => '1',
        'ada_kutu' => '0',
        'galak_agresif' => '0',
        'catatan_pemilik' => 'Makan 2x sehari',
    ], $overrides);
}

test('pet hotel step 2 prices the stay from the dog weight and shows remaining cages per night', function () {
    [$customer, $dog, $service] = petHotelFixture();
    ScheduleSetting::current()->update(['kapasitas_anjing' => 4]);
    createPetHotelStay($service, '2026-12-15', '2026-12-17');
    createPetHotelStay($service, '2026-12-15', '2026-12-16', 'kucing');
    createPetHotelStay($service, '2026-12-14', '2026-12-15', 'anjing', Reservation::DIBATALKAN);
    ScheduleClosure::create(['tanggal' => '2026-12-18', 'layanan' => 'pet_hotel', 'tutup' => true]);

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'pet-hotel', 'pet_id' => $dog->id]))
        ->assertOk()
        ->assertViewHas('step', 2)
        ->assertSee('Harga per hari')
        ->assertSee('Ukuran dipilih otomatis dari berat di Anabul Saya.')
        ->assertSeeInOrder(['Anjing Medium (4–10 kg)', 'Rp 60.000 / hari · DP Rp 25.000', 'Yoyo · 4,4 kg'])
        ->assertSee('Pilih tanggal menginap')
        ->assertSeeInOrder(['SEN', '14', '4 sisa', 'SEL', '15', '3 sisa', 'RAB', '16', '3 sisa', 'KAM', '17', '4 sisa', 'JUM', '18', 'Tutup'])
        ->assertSeeInOrder(['Check-in', 'Pilih tanggal', 'Mulai 09.00', 'Check-out', 'Pilih tanggal', 'Paling lambat 12.00', '0', 'malam'])
        ->assertDontSee('<script', false)
        ->getContent();

    expect(substr_count($html, 'data-stay-date="'))->toBe(10)
        ->and($html)->toContain('grid grid-cols-5 gap-2 sm:grid-cols-10')
        ->and($html)->toContain('data-icon="scale"')
        ->and($html)->toMatch('/class="[^"]*rounded-pill bg-brand-yellow-100[^"]*" data-pet-weight>/')
        ->and($html)->toMatch('/<span class="[^"]*" data-stay-date="2026-12-18" data-stay-role="none" aria-disabled="true">/')
        ->and($html)->toMatch('/href="[^"]*checkin=2026-12-15[^"]*" class="[^"]*" data-stay-date="2026-12-15"/')
        ->and($html)->not->toMatch('/\son[a-z]+="/')
        ->and($html)->not->toMatch('/#[0-9a-fA-F]{6}\b/');
});

test('cat and small or large dog nightly prices follow the pet hotel package', function (array $pet, string $label, string $price) {
    $customer = User::factory()->create(['role' => 'user']);
    $pet = $customer->pets()->create($pet + ['gender' => 'Jantan', 'breed' => 'Campuran', 'hotel_size' => 'Kucing']);
    petHotelService();

    $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'pet-hotel', 'pet_id' => $pet->id]))
        ->assertSeeInOrder([$label, $price, '/ hari']);
})->with([
    'cat' => [['name' => 'Mochi', 'species' => 'Kucing', 'weight_kg' => 5], 'Kucing', 'Rp 45.000'],
    'small dog' => [['name' => 'Kiki', 'species' => 'Anjing', 'weight_kg' => 3.9], 'Anjing Small (< 4 kg)', 'Rp 40.000'],
    'large dog' => [['name' => 'Bruno', 'species' => 'Anjing', 'weight_kg' => 12], 'Anjing Large (> 10 kg)', 'Rp 80.000'],
]);

test('after a check-in, a later date card links to check-out and the summary shows the nights and costs', function () {
    [$customer, $dog] = petHotelFixture();

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'pet-hotel', 'pet_id' => $dog->id, 'checkin' => '2026-12-15']))
        ->assertViewHas('stay', null)
        ->getContent();

    expect($html)->toMatch('/href="[^"]*checkin=2026-12-15[^"]*checkout=2026-12-17[^"]*" class="[^"]*" data-stay-date="2026-12-17"/')
        ->and($html)->toMatch('/data-stay-date="2026-12-15" data-stay-role="checkin"/');

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 2, 'layanan' => 'pet-hotel', 'pet_id' => $dog->id, 'checkin' => '2026-12-15', 'checkout' => '2026-12-17']))
        ->assertViewHas('stay', fn (array $stay) => $stay['malam'] === 2)
        ->assertSeeInOrder(['Check-in', 'Selasa, 15 Des 2026', 'Mulai 09.00', 'Check-out', 'Kamis, 17 Des 2026', 'Paling lambat 12.00', '2', 'malam'])
        ->assertSeeInOrder(['Ringkasan', 'Layanan', 'Pet Hotel', 'Anabul', 'Yoyo · Shih Tzu', 'Paket', 'Anjing Medium (4–10 kg) · Rp 60.000 / malam', 'Menginap', '15 Des – 17 Des · 2 malam', 'Total', 'Rp 120.000', 'DP dibayar sekarang', 'Rp 25.000', 'Sisa bayar di toko', 'Rp 95.000'])
        ->getContent();

    expect($html)->toMatch('/class="[^"]*bg-brand-yellow-100[^"]*" data-stay-date="2026-12-16" data-stay-role="menginap"/')
        ->and($html)->toMatch('/class="[^"]*bg-bg-inverse text-text-inverse[^"]*" data-stay-date="2026-12-15" data-stay-role="checkin"/')
        ->and($html)->toMatch('/class="[^"]*bg-bg-inverse text-text-inverse[^"]*" data-stay-date="2026-12-17" data-stay-role="checkout"[^>]*>\s*<span[^>]*>KAM<\/span>\s*<span[^>]*>17<\/span>\s*<span[^>]*>Out<\/span>/');
});

test('continuing a pet hotel stay needs both dates and a free cage every night', function (array $query, string $expectedError) {
    [$customer, $dog, $service] = petHotelFixture();
    ScheduleSetting::current()->update(['kapasitas_anjing' => 1]);
    createPetHotelStay($service, '2026-12-16', '2026-12-17');

    $this->actingAs($customer)
        ->get(route('grooming.create', ['step' => 3, 'layanan' => 'pet-hotel', 'pet_id' => $dog->id] + $query))
        ->assertViewHas('step', 2)
        ->assertSee($expectedError);
})->with([
    'no dates' => [[], 'Pilih tanggal check-in.'],
    'no check-out' => [['checkin' => '2026-12-15'], 'Pilih tanggal check-out.'],
    'same-day check-out' => [['checkin' => '2026-12-15', 'checkout' => '2026-12-15'], 'Tanggal check-out harus setelah check-in.'],
    'full night' => [['checkin' => '2026-12-15', 'checkout' => '2026-12-18'], 'Kandang anjing penuh pada malam 16 Des. Pilih tanggal lain.'],
]);

test('pet hotel step 3 shows the stay note placeholder and the required boarding terms', function () {
    [$customer, $dog] = petHotelFixture();
    $query = ['layanan' => 'pet-hotel', 'pet_id' => $dog->id, 'checkin' => '2026-12-15', 'checkout' => '2026-12-17'];

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', $query + ['step' => 3]))
        ->assertViewHas('step', 3)
        ->assertSee('Catatan pemilik untuk penjaga (opsional)')
        ->assertSee('placeholder="Makan 2x sehari, bawa makanan sendiri"', false)
        ->assertSeeInOrder([
            'Syarat penitipan',
            '1.', 'Hewan WAJIB sudah divaksinasi dalam jangka waktu 1 tahun terakhir.',
            '2.', 'Tidak ada kutu / caplak (jika ada, WAJIB bersedia diberikan obat kutu).',
            '3.', 'Hewan WAJIB dalam kondisi sehat.',
            'Saya sudah membaca dan menyetujui syarat penitipan di atas.',
            'Wajib dicentang untuk lanjut ke pembayaran DP.',
        ])
        ->getContent();

    expect($html)->toMatch('/<input id="syarat-disetujui" type="checkbox" name="syarat_disetujui" value="1"\s+class=/');

    $this->actingAs($customer)
        ->get(route('grooming.create', $query + ['step' => 4]))
        ->assertViewHas('step', 3)
        ->assertSee('Centang persetujuan syarat penitipan untuk lanjut ke pembayaran DP.');

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', $query + ['step' => 4, 'syarat_disetujui' => 1]))
        ->assertViewHas('step', 4)
        ->assertSee('Bayar sebelum')
        ->assertSeeInOrder(['Nominal DP', 'Rp 25.000'])
        ->getContent();

    expect($html)->toContain('<input type="hidden" name="layanan" value="pet-hotel">')
        ->and($html)->toContain('<input type="hidden" name="checkin" value="2026-12-15">')
        ->and($html)->toContain('<input type="hidden" name="checkout" value="2026-12-17">')
        ->and($html)->toContain('<input type="hidden" name="syarat_disetujui" value="1">')
        ->and($html)->not->toContain('name="service_id"');
});

test('customer can book a pet hotel stay priced per night by size', function () {
    [$customer, $dog, $service] = petHotelFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), petHotelPayload($dog))
        ->assertRedirect(route('grooming.create'))
        ->assertSessionHas('kode_booking');

    $reservation = Reservation::sole();

    expect($reservation->kode_booking)->toStartWith('HTL')
        ->and($reservation->jenis_layanan)->toBe(Reservation::LAYANAN_PET_HOTEL)
        ->and($reservation->service_id)->toBe($service->id)
        ->and($reservation->ukuran)->toBe('medium')
        ->and($reservation->tanggal->toDateString())->toBe('2026-12-15')
        ->and($reservation->tanggal_checkout->toDateString())->toBe('2026-12-17')
        ->and($reservation->jumlah_hari)->toBe(2)
        ->and($reservation->harga_satuan)->toBe(60000)
        ->and($reservation->total_biaya)->toBe(120000)
        ->and($reservation->nominal_dp)->toBe(25000)
        ->and($reservation->sisa_bayar)->toBe(95000)
        ->and($reservation->syarat_disetujui)->toBeTrue()
        ->and($reservation->jenis_hewan)->toBe('anjing')
        ->and($reservation->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->and($reservation->catatan_pemilik)->toBe('Makan 2x sehari');
});

test('pet hotel booking needs accepted terms, valid dates, and a free cage every night', function (Closure $prepare, array $overrides, string $errorField) {
    [$customer, $dog, $service] = petHotelFixture();
    $prepare($service);

    $this->actingAs($customer)
        ->post(route('grooming.store'), petHotelPayload($dog, $overrides))
        ->assertSessionHasErrors($errorField);

    expect(Reservation::where('user_id', $customer->id)->count())->toBe(0);
})->with([
    'terms not accepted' => [fn () => null, ['syarat_disetujui' => null], 'syarat_disetujui'],
    'checkout before checkin' => [fn () => null, ['checkout' => '2026-12-14'], 'checkout'],
    'past check-in' => [fn () => null, ['checkin' => '2026-12-13'], 'checkin'],
    'full night' => [function (Service $service) {
        ScheduleSetting::current()->update(['kapasitas_anjing' => 1]);
        createPetHotelStay($service, '2026-12-16', '2026-12-18');
    }, [], 'checkin'],
    'check-in date closed' => [fn () => ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'both', 'tutup' => true]), [], 'checkin'],
]);

test('the last free cage can only be booked once', function () {
    [$customer, $dog] = petHotelFixture();
    ScheduleSetting::current()->update(['kapasitas_anjing' => 1]);

    $this->actingAs($customer)->post(route('grooming.store'), petHotelPayload($dog))->assertSessionHasNoErrors();
    $this->actingAs($customer)->post(route('grooming.store'), petHotelPayload($dog, ['checkin' => '2026-12-16', 'checkout' => '2026-12-18']))
        ->assertSessionHasErrors(['checkin' => 'Kandang anjing penuh pada malam 16 Des. Pilih tanggal lain.']);

    expect(Reservation::count())->toBe(1);
});

test('grooming bookings are stored with the grooming service type', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)->post(route('grooming.store'), groomingBookingPayload($pet, $service))->assertSessionHasNoErrors();

    expect(Reservation::sole())
        ->jenis_layanan->toBe(Reservation::LAYANAN_GROOMING)
        ->syarat_disetujui->toBeFalse()
        ->tanggal_checkout->toBeNull();
});

test('a day based deadline is shown as multiples of 24 hours on step 4', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    Setting::current()->update(['dp_deadline' => '24 jam setelah reservasi']);

    $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 4])))
        ->assertSee('Bayar sebelum 1 × 24 jam.');
});

test('the summary only fills service and pet on step 1 for both grooming and pet hotel', function (string $layanan) {
    [$customer, $pet, $service] = groomingBookingFixture();
    petHotelService();

    $response = $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 1, 'layanan' => $layanan, 'checkin' => '2026-12-15', 'checkout' => '2026-12-17'])))
        ->assertViewHas('step', 1);

    $schedule = $layanan === 'pet-hotel' ? 'Menginap' : 'Jadwal';

    expect($response->viewData('summaryRows'))->toBe([
        'Layanan' => $layanan === 'pet-hotel' ? 'Pet Hotel' : 'Grooming',
        'Anabul' => 'Luna · Persia',
        'Paket' => null,
        $schedule => null,
    ])
        ->and($response->getContent())->toMatch('/data-summary="total">\s*<dt[^>]*>Total<\/dt>\s*<dd[^>]*>—<\/dd>/')
        ->and($response->getContent())->toMatch('/data-summary="dp">\s*<dt[^>]*>DP dibayar sekarang<\/dt>\s*<dd[^>]*>—<\/dd>/')
        ->and($response->getContent())->toMatch('/data-summary="sisa">\s*<dt[^>]*>Sisa bayar di toko<\/dt>\s*<dd[^>]*>—<\/dd>/');

    $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 2, 'layanan' => $layanan, 'checkin' => '2026-12-15', 'checkout' => '2026-12-17'])))
        ->assertSeeInOrder($layanan === 'pet-hotel'
            ? ['Paket', 'Kucing · Rp 45.000 / malam', 'Menginap', '15 Des – 17 Des · 2 malam', 'Total', 'Rp 90.000']
            : ['Paket', 'Paket Kucing', 'Jadwal', 'Sel, 15 Des · 10.00', 'Total', 'Rp 65.000']);
})->with(['grooming', 'pet-hotel']);

/**
 * Semua tautan stepper di halaman, dikunci per nomor langkah, sebagai query string yang sudah di-decode.
 *
 * @return array<int, array<string, string>>
 */
function stepperLinks(string $html): array
{
    preg_match('/<nav aria-label="Langkah reservasi">.*?<\/nav>/s', $html, $nav);
    preg_match_all('/href="([^"]+)"/', $nav[0] ?? '', $matches);

    return collect($matches[1])
        ->map(function (string $url) {
            parse_str((string) parse_url(html_entity_decode($url), PHP_URL_QUERY), $query);

            return $query;
        })
        ->keyBy('step')
        ->all();
}

test('customers can go from step 4 back to step 1 and forward again without losing any choice', function () {
    [$customer, $pet, $service] = groomingBookingFixture();
    $customer->pets()->create(['name' => 'Milo', 'species' => 'Kucing', 'gender' => 'Jantan', 'breed' => 'Kampung', 'weight_kg' => 4, 'hotel_size' => 'Kucing']);
    $bruno = $customer->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden', 'weight_kg' => 28, 'hotel_size' => 'Large (> 10 kg)']);
    $choices = groomingWizardQuery($pet, $service, [
        'kondisi_sehat' => '1',
        'vaksin_valid' => '0',
        'ada_kutu' => '1',
        'galak_agresif' => '0',
        'catatan_pemilik' => 'Kulit sensitif',
        'metode_bayar' => 'transfer',
    ]);
    $expectedState = ['service_id' => (string) $service->id, 'tanggal' => '2026-12-15', 'jam' => '10:00', 'vaksin_valid' => '0', 'ada_kutu' => '1', 'catatan_pemilik' => 'Kulit sensitif', 'metode_bayar' => 'transfer'];

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', $choices + ['step' => 4]))
        ->assertViewHas('step', 4)
        ->getContent();

    $links = stepperLinks($html);

    expect(array_keys($links))->toBe([1, 2, 3])
        ->and($links[1])->toMatchArray($expectedState + ['max_step' => '4'])
        ->and($html)->toMatch('/id="metode_transfer" value="transfer" class="peer\/transfer sr-only"\s+checked/')
        ->and(substr_count($html, 'data-step-state="done"'))->toBe(3);

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', $links[1]))
        ->assertViewHas('step', 1)
        ->assertViewHas('wizard', fn (array $wizard) => $wizard['max_step'] === 4)
        ->getContent();

    $links = stepperLinks($html);

    expect(array_keys($links))->toBe([2, 3, 4])
        ->and($links[4])->toMatchArray($expectedState)
        ->and(substr_count($html, 'data-step-state="done"'))->toBe(2)
        ->and(substr_count($html, 'data-step-state="reached"'))->toBe(1);

    preg_match_all('/<a\s+href="([^"]+)"\s+class="[^"]*"\s+data-(pet-id|choice)="([^"]+)"/', $html, $cards, PREG_SET_ORDER);
    $cardQuery = collect($cards)->mapWithKeys(function (array $card) {
        parse_str((string) parse_url(html_entity_decode($card[1]), PHP_URL_QUERY), $query);

        return [$card[3] => $query];
    });

    expect($cardQuery[$pet->id])->toMatchArray($expectedState)
        ->and($cardQuery[$pet->id + 1])->toMatchArray(['pet_id' => (string) ($pet->id + 1), 'service_id' => (string) $service->id, 'jam' => '10:00'])
        ->and($cardQuery[$bruno->id])->not->toHaveKey('service_id')
        ->and($cardQuery[$bruno->id])->toMatchArray(['pet_id' => (string) $bruno->id, 'jam' => '10:00'])
        ->and($cardQuery['layanan-pet-hotel'])->toBe(['layanan' => 'pet-hotel', 'pet_id' => (string) $pet->id]);

    $this->actingAs($customer)
        ->get(route('grooming.create', $links[4]))
        ->assertViewHas('step', 4)
        ->assertViewHas('wizard', fn (array $wizard) => $wizard['service_id'] === $service->id
            && $wizard['jam'] === '10:00'
            && $wizard['vaksin_valid'] === false
            && $wizard['ada_kutu'] === true
            && $wizard['catatan_pemilik'] === 'Kulit sensitif')
        ->assertSee('<input type="hidden" name="catatan_pemilik" value="Kulit sensitif">', false);
});

test('step 3 sends edited answers along when going back and keeps the furthest step', function () {
    [$customer, $pet, $service] = groomingBookingFixture();

    $html = $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 3, 'max_step' => 4])))
        ->getContent();

    expect($html)->toContain('<input type="hidden" name="max_step" value="4">')
        ->and($html)->toContain('<input type="hidden" name="service_id" value="'.$service->id.'">')
        ->and($html)->toMatch('/<button type="submit" name="step" value="4" class="sr-only"/')
        ->and($html)->toMatch('/type="submit"[^>]*name="step" value="2"\s*>\s*<span[^>]*><svg[^>]*>.*?<\/svg><span>Kembali<\/span>/s');

    $this->actingAs($customer)
        ->get(route('grooming.create', groomingWizardQuery($pet, $service, ['step' => 2, 'max_step' => 4, 'ada_kutu' => '1', 'catatan_pemilik' => 'Baru'])))
        ->assertViewHas('step', 2)
        ->assertViewHas('wizard', fn (array $wizard) => $wizard['ada_kutu'] === true && $wizard['catatan_pemilik'] === 'Baru' && $wizard['max_step'] === 4);
});

test('paying later ignores a proof file that was attached', function () {
    Storage::fake('public');
    [$customer, $pet, $service] = groomingBookingFixture();

    $this->actingAs($customer)
        ->post(route('grooming.store'), groomingBookingPayload($pet, $service, ['aksi' => 'bayar_nanti', 'bukti_bayar' => UploadedFile::fake()->create('catatan.pdf', 10, 'application/pdf')]))
        ->assertSessionHasNoErrors();

    expect(Reservation::sole())
        ->status->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->bukti_path->toBeNull();
});
