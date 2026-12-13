<?php

use App\Models\Gallery;
use App\Models\HealthReport;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-14 07:00:00', 'Asia/Jakarta'));

    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'rahasia123']);
    $this->customer = User::factory()->create(['role' => 'user', 'password' => 'rahasia123']);
    $this->otherCustomer = User::factory()->create(['role' => 'user', 'password' => 'rahasia123']);

    ScheduleSetting::current();
    $this->grooming = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000, 'dp_amount' => 30000]);
    $this->hotel = Service::create(['name' => 'Pet Hotel', 'category' => 'pet-hotel', 'price' => 40000, 'dp_amount' => 25000, 'price_cat' => 45000, 'price_dog_small' => 40000]);
    $this->gallery = Gallery::create(['title' => 'Ruang grooming', 'category' => 'grooming', 'image' => 'images/galeri/grooming.jpg', 'visible' => true, 'sort_order' => 1]);
    $this->closure = ScheduleClosure::create(['tanggal' => '2026-12-25', 'layanan' => 'both', 'tutup' => true, 'alasan' => 'Natal']);
    $this->pet = Pet::create(['user_id' => $this->customer->id, 'name' => 'Luna', 'species' => 'Kucing', 'gender' => 'Betina', 'breed' => 'Domestik', 'weight_kg' => 3.2, 'hotel_size' => 'Kucing']);
    $this->reservation = Reservation::factory()->for($this->customer)->for($this->pet)->selesai()->create(['service_id' => $this->grooming->id, 'nama_hewan' => 'Luna']);
    $this->report = HealthReport::factory()->for($this->reservation)->create(['user_id' => $this->customer->id, 'pet_id' => $this->pet->id, 'foto_paths' => ['storage/health-reports/luna.jpg']]);
});

/**
 * Ganti placeholder {id} dengan id data uji yang sesuai domainnya.
 */
function rubrikUri(string $uri, object $test): string
{
    return strtr($uri, [
        '{paket}' => (string) $test->grooming->id,
        '{hotel}' => (string) $test->hotel->id,
        '{galeri}' => (string) $test->gallery->id,
        '{penutupan}' => (string) $test->closure->id,
        '{pet}' => (string) $test->pet->id,
        '{reservasi}' => (string) $test->reservation->id,
        '{rapor}' => (string) $test->report->id,
    ]);
}

// --- Struktur list & detail per domain ----------------------------------------

test('every GET endpoint answers 200 with a JSON status, message, and data envelope', function (string $uri, ?string $login) {
    $request = $login === null ? $this : $this->withBasicAuth($this->{$login}->email, 'rahasia123');

    $request->getJson(rubrikUri($uri, $this))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('status', 'success')
        ->assertJsonStructure(['status', 'message', 'data']);
})->with([
    '1. paket (list)' => ['/api/paket', null],
    '1. paket (detail)' => ['/api/paket/{paket}', null],
    '1. services (list)' => ['/api/services', null],
    '1. tarif pet hotel (detail)' => ['/api/services/{hotel}', null],
    '1. galeri (list)' => ['/api/galeri', null],
    '1. galeri (detail)' => ['/api/galeri/{galeri}', null],
    '1. pengaturan toko' => ['/api/pengaturan', null],
    '2. anabul (list)' => ['/api/pets', 'customer'],
    '2. anabul (detail)' => ['/api/pets/{pet}', 'customer'],
    '3. jadwal & kuota (list)' => ['/api/jadwal', null],
    '3. penutupan jadwal (detail)' => ['/api/jadwal/{penutupan}', null],
    '3. slot grooming per tanggal' => ['/api/grooming/slots?tanggal=2026-12-15', null],
    '4. reservasi (list)' => ['/api/reservasi', 'admin'],
    '4. reservasi (detail)' => ['/api/reservasi/{reservasi}', 'admin'],
    '5. health report (list)' => ['/api/health-report', 'customer'],
    '5. health report (detail)' => ['/api/health-report/{rapor}', 'customer'],
]);

test('services and gallery list and detail return their fields', function () {
    $this->getJson('/api/services')
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure(['data' => [['id', 'name', 'category', 'price', 'dp_amount', 'price_cat', 'price_dog_small', 'price_dog_medium', 'price_dog_large', 'is_active']]]);
    $this->getJson("/api/services/{$this->hotel->id}")
        ->assertJsonPath('data.category', 'pet-hotel')
        ->assertJsonPath('data.price_cat', 45000);

    $this->getJson('/api/galeri')
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data' => [['id', 'title', 'category', 'categoryLabel', 'imageUrl', 'alt', 'visible', 'sort_order']]]);
    $this->getJson("/api/galeri/{$this->gallery->id}")
        ->assertJsonPath('data.title', 'Ruang grooming')
        ->assertJsonPath('data.imageUrl', asset('images/galeri/grooming.jpg'));
});

test('pets list and detail return the customer pet', function () {
    $this->withBasicAuth($this->customer->email, 'rahasia123');

    $this->getJson('/api/pets')
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data' => [['id', 'user_id', 'name', 'species', 'gender', 'breed', 'weight_kg']]]);
    $this->getJson("/api/pets/{$this->pet->id}")->assertJsonPath('data.name', 'Luna');
});

test('schedule endpoints return daily quota, pet hotel capacity, and closed dates', function () {
    $this->getJson('/api/jadwal')
        ->assertJsonStructure(['data' => [
            'pengaturan' => ['kuota_grooming_per_jam', 'durasi_slot_menit', 'jam_buka', 'pet_hotel' => ['kapasitas_kucing', 'kapasitas_anjing', 'checkin_mulai', 'checkout_batas']],
            'layanan',
            'penutupan' => [['id', 'tanggal', 'layanan', 'jam', 'jenis_hewan', 'tutup', 'tutup_tanggal', 'kuota', 'alasan']],
        ]]);

    $this->getJson("/api/jadwal/{$this->closure->id}")
        ->assertJsonPath('data.tanggal', '2026-12-25')
        ->assertJsonPath('data.tutup_tanggal', true)
        ->assertJsonPath('data.alasan', 'Natal');
});

test('reservation list and detail include the payment status', function () {
    $this->withBasicAuth($this->admin->email, 'rahasia123');

    $this->getJson('/api/reservasi')
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data' => [[
            'id', 'kode_booking', 'jenis_layanan', 'paket', 'status', 'status_label',
            'pemilik' => ['nama', 'no_hp'],
            'hewan' => ['pet_id', 'nama', 'jenis'],
            'jadwal' => ['tanggal', 'jam', 'tanggal_checkout'],
            'pembayaran' => ['total_biaya', 'nominal_dp', 'sisa_bayar', 'metode_bayar', 'dp_dibayar', 'batas_bayar_at', 'bukti_url', 'lunas'],
        ]]]);

    $this->getJson("/api/reservasi/{$this->reservation->id}")
        ->assertJsonPath('data.kode_booking', $this->reservation->kode_booking)
        ->assertJsonPath('data.status', Reservation::SELESAI)
        ->assertJsonPath('data.status_label', 'Selesai')
        ->assertJsonPath('data.paket', 'Paket Kucing')
        ->assertJsonPath('data.jadwal.tanggal', '2026-12-14')
        ->assertJsonPath('data.pembayaran.total_biaya', 75000)
        ->assertJsonPath('data.pembayaran.nominal_dp', 20000);
});

test('health report list and detail return only sent reports with their photos', function () {
    $draftReservation = Reservation::factory()->for($this->customer)->selesai()->create();
    $draft = HealthReport::factory()->for($draftReservation)->create(['user_id' => $this->customer->id, 'is_draft' => true]);
    $this->withBasicAuth($this->customer->email, 'rahasia123');

    $this->getJson('/api/health-report')
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data' => [['id', 'nomor', 'reservation_id', 'kode_booking', 'nama_hewan', 'nama_groomer', 'berat_saat_datang', 'checklist' => [['kunci', 'label', 'selesai']], 'catatan_groomer', 'foto_urls', 'dikirim_at']]]);

    $this->getJson("/api/health-report/{$this->report->id}")
        ->assertJsonPath('data.nomor', $this->report->nomor())
        ->assertJsonPath('data.nama_hewan', 'Luna')
        ->assertJsonPath('data.foto_urls.0', asset('storage/health-reports/luna.jpg'));

    $this->getJson("/api/health-report/{$draft->id}")->assertNotFound();
});

// --- Akses data pribadi ---------------------------------------------------------

test('personal data endpoints answer 401 JSON to guests instead of redirecting to login', function (string $uri) {
    $this->getJson(rubrikUri($uri, $this))
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/json');
    $this->get(rubrikUri($uri, $this))->assertUnauthorized();
})->with(['/api/pets', '/api/pets/{pet}', '/api/reservasi', '/api/reservasi/{reservasi}', '/api/health-report', '/api/health-report/{rapor}']);

test('customers do not see reservations and health reports of another customer', function () {
    $this->withBasicAuth($this->otherCustomer->email, 'rahasia123');

    $this->getJson('/api/reservasi')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/health-report')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/reservasi/{$this->reservation->id}")->assertNotFound();
    $this->getJson("/api/health-report/{$this->report->id}")->assertNotFound();
});

test('admins see every sent health report through the api', function () {
    $this->withBasicAuth($this->admin->email, 'rahasia123');

    $this->getJson('/api/health-report')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/health-report/{$this->report->id}")->assertOk();
});

test('a missing record answers 404 JSON', function (string $uri, ?string $login) {
    $request = $login === null ? $this : $this->withBasicAuth($this->{$login}->email, 'rahasia123');

    $request->getJson($uri)->assertNotFound()->assertHeader('Content-Type', 'application/json');
})->with([
    ['/api/paket/9999', null],
    ['/api/galeri/9999', null],
    ['/api/jadwal/9999', null],
    ['/api/pets/9999', 'customer'],
    ['/api/reservasi/9999', 'admin'],
    ['/api/health-report/9999', 'admin'],
]);

test('the new read-only endpoints refuse write methods', function (string $method, string $uri) {
    $this->withBasicAuth($this->admin->email, 'rahasia123')
        ->json($method, rubrikUri($uri, $this))
        ->assertMethodNotAllowed();
})->with([
    ['POST', '/api/reservasi'],
    ['PUT', '/api/reservasi/{reservasi}'],
    ['DELETE', '/api/reservasi/{reservasi}'],
    ['POST', '/api/health-report'],
    ['DELETE', '/api/health-report/{rapor}'],
    ['PUT', '/api/jadwal/{penutupan}'],
    ['DELETE', '/api/jadwal/{penutupan}'],
]);
