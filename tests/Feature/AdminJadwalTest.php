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

test('schedule page renders settings, closures, and forms without any javascript', function () {
    ScheduleClosure::create([
        'tanggal' => today()->addDay(),
        'layanan' => 'grooming',
        'jam' => '13:00',
        'tutup' => true,
        'alasan' => 'Groomer izin',
    ]);

    $response = $this->get(route('admin.jadwal.index'));

    $response->assertOk()
        ->assertViewIs('admin.jadwal.index')
        ->assertSee('Jadwal &amp; Kuota', false)
        ->assertSee('Kuota grooming per jam')
        ->assertSee('Groomer izin')
        ->assertSee('Jam 13.00')
        ->assertSee('action="'.route('admin.jadwal.settings.update').'"', false)
        ->assertSee('action="'.route('admin.jadwal.closures.store').'"', false)
        ->assertSee('name="hari[0][mulai]"', false)
        ->assertSee(route('admin.jadwal.index', ['edit' => ScheduleClosure::query()->value('id')]), false)
        ->assertDontSee('<script', false)
        ->assertDontSee('onclick', false);
});

test('edit query parameter shows an inline edit form only for an existing closure', function () {
    $closure = ScheduleClosure::create([
        'tanggal' => today()->addDay(),
        'layanan' => 'grooming',
        'jam' => '10:00',
        'tutup' => false,
        'kuota' => 2,
    ]);

    $this->get(route('admin.jadwal.index', ['edit' => $closure->id]))
        ->assertOk()
        ->assertSee('data-closure-form="edit-'.$closure->id.'"', false)
        ->assertSee('action="'.route('admin.jadwal.closures.update', $closure).'"', false)
        ->assertSee('Simpan perubahan');

    $this->get(route('admin.jadwal.index', ['edit' => 999]))
        ->assertOk()
        ->assertDontSee('data-closure-form="edit-', false);
});

test('schedule page lists active reservations affected by a closure', function () {
    $service = Service::create(['name' => 'Mandi', 'category' => 'grooming', 'price' => 60000]);
    $tomorrow = today()->addDay();

    $reservation = fn (string $petName, string $status) => Reservation::create([
        'service_id' => $service->id,
        'nama_pemilik' => 'Rina',
        'no_hp_pemilik' => '081234567890',
        'nama_hewan' => $petName,
        'jenis_hewan' => 'kucing',
        'berat_kg' => 3.5,
        'tanggal' => $tomorrow,
        'jam' => '10:00',
        'harga_satuan' => 60000,
        'total_biaya' => 60000,
        'dp_persen' => 50,
        'nominal_dp' => 30000,
        'sisa_bayar' => 30000,
        'status' => $status,
    ]);

    $reservation('Momo', Reservation::MENUNGGU_PEMBAYARAN);
    $reservation('Kiko', Reservation::DIBATALKAN);
    ScheduleClosure::create(['tanggal' => $tomorrow, 'layanan' => 'both', 'tutup' => true]);

    $this->get(route('admin.jadwal.index'))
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
        ->from(route('admin.jadwal.index'))
        ->put(route('admin.jadwal.settings.update'), validScheduleSettingsPayload([
            'kuota_grooming_per_jam' => '5',
            'durasi_slot_menit' => '60',
            'hari' => $days,
            'kapasitas_kucing' => '15',
        ]))
        ->assertOk()
        ->assertSee('Pengaturan jadwal berhasil diperbarui.')
        ->assertSee('5 anabul');

    expect(ScheduleSetting::query()->sole()->jam_buka['0']['buka'])->toBeFalse();
});

test('closure form errors are shown on the page with the submitted values kept', function () {
    $this->followingRedirects()
        ->from(route('admin.jadwal.index'))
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
        ->assertSee('Isi kuota bila slot tidak ditutup.')
        ->assertSee('value="Setengah hari"', false);

    expect(ScheduleClosure::query()->count())->toBe(0);
});

test('closure form submitted from the page creates a closure and lists it', function () {
    $this->followingRedirects()
        ->from(route('admin.jadwal.index'))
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
        ->assertSee('Penutupan jadwal berhasil ditambahkan.')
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
