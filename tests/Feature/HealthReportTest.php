<?php

use App\Models\HealthReport;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Julio Adinugroho']);
    $this->customer = User::factory()->create(['role' => 'user']);
});

/**
 * @return array<string, mixed>
 */
function validHealthReportPayload(Reservation $reservation, array $overrides = []): array
{
    return array_replace([
        'reservation_id' => $reservation->id,
        'nama_groomer' => 'Dimas',
        'berat_saat_datang' => '3.25',
        'kondisi_umum' => HealthReport::KONDISI_PERLU_PERHATIAN,
        'checklist' => ['potong_kuku', 'bersih_telinga', 'sisir_bulu'],
        'temuan' => 'Ada sedikit ketombe di punggung.',
        'catatan_groomer' => 'Lanjutkan sisir 2x seminggu.',
    ], $overrides);
}

// --- Admin -------------------------------------------------------------------

test('only admins can open the admin Health Report page', function () {
    $this->get(route('admin.health-report.index'))->assertRedirect(route('login'));

    $this->actingAs($this->customer)
        ->get(route('admin.health-report.index'))
        ->assertForbidden();
});

test('admin page summarises completed reservations and marks Health Report active without script', function () {
    Reservation::factory()->selesai()->count(2)->create();
    HealthReport::factory()->create();
    Reservation::factory()->create();

    $response = $this->actingAs($this->admin)
        ->get(route('admin.health-report.index'))
        ->assertOk()
        ->assertViewHas('summary', ['selesai' => 3, 'belum' => 2, 'sudah' => 1, 'bulan_ini' => 1])
        ->assertDontSee('<script', false);

    expect($response->getContent())->toMatch('/href="'.preg_quote(route('admin.health-report.index'), '/').'"\s+data-state="active"/');
});

test('status filter shows reservations with or without a report', function () {
    Reservation::factory()->selesai()->create(['kode_booking' => 'GRM-261216-TODO']);
    HealthReport::factory()->for(Reservation::factory()->selesai()->state(['kode_booking' => 'GRM-261216-DONE']))->create();
    Reservation::factory()->create(['kode_booking' => 'GRM-261216-AKTF']);

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.index', ['status' => 'belum']))
        ->assertSee('GRM-261216-TODO')
        ->assertDontSee('GRM-261216-DONE')
        ->assertDontSee('GRM-261216-AKTF');

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.index', ['status' => 'sudah']))
        ->assertSee('GRM-261216-DONE')
        ->assertDontSee('GRM-261216-TODO');
});

test('fill modal offers every Health Report Card field for a completed reservation without a report', function () {
    $pending = Reservation::factory()->selesai()->create(['berat_kg' => 4.2]);
    $reported = HealthReport::factory()->create()->reservation;
    $active = Reservation::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.index', ['modal' => 'isi', 'reservation_id' => $pending->id]))
        ->assertOk()
        ->assertSee('data-modal="isi"', false)
        ->assertSee('name="reservation_id" value="'.$pending->id.'"', false)
        ->assertSee('name="nama_groomer"', false)
        ->assertSee('name="berat_saat_datang" type="number" step="0.01" min="0.1" max="99.99" inputmode="decimal" value="4.2"', false)
        ->assertSee('name="kondisi_umum"', false)
        ->assertSee('name="checklist[]" value="mandi"', false)
        ->assertSee('name="checklist[]" value="sisir_bulu"', false)
        ->assertSee('name="temuan"', false)
        ->assertSee('name="foto[]" type="file" multiple', false)
        ->assertSee('name="catatan_groomer"', false);

    foreach ([$reported, $active] as $reservation) {
        $this->actingAs($this->admin)
            ->get(route('admin.health-report.index', ['modal' => 'isi', 'reservation_id' => $reservation->id]))
            ->assertOk()
            ->assertDontSee('data-modal="isi"', false);
    }
});

test('admin stores a report with up to four photos, copying pet and owner from the reservation', function () {
    Storage::fake('public');
    $pet = Pet::create([
        'user_id' => $this->customer->id,
        'name' => 'Luna',
        'species' => 'Kucing',
        'gender' => 'Betina',
        'breed' => 'Domestik',
        'weight_kg' => 3.2,
        'hotel_size' => 'Kucing',
    ]);
    $reservation = Reservation::factory()->for($this->customer)->for($pet)->selesai()->create(['nama_hewan' => 'Luna']);

    $this->actingAs($this->admin)
        ->post(route('admin.health-report.store'), validHealthReportPayload($reservation, [
            'foto' => [
                UploadedFile::fake()->image('1.png'),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ],
        ]))
        ->assertRedirect(route('admin.health-report.index', ['modal' => 'lihat', 'reservation_id' => $reservation->id]))
        ->assertSessionHas('success');

    $report = $reservation->healthReport()->sole();

    expect($report->only(['pet_id', 'user_id', 'nama_groomer', 'berat_saat_datang', 'kondisi_umum', 'checklist_perawatan', 'temuan', 'catatan_groomer', 'dibuat_oleh']))
        ->toBe([
            'pet_id' => $pet->id,
            'user_id' => $this->customer->id,
            'nama_groomer' => 'Dimas',
            'berat_saat_datang' => 3.25,
            'kondisi_umum' => 'perlu_perhatian',
            'checklist_perawatan' => ['potong_kuku', 'bersih_telinga', 'sisir_bulu'],
            'temuan' => 'Ada sedikit ketombe di punggung.',
            'catatan_groomer' => 'Lanjutkan sisir 2x seminggu.',
            'dibuat_oleh' => 'Julio Adinugroho',
        ])
        ->and($report->foto_paths)->toHaveCount(4);

    foreach ($report->foto_paths as $path) {
        expect($path)->toStartWith('storage/health-reports/');
        Storage::disk('public')->assertExists(str($path)->after('storage/')->toString());
    }

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.index', ['modal' => 'lihat', 'reservation_id' => $reservation->id]))
        ->assertSee('data-modal="lihat"', false)
        ->assertSee('data-health-report-card', false)
        ->assertSeeInOrder(['Dimas', '3,25 kg', 'Perlu perhatian', 'Ada sedikit ketombe di punggung.', 'Foto (4)', 'Lanjutkan sisir 2x seminggu.']);
});

test('storing a report validates groomer, condition, checklist, weight, and note', function () {
    $reservation = Reservation::factory()->selesai()->create();
    $modalUrl = route('admin.health-report.index', ['modal' => 'isi', 'reservation_id' => $reservation->id]);

    $this->actingAs($this->admin)
        ->from($modalUrl)
        ->post(route('admin.health-report.store'), [
            'reservation_id' => $reservation->id,
            'kondisi_umum' => 'sakit',
            'berat_saat_datang' => 'berat',
            'checklist' => ['pijat'],
        ])
        ->assertRedirect($modalUrl)
        ->assertSessionHasErrors([
            'nama_groomer' => 'Tulis nama groomer yang menangani.',
            'kondisi_umum' => 'Pilihan kondisi umum tidak valid.',
            'berat_saat_datang' => 'Berat saat datang harus berupa angka.',
            'checklist.0' => 'Item checklist perawatan tidak valid.',
            'catatan_groomer' => 'Tulis catatan groomer untuk pemilik.',
        ]);

    expect(HealthReport::query()->count())->toBe(0);
});

test('a report accepts at most four JPG or PNG photos', function (array $photos, string $field, string $message) {
    Storage::fake('public');
    $reservation = Reservation::factory()->selesai()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.health-report.store'), validHealthReportPayload($reservation, ['foto' => $photos]))
        ->assertSessionHasErrors([$field => $message]);

    expect(HealthReport::query()->count())->toBe(0);
})->with([
    'five photos' => [fn () => array_map(fn (int $i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, 5)), 'foto', 'Unggah maksimal 4 foto.'],
    'pdf file' => [fn () => [UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')], 'foto.0', 'Setiap foto harus berupa gambar.'],
]);

test('a report cannot be stored for an unfinished reservation or twice', function () {
    $active = Reservation::factory()->create();
    $reported = HealthReport::factory()->create()->reservation;

    foreach ([$active, $reported] as $reservation) {
        $this->actingAs($this->admin)
            ->post(route('admin.health-report.store'), validHealthReportPayload($reservation))
            ->assertRedirect(route('admin.health-report.index'))
            ->assertSessionHas('error');
    }

    expect(HealthReport::query()->count())->toBe(1);
});

test('admin report detail route opens the view modal', function () {
    $report = HealthReport::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.show', $report))
        ->assertRedirect(route('admin.health-report.index', ['modal' => 'lihat', 'reservation_id' => $report->reservation_id]));
});

// --- Pelanggan ----------------------------------------------------------------

test('customers get a printable Health Report Card without script', function () {
    $report = HealthReport::factory()
        ->for(Reservation::factory()->for($this->customer)->selesai()->state(['nama_hewan' => 'Luna']))
        ->perluPerhatian()
        ->create(['catatan_groomer' => 'Sisir rutin di rumah.']);

    $this->actingAs($this->customer)
        ->get(route('health-report.show', $report))
        ->assertOk()
        ->assertSee('Rapor perawatan Luna')
        ->assertSee('Simpan sebagai PDF')
        ->assertSee(route('health-report.download', $report), false)
        ->assertSeeInOrder(['Health Report Card', $report->nomor(), 'Kondisi umum', 'Perlu perhatian', 'Kutu ringan di area leher.', 'Sisir rutin di rumah.'])
        ->assertDontSee('<script', false);
});

test('customers can download their Health Report Card as an HTML file', function () {
    $report = HealthReport::factory()
        ->for(Reservation::factory()->for($this->customer)->selesai()->state(['nama_hewan' => 'Luna']))
        ->create();

    $this->actingAs($this->customer)
        ->get(route('health-report.download', $report))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="health-report-luna-'.strtolower($report->nomor()).'.html"')
        ->assertSee('data-health-report-card', false)
        ->assertDontSee('Simpan sebagai PDF');
});

test('customers cannot open or download another customer report', function () {
    $report = HealthReport::factory()
        ->for(Reservation::factory()->for(User::factory()->create(['role' => 'user']))->selesai())
        ->create();

    $this->actingAs($this->customer)->get(route('health-report.show', $report))->assertNotFound();
    $this->actingAs($this->customer)->get(route('health-report.download', $report))->assertNotFound();
});

test('the latest report shortcut opens the completed reservation holding the newest report or falls back to completed history', function () {
    $this->actingAs($this->customer)
        ->get(route('health-report.index'))
        ->assertRedirect(route('riwayat.index', ['status' => Reservation::SELESAI]))
        ->assertSessionHas('info');

    HealthReport::factory()->for(Reservation::factory()->for($this->customer)->selesai())->create(['created_at' => now()->subDay()]);
    $latest = HealthReport::factory()->for(Reservation::factory()->for($this->customer)->selesai())->create();
    HealthReport::factory()->for(Reservation::factory()->for(User::factory()->create(['role' => 'user']))->selesai())->create(['created_at' => now()->addMinute()]);

    $this->actingAs($this->customer)
        ->get(route('health-report.index'))
        ->assertRedirect(route('riwayat.show', $latest->reservation_id));
});

test('the customer dashboard card summarises the latest report and links to it', function () {
    HealthReport::factory()
        ->for(Reservation::factory()->for($this->customer)->selesai()->state(['nama_hewan' => 'Luna']))
        ->create(['created_at' => '2026-12-15 10:00:00']);

    $this->actingAs($this->customer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('health-report.index'), false)
        ->assertSee('Luna · 15 Des 2026');
});
