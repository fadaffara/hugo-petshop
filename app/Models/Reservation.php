<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reservasi Grooming (tanggal + jam) atau Pet Hotel (tanggal check-in .. tanggal_checkout).
 */
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    public const MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';

    public const MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const DISETUJUI = 'disetujui';

    public const SELESAI = 'selesai';

    public const DIBATALKAN = 'dibatalkan';

    public const ALASAN_TELAT_BAYAR = 'Telat pembayaran, DP tidak masuk sampai batas waktu.';

    public const LAYANAN_GROOMING = 'grooming';

    public const LAYANAN_PET_HOTEL = 'pet_hotel';

    /**
     * Label status sesuai prop `status` pada komponen <x-badge-status>.
     */
    public const STATUS_LABEL = [
        self::MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
        self::MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
        self::DISETUJUI => 'Disetujui',
        self::SELESAI => 'Selesai',
        self::DIBATALKAN => 'Dibatalkan',
    ];

    protected $fillable = [
        'kode_booking',
        'user_id',
        'pet_id',
        'service_id',
        'jenis_layanan',
        'sumber',
        'nama_pemilik',
        'no_hp_pemilik',
        'email_pemilik',
        'nama_hewan',
        'jenis_hewan',
        'jenis_kelamin',
        'ras',
        'umur',
        'berat_kg',
        'status_vaksin',
        'ukuran',
        'tanggal',
        'jam',
        'tanggal_checkout',
        'jam_checkout',
        'jumlah_hari',
        'harga_satuan',
        'total_biaya',
        'dp_persen',
        'nominal_dp',
        'sisa_bayar',
        'opsi_bayar',
        'metode_bayar',
        'bukti_path',
        'bukti_uploaded_at',
        'nama_pengirim',
        'bank_pengirim',
        'batas_bayar_at',
        'dp_dibayar_at',
        'is_lunas',
        'lunas_at',
        'status_refund',
        'alasan_tolak_bukti',
        'catatan_tolak_bukti',
        'ditolak_at',
        'status',
        'disetujui_at',
        'disetujui_oleh',
        'selesai_at',
        'dibatalkan_at',
        'dibatalkan_oleh',
        'alasan_batal',
        'kondisi_sehat',
        'vaksin_valid',
        'ada_kutu',
        'galak_agresif',
        'catatan_pemilik',
        'perlu_pertimbangan',
        'syarat_disetujui',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_checkout' => 'date',
            'berat_kg' => 'float',
            'jumlah_hari' => 'integer',
            'harga_satuan' => 'integer',
            'total_biaya' => 'integer',
            'dp_persen' => 'integer',
            'nominal_dp' => 'integer',
            'sisa_bayar' => 'integer',
            'bukti_uploaded_at' => 'datetime',
            'batas_bayar_at' => 'datetime',
            'dp_dibayar_at' => 'datetime',
            'is_lunas' => 'boolean',
            'lunas_at' => 'datetime',
            'ditolak_at' => 'datetime',
            'disetujui_at' => 'datetime',
            'selesai_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
            'kondisi_sehat' => 'boolean',
            'vaksin_valid' => 'boolean',
            'ada_kutu' => 'boolean',
            'galak_agresif' => 'boolean',
            'perlu_pertimbangan' => 'boolean',
            'syarat_disetujui' => 'boolean',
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
     * @return BelongsTo<Pet, $this>
     */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return HasOne<HealthReport, $this>
     */
    public function healthReport(): HasOne
    {
        return $this->hasOne(HealthReport::class);
    }

    /**
     * Rapor beserta drafnya, khusus halaman Health Report admin.
     *
     * @return HasOne<HealthReport, $this>
     */
    public function healthReportWithDraft(): HasOne
    {
        return $this->hasOne(HealthReport::class)->withoutGlobalScope(HealthReport::SCOPE_TERKIRIM);
    }

    /**
     * Filter reservasi berdasarkan kategori layanannya (kolom services.category: grooming / pet-hotel).
     *
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    public function scopeKategori(Builder $query, string $category): Builder
    {
        return $query->whereHas('service', fn (Builder $service) => $service->where('category', $category));
    }

    /**
     * Reservasi untuk rekap laporan: tanggal layanan dalam rentang dan kategori layanan yang dicentang.
     *
     * @param  Builder<Reservation>  $query
     * @param  array<int, string|null>  $kategori  LAYANAN_GROOMING dan/atau LAYANAN_PET_HOTEL; kosong berarti tidak ada hasil.
     * @return Builder<Reservation>
     */
    public function scopeUntukRekap(Builder $query, string $dateFrom, string $dateTo, array $kategori): Builder
    {
        $isPetHotel = fn (Builder $query) => $query
            ->where('jenis_layanan', self::LAYANAN_PET_HOTEL)
            ->orWhereHas('service', fn (Builder $service) => $service->where('category', 'pet-hotel'));

        return $query
            ->whereDate('tanggal', '>=', $dateFrom)
            ->whereDate('tanggal', '<=', $dateTo)
            ->unless(in_array(self::LAYANAN_PET_HOTEL, $kategori, true), fn (Builder $query) => $query->whereNot($isPetHotel))
            ->unless(in_array(self::LAYANAN_GROOMING, $kategori, true), fn (Builder $query) => $query->where($isPetHotel));
    }

    /**
     * Reservasi yang masih memakai kuota: sudah bayar / disetujui / selesai,
     * atau menunggu pembayaran yang batas bayarnya belum lewat.
     *
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    public function scopeHoldingQuota(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereIn('status', [self::MENUNGGU_VERIFIKASI, self::DISETUJUI, self::SELESAI])
                ->orWhere(function (Builder $query) {
                    $query->where('status', self::MENUNGGU_PEMBAYARAN)
                        ->where(function (Builder $query) {
                            $query->whereNull('batas_bayar_at')->orWhere('batas_bayar_at', '>', now());
                        });
                });
        });
    }

    /**
     * Batalkan reservasi yang DP-nya belum masuk sampai batas bayar. Reservasi yang buktinya sedang
     * diverifikasi admin tidak ikut dibatalkan.
     *
     * @return int jumlah reservasi yang dibatalkan
     */
    public static function cancelOverdue(): int
    {
        return static::query()
            ->where('status', self::MENUNGGU_PEMBAYARAN)
            ->where('batas_bayar_at', '<=', now())
            ->update([
                'status' => self::DIBATALKAN,
                'dibatalkan_at' => DB::raw('batas_bayar_at'),
                'dibatalkan_oleh' => 'sistem',
                'alasan_batal' => self::ALASAN_TELAT_BAYAR,
            ]);
    }

    /**
     * Kode booking unik, mis. "GRM-261215-7K3Q" (prefix layanan, tanggal layanan, 4 karakter acak).
     */
    public static function generateKodeBooking(string $prefix, CarbonInterface $serviceDate): string
    {
        do {
            $code = sprintf('%s-%s-%s', $prefix, $serviceDate->format('ymd'), Str::upper(Str::random(4)));
        } while (static::query()->where('kode_booking', $code)->exists());

        return $code;
    }

    /**
     * Nomor reservasi yang tampil di admin, sama dengan di Riwayat pelanggan: kode booking
     * (mis. "#GRM-261215-7K3Q"). Data lama tanpa kode booking memakai id 4 digit ("#0012").
     */
    public function nomorTampil(): string
    {
        return '#'.($this->kode_booking ?: str_pad((string) $this->id, 4, '0', STR_PAD_LEFT));
    }

    public function isPetHotel(): bool
    {
        return $this->jenis_layanan === self::LAYANAN_PET_HOTEL || $this->service?->category === 'pet-hotel';
    }

    /**
     * Hari layanan sudah tiba: tanggal grooming, atau tanggal check-in untuk Pet Hotel.
     */
    public function hasServiceDayArrived(): bool
    {
        return $this->tanggal->lte(today());
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABEL[$this->status] ?? ucfirst((string) $this->status);
    }
}
