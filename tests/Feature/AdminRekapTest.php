<?php

use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->grooming = Service::create(['name' => 'Paket Kucing', 'category' => 'grooming', 'price' => 80000]);
    $this->hotel = Service::create(['name' => 'Pet Hotel', 'category' => 'pet-hotel', 'price' => 40000]);
});

function rekapReservation(Service $service, string $date, array $overrides = []): Reservation
{
    return Reservation::create(array_replace([
        'service_id' => $service->id,
        'jenis_layanan' => $service->category === 'pet-hotel' ? Reservation::LAYANAN_PET_HOTEL : Reservation::LAYANAN_GROOMING,
        'sumber' => 'online',
        'nama_pemilik' => 'Sari',
        'no_hp_pemilik' => '081200000000',
        'nama_hewan' => 'Kiko',
        'jenis_hewan' => 'kucing',
        'berat_kg' => 3,
        'tanggal' => $date,
        'jam' => '09:00',
        'harga_satuan' => 80000,
        'total_biaya' => 80000,
        'dp_persen' => 38,
        'nominal_dp' => 30000,
        'sisa_bayar' => 50000,
        'status' => Reservation::DISETUJUI,
    ], $overrides));
}

/**
 * @return array<string, mixed>
 */
function rekapQuery(array $overrides = []): array
{
    return array_replace([
        'format' => 'xlsx',
        'rekap_dari' => '2026-12-01',
        'rekap_sampai' => '2026-12-31',
        'kategori' => ['', 'grooming', 'pet_hotel'],
    ], $overrides);
}

/**
 * @return list<array<int, mixed>>
 */
function rekapExcelRows(string $path): array
{
    $reader = new Reader;
    $reader->open($path);
    $rows = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }

    $reader->close();

    return $rows;
}

test('admin downloads the chosen period as an Excel file ordered by schedule', function () {
    $stay = rekapReservation($this->hotel, '2026-12-20', ['tanggal_checkout' => '2026-12-22', 'jumlah_hari' => 2, 'sumber' => 'telepon', 'status' => Reservation::SELESAI]);
    $grooming = rekapReservation($this->grooming, '2026-12-02', ['nama_pemilik' => '=1+1']);
    rekapReservation($this->grooming, '2026-11-30', ['nama_pemilik' => 'Bulan Lalu']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.rekap.export', rekapQuery()))
        ->assertOk()
        ->assertDownload('rekap-reservasi_2026-12-01_2026-12-31.xlsx');

    $rows = rekapExcelRows($response->baseResponse->getFile()->getPathname());

    expect($rows)->toHaveCount(3)
        ->and($rows[0])->toBe(['No. Reservasi', 'Tanggal & Jam', 'Pelanggan', 'No. HP', 'Hewan', 'Paket', 'DP (Rp)', 'Status', 'Sumber'])
        ->and($rows[1])->toBe([sprintf('#%04d', $grooming->id), '2 Des 2026, 09.00', '=1+1', '081200000000', 'Kiko (Kucing)', 'Paket Kucing', 30000, 'Disetujui', 'Online'])
        ->and($rows[2])->toBe([sprintf('#%04d', $stay->id), '20 Des 2026 – 22 Des 2026 (2 malam)', 'Sari', '081200000000', 'Kiko (Kucing)', 'Pet Hotel', 30000, 'Selesai', 'Manual (Telepon)']);
})->skip(! extension_loaded('zip'), 'Ekstensi zip PHP belum aktif.');

test('the recap only contains the ticked service category', function () {
    rekapReservation($this->grooming, '2026-12-02');
    rekapReservation($this->hotel, '2026-12-03');

    $response = $this->actingAs($this->admin)
        ->get(route('admin.rekap.export', rekapQuery(['kategori' => ['', 'pet_hotel']])))
        ->assertOk();

    expect(array_column(rekapExcelRows($response->baseResponse->getFile()->getPathname()), 5))->toBe(['Paket', 'Pet Hotel']);
})->skip(! extension_loaded('zip'), 'Ekstensi zip PHP belum aktif.');

test('admin downloads the recap as a PDF file', function () {
    rekapReservation($this->grooming, '2026-12-02');

    $response = $this->actingAs($this->admin)
        ->get(route('admin.rekap.export', rekapQuery(['format' => 'pdf'])))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertDownload('rekap-reservasi_2026-12-01_2026-12-31.pdf');

    expect($response->getContent())->toStartWith('%PDF');
});

test('an empty recap returns to the panel with a message instead of a file', function () {
    rekapReservation($this->grooming, '2026-12-02');

    $this->actingAs($this->admin)
        ->from(route('admin.reservasi.index', ['modal' => 'rekap']))
        ->followingRedirects()
        ->get(route('admin.rekap.export', rekapQuery(['format' => 'pdf', 'kategori' => ['']])))
        ->assertOk()
        ->assertSeeInOrder(['id="rekap-modal-title"', 'Tidak ada reservasi pada tanggal dan kategori yang dipilih.'], false);
});

test('the recap rejects an unknown format and missing dates', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.rekap.export', ['format' => 'csv']))
        ->assertSessionHasErrors(['format', 'rekap_dari', 'rekap_sampai']);
});

test('customers cannot download the recap', function () {
    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get(route('admin.rekap.export', rekapQuery()))
        ->assertForbidden();
});
