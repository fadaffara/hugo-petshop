<?php

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Audit end-to-end fitur pelanggan: Anabul Saya, Buat Reservasi (tahap 1–4), Riwayat, dan Beranda.
 * Waktu dibekukan pada Senin 14 Des 2026 07.00 WIB (sebelum toko buka).
 */
beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-14 07:00:00', 'Asia/Jakarta'));

    $this->owner = User::factory()->create(['role' => 'user', 'phone' => '081234567890']);
    $this->stranger = User::factory()->create(['role' => 'user']);
});

function auditPet(User $user, array $overrides = []): Pet
{
    $pet = $user->pets()->make(array_replace([
        'name' => 'Luna',
        'species' => 'Kucing',
        'gender' => 'Betina',
        'breed' => 'Persia',
        'weight_kg' => 3.5,
        'notes' => 'Takut hair dryer',
    ], $overrides));
    $pet->forceFill(['age_years' => 2, 'hotel_size' => Pet::resolveHotelSize($pet->species, (float) $pet->weight_kg)])->save();

    return $pet;
}

function auditGroomingService(array $overrides = []): Service
{
    return Service::create(array_replace([
        'name' => 'Paket Kucing',
        'category' => 'grooming',
        'target_pet' => 'Kucing',
        'price' => 65000,
        'dp_amount' => 20000,
    ], $overrides));
}

function auditPetHotelService(): Service
{
    return Service::create([
        'name' => 'Pet Hotel',
        'category' => 'pet-hotel',
        'target_pet' => 'Anjing & Kucing',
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
function auditGroomingPayload(Pet $pet, Service $service, array $overrides = []): array
{
    return array_replace([
        'service_id' => $service->id,
        'pet_id' => $pet->id,
        'tanggal' => '2026-12-15',
        'jam' => '10:00',
        'ada_kutu' => '0',
        'galak_agresif' => '0',
        'aksi' => 'bayar_nanti',
    ], $overrides);
}

/**
 * @return array<string, mixed>
 */
function auditPetPayload(array $overrides = []): array
{
    return array_replace([
        'name' => 'Bruno',
        'species' => 'Anjing',
        'gender' => 'Jantan',
        'breed' => 'Golden Retriever',
        'age' => '3',
        'weight_kg' => '5,6',
    ], $overrides);
}

// --- 1. Otorisasi (IDOR) -------------------------------------------------------

test('a customer cannot open, edit, or delete another customer pet', function () {
    $strangerPet = auditPet($this->stranger, ['name' => 'Milik Orang']);

    $this->actingAs($this->owner)->get(route('anabul.edit', $strangerPet))->assertForbidden();
    $this->actingAs($this->owner)->put(route('anabul.update', $strangerPet), auditPetPayload(['name' => 'Dibajak']))->assertForbidden();
    $this->actingAs($this->owner)->delete(route('anabul.destroy', $strangerPet))->assertForbidden();

    expect($strangerPet->fresh())->not->toBeNull()
        ->name->toBe('Milik Orang');

    $this->actingAs($this->owner)->get(route('anabul.index'))->assertOk()->assertDontSee('Milik Orang');
});

test('a stranger pet_id is ignored in the wizard URL and refused when posted', function () {
    $service = auditGroomingService();
    $strangerPet = auditPet($this->stranger, ['name' => 'Milik Orang']);

    $this->actingAs($this->owner)
        ->get(route('grooming.create', ['step' => 2, 'pet_id' => $strangerPet->id]))
        ->assertOk()
        ->assertViewHas('step', 1)
        ->assertViewHas('selectedPet', null)
        ->assertDontSee('Milik Orang');

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), auditGroomingPayload($strangerPet, $service))
        ->assertSessionHasErrors(['pet_id' => 'Anabul tidak ditemukan di akun kamu.']);

    expect(Reservation::query()->count())->toBe(0);
});

test('a customer cannot open another customer reservation or send its payment proof', function () {
    Storage::fake('public');
    $strangerReservation = Reservation::factory()->for($this->stranger)->menungguPembayaran()->create();

    $this->actingAs($this->owner)->get(route('riwayat.show', $strangerReservation))->assertNotFound();
    $this->actingAs($this->owner)
        ->post(route('riwayat.bukti-dp', $strangerReservation), ['payment_proof' => UploadedFile::fake()->image('bukti.jpg')])
        ->assertNotFound();

    expect($strangerReservation->fresh())
        ->status->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->bukti_path->toBeNull();
});

// --- 2. Anabul Saya ------------------------------------------------------------

test('adding a pet accepts a comma or dot decimal weight and stores the photo on the public disk', function (string $weight) {
    Storage::fake('public');

    $this->actingAs($this->owner)
        ->post(route('anabul.store'), auditPetPayload(['weight_kg' => $weight, 'photo_path' => UploadedFile::fake()->image('bruno.jpg')]))
        ->assertRedirect(route('anabul.index'))
        ->assertSessionHasNoErrors();

    $pet = Pet::query()->where('user_id', $this->owner->id)->sole();

    expect((float) $pet->weight_kg)->toBe(5.6)
        ->and($pet->age_years)->toBe(3)
        ->and($pet->photo_path)->toStartWith('storage/pets/');

    Storage::disk('public')->assertExists(substr($pet->photo_path, 8));
})->with(['koma' => '5,6', 'titik' => '5.6']);

test('pet validation rejects an unknown species or gender, a non numeric or negative age, a zero weight, and a large photo', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('anabul.store'), auditPetPayload($overrides))
        ->assertSessionHasErrors($field);

    $this->actingAs($this->owner)
        ->put(route('anabul.update', auditPet($this->owner)), auditPetPayload($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'jenis kelinci' => [['species' => 'Kelinci'], 'species'],
    'gender tidak dikenal' => [['gender' => 'Tidak tahu'], 'gender'],
    'umur huruf' => [['age' => 'dua'], 'age'],
    'umur negatif' => [['age' => '-2'], 'age'],
    'berat nol' => [['weight_kg' => '0'], 'weight_kg'],
    'foto lebih dari 2 MB' => [fn () => ['photo_path' => UploadedFile::fake()->image('besar.jpg')->size(2049)], 'photo_path'],
]);

test('a pet tied to an active reservation is kept with an informative message', function (string $status) {
    $pet = auditPet($this->owner);
    $reservation = Reservation::factory()->for($this->owner)->create(['pet_id' => $pet->id, 'status' => $status]);

    $this->actingAs($this->owner)
        ->delete(route('anabul.destroy', $pet))
        ->assertRedirect(route('anabul.index'))
        ->assertSessionHasErrors(['pet' => "{$pet->name} masih punya reservasi aktif, jadi belum bisa dihapus. Hapus setelah reservasinya selesai atau dibatalkan."]);

    $this->actingAs($this->owner)
        ->followingRedirects()
        ->delete(route('anabul.destroy', $pet))
        ->assertOk()
        ->assertSee('masih punya reservasi aktif');

    expect($pet->fresh())->not->toBeNull()
        ->and($reservation->fresh()->pet_id)->toBe($pet->id);
})->with([Reservation::MENUNGGU_PEMBAYARAN, Reservation::MENUNGGU_VERIFIKASI, Reservation::DISETUJUI]);

test('a pet without an active reservation is deleted together with its photo', function () {
    Storage::fake('public');
    Storage::disk('public')->put('pets/luna.jpg', 'foto');
    $pet = auditPet($this->owner);
    $pet->forceFill(['photo_path' => 'storage/pets/luna.jpg'])->save();
    Reservation::factory()->for($this->owner)->selesai()->create(['pet_id' => $pet->id]);

    $this->actingAs($this->owner)
        ->delete(route('anabul.destroy', $pet))
        ->assertRedirect(route('anabul.index'))
        ->assertSessionHas('success');

    expect($pet->fresh())->toBeNull();
    Storage::disk('public')->assertMissing('pets/luna.jpg');
});

// --- 3. Buat Reservasi ---------------------------------------------------------

test('step 2 cannot be reached without choosing an own pet', function () {
    auditPet($this->owner, ['name' => 'Luna']);
    auditPet($this->owner, ['name' => 'Mochi']);

    $this->actingAs($this->owner)
        ->get(route('grooming.create', ['step' => 2]))
        ->assertViewHas('step', 1)
        ->assertSee('Pilih anabul untuk reservasi ini.');
});

test('the add pet modal saves the pet and selects it on step 1', function () {
    $this->actingAs($this->owner)
        ->post(route('grooming.pets.store'), [
            'name' => 'Kopi', 'species' => 'Kucing', 'gender' => 'Jantan', 'breed' => 'Domestik',
            'age_years' => '1', 'weight_kg' => '3,2', 'layanan' => 'grooming',
        ])
        ->assertRedirect();

    $pet = Pet::query()->where('user_id', $this->owner->id)->sole();

    $this->actingAs($this->owner)
        ->get(route('grooming.create', ['step' => 1, 'pet_id' => $pet->id]))
        ->assertViewHas('selectedPet', fn (?Pet $selected) => $selected?->is($pet));
});

test('step 2 only offers grooming packages matching the pet species and a mismatched package is refused', function () {
    $cat = auditPet($this->owner);
    $catPackage = auditGroomingService(['name' => 'Paket Kucing']);
    $dogPackage = auditGroomingService(['name' => 'Paket Anjing', 'target_pet' => 'Anjing']);

    $this->actingAs($this->owner)
        ->get(route('grooming.create', ['step' => 2, 'pet_id' => $cat->id]))
        ->assertViewHas('matchingServices', fn ($services) => $services->pluck('id')->all() === [$catPackage->id]);

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), auditGroomingPayload($cat, $dogPackage))
        ->assertSessionHasErrors('service_id');
});

test('grooming slots during the break, outside opening hours, on closed dates, when full, or already past are refused', function (Closure $prepare, array $overrides) {
    $pet = auditPet($this->owner);
    $service = auditGroomingService();
    $prepare($service);

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), auditGroomingPayload($pet, $service, $overrides))
        ->assertSessionHasErrors();

    expect(Reservation::query()->where('user_id', $this->owner->id)->count())->toBe(0);
})->with([
    'jam istirahat 12.00' => [fn () => null, ['jam' => '12:00']],
    'sebelum buka 08.00' => [fn () => null, ['jam' => '08:00']],
    'setelah slot terakhir Senin–Sabtu 19.00' => [fn () => null, ['jam' => '19:00']],
    'setelah slot terakhir Minggu 16.00' => [fn () => null, ['tanggal' => '2026-12-20', 'jam' => '16:00']],
    'tanggal ditutup admin' => [fn () => ScheduleClosure::create(['tanggal' => '2026-12-15', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Libur']), []],
    'slot penuh' => [fn (Service $service) => Reservation::factory()->count(ScheduleSetting::current()->kuota_grooming_per_jam)->create([
        'service_id' => $service->id, 'tanggal' => '2026-12-15', 'jam' => '10:00', 'status' => Reservation::DISETUJUI,
    ]), []],
    'tanggal kemarin' => [fn () => null, ['tanggal' => '2026-12-13']],
    'jam yang sudah lewat hari ini (WIB)' => [fn () => test()->travelTo(Carbon::parse('2026-12-14 11:30:00', 'Asia/Jakarta')), ['tanggal' => '2026-12-14', 'jam' => '10:00']],
]);

test('pet hotel prices each category per night and stores total, deposit, and balance exactly', function (array $petOverrides, string $size, int $rate) {
    auditPetHotelService();
    $pet = auditPet($this->owner, $petOverrides);

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), [
            'layanan' => 'pet-hotel', 'pet_id' => $pet->id, 'checkin' => '2026-12-15', 'checkout' => '2026-12-18',
            'syarat_disetujui' => '1', 'aksi' => 'bayar_nanti',
        ])
        ->assertSessionHasNoErrors();

    expect(Reservation::query()->sole())
        ->ukuran->toBe($size)
        ->harga_satuan->toBe($rate)
        ->jumlah_hari->toBe(3)
        ->total_biaya->toBe($rate * 3)
        ->nominal_dp->toBe(25000)
        ->sisa_bayar->toBe($rate * 3 - 25000);
})->with([
    'kucing' => [['species' => 'Kucing', 'weight_kg' => 4.2], 'kucing', 45000],
    'anjing small < 4 kg' => [['species' => 'Anjing', 'weight_kg' => 3.9], 'small', 40000],
    'anjing medium 4–10 kg' => [['species' => 'Anjing', 'weight_kg' => 10], 'medium', 60000],
    'anjing large > 10 kg' => [['species' => 'Anjing', 'weight_kg' => 10.5], 'large', 80000],
]);

test('pet hotel needs a check-out at least one night later, accepted terms, and a free cage every night', function (Closure $prepare, array $overrides, string $field) {
    $service = auditPetHotelService();
    $pet = auditPet($this->owner, ['species' => 'Anjing', 'weight_kg' => 6]);
    $prepare($service);

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), array_replace([
            'layanan' => 'pet-hotel', 'pet_id' => $pet->id, 'checkin' => '2026-12-15', 'checkout' => '2026-12-17',
            'syarat_disetujui' => '1', 'aksi' => 'bayar_nanti',
        ], $overrides))
        ->assertSessionHasErrors($field);

    expect(Reservation::query()->where('user_id', $this->owner->id)->count())->toBe(0);
})->with([
    'check-out sama dengan check-in' => [fn () => null, ['checkout' => '2026-12-15'], 'checkout'],
    'syarat belum dicentang' => [fn () => null, ['syarat_disetujui' => '0'], 'syarat_disetujui'],
    'kandang anjing penuh di malam yang bertabrakan' => [fn (Service $service) => Reservation::factory()
        ->count(ScheduleSetting::current()->kapasitas_anjing)
        ->create([
            'service_id' => $service->id, 'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL, 'jenis_hewan' => 'anjing',
            'tanggal' => '2026-12-16', 'tanggal_checkout' => '2026-12-19', 'status' => Reservation::DISETUJUI,
        ]), [], 'checkin'],
]);

test('pet hotel stays on step 3 until the boarding terms are accepted', function () {
    auditPetHotelService();
    $pet = auditPet($this->owner, ['species' => 'Anjing', 'weight_kg' => 6]);
    $query = ['layanan' => 'pet-hotel', 'pet_id' => $pet->id, 'checkin' => '2026-12-15', 'checkout' => '2026-12-17', 'step' => 4];

    $this->actingAs($this->owner)->get(route('grooming.create', $query))->assertViewHas('step', 3);
    $this->actingAs($this->owner)->get(route('grooming.create', $query + ['syarat_disetujui' => 1]))->assertViewHas('step', 4);
});

test('the owner note is prefilled from Anabul Saya and editing it never changes the pet record', function () {
    $pet = auditPet($this->owner, ['notes' => 'Takut hair dryer']);
    $service = auditGroomingService();

    $this->actingAs($this->owner)
        ->get(route('grooming.create', ['step' => 3, 'pet_id' => $pet->id, 'service_id' => $service->id, 'tanggal' => '2026-12-15', 'jam' => '10:00']))
        ->assertViewHas('wizard', fn (array $wizard) => $wizard['catatan_pemilik'] === 'Takut hair dryer');

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), auditGroomingPayload($pet, $service, ['catatan_pemilik' => 'Khusus kali ini potong pendek']))
        ->assertSessionHasNoErrors();

    expect(Reservation::query()->sole()->catatan_pemilik)->toBe('Khusus kali ini potong pendek')
        ->and($pet->fresh()->notes)->toBe('Takut hair dryer');
});

test('switching the step 4 payment method keeps every choice from steps 1 to 3', function (string $method) {
    $pet = auditPet($this->owner);
    $service = auditGroomingService();

    $response = $this->actingAs($this->owner)
        ->get(route('grooming.create', [
            'step' => 4, 'pet_id' => $pet->id, 'service_id' => $service->id, 'tanggal' => '2026-12-15', 'jam' => '10:00',
            'ada_kutu' => 1, 'catatan_pemilik' => 'Potong pendek', 'metode_bayar' => $method,
        ]))
        ->assertViewHas('step', 4);

    $response->assertSee('name="pet_id" value="'.$pet->id.'"', false)
        ->assertSee('name="service_id" value="'.$service->id.'"', false)
        ->assertSee('name="tanggal" value="2026-12-15"', false)
        ->assertSee('name="jam" value="10:00"', false)
        ->assertSee('Potong pendek');
})->with(['qris', 'transfer']);

test('pay later stores Menunggu Pembayaran with a WIB deadline and holds the slot', function () {
    $pet = auditPet($this->owner);
    $service = auditGroomingService();
    $remainingBefore = collect(ScheduleSetting::current()->groomingAvailability(Carbon::parse('2026-12-15'))['slot'])->firstWhere('jam', '10:00')['sisa'];

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), auditGroomingPayload($pet, $service, ['aksi' => 'bayar_nanti']))
        ->assertSessionHasNoErrors();

    $reservation = Reservation::query()->sole();
    $remainingAfter = collect(ScheduleSetting::current()->groomingAvailability(Carbon::parse('2026-12-15'))['slot'])->firstWhere('jam', '10:00')['sisa'];

    expect($reservation->status)->toBe(Reservation::MENUNGGU_PEMBAYARAN)
        ->and($reservation->batas_bayar_at->isAfter(now()))->toBeTrue()
        ->and($reservation->batas_bayar_at->timezoneName)->toBe('Asia/Jakarta')
        ->and($remainingAfter)->toBe($remainingBefore - 1);
});

test('send proof needs a JPG or PNG of at most 2 MB, then stores Menunggu Verifikasi and holds the slot', function () {
    Storage::fake('public');
    $pet = auditPet($this->owner);
    $service = auditGroomingService();

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), auditGroomingPayload($pet, $service, ['aksi' => 'kirim_bukti', 'bukti_bayar' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')]))
        ->assertSessionHasErrors('bukti_bayar');
    $this->actingAs($this->owner)
        ->post(route('grooming.store'), auditGroomingPayload($pet, $service, ['aksi' => 'kirim_bukti', 'bukti_bayar' => UploadedFile::fake()->image('bukti.jpg')->size(2049)]))
        ->assertSessionHasErrors('bukti_bayar');

    expect(Reservation::query()->count())->toBe(0);

    $this->actingAs($this->owner)
        ->post(route('grooming.store'), auditGroomingPayload($pet, $service, ['aksi' => 'kirim_bukti', 'metode_bayar' => 'qris', 'bukti_bayar' => UploadedFile::fake()->image('bukti.png')]))
        ->assertSessionHasNoErrors();

    $reservation = Reservation::query()->sole();
    $slot = collect(ScheduleSetting::current()->groomingAvailability(Carbon::parse('2026-12-15'))['slot'])->firstWhere('jam', '10:00');

    expect($reservation->status)->toBe(Reservation::MENUNGGU_VERIFIKASI)
        ->and($reservation->metode_bayar)->toBe('qris')
        ->and($slot['terisi'])->toBe(1);
    Storage::disk('public')->assertExists(substr($reservation->bukti_path, 8));
});

// --- 4. Riwayat & Beranda ------------------------------------------------------

test('riwayat filters count and list every status group accurately', function () {
    Reservation::factory()->for($this->owner)->menungguPembayaran()->create(['kode_booking' => 'A-WAIT']);
    Reservation::factory()->for($this->owner)->buktiDitolak()->create(['kode_booking' => 'A-TOLAK']);
    Reservation::factory()->for($this->owner)->menungguVerifikasi()->create(['kode_booking' => 'A-CEK']);
    Reservation::factory()->for($this->owner)->create(['kode_booking' => 'A-OKE']);
    Reservation::factory()->for($this->owner)->selesai()->create(['kode_booking' => 'S-DONE']);
    Reservation::factory()->for($this->owner)->dibatalkan()->create(['kode_booking' => 'B-BATAL']);
    Reservation::factory()->for($this->stranger)->create(['kode_booking' => 'X-ORANG']);

    $expected = [
        'semua' => ['A-WAIT', 'A-TOLAK', 'A-CEK', 'A-OKE', 'S-DONE', 'B-BATAL'],
        'aktif' => ['A-WAIT', 'A-TOLAK', 'A-CEK', 'A-OKE'],
        'selesai' => ['S-DONE'],
        'dibatalkan' => ['B-BATAL'],
    ];

    foreach ($expected as $filter => $codes) {
        $this->actingAs($this->owner)
            ->get(route('riwayat.index', ['status' => $filter]))
            ->assertViewHas('counts', fn ($counts) => $counts->all() === ['semua' => 6, 'aktif' => 4, 'selesai' => 1, 'dibatalkan' => 1])
            ->assertViewHas('reservations', fn ($reservations) => collect($reservations->items())->pluck('kode_booking')->sort()->values()->all() === collect($codes)->sort()->values()->all());
    }
});

test('uploading a proof moves new, rejected, and awaiting verification reservations to Menunggu Verifikasi with method and WIB time', function (string $state, ?string $method, string $expectedMethod) {
    Storage::fake('public');
    $reservation = match ($state) {
        'baru' => Reservation::factory()->for($this->owner)->menungguPembayaran()->create(),
        'ditolak' => Reservation::factory()->for($this->owner)->buktiDitolak()->create(['metode_bayar' => 'transfer_bank']),
        'ganti bukti' => Reservation::factory()->for($this->owner)->menungguVerifikasi()->create(['metode_bayar' => 'qris']),
    };
    $previousProof = $reservation->bukti_path;

    $this->actingAs($this->owner)
        ->post(route('riwayat.bukti-dp', $reservation), array_filter(['payment_proof' => UploadedFile::fake()->image('baru.png'), 'metode_bayar' => $method]))
        ->assertRedirect(route('riwayat.show', $reservation))
        ->assertSessionHas('success');

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::MENUNGGU_VERIFIKASI)
        ->and($reservation->metode_bayar)->toBe($expectedMethod)
        ->and($reservation->bukti_path)->not->toBe($previousProof)
        ->and($reservation->bukti_uploaded_at->equalTo(now()))->toBeTrue()
        ->and($reservation->bukti_uploaded_at->timezoneName)->toBe('Asia/Jakarta');
})->with([
    'baru via transfer' => ['baru', 'transfer', 'transfer_bank'],
    'ditolak lalu upload ulang' => ['ditolak', null, 'transfer_bank'],
    'ganti bukti saat verifikasi' => ['ganti bukti', null, 'qris'],
]);

test('the upload endpoint refuses a forged POST once the reservation is approved, cancelled, or finished', function (string $factoryState) {
    Storage::fake('public');
    $factory = Reservation::factory()->for($this->owner);
    $reservation = ($factoryState === 'disetujui' ? $factory : $factory->{$factoryState}())->create();
    $before = $reservation->only(['status', 'bukti_path', 'bukti_uploaded_at']);

    $this->actingAs($this->owner)
        ->post(route('riwayat.bukti-dp', $reservation), ['payment_proof' => UploadedFile::fake()->image('paksa.png')])
        ->assertRedirect(route('riwayat.show', $reservation))
        ->assertSessionHas('error');

    expect($reservation->fresh()->only(['status', 'bukti_path', 'bukti_uploaded_at']))->toEqual($before);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with(['disetujui', 'dibatalkan', 'selesai']);

test('the ganti bukti form only opens while the proof awaits verification', function () {
    $verifying = Reservation::factory()->for($this->owner)->menungguVerifikasi()->create();
    $approved = Reservation::factory()->for($this->owner)->create();

    $this->actingAs($this->owner)->get(route('riwayat.show', [$verifying, 'ganti_bukti' => 1]))->assertSee('data-form="bukti-dp"', false);
    $this->actingAs($this->owner)->get(route('riwayat.show', [$approved, 'ganti_bukti' => 1]))->assertDontSee('data-form="bukti-dp"', false);
});

test('beranda shows the nearest upcoming active reservation in WIB and links the DP reminder to its detail', function () {
    $past = Reservation::factory()->for($this->owner)->create(['kode_booking' => 'GRM-LAMPAU', 'tanggal' => '2026-12-10', 'jam' => '10:00']);
    $expiredPayment = Reservation::factory()->for($this->owner)->menungguPembayaran()->create([
        'kode_booking' => 'GRM-KEDALUWARSA', 'tanggal' => '2026-12-15', 'jam' => '09:00', 'batas_bayar_at' => now()->subMinute(),
    ]);
    $later = Reservation::factory()->for($this->owner)->create(['kode_booking' => 'GRM-NANTI', 'tanggal' => '2026-12-20', 'jam' => '10:00']);
    $nearest = Reservation::factory()->for($this->owner)->menungguPembayaran()->create([
        'kode_booking' => 'GRM-TERDEKAT', 'tanggal' => '2026-12-16', 'jam' => '13:00', 'batas_bayar_at' => now()->addHours(2),
    ]);
    Reservation::factory()->for($this->stranger)->menungguPembayaran()->create(['kode_booking' => 'GRM-ORANG', 'tanggal' => '2026-12-14']);

    $this->actingAs($this->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('upcomingReservation', fn (?Reservation $reservation) => $reservation?->is($nearest))
        ->assertViewHas('pendingPayments', fn ($payments) => $payments->pluck('kode_booking')->all() === ['GRM-TERDEKAT'])
        ->assertSee('href="'.route('riwayat.show', $nearest).'"', false)
        ->assertDontSee('GRM-ORANG');

    expect([$past, $expiredPayment, $later])->each->not->toBeNull();
});
