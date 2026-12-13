<?php

use App\Models\HealthReport;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Senin pagi WIB, sebelum toko buka.
    $this->travelTo(Carbon::parse('2026-12-14 07:00:00', 'Asia/Jakarta'));

    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Julio']);
    $this->customer = User::factory()->create(['role' => 'user']);
    $this->groomingService = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000, 'dp_amount' => 30000]);

    ScheduleSetting::current()->update(['kuota_grooming_per_jam' => 1]);
});

/**
 * Reservasi online pelanggan di satu-satunya kuota jam 10.00 tanggal 15 Desember.
 */
function auditCustomerReservation(User $customer, string $status, array $overrides = []): Reservation
{
    return Reservation::factory()->for($customer)->create(array_replace([
        'service_id' => Service::query()->where('category', 'grooming')->value('id'),
        'nama_hewan' => 'Luna',
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
        'status' => $status,
        'bukti_path' => $status === Reservation::MENUNGGU_VERIFIKASI ? 'storage/bukti-dp/luna.jpg' : null,
        'bukti_uploaded_at' => $status === Reservation::MENUNGGU_VERIFIKASI ? now() : null,
    ], $overrides));
}

/**
 * Reservasi walk-in yang dicatat admin di slot yang sama dengan reservasi pelanggan.
 *
 * @return array<string, mixed>
 */
function auditWalkInPayload(Service $service): array
{
    return [
        'sumber' => 'datang_langsung',
        'nama_pemilik' => 'Rina',
        'no_hp_pemilik' => '081234567890',
        'nama_hewan' => 'Momo',
        'jenis_hewan' => 'kucing',
        'jenis_kelamin' => 'jantan',
        'berat_kg' => '3.8',
        'kondisi_sehat' => '1',
        'vaksin_valid' => '1',
        'ada_kutu' => '0',
        'galak_agresif' => '0',
        'pembayaran' => 'tunai',
        'jenis_layanan' => Reservation::LAYANAN_GROOMING,
        'service_id' => $service->id,
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
    ];
}

// --- Verifikasi pembayaran & reservasi ----------------------------------------

test('an approved deposit keeps the slot locked and shows as approved to the customer', function () {
    $reservation = auditCustomerReservation($this->customer, Reservation::MENUNGGU_VERIFIKASI);

    $this->actingAs($this->admin)
        ->patch(route('admin.reservasi.setujui', $reservation))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.reservasi.index', ['detail' => $reservation->id]));

    expect($reservation->refresh()->status)->toBe(Reservation::DISETUJUI)
        ->and($reservation->disetujui_oleh)->toBe('Julio')
        ->and($reservation->batas_bayar_at)->toBeNull();

    $this->post(route('admin.reservasi.store'), auditWalkInPayload($this->groomingService))
        ->assertSessionHasErrors(['jam' => 'Jam 10.00 sudah penuh. Pilih jam lain.']);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertOk()
        ->assertSee('Disetujui')
        ->assertDontSee('Bukti bayar ditolak');
});

test('a rejected deposit proof returns to waiting for payment with the reason in a red banner for the customer', function () {
    $reservation = auditCustomerReservation($this->customer, Reservation::MENUNGGU_VERIFIKASI);

    $this->actingAs($this->admin)
        ->patch(route('admin.reservasi.tolak', $reservation), [
            'tindakan' => 'upload_ulang',
            'alasan' => 'Nominal transfer tidak sesuai',
            'catatan' => 'Transfer kurang Rp 5.000 dari DP.',
        ])
        ->assertSessionHasNoErrors();

    expect($reservation->refresh()->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->and($reservation->bukti_path)->toBeNull()
        ->and($reservation->batas_bayar_at->isFuture())->toBeTrue();

    // Pelanggan masih bisa upload ulang, jadi slotnya tetap dipegang.
    $this->post(route('admin.reservasi.store'), auditWalkInPayload($this->groomingService))
        ->assertSessionHasErrors('jam');

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertOk()
        ->assertSee('data-banner="danger"', false)
        ->assertSee('Bukti bayar ditolak, silakan upload ulang')
        ->assertSee('Nominal transfer tidak sesuai. Transfer kurang Rp 5.000 dari DP.');
});

test('cancelling a reservation shows the reason to the customer and frees the slot again', function (string $status) {
    $reservation = auditCustomerReservation($this->customer, $status, $status === Reservation::MENUNGGU_PEMBAYARAN ? ['batas_bayar_at' => now()->addHour()] : []);

    $this->actingAs($this->admin)
        ->post(route('admin.reservasi.store'), auditWalkInPayload($this->groomingService))
        ->assertSessionHasErrors('jam');

    $this->patch(route('admin.reservasi.batalkan', $reservation), [
        'dp' => 'dikembalikan',
        'alasan_batal' => 'Groomer berhalangan di jadwal ini.',
    ])->assertSessionHasNoErrors();

    expect($reservation->refresh()->status)->toBe(Reservation::DIBATALKAN)
        ->and($reservation->dibatalkan_oleh)->toBe('admin');

    $this->post(route('admin.reservasi.store'), auditWalkInPayload($this->groomingService))
        ->assertSessionHasNoErrors();

    expect(Reservation::query()->where('nama_hewan', 'Momo')->sole()->status)->toBe(Reservation::DISETUJUI);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertOk()
        ->assertSee('Reservasi dibatalkan oleh admin')
        ->assertSee('Groomer berhalangan di jadwal ini.');
})->with([
    'menunggu pembayaran' => Reservation::MENUNGGU_PEMBAYARAN,
    'menunggu verifikasi' => Reservation::MENUNGGU_VERIFIKASI,
    'disetujui' => Reservation::DISETUJUI,
]);

test('cancelling a pet hotel stay gives the cage back for every night', function () {
    $hotel = Service::create(['name' => 'Pet Hotel', 'category' => 'pet-hotel', 'price' => 40000, 'dp_amount' => 25000, 'price_cat' => 45000]);
    ScheduleSetting::current()->update(['kapasitas_kucing' => 1]);
    $stay = Reservation::factory()->for($this->customer)->create([
        'service_id' => $hotel->id,
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'jenis_hewan' => 'kucing',
        'tanggal' => '2026-12-15',
        'tanggal_checkout' => '2026-12-17',
    ]);
    $walkIn = array_replace(auditWalkInPayload($this->groomingService), [
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'service_id' => null,
        'jam' => null,
        'tanggal' => '2026-12-16',
        'tanggal_checkout' => '2026-12-17',
        'jam_checkout' => '12:00',
    ]);

    $this->actingAs($this->admin)->post(route('admin.reservasi.store'), $walkIn)->assertSessionHasErrors('tanggal');

    $this->patch(route('admin.reservasi.batalkan', $stay), ['dp' => 'hangus', 'alasan_batal' => 'Pemilik batal berangkat.'])
        ->assertSessionHasNoErrors();

    $this->post(route('admin.reservasi.store'), $walkIn)->assertSessionHasNoErrors();

    expect(Reservation::query()->where('status', '!=', Reservation::DIBATALKAN)->sole()->nama_hewan)->toBe('Momo');
});

test('rekap counts every reservation in the range, including manual ones, without changing quota', function () {
    auditCustomerReservation($this->customer, Reservation::DISETUJUI);
    auditCustomerReservation($this->customer, Reservation::DIBATALKAN, ['jam' => '11:00']);
    auditCustomerReservation($this->customer, Reservation::DISETUJUI, ['tanggal' => '2027-01-04']);

    $this->actingAs($this->admin)
        ->get(route('admin.reservasi.index', ['modal' => 'rekap', 'rekap_dari' => '2026-12-01', 'rekap_sampai' => '2026-12-31', 'kategori' => [Reservation::LAYANAN_GROOMING]]))
        ->assertOk()
        ->assertViewHas('rekap', fn (array $rekap) => $rekap['count'] === 2);

    expect(Reservation::query()->holdingQuota()->count())->toBe(2);
});

// --- Health Report (Admin -> User) -------------------------------------------

test('a health report can only be made for a finished reservation', function () {
    Storage::fake('public');
    $reservation = auditCustomerReservation($this->customer, Reservation::DISETUJUI);

    $this->actingAs($this->admin)
        ->post(route('admin.health-report.store'), [
            'reservation_id' => $reservation->id,
            'catatan_groomer' => 'Bulu rapi.',
            'foto' => [UploadedFile::fake()->image('luna.jpg')],
        ])
        ->assertRedirect(route('admin.health-report.index'))
        ->assertSessionHas('error');

    expect($reservation->healthReportWithDraft()->exists())->toBeFalse();
    Storage::disk('public')->assertDirectoryEmpty('/');
});

test('a draft stays private until sent, then reaches the customer history, dashboard, and downloads', function () {
    Storage::fake('public');
    $reservation = auditCustomerReservation($this->customer, Reservation::SELESAI, ['selesai_at' => now()]);

    $this->actingAs($this->admin)
        ->post(route('admin.health-report.store'), [
            'reservation_id' => $reservation->id,
            'aksi' => 'draf',
            'berat_saat_datang' => '3,4',
            'checklist' => ['sanitasi_kuku'],
            'catatan_groomer' => 'Luna tenang selama grooming.',
            'foto' => [
                UploadedFile::fake()->image('1.jpg'),
                UploadedFile::fake()->image('2.png'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $draft = $reservation->healthReportWithDraft()->sole();

    expect($draft->is_draft)->toBeTrue()->and($draft->photos())->toHaveCount(4);

    foreach ($draft->photos() as $path) {
        expect($path)->toStartWith('storage/health-reports/');
        Storage::disk('public')->assertExists(str($path)->after('storage/')->toString());
    }

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertSee('Health Report sedang disiapkan')
        ->assertDontSee('Luna tenang selama grooming.');
    $this->get(route('dashboard'))->assertSee('Belum ada rapor perawatan');
    $this->get(route('health-report.download', $draft->id))->assertNotFound();

    $this->actingAs($this->admin)
        ->patch(route('admin.health-report.kirim', $reservation))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $report = $reservation->healthReport()->sole();

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertSee('Layanan selesai, Health Report sudah tersedia')
        ->assertSee('Luna tenang selama grooming.')
        ->assertSee('Foto (4)');
    $this->get(route('dashboard'))->assertSee('Luna · 14 Des 2026');
    $this->get(route('health-report.index'))->assertRedirect(route('riwayat.show', $reservation));

    $this->get(route('health-report.download', $report))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="health-report-luna-'.strtolower($report->nomor()).'.html"')
        ->assertSee('Luna tenang selama grooming.')
        ->assertSee('data:image/', false);

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.download', $report->id))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="health-report-luna-'.strtolower($report->nomor()).'.html"')
        ->assertSee('Luna tenang selama grooming.')
        ->assertSee('data:image/', false);
});

test('a sent health report cannot be overwritten or sent again', function () {
    $reservation = auditCustomerReservation($this->customer, Reservation::SELESAI);
    $report = HealthReport::factory()->for($reservation)->create(['catatan_groomer' => 'Rapor asli.']);

    $this->actingAs($this->admin)
        ->post(route('admin.health-report.store'), ['reservation_id' => $reservation->id, 'aksi' => 'draf', 'catatan_groomer' => 'Ditimpa.'])
        ->assertSessionHas('error');
    $this->patch(route('admin.health-report.kirim', $reservation))->assertNotFound();

    expect($report->refresh()->catatan_groomer)->toBe('Rapor asli.')->and($report->is_draft)->toBeFalse();
});

// --- Otorisasi & kebersihan halaman --------------------------------------------

test('customers are refused on every admin page and action', function (string $method, string $routeName, bool $needsReservation) {
    $reservation = auditCustomerReservation($this->customer, Reservation::MENUNGGU_VERIFIKASI);
    $parameters = $needsReservation ? [$reservation] : [];

    $this->actingAs($this->customer)
        ->call($method, route($routeName, $parameters))
        ->assertForbidden();

    expect($reservation->refresh()->status)->toBe(Reservation::MENUNGGU_VERIFIKASI);
})->with([
    ['GET', 'admin.dashboard', false],
    ['GET', 'admin.reservasi.index', false],
    ['POST', 'admin.reservasi.store', false],
    ['PATCH', 'admin.reservasi.setujui', true],
    ['PATCH', 'admin.reservasi.tolak', true],
    ['PATCH', 'admin.reservasi.batalkan', true],
    ['PATCH', 'admin.reservasi.selesai', true],
    ['GET', 'admin.rekap.export', false],
    ['GET', 'admin.jadwal.index', false],
    ['GET', 'admin.health-report.index', false],
    ['POST', 'admin.health-report.store', false],
    ['PATCH', 'admin.health-report.kirim', true],
    ['GET', 'admin.pelanggan.index', false],
    ['GET', 'admin.paket.index', false],
    ['GET', 'admin.galeri.index', false],
    ['GET', 'admin.pengaturan.index', false],
]);

test('guests are sent to the login page from admin pages', function () {
    $this->get(route('admin.reservasi.index'))->assertRedirect(route('login'));
});

test('admin and customer pages have no dead links or placeholder text', function (string $role, string $routeName) {
    auditCustomerReservation($this->customer, Reservation::DISETUJUI);
    $user = $role === 'admin' ? $this->admin : $this->customer;

    $html = $this->actingAs($user)->get(route($routeName))->assertOk()->getContent();

    expect($html)->not->toContain('href="#"')
        ->and(strtolower($html))->not->toContain('lorem')
        ->and(strtolower($html))->not->toContain('ipsum');
})->with([
    ['admin', 'admin.dashboard'],
    ['admin', 'admin.reservasi.index'],
    ['admin', 'admin.health-report.index'],
    ['admin', 'admin.jadwal.index'],
    ['user', 'dashboard'],
    ['user', 'riwayat.index'],
    ['user', 'grooming.create'],
]);

// --- Pengaturan: ganti password admin -----------------------------------------

test('admin changes the password, stored hashed and usable for the next login', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.pengaturan.index'))
        ->put(route('admin.pengaturan.password'), [
            'current_password' => 'password',
            'password' => 'hugo-baru-2026',
            'password_confirmation' => 'hugo-baru-2026',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.pengaturan.index'))
        ->assertSessionHas('success', 'Password admin berhasil diperbarui.');

    $storedPassword = $this->admin->refresh()->getAuthPassword();

    expect($storedPassword)->not->toBe('hugo-baru-2026')
        ->and(Hash::check('hugo-baru-2026', $storedPassword))->toBeTrue()
        ->and(Hash::check('password', $storedPassword))->toBeFalse();

    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $this->admin->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('login'), ['email' => $this->admin->email, 'password' => 'hugo-baru-2026'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($this->admin);
});

test('changing the admin password is refused with an Indonesian message', function (array $payload, string $field, string $message) {
    $this->actingAs($this->admin)
        ->from(route('admin.pengaturan.index'))
        ->put(route('admin.pengaturan.password'), $payload)
        ->assertRedirect(route('admin.pengaturan.index'))
        ->assertSessionHasErrors([$field => $message]);

    $this->from(route('admin.pengaturan.index'))
        ->followingRedirects()
        ->put(route('admin.pengaturan.password'), $payload)
        ->assertOk()
        ->assertSee('role="alert"', false)
        ->assertSee($message);

    expect(Hash::check('password', $this->admin->refresh()->getAuthPassword()))->toBeTrue();
})->with([
    'password lama salah' => [
        ['current_password' => 'salah-total', 'password' => 'hugo-baru-2026', 'password_confirmation' => 'hugo-baru-2026'],
        'current_password',
        'Password lama tidak sesuai.',
    ],
    'password baru terlalu pendek' => [
        ['current_password' => 'password', 'password' => 'pendek', 'password_confirmation' => 'pendek'],
        'password',
        'Password baru minimal 8 karakter.',
    ],
    'konfirmasi tidak cocok' => [
        ['current_password' => 'password', 'password' => 'hugo-baru-2026', 'password_confirmation' => 'hugo-beda-2026'],
        'password',
        'Konfirmasi password baru tidak cocok.',
    ],
    'password lama kosong' => [
        ['current_password' => '', 'password' => 'hugo-baru-2026', 'password_confirmation' => 'hugo-baru-2026'],
        'current_password',
        'Password lama wajib diisi.',
    ],
]);
