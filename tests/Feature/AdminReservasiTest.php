<?php

use App\Models\HealthReport;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Senin pagi, sebelum toko buka.
    $this->travelTo(Carbon::parse('2026-12-14 07:00:00'));
});

function reservasiAdmin(): User
{
    return User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Julio']);
}

function manualPetHotelService(): Service
{
    return Service::create([
        'name' => 'Pet Hotel',
        'category' => 'pet-hotel',
        'price' => 40000,
        'dp_amount' => 25000,
        'price_cat' => 45000,
        'price_dog_small' => 40000,
        'price_dog_medium' => 60000,
        'price_dog_large' => 80000,
    ]);
}

/**
 * @return array<string, mixed>
 */
function manualReservationPayload(array $overrides = []): array
{
    return array_replace([
        'sumber' => 'telepon',
        'nama_pemilik' => 'Rina Ipsum',
        'no_hp_pemilik' => '081234567890',
        'email_pemilik' => 'rina@example.com',
        'nama_hewan' => 'Momo',
        'jenis_hewan' => 'kucing',
        'jenis_kelamin' => 'jantan',
        'ras' => 'Domestik',
        'umur' => '2 tahun',
        'berat_kg' => '3.8',
        'kondisi_sehat' => '1',
        'vaksin_valid' => '1',
        'ada_kutu' => '0',
        'galak_agresif' => '0',
        'catatan_pemilik' => 'Takut hair dryer',
        'pembayaran' => 'tunai',
    ], $overrides);
}

test('admin records a paid walk-in grooming reservation that is approved immediately', function () {
    $service = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000, 'dp_amount' => 30000]);

    $response = $this->actingAs(reservasiAdmin())->post(route('admin.reservasi.store'), manualReservationPayload([
        'jenis_layanan' => Reservation::LAYANAN_GROOMING,
        'service_id' => $service->id,
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
    ]));

    $reservation = Reservation::query()->sole();

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.reservasi.index', ['detail' => $reservation->id]));

    expect($reservation->kode_booking)->toMatch('/^GRM-261215-[A-Z0-9]{4}$/')
        ->and($reservation->sumber)->toBe('telepon')
        ->and($reservation->user_id)->toBeNull()
        ->and($reservation->nama_pemilik)->toBe('Rina Ipsum')
        ->and($reservation->email_pemilik)->toBe('rina@example.com')
        ->and($reservation->nama_hewan)->toBe('Momo')
        ->and(substr((string) $reservation->jam, 0, 5))->toBe('10:00')
        ->and($reservation->total_biaya)->toBe(80000)
        ->and($reservation->nominal_dp)->toBe(30000)
        ->and($reservation->sisa_bayar)->toBe(50000)
        ->and($reservation->metode_bayar)->toBe('tunai')
        ->and($reservation->status)->toBe(Reservation::DISETUJUI)
        ->and($reservation->disetujui_oleh)->toBe('Julio')
        ->and($reservation->batas_bayar_at)->toBeNull()
        ->and($reservation->perlu_pertimbangan)->toBeFalse();
});

test('an unpaid manual reservation waits for payment until the deposit deadline', function () {
    Setting::current()->update(['dp_deadline' => '2 jam setelah reservasi']);
    $service = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000, 'dp_amount' => 30000]);

    $this->actingAs(reservasiAdmin())->post(route('admin.reservasi.store'), manualReservationPayload([
        'jenis_layanan' => Reservation::LAYANAN_GROOMING,
        'service_id' => $service->id,
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
        'pembayaran' => 'belum',
        'ada_kutu' => '1',
    ]))->assertSessionHasNoErrors();

    $reservation = Reservation::query()->sole();

    expect($reservation->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->and($reservation->metode_bayar)->toBeNull()
        ->and($reservation->disetujui_at)->toBeNull()
        ->and($reservation->batas_bayar_at->equalTo(now()->addHours(2)))->toBeTrue()
        ->and($reservation->perlu_pertimbangan)->toBeTrue();
});

test('a full grooming slot cannot be booked manually', function () {
    ScheduleSetting::current()->update(['kuota_grooming_per_jam' => 1]);
    $service = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000, 'dp_amount' => 30000]);
    $payload = manualReservationPayload([
        'jenis_layanan' => Reservation::LAYANAN_GROOMING,
        'service_id' => $service->id,
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
    ]);

    $this->actingAs(reservasiAdmin())->post(route('admin.reservasi.store'), $payload)->assertSessionHasNoErrors();
    $this->post(route('admin.reservasi.store'), $payload)
        ->assertSessionHasErrors(['jam' => 'Jam 10.00 sudah penuh. Pilih jam lain.']);

    expect(Reservation::count())->toBe(1);
});

test('pet hotel price follows the size matrix for the pet weight', function (string $species, string $weight, string $expectedSize, int $expectedRate) {
    manualPetHotelService();

    $this->actingAs(reservasiAdmin())->post(route('admin.reservasi.store'), manualReservationPayload([
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'jenis_hewan' => $species,
        'berat_kg' => $weight,
        'tanggal' => '2026-12-15',
        'tanggal_checkout' => '2026-12-17',
        'jam_checkout' => '12:00',
    ]))->assertSessionHasNoErrors();

    $reservation = Reservation::query()->sole();

    expect($reservation->ukuran)->toBe($expectedSize)
        ->and($reservation->harga_satuan)->toBe($expectedRate)
        ->and($reservation->jumlah_hari)->toBe(2)
        ->and($reservation->total_biaya)->toBe($expectedRate * 2)
        ->and($reservation->nominal_dp)->toBe(25000);
})->with([
    'cat' => ['kucing', '6', 'kucing', 45000],
    'small dog' => ['anjing', '3.9', 'small', 40000],
    'medium dog at 4 kg' => ['anjing', '4', 'medium', 60000],
    'medium dog at 10 kg' => ['anjing', '10', 'medium', 60000],
    'large dog' => ['anjing', '10.5', 'large', 80000],
]);

test('checking out after the limit adds one night at the pet size rate', function () {
    manualPetHotelService();

    $this->actingAs(reservasiAdmin())->post(route('admin.reservasi.store'), manualReservationPayload([
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'jenis_hewan' => 'anjing',
        'berat_kg' => '12',
        'tanggal' => '2026-12-15',
        'tanggal_checkout' => '2026-12-17',
        'jam_checkout' => '15:00',
    ]))->assertSessionHasNoErrors();

    $reservation = Reservation::query()->sole();

    expect($reservation->kode_booking)->toMatch('/^HTL-261215-[A-Z0-9]{4}$/')
        ->and($reservation->jumlah_hari)->toBe(2)
        ->and($reservation->total_biaya)->toBe(240000)
        ->and(substr((string) $reservation->jam_checkout, 0, 5))->toBe('15:00');
});

test('pet hotel is rejected when the cage is full on one of the nights', function () {
    $service = manualPetHotelService();
    ScheduleSetting::current()->update(['kapasitas_anjing' => 1]);
    Reservation::create([
        'service_id' => $service->id,
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'nama_pemilik' => 'Ilham',
        'no_hp_pemilik' => '081200000000',
        'nama_hewan' => 'Bruno',
        'jenis_hewan' => 'anjing',
        'berat_kg' => 12,
        'tanggal' => '2026-12-16',
        'tanggal_checkout' => '2026-12-17',
        'harga_satuan' => 80000,
        'total_biaya' => 80000,
        'dp_persen' => 31,
        'nominal_dp' => 25000,
        'sisa_bayar' => 55000,
        'status' => Reservation::DISETUJUI,
    ]);

    $this->actingAs(reservasiAdmin())->post(route('admin.reservasi.store'), manualReservationPayload([
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'jenis_hewan' => 'anjing',
        'berat_kg' => '8',
        'tanggal' => '2026-12-15',
        'tanggal_checkout' => '2026-12-17',
        'jam_checkout' => '12:00',
    ]))->assertSessionHasErrors(['tanggal' => 'Kandang anjing penuh pada malam 16 Des. Pilih tanggal lain.']);

    expect(Reservation::count())->toBe(1);
});

test('manual reservation requires customer, pet, screening, schedule, and payment', function () {
    $this->actingAs(reservasiAdmin())
        ->post(route('admin.reservasi.store'), ['jenis_layanan' => Reservation::LAYANAN_GROOMING])
        ->assertSessionHasErrors([
            'nama_pemilik' => 'Isi nama pelanggan.',
            'no_hp_pemilik' => 'Isi nomor HP pelanggan.',
            'nama_hewan' => 'Isi nama hewan.',
            'berat_kg' => 'Isi berat hewan.',
            'kondisi_sehat',
            'service_id' => 'Pilih paket grooming.',
            'tanggal' => 'Pilih tanggal grooming.',
            'jam' => 'Pilih jam grooming.',
            'pembayaran' => 'Pilih status pembayaran DP.',
        ]);

    expect(Reservation::count())->toBe(0);
});

test('pet hotel check-out must be after check-in', function () {
    manualPetHotelService();

    $this->actingAs(reservasiAdmin())->post(route('admin.reservasi.store'), manualReservationPayload([
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'tanggal' => '2026-12-15',
        'tanggal_checkout' => '2026-12-15',
        'jam_checkout' => '12:00',
    ]))->assertSessionHasErrors(['tanggal_checkout' => 'Tanggal check-out harus setelah check-in.']);
});

test('customers cannot record manual reservations', function () {
    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->post(route('admin.reservasi.store'), manualReservationPayload())
        ->assertForbidden();

    expect(Reservation::count())->toBe(0);
});

test('the add reservation form shows the pet hotel size matrix without a calculate button', function () {
    manualPetHotelService();

    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['modal' => 'tambah', 'layanan' => Reservation::LAYANAN_PET_HOTEL]))
        ->assertOk()
        ->assertSeeInOrder(['Anjing Small (&lt; 4 kg)', 'Rp 40.000 / malam', 'Anjing Medium (4–10 kg)', 'Rp 60.000 / malam', 'Anjing Large (&gt; 10 kg)', 'Rp 80.000 / malam', 'Kucing', 'Rp 45.000 / malam'], false)
        ->assertDontSee('Hitung tarif')
        ->assertDontSee('Pelanggan terdaftar');
});

function storedReservation(Service $service, string $date, string $status, array $overrides = []): Reservation
{
    return Reservation::create(array_replace([
        'service_id' => $service->id,
        'jenis_layanan' => $service->category === 'pet-hotel' ? Reservation::LAYANAN_PET_HOTEL : Reservation::LAYANAN_GROOMING,
        'nama_pemilik' => 'Sari',
        'no_hp_pemilik' => '081200000000',
        'nama_hewan' => 'Kiko',
        'jenis_hewan' => 'kucing',
        'berat_kg' => 3,
        'tanggal' => $date,
        'harga_satuan' => 80000,
        'total_biaya' => 80000,
        'dp_persen' => 38,
        'nominal_dp' => 30000,
        'sisa_bayar' => 50000,
        'status' => $status,
    ], $overrides));
}

test('rekap modal defaults to this month and counts reservations per chosen category', function () {
    $grooming = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000]);
    $hotel = manualPetHotelService();
    storedReservation($grooming, '2026-12-02', Reservation::DISETUJUI);
    storedReservation($grooming, '2026-12-20', Reservation::SELESAI);
    storedReservation($hotel, '2026-12-15', Reservation::DISETUJUI);
    storedReservation($grooming, '2026-11-30', Reservation::DISETUJUI);

    $this->actingAs(reservasiAdmin());

    $this->get(route('admin.reservasi.index', ['modal' => 'rekap']))
        ->assertOk()
        ->assertViewHas('rekap', fn (array $rekap) => $rekap['date_from'] === '2026-12-01' && $rekap['date_to'] === '2026-12-31')
        ->assertSee('3 reservasi akan diexport');

    $this->get(route('admin.reservasi.index', ['modal' => 'rekap', 'rekap_dari' => '2026-12-01', 'rekap_sampai' => '2026-12-31', 'kategori' => ['pet_hotel']]))
        ->assertSee('1 reservasi akan diexport');

    $this->get(route('admin.reservasi.index', ['modal' => 'rekap', 'rentang' => 'hari_ini']))
        ->assertSee('0 reservasi akan diexport');
});

test('rekap panel recounts through a plain form submit and keeps the list filters', function () {
    storedReservation(Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000]), '2026-12-02', Reservation::DISETUJUI);
    storedReservation(manualPetHotelService(), '2026-12-15', Reservation::DISETUJUI);

    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', [
            'modal' => 'rekap',
            'q' => 'Milo',
            'rekap_dari' => '2026-12-01',
            'rekap_sampai' => '2026-12-31',
            'kategori' => ['', 'pet_hotel'],
        ]))
        ->assertOk()
        ->assertSee('1 reservasi akan diexport')
        ->assertSee('Perbarui jumlah')
        ->assertSee('<input type="hidden" name="q" value="Milo">', false)
        ->assertDontSee('<noscript>', false);
});

test('rekap download buttons submit the panel to the export route', function () {
    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['modal' => 'rekap']))
        ->assertOk()
        ->assertSee('formaction="'.route('admin.rekap.export').'"', false)
        ->assertSee('Unduh .pdf')
        ->assertSee('Unduh .xlsx');
});

test('reservation detail shows health report actions for approved and finished reservations', function (string $status, array $expectedButtons) {
    $reservation = storedReservation(
        Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000]),
        '2026-12-14',
        $status,
    );

    $response = $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['detail' => $reservation->id]))
        ->assertOk();

    foreach ($expectedButtons as $button) {
        $response->assertSee($button, false);
    }
})->with([
    'approved' => [Reservation::DISETUJUI, ['Tandai selesai &amp; isi report']],
    'finished' => [Reservation::SELESAI, ['Unduh card', 'Isi report']],
]);

test('finished reservation detail links to its health report only after the report is filled in', function () {
    // Rapor lain lebih dulu dibuat agar id rapor berbeda dari id reservasi.
    HealthReport::factory()->create();
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::SELESAI);
    $detailUrl = route('admin.reservasi.index', ['detail' => $reservation->id]);

    $this->actingAs(reservasiAdmin())
        ->get($detailUrl)
        ->assertOk()
        ->assertSee(route('admin.health-report.index', ['modal' => 'isi', 'reservation_id' => $reservation->id]))
        ->assertDontSee('Lihat card');

    HealthReport::factory()->create();
    $report = HealthReport::factory()->create(['reservation_id' => $reservation->id]);

    expect($report->id)->not->toBe($reservation->id);

    $this->get($detailUrl)
        ->assertOk()
        ->assertSee('href="'.route('admin.health-report.show', $report).'"', false)
        ->assertDontSee('Isi report');
});

function groomingPackage(): Service
{
    return Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000, 'dp_amount' => 30000]);
}

test('admin approves a deposit that is waiting for verification', function () {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_VERIFIKASI, [
        'bukti_path' => 'storage/bukti-dp/a.jpg',
        'bukti_uploaded_at' => now(),
        'batas_bayar_at' => now()->addHour(),
    ]);

    $this->actingAs(reservasiAdmin())
        ->patch(route('admin.reservasi.setujui', $reservation))
        ->assertRedirect(route('admin.reservasi.index', ['detail' => $reservation->id]))
        ->assertSessionHas('success');

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::DISETUJUI)
        ->and($reservation->disetujui_oleh)->toBe('Julio')
        ->and($reservation->disetujui_at->equalTo(now()))->toBeTrue()
        ->and($reservation->dp_dibayar_at)->not->toBeNull()
        ->and($reservation->batas_bayar_at)->toBeNull();
});

test('rejecting a deposit proof asks the customer to upload again with a new deadline', function () {
    Setting::current()->update(['dp_deadline' => '1 jam setelah reservasi']);
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_VERIFIKASI, [
        'bukti_path' => 'storage/bukti-dp/a.jpg',
        'bukti_uploaded_at' => now(),
    ]);

    $this->actingAs(reservasiAdmin())->patch(route('admin.reservasi.tolak', $reservation), [
        'tindakan' => 'upload_ulang',
        'alasan' => 'Bukti tidak terbaca',
        'catatan' => 'Mohon upload ulang foto yang jelas.',
    ])->assertSessionHasNoErrors();

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->and($reservation->alasan_tolak_bukti)->toBe('Bukti tidak terbaca')
        ->and($reservation->catatan_tolak_bukti)->toBe('Mohon upload ulang foto yang jelas.')
        ->and($reservation->bukti_path)->toBeNull()
        ->and($reservation->batas_bayar_at->equalTo(now()->addHour()))->toBeTrue();
});

test('rejecting a deposit proof can cancel the reservation instead', function () {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_VERIFIKASI);

    $this->actingAs(reservasiAdmin())->patch(route('admin.reservasi.tolak', $reservation), [
        'tindakan' => 'batalkan',
        'catatan' => 'Nominal transfer tidak sesuai.',
    ])->assertSessionHasNoErrors();

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::DIBATALKAN)
        ->and($reservation->dibatalkan_oleh)->toBe('admin')
        ->and($reservation->alasan_batal)->toBe('Nominal transfer tidak sesuai.');
});

test('rejecting needs a reason for the customer', function () {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_VERIFIKASI);

    $this->actingAs(reservasiAdmin())
        ->patch(route('admin.reservasi.tolak', $reservation), ['tindakan' => 'upload_ulang'])
        ->assertSessionHasErrors(['catatan' => 'Isi alasan penolakan untuk pelanggan.']);

    expect($reservation->refresh()->status)->toBe(Reservation::MENUNGGU_VERIFIKASI);
});

test('admin marks an unpaid deposit as paid in cash or by transfer', function (array $payload, string $expectedMethod, ?string $expectedSender) {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_PEMBAYARAN, [
        'sumber' => 'telepon',
        'batas_bayar_at' => now()->addHour(),
    ]);

    $this->actingAs(reservasiAdmin())
        ->patch(route('admin.reservasi.tandai-bayar', $reservation), $payload)
        ->assertSessionHasNoErrors();

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::DISETUJUI)
        ->and($reservation->metode_bayar)->toBe($expectedMethod)
        ->and($reservation->nama_pengirim)->toBe($expectedSender)
        ->and($reservation->disetujui_oleh)->toBe('Julio')
        ->and($reservation->batas_bayar_at)->toBeNull();
})->with([
    'cash' => [['metode' => 'tunai'], 'tunai', null],
    'transfer' => [['metode' => 'transfer', 'nama_pengirim' => 'Riski', 'bank_pengirim' => 'BCA'], 'transfer_bank', 'Riski'],
]);

test('a late grooming payment is refused when the released slot was taken', function () {
    Setting::current()->update(['automatic_cancellation' => false]);
    ScheduleSetting::current()->update(['kuota_grooming_per_jam' => 1]);
    $service = groomingPackage();
    $late = storedReservation($service, '2026-12-15', Reservation::MENUNGGU_PEMBAYARAN, ['jam' => '10:00', 'batas_bayar_at' => now()->subMinute()]);
    storedReservation($service, '2026-12-15', Reservation::DISETUJUI, ['jam' => '10:00']);

    $this->actingAs(reservasiAdmin())
        ->patch(route('admin.reservasi.tandai-bayar', $late), ['metode' => 'tunai'])
        ->assertSessionHasErrors('jadwal');

    expect($late->refresh()->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN);
});

test('a late grooming payment is accepted while the slot is still free', function () {
    Setting::current()->update(['automatic_cancellation' => false]);
    ScheduleSetting::current()->update(['kuota_grooming_per_jam' => 1]);
    $late = storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_PEMBAYARAN, ['jam' => '10:00', 'batas_bayar_at' => now()->subMinute()]);

    $this->actingAs(reservasiAdmin())
        ->patch(route('admin.reservasi.tandai-bayar', $late), ['metode' => 'tunai'])
        ->assertSessionHasNoErrors();

    expect($late->refresh()->status)->toBe(Reservation::DISETUJUI);
});

test('a late pet hotel payment is refused when a cage is no longer free every night', function () {
    Setting::current()->update(['automatic_cancellation' => false]);
    ScheduleSetting::current()->update(['kapasitas_kucing' => 1]);
    $service = manualPetHotelService();
    $stay = ['jenis_layanan' => Reservation::LAYANAN_PET_HOTEL, 'jenis_hewan' => 'kucing'];
    $late = storedReservation($service, '2026-12-15', Reservation::MENUNGGU_PEMBAYARAN, $stay + ['tanggal_checkout' => '2026-12-17', 'batas_bayar_at' => now()->subMinute()]);
    storedReservation($service, '2026-12-16', Reservation::DISETUJUI, $stay + ['tanggal_checkout' => '2026-12-17']);

    $this->actingAs(reservasiAdmin())
        ->patch(route('admin.reservasi.tandai-bayar', $late), ['metode' => 'tunai'])
        ->assertSessionHasErrors('jadwal');

    expect($late->refresh()->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN);
});

test('opening a page cancels reservations whose deposit is overdue', function () {
    $deadline = now()->subMinutes(5);
    $late = storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_PEMBAYARAN, ['batas_bayar_at' => $deadline]);

    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['detail' => $late->id]))
        ->assertOk()
        ->assertSee('Dibatalkan otomatis')
        ->assertSee(Reservation::ALASAN_TELAT_BAYAR)
        ->assertSee('Kedaluwarsa')
        ->assertDontSee('Tandai sudah bayar');

    $late->refresh();

    expect($late->status)->toBe(Reservation::DIBATALKAN)
        ->and($late->dibatalkan_oleh)->toBe('sistem')
        ->and($late->dibatalkan_at->equalTo($deadline))->toBeTrue();
});

test('the payment deadline column shows the remaining time only while the deposit can still be paid', function (int $secondsLeft, string $expectedText, bool $hasCountdown) {
    Setting::current()->update(['automatic_cancellation' => false]);
    storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_PEMBAYARAN, ['batas_bayar_at' => now()->addSeconds($secondsLeft)]);

    $response = $this->actingAs(reservasiAdmin())->get(route('admin.reservasi.index'))->assertOk()->assertSee('>'.$expectedText.'</span>', false);

    $hasCountdown
        ? $response->assertSee('data-sisa-detik="'.$secondsLeft.'"', false)
        : $response->assertDontSee('data-sisa-detik="', false);
})->with([
    'over an hour' => [3725, '1:03 tersisa', true],
    'exact minutes' => [2520, '0:42 tersisa', true],
    'last seconds' => [9, '0:01 tersisa', true],
    'overdue' => [-60, 'Waktu habis', false],
]);

test('only reservations cancelled by the system are labelled as expired', function (string $cancelledBy, bool $isExpired) {
    storedReservation(groomingPackage(), '2026-12-15', Reservation::DIBATALKAN, [
        'dibatalkan_oleh' => $cancelledBy,
        'batas_bayar_at' => now()->subHour(),
    ]);

    $response = $this->actingAs(reservasiAdmin())->get(route('admin.reservasi.index'))->assertOk();

    $isExpired ? $response->assertSee('Kedaluwarsa') : $response->assertDontSee('Kedaluwarsa');
})->with([
    'system' => ['sistem', true],
    'admin' => ['admin', false],
]);

test('automatic cancellation leaves other reservations alone', function (string $status, int $minutesUntilDeadline, bool $isEnabled) {
    Setting::current()->update(['automatic_cancellation' => $isEnabled]);
    $reservation = storedReservation(groomingPackage(), '2026-12-15', $status, ['batas_bayar_at' => now()->addMinutes($minutesUntilDeadline)]);

    $this->actingAs(reservasiAdmin())->get(route('admin.reservasi.index'))->assertOk();

    expect($reservation->refresh()->status)->toBe($status);
})->with([
    'deadline not reached' => [Reservation::MENUNGGU_PEMBAYARAN, 1, true],
    'proof waiting for admin' => [Reservation::MENUNGGU_VERIFIKASI, -5, true],
    'setting turned off' => [Reservation::MENUNGGU_PEMBAYARAN, -5, false],
]);

test('marking a transfer as paid needs the sender name and bank', function () {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::MENUNGGU_PEMBAYARAN);

    $this->actingAs(reservasiAdmin())
        ->patch(route('admin.reservasi.tandai-bayar', $reservation), ['metode' => 'transfer'])
        ->assertSessionHasErrors([
            'nama_pengirim' => 'Isi nama pengirim transfer.',
            'bank_pengirim' => 'Isi bank pengirim transfer.',
        ]);
});

test('cancelling a paid reservation records whether the deposit must be refunded', function (string $dp, string $expectedRefund) {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::DISETUJUI, ['dp_dibayar_at' => now()]);

    $this->actingAs(reservasiAdmin())->patch(route('admin.reservasi.batalkan', $reservation), [
        'dp' => $dp,
        'alasan_batal' => 'Pelanggan minta batal.',
    ])->assertSessionHasNoErrors();

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::DIBATALKAN)
        ->and($reservation->dibatalkan_oleh)->toBe('admin')
        ->and($reservation->alasan_batal)->toBe('Pelanggan minta batal.')
        ->and($reservation->status_refund)->toBe($expectedRefund);
})->with([
    'refunded' => ['dikembalikan', 'perlu_refund_manual'],
    'forfeited' => ['hangus', 'none'],
]);

test('actions are refused when the reservation is no longer in a matching status', function (string $route, string $status) {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', $status);

    $this->actingAs(reservasiAdmin())
        ->patch(route($route, $reservation), ['metode' => 'tunai', 'dp' => 'hangus', 'alasan_batal' => 'x', 'tindakan' => 'batalkan', 'catatan' => 'x'])
        ->assertSessionHasErrors('status');

    expect($reservation->refresh()->status)->toBe($status);
})->with([
    'approve finished' => ['admin.reservasi.setujui', Reservation::SELESAI],
    'reject approved' => ['admin.reservasi.tolak', Reservation::DISETUJUI],
    'mark paid approved' => ['admin.reservasi.tandai-bayar', Reservation::DISETUJUI],
    'cancel finished' => ['admin.reservasi.batalkan', Reservation::SELESAI],
    'finish unpaid' => ['admin.reservasi.selesai', Reservation::MENUNGGU_PEMBAYARAN],
    'finish unverified' => ['admin.reservasi.selesai', Reservation::MENUNGGU_VERIFIKASI],
    'finish cancelled' => ['admin.reservasi.selesai', Reservation::DIBATALKAN],
]);

test('drawer shows the actions that fit each status and opens their modals', function (string $status, string $aksi, array $expected) {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', $status, ['sumber' => 'telepon']);

    $response = $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['detail' => $reservation->id, 'aksi' => $aksi]))
        ->assertOk();

    foreach ($expected as $text) {
        $response->assertSee($text, false);
    }
})->with([
    'waiting verification' => [Reservation::MENUNGGU_VERIFIKASI, 'tolak', ['Setujui DP', 'Tolak pembayaran #', 'Tolak &amp; kirim', 'Nominal tidak sesuai DP']],
    'waiting payment' => [Reservation::MENUNGGU_PEMBAYARAN, 'bayar', ['Belum ada pembayaran', 'Tandai sudah bayar', 'Simpan &amp; setujui', 'Transfer (bukti via WhatsApp)']],
    'approved' => [Reservation::DISETUJUI, 'batal', ['Batalkan', 'DP dikembalikan', 'DP hangus', 'Permintaan pelanggan']],
]);

test('finishing an approved reservation records the time, marks it paid off, and opens its health report form', function () {
    $reservation = storedReservation(groomingPackage(), '2026-12-14', Reservation::DISETUJUI);

    $this->actingAs(reservasiAdmin())
        ->followingRedirects()
        ->patch(route('admin.reservasi.selesai', $reservation))
        ->assertOk()
        ->assertSee('ditandai selesai')
        ->assertSee('<input type="hidden" name="reservation_id" value="'.$reservation->id.'">', false);

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::SELESAI)
        ->and($reservation->selesai_at->equalTo(now()))->toBeTrue()
        ->and($reservation->is_lunas)->toBeTrue()
        ->and($reservation->lunas_at->equalTo(now()))->toBeTrue();
});

test('a reservation cannot be finished before its service day', function () {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', Reservation::DISETUJUI);

    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['detail' => $reservation->id]))
        ->assertSee('Bisa ditandai selesai mulai 15 Des')
        ->assertDontSee(route('admin.reservasi.selesai', $reservation), false);

    $this->patch(route('admin.reservasi.selesai', $reservation))
        ->assertSessionHasErrors(['status' => 'Reservasi #0001 baru bisa ditandai selesai mulai 15 Desember 2026.']);

    expect($reservation->refresh()->status)->toBe(Reservation::DISETUJUI);
});

test('a pet hotel stay can be finished from its check-in day when picked up early', function () {
    $reservation = storedReservation(manualPetHotelService(), '2026-12-14', Reservation::DISETUJUI, ['tanggal_checkout' => '2026-12-17']);

    $this->actingAs(reservasiAdmin())
        ->patch(route('admin.reservasi.selesai', $reservation))
        ->assertSessionHasNoErrors();

    expect($reservation->refresh()->status)->toBe(Reservation::SELESAI);
});

test('customers cannot run reservation actions', function (string $route, string $status) {
    $reservation = storedReservation(groomingPackage(), '2026-12-15', $status);

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->patch(route($route, $reservation))
        ->assertForbidden();

    expect($reservation->refresh()->status)->toBe($status);
})->with([
    'approve' => ['admin.reservasi.setujui', Reservation::MENUNGGU_VERIFIKASI],
    'finish' => ['admin.reservasi.selesai', Reservation::DISETUJUI],
]);

test('filtering by one date lists only reservations scheduled on that date, including pet hotel stays over it', function () {
    $grooming = groomingPackage();
    $hotel = manualPetHotelService();
    storedReservation($grooming, '2026-12-13', Reservation::DISETUJUI, ['nama_pemilik' => 'Pas Tanggal']);
    storedReservation($grooming, '2026-12-15', Reservation::DISETUJUI, ['nama_pemilik' => 'Sesudah Tanggal']);
    storedReservation($grooming, '2026-12-12', Reservation::DISETUJUI, ['nama_pemilik' => 'Sebelum Tanggal']);
    storedReservation($hotel, '2026-12-12', Reservation::DISETUJUI, ['nama_pemilik' => 'Menginap Lewat', 'tanggal_checkout' => '2026-12-14', 'jumlah_hari' => 2]);

    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['date_from' => '2026-12-13']))
        ->assertOk()
        ->assertSee('Pas Tanggal')
        ->assertSee('Menginap Lewat')
        ->assertDontSee('Sesudah Tanggal')
        ->assertDontSee('Sebelum Tanggal');
});

test('filtering by a date range lists reservations from the first through the last date', function () {
    $grooming = groomingPackage();
    storedReservation($grooming, '2026-12-12', Reservation::DISETUJUI, ['nama_pemilik' => 'Sebelum Rentang']);
    storedReservation($grooming, '2026-12-13', Reservation::DISETUJUI, ['nama_pemilik' => 'Hari Pertama']);
    storedReservation($grooming, '2026-12-15', Reservation::DISETUJUI, ['nama_pemilik' => 'Hari Terakhir']);
    storedReservation($grooming, '2026-12-16', Reservation::DISETUJUI, ['nama_pemilik' => 'Sesudah Rentang']);

    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['date_from' => '2026-12-13', 'date_to' => '2026-12-15']))
        ->assertOk()
        ->assertSee('Hari Pertama')
        ->assertSee('Hari Terakhir')
        ->assertDontSee('Sebelum Rentang')
        ->assertDontSee('Sesudah Rentang');
});

test('the date filter button shows the chosen date or range', function (array $query, string $expectedLabel) {
    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', $query))
        ->assertOk()
        ->assertSee('Filter tanggal: '.$expectedLabel.'"', false);
})->with([
    'no date' => [[], 'Semua tanggal'],
    'one date' => [['date_from' => '2026-12-13'], '13 Des'],
    'only the last date' => [['date_to' => '2026-12-15'], 's.d. 15 Des'],
    'range in one month' => [['date_from' => '2026-12-13', 'date_to' => '2026-12-15'], '13–15 Des'],
    'range across years' => [['date_from' => '2026-12-28', 'date_to' => '2027-01-03'], '28 Des – 3 Jan 2027'],
]);

test('rekap modal counts nothing when every category is unticked', function () {
    storedReservation(groomingPackage(), '2026-12-15', Reservation::DISETUJUI);

    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['modal' => 'rekap', 'kategori' => ['']]))
        ->assertOk()
        ->assertSee('0 reservasi akan diexport')
        ->assertDontSee('name="kategori[]" value="grooming" checked', false);
});

test('admin shows the same booking code as the customer history, falling back to the padded id', function () {
    $booked = storedReservation(groomingPackage(), '2026-12-16', Reservation::MENUNGGU_VERIFIKASI, ['kode_booking' => 'GRM-261216-AB12']);
    $legacy = storedReservation(Service::first(), '2026-12-16', Reservation::MENUNGGU_VERIFIKASI);

    expect($booked->nomorTampil())->toBe('#GRM-261216-AB12')
        ->and($legacy->nomorTampil())->toBe('#'.str_pad((string) $legacy->id, 4, '0', STR_PAD_LEFT));

    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['tanggal' => '2026-12-16', 'detail' => $booked->id]))
        ->assertOk()
        ->assertSee('Reservasi #GRM-261216-AB12')
        ->assertDontSee('#'.str_pad((string) $booked->id, 4, '0', STR_PAD_LEFT));

    $this->patch(route('admin.reservasi.setujui', $booked))
        ->assertSessionHas('success', 'DP reservasi #GRM-261216-AB12 disetujui.');
});

test('the add reservation form leaves the pet weight empty until the admin fills it in', function () {
    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['modal' => 'tambah']))
        ->assertOk()
        ->assertSee('name="berat_kg" value="" placeholder="Contoh: 4" required', false);

    $this->get(route('admin.reservasi.index', ['modal' => 'tambah', 'berat_kg' => '6,5']))
        ->assertSee('name="berat_kg" value="6.5"', false);
});
