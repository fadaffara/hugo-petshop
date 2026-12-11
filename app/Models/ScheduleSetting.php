<?php

namespace App\Models;

use Carbon\CarbonInterface;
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
     * Jam buka satu tanggal sesuai hari dalam minggu.
     *
     * @return array{buka: bool, mulai: string, selesai: string}
     */
    public function openingHoursFor(CarbonInterface $date): array
    {
        $day = $this->jam_buka[(string) $date->dayOfWeek] ?? null;

        return [
            'buka' => (bool) ($day['buka'] ?? false),
            'mulai' => self::toHourMinute($day['mulai'] ?? null) ?? '09:00',
            'selesai' => self::toHourMinute($day['selesai'] ?? null) ?? '17:00',
        ];
    }

    /**
     * Daftar jam mulai sesi grooming pada satu tanggal, mis. ["09:00", "10:00", ...].
     *
     * Slot dimulai dari jam buka, maju per durasi slot, berhenti di slot terakhir
     * (weekday / Minggu) atau di jam tutup dikurangi durasi, dan melewati jam istirahat.
     *
     * @return list<string>
     */
    public function groomingSlotTimes(CarbonInterface $date): array
    {
        $openingHours = $this->openingHoursFor($date);

        if (! $openingHours['buka']) {
            return [];
        }

        $duration = max(15, (int) $this->durasi_slot_menit);
        $lastSlot = self::toHourMinute($date->isSunday() ? $this->last_slot_sunday : $this->last_slot_weekday) ?? $openingHours['selesai'];
        $start = self::toMinutes($openingHours['mulai']);
        $end = min(self::toMinutes($lastSlot), self::toMinutes($openingHours['selesai']) - $duration);
        $breakStart = $this->istirahat_mulai ? self::toMinutes(self::toHourMinute($this->istirahat_mulai)) : null;
        $breakEnd = $this->istirahat_selesai ? self::toMinutes(self::toHourMinute($this->istirahat_selesai)) : null;

        $slots = [];

        for ($minute = $start; $minute <= $end; $minute += $duration) {
            $isDuringBreak = $breakStart !== null && $breakEnd !== null && $minute >= $breakStart && $minute < $breakEnd;

            if (! $isDuringBreak) {
                $slots[] = sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
            }
        }

        return $slots;
    }

    /**
     * Ketersediaan slot grooming satu tanggal: kuota bawaan / override penutupan,
     * dikurangi reservasi aktif yang menahan kuota.
     *
     * @return array{
     *     tutup: bool,
     *     alasan: ?string,
     *     slot: list<array{jam: string, label: string, kuota: int, terisi: int, sisa: int, tutup: bool, lewat: bool, tersedia: bool}>
     * }
     */
    public function groomingAvailability(CarbonInterface $date): array
    {
        $date = $date->copy()->startOfDay();

        $closures = ScheduleClosure::query()
            ->whereDate('tanggal', $date->toDateString())
            ->whereIn('layanan', ['grooming', 'both'])
            ->get();

        $fullDayClosure = $closures->first(fn (ScheduleClosure $closure) => $closure->isTutupTanggal());
        $isOpenDay = $this->openingHoursFor($date)['buka'];

        $bookedPerSlot = Reservation::query()
            ->holdingQuota()
            ->kategori('grooming')
            ->whereDate('tanggal', $date->toDateString())
            ->pluck('jam')
            ->countBy(fn (?string $time) => self::toHourMinute($time));

        $isPastDate = $date->lt(today());
        $currentTime = now()->format('H:i');

        $slots = [];

        foreach ($this->groomingSlotTimes($date) as $time) {
            $slotClosure = $closures->first(fn (ScheduleClosure $closure) => $closure->layanan === 'grooming'
                && self::toHourMinute($closure->jam) === $time);

            $quota = $slotClosure?->kuota ?? $this->kuota_grooming_per_jam;
            $booked = (int) ($bookedPerSlot[$time] ?? 0);
            $isClosed = $fullDayClosure !== null || (bool) $slotClosure?->tutup;
            $isPast = $isPastDate || ($date->isToday() && $time <= $currentTime);
            $remaining = max(0, $quota - $booked);

            $slots[] = [
                'jam' => $time,
                'label' => str_replace(':', '.', $time),
                'kuota' => $quota,
                'terisi' => $booked,
                'sisa' => $remaining,
                'tutup' => $isClosed,
                'lewat' => $isPast,
                'tersedia' => ! $isClosed && ! $isPast && $remaining > 0,
            ];
        }

        return [
            'tutup' => $fullDayClosure !== null || ! $isOpenDay,
            'alasan' => $fullDayClosure?->alasan ?? ($fullDayClosure !== null ? 'Tanggal ini ditutup' : (! $isOpenDay ? 'Toko tutup' : null)),
            'slot' => $slots,
        ];
    }

    /**
     * Sisa kandang Pet Hotel per malam untuk satu jenis hewan, mulai $from selama $days hari.
     *
     * Kapasitas bawaan dari kapasitas_kucing / kapasitas_anjing, bisa diganti penutupan per jenis kandang.
     * Anabul menginap memakai kandang sejak tanggal check-in sampai sebelum tanggal check-out.
     * Penutupan tanggal penuh (pet_hotel / both) hanya menutup check-in baru, sesuai modal Tutup tanggal admin.
     *
     * @return list<array{tanggal: string, kapasitas: int, terisi: int, sisa: int, tutup_checkin: bool, kandang_tutup: bool, lewat: bool, tersedia: bool}>
     */
    public function petHotelAvailability(CarbonInterface $from, int $days, string $species): array
    {
        $from = $from->copy()->startOfDay();
        $to = $from->copy()->addDays(max(1, $days) - 1);

        $closures = ScheduleClosure::query()
            ->whereDate('tanggal', '>=', $from->toDateString())
            ->whereDate('tanggal', '<=', $to->toDateString())
            ->whereIn('layanan', ['pet_hotel', 'both'])
            ->get();

        $stays = Reservation::query()
            ->holdingQuota()
            ->where(fn ($query) => $query
                ->where('jenis_layanan', Reservation::LAYANAN_PET_HOTEL)
                ->orWhereHas('service', fn ($service) => $service->where('category', 'pet-hotel')))
            ->where('jenis_hewan', $species)
            ->whereDate('tanggal', '<=', $to->toDateString())
            ->where(fn ($query) => $query
                ->whereDate('tanggal_checkout', '>', $from->toDateString())
                ->orWhere(fn ($query) => $query->whereNull('tanggal_checkout')->whereDate('tanggal', '>=', $from->toDateString())))
            ->get(['id', 'tanggal', 'tanggal_checkout']);

        $defaultCapacity = $species === 'kucing' ? (int) $this->kapasitas_kucing : (int) $this->kapasitas_anjing;
        $nights = [];

        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $date = $day->toDateString();
            $dayClosures = $closures->filter(fn (ScheduleClosure $closure) => $closure->tanggal->toDateString() === $date);
            $cageClosure = $dayClosures->first(fn (ScheduleClosure $closure) => $closure->layanan === 'pet_hotel' && $closure->jenis_hewan === $species);
            $isCheckInClosed = $dayClosures->contains(fn (ScheduleClosure $closure) => $closure->isTutupTanggal());
            $isCageClosed = (bool) $cageClosure?->tutup;

            $capacity = $cageClosure?->kuota ?? $defaultCapacity;
            $occupied = $stays->filter(fn (Reservation $stay) => $stay->tanggal->toDateString() <= $date
                && ($stay->tanggal_checkout === null
                    ? $stay->tanggal->toDateString() === $date
                    : $stay->tanggal_checkout->toDateString() > $date))->count();
            $remaining = $isCageClosed ? 0 : max(0, $capacity - $occupied);
            $isPast = $day->lt(today());

            $nights[] = [
                'tanggal' => $date,
                'kapasitas' => $capacity,
                'terisi' => $occupied,
                'sisa' => $remaining,
                'tutup_checkin' => $isCheckInClosed,
                'kandang_tutup' => $isCageClosed,
                'lewat' => $isPast,
                'tersedia' => ! $isPast && $remaining > 0,
            ];
        }

        return $nights;
    }

    /**
     * "18:00:00" -> "18:00".
     */
    public static function toHourMinute(?string $time): ?string
    {
        return $time ? substr($time, 0, 5) : null;
    }

    private static function toMinutes(string $hourMinute): int
    {
        return ((int) substr($hourMinute, 0, 2)) * 60 + (int) substr($hourMinute, 3, 2);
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
