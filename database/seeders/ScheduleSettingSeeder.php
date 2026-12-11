<?php

namespace Database\Seeders;

use App\Models\ScheduleSetting;
use Illuminate\Database\Seeder;

class ScheduleSettingSeeder extends Seeder
{
    /**
     * Isi satu baris pengaturan jadwal bawaan.
     *
     * Memakai firstOrCreate tanpa kunci: bila baris sudah ada (mis. sudah diubah admin),
     * seeder tidak menimpanya dan tidak membuat baris kedua.
     */
    public function run(): void
    {
        ScheduleSetting::query()->firstOrCreate([], [
            'kuota_grooming_per_jam' => 4,
            'durasi_slot_menit' => 60,
            'jam_buka' => $this->defaultOpeningHours(),
            'istirahat_mulai' => '12:00',
            'istirahat_selesai' => '13:00',
            'last_slot_weekday' => '18:00',
            'last_slot_sunday' => '15:00',
            'kapasitas_kucing' => 18,
            'kapasitas_anjing' => 8,
            'checkin_mulai' => '09:00',
            'checkout_batas' => '12:00',
        ]);
    }

    /**
     * Senin–Sabtu 09:00–20:00, Minggu 09:00–17:00 (kunci = Carbon::dayOfWeek, "0" = Minggu).
     *
     * @return array<string, array{buka: bool, mulai: string, selesai: string}>
     */
    private function defaultOpeningHours(): array
    {
        $openingHours = [];

        foreach (array_keys(ScheduleSetting::HARI) as $dayOfWeek) {
            $openingHours[(string) $dayOfWeek] = [
                'buka' => true,
                'mulai' => '09:00',
                'selesai' => $dayOfWeek === 0 ? '17:00' : '20:00',
            ];
        }

        return $openingHours;
    }
}
