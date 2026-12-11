<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Penutupan tanggal & override kuota per sel jadwal (lihat migration create_schedule_closures_table).
 */
class ScheduleClosure extends Model
{
    protected $fillable = [
        'tanggal',
        'layanan',
        'jam',
        'jenis_hewan',
        'tutup',
        'kuota',
        'alasan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tutup' => 'boolean',
            'kuota' => 'integer',
        ];
    }

    /**
     * Penutupan satu tanggal penuh (bukan override satu slot / satu jenis kandang).
     */
    public function isTutupTanggal(): bool
    {
        return $this->jam === null && $this->jenis_hewan === null && $this->tutup;
    }
}
