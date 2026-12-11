<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Reservasi grooming online yang sudah disetujui (DP Rp 20.000 dari Rp 75.000).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_booking' => 'GRM-'.now()->format('ymd').'-'.Str::upper(Str::random(4)),
            'service_id' => fn () => Service::query()->firstOrCreate(
                ['name' => 'Cukur Bulu (Belum Mandi)'],
                ['category' => 'grooming', 'target_pet' => 'Anjing & Kucing', 'price' => 75000, 'dp_amount' => 20000, 'is_active' => true],
            )->id,
            'jenis_layanan' => Reservation::LAYANAN_GROOMING,
            'sumber' => 'online',
            'nama_pemilik' => fake()->name(),
            'no_hp_pemilik' => '0812'.fake()->numerify('########'),
            'nama_hewan' => fake()->randomElement(['Luna', 'Milo', 'Bruno', 'Kopi', 'Mochi']),
            'jenis_hewan' => 'kucing',
            'berat_kg' => 3.5,
            'tanggal' => today()->addDay(),
            'jam' => '10:00',
            'harga_satuan' => 75000,
            'total_biaya' => 75000,
            'dp_persen' => 27,
            'nominal_dp' => 20000,
            'sisa_bayar' => 55000,
            'status' => Reservation::DISETUJUI,
        ];
    }

    /**
     * Menunggu DP dengan batas bayar yang masih berlaku.
     */
    public function menungguPembayaran(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Reservation::MENUNGGU_PEMBAYARAN,
            'batas_bayar_at' => now()->addHour(),
        ]);
    }

    /**
     * Bukti DP ditolak admin; pelanggan diminta upload ulang sebelum batas bayar.
     */
    public function buktiDitolak(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Reservation::MENUNGGU_PEMBAYARAN,
            'batas_bayar_at' => now()->addHour(),
            'bukti_path' => 'storage/bukti-dp/ditolak.jpg',
            'bukti_uploaded_at' => now()->subHour(),
            'alasan_tolak_bukti' => 'Nominal transfer tidak sesuai',
            'catatan_tolak_bukti' => 'Transfer Rp 15.000, kurang Rp 5.000 dari DP.',
            'ditolak_at' => now()->subMinutes(30),
        ]);
    }

    /**
     * Bukti DP sudah diunggah dan menunggu dicek admin.
     */
    public function menungguVerifikasi(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Reservation::MENUNGGU_VERIFIKASI,
            'bukti_path' => 'storage/bukti-dp/contoh.jpg',
            'bukti_uploaded_at' => now(),
        ]);
    }

    /**
     * Layanan sudah selesai dikerjakan hari ini.
     */
    public function selesai(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Reservation::SELESAI,
            'disetujui_at' => now()->subDay(),
            'tanggal' => today(),
            'selesai_at' => now(),
        ]);
    }

    public function dibatalkan(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Reservation::DIBATALKAN,
            'dibatalkan_at' => now(),
            'dibatalkan_oleh' => 'admin',
            'alasan_batal' => 'Groomer berhalangan di jadwal ini.',
        ]);
    }
}
