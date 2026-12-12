<?php

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->customer = User::factory()->create(['role' => 'user']);
});

/**
 * Pastikan halaman tidak memuat JavaScript inline (selain bundel Vite bawaan layout).
 */
function assertNoInlineScript(string $html): void
{
    expect($html)
        ->not->toMatch('/<script(?![^>]*\bsrc=)/i')
        ->not->toMatch('/\son(click|change|submit)=/i');
}

// --- Beranda pelanggan ---------------------------------------------------------

test('beranda links the DP banner and nearest reservation to their riwayat detail', function () {
    $pending = Reservation::factory()->for($this->customer)->menungguPembayaran()->create([
        'kode_booking' => 'GRM-261216-WAIT',
        'nama_hewan' => 'Mochi',
    ]);

    $response = $this->actingAs($this->customer)->get(route('dashboard'))->assertOk();

    $response->assertSee('1 reservasi menunggu pembayaran DP')
        ->assertSee('GRM-261216-WAIT')
        ->assertSee('Mochi')
        ->assertSee('Bayar DP');

    $detailUrl = preg_quote(route('riwayat.show', $pending), '/');

    expect($response->getContent())
        ->toMatch('/href="'.$detailUrl.'"[^>]*>\s*Bayar DP/')
        ->toMatch('/href="'.$detailUrl.'">\s*<button[^>]*>\s*<span[^>]*>Lihat detail/');

    assertNoInlineScript($response->getContent());
});

test('beranda hides the DP banner when nothing awaits payment', function () {
    Reservation::factory()->for($this->customer)->create();

    $this->actingAs($this->customer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('menunggu pembayaran DP');
});

test('beranda shortcut cards open the booking wizard on the matching service', function () {
    $html = $this->actingAs($this->customer)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('href="'.e(route('grooming.create', ['layanan' => 'grooming'])).'"')
        ->toContain('href="'.e(route('grooming.create', ['layanan' => 'pet-hotel'])).'"');
});

test('health report card goes through the latest report shortcut', function () {
    $html = $this->actingAs($this->customer)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toMatch('/href="'.preg_quote(route('health-report.index'), '/').'"(?:(?!<\/a>).)*Health Report terbaru/s');
});

// --- Pre-select layanan di Buat Reservasi ---------------------------------------

test('booking wizard preselects the service from the layanan query', function (string $layanan, string $other) {
    $html = $this->actingAs($this->customer)
        ->get(route('grooming.create', ['layanan' => $layanan]))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toMatch('/data-choice="layanan-'.$layanan.'"\s+aria-current="true"/')
        ->not->toMatch('/data-choice="layanan-'.$other.'"\s+aria-current="true"/');
})->with([
    'pet hotel' => ['pet-hotel', 'grooming'],
    'grooming' => ['grooming', 'pet-hotel'],
]);

// --- Anabul Saya ---------------------------------------------------------------

test('hapus opens a confirmation modal without any javascript', function () {
    $pet = $this->customer->pets()->create(['name' => 'Kopi', 'species' => 'Kucing', 'gender' => 'Jantan', 'breed' => 'Persia', 'weight_kg' => 3, 'hotel_size' => 'Kucing']);

    $listHtml = $this->actingAs($this->customer)->get(route('anabul.index'))->assertOk()->getContent();

    expect($listHtml)
        ->toContain('href="'.e(route('anabul.index', ['hapus' => $pet->id])).'"')
        ->not->toContain('Ya, Hapus');
    assertNoInlineScript($listHtml);

    $modalHtml = $this->actingAs($this->customer)->get(route('anabul.index', ['hapus' => $pet->id]))->assertOk()->getContent();

    expect($modalHtml)
        ->toContain('Hapus data anabul?')
        ->toContain('Ya, Hapus')
        ->toContain('action="'.route('anabul.destroy', $pet->id).'"')
        ->toMatch('/href="'.preg_quote(route('anabul.index'), '/').'"[^>]*>\s*Batal/');
    assertNoInlineScript($modalHtml);
});

test('hapus modal ignores pets owned by another customer', function () {
    $otherPet = User::factory()->create(['role' => 'user'])->pets()->create(['name' => 'Bruno', 'species' => 'Anjing', 'gender' => 'Jantan', 'breed' => 'Golden', 'weight_kg' => 20, 'hotel_size' => 'Large (> 10 kg)']);

    $this->actingAs($this->customer)
        ->get(route('anabul.index', ['hapus' => $otherPet->id]))
        ->assertOk()
        ->assertDontSee('Hapus data anabul?')
        ->assertDontSee('Bruno');

    expect(Pet::query()->whereKey($otherPet->id)->exists())->toBeTrue();
});

test('anabul create and edit pages use an svg back arrow', function () {
    $pet = $this->customer->pets()->create(['name' => 'Kopi', 'species' => 'Kucing', 'gender' => 'Jantan', 'breed' => 'Persia', 'weight_kg' => 3, 'hotel_size' => 'Kucing']);

    foreach ([route('anabul.create'), route('anabul.edit', $pet)] as $url) {
        $html = $this->actingAs($this->customer)->get($url)->assertOk()->getContent();

        expect($html)
            ->not->toContain('&larr; Kembali ke Anabul Saya')
            ->toMatch('/<svg[^>]*stroke-width="1.75"[^>]*>(?:(?!<\/a>).)*Kembali ke Anabul Saya/s');
    }
});
