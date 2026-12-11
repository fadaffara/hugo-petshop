<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan jadwal Grooming & kapasitas Pet Hotel (satu baris).
 */
class ScheduleSetting extends Model
{
    /**
     * Kunci hari mengikuti Carbon::dayOfWeek (0 = Minggu).
     */
    public const HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        0 => 'Minggu',
    ];

    protected $fillable = [
        'kuota_grooming_per_jam',
        'durasi_slot_menit',
        'jam_buka',
        'istirahat_mulai',
        'istirahat_selesai',
        'last_slot_weekday',
        'last_slot_sunday',
        'kapasitas_kucing',
        'kapasitas_anjing',
        'checkin_mulai',
        'checkout_batas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jam_buka' => 'array',
            'kuota_grooming_per_jam' => 'integer',
            'durasi_slot_menit' => 'integer',
            'kapasitas_kucing' => 'integer',
            'kapasitas_anjing' => 'integer',
        ];
    }

    /**
     * Ambil baris pengaturan jadwal; buat dengan nilai bawaan bila belum ada.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], self::defaults());
    }

    /**
     * Nilai bawaan: Senin–Sabtu 09:00–20:00, Minggu 09:00–17:00, istirahat 12:00–13:00.
     *
     * @return array{
     *     kuota_grooming_per_jam: int,
     *     durasi_slot_menit: int,
     *     jam_buka: array<string, array{buka: bool, mulai: string, selesai: string}>,
     *     istirahat_mulai: string,
     *     istirahat_selesai: string,
     *     last_slot_weekday: string,
     *     last_slot_sunday: string,
     *     kapasitas_kucing: int,
     *     kapasitas_anjing: int,
     *     checkin_mulai: string,
     *     checkout_batas: string
     * }
     */
    public static function defaults(): array
    {
        $openingHours = [];

        foreach (array_keys(self::HARI) as $dayOfWeek) {
            $openingHours[(string) $dayOfWeek] = [
                'buka' => true,
                'mulai' => '09:00',
                'selesai' => $dayOfWeek === 0 ? '17:00' : '20:00',
            ];
        }

        return [
            'kuota_grooming_per_jam' => 4,
            'durasi_slot_menit' => 60,
            'jam_buka' => $openingHours,
            'istirahat_mulai' => '12:00',
            'istirahat_selesai' => '13:00',
            'last_slot_weekday' => '18:00',
            'last_slot_sunday' => '15:00',
            'kapasitas_kucing' => 18,
            'kapasitas_anjing' => 8,
            'checkin_mulai' => '09:00',
            'checkout_batas' => '12:00',
        ];
    }
}
