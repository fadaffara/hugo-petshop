<?php

namespace App\Models;

use Database\Factories\HealthReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Health Report Card yang diisi groomer setelah reservasi berstatus Selesai.
 */
class HealthReport extends Model
{
    /** @use HasFactory<HealthReportFactory> */
    use HasFactory;

    public const KONDISI_BAIK = 'baik';

    public const KONDISI_PERLU_PERHATIAN = 'perlu_perhatian';

    /**
     * Pilihan kondisi umum beserta labelnya.
     */
    public const KONDISI = [
        self::KONDISI_BAIK => 'Sehat & aktif',
        self::KONDISI_PERLU_PERHATIAN => 'Perlu perhatian',
    ];

    /**
     * Checklist perawatan pada Health Report Card.
     */
    public const CHECKLIST = [
        'mandi' => 'Mandi',
        'potong_kuku' => 'Potong kuku',
        'bersih_telinga' => 'Bersih telinga',
        'sisir_bulu' => 'Sisir bulu',
    ];

    public const MAX_FOTO = 4;

    protected $fillable = [
        'reservation_id',
        'pet_id',
        'user_id',
        'nama_groomer',
        'berat_saat_datang',
        'kondisi_umum',
        'checklist_perawatan',
        'temuan',
        'foto_paths',
        'catatan_groomer',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'berat_saat_datang' => 'float',
            'checklist_perawatan' => 'array',
            'foto_paths' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Checklist lengkap beserta status dikerjakan / tidak.
     *
     * @return list<array{kunci: string, label: string, selesai: bool}>
     */
    public function checklistItems(): array
    {
        $done = $this->checklist_perawatan ?? [];
        $items = [];

        foreach (self::CHECKLIST as $key => $label) {
            $items[] = ['kunci' => $key, 'label' => $label, 'selesai' => in_array($key, $done, true)];
        }

        return $items;
    }

    /**
     * @return list<string>
     */
    public function photos(): array
    {
        return array_values(array_slice(array_filter($this->foto_paths ?? []), 0, self::MAX_FOTO));
    }

    public function labelKondisiUmum(): string
    {
        return self::KONDISI[$this->kondisi_umum] ?? ucfirst((string) $this->kondisi_umum);
    }

    /**
     * Rapor butuh perhatian pemilik bila kondisi umum tidak baik atau ada temuan.
     */
    public function perluPerhatian(): bool
    {
        return $this->kondisi_umum !== self::KONDISI_BAIK || filled($this->temuan);
    }

    /**
     * Nomor rapor tampilan, mis. "HR-0007".
     */
    public function nomor(): string
    {
        return 'HR-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * "3,5 kg" atau null bila berat tidak dicatat.
     */
    public function labelBerat(): ?string
    {
        if ($this->berat_saat_datang === null) {
            return null;
        }

        return rtrim(rtrim(number_format($this->berat_saat_datang, 2, ',', '.'), '0'), ',').' kg';
    }
}
