<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleClosure;
use App\Models\ScheduleSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;

class JadwalController extends Controller
{
    /**
     * Pengaturan jadwal aktif beserta penutupan / override jadwal mulai hari ini.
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

        return view('admin.jadwal.index', [
            'setting' => $setting,
            'closures' => $closures,
            'editingClosure' => $closures->firstWhere('id', $request->integer('edit')),
            'affectedReservations' => $this->affectedReservations($closures),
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

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Pengaturan jadwal berhasil diperbarui.');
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

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Penutupan jadwal berhasil ditambahkan.');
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

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Penutupan jadwal berhasil diperbarui.');
    }

    public function destroyClosure(Request $request, ScheduleClosure $closure): RedirectResponse|JsonResponse
    {
        $closure->delete();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'deleted' => true,
            ]);
        }

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Penutupan jadwal berhasil dihapus.');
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
}
