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

test('schedule page renders the header actions, tabs, and week navigation without any javascript', function () {
    $this->travelTo(now()->setDate(2026, 11, 18)->setTime(8, 0));

    $week = ['tab' => 'grooming', 'week' => '2026-11-16'];

    $this->get(route('admin.jadwal.index'))
        ->assertOk()
        ->assertViewIs('admin.jadwal.index')
        ->assertSee('Jadwal &amp; Kuota', false)
        ->assertSee('Atur slot per jam dan tutup tanggal libur')
        ->assertSeeInOrder(['Tutup tanggal', 'Atur Kuota'])
        ->assertSee(e(route('admin.jadwal.index', $week + ['modal' => 'tutup-tanggal'])), false)
        ->assertSee(e(route('admin.jadwal.index', $week + ['modal' => 'atur-kuota'])), false)
        ->assertSeeInOrder(['Grooming', 'per jam', 'Pet Hotel', 'per hari'])
        ->assertSee('16 – 22 November 2026')
        ->assertSee(e(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-09'])), false)
        ->assertSee(e(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-23'])), false)
        ->assertSee('Kuota default: 4 hewan / jam')
        ->assertSeeInOrder(['SEN', '16', 'SEL', '17', 'MIN', '22'])
        ->assertSee('Klik slot untuk ubah kuota atau menutupnya.')
        ->assertDontSee('data-modal=', false)
        ->assertDontSee('<script', false)
        ->assertDontSee('onclick', false);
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
        ->assertSee('data-slot-status="tutup"', false)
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
        ->assertSee('Kuota default: 26 hewan / hari')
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

test('atur kuota modal shows the settings form with a link that closes it', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $this->get(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-16', 'modal' => 'atur-kuota']))
        ->assertOk()
        ->assertSee('data-modal="atur-kuota"', false)
        ->assertSee('action="'.route('admin.jadwal.settings.update').'"', false)
        ->assertSee('name="hari[0][mulai]"', false)
        ->assertSee('name="kapasitas_kucing"', false)
        ->assertSee('href="'.e(route('admin.jadwal.index', ['tab' => 'grooming', 'week' => '2026-11-16'])).'"', false)
        ->assertDontSee('<script', false);
});

test('tutup tanggal modal shows the closure form and active closures with reopen buttons', function () {
    ScheduleClosure::create([
        'tanggal' => today()->addDay(),
        'layanan' => 'grooming',
        'jam' => '13:00',
        'tutup' => true,
        'alasan' => 'Groomer izin',
    ]);

    $this->get(route('admin.jadwal.index', ['modal' => 'tutup-tanggal']))
        ->assertOk()
        ->assertSee('data-modal="tutup-tanggal"', false)
        ->assertSee('action="'.route('admin.jadwal.closures.store').'"', false)
        ->assertSee('Groomer izin')
        ->assertSee('Jam 13.00')
        ->assertSee('Buka kembali')
        ->assertSee('action="'.route('admin.jadwal.closures.destroy', ScheduleClosure::query()->value('id')).'"', false);
});

test('edit query parameter shows an inline edit form only for an existing closure', function () {
    $closure = ScheduleClosure::create([
        'tanggal' => today()->addDay(),
        'layanan' => 'grooming',
        'jam' => '10:00',
        'tutup' => false,
        'kuota' => 2,
    ]);

    $this->get(route('admin.jadwal.index', ['modal' => 'tutup-tanggal', 'edit' => $closure->id]))
        ->assertOk()
        ->assertSee('data-closure-form="edit-'.$closure->id.'"', false)
        ->assertSee('action="'.route('admin.jadwal.closures.update', $closure).'"', false)
        ->assertSee('Simpan perubahan');

    $this->get(route('admin.jadwal.index', ['modal' => 'tutup-tanggal', 'edit' => 999]))
        ->assertOk()
        ->assertSee('data-closure-form="create"', false)
        ->assertDontSee('data-closure-form="edit-', false);
});

test('slot modal offers a replacement quota and closing for a slot without overrides', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-11-17', 'jam' => '10:00']))
        ->assertOk()
        ->assertSee('data-modal="slot"', false)
        ->assertSee('Grooming · Jam 10.00')
        ->assertSee('Kuota pengganti')
        ->assertSee('data-closure-form="slot-kuota"', false)
        ->assertSee('data-closure-form="slot-tutup"', false)
        ->assertSee('action="'.route('admin.jadwal.closures.store').'"', false)
        ->assertDontSee('Buka kembali slot');
});

test('slot modal for a closed slot offers to reopen it', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));
    $closure = ScheduleClosure::create(['tanggal' => '2026-11-17', 'layanan' => 'grooming', 'jam' => '10:00', 'tutup' => true]);

    $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-11-17', 'jam' => '10:00']))
        ->assertOk()
        ->assertSee('Buka kembali slot')
        ->assertSee('action="'.route('admin.jadwal.closures.update', $closure).'"', false)
        ->assertSee('action="'.route('admin.jadwal.closures.destroy', $closure).'"', false)
        ->assertDontSee('data-closure-form="slot-tutup"', false);
});

test('slot modal is not shown for a slot outside the active week', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $this->get(route('admin.jadwal.index', ['week' => '2026-11-16', 'modal' => 'slot', 'tanggal' => '2026-12-01', 'jam' => '10:00']))
        ->assertOk()
        ->assertDontSee('data-modal=', false);
});

test('submitting a slot form saves the override and returns to the same tab and week', function () {
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(8, 0));

    $this->post(route('admin.jadwal.closures.store'), [
        'closure_form' => 'slot-kuota',
        'tanggal' => '2026-11-20',
        'layanan' => 'pet_hotel',
        'jam' => '',
        'jenis_hewan' => 'kucing',
        'tutup' => '0',
        'kuota' => '5',
        'tab' => 'pet-hotel',
        'week' => '2026-11-16',
    ])->assertRedirect(route('admin.jadwal.index', ['tab' => 'pet-hotel', 'week' => '2026-11-16']));

    expect(ScheduleClosure::query()->sole())->kuota->toBe(5)->jenis_hewan->toBe('kucing');

    $rows = $this->get(route('admin.jadwal.index', ['tab' => 'pet-hotel', 'week' => '2026-11-16']))->viewData('rows');

    expect($rows[0]['sel'][4])->toMatchArray(['kapasitas' => 5, 'sisa' => 5]);
});

test('tutup tanggal modal lists active reservations affected by a closure', function () {
    $service = Service::create(['name' => 'Mandi', 'category' => 'grooming', 'price' => 60000]);
    $tomorrow = today()->addDay();

    createJadwalReservation($service, ['nama_hewan' => 'Momo', 'tanggal' => $tomorrow, 'status' => Reservation::MENUNGGU_PEMBAYARAN]);
    createJadwalReservation($service, ['nama_hewan' => 'Kiko', 'tanggal' => $tomorrow, 'status' => Reservation::DIBATALKAN]);
    ScheduleClosure::create(['tanggal' => $tomorrow, 'layanan' => 'both', 'tutup' => true]);

    $this->get(route('admin.jadwal.index', ['modal' => 'tutup-tanggal']))
        ->assertOk()
        ->assertSee('1 reservasi aktif terdampak')
        ->assertSee('Momo')
        ->assertSee('Menunggu Pembayaran')
        ->assertDontSee('Kiko');
});

test('settings form submitted from the page saves unchecked days and shows a success message', function () {
    $days = [];

    foreach (array_keys(ScheduleSetting::HARI) as $dayOfWeek) {
        $days[$dayOfWeek] = ['buka' => '1', 'mulai' => '09:00', 'selesai' => '20:00'];
    }

    $days[0]['buka'] = '0';

    $this->followingRedirects()
        ->from(route('admin.jadwal.index', ['modal' => 'atur-kuota']))
        ->put(route('admin.jadwal.settings.update'), validScheduleSettingsPayload([
            'kuota_grooming_per_jam' => '5',
            'durasi_slot_menit' => '60',
            'hari' => $days,
            'kapasitas_kucing' => '15',
        ]))
        ->assertOk()
        ->assertSee('Pengaturan jadwal berhasil diperbarui.')
        ->assertSee('Kuota default: 5 hewan / jam')
        ->assertDontSee('data-modal=', false);

    expect(ScheduleSetting::query()->sole()->jam_buka['0']['buka'])->toBeFalse();
});

test('closure form errors are shown inside the modal with the submitted values kept', function () {
    $this->followingRedirects()
        ->from(route('admin.jadwal.index', ['modal' => 'tutup-tanggal']))
        ->post(route('admin.jadwal.closures.store'), [
            'closure_form' => 'create',
            'tanggal' => today()->addDay()->toDateString(),
            'layanan' => 'grooming',
            'jam' => '14:00',
            'tutup' => '0',
            'kuota' => '',
            'alasan' => 'Setengah hari',
        ])
        ->assertOk()
        ->assertSee('data-modal="tutup-tanggal"', false)
        ->assertSee('Isi kuota bila slot tidak ditutup.')
        ->assertSee('value="Setengah hari"', false);

    expect(ScheduleClosure::query()->count())->toBe(0);
});

test('closure form submitted from the page creates a closure and lists it', function () {
    $this->followingRedirects()
        ->from(route('admin.jadwal.index', ['modal' => 'tutup-tanggal']))
        ->post(route('admin.jadwal.closures.store'), [
            'closure_form' => 'create',
            'tanggal' => today()->addDays(2)->toDateString(),
            'layanan' => 'pet_hotel',
            'jam' => '',
            'jenis_hewan' => 'anjing',
            'tutup' => '1',
            'kuota' => '',
            'alasan' => 'Kandang disterilkan',
        ])
        ->assertOk()
        ->assertSee('Penutupan jadwal berhasil ditambahkan.');

    $this->get(route('admin.jadwal.index', ['modal' => 'tutup-tanggal']))
        ->assertSee('Kandang anjing')
        ->assertSee('Kandang disterilkan');
});

/**
 * @return array<string, array{0: string, 1: Closure(): string}>
 */
function adminJadwalRoutes(): array
{
    return [
        'index' => ['get', fn () => route('admin.jadwal.index')],
        'update settings' => ['put', fn () => route('admin.jadwal.settings.update')],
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
