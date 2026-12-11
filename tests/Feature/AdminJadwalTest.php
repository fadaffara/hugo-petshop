<?php

use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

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
