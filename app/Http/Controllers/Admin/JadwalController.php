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
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as ValidationValidator;

class JadwalController extends Controller
{
    /**
     * Tab matriks jadwal yang tersedia lewat ?tab=.
     */
    public const TABS = ['grooming', 'pet-hotel'];

    /**
     * Popover slot server-side yang dibuka lewat ?modal=slot.
     */
    public const MODALS = ['slot'];

    /**
     * Panel samping (slide-over) server-side yang dibuka lewat ?panel=, tanpa JavaScript.
     */
    public const PANELS = ['tutup-tanggal', 'atur-kuota', 'atur-kapasitas'];

    /**
     * Pilihan "Berlaku untuk" pada modal Tutup tanggal, nilainya = schedule_closures.layanan.
     */
    public const CLOSURE_SCOPES = [
        'grooming' => 'Grooming saja',
        'pet_hotel' => 'Pet Hotel saja',
        'both' => 'Keduanya',
    ];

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
        $panel = in_array($request->query('panel'), self::PANELS, true) ? $request->query('panel') : null;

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
            'modal' => $modal === 'slot' && $selectedSlot === null ? null : $modal,
            'panel' => $panel,
            'selectedSlot' => $selectedSlot,
            'selectedDayClosure' => $selectedSlot === null ? null : $this->fullDayClosureFor($weekClosures, $selectedSlot['tanggal'], $selectedSlot['layanan']),
            'selectedReservations' => $selectedSlot === null ? collect() : $this->reservationsForSlot($selectedSlot),
        ]);
    }

    /**
     * Perbarui seluruh pengaturan jadwal sekaligus (grooming & pet hotel), dipakai klien API.
     */
    public function updateSettings(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate(
            $this->groomingSettingRules() + $this->petHotelSettingRules(),
            $this->settingMessages(),
        );

        return $this->saveSettings($request, $this->groomingSettingAttributes($validated) + $this->petHotelSettingAttributes($validated));
    }

    /**
     * Modal "Atur kuota & jam buka": kuota per jam, durasi slot, jam buka per hari, istirahat, reservasi terakhir.
     */
    public function updateGroomingSettings(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate($this->groomingSettingRules(), $this->settingMessages());

        return $this->saveSettings($request, $this->groomingSettingAttributes($validated));
    }

    /**
     * Modal "Atur kapasitas Pet Hotel": jumlah kandang kucing / anjing dan jam check-in / check-out.
     */
    public function updatePetHotelSettings(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate($this->petHotelSettingRules(), $this->settingMessages());

        return $this->saveSettings($request, $this->petHotelSettingAttributes($validated));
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

    /**
     * Modal "Tutup tanggal": tutup satu tanggal penuh untuk Grooming saja, Pet Hotel saja, atau keduanya.
     */
    public function storeDateClosure(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'berlaku_untuk' => ['required', Rule::in(array_keys(self::CLOSURE_SCOPES))],
        ], [
            'berlaku_untuk.required' => 'Pilih layanan yang ditutup.',
            'berlaku_untuk.in' => 'Pilihan harus Grooming saja, Pet Hotel saja, atau Keduanya.',
        ]);

        $request->merge([
            'layanan' => $request->input('berlaku_untuk'),
            'jam' => null,
            'jenis_hewan' => null,
            'kuota' => null,
            'tutup' => true,
        ]);

        $closure = ScheduleClosure::create($this->validateClosure($request));

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Tanggal berhasil ditutup.',
                'data' => $closure,
            ], 201);
        }

        return $this->redirectToIndex($request)->with('success', 'Tanggal berhasil ditutup.');
    }

    /**
     * Popover "Ubah slot": ganti kuota satu slot jam grooming / kapasitas satu jenis kandang,
     * atau tutup / buka kembali slot tersebut. Kuota sama dengan bawaan dan slot buka = override dihapus.
     */
    public function updateSlot(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'layanan' => ['required', Rule::in(['grooming', 'pet_hotel'])],
            'jam' => ['nullable', 'required_if:layanan,grooming', 'prohibited_unless:layanan,grooming', 'date_format:H:i'],
            'jenis_hewan' => ['nullable', 'required_if:layanan,pet_hotel', 'prohibited_unless:layanan,pet_hotel', Rule::in(['kucing', 'anjing'])],
            'kuota' => ['required', 'integer', 'min:0', 'max:200'],
            'tutup' => ['nullable', 'boolean'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus TTTT-BB-HH.',
            'tanggal.after_or_equal' => 'Slot yang sudah lewat tidak bisa diubah.',
            'jam.required_if' => 'Jam slot grooming wajib diisi.',
            'jam.date_format' => 'Format jam harus JJ:MM.',
            'jenis_hewan.required_if' => 'Jenis kandang wajib diisi.',
            'kuota.required' => 'Kuota wajib diisi.',
            'kuota.min' => 'Kuota tidak boleh negatif.',
        ]);

        $setting = ScheduleSetting::current();
        $date = Carbon::createFromFormat('!Y-m-d', $validated['tanggal']);
        $service = $validated['layanan'];
        $time = $validated['jam'] ?? null;
        $animal = $validated['jenis_hewan'] ?? null;

        $isDayClosed = ScheduleClosure::query()
            ->whereDate('tanggal', $date->toDateString())
            ->whereIn('layanan', [$service, 'both'])
            ->whereNull('jam')
            ->whereNull('jenis_hewan')
            ->where('tutup', true)
            ->exists();

        if ($isDayClosed) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal ini ditutup penuh. Buka kembali tanggalnya terlebih dahulu.']);
        }

        if ($service === 'grooming') {
            $slot = collect($setting->groomingAvailability($date)['slot'])->firstWhere('jam', $time);

            if ($slot === null) {
                throw ValidationException::withMessages(['jam' => 'Jam ini bukan slot grooming yang buka pada tanggal tersebut.']);
            }

            $booked = $slot['terisi'];
            $defaultQuota = $setting->kuota_grooming_per_jam;
        } else {
            $booked = $this->petHotelStays($date->toDateString(), $date->toDateString())
                ->filter(fn (Reservation $stay) => $stay->jenis_hewan === $animal && $this->isStayingOn($stay, $date->toDateString()))
                ->count();
            $defaultQuota = $animal === 'kucing' ? $setting->kapasitas_kucing : $setting->kapasitas_anjing;
        }

        $quota = (int) $validated['kuota'];

        if ($quota < $booked) {
            throw ValidationException::withMessages(['kuota' => "Kuota minimal {$booked}, sesuai yang sudah terisi."]);
        }

        $isClosed = $request->boolean('tutup');

        $existing = ScheduleClosure::query()
            ->whereDate('tanggal', $date->toDateString())
            ->where('layanan', $service)
            ->get()
            ->first(fn (ScheduleClosure $closure) => ScheduleSetting::toHourMinute($closure->jam) === $time && $closure->jenis_hewan === $animal);

        $closure = null;

        if (! $isClosed && $quota === $defaultQuota) {
            $existing?->delete();
        } else {
            $closure = $existing ?? new ScheduleClosure([
                'tanggal' => $date->toDateString(),
                'layanan' => $service,
                'jam' => $time,
                'jenis_hewan' => $animal,
            ]);

            $closure->fill([
                'tutup' => $isClosed,
                'kuota' => $quota === $defaultQuota ? null : $quota,
            ])->save();
        }

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Slot berhasil diperbarui.',
                'data' => $closure,
            ]);
        }

        return $this->redirectToIndex($request)->with('success', 'Slot berhasil diperbarui.');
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
     * @return array<string, list<mixed>>
     */
    private function groomingSettingRules(): array
    {
        $dayKeys = array_keys(ScheduleSetting::HARI);

        return [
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
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function petHotelSettingRules(): array
    {
        return [
            'kapasitas_kucing' => ['required', 'integer', 'min:0', 'max:200'],
            'kapasitas_anjing' => ['required', 'integer', 'min:0', 'max:200'],
            'checkin_mulai' => ['required', 'date_format:H:i'],
            'checkout_batas' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function settingMessages(): array
    {
        return [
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
            'checkin_mulai.required' => 'Jam check-in mulai wajib diisi.',
            'checkout_batas.required' => 'Batas jam check-out wajib diisi.',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function groomingSettingAttributes(array $validated): array
    {
        $openingHours = [];

        foreach (array_keys(ScheduleSetting::HARI) as $dayOfWeek) {
            $day = $validated['hari'][$dayOfWeek];

            $openingHours[(string) $dayOfWeek] = [
                'buka' => (bool) ($day['buka'] ?? false),
                'mulai' => $day['mulai'],
                'selesai' => $day['selesai'],
            ];
        }

        return [
            'kuota_grooming_per_jam' => $validated['kuota_grooming_per_jam'],
            'durasi_slot_menit' => $validated['durasi_slot_menit'],
            'jam_buka' => $openingHours,
            'istirahat_mulai' => $validated['istirahat_mulai'] ?? null,
            'istirahat_selesai' => $validated['istirahat_selesai'] ?? null,
            'last_slot_weekday' => $validated['last_slot_weekday'],
            'last_slot_sunday' => $validated['last_slot_sunday'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function petHotelSettingAttributes(array $validated): array
    {
        return [
            'kapasitas_kucing' => $validated['kapasitas_kucing'],
            'kapasitas_anjing' => $validated['kapasitas_anjing'],
            'checkin_mulai' => $validated['checkin_mulai'],
            'checkout_batas' => $validated['checkout_batas'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function saveSettings(Request $request, array $attributes): RedirectResponse|JsonResponse
    {
        $setting = ScheduleSetting::current();
        $setting->update($attributes);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Pengaturan jadwal berhasil diperbarui.',
                'data' => $setting,
            ]);
        }

        return $this->redirectToIndex($request)->with('success', 'Pengaturan jadwal berhasil diperbarui.');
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
        $stays = $this->petHotelStays($days->first()->toDateString(), $days->last()->toDateString());

        $capacities = ['kucing' => $setting->kapasitas_kucing, 'anjing' => $setting->kapasitas_anjing];
        $rows = [];

        foreach ($capacities as $animal => $defaultCapacity) {
            $rows[] = [
                'kunci' => $animal,
                'label' => ucfirst($animal),
                'sel' => $days->map(function (CarbonInterface $day) use ($animal, $defaultCapacity, $stays, $weekClosures, $pageQuery): array {
                    $date = $day->toDateString();
                    $cageClosure = $weekClosures->first(fn (ScheduleClosure $closure) => $closure->tanggal->toDateString() === $date
                        && $closure->layanan === 'pet_hotel'
                        && $closure->jenis_hewan === $animal);
                    $isDayClosed = $this->fullDayClosureFor($weekClosures, $date, 'pet_hotel') !== null;

                    $capacity = $cageClosure?->kuota ?? $defaultCapacity;
                    $occupied = $stays
                        ->filter(fn (Reservation $stay) => $stay->jenis_hewan === $animal && $this->isStayingOn($stay, $date))
                        ->count();
                    $remaining = max(0, $capacity - $occupied);

                    return [
                        'layanan' => 'pet_hotel',
                        'tanggal' => $date,
                        'jam' => null,
                        'jenis_hewan' => $animal,
                        'judul' => ucfirst($animal),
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

    /**
     * Reservasi pet hotel yang memakai kandang di antara dua tanggal (menginap per malam).
     *
     * @return Collection<int, Reservation>
     */
    private function petHotelStays(string $start, string $end): Collection
    {
        return Reservation::query()
            ->with('service:id,name')
            ->holdingQuota()
            ->kategori('pet-hotel')
            ->whereDate('tanggal', '<=', $end)
            ->where(fn ($query) => $query
                ->whereDate('tanggal_checkout', '>', $start)
                ->orWhere(fn ($query) => $query->whereNull('tanggal_checkout')->whereDate('tanggal', '>=', $start)))
            ->orderBy('tanggal')
            ->get();
    }

    /**
     * Anabul menginap pada malam tanggal tersebut: sejak check-in sampai sebelum hari check-out.
     */
    private function isStayingOn(Reservation $stay, string $date): bool
    {
        if ($stay->tanggal->toDateString() > $date) {
            return false;
        }

        return $stay->tanggal_checkout === null
            ? $stay->tanggal->toDateString() === $date
            : $stay->tanggal_checkout->toDateString() > $date;
    }

    /**
     * Reservasi yang memakai kuota sel terpilih: slot jam grooming, atau kandang jenis tersebut malam itu.
     *
     * @param  array<string, mixed>  $slot
     * @return Collection<int, Reservation>
     */
    private function reservationsForSlot(array $slot): Collection
    {
        if ($slot['layanan'] === 'pet_hotel') {
            return $this->petHotelStays($slot['tanggal'], $slot['tanggal'])
                ->filter(fn (Reservation $stay) => $stay->jenis_hewan === $slot['jenis_hewan'] && $this->isStayingOn($stay, $slot['tanggal']))
                ->values();
        }

        return Reservation::query()
            ->with('service:id,name')
            ->holdingQuota()
            ->kategori('grooming')
            ->whereDate('tanggal', $slot['tanggal'])
            ->orderBy('id')
            ->get()
            ->filter(fn (Reservation $reservation) => ScheduleSetting::toHourMinute($reservation->jam) === $slot['jam'])
            ->values();
    }
}
