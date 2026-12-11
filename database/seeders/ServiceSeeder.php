<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Contoh paket Grooming & Pet Hotel supaya form pemesanan bisa langsung dites.
     *
     * Kunci updateOrCreate = kategori + nama_paket, jadi aman dijalankan ulang.
     * Grooming memakai satu kolom `harga` (landing: "Harga sama untuk semua ukuran"),
     * variasinya lewat `jenis_hewan`. Kolom harga per ukuran hanya dipakai Pet Hotel.
     */
    public function run(): void
    {
        foreach ($this->services() as $service) {
            Service::query()->updateOrCreate(
                [
                    'kategori' => $service['kategori'],
                    'nama_paket' => $service['nama_paket'],
                ],
                $service,
            );
        }
    }

    /**
     * @return list<array{
     *     kategori: string,
     *     nama_paket: string,
     *     deskripsi: string,
     *     jenis_hewan: string,
     *     harga?: int,
     *     harga_small?: int,
     *     harga_medium?: int,
     *     harga_large?: int,
     *     harga_kucing?: int,
     *     isi_paket: list<string>,
     *     syarat: list<string>,
     *     durasi_menit: ?int,
     *     is_active: bool,
     *     urutan: int
     * }>
     */
    private function services(): array
    {
        return [
            // Harga resmi dari landing page.
            [
                'kategori' => Service::GROOMING,
                'nama_paket' => 'Cukur Bulu Belum Mandi',
                'deskripsi' => 'Cukur bulu tanpa mandi.',
                'jenis_hewan' => 'semua',
                'harga' => 75000,
                'isi_paket' => ['Cukur bulu badan', 'Rapikan bulu kaki & wajah'],
                'syarat' => [],
                'durasi_menit' => 60,
                'is_active' => true,
                'urutan' => 1,
            ],
            // Paket contoh untuk pengujian; harga belum resmi dan bisa diubah admin di Paket & Harga.
            [
                'kategori' => Service::GROOMING,
                'nama_paket' => 'Mandi Sehat Kucing',
                'deskripsi' => 'Mandi, keringkan, dan sisir untuk kucing.',
                'jenis_hewan' => 'kucing',
                'harga' => 60000,
                'isi_paket' => ['Mandi sampo kucing', 'Pengeringan & sisir', 'Bersihkan telinga', 'Potong kuku'],
                'syarat' => ['Hewan dalam kondisi sehat'],
                'durasi_menit' => 60,
                'is_active' => true,
                'urutan' => 2,
            ],
            [
                'kategori' => Service::GROOMING,
                'nama_paket' => 'Mandi Sehat Anjing',
                'deskripsi' => 'Mandi, keringkan, dan sisir untuk anjing.',
                'jenis_hewan' => 'anjing',
                'harga' => 70000,
                'isi_paket' => ['Mandi sampo anjing', 'Pengeringan & sisir', 'Bersihkan telinga', 'Potong kuku'],
                'syarat' => ['Hewan dalam kondisi sehat'],
                'durasi_menit' => 60,
                'is_active' => true,
                'urutan' => 3,
            ],
            [
                'kategori' => Service::GROOMING,
                'nama_paket' => 'Grooming Lengkap',
                'deskripsi' => 'Mandi sekaligus cukur bulu untuk anjing dan kucing.',
                'jenis_hewan' => 'semua',
                'harga' => 120000,
                'isi_paket' => ['Mandi sampo', 'Cukur bulu', 'Bersihkan telinga', 'Potong kuku', 'Parfum'],
                'syarat' => ['Hewan dalam kondisi sehat', 'Tidak ada kutu / caplak'],
                'durasi_menit' => 120,
                'is_active' => true,
                'urutan' => 4,
            ],
            // Harga per hari resmi dari landing page.
            [
                'kategori' => Service::PET_HOTEL,
                'nama_paket' => 'Pet Hotel',
                'deskripsi' => 'Titip anabul saat kamu bepergian. Ada waktu main pagi & sore.',
                'jenis_hewan' => 'semua',
                'harga_small' => 40000,
                'harga_medium' => 60000,
                'harga_large' => 80000,
                'harga_kucing' => 45000,
                'isi_paket' => [
                    'Tempat makan & minum',
                    'Air minum',
                    'Update video 1x sehari via WhatsApp',
                    'Waktu bermain / lepas kandang pagi & sore',
                    'Pasir kucing',
                ],
                'syarat' => [
                    'Hewan wajib sudah divaksinasi dalam jangka waktu 1 tahun terakhir',
                    'Tidak ada kutu / caplak — jika ada wajib diberikan obat kutu',
                    'Hewan wajib dalam kondisi sehat',
                ],
                'durasi_menit' => null,
                'is_active' => true,
                'urutan' => 10,
            ],
        ];
    }
}
