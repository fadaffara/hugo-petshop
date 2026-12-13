<?php

namespace Database\Seeders;

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'julio@hugopetshop.id'],
            [
                'name' => 'Julio Adinugroho',
                'password' => Hash::make('password'),
            ]
        );

        if (Schema::hasColumn('users', 'role')) {
            $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        }

        $customers = [
            ['name' => 'Ucup', 'email' => 'ucup@hugopetshop.id'],
            ['name' => 'Ayos', 'email' => 'ayos@hugopetshop.id'],
            ['name' => 'Sigit', 'email' => 'sigit@hugopetshop.id'],
            ['name' => 'Hani', 'email' => 'hani@hugopetshop.id'],
        ];

        $userRole = defined(User::class.'::ROLE_USER') ? User::ROLE_USER : 'user';

        foreach ($customers as $data) {
            $customer = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                ]
            );

            if (Schema::hasColumn('users', 'role')) {
                $customer->forceFill(['role' => $userRole])->save();
            }
        }

        Setting::current();

        $this->call([
            ScheduleSettingSeeder::class,
            ServiceSeeder::class,
            GallerySeeder::class,
            PetSeeder::class,
            ReservationSeeder::class,
        ]);

        $this->seedDemoCustomerHistory();
    }

    /**
     * Lengkapi riwayat akun demo Ayos menjadi tepat 6 reservasi, satu per kondisi halaman Riwayat.
     * Dari ReservationSeeder: GRM-DEMO-0002 (bukti ditolak), HTL-DEMO-0005 (disetujui),
     * GRM-DEMO-0007 (selesai + Health Report). Di sini ditambah: menunggu pembayaran baru,
     * menunggu verifikasi (bukti tersimpan di storage), dan dibatalkan oleh admin.
     */
    private function seedDemoCustomerHistory(): void
    {
        $owner = User::query()->where('email', 'ayos@hugopetshop.id')->first();
        $pets = $owner ? Pet::query()->where('user_id', $owner->id)->get()->keyBy('name') : collect();
        $grooming = Service::query()->where('category', 'grooming')->orderBy('id')->first();

        if ($owner === null || ! $pets->has('Garry') || ! $pets->has('Mochi') || $grooming === null) {
            return;
        }

        $samples = [
            // Menunggu Pembayaran: baru dibuat, belum ada bukti
            ['GRM-AYOS-0001', 'Mochi', [
                'created_at' => now()->subMinutes(30),
                'tanggal' => today()->addDays(4), 'jam' => '13:00',
                'status' => Reservation::MENUNGGU_PEMBAYARAN, 'batas_bayar_at' => now()->addHours(12),
                'catatan_pemilik' => 'Mochi alergi parfum menyengat, mohon pakai sampo hypoallergenic.',
            ]],
            // Menunggu Verifikasi: bukti QRIS sudah dikirim
            ['GRM-AYOS-0002', 'Garry', [
                'created_at' => now()->subHour(),
                'tanggal' => today()->addDays(6), 'jam' => '10:00',
                'status' => Reservation::MENUNGGU_VERIFIKASI, 'batas_bayar_at' => now()->addHours(10),
                'metode_bayar' => 'qris',
                'bukti_path' => $this->storeDemoProof('bukti-dp/demo-ayos-qris.png', 'Pembayaran QRIS', 'Rp 20.000', 'Ayos Pratama'),
                'bukti_uploaded_at' => now()->subMinutes(25),
                'nama_pengirim' => 'Ayos Pratama', 'bank_pengirim' => 'GoPay',
                'catatan_pemilik' => 'Garry agak takut suara hair dryer, mohon pelan-pelan.',
            ]],
            // Dibatalkan oleh admin
            ['GRM-AYOS-0003', 'Mochi', [
                'created_at' => now()->subDays(6)->subHours(2),
                'tanggal' => today()->subDays(4), 'jam' => '15:00',
                'status' => Reservation::DIBATALKAN, 'batas_bayar_at' => now()->subDays(6),
                'dibatalkan_at' => now()->subDays(6), 'dibatalkan_oleh' => 'admin',
                'alasan_batal' => 'Toko tutup mendadak karena pemadaman listrik. Silakan pilih jadwal lain.',
            ]],
        ];

        $reservationSeeder = new ReservationSeeder;

        foreach ($samples as [$code, $petName, $attributes]) {
            Reservation::query()->updateOrCreate(
                ['kode_booking' => $code],
                array_replace($reservationSeeder->baseAttributes($owner, $pets[$petName], $grooming, $attributes), $attributes),
            );
        }
    }

    /**
     * Simpan gambar struk pembayaran sederhana di disk public lalu kembalikan path publiknya (storage/...).
     */
    private function storeDemoProof(string $path, string $method, string $amount, string $sender): string
    {
        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, $this->demoProofImage($method, $amount, $sender));
        }

        return 'storage/'.$path;
    }

    /**
     * Struk PNG dibuat dengan GD; tanpa GD, salin foto contoh dari public/images.
     */
    private function demoProofImage(string $method, string $amount, string $sender): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return File::get(public_path('images/landing/gallery-toko-1.png'));
        }

        $image = imagecreatetruecolor(360, 520);
        $white = imagecolorallocate($image, 255, 255, 255);
        $ink = imagecolorallocate($image, 28, 25, 23);
        $muted = imagecolorallocate($image, 120, 113, 108);
        $green = imagecolorallocate($image, 22, 101, 52);
        imagefill($image, 0, 0, $white);

        $lines = [
            [40, 'BUKTI PEMBAYARAN', $ink, 5],
            [70, $method, $muted, 3],
            [130, 'Transaksi berhasil', $green, 5],
            [190, 'Nominal', $muted, 3],
            [212, $amount, $ink, 5],
            [270, 'Penerima', $muted, 3],
            [292, 'Hugo Petshop', $ink, 4],
            [340, 'Pengirim', $muted, 3],
            [362, $sender, $ink, 4],
            [410, 'Waktu', $muted, 3],
            [432, now()->format('d/m/Y H:i').' WIB', $ink, 4],
        ];

        foreach ($lines as [$y, $text, $color, $font]) {
            imagestring($image, $font, 30, $y, $text, $color);
        }

        imageline($image, 30, 110, 330, 110, $muted);
        imageline($image, 30, 470, 330, 470, $muted);

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
