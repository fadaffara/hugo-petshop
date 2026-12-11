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
}
