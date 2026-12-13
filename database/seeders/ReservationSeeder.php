<?php

namespace Database\Seeders;

use App\Models\HealthReport;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Contoh reservasi untuk tiap status (termasuk bukti ditolak & Health Report terisi).
 * Kode booking tetap ("…-DEMO…") sehingga seeder aman dijalankan ulang.
 * created_at diisi sebelum waktu bayar/setuju/batal supaya urutan "Perjalanan status" masuk akal.
 */
class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        $grooming = Service::query()->where('category', 'grooming')->orderBy('id')->first();
        $petHotel = Service::query()->where('category', 'pet-hotel')->orderBy('id')->first();

        if ($grooming === null || $petHotel === null) {
            return;
        }

        $samples = [
            // Menunggu Pembayaran (baru)
            ['GRM-DEMO-0001', 'ucup@hugopetshop.id', 'Milo', $grooming, [
                'created_at' => now()->subMinutes(30),
                'tanggal' => today()->addDay(), 'jam' => '10:00',
                'status' => Reservation::MENUNGGU_PEMBAYARAN, 'batas_bayar_at' => now()->addHours(12),
            ]],
            // Menunggu Pembayaran (bukti ditolak admin)
            ['GRM-DEMO-0002', 'ayos@hugopetshop.id', 'Mochi', $grooming, [
                'created_at' => now()->subHours(2),
                'tanggal' => today()->addDays(2), 'jam' => '13:00',
                'status' => Reservation::MENUNGGU_PEMBAYARAN, 'batas_bayar_at' => now()->addHours(12),
                'metode_bayar' => 'transfer_bank',
                'bukti_path' => 'images/landing/gallery-toko-1.png', 'bukti_uploaded_at' => now()->subHour(),
                'nama_pengirim' => 'Ayos', 'bank_pengirim' => 'BCA',
                'alasan_tolak_bukti' => 'Nominal transfer tidak sesuai',
                'catatan_tolak_bukti' => 'Transfer Rp 15.000, kurang Rp 5.000 dari DP.',
                'ditolak_at' => now()->subMinutes(20),
            ]],
            // Menunggu Verifikasi
            ['GRM-DEMO-0003', 'hani@hugopetshop.id', 'Cleo', $grooming, [
                'created_at' => now()->subMinutes(40),
                'tanggal' => today()->addDays(2), 'jam' => '15:00',
                'status' => Reservation::MENUNGGU_VERIFIKASI, 'batas_bayar_at' => now()->addMinutes(30),
                'metode_bayar' => 'qris',
                'bukti_path' => 'images/landing/gallery-toko-2.png', 'bukti_uploaded_at' => now()->subMinutes(15),
                'nama_pengirim' => 'Hani', 'bank_pengirim' => 'GoPay',
            ]],
            // Disetujui (grooming)
            ['GRM-DEMO-0004', 'sigit@hugopetshop.id', 'Bruno', $grooming, [
                'created_at' => now()->subDay()->subHour(),
                'tanggal' => today()->addDays(3), 'jam' => '09:00',
                'status' => Reservation::DISETUJUI, 'metode_bayar' => 'transfer_bank',
                'bukti_path' => 'images/landing/gallery-toko-1.png', 'bukti_uploaded_at' => now()->subDay(),
                'dp_dibayar_at' => now()->subDay(), 'disetujui_at' => now()->subHours(20), 'disetujui_oleh' => 'Julio Adinugroho',
            ]],
            // Disetujui (Pet Hotel 2 malam)
            ['HTL-DEMO-0005', 'ayos@hugopetshop.id', 'Garry', $petHotel, [
                'created_at' => now()->subDays(2)->subHour(),
                'tanggal' => today()->addDays(4), 'jam' => '10:00',
                'tanggal_checkout' => today()->addDays(6), 'jam_checkout' => '12:00', 'jumlah_hari' => 2,
                'status' => Reservation::DISETUJUI, 'metode_bayar' => 'qris',
                'bukti_path' => 'images/landing/gallery-toko-2.png', 'bukti_uploaded_at' => now()->subDays(2),
                'dp_dibayar_at' => now()->subDays(2), 'disetujui_at' => now()->subDays(2), 'disetujui_oleh' => 'Julio Adinugroho',
            ]],
            // Dibatalkan oleh admin
            ['GRM-DEMO-0006', 'hani@hugopetshop.id', 'Cleo', $grooming, [
                'created_at' => now()->subDays(3)->subHours(2),
                'tanggal' => today()->subDays(2), 'jam' => '11:00',
                'status' => Reservation::DIBATALKAN, 'batas_bayar_at' => now()->subDays(3),
                'dibatalkan_at' => now()->subDays(3), 'dibatalkan_oleh' => 'admin',
                'alasan_batal' => 'Groomer berhalangan di jadwal ini. Silakan pilih jadwal lain.',
            ]],
            // Selesai + Health Report terisi
            ['GRM-DEMO-0007', 'ayos@hugopetshop.id', 'Garry', $grooming, [
                'created_at' => now()->subDays(6)->subHour(),
                'tanggal' => today()->subDays(5), 'jam' => '10:00',
                'status' => Reservation::SELESAI, 'metode_bayar' => 'qris',
                'bukti_path' => 'images/landing/gallery-toko-2.png', 'bukti_uploaded_at' => now()->subDays(6),
                'dp_dibayar_at' => now()->subDays(6), 'disetujui_at' => now()->subDays(6), 'disetujui_oleh' => 'Julio Adinugroho',
                'selesai_at' => today()->subDays(5)->setTime(11, 15), 'is_lunas' => true, 'lunas_at' => today()->subDays(5)->setTime(11, 20),
            ]],
            // Selesai, Health Report belum diisi admin
            ['GRM-DEMO-0008', 'ucup@hugopetshop.id', 'Milo', $grooming, [
                'created_at' => now()->subDays(2)->subHour(),
                'tanggal' => today()->subDay(), 'jam' => '14:00',
                'status' => Reservation::SELESAI, 'metode_bayar' => 'transfer_bank',
                'bukti_path' => 'images/landing/gallery-toko-1.png', 'bukti_uploaded_at' => now()->subDays(2),
                'dp_dibayar_at' => now()->subDays(2), 'disetujui_at' => now()->subDays(2), 'disetujui_oleh' => 'Julio Adinugroho',
                'selesai_at' => today()->subDay()->setTime(15, 10), 'is_lunas' => true, 'lunas_at' => today()->subDay()->setTime(15, 15),
            ]],
        ];

        foreach ($samples as [$code, $email, $petName, $service, $attributes]) {
            $owner = User::query()->where('email', $email)->first();
            $pet = $owner ? Pet::query()->where('user_id', $owner->id)->where('name', $petName)->first() : null;

            if ($owner === null || $pet === null) {
                continue;
            }

            $reservation = Reservation::query()->updateOrCreate(
                ['kode_booking' => $code],
                array_replace($this->baseAttributes($owner, $pet, $service, $attributes), $attributes),
            );

            if ($code === 'GRM-DEMO-0007') {
                HealthReport::query()->updateOrCreate(['reservation_id' => $reservation->id], [
                    'pet_id' => $pet->id,
                    'user_id' => $owner->id,
                    'nama_groomer' => 'Dimas',
                    'berat_saat_datang' => 2.8,
                    'kondisi_umum' => HealthReport::KONDISI_BAIK,
                    'checklist_perawatan' => ['cek_telinga_kutu', 'sanitasi_kuku', 'kondisi_kulit_bulu', 'blow_dry_sisir'],
                    'temuan' => 'Telinga kiri sedikit kotor, sudah dibersihkan. Bulu perut agak kusut.',
                    'foto_paths' => [
                        'images/landing/report-card-garry.png',
                        'images/landing/gallery-grooming-1.png',
                        'images/landing/gallery-grooming-2.png',
                        'images/landing/gallery-grooming-3.png',
                    ],
                    'catatan_groomer' => "Garry kooperatif selama dicukur, hanya sedikit sensitif di area telinga.\nLanjutkan sisir 2x seminggu dan cek telinga tiap minggu.",
                    'dibuat_oleh' => 'Julio Adinugroho',
                    'created_at' => today()->subDays(5)->setTime(11, 40),
                ]);
            }
        }
    }

    /**
     * Data pemilik, anabul, dan biaya yang sama untuk semua contoh reservasi.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function baseAttributes(User $owner, Pet $pet, Service $service, array $attributes): array
    {
        $isPetHotel = $service->category === 'pet-hotel';
        $species = strtolower((string) $pet->species) === 'kucing' ? 'kucing' : 'anjing';
        $weight = (float) $pet->weight_kg;
        $size = match (true) {
            $species === 'kucing' => 'kucing',
            $weight < 4 => 'small',
            $weight <= 10 => 'medium',
            default => 'large',
        };
        $nights = (int) ($attributes['jumlah_hari'] ?? 1);
        $unitPrice = $isPetHotel
            ? (int) ($service->{'price_'.($size === 'kucing' ? 'cat' : 'dog_'.$size)} ?? $service->price)
            : (int) $service->price;
        $total = $unitPrice * ($isPetHotel ? $nights : 1);
        $deposit = min((int) ($service->dp_amount ?? 0), $total);

        return [
            'user_id' => $owner->id,
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'jenis_layanan' => $isPetHotel ? Reservation::LAYANAN_PET_HOTEL : Reservation::LAYANAN_GROOMING,
            'sumber' => 'online',
            'nama_pemilik' => $owner->name,
            'no_hp_pemilik' => $owner->phone ?: '081234567890',
            'email_pemilik' => $owner->email,
            'nama_hewan' => $pet->name,
            'jenis_hewan' => $species,
            'jenis_kelamin' => in_array(strtolower((string) $pet->gender), ['jantan', 'betina'], true) ? strtolower((string) $pet->gender) : null,
            'ras' => $pet->breed,
            'umur' => $pet->age_years ? $pet->age_years.' tahun' : null,
            'berat_kg' => $weight,
            'status_vaksin' => 'sudah_vaksin',
            'ukuran' => $isPetHotel ? $size : null,
            'harga_satuan' => $unitPrice,
            'total_biaya' => $total,
            'dp_persen' => $total > 0 ? (int) round($deposit / $total * 100) : 0,
            'nominal_dp' => $deposit,
            'sisa_bayar' => $total - $deposit,
            'opsi_bayar' => 'dp',
            'kondisi_sehat' => true,
            'vaksin_valid' => true,
            'ada_kutu' => false,
            'galak_agresif' => false,
            'catatan_pemilik' => $pet->notes,
            'syarat_disetujui' => true,
        ];
    }
}
