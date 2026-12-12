<?php

namespace App\Models;

use Database\Factories\HealthReportFactory;
use Illuminate\Database\Eloquent\Builder;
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
     * Checklist layanan grooming pada Health Report Card.
     */
    public const CHECKLIST = [
        'cek_telinga_kutu' => 'Cek telinga & kutu',
        'sanitasi_kuku' => 'Sanitasi kuku & telapak',
        'kondisi_kulit_bulu' => 'Kondisi kulit & bulu',
        'mandi_aromaterapi' => 'Mandi aromaterapi & kutu',
        'blow_dry_sisir' => 'Blow dry & sisir gimbal',
    ];

    /**
     * Checklist grooming versi awal, hanya untuk menampilkan rapor yang sudah telanjur memakainya.
     */
    public const CHECKLIST_LAMA = [
        'mandi' => 'Mandi',
        'potong_kuku' => 'Potong kuku',
        'bersih_telinga' => 'Bersih telinga',
        'sisir_bulu' => 'Sisir bulu',
    ];

    /**
     * Checklist menginap untuk rapor Pet Hotel.
     */
    public const CHECKLIST_PET_HOTEL = [
        'nafsu_makan' => 'Nafsu makan baik',
        'minum_cukup' => 'Minum cukup',
        'bab_bak_normal' => 'BAB / BAK normal',
        'aktif_bermain' => 'Aktif bermain pagi & sore',
        'sehat_checkout' => 'Kondisi sehat saat check-out',
    ];

    /**
     * Nama global scope yang menyembunyikan draf dari pelanggan dan halaman lain.
     */
    public const SCOPE_TERKIRIM = 'terkirim';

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
        'is_draft',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(self::SCOPE_TERKIRIM, fn (Builder $query) => $query->where('is_draft', false));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'berat_saat_datang' => 'float',
            'checklist_perawatan' => 'array',
            'foto_paths' => 'array',
            'is_draft' => 'boolean',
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
     * Pilihan checklist sesuai layanan: menginap untuk Pet Hotel, lainnya grooming.
     *
     * @return array<string, string>
     */
    public static function checklistFor(Reservation $reservation): array
    {
        return $reservation->isPetHotel() ? self::CHECKLIST_PET_HOTEL : self::CHECKLIST;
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

        $options = match (true) {
            array_intersect($done, array_keys(self::CHECKLIST_LAMA)) !== [] => self::CHECKLIST_LAMA,
            $this->reservation === null => self::CHECKLIST,
            default => self::checklistFor($this->reservation),
        };

        foreach ($options as $key => $label) {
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
     * Rapor butuh perhatian pemilik bila kondisi umumnya dicatat tidak baik atau ada temuan.
     */
    public function perluPerhatian(): bool
    {
        return $this->kondisi_umum === self::KONDISI_PERLU_PERHATIAN || filled($this->temuan);
    }

    /**
     * Nomor rapor tampilan, mis. "HR-0007".
     */
    public function nomor(): string
    {
        return 'HR-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Nomor ID sembilan angka pada card: tanggal layanan + nomor reservasi, mis. "261 • 116 • 241".
     */
    public function nomorCard(): string
    {
        $date = ($this->reservation?->tanggal ?? $this->created_at)->format('ymd');

        return implode(' • ', [
            substr($date, 0, 3),
            substr($date, 3),
            str_pad((string) $this->reservation_id, 3, '0', STR_PAD_LEFT),
        ]);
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
