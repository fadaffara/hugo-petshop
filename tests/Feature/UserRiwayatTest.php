<?php

use App\Models\HealthReport;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->customer = User::factory()->create(['role' => 'user']);
});

// --- Daftar riwayat ------------------------------------------------------------

test('guests are redirected to login and admins cannot open the customer history', function () {
    $this->get(route('riwayat.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
        ->get(route('riwayat.index'))
        ->assertForbidden();
});

test('riwayat lists only the signed-in customer reservations, linking each row to its detail', function () {
    $mine = Reservation::factory()->for($this->customer)->create(['kode_booking' => 'GRM-261216-MINE', 'nama_hewan' => 'Luna']);
    Reservation::factory()->for(User::factory()->create(['role' => 'user']))->create(['kode_booking' => 'GRM-261216-OTHR']);

    $response = $this->actingAs($this->customer)
        ->get(route('riwayat.index'))
        ->assertOk()
        ->assertSee('Klik reservasi untuk lihat status, pembayaran &amp; Health Report.', false)
        ->assertSee('data-row-chevron', false)
        ->assertSee('Grooming · Cukur Bulu (Belum Mandi)')
        ->assertSee('#GRM-261216-MINE &middot; Luna', false)
        ->assertSee('href="'.route('riwayat.show', $mine).'"', false)
        ->assertDontSee('GRM-261216-OTHR')
        ->assertDontSee('<script', false);

    expect($response->getContent())->toMatch('/href="'.preg_quote(route('riwayat.index'), '/').'"\s+data-state="active"/');
});

test('status pills group reservations into aktif, selesai, and dibatalkan with counts', function () {
    Reservation::factory()->for($this->customer)->menungguPembayaran()->create(['kode_booking' => 'GRM-261216-WAIT']);
    Reservation::factory()->for($this->customer)->menungguVerifikasi()->create(['kode_booking' => 'GRM-261216-CHEK']);
    Reservation::factory()->for($this->customer)->selesai()->create(['kode_booking' => 'GRM-261216-DONE']);
    Reservation::factory()->for($this->customer)->dibatalkan()->create(['kode_booking' => 'GRM-261216-BTAL']);

    $this->actingAs($this->customer)
        ->get(route('riwayat.index', ['status' => 'aktif']))
        ->assertOk()
        ->assertViewHas('counts', fn ($counts) => $counts->all() === ['semua' => 4, 'aktif' => 2, 'selesai' => 1, 'dibatalkan' => 1])
        ->assertSee('GRM-261216-WAIT')
        ->assertSee('GRM-261216-CHEK')
        ->assertSee('Semua &middot; 4', false)
        ->assertSee('Aktif &middot; 2', false)
        ->assertDontSee('GRM-261216-DONE')
        ->assertDontSee('GRM-261216-BTAL');

    $this->actingAs($this->customer)
        ->get(route('riwayat.index', ['status' => 'dibatalkan']))
        ->assertSee('GRM-261216-BTAL')
        ->assertDontSee('GRM-261216-WAIT');

    $this->actingAs($this->customer)
        ->get(route('riwayat.index', ['status' => 'bogus']))
        ->assertViewHas('status', 'semua')
        ->assertSee('GRM-261216-DONE');
});

test('each row explains its status underneath the badge', function (string $situation, string $note) {
    $this->travelTo('2026-12-15 09:00:00');

    match ($situation) {
        'rejected' => Reservation::factory()->for($this->customer)->buktiDitolak()->create(),
        'waiting' => Reservation::factory()->for($this->customer)->menungguPembayaran()->create(['batas_bayar_at' => now()->addMinutes(90)]),
        'checking' => Reservation::factory()->for($this->customer)->menungguVerifikasi()->create(),
        'reported' => HealthReport::factory()->for(Reservation::factory()->for($this->customer)->selesai())->create(),
        'cancelled' => Reservation::factory()->for($this->customer)->dibatalkan()->create(),
    };

    $this->actingAs($this->customer)
        ->get(route('riwayat.index'))
        ->assertOk()
        ->assertSee($note);
})->with([
    'bukti ditolak' => ['rejected', 'Bukti ditolak · upload ulang'],
    'menunggu pembayaran' => ['waiting', 'Bayar sebelum 10.30'],
    'menunggu verifikasi' => ['checking', 'Bukti sedang dicek admin'],
    'selesai dengan report' => ['reported', 'Health Report tersedia'],
    'dibatalkan admin' => ['cancelled', 'Dibatalkan oleh admin'],
]);

test('approved rows show the badge without a note underneath', function () {
    Reservation::factory()->for($this->customer)->create();

    $this->actingAs($this->customer)
        ->get(route('riwayat.index'))
        ->assertOk()
        ->assertSee('Disetujui')
        ->assertDontSee('Slot terkunci');
});

// --- Detail reservasi ----------------------------------------------------------

test('customers cannot open another customer reservation detail', function () {
    $reservation = Reservation::factory()->for(User::factory()->create(['role' => 'user']))->create();

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertNotFound();
});

test('awaiting payment detail switches between QRIS and bank transfer tabs and offers the upload form', function () {
    Setting::current()->update(['bank_account' => 'BCA · 1234 5678 90 · a.n. Hugo']);
    $reservation = Reservation::factory()->for($this->customer)->menungguPembayaran()->create(['nominal_dp' => 20000, 'total_biaya' => 75000, 'sisa_bayar' => 55000]);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertOk()
        ->assertSee('data-banner="warning"', false)
        ->assertSee('Menunggu pembayaran DP')
        ->assertSee('Bayar DP Rp 20.000 sebelum')
        ->assertSee('Lewat batas, reservasi otomatis dibatalkan dan slot/kandang dilepas untuk pelanggan lain.')
        ->assertSee('Kesulitan bayar atau mau ubah tanggal? Chat Hugo sebelum batas bayar.')
        ->assertSee('name="payment_proof"', false)
        ->assertSee('Kirim bukti')
        ->assertSee('data-payment-tab="qris"', false)
        ->assertSee('action="'.route('riwayat.bukti-dp', $reservation).'"', false)
        ->assertSee('name="metode_bayar" value="qris"', false)
        ->assertSeeInOrder(['Perjalanan status', 'Reservasi dibuat', 'Menunggu pembayaran DP', 'Batas ', 'Menunggu verifikasi admin', 'Disetujui · slot terkunci', 'Selesai', 'Pembayaran', 'Total', 'Rp 75.000', 'DP', 'Rp 20.000 · belum', 'Sisa bayar di toko', 'Rp 55.000', 'Butuh bantuan?'])
        ->assertSee('https://wa.me/', false)
        ->assertDontSee('<script', false);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', [$reservation, 'tab' => 'transfer']))
        ->assertSee('data-payment-tab="transfer"', false)
        ->assertSee('BCA · 1234 5678 90')
        ->assertSee('a.n. Hugo')
        ->assertSee("navigator.clipboard.writeText('1234567890')", false)
        ->assertSee('name="metode_bayar" value="transfer"', false);
});

test('a rejected proof shows the admin reason in a red banner with a re-upload form', function () {
    $reservation = Reservation::factory()->for($this->customer)->buktiDitolak()->create();

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertOk()
        ->assertSee('data-banner="danger"', false)
        ->assertSee('Bukti bayar ditolak, silakan upload ulang')
        ->assertSee('Alasan dari admin: &quot;Nominal transfer tidak sesuai. Transfer Rp 15.000, kurang Rp 5.000 dari DP.&quot;', false)
        ->assertSee('Reservasi belum batal. Upload bukti baru sebelum')
        ->assertSee('Upload ulang bukti')
        ->assertSee('data-rejected-proof', false)
        ->assertSeeInOrder(['ditolak.jpg', 'Ditolak', 'Kirim bukti baru'])
        ->assertSeeInOrder(['Perjalanan status', 'Reservasi dibuat', 'DP dibayar', 'Bukti ditolak admin', 'Nominal transfer tidak sesuai', 'Upload ulang bukti', 'Disetujui · slot terkunci', 'DP', 'Rp 20.000 · ditolak'])
        ->assertDontSee('data-payment-tab', false)
        ->assertSee('data-step-state="failed"', false);
});

test('awaiting verification shows the proof as being checked and lets the customer replace it', function () {
    $reservation = Reservation::factory()->for($this->customer)->menungguVerifikasi()->create();

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertOk()
        ->assertSee('data-banner="info"', false)
        ->assertSee('Bukti bayar sedang dicek admin')
        ->assertSee('Sedang dicek')
        ->assertSee('Biasanya dicek dalam ± 1 jam.')
        ->assertSee('Sudah lebih dari 1 jam belum ada kabar? Hubungi Hugo.')
        ->assertSeeInOrder(['Perjalanan status', 'DP dibayar', 'Menunggu verifikasi admin', 'Sedang dicek', 'Disetujui · slot terkunci'])
        ->assertSee('href="'.route('riwayat.show', [$reservation, 'ganti_bukti' => 1]).'"', false)
        ->assertDontSee('data-form="bukti-dp"', false);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', [$reservation, 'ganti_bukti' => 1]))
        ->assertSee('data-form="bukti-dp"', false)
        ->assertSee('Ganti bukti');
});

test('approved, cancelled, and expired reservations show their banners and next step', function () {
    $approved = Reservation::factory()->for($this->customer)->create(['sisa_bayar' => 55000]);
    $cancelled = Reservation::factory()->for($this->customer)->dibatalkan()->create();
    $expired = Reservation::factory()->for($this->customer)->menungguPembayaran()->create(['batas_bayar_at' => now()->subMinute()]);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $approved))
        ->assertSee('data-banner="success"', false)
        ->assertSee('Reservasi disetujui, slot sudah terkunci')
        ->assertSee('Sebaiknya 10 menit lebih awal.')
        ->assertSee('Sisa pembayaran Rp 55.000 dibayar di toko setelah layanan.')
        ->assertSee('Skrining awal');

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $cancelled))
        ->assertSee('data-banner="danger"', false)
        ->assertSeeInOrder(['Reservasi dibatalkan oleh admin', 'Alasan dari admin: "Groomer berhalangan di jadwal ini.', 'Detail reservasi', 'Skrining awal', 'Buat reservasi baru', 'Dibatalkan admin', 'Status DP', 'Tidak diproses / Hubungi admin']);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $expired))
        ->assertSee('Reservasi dibatalkan oleh sistem')
        ->assertSee(Reservation::ALASAN_TELAT_BAYAR)
        ->assertSee('Buat reservasi baru')
        ->assertDontSee('data-form="bukti-dp"', false);
});

test('a completed reservation shows the full Health Report Card with PDF download and book-again actions', function () {
    $reservation = Reservation::factory()->for($this->customer)->selesai()->create([
        'nama_hewan' => 'Garry',
        'total_biaya' => 75000,
        'nominal_dp' => 20000,
        'sisa_bayar' => 55000,
        'is_lunas' => true,
        'lunas_at' => now(),
    ]);
    $report = HealthReport::factory()->for($reservation)->create([
        'nama_groomer' => 'Dimas',
        'berat_saat_datang' => 2.8,
        'checklist_perawatan' => ['potong_kuku', 'sisir_bulu'],
        'temuan' => 'Telinga kiri sedikit kotor.',
        'foto_paths' => ['images/landing/gallery-grooming-1.png', 'images/landing/gallery-grooming-2.png'],
        'catatan_groomer' => 'Lanjutkan sisir 2x seminggu.',
    ]);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertOk()
        ->assertSee('data-banner="done"', false)
        ->assertSee('Layanan selesai, Health Report sudah tersedia')
        ->assertSee('data-health-report-card', false)
        ->assertSeeInOrder([
            'Health Report Card', 'Garry &middot; Grooming &middot;', 'Unduh PDF', 'Groomer', 'Dimas', 'Berat saat datang', '2,8 kg', 'Kondisi umum', 'Sehat &amp; aktif', 'Dikirim',
            'Potong kuku', 'Sisir bulu',
            'Temuan', 'Telinga kiri sedikit kotor.', 'Foto (2)', 'Catatan groomer', 'Lanjutkan sisir 2x seminggu.',
            'Detail reservasi', 'Skrining awal', 'Pesan lagi untuk Garry',
        ], false)
        ->assertSeeInOrder(['Pembayaran', 'Total', 'Rp 75.000', 'DP', 'Rp 20.000 · lunas', 'Pelunasan di toko', 'Rp 55.000 · lunas'])
        ->assertDontSee('Sisa bayar di toko')
        ->assertSee(route('health-report.download', $report), false)
        ->assertDontSee('href="'.route('health-report.show', $report).'"', false)
        ->assertDontSee('Bersih telinga')
        ->assertDontSee('line-through', false)
        ->assertSee(route('grooming.create', ['layanan' => 'grooming', 'service_id' => $reservation->service_id]));
});

// --- Upload bukti DP ------------------------------------------------------------

test('uploading a DP proof stores the file, records the method, and moves the reservation to Menunggu Verifikasi', function () {
    Storage::fake('public');
    $reservation = Reservation::factory()->for($this->customer)->menungguPembayaran()->create();

    $this->actingAs($this->customer)
        ->post(route('riwayat.bukti-dp', $reservation), [
            'payment_proof' => UploadedFile::fake()->image('bukti.jpg'),
            'nama_pengirim' => 'Rina',
            'bank_pengirim' => 'BCA',
            'metode_bayar' => 'transfer',
        ])
        ->assertRedirect(route('riwayat.show', $reservation))
        ->assertSessionHas('success', 'Bukti DP terkirim. Admin akan memverifikasinya.');

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::MENUNGGU_VERIFIKASI)
        ->and($reservation->metode_bayar)->toBe('transfer_bank')
        ->and($reservation->bukti_uploaded_at)->not->toBeNull()
        ->and($reservation->nama_pengirim)->toBe('Rina')
        ->and($reservation->bank_pengirim)->toBe('BCA')
        ->and($reservation->bukti_path)->toStartWith('storage/bukti-dp/');

    Storage::disk('public')->assertExists(str($reservation->bukti_path)->after('storage/')->toString());
});

test('a rejected proof can be re-uploaded and the proof can be replaced while awaiting verification', function (string $situation) {
    Storage::fake('public');
    $reservation = $situation === 'rejected'
        ? Reservation::factory()->for($this->customer)->buktiDitolak()->create()
        : Reservation::factory()->for($this->customer)->menungguVerifikasi()->create();
    $previousPath = $reservation->bukti_path;

    $this->actingAs($this->customer)
        ->post(route('riwayat.bukti-dp', $reservation), ['payment_proof' => UploadedFile::fake()->image('baru.png')])
        ->assertRedirect(route('riwayat.show', $reservation));

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::MENUNGGU_VERIFIKASI)
        ->and($reservation->bukti_path)->not->toBe($previousPath)
        ->and($reservation->bukti_path)->toStartWith('storage/bukti-dp/');
})->with(['rejected', 'awaiting verification']);

test('the DP proof must be a JPG or PNG image', function (array $payload, string $message) {
    Storage::fake('public');
    $reservation = Reservation::factory()->for($this->customer)->menungguPembayaran()->create();
    $detailUrl = route('riwayat.show', $reservation);

    $this->actingAs($this->customer)
        ->from($detailUrl)
        ->post(route('riwayat.bukti-dp', $reservation), $payload)
        ->assertRedirect($detailUrl)
        ->assertSessionHasErrors(['payment_proof' => $message]);

    expect($reservation->refresh()->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN);
})->with([
    'missing file' => [[], 'Unggah foto bukti transfer DP.'],
    'pdf file' => [fn () => ['payment_proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')], 'Bukti bayar harus berupa gambar.'],
    'file over 2 MB' => [fn () => ['payment_proof' => UploadedFile::fake()->image('bukti.jpg')->size(2049)], 'Ukuran bukti bayar maksimal 2 MB.'],
]);

test('customers cannot upload a proof for another customer reservation', function () {
    $reservation = Reservation::factory()->for(User::factory()->create(['role' => 'user']))->menungguPembayaran()->create();

    $this->actingAs($this->customer)
        ->post(route('riwayat.bukti-dp', $reservation), ['payment_proof' => UploadedFile::fake()->image('bukti.jpg')])
        ->assertNotFound();

    expect($reservation->refresh()->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN);
});

test('a proof is refused once the reservation is approved or the payment deadline passed', function (string $situation) {
    Storage::fake('public');
    $reservation = match ($situation) {
        'approved' => Reservation::factory()->for($this->customer)->create(),
        'expired' => Reservation::factory()->for($this->customer)->menungguPembayaran()->create(['batas_bayar_at' => now()->subMinute()]),
    };
    $statusAfter = $situation === 'expired' ? Reservation::DIBATALKAN : $reservation->status;

    $this->actingAs($this->customer)
        ->post(route('riwayat.bukti-dp', $reservation), ['payment_proof' => UploadedFile::fake()->image('bukti.jpg')])
        ->assertRedirect(route('riwayat.show', $reservation))
        ->assertSessionHas('error');

    expect($reservation->refresh()->status)->toBe($statusAfter)
        ->and($reservation->bukti_path)->toBeNull();
})->with(['approved', 'expired']);

// --- Seeder demo ----------------------------------------------------------------

test('the demo customer Ayos gets exactly one reservation per riwayat condition', function () {
    Storage::fake('public');
    $this->seed();

    $demo = User::query()->where('email', 'ayos@hugopetshop.id')->firstOrFail();
    $reservations = Reservation::query()->whereBelongsTo($demo)->with('healthReport')->get();
    $waiting = $reservations->where('status', Reservation::MENUNGGU_PEMBAYARAN);
    $verifying = $reservations->firstWhere('status', Reservation::MENUNGGU_VERIFIKASI);

    expect($reservations)->toHaveCount(6)
        ->and($reservations->pluck('status')->countBy()->sortKeys()->all())->toBe([
            Reservation::DIBATALKAN => 1,
            Reservation::DISETUJUI => 1,
            Reservation::MENUNGGU_PEMBAYARAN => 2,
            Reservation::MENUNGGU_VERIFIKASI => 1,
            Reservation::SELESAI => 1,
        ])
        ->and($waiting->whereNull('ditolak_at')->sole()->batas_bayar_at->isFuture())->toBeTrue()
        ->and($waiting->whereNotNull('ditolak_at')->sole()->alasan_tolak_bukti)->not->toBeEmpty()
        ->and($reservations->firstWhere('status', Reservation::DIBATALKAN)->alasan_batal)->not->toBeEmpty()
        ->and($reservations->firstWhere('status', Reservation::SELESAI)->healthReport)->not->toBeNull()
        ->and($verifying->bukti_path)->toStartWith('storage/bukti-dp/');

    Storage::disk('public')->assertExists(str($verifying->bukti_path)->after('storage/')->toString());
    expect($reservations->toJson())->not->toMatch('/lorem|ipsum/i');

    $reservations->each(fn (Reservation $reservation) => $this->actingAs($demo)->get(route('riwayat.show', $reservation))->assertOk());
});

test('pet hotel detail shows the species, check-in and check-out limits, and the number of nights', function () {
    $reservation = Reservation::factory()->for($this->customer)->create([
        'status' => Reservation::DISETUJUI,
        'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
        'nama_hewan' => 'Bruno',
        'jenis_hewan' => 'anjing',
        'ras' => 'Golden Retriever',
        'tanggal' => '2026-12-12',
        'jam' => '09:00',
        'tanggal_checkout' => '2026-12-14',
        'jam_checkout' => '12:00',
        'jumlah_hari' => 2,
        'total_biaya' => 160000,
    ]);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertOk()
        ->assertSeeInOrder([
            'Bruno · Anjing · Golden Retriever',
            'Check-in', 'Sabtu, 12 Des 2026 · mulai 09.00',
            'Check-out', 'Senin, 14 Des 2026 · maks 12.00',
            'Total (2 malam)', 'Rp 160.000',
        ]);
});
