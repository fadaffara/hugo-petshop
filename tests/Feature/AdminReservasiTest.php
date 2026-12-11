<?php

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

test('rekap download buttons stay disabled until the export route exists', function () {
    $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['modal' => 'rekap']))
        ->assertOk()
        ->assertSee('title="Menunggu modul Rekap Laporan"', false)
        ->assertSee('Unduh .pdf')
        ->assertSee('Unduh .xlsx');
});

test('reservation detail shows health report actions for approved and finished reservations', function (string $status, array $expectedButtons) {
    $reservation = storedReservation(
        Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000]),
        '2026-12-15',
        $status,
    );

    $response = $this->actingAs(reservasiAdmin())
        ->get(route('admin.reservasi.index', ['detail' => $reservation->id]))
        ->assertOk()
        ->assertSee('title="Menunggu modul Health Report"', false);

    foreach ($expectedButtons as $button) {
        $response->assertSee($button, false);
    }
})->with([
    'approved' => [Reservation::DISETUJUI, ['Tandai selesai &amp; isi report']],
    'finished' => [Reservation::SELESAI, ['Unduh card', 'Lihat card']],
]);
