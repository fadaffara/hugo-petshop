<?php

use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Selasa pagi sebelum slot pertama, supaya semua slot grooming hari ini belum lewat.
    $this->travelTo('2026-12-15 08:00:00');

    $this->grooming = Service::create(['name' => 'Cukur Bulu (Belum Mandi)', 'category' => 'grooming', 'price' => 75000]);
    $this->petHotel = Service::create(['name' => 'Pet Hotel', 'category' => 'pet-hotel', 'price' => 40000]);
});

function createBerandaReservation(Service $service, array $overrides = []): Reservation
{
    return Reservation::create(array_replace([
        'kode_booking' => 'GRM-'.fake()->unique()->bothify('######-????'),
        'service_id' => $service->id,
        'jenis_layanan' => $service->category === 'pet-hotel' ? Reservation::LAYANAN_PET_HOTEL : Reservation::LAYANAN_GROOMING,
        'nama_pemilik' => 'Rina',
        'no_hp_pemilik' => '081234567890',
        'nama_hewan' => 'Momo',
        'jenis_hewan' => 'kucing',
        'berat_kg' => 3.5,
        'tanggal' => today(),
        'jam' => '10:00',
        'harga_satuan' => 75000,
        'total_biaya' => 75000,
        'dp_persen' => 25,
        'nominal_dp' => 20000,
        'sisa_bayar' => 55000,
        'status' => Reservation::DISETUJUI,
    ], $overrides));
}

function actingAsBerandaAdmin(): void
{
    test()->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
}

test('guests are redirected to login', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('customers cannot open the admin dashboard', function () {
    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('admin dashboard lives at /admin and marks Beranda active without any script', function () {
    actingAsBerandaAdmin();

    $response = $this->get('/admin')
        ->assertOk()
        ->assertSee('Ringkasan reservasi dan pekerjaan hari ini.')
        ->assertSee('Belum ada jadwal hari ini')
        ->assertSee('Semua beres')
        ->assertDontSee('<script', false);

    expect($response->getContent())->toMatch('/<a[^>]*href="'.preg_quote(route('admin.dashboard'), '/').'"[^>]*data-state="active"|data-state="active"[^>]*href="'.preg_quote(route('admin.dashboard'), '/').'"/');
});

test('summary cards count verifications, active reservations today, unpaid reservations, and remaining grooming quota', function () {
    actingAsBerandaAdmin();

    createBerandaReservation($this->grooming, ['jam' => '09:00', 'status' => Reservation::MENUNGGU_VERIFIKASI]);
    createBerandaReservation($this->grooming, ['jam' => '09:00', 'status' => Reservation::DISETUJUI]);
    createBerandaReservation($this->grooming, ['jam' => '10:00', 'status' => Reservation::MENUNGGU_PEMBAYARAN, 'batas_bayar_at' => now()->addHour()]);
    createBerandaReservation($this->grooming, ['jam' => '10:00', 'status' => Reservation::DIBATALKAN]);
    createBerandaReservation($this->grooming, ['jam' => '11:00', 'status' => Reservation::MENUNGGU_PEMBAYARAN, 'batas_bayar_at' => now()->subMinute()]);
    createBerandaReservation($this->grooming, ['tanggal' => today()->addDay(), 'status' => Reservation::MENUNGGU_VERIFIKASI]);
    ScheduleClosure::create(['tanggal' => today(), 'layanan' => 'grooming', 'jam' => '18:00', 'tutup' => true]);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('pendingVerificationCount', 2)
        ->assertViewHas('pendingPaymentCount', 1)
        ->assertViewHas('todaySchedule', fn ($schedule) => $schedule->count() === 3)
        // 9 slot (09–18, tanpa 12.00) × 4 kuota, slot 18.00 ditutup → kapasitas 32, terisi 3.
        ->assertViewHas('groomingQuota', ['sisa' => 29, 'kapasitas' => 32, 'tutup' => false])
        ->assertSeeInOrder(['Bukti DP perlu dicek', 'Reservasi hari ini', 'Menunggu pembayaran', '29/32', 'Sisa kuota hari ini']);
});

test('sisa kuota excludes slots whose hour has passed', function () {
    actingAsBerandaAdmin();
    $this->travelTo('2026-12-15 16:30:00');

    $this->get(route('admin.dashboard'))
        ->assertViewHas('groomingQuota', ['sisa' => 8, 'kapasitas' => 36, 'tutup' => false]);
});

test('jadwal hari ini lists grooming by hour then pet hotel stays, with pet and owner details', function () {
    actingAsBerandaAdmin();

    createBerandaReservation($this->grooming, ['jam' => '13:00', 'nama_hewan' => 'Bruno', 'jenis_hewan' => 'anjing', 'nama_pemilik' => 'Sigit', 'status' => Reservation::SELESAI]);
    createBerandaReservation($this->grooming, ['jam' => '09:00', 'nama_hewan' => 'Luna', 'nama_pemilik' => 'Hani', 'status' => Reservation::MENUNGGU_VERIFIKASI]);
    createBerandaReservation($this->petHotel, [
        'jam' => null,
        'nama_hewan' => 'Kopi',
        'nama_pemilik' => 'Ayos',
        'tanggal' => today()->subDay(),
        'tanggal_checkout' => today()->addDay(),
        'jumlah_hari' => 2,
    ]);
    createBerandaReservation($this->petHotel, ['nama_hewan' => 'Pulang', 'tanggal' => today()->subDays(3), 'tanggal_checkout' => today()->subDay()]);
    createBerandaReservation($this->grooming, ['nama_hewan' => 'Besok', 'tanggal' => today()->addDay()]);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            '09.00', 'Luna · Kucing', 'Cukur Bulu (Belum Mandi) · Hani', 'Menunggu Verifikasi',
            '13.00', 'Bruno · Anjing', 'Cukur Bulu (Belum Mandi) · Sigit', 'Selesai',
            'Pet Hotel', 'Kopi · Kucing', 'Pet Hotel · 2 malam · Ayos', 'Disetujui',
        ])
        ->assertDontSee('Pulang')
        ->assertDontSee('Besok')
        ->assertDontSee('Belum ada jadwal hari ini');
});

test('perlu dicek lists proofs to verify, unpaid bookings with deadline, and today health reports', function () {
    actingAsBerandaAdmin();

    $verification = createBerandaReservation($this->grooming, [
        'kode_booking' => 'GRM-261215-AB12',
        'nama_hewan' => 'Luna',
        'nominal_dp' => 20000,
        'status' => Reservation::MENUNGGU_VERIFIKASI,
    ]);
    createBerandaReservation($this->grooming, [
        'kode_booking' => 'GRM-261215-CD34',
        'status' => Reservation::MENUNGGU_PEMBAYARAN,
        'batas_bayar_at' => now()->addMinutes(150),
    ]);
    createBerandaReservation($this->grooming, ['kode_booking' => 'GRM-261215-OLD1', 'status' => Reservation::MENUNGGU_PEMBAYARAN, 'batas_bayar_at' => now()->subMinute()]);
    createBerandaReservation($this->grooming, ['status' => Reservation::SELESAI, 'selesai_at' => now()]);
    createBerandaReservation($this->grooming, ['status' => Reservation::SELESAI, 'tanggal' => today()->subDay(), 'selesai_at' => now()->subDay()]);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'Bukti DP · #GRM-261215-AB12 Luna', 'DP Rp 20.000', 'Verifikasi',
            '#GRM-261215-CD34 belum bayar', 'Batas bayar 10.30', 'Menunggu Pembayaran',
            'Health Report belum diisi', '1 reservasi selesai hari ini', 'Isi report',
        ])
        ->assertSee(route('admin.reservasi.index', ['detail' => $verification->id]), false)
        ->assertDontSee('GRM-261215-OLD1')
        ->assertDontSee('Semua beres');
});

test('every link on beranda opens a real admin page, with no placeholder text or dummy notification bell', function () {
    actingAsBerandaAdmin();

    createBerandaReservation($this->grooming, ['jam' => '09:00', 'status' => Reservation::MENUNGGU_VERIFIKASI]);
    createBerandaReservation($this->grooming, ['jam' => '10:00', 'status' => Reservation::MENUNGGU_PEMBAYARAN, 'batas_bayar_at' => now()->addHour()]);

    $html = $this->get(route('admin.dashboard'))->assertOk()->getContent();

    preg_match_all('/<a\b[^>]*\bhref="([^"]*)"/', $html, $matches);
    $links = collect($matches[1])->map(fn (string $href) => html_entity_decode($href))->unique()->values();

    expect($links)->not->toBeEmpty()
        ->and($links->filter(fn (string $href) => $href === '' || str_starts_with($href, '#'))->all())->toBe([])
        ->and(strtolower($html))->not->toContain('lorem')
        ->and(strtolower($html))->not->toContain('ipsum')
        ->and(strtolower($html))->not->toMatch('/\bbell\b|bell\.svg|lonceng|notifikasi/');

    $links->filter(fn (string $href) => str_starts_with($href, url('/admin')))
        ->each(fn (string $href) => $this->get($href)->assertOk());
});
