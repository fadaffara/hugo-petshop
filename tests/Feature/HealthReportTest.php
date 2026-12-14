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
        'berat_saat_datang' => '3,25',
        'checklist' => ['sanitasi_kuku', 'cek_telinga_kutu'],
        'catatan_groomer' => 'Lanjutkan sisir 2x seminggu.',
        'foto' => [UploadedFile::fake()->image('luna.jpg')],
    ], $overrides);
}

// --- Admin -------------------------------------------------------------------

test('only admins can open the admin Health Report page', function () {
    $this->get(route('admin.health-report.index'))->assertRedirect(route('login'));

    $this->actingAs($this->customer)
        ->get(route('admin.health-report.index'))
        ->assertForbidden();
});

test('admin page lists completed reservations with the unfilled ones first and opens the first one', function () {
    $sent = HealthReport::factory()->for(Reservation::factory()->selesai()->state(['nama_hewan' => 'Mochi']))->create();
    $pending = Reservation::factory()->selesai()->create(['nama_hewan' => 'Kiko', 'selesai_at' => now()->subDay()]);
    Reservation::factory()->create(['nama_hewan' => 'Bruno']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.health-report.index'))
        ->assertOk()
        ->assertSee('Perlu diisi &middot; 1', false)
        ->assertSeeInOrder(['Kiko · Kucing', 'Belum diisi', 'Mochi · Kucing', 'Terkirim'])
        ->assertSee('name="reservation_id" value="'.$pending->id.'"', false)
        ->assertDontSee('Bruno');

    expect($response->getContent())->toMatch('/href="'.preg_quote(route('admin.health-report.index'), '/').'"\s+data-state="active"/');

    $this->get(route('admin.health-report.index', ['q' => 'moc']))
        ->assertSee('Mochi · Kucing')
        ->assertDontSee('Kiko')
        ->assertSee(route('admin.health-report.download', $sent), false);
});

test('the form asks only for the fields in the design and the checklist that fits the service', function () {
    $grooming = Reservation::factory()->selesai()->create(['berat_kg' => 4.2]);
    $hotel = Reservation::factory()->selesai()->create(['jenis_layanan' => Reservation::LAYANAN_PET_HOTEL]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.health-report.index', ['modal' => 'isi', 'reservation_id' => $grooming->id]))
        ->assertOk()
        ->assertSee('aria-label="Berat saat datang (kg)" value="4,2"', false)
        ->assertSee('name="checklist[]" value="mandi_aromaterapi"', false)
        ->assertDontSee('value="nafsu_makan"', false);

    foreach (['foto[]', 'catatan_groomer'] as $field) {
        $response->assertSee('name="'.$field.'"', false);
    }

    foreach (['nama_groomer', 'kondisi_umum', 'temuan', 'pelunasan'] as $field) {
        $response->assertDontSee('name="'.$field.'"', false);
    }

    $this->get(route('admin.health-report.index', ['reservation_id' => $hotel->id]))
        ->assertSee('name="checklist[]" value="nafsu_makan"', false)
        ->assertDontSee('value="mandi_aromaterapi"', false);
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
        ->assertRedirect(route('admin.health-report.index', ['reservation_id' => $reservation->id]))
        ->assertSessionHas('success');

    $report = $reservation->healthReport()->sole();

    expect($report->only(['pet_id', 'user_id', 'nama_groomer', 'berat_saat_datang', 'kondisi_umum', 'checklist_perawatan', 'temuan', 'catatan_groomer', 'dibuat_oleh']))
        ->toBe([
            'pet_id' => $pet->id,
            'user_id' => $this->customer->id,
            'nama_groomer' => 'Julio Adinugroho',
            'berat_saat_datang' => 3.25,
            'kondisi_umum' => null,
            'checklist_perawatan' => ['cek_telinga_kutu', 'sanitasi_kuku'],
            'temuan' => null,
            'catatan_groomer' => 'Lanjutkan sisir 2x seminggu.',
            'dibuat_oleh' => 'Julio Adinugroho',
        ])
        ->and($report->foto_paths)->toHaveCount(4);

    foreach ($report->foto_paths as $path) {
        expect($path)->toStartWith('storage/health-reports/');
        Storage::disk('public')->assertExists(str($path)->after('storage/')->toString());
    }

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.index', ['reservation_id' => $reservation->id]))
        ->assertSee('Lanjutkan sisir 2x seminggu.')
        ->assertSee('Unduh PDF')
        ->assertDontSee('value="kirim"', false);

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertSeeInOrder(['Julio Adinugroho', '3,25 kg', 'Cek telinga &amp; kutu', 'Foto (4)', 'Lanjutkan sisir 2x seminggu.'], false)
        ->assertDontSee('Kondisi umum')
        ->assertDontSee('Tidak ada temuan');
});

test('storing a report validates checklist, weight, note, and photo', function () {
    $reservation = Reservation::factory()->selesai()->create();
    $modalUrl = route('admin.health-report.index', ['modal' => 'isi', 'reservation_id' => $reservation->id]);

    $this->actingAs($this->admin)
        ->from($modalUrl)
        ->post(route('admin.health-report.store'), [
            'reservation_id' => $reservation->id,
            'berat_saat_datang' => 'berat',
            'checklist' => ['pijat'],
        ])
        ->assertRedirect($modalUrl)
        ->assertSessionHasErrors([
            'berat_saat_datang' => 'Berat saat datang harus berupa angka.',
            'checklist.0' => 'Item checklist tidak valid.',
            'catatan_groomer' => 'Tulis catatan untuk pemilik.',
            'foto' => 'Unggah minimal 1 foto sebelum card dikirim.',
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

test('admin report detail route opens the report on the list page', function () {
    $report = HealthReport::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.show', $report))
        ->assertRedirect(route('admin.health-report.index', ['reservation_id' => $report->reservation_id]));
});

test('a draft stays hidden from the customer until it is sent', function () {
    Storage::fake('public');
    $this->travelTo(now()->startOfSecond());
    $reservation = Reservation::factory()->for($this->customer)->selesai()->create(['nama_hewan' => 'Luna']);

    $this->actingAs($this->admin)
        ->followingRedirects()
        ->post(route('admin.health-report.store'), validHealthReportPayload($reservation, ['aksi' => 'pratinjau', 'catatan_groomer' => 'Luna kooperatif.']))
        ->assertOk()
        ->assertSee('data-modal="pratinjau"', false)
        ->assertSee('Luna kooperatif.');

    $draft = $reservation->healthReportWithDraft()->sole();
    expect($draft->is_draft)->toBeTrue()->and($reservation->healthReport()->exists())->toBeFalse();
    $this->get(route('admin.health-report.download', $draft->id))->assertOk();

    $this->actingAs($this->customer)->get(route('riwayat.show', $reservation))->assertDontSee('Luna kooperatif.');
    $this->get(route('health-report.show', $draft->id))->assertNotFound();
    $this->get(route('dashboard'))->assertSee('Belum ada rapor perawatan');

    $this->travel(2)->hours();
    $this->actingAs($this->admin)
        ->patch(route('admin.health-report.kirim', $reservation))
        ->assertRedirect(route('admin.health-report.index', ['reservation_id' => $reservation->id]));

    expect($reservation->healthReport()->sole()->created_at->equalTo(now()))->toBeTrue();

    $this->actingAs($this->customer)
        ->get(route('riwayat.show', $reservation))
        ->assertSee('Layanan selesai, Health Report sudah tersedia')
        ->assertSee('Luna kooperatif.');
    $this->get(route('dashboard'))->assertSee('Luna · '.now()->locale('id')->translatedFormat('j M Y'));
});

test('an incomplete draft can be saved but not sent', function () {
    $reservation = Reservation::factory()->selesai()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.health-report.store'), ['reservation_id' => $reservation->id, 'aksi' => 'draf'])
        ->assertSessionHasNoErrors();

    $this->patch(route('admin.health-report.kirim', $reservation))
        ->assertRedirect(route('admin.health-report.index', ['reservation_id' => $reservation->id]))
        ->assertSessionHasErrors(['catatan_groomer', 'foto']);

    expect($reservation->healthReport()->exists())->toBeFalse();
});

test('photos of a draft can be replaced without exceeding four', function () {
    Storage::fake('public');
    $reservation = Reservation::factory()->selesai()->create();
    $photos = fn (int $count) => array_map(fn (int $i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, $count));
    $saveDraft = fn (array $input) => $this->actingAs($this->admin)
        ->post(route('admin.health-report.store'), validHealthReportPayload($reservation, ['aksi' => 'draf', ...$input]));

    $saveDraft(['foto' => $photos(3)])->assertSessionHasNoErrors();
    [$removed, $second, $third] = $reservation->healthReportWithDraft()->sole()->foto_paths;

    $saveDraft(['foto' => $photos(2)])->assertSessionHasErrors(['foto' => 'Unggah maksimal 4 foto.']);
    $saveDraft(['foto' => $photos(2), 'hapus_foto' => [$removed]])->assertSessionDoesntHaveErrors();

    expect($reservation->healthReportWithDraft()->sole()->foto_paths)->toHaveCount(4)->toContain($second, $third)->not->toContain($removed);
    Storage::disk('public')->assertMissing(str($removed)->after('storage/')->toString());
});

test('only admins can download the report card', function () {
    $report = HealthReport::factory()
        ->for(Reservation::factory()->for($this->customer)->selesai()->state(['nama_hewan' => 'Luna']))
        ->create();

    $this->actingAs($this->admin)
        ->get(route('admin.health-report.download', $report))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="health-report-luna-'.strtolower($report->nomor()).'.html"')
        ->assertSee('data-healthy-report-card', false)
        ->assertSee($report->nomorCard());

    $this->actingAs($this->customer)->get(route('admin.health-report.download', $report))->assertForbidden();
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
        ->assertSeeInOrder(['Health Report Card', 'Luna &middot; Grooming &middot;', 'Kondisi umum', 'Perlu perhatian', 'Kutu ringan di area leher.', 'Sisir rutin di rumah.'], false)
        ->assertDontSee('<script', false);
});

test('customers download the same Healthy Report Card as admin, turned into a PDF in the browser', function () {
    $report = HealthReport::factory()
        ->for(Reservation::factory()->for($this->customer)->selesai()->state(['nama_hewan' => 'Luna']))
        ->create();

    $this->actingAs($this->customer)
        ->get(route('health-report.download', $report))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="health-report-luna-'.strtolower($report->nomor()).'.html"')
        ->assertSee('data-healthy-report-card', false)
        ->assertSee($report->catatan_groomer);

    $this->get(route('riwayat.show', $report->reservation_id))
        ->assertSee('data-download-pdf="health-report-luna-'.strtolower($report->nomor()).'.pdf"', false)
        ->assertSee('Unduh PDF');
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
