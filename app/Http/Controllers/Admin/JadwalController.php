<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;

class JadwalController extends Controller
{
    /**
     * Tab matriks jadwal yang tersedia lewat ?tab=.
     */
    public const TABS = ['grooming', 'pet-hotel'];

    /**
     * Modal server-side yang bisa dibuka lewat ?modal=.
     */
    public const MODALS = ['atur-kuota', 'tutup-tanggal', 'slot'];

    /**
     * Singkatan hari untuk kepala kolom matriks, kunci mengikuti Carbon::dayOfWeek.
     */
    private const DAY_ABBREVIATIONS = [1 => 'SEN', 2 => 'SEL', 3 => 'RAB', 4 => 'KAM', 5 => 'JUM', 6 => 'SAB', 0 => 'MIN'];

    /**
     * Matriks jadwal mingguan (grooming per jam / pet hotel per hari) beserta modal pengaturan,
     * penutupan, dan slot. Semua interaksi lewat query string, tanpa JavaScript.
     */
    public function index(Request $request): View|JsonResponse
    {
        $setting = ScheduleSetting::current();

        $closures = ScheduleClosure::query()
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('jam')
            ->orderBy('id')
            ->get();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => [
                    'setting' => $setting,
                    'closures' => $closures,
                ],
            ]);
        }

        $tab = $this->resolveTab($request->query('tab')) ?? 'grooming';
        $weekStart = $this->resolveWeek($request->query('week')) ?? today()->startOfWeek(CarbonInterface::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);
        $modal = in_array($request->query('modal'), self::MODALS, true) ? $request->query('modal') : null;

        $days = collect(range(0, 6))->map(fn (int $offset): CarbonInterface => $weekStart->copy()->addDays($offset));

        $weekClosures = ScheduleClosure::query()
            ->whereDate('tanggal', '>=', $weekStart->toDateString())
            ->whereDate('tanggal', '<=', $weekEnd->toDateString())
            ->get();

        $pageQuery = ['tab' => $tab, 'week' => $weekStart->toDateString()];

        $rows = $tab === 'grooming'
            ? $this->groomingRows($setting, $days, $pageQuery)
            : $this->petHotelRows($setting, $days, $weekClosures, $pageQuery);

        $selectedSlot = $modal === 'slot' ? $this->findSelectedSlot($request, $rows) : null;

        return view('admin.jadwal.index', [
            'setting' => $setting,
            'closures' => $closures,
            'editingClosure' => $closures->firstWhere('id', $request->integer('edit')),
            'affectedReservations' => $this->affectedReservations($closures),
            'tab' => $tab,
            'pageQuery' => $pageQuery,
            'weekRangeLabel' => $this->weekRangeLabel($weekStart, $weekEnd),
            'previousWeek' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeek' => $weekStart->copy()->addWeek()->toDateString(),
            'days' => $days->map(fn (CarbonInterface $day): array => [
                'tanggal' => $day->toDateString(),
                'singkatan' => self::DAY_ABBREVIATIONS[$day->dayOfWeek],
                'angka' => $day->day,
                'hari_ini' => $day->isToday(),
            ])->all(),
            'rows' => $rows,
            'defaultQuotaLabel' => $tab === 'grooming'
                ? $setting->kuota_grooming_per_jam.' hewan / jam'
                : ($setting->kapasitas_kucing + $setting->kapasitas_anjing).' hewan / hari',
            'modal' => $modal === 'slot' && $selectedSlot === null ? null : $modal,
            'selectedSlot' => $selectedSlot,
            'selectedSlotClosure' => $selectedSlot === null ? null : $this->closureForSlot($weekClosures, $selectedSlot),
            'selectedDayClosure' => $selectedSlot === null ? null : $this->fullDayClosureFor($weekClosures, $selectedSlot['tanggal'], $selectedSlot['layanan']),
        ]);
    }

    /**
     * Perbarui kuota grooming, durasi slot, jam operasional & istirahat, serta kapasitas kandang.
     */
    public function updateSettings(Request $request): RedirectResponse|JsonResponse
    {
        $dayKeys = array_keys(ScheduleSetting::HARI);

        $validated = $request->validate([
            'kuota_grooming_per_jam' => ['required', 'integer', 'min:1', 'max:50'],
            'durasi_slot_menit' => ['required', 'integer', Rule::in([30, 45, 60, 90, 120])],
            'hari' => ['required', 'array', 'required_array_keys:'.implode(',', $dayKeys)],
            'hari.*.buka' => ['nullable', 'boolean'],
            'hari.*.mulai' => ['required', 'date_format:H:i'],
            'hari.*.selesai' => ['required', 'date_format:H:i', 'after:hari.*.mulai'],
            'istirahat_mulai' => ['nullable', 'required_with:istirahat_selesai', 'date_format:H:i'],
            'istirahat_selesai' => ['nullable', 'required_with:istirahat_mulai', 'date_format:H:i', 'after:istirahat_mulai'],
            'last_slot_weekday' => ['required', 'date_format:H:i'],
            'last_slot_sunday' => ['required', 'date_format:H:i'],
            'kapasitas_kucing' => ['required', 'integer', 'min:0', 'max:200'],
            'kapasitas_anjing' => ['required', 'integer', 'min:0', 'max:200'],
            'checkin_mulai' => ['required', 'date_format:H:i'],
            'checkout_batas' => ['required', 'date_format:H:i'],
        ], [
            'kuota_grooming_per_jam.required' => 'Kuota grooming per jam wajib diisi.',
            'kuota_grooming_per_jam.min' => 'Kuota grooming per jam minimal 1.',
            'durasi_slot_menit.in' => 'Durasi slot harus 30, 45, 60, 90, atau 120 menit.',
            'hari.required_array_keys' => 'Jam operasional ketujuh hari wajib diisi.',
            'hari.*.mulai.date_format' => 'Format jam buka harus JJ:MM.',
            'hari.*.selesai.date_format' => 'Format jam tutup harus JJ:MM.',
            'hari.*.selesai.after' => 'Jam tutup harus setelah jam buka.',
            'istirahat_mulai.required_with' => 'Isi jam mulai istirahat.',
            'istirahat_selesai.required_with' => 'Isi jam selesai istirahat.',
            'istirahat_selesai.after' => 'Jam selesai istirahat harus setelah jam mulai.',
            'kapasitas_kucing.required' => 'Kapasitas kandang kucing wajib diisi.',
            'kapasitas_anjing.required' => 'Kapasitas kandang anjing wajib diisi.',
        ]);

        $openingHours = [];

        foreach ($dayKeys as $dayOfWeek) {
            $day = $validated['hari'][$dayOfWeek];

            $openingHours[(string) $dayOfWeek] = [
                'buka' => (bool) ($day['buka'] ?? false),
                'mulai' => $day['mulai'],
                'selesai' => $day['selesai'],
            ];
        }

        $setting = ScheduleSetting::current();
        $setting->update([
            'kuota_grooming_per_jam' => $validated['kuota_grooming_per_jam'],
            'durasi_slot_menit' => $validated['durasi_slot_menit'],
            'jam_buka' => $openingHours,
            'istirahat_mulai' => $validated['istirahat_mulai'] ?? null,
            'istirahat_selesai' => $validated['istirahat_selesai'] ?? null,
            'last_slot_weekday' => $validated['last_slot_weekday'],
            'last_slot_sunday' => $validated['last_slot_sunday'],
            'kapasitas_kucing' => $validated['kapasitas_kucing'],
            'kapasitas_anjing' => $validated['kapasitas_anjing'],
            'checkin_mulai' => $validated['checkin_mulai'],
            'checkout_batas' => $validated['checkout_batas'],
        ]);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Pengaturan jadwal berhasil diperbarui.',
                'data' => $setting,
            ]);
        }

        return $this->redirectToIndex($request)->with('success', 'Pengaturan jadwal berhasil diperbarui.');
    }

    /**
     * Tutup satu tanggal, satu slot jam grooming, atau satu jenis kandang pet hotel.
     */
    public function storeClosure(Request $request): RedirectResponse|JsonResponse
    {
        $closure = ScheduleClosure::create($this->validateClosure($request));

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Penutupan jadwal berhasil ditambahkan.',
                'data' => $closure,
            ], 201);
        }

        return $this->redirectToIndex($request)->with('success', 'Penutupan jadwal berhasil ditambahkan.');
    }

    public function updateClosure(Request $request, ScheduleClosure $closure): RedirectResponse|JsonResponse
    {
        $closure->update($this->validateClosure($request, $closure));

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Penutupan jadwal berhasil diperbarui.',
                'data' => $closure,
            ]);
        }

        return $this->redirectToIndex($request)->with('success', 'Penutupan jadwal berhasil diperbarui.');
    }

    public function destroyClosure(Request $request, ScheduleClosure $closure): RedirectResponse|JsonResponse
    {
        $closure->delete();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'deleted' => true,
            ]);
        }

        return $this->redirectToIndex($request)->with('success', 'Penutupan jadwal berhasil dihapus.');
    }

    /**
     * Validasi data penutupan jadwal.
     *
     * - `jam` hanya untuk layanan grooming (tutup / ubah kuota satu slot).
     * - `jenis_hewan` hanya untuk layanan pet_hotel (tutup / ubah kapasitas satu jenis kandang).
     * - Tanpa `jam` dan `jenis_hewan` berarti satu tanggal penuh ditutup, jadi `kuota` tidak dipakai.
     *
     * @return array{tanggal: string, layanan: string, jam: ?string, jenis_hewan: ?string, tutup: bool, kuota: ?int, alasan: ?string}
     */
    private function validateClosure(Request $request, ?ScheduleClosure $ignoredClosure = null): array
    {
        $isFullDay = ! $request->filled('jam') && ! $request->filled('jenis_hewan');

        $validator = Validator::make($request->all(), [
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'layanan' => ['required', Rule::in(['grooming', 'pet_hotel', 'both'])],
            'jam' => ['nullable', 'date_format:H:i', 'prohibited_unless:layanan,grooming'],
            'jenis_hewan' => ['nullable', Rule::in(['kucing', 'anjing']), 'prohibited_unless:layanan,pet_hotel'],
            'tutup' => ['nullable', 'boolean'],
            'kuota' => ['nullable', 'integer', 'min:0', 'max:200', 'required_if_declined:tutup', Rule::prohibitedIf($isFullDay)],
            'alasan' => ['nullable', 'string', 'max:150'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus TTTT-BB-HH.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
            'layanan.in' => 'Layanan harus grooming, pet_hotel, atau both.',
            'jam.date_format' => 'Format jam harus JJ:MM.',
            'jam.prohibited_unless' => 'Jam hanya bisa diisi untuk penutupan slot grooming.',
            'jenis_hewan.in' => 'Jenis hewan harus kucing atau anjing.',
            'jenis_hewan.prohibited_unless' => 'Jenis hewan hanya bisa diisi untuk kandang pet hotel.',
            'kuota.required_if_declined' => 'Isi kuota bila slot tidak ditutup.',
            'kuota.prohibited' => 'Kuota hanya untuk slot jam atau jenis kandang tertentu, bukan satu tanggal penuh.',
        ]);

        $validator->after(function (ValidationValidator $validator) use ($ignoredClosure): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $message = $this->closureConflictMessage($validator->getData(), $ignoredClosure);

            if ($message !== null) {
                $validator->errors()->add('tanggal', $message);
            }
        });

        $validated = $validator->validate();

        return [
            'tanggal' => $validated['tanggal'],
            'layanan' => $validated['layanan'],
            'jam' => $validated['jam'] ?? null,
            'jenis_hewan' => $validated['jenis_hewan'] ?? null,
            'tutup' => $request->boolean('tutup', true),
            'kuota' => isset($validated['kuota']) ? (int) $validated['kuota'] : null,
            'alasan' => $validated['alasan'] ?? null,
        ];
    }

    /**
     * Reservasi aktif yang jatuh pada tanggal / slot / jenis kandang yang ditutup, dikelompokkan per penutupan.
     *
     * @param  Collection<int, ScheduleClosure>  $closures
     * @return array<int, Collection<int, Reservation>>
     */
    private function affectedReservations(Collection $closures): array
    {
        if ($closures->isEmpty()) {
            return [];
        }

        $reservations = Reservation::query()
            ->with('service:id,category')
            ->whereIn('status', [Reservation::MENUNGGU_PEMBAYARAN, Reservation::MENUNGGU_VERIFIKASI, Reservation::DISETUJUI])
            ->whereDate('tanggal', '>=', $closures->min('tanggal'))
            ->whereDate('tanggal', '<=', $closures->max('tanggal'))
            ->orderBy('jam')
            ->get();

        $affected = [];

        foreach ($closures as $closure) {
            $affected[$closure->id] = $reservations
                ->filter(fn (Reservation $reservation) => $reservation->tanggal->isSameDay($closure->tanggal)
                    && in_array($closure->layanan, [$this->closureServiceFor($reservation), 'both'], true)
                    && ($closure->jam === null || substr((string) $reservation->jam, 0, 5) === substr($closure->jam, 0, 5))
                    && ($closure->jenis_hewan === null || $reservation->jenis_hewan === $closure->jenis_hewan))
                ->values();
        }

        return $affected;
    }

    /**
     * services.category memakai "pet-hotel", sedangkan schedule_closures.layanan memakai "pet_hotel".
     */
    private function closureServiceFor(Reservation $reservation): ?string
    {
        return match ($reservation->service?->category) {
            'pet-hotel' => 'pet_hotel',
            default => $reservation->service?->category,
        };
    }

    /**
     * Cari penutupan yang bentrok: sel yang sama persis, atau tanggal penuh yang sudah
     * ditutup untuk layanan yang sama / "both".
     *
     * @param  array<string, mixed>  $data
     */
    private function closureConflictMessage(array $data, ?ScheduleClosure $ignoredClosure): ?string
    {
        $jam = filled($data['jam'] ?? null) ? $data['jam'] : null;
        $jenisHewan = filled($data['jenis_hewan'] ?? null) ? $data['jenis_hewan'] : null;
        $layanan = $data['layanan'];

        $sameDate = ScheduleClosure::query()
            ->whereDate('tanggal', $data['tanggal'])
            ->when($ignoredClosure, fn ($query) => $query->whereKeyNot($ignoredClosure->getKey()));

        $isDuplicate = (clone $sameDate)
            ->where('layanan', $layanan)
            ->when($jam, fn ($query) => $query->where('jam', $jam), fn ($query) => $query->whereNull('jam'))
            ->when($jenisHewan, fn ($query) => $query->where('jenis_hewan', $jenisHewan), fn ($query) => $query->whereNull('jenis_hewan'))
            ->exists();

        if ($isDuplicate) {
            return 'Penutupan untuk tanggal, layanan, dan slot ini sudah ada.';
        }

        if ($jam === null && $jenisHewan === null) {
            $overlappingServices = $layanan === 'both' ? ['grooming', 'pet_hotel', 'both'] : [$layanan, 'both'];

            $isAlreadyClosed = (clone $sameDate)
                ->whereNull('jam')
                ->whereNull('jenis_hewan')
                ->where('tutup', true)
                ->whereIn('layanan', $overlappingServices)
                ->exists();

            if ($isAlreadyClosed) {
                return 'Tanggal ini sudah ditutup untuk layanan tersebut.';
            }
        }

        return null;
    }

    /**
     * Kembali ke matriks pada tab & minggu yang sedang dibuka (dikirim sebagai input tersembunyi), tanpa modal.
     */
    private function redirectToIndex(Request $request): RedirectResponse
    {
        return redirect()->route('admin.jadwal.index', array_filter([
            'tab' => $this->resolveTab($request->input('tab')),
            'week' => $this->resolveWeek($request->input('week'))?->toDateString(),
        ]));
    }

    private function resolveTab(mixed $tab): ?string
    {
        return in_array($tab, self::TABS, true) ? $tab : null;
    }

    /**
     * Senin dari minggu yang berisi tanggal ?week=YYYY-MM-DD, atau null bila tidak valid.
     */
    private function resolveWeek(mixed $week): ?CarbonInterface
    {
        if (! is_string($week) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $week) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $week);

        if ($date === false || $date->toDateString() !== $week) {
            return null;
        }

        return $date->startOfWeek(CarbonInterface::MONDAY);
    }

    /**
     * "16 – 22 November 2026", "30 November – 6 Desember 2026", atau "29 Desember 2026 – 4 Januari 2027".
     */
    private function weekRangeLabel(CarbonInterface $start, CarbonInterface $end): string
    {
        $start = $start->copy()->locale('id');
        $end = $end->copy()->locale('id');

        $startLabel = match (true) {
            $start->year !== $end->year => $start->translatedFormat('j F Y'),
            $start->month !== $end->month => $start->translatedFormat('j F'),
            default => (string) $start->day,
        };

        return $startLabel.' – '.$end->translatedFormat('j F Y');
    }

    /**
     * Baris matriks grooming: satu baris per jam mulai slot dalam minggu ini, satu sel per hari.
     *
     * @param  Collection<int, CarbonInterface>  $days
     * @param  array{tab: string, week: string}  $pageQuery
     * @return list<array{kunci: string, label: string, sel: list<array<string, mixed>>}>
     */
    private function groomingRows(ScheduleSetting $setting, Collection $days, array $pageQuery): array
    {
        $availabilityPerDay = [];

        foreach ($days as $day) {
            $availability = $setting->groomingAvailability($day);

            $availabilityPerDay[$day->toDateString()] = [
                'buka' => $setting->openingHoursFor($day)['buka'],
                'slot' => collect($availability['slot'])->keyBy('jam'),
            ];
        }

        $times = collect($availabilityPerDay)
            ->flatMap(fn (array $availability) => $availability['slot']->keys())
            ->unique()
            ->sort()
            ->values();

        return $times->map(fn (string $time): array => [
            'kunci' => $time,
            'label' => str_replace(':', '.', $time),
            'sel' => $days->map(function (CarbonInterface $day) use ($availabilityPerDay, $time, $pageQuery): array {
                $date = $day->toDateString();
                $slot = $availabilityPerDay[$date]['slot']->get($time);

                $cell = [
                    'layanan' => 'grooming',
                    'tanggal' => $date,
                    'jam' => $time,
                    'jenis_hewan' => null,
                    'judul' => str_replace(':', '.', $time),
                    'kapasitas' => (int) ($slot['kuota'] ?? 0),
                    'terisi' => (int) ($slot['terisi'] ?? 0),
                    'sisa' => (int) ($slot['sisa'] ?? 0),
                    'lewat' => $day->lt(today()) || (bool) ($slot['lewat'] ?? false),
                    'url' => route('admin.jadwal.index', $pageQuery + ['modal' => 'slot', 'tanggal' => $date, 'jam' => $time]),
                ];

                [$cell['status'], $cell['catatan']] = match (true) {
                    ! $availabilityPerDay[$date]['buka'] => ['tutup', 'Hari libur'],
                    $slot === null => ['tutup', 'Di luar jam buka'],
                    $slot['tutup'] => ['tutup', 'Ditutup admin'],
                    $slot['sisa'] === 0 => ['penuh', null],
                    default => ['tersedia', null],
                };

                return $cell;
            })->all(),
        ])->all();
    }

    /**
     * Baris matriks pet hotel: satu baris per jenis kandang, satu sel per hari (hewan menginap).
     *
     * @param  Collection<int, CarbonInterface>  $days
     * @param  Collection<int, ScheduleClosure>  $weekClosures
     * @param  array{tab: string, week: string}  $pageQuery
     * @return list<array{kunci: string, label: string, sel: list<array<string, mixed>>}>
     */
    private function petHotelRows(ScheduleSetting $setting, Collection $days, Collection $weekClosures, array $pageQuery): array
    {
        $weekStart = $days->first()->toDateString();
        $weekEnd = $days->last()->toDateString();

        $stays = Reservation::query()
            ->holdingQuota()
            ->kategori('pet-hotel')
            ->whereDate('tanggal', '<=', $weekEnd)
            ->where(fn ($query) => $query
                ->whereDate('tanggal_checkout', '>', $weekStart)
                ->orWhere(fn ($query) => $query->whereNull('tanggal_checkout')->whereDate('tanggal', '>=', $weekStart)))
            ->get(['id', 'tanggal', 'tanggal_checkout', 'jenis_hewan']);

        $capacities = ['kucing' => $setting->kapasitas_kucing, 'anjing' => $setting->kapasitas_anjing];
        $rows = [];

        foreach ($capacities as $animal => $defaultCapacity) {
            $rows[] = [
                'kunci' => $animal,
                'label' => 'Kandang '.$animal,
                'sel' => $days->map(function (CarbonInterface $day) use ($animal, $defaultCapacity, $stays, $weekClosures, $pageQuery): array {
                    $date = $day->toDateString();
                    $cageClosure = $weekClosures->first(fn (ScheduleClosure $closure) => $closure->tanggal->toDateString() === $date
                        && $closure->layanan === 'pet_hotel'
                        && $closure->jenis_hewan === $animal);
                    $isDayClosed = $this->fullDayClosureFor($weekClosures, $date, 'pet_hotel') !== null;

                    $capacity = $cageClosure?->kuota ?? $defaultCapacity;
                    $occupied = $stays
                        ->filter(fn (Reservation $stay) => $stay->jenis_hewan === $animal
                            && $stay->tanggal->toDateString() <= $date
                            && ($stay->tanggal_checkout === null
                                ? $stay->tanggal->toDateString() === $date
                                : $stay->tanggal_checkout->toDateString() > $date))
                        ->count();
                    $remaining = max(0, $capacity - $occupied);

                    return [
                        'layanan' => 'pet_hotel',
                        'tanggal' => $date,
                        'jam' => null,
                        'jenis_hewan' => $animal,
                        'judul' => 'Kandang '.$animal,
                        'kapasitas' => $capacity,
                        'terisi' => $occupied,
                        'sisa' => $remaining,
                        'lewat' => $day->lt(today()),
                        'status' => match (true) {
                            $isDayClosed || (bool) $cageClosure?->tutup => 'tutup',
                            $remaining === 0 => 'penuh',
                            default => 'tersedia',
                        },
                        'catatan' => $isDayClosed || (bool) $cageClosure?->tutup ? 'Ditutup admin' : null,
                        'url' => route('admin.jadwal.index', $pageQuery + ['modal' => 'slot', 'tanggal' => $date, 'jenis' => $animal]),
                    ];
                })->all(),
            ];
        }

        return $rows;
    }

    /**
     * Sel matriks yang diminta lewat ?tanggal= dan ?jam= (grooming) / ?jenis= (pet hotel).
     *
     * @param  list<array{kunci: string, label: string, sel: list<array<string, mixed>>}>  $rows
     * @return array<string, mixed>|null
     */
    private function findSelectedSlot(Request $request, array $rows): ?array
    {
        $date = $request->query('tanggal');
        $rowKey = $request->query('jam') ?? $request->query('jenis');

        foreach ($rows as $row) {
            if ($row['kunci'] !== $rowKey) {
                continue;
            }

            foreach ($row['sel'] as $cell) {
                if ($cell['tanggal'] === $date) {
                    return $cell;
                }
            }
        }

        return null;
    }

    /**
     * Penutupan / override kuota khusus satu sel (slot jam grooming atau jenis kandang pet hotel).
     *
     * @param  Collection<int, ScheduleClosure>  $weekClosures
     * @param  array<string, mixed>  $slot
     */
    private function closureForSlot(Collection $weekClosures, array $slot): ?ScheduleClosure
    {
        return $weekClosures->first(fn (ScheduleClosure $closure) => $closure->tanggal->toDateString() === $slot['tanggal']
            && $closure->layanan === $slot['layanan']
            && ScheduleSetting::toHourMinute($closure->jam) === $slot['jam']
            && $closure->jenis_hewan === $slot['jenis_hewan']);
    }

    /**
     * Penutupan satu tanggal penuh untuk layanan tersebut (atau "both").
     *
     * @param  Collection<int, ScheduleClosure>  $weekClosures
     */
    private function fullDayClosureFor(Collection $weekClosures, string $date, string $service): ?ScheduleClosure
    {
        return $weekClosures->first(fn (ScheduleClosure $closure) => $closure->tanggal->toDateString() === $date
            && in_array($closure->layanan, [$service, 'both'], true)
            && $closure->isTutupTanggal());
    }
}
