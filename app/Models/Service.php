<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paket layanan Grooming / Pet Hotel beserta harganya.
 */
class Service extends Model
{
    public const GROOMING = 'grooming';

    public const PET_HOTEL = 'pet_hotel';

    public const KATEGORI = [
        self::GROOMING => 'Grooming',
        self::PET_HOTEL => 'Pet Hotel',
    ];

    protected $fillable = [
        'kategori',
        'nama_paket',
        'deskripsi',
        'jenis_hewan',
        'harga',
        'harga_small',
        'harga_medium',
        'harga_large',
        'harga_kucing',
        'isi_paket',
        'syarat',
        'durasi_menit',
        'custom_dp_persen',
        'foto_path',
        'is_active',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'isi_paket' => 'array',
            'syarat' => 'array',
            'harga' => 'integer',
            'harga_small' => 'integer',
            'harga_medium' => 'integer',
            'harga_large' => 'integer',
            'harga_kucing' => 'integer',
            'durasi_menit' => 'integer',
            'custom_dp_persen' => 'integer',
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * @param  Builder<Service>  $query
     * @return Builder<Service>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Service>  $query
     * @return Builder<Service>
     */
    public function scopeKategori(Builder $query, string $kategori): Builder
    {
        return $query->where('kategori', $kategori)->orderBy('urutan')->orderBy('id');
    }

    public function isGrooming(): bool
    {
        return $this->kategori === self::GROOMING;
    }

    public function isPetHotel(): bool
    {
        return $this->kategori === self::PET_HOTEL;
    }
}
