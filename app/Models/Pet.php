<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Anabul milik pelanggan.
 */
class Pet extends Model
{
    public const VAKSIN = [
        'sudah_vaksin' => 'Sudah vaksin',
        'belum_vaksin' => 'Belum vaksin',
        'tidak_tahu' => 'Tidak tahu',
    ];

    protected $fillable = [
        'nama_hewan',
        'jenis_hewan',
        'jenis_kelamin',
        'ras',
        'umur',
        'berat_kg',
        'status_vaksin',
        'catatan',
        'foto_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'berat_kg' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function labelVaksin(): string
    {
        return self::VAKSIN[$this->status_vaksin] ?? '-';
    }
}
