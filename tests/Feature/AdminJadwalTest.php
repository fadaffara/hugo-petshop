<?php

use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Halaman Jadwal & Kuota khusus admin yang sudah login.
    $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
});

/**
 * @return array<string, mixed>
 */
function validScheduleSettingsPayload(array $overrides = []): array
{
    $days = [];

    foreach (array_keys(ScheduleSetting::HARI) as $dayOfWeek) {
        $days[$dayOfWeek] = ['buka' => true, 'mulai' => '08:00', 'selesai' => '19:00'];
    }

    $days[0]['buka'] = false;

    return array_replace([
        'kuota_grooming_per_jam' => 6,
        'durasi_slot_menit' => 90,
        'hari' => $days,
        'istirahat_mulai' => '12:30',
        'istirahat_selesai' => '13:30',
        'last_slot_weekday' => '17:00',
        'last_slot_sunday' => '14:00',
        'kapasitas_kucing' => 20,
        'kapasitas_anjing' => 10,
        'checkin_mulai' => '08:00',
        'checkout_batas' => '11:00',
    ], $overrides);
}

test('index returns the schedule setting and upcoming closures in date order', function () {
    ScheduleClosure::create(['tanggal' => today()->addDays(3), 'layanan' => 'grooming', 'tutup' => true]);
    ScheduleClosure::create(['tanggal' => today()->addDay(), 'layanan' => 'both', 'tutup' => true]);
    ScheduleClosure::create(['tanggal' => today()->subDay(), 'layanan' => 'grooming', 'tutup' => true]);

    $response = $this->getJson(route('admin.jadwal.index'));

    $response->assertOk()
        ->assertJsonPath('data.setting.kuota_grooming_per_jam', 4)
        ->assertJsonCount(2, 'data.closures')
        ->assertJsonPath('data.closures.0.layanan', 'both')
        ->assertJsonPath('data.closures.1.layanan', 'grooming');

    expect(ScheduleSetting::query()->count())->toBe(1);
});

test('admin can update quota, opening hours, break, and pet hotel capacity', function () {
    $this->put(route('admin.jadwal.settings.update'), validScheduleSettingsPayload())
        ->assertRedirect(route('admin.jadwal.index'))
        ->assertSessionHas('success');

    $setting = ScheduleSetting::query()->sole();

    expect($setting->kuota_grooming_per_jam)->toBe(6)
        ->and($setting->durasi_slot_menit)->toBe(90)
        ->and($setting->kapasitas_kucing)->toBe(20)
        ->and($setting->kapasitas_anjing)->toBe(10)
        ->and($setting->jam_buka['1'])->toBe(['buka' => true, 'mulai' => '08:00', 'selesai' => '19:00'])
        ->and($setting->jam_buka['0']['buka'])->toBeFalse();
});

test('update rejects invalid schedule input without saving it', function (array $overrides, string $errorField) {
    $this->putJson(route('admin.jadwal.settings.update'), validScheduleSettingsPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);

    expect(ScheduleSetting::query()->first()?->kuota_grooming_per_jam ?? 4)->toBe(4);
})->with([
    'quota below one' => [['kuota_grooming_per_jam' => 0], 'kuota_grooming_per_jam'],
    'unsupported slot duration' => [['durasi_slot_menit' => 50], 'durasi_slot_menit'],
    'closing before opening' => [['hari' => [1 => ['buka' => true, 'mulai' => '18:00', 'selesai' => '09:00']] + validScheduleSettingsPayload()['hari']], 'hari.1.selesai'],
    'missing a day' => [['hari' => array_diff_key(validScheduleSettingsPayload()['hari'], [0 => true])], 'hari'],
    'break ends before it starts' => [['istirahat_mulai' => '13:00', 'istirahat_selesai' => '12:00'], 'istirahat_selesai'],
    'bad time format' => [['last_slot_weekday' => '18.00'], 'last_slot_weekday'],
    'negative cage capacity' => [['kapasitas_anjing' => -1], 'kapasitas_anjing'],
]);

test('admin can close a full date and a single grooming slot', function () {
    $tomorrow = today()->addDay()->toDateString();

    $this->post(route('admin.jadwal.closures.store'), [
        'tanggal' => $tomorrow,
        'layanan' => 'both',
        'alasan' => 'Libur nasional',
    ])->assertRedirect(route('admin.jadwal.index'))->assertSessionHas('success');

    $this->postJson(route('admin.jadwal.closures.store'), [
        'tanggal' => today()->addDays(2)->toDateString(),
        'layanan' => 'grooming',
        'jam' => '13:00',
        'tutup' => false,
        'kuota' => 2,
    ])->assertCreated()->assertJsonPath('data.kuota', 2);

    $fullDay = ScheduleClosure::query()->where('layanan', 'both')->sole();
    $slot = ScheduleClosure::query()->where('layanan', 'grooming')->sole();

    expect($fullDay->isTutupTanggal())->toBeTrue()
        ->and($fullDay->alasan)->toBe('Libur nasional')
        ->and($slot->isTutupTanggal())->toBeFalse()
        ->and($slot->tutup)->toBeFalse()
        ->and($slot->kuota)->toBe(2);
});

test('closure store rejects invalid input', function (array $payload, string $errorField) {
    $this->postJson(route('admin.jadwal.closures.store'), $payload + [
        'tanggal' => today()->addDay()->toDateString(),
        'layanan' => 'grooming',
    ])->assertUnprocessable()->assertJsonValidationErrors($errorField);

    expect(ScheduleClosure::query()->count())->toBe(0);
})->with([
    'past date' => [['tanggal' => today()->subDay()->toDateString()], 'tanggal'],
    'bad date format' => [['tanggal' => '12/12/2026'], 'tanggal'],
    'unknown service' => [['layanan' => 'spa'], 'layanan'],
    'bad slot time format' => [['jam' => '13.00'], 'jam'],
    'slot time for pet hotel' => [['layanan' => 'pet_hotel', 'jam' => '13:00'], 'jam'],
    'animal type for grooming' => [['jenis_hewan' => 'kucing'], 'jenis_hewan'],
    'open slot without quota' => [['jam' => '13:00', 'tutup' => false], 'kuota'],
    'quota on a full date' => [['kuota' => 3], 'kuota'],
]);

test('closure store rejects duplicate and overlapping closures', function () {
    $tomorrow = today()->addDay()->toDateString();

    ScheduleClosure::create(['tanggal' => $tomorrow, 'layanan' => 'grooming', 'jam' => '10:00', 'tutup' => true]);
    ScheduleClosure::create(['tanggal' => $tomorrow, 'layanan' => 'both', 'tutup' => true]);

    $this->postJson(route('admin.jadwal.closures.store'), [
        'tanggal' => $tomorrow,
        'layanan' => 'grooming',
        'jam' => '10:00',
    ])->assertUnprocessable()->assertJsonValidationErrors(['tanggal' => 'sudah ada']);

    $this->postJson(route('admin.jadwal.closures.store'), [
        'tanggal' => $tomorrow,
        'layanan' => 'pet_hotel',
    ])->assertUnprocessable()->assertJsonValidationErrors(['tanggal' => 'sudah ditutup']);

    expect(ScheduleClosure::query()->count())->toBe(2);
});

test('admin can update a closure without it conflicting with itself', function () {
    $closure = ScheduleClosure::create([
        'tanggal' => today()->addDay(),
        'layanan' => 'grooming',
        'jam' => '10:00',
        'tutup' => true,
    ]);

    $this->put(route('admin.jadwal.closures.update', $closure), [
        'tanggal' => today()->addDay()->toDateString(),
        'layanan' => 'grooming',
        'jam' => '10:00',
        'tutup' => false,
        'kuota' => 1,
        'alasan' => 'Groomer cuti setengah hari',
    ])->assertRedirect(route('admin.jadwal.index'))->assertSessionHas('success');

    $closure->refresh();

    expect($closure->tutup)->toBeFalse()
        ->and($closure->kuota)->toBe(1)
        ->and($closure->alasan)->toBe('Groomer cuti setengah hari');
});

test('closure update rejects moving onto an existing closure or into the past', function () {
    $tomorrow = today()->addDay()->toDateString();

    ScheduleClosure::create(['tanggal' => $tomorrow, 'layanan' => 'grooming', 'jam' => '10:00', 'tutup' => true]);
    $closure = ScheduleClosure::create(['tanggal' => $tomorrow, 'layanan' => 'grooming', 'jam' => '11:00', 'tutup' => true]);

    $this->putJson(route('admin.jadwal.closures.update', $closure), [
        'tanggal' => $tomorrow,
        'layanan' => 'grooming',
        'jam' => '10:00',
    ])->assertUnprocessable()->assertJsonValidationErrors('tanggal');

    $this->putJson(route('admin.jadwal.closures.update', $closure), [
        'tanggal' => today()->subDay()->toDateString(),
        'layanan' => 'grooming',
        'jam' => '11:00',
    ])->assertUnprocessable()->assertJsonValidationErrors('tanggal');

    expect(substr((string) $closure->refresh()->jam, 0, 5))->toBe('11:00');
});

test('admin can delete a closure', function () {
    $closure = ScheduleClosure::create(['tanggal' => today()->addDay(), 'layanan' => 'both', 'tutup' => true]);

    $this->delete(route('admin.jadwal.closures.destroy', $closure))
        ->assertRedirect(route('admin.jadwal.index'))
        ->assertSessionHas('success');

    $this->assertModelMissing($closure);
});

/**
 * Reservasi aktif untuk mengisi matriks jadwal.
 *
 * @param  array<string, mixed>  $overrides
 */
function createJadwalReservation(Service $service, array $overrides = []): Reservation
{
    return Reservation::create(array_replace([
        'service_id' => $service->id,
        'nama_pemilik' => 'Rina',
        'no_hp_pemilik' => '081234567890',
        'nama_hewan' => 'Momo',
        'jenis_hewan' => 'kucing',
        'berat_kg' => 3.5,
        'tanggal' => today()->addDay(),
        'jam' => '10:00',
        'harga_satuan' => 60000,
        'total_biaya' => 60000,
        'dp_persen' => 50,
        'nominal_dp' => 30000,
        'sisa_bayar' => 30000,
        'status' => Reservation::DISETUJUI,
    ], $overrides));
}

test('grooming tab renders its header, quota info, column, and legend without any javascript', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(8, 0));

    $week = ['tab' => 'grooming', 'week' => '2026-11-16'];

    $this->get(route('admin.jadwal.index'))
        ->assertOk()
        ->assertViewIs('admin.jadwal.index')
        ->assertSee('Jadwal &amp; Kuota', false)
        ->assertSee('Atur slot per jam dan tutup tanggal libur')
        ->assertSeeInOrder(['Tutup tanggal', 'Atur Kuota'])
        ->assertSee(e(route('admin.jadwal.index', $week + ['panel' => 'tutup-tanggal'])), false)
        ->assertSee(e(route('admin.jadwal.index', $week + ['panel' => 'atur-kuota'])), false)
        ->assertSeeInOrder(['Grooming', 'per jam', 'Pet Hotel', 'per hari'])
        ->assertSee('16 – 22 November 2026')
        ->assertSee(e(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-09'])), false)
        ->assertSee(e(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-23'])), false)
        ->assertSee('Kuota default: 4 hewan / jam')
        ->assertSeeInOrder(['Jam', 'SEN', '16', 'SEL', '17', 'MIN', '22'])
        ->assertSee('Klik slot untuk ubah kuota atau menutupnya. Slot yang menunggu pembayaran ikut dihitung sampai batas bayar habis.')
        ->assertDontSee('Atur kapasitas')
        ->assertDontSee('data-modal=', false)
        ->assertDontSee('<script', false)
        ->assertDontSee('onclick', false);
});

test('pet hotel tab swaps the subtitle, primary action, capacity info, column, and legend', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(8, 0));

    $this->get(route('admin.jadwal.index', ['tab' => 'pet-hotel']))
        ->assertOk()
        ->assertSee('Atur kapasitas kandang dan tutup tanggal check-in')
        ->assertSee('Atur kapasitas')
        ->assertSee(e(route('admin.jadwal.index', ['tab' => 'pet-hotel', 'week' => '2026-11-16', 'panel' => 'atur-kapasitas'])), false)
        ->assertSee('Kapasitas: kucing 18 kandang · anjing 8 kandang')
        ->assertSeeInOrder(['Jenis', 'SEN', 'Kucing', 'Anjing'])
        ->assertSee('Kandang dihitung per malam: check-in hari ini, check-out maks. 12.00 besok. Reservasi yang menunggu pembayaran ikut dihitung sampai batas bayar habis.')
        ->assertDontSee('Atur Kuota')
        ->assertDontSee('Kuota default:')
        ->assertDontSee('<script', false);
});

test('grooming matrix shows available, full, and closed slots for the active week', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $service = Service::create(['name' => 'Mandi', 'category' => 'grooming', 'price' => 60000]);
    createJadwalReservation($service, [
        'tanggal' => '2026-11-16',
        'jam' => '09:00',
        'status' => Reservation::MENUNGGU_PEMBAYARAN,
        'batas_bayar_at' => now()->addHour(),
    ]);
    createJadwalReservation($service, [
        'tanggal' => '2026-11-16',
        'jam' => '09:00',
        'status' => Reservation::MENUNGGU_PEMBAYARAN,
        'batas_bayar_at' => now()->subMinute(),
    ]);
    ScheduleClosure::create(['tanggal' => '2026-11-16', 'layanan' => 'grooming', 'jam' => '09:00', 'tutup' => false, 'kuota' => 1]);
    ScheduleClosure::create(['tanggal' => '2026-11-17', 'layanan' => 'grooming', 'jam' => '10:00', 'tutup' => true]);

    $response = $this->get(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-16']))->assertOk();
    $cells = collect($response->viewData('rows'))->keyBy('kunci')->map(fn (array $row) => collect($row['sel'])->keyBy('tanggal'));

    expect($cells->keys()->all())->toBe(['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'])
        ->and($cells['09:00']['2026-11-16'])->toMatchArray(['status' => 'penuh', 'terisi' => 1, 'kapasitas' => 1])
        ->and($cells['10:00']['2026-11-16'])->toMatchArray(['status' => 'tersedia', 'sisa' => 4, 'terisi' => 0, 'kapasitas' => 4])
        ->and($cells['10:00']['2026-11-17'])->toMatchArray(['status' => 'tutup', 'catatan' => 'Ditutup admin'])
        ->and($cells['18:00']['2026-11-22'])->toMatchArray(['status' => 'tutup', 'catatan' => 'Di luar jam buka']);

    $response->assertSee('Penuh')
        ->assertSee('1 / 1 terisi')
        ->assertSee('4 sisa')
        ->assertSee('0 / 4 terisi')
        ->assertSee('Ditutup admin')
        ->assertSee(e(route('admin.jadwal.index', [
            'tab' => 'grooming',
            'week' => '2026-11-16',
            'modal' => 'slot',
            'tanggal' => '2026-11-17',
            'jam' => '10:00',
        ])), false);
});

test('a day the shop is closed shows every grooming slot as closed', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));
    $this->put(route('admin.jadwal.settings.update'), validScheduleSettingsPayload());

    $rows = $this->get(route('admin.jadwal.index', ['week' => '2026-11-16']))->assertOk()->viewData('rows');

    expect(collect($rows)->pluck('sel')->map(fn (array $cells) => $cells[6])->pluck('catatan')->unique()->all())
        ->toBe(['Hari libur']);
});

test('week parameter is normalised to its monday and invalid values fall back to this week', function (string $week, string $expectedLabel) {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(8, 0));

    $this->get(route('admin.jadwal.index', ['week' => $week]))
        ->assertOk()
        ->assertSee($expectedLabel);
})->with([
    'mid-week date' => ['2026-12-03', '30 November – 6 Desember 2026'],
    'across a year' => ['2026-12-31', '28 Desember 2026 – 3 Januari 2027'],
    'impossible date' => ['2026-02-31', '16 – 22 November 2026'],
    'not a date' => ['minggu-depan', '16 – 22 November 2026'],
]);

test('pet hotel tab counts overnight stays per day and per cage type', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $service = Service::create(['name' => 'Penitipan', 'category' => 'pet-hotel', 'price' => 50000]);
    createJadwalReservation($service, ['tanggal' => '2026-11-17', 'tanggal_checkout' => '2026-11-19', 'jam' => null]);
    ScheduleClosure::create(['tanggal' => '2026-11-20', 'layanan' => 'pet_hotel', 'jenis_hewan' => 'anjing', 'tutup' => true]);

    $response = $this->get(route('admin.jadwal.index', ['tab' => 'pet-hotel', 'week' => '2026-11-16']))
        ->assertOk()
        ->assertSee(e(route('admin.jadwal.index', [
            'tab' => 'pet-hotel',
            'week' => '2026-11-16',
            'modal' => 'slot',
            'tanggal' => '2026-11-18',
            'jenis' => 'kucing',
        ])), false);

    $cells = collect($response->viewData('rows'))->keyBy('kunci')->map(fn (array $row) => collect($row['sel'])->keyBy('tanggal'));

    expect($cells['kucing']['2026-11-16']['terisi'])->toBe(0)
        ->and($cells['kucing']['2026-11-17']['terisi'])->toBe(1)
        ->and($cells['kucing']['2026-11-18'])->toMatchArray(['terisi' => 1, 'sisa' => 17, 'status' => 'tersedia'])
        ->and($cells['kucing']['2026-11-19']['terisi'])->toBe(0)
        ->and($cells['anjing']['2026-11-20'])->toMatchArray(['status' => 'tutup', 'catatan' => 'Ditutup admin']);
});

test('tutup tanggal modal is a compact form with three scope radio cards defaulting to both', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $html = $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'panel' => 'tutup-tanggal']))
        ->assertOk()
        ->assertSee('data-panel="tutup-tanggal"', false)
        ->assertSee('max-w-[520px]', false)
        ->assertSee('Pelanggan tidak bisa memilih tanggal ini')
        ->assertSee('action="'.route('admin.jadwal.closures.dates.store').'"', false)
        ->assertSee('type="date"', false)
        ->assertSeeInOrder([
            'Berlaku untuk',
            'Grooming saja', 'Semua slot jam di tanggal ini ditutup.',
            'Pet Hotel saja', 'Hanya check-in baru yang ditutup. Anabul yang sedang menginap tetap dirawat.',
            'Keduanya', 'Grooming tutup dan tidak ada check-in baru.',
        ])
        ->assertSee('placeholder="Contoh: Libur operasional"', false)
        ->assertSeeInOrder(['Batal', 'Tutup tanggal'])
        ->assertSee('href="'.e(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-16'])).'"', false)
        ->assertDontSee('<script', false)
        ->getContent();

    expect(substr_count($html, 'name="berlaku_untuk"'))->toBe(3)
        ->and($html)->toMatch('/value="both"\s+checked/')
        ->and($html)->not->toMatch('/value="grooming"\s+checked/');
});

test('closing a date stores a full-day closure for the chosen scope and returns to the week', function (string $scope) {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $this->post(route('admin.jadwal.closures.dates.store'), [
        'tanggal' => '2026-11-20',
        'berlaku_untuk' => $scope,
        'alasan' => 'Libur operasional',
        'tab' => 'pet-hotel',
        'week' => '2026-11-16',
    ])->assertRedirect(route('admin.jadwal.index', ['tab' => 'pet-hotel', 'week' => '2026-11-16']))
        ->assertSessionHas('success', 'Tanggal berhasil ditutup.');

    $closure = ScheduleClosure::query()->sole();

    expect($closure->layanan)->toBe($scope)
        ->and($closure->isTutupTanggal())->toBeTrue()
        ->and($closure->kuota)->toBeNull()
        ->and($closure->alasan)->toBe('Libur operasional');
})->with(['grooming', 'pet_hotel', 'both']);

test('closing a date rejects a missing scope, a past date, and an already closed date', function (array $payload, string $errorField) {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));
    ScheduleClosure::create(['tanggal' => '2026-11-21', 'layanan' => 'both', 'tutup' => true]);

    $this->postJson(route('admin.jadwal.closures.dates.store'), $payload + ['tanggal' => '2026-11-20', 'berlaku_untuk' => 'both'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);

    expect(ScheduleClosure::query()->count())->toBe(1);
})->with([
    'missing scope' => [['berlaku_untuk' => ''], 'berlaku_untuk'],
    'unknown scope' => [['berlaku_untuk' => 'spa'], 'berlaku_untuk'],
    'past date' => [['tanggal' => '2026-11-15'], 'tanggal'],
    'already closed' => [['tanggal' => '2026-11-21', 'berlaku_untuk' => 'grooming'], 'tanggal'],
]);

test('tutup tanggal errors are shown inside the modal with the chosen scope and reason kept', function () {
    $html = $this->followingRedirects()
        ->from(route('admin.jadwal.index', ['panel' => 'tutup-tanggal']))
        ->post(route('admin.jadwal.closures.dates.store'), [
            'tanggal' => today()->subDay()->toDateString(),
            'berlaku_untuk' => 'pet_hotel',
            'alasan' => 'Renovasi kandang',
        ])
        ->assertOk()
        ->assertSee('data-panel="tutup-tanggal"', false)
        ->assertSee('Tanggal tidak boleh di masa lalu.')
        ->assertSee('value="Renovasi kandang"', false)
        ->getContent();

    expect($html)->toMatch('/value="pet_hotel"\s+checked/')
        ->and($html)->not->toMatch('/value="both"\s+checked/')
        ->and(ScheduleClosure::query()->count())->toBe(0);
});

test('atur kuota modal shows grooming quota, duration, per-day switches, break, and last reservation', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $html = $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'panel' => 'atur-kuota']))
        ->assertOk()
        ->assertSee('data-panel="atur-kuota"', false)
        ->assertSee('Atur kuota &amp; jam buka', false)
        ->assertSee('Berlaku untuk jadwal ke depan')
        ->assertSee('action="'.route('admin.jadwal.settings.grooming.update').'"', false)
        ->assertSeeInOrder(['Kuota', 'Hewan per jam', 'Sesuaikan dengan jumlah groomer yang bertugas', 'Durasi per slot', 'Lama satu sesi layanan'])
        ->assertSee('<option value="60" selected>60 menit</option>', false)
        ->assertSeeInOrder(['Jam buka', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Jeda istirahat', 'Reservasi terakhir'])
        ->assertSee('name="hari[0][selesai]" value="17:00"', false)
        ->assertSee('name="hari[1][selesai]" value="20:00"', false)
        ->assertSeeInOrder(['Batal', 'Simpan'])
        ->assertDontSee('name="kapasitas_kucing"', false)
        ->assertDontSee('<script', false)
        ->getContent();

    expect(substr_count($html, 'class="peer sr-only"'))->toBe(7);
});

test('atur kapasitas modal shows cage capacity and check-in / check-out times only', function () {
    $this->get(route('admin.jadwal.index', ['tab' => 'pet-hotel', 'panel' => 'atur-kapasitas']))
        ->assertOk()
        ->assertSee('data-panel="atur-kapasitas"', false)
        ->assertSee('Atur kapasitas Pet Hotel')
        ->assertSee('Jumlah kandang = batas maksimal anabul per hari')
        ->assertSee('action="'.route('admin.jadwal.settings.pet-hotel.update').'"', false)
        ->assertSeeInOrder([
            'Kapasitas kandang',
            'Kandang kucing', 'Maksimal kucing yang menginap per malam',
            'Kandang anjing', 'Maksimal anjing yang menginap per malam',
            'Jam check-in &amp; check-out',
            'Check-in mulai',
            'Check-out paling lambat', 'besok',
        ], false)
        ->assertSee('name="kapasitas_kucing"', false)
        ->assertDontSee('name="kuota_grooming_per_jam"', false);
});

test('grooming settings save only grooming fields and return to the week', function () {
    $this->put(route('admin.jadwal.settings.grooming.update'), array_diff_key(
        validScheduleSettingsPayload(['tab' => 'grooming', 'week' => '2026-11-16']),
        array_flip(['kapasitas_kucing', 'kapasitas_anjing', 'checkin_mulai', 'checkout_batas']),
    ))->assertRedirect(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-16']))
        ->assertSessionHas('success');

    $setting = ScheduleSetting::query()->sole();

    expect($setting->kuota_grooming_per_jam)->toBe(6)
        ->and($setting->jam_buka['0']['buka'])->toBeFalse()
        ->and($setting->kapasitas_kucing)->toBe(18);
});

test('pet hotel settings save only capacity and check-in / check-out times', function () {
    $this->put(route('admin.jadwal.settings.pet-hotel.update'), [
        'kapasitas_kucing' => 12,
        'kapasitas_anjing' => 4,
        'checkin_mulai' => '10:00',
        'checkout_batas' => '11:00',
    ])->assertRedirect(route('admin.jadwal.index'));

    $setting = ScheduleSetting::query()->sole();

    expect($setting->kapasitas_kucing)->toBe(12)
        ->and($setting->kapasitas_anjing)->toBe(4)
        ->and(substr($setting->checkout_batas, 0, 5))->toBe('11:00')
        ->and($setting->kuota_grooming_per_jam)->toBe(4);
});

test('split settings forms reject invalid input', function (string $routeName, array $payload, string $errorField) {
    $this->putJson(route($routeName), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errorField);
})->with([
    'grooming missing a day' => ['admin.jadwal.settings.grooming.update', ['hari' => [1 => ['buka' => true, 'mulai' => '09:00', 'selesai' => '17:00']]] + validScheduleSettingsPayload(), 'hari'],
    'grooming quota zero' => ['admin.jadwal.settings.grooming.update', validScheduleSettingsPayload(['kuota_grooming_per_jam' => 0]), 'kuota_grooming_per_jam'],
    'pet hotel negative capacity' => ['admin.jadwal.settings.pet-hotel.update', ['kapasitas_kucing' => -1, 'kapasitas_anjing' => 2, 'checkin_mulai' => '09:00', 'checkout_batas' => '12:00'], 'kapasitas_kucing'],
    'pet hotel missing checkout' => ['admin.jadwal.settings.pet-hotel.update', ['kapasitas_kucing' => 1, 'kapasitas_anjing' => 2, 'checkin_mulai' => '09:00'], 'checkout_batas'],
]);

test('settings form submitted from the modal saves unchecked days and closes the modal', function () {
    $days = [];

    foreach (array_keys(ScheduleSetting::HARI) as $dayOfWeek) {
        $days[$dayOfWeek] = ['buka' => '1', 'mulai' => '09:00', 'selesai' => '20:00'];
    }

    $days[0]['buka'] = '0';

    $this->followingRedirects()
        ->from(route('admin.jadwal.index', ['panel' => 'atur-kuota']))
        ->put(route('admin.jadwal.settings.grooming.update'), validScheduleSettingsPayload([
            'kuota_grooming_per_jam' => '5',
            'durasi_slot_menit' => '60',
            'hari' => $days,
        ]))
        ->assertOk()
        ->assertSee('Pengaturan jadwal berhasil diperbarui.')
        ->assertSee('Kuota default: 5 hewan / jam')
        ->assertDontSee('data-panel=', false);

    expect(ScheduleSetting::query()->sole()->jam_buka['0']['buka'])->toBeFalse();
});

test('slot popover is a compact card that highlights the selected cell and lists its reservations', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $service = Service::create(['name' => 'Mandi Lengkap', 'category' => 'grooming', 'price' => 60000]);
    createJadwalReservation($service, ['kode_booking' => 'GRM-261117-AB12', 'nama_hewan' => 'Momo', 'tanggal' => '2026-11-17', 'jam' => '11:00']);
    createJadwalReservation($service, ['nama_hewan' => 'Kiko', 'tanggal' => '2026-11-17', 'jam' => '11:00', 'status' => Reservation::DIBATALKAN]);
    createJadwalReservation($service, ['nama_hewan' => 'Luna', 'tanggal' => '2026-11-17', 'jam' => '13:00']);

    $html = $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-11-17', 'jam' => '11:00']))
        ->assertOk()
        ->assertSee('data-modal="slot"', false)
        ->assertSee('max-w-sm', false)
        ->assertSee('Selasa, 17 Nov · 11.00')
        ->assertSee('1 dari 4 slot terisi')
        ->assertSee('Kuota jam ini')
        ->assertSee('Minimal 1, sesuai yang sudah terisi')
        ->assertSee('Tutup slot ini')
        ->assertSee('Pelanggan tidak bisa memilih jam ini')
        ->assertSee('action="'.route('admin.jadwal.slot.update').'"', false)
        ->assertSee('Reservasi di jam ini')
        ->assertSee('Momo · Kucing')
        ->assertSee('#GRM-261117-AB12')
        ->assertSee('Mandi Lengkap')
        ->assertSee('Disetujui')
        ->assertDontSee('Kiko')
        ->assertDontSee('Luna')
        ->assertSee('Perubahan langsung tersimpan. Reservasi yang sudah masuk tidak terpengaruh.')
        ->assertSee('form="slot-form"', false)
        ->assertDontSee('<script', false)
        ->getContent();

    $selectedUrl = preg_quote(e(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-11-17', 'jam' => '11:00'])), '/');

    expect($html)->toMatch('/name="kuota"\s+value="4"\s+min="1"/')
        ->and(substr_count($html, 'data-selected="true"'))->toBe(1)
        ->and($html)->toMatch('/href="'.$selectedUrl.'"\s+data-slot-status="tersedia"\s+data-selected="true"/');
});

test('slot popover shows an empty state and a checked switch for a closed slot', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));
    ScheduleClosure::create(['tanggal' => '2026-11-17', 'layanan' => 'grooming', 'jam' => '10:00', 'tutup' => true]);

    $html = $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-11-17', 'jam' => '10:00']))
        ->assertOk()
        ->assertSee('Belum ada reservasi di slot ini')
        ->getContent();

    expect($html)->toMatch('/id="slot-tutup"[^>]*checked/s');
});

test('pet hotel popover uses the cage wording and lists the guests staying that night', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $service = Service::create(['name' => 'Kamar Standar', 'category' => 'pet-hotel', 'price' => 50000]);
    createJadwalReservation($service, ['nama_hewan' => 'Oyen', 'tanggal' => '2026-11-17', 'tanggal_checkout' => '2026-11-19', 'jam' => null]);

    $this->get(route('admin.jadwal.index', ['tab' => 'pet-hotel', 'week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-11-18', 'jenis' => 'kucing']))
        ->assertOk()
        ->assertSee('Rabu, 18 Nov · Kucing')
        ->assertSee('1 dari 18 slot terisi')
        ->assertSee('Kapasitas hari ini')
        ->assertSee('Reservasi di hari ini')
        ->assertSee('Oyen · Kucing')
        ->assertSee('Kamar Standar');
});

test('slot popover on a fully closed date offers to reopen the date instead of editing the slot', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));
    $closure = ScheduleClosure::create(['tanggal' => '2026-11-17', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Libur nasional']);

    $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-11-17', 'jam' => '10:00']))
        ->assertOk()
        ->assertSee('Tanggal ini ditutup penuh (Libur nasional).')
        ->assertSee('action="'.route('admin.jadwal.closures.destroy', $closure).'"', false)
        ->assertDontSee('id="slot-form"', false)
        ->assertDontSee('Perubahan langsung tersimpan.');
});

test('slot popover is not shown for a slot outside the active week', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-12-01', 'jam' => '10:00']))
        ->assertOk()
        ->assertDontSee('data-modal=', false)
        ->assertDontSee('data-selected="true"', false);
});

test('saving a slot stores a replacement quota or closes it and returns to the week', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $this->put(route('admin.jadwal.slot.update'), [
        'tanggal' => '2026-11-17',
        'layanan' => 'grooming',
        'jam' => '10:00',
        'kuota' => '2',
        'tutup' => '0',
        'tab' => 'grooming',
        'week' => '2026-11-16',
    ])->assertRedirect(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-16']))
        ->assertSessionHas('success', 'Slot berhasil diperbarui.');

    expect(ScheduleClosure::query()->sole())->kuota->toBe(2)->tutup->toBeFalse();

    $this->put(route('admin.jadwal.slot.update'), [
        'tanggal' => '2026-11-17',
        'layanan' => 'grooming',
        'jam' => '10:00',
        'kuota' => '2',
        'tutup' => '1',
    ])->assertRedirect(route('admin.jadwal.index'));

    expect(ScheduleClosure::query()->sole())->kuota->toBe(2)->tutup->toBeTrue();
});

test('saving a slot back to the default quota while open removes its override', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));
    ScheduleClosure::create(['tanggal' => '2026-11-18', 'layanan' => 'pet_hotel', 'jenis_hewan' => 'anjing', 'tutup' => true]);

    $this->put(route('admin.jadwal.slot.update'), [
        'tanggal' => '2026-11-18',
        'layanan' => 'pet_hotel',
        'jenis_hewan' => 'anjing',
        'kuota' => '8',
        'tutup' => '0',
    ])->assertRedirect();

    expect(ScheduleClosure::query()->count())->toBe(0);
});

test('saving a slot rejects quotas below the booked count, closed dates, and non-slot times', function (array $payload, string $errorField) {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $service = Service::create(['name' => 'Mandi', 'category' => 'grooming', 'price' => 60000]);
    createJadwalReservation($service, ['tanggal' => '2026-11-17', 'jam' => '10:00']);
    createJadwalReservation($service, ['tanggal' => '2026-11-17', 'jam' => '10:00']);
    ScheduleClosure::create(['tanggal' => '2026-11-19', 'layanan' => 'grooming', 'tutup' => true]);

    $this->putJson(route('admin.jadwal.slot.update'), $payload + [
        'tanggal' => '2026-11-17',
        'layanan' => 'grooming',
        'jam' => '10:00',
        'kuota' => 3,
    ])->assertUnprocessable()->assertJsonValidationErrors($errorField);

    expect(ScheduleClosure::query()->count())->toBe(1);
})->with([
    'below booked' => [['kuota' => 1], 'kuota'],
    'missing quota' => [['kuota' => ''], 'kuota'],
    'past date' => [['tanggal' => '2026-11-15'], 'tanggal'],
    'date closed' => [['tanggal' => '2026-11-19'], 'tanggal'],
    'break time' => [['jam' => '12:00'], 'jam'],
    'grooming without time' => [['jam' => ''], 'jam'],
    'cage type on grooming' => [['jenis_hewan' => 'kucing'], 'jenis_hewan'],
    'pet hotel without cage type' => [['layanan' => 'pet_hotel', 'jam' => ''], 'jenis_hewan'],
]);

test('slot popover errors keep the popover open', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));
    $popoverUrl = route('admin.jadwal.index', ['week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-11-17', 'jam' => '10:00']);

    $this->followingRedirects()
        ->from($popoverUrl)
        ->put(route('admin.jadwal.slot.update'), ['tanggal' => '2026-11-17', 'layanan' => 'grooming', 'jam' => '10:00', 'kuota' => '-1'])
        ->assertOk()
        ->assertSee('data-modal="slot"', false)
        ->assertSee('Kuota tidak boleh negatif.');
});

/**
 * @return array<string, array{0: string, 1: Closure(): string}>
 */
function adminJadwalRoutes(): array
{
    return [
        'index' => ['get', fn () => route('admin.jadwal.index')],
        'update settings' => ['put', fn () => route('admin.jadwal.settings.update')],
        'update grooming settings' => ['put', fn () => route('admin.jadwal.settings.grooming.update')],
        'update pet hotel settings' => ['put', fn () => route('admin.jadwal.settings.pet-hotel.update')],
        'update slot' => ['put', fn () => route('admin.jadwal.slot.update')],
        'close a date' => ['post', fn () => route('admin.jadwal.closures.dates.store')],
        'store closure' => ['post', fn () => route('admin.jadwal.closures.store')],
        'update closure' => ['put', fn () => route('admin.jadwal.closures.update', ScheduleClosure::create(['tanggal' => today()->addDay(), 'layanan' => 'grooming', 'tutup' => true]))],
        'destroy closure' => ['delete', fn () => route('admin.jadwal.closures.destroy', ScheduleClosure::create(['tanggal' => today()->addDay(), 'layanan' => 'grooming', 'tutup' => true]))],
    ];
}

test('guests are redirected to login from every jadwal route', function (string $method, Closure $url) {
    $this->app['auth']->forgetGuards();

    $this->{$method}($url())->assertRedirect(route('login'));
})->with(adminJadwalRoutes());

test('customers are forbidden from every jadwal route', function (string $method, Closure $url) {
    $this->actingAs(User::factory()->create(['role' => 'user']));

    $this->{$method}($url())->assertForbidden();
})->with(adminJadwalRoutes());

test('jadwal changes are not saved for guests or customers', function () {
    $this->app['auth']->forgetGuards();
    $this->put(route('admin.jadwal.settings.update'), validScheduleSettingsPayload());
    $this->post(route('admin.jadwal.closures.store'), ['tanggal' => today()->addDay()->toDateString(), 'layanan' => 'both']);

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->put(route('admin.jadwal.settings.update'), validScheduleSettingsPayload());

    expect(ScheduleSetting::query()->value('kuota_grooming_per_jam'))->not->toBe(6)
        ->and(ScheduleClosure::query()->count())->toBe(0);
});

test('admin sees the jadwal menu linked and active in the sidebar', function () {
    $html = $this->get(route('admin.jadwal.index'))->assertOk()->getContent();

    expect($html)->toMatch('/href="'.preg_quote(route('admin.jadwal.index'), '/').'"\s+data-state="active"/')
        ->and($html)->toMatch('/href="'.preg_quote(route('admin.pelanggan.index'), '/').'"\s+data-state="default"/');
});

// --- Panel samping non-JS & sinkronisasi ke Buat Reservasi pelanggan -------------

test('tutup tanggal and atur kuota open as script-free slide-over panels that close back to the same week', function (string $tab, string $panel, string $title) {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));
    $pageQuery = ['tab' => $tab, 'week' => '2026-11-23'];
    $closeUrl = preg_quote(e(route('admin.jadwal.index', $pageQuery)), '/');

    $html = $this->get(route('admin.jadwal.index', $pageQuery + ['panel' => $panel]))
        ->assertOk()
        ->assertSee('data-panel="'.$panel.'"', false)
        ->assertSee($title)
        ->assertDontSee('data-modal=', false)
        ->getContent();

    expect($html)
        ->toContain('class="fixed inset-0 z-50 flex justify-end bg-bg-inverse/40"')
        ->toMatch('/<a href="'.$closeUrl.'" aria-label="Tutup panel" class="flex-1"/')
        ->toMatch('/<a href="'.$closeUrl.'" aria-label="Tutup" class="grid size-8/')
        ->toMatch('/href="'.$closeUrl.'"[^>]*>\s*<span[^>]*>Batal/')
        ->toContain('<input type="hidden" name="week" value="2026-11-23">')
        ->not->toContain('<script')
        ->not->toMatch('/\son(click|change|submit)=/i');
})->with([
    'tutup tanggal' => ['grooming', 'tutup-tanggal', 'Tutup tanggal'],
    'atur kuota' => ['grooming', 'atur-kuota', 'Atur kuota & jam buka'],
    'atur kapasitas' => ['pet-hotel', 'atur-kapasitas', 'Atur kapasitas Pet Hotel'],
]);

test('the old modal query no longer opens the settings panels', function () {
    $this->get(route('admin.jadwal.index', ['modal' => 'atur-kuota']))
        ->assertOk()
        ->assertDontSee('data-panel=', false)
        ->assertDontSee('data-modal=', false);
});

test('a date closed from the panel blocks that date on the customer booking page', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $this->post(route('admin.jadwal.closures.dates.store'), [
        'tanggal' => '2026-11-18',
        'berlaku_untuk' => 'grooming',
        'alasan' => 'Libur operasional',
        'tab' => 'grooming',
        'week' => '2026-11-16',
    ])->assertSessionHasNoErrors();

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get(route('grooming.create', ['tanggal' => '2026-11-18']))
        ->assertOk()
        ->assertViewHas('isClosed', true)
        ->assertViewHas('closedReason', 'Libur operasional')
        ->assertViewHas('slots', fn (array $slots) => collect($slots)->every(fn (array $slot) => ! $slot['tersedia']));
});

test('quota, break, and last-slot changes from the panel reshape the customer slots', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(7, 0));
    $days = [];

    foreach (array_keys(ScheduleSetting::HARI) as $dayOfWeek) {
        $days[$dayOfWeek] = ['buka' => '1', 'mulai' => '09:00', 'selesai' => '20:00'];
    }

    $this->put(route('admin.jadwal.settings.grooming.update'), validScheduleSettingsPayload([
        'kuota_grooming_per_jam' => '2',
        'durasi_slot_menit' => '60',
        'hari' => $days,
        'istirahat_mulai' => '12:00',
        'istirahat_selesai' => '13:00',
        'last_slot_weekday' => '18:00',
        'last_slot_sunday' => '15:00',
    ]))->assertSessionHasNoErrors();

    Reservation::factory()->create(['tanggal' => '2026-11-17', 'jam' => '10:00', 'status' => Reservation::DISETUJUI]);
    Reservation::factory()->menungguPembayaran()->create(['tanggal' => '2026-11-17', 'jam' => '10:00']);
    Reservation::factory()->create(['tanggal' => '2026-11-17', 'jam' => '11:00', 'status' => Reservation::DIBATALKAN]);

    $customer = User::factory()->create(['role' => 'user']);
    $slotsOn = fn (string $date) => collect($this->actingAs($customer)->get(route('grooming.create', ['tanggal' => $date]))->viewData('slots'))->keyBy('jam');

    $tuesday = $slotsOn('2026-11-17');
    expect($tuesday->keys()->all())->not->toContain('12:00')
        ->and($tuesday->keys()->last())->toBe('18:00')
        ->and($tuesday['09:00']['kuota'])->toBe(2)
        ->and($tuesday['10:00']['sisa'])->toBe(0)
        ->and($tuesday['10:00']['tersedia'])->toBeFalse()
        ->and($tuesday['11:00']['sisa'])->toBe(2);

    expect($slotsOn('2026-11-22')->keys()->last())->toBe('15:00');
});
