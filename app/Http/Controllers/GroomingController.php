<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GroomingController extends Controller
{
    /**
     * Batas pemesanan grooming paling jauh dari hari ini.
     */
    public const MAX_DAYS_AHEAD = 30;

    /**
     * Halaman pemesanan grooming: paket, anabul milik user, dan slot jam pada tanggal terpilih.
     *
     * Tanggal dibaca dari ?tanggal=YYYY-MM-DD. Bila kosong, tidak valid, sudah lewat, atau
     * melebihi batas pemesanan, dipakai hari ini; bila hari ini sudah tidak ada slot tersedia, besok.
     */
    public function create(Request $request): View|JsonResponse
    {
        $setting = ScheduleSetting::current();
        $selectedDate = $this->requestedDate($request) ?? $this->defaultDate($setting);
        $availability = $setting->groomingAvailability($selectedDate);

        $services = Service::query()
            ->where('category', 'grooming')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $pets = auth()->user()?->pets ?? collect();

        $data = [
            'services' => $services,
            'pets' => $pets,
            'selectedDate' => $selectedDate->toDateString(),
            'minDate' => today()->toDateString(),
            'maxDate' => today()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
            'isClosed' => $availability['tutup'],
            'closedReason' => $availability['alasan'],
            'slots' => $availability['slot'],
        ];

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['data' => $data]);
        }

        return view('grooming.create', $data + [
            'dateOptions' => $this->upcomingDateOptions($setting),
            'latestReservation' => $this->latestBookedReservation($request),
        ]);
    }

    /**
     * Pilihan cepat 7 hari ke depan beserta jumlah jam yang masih bisa dipesan.
     *
     * @return list<array{date: string, day: string, label: string, available: int, closed: bool}>
     */
    private function upcomingDateOptions(ScheduleSetting $setting): array
    {
        $options = [];

        foreach (range(0, 6) as $offset) {
            $date = today()->addDays($offset);
            $availability = $setting->groomingAvailability($date);

            $options[] = [
                'date' => $date->toDateString(),
                'day' => $offset === 0 ? 'Hari ini' : ($offset === 1 ? 'Besok' : $date->locale('id')->translatedFormat('D')),
                'label' => $date->locale('id')->translatedFormat('j M'),
                'available' => collect($availability['slot'])->where('tersedia', true)->count(),
                'closed' => $availability['tutup'],
            ];
        }

        return $options;
    }

    /**
     * Reservasi yang baru saja dibuat (kode dari flash session), hanya bila milik user yang login.
     */
    private function latestBookedReservation(Request $request): ?Reservation
    {
        $code = $request->session()->get('kode_booking');

        if (! is_string($code) || $request->user() === null) {
            return null;
        }

        return Reservation::query()
            ->with('service:id,name')
            ->where('kode_booking', $code)
            ->where('user_id', $request->user()->id)
            ->first();
    }

    /**
     * Simpan pemesanan grooming.
     *
     * Kuota dicek ulang di dalam transaksi setelah baris schedule_settings dikunci (lockForUpdate),
     * sehingga dua pemesanan bersamaan pada slot terakhir dijalankan bergiliran dan yang kedua ditolak.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('category', 'grooming')->where('is_active', true),
            ],
            'pet_id' => [
                'required',
                'integer',
                Rule::exists('pets', 'id')->where('user_id', $user->id),
            ],
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.today()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
            ],
            'jam' => ['required', 'date_format:H:i'],
            'no_hp_pemilik' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'kondisi_sehat' => ['nullable', 'boolean'],
            'ada_kutu' => ['nullable', 'boolean'],
            'galak_agresif' => ['nullable', 'boolean'],
            'catatan_pemilik' => ['nullable', 'string', 'max:500'],
        ], [
            'service_id.required' => 'Pilih paket grooming.',
            'service_id.exists' => 'Paket grooming tidak tersedia.',
            'pet_id.required' => 'Pilih anabul yang akan di-grooming.',
            'pet_id.exists' => 'Anabul tidak ditemukan di akun kamu.',
            'tanggal.required' => 'Pilih tanggal grooming.',
            'tanggal.date_format' => 'Format tanggal harus TTTT-BB-HH.',
            'tanggal.after_or_equal' => 'Tanggal grooming tidak boleh di masa lalu.',
            'tanggal.before_or_equal' => 'Pemesanan paling lambat '.self::MAX_DAYS_AHEAD.' hari dari hari ini.',
            'jam.required' => 'Pilih jam grooming.',
            'jam.date_format' => 'Format jam harus JJ:MM.',
            'no_hp_pemilik.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'no_hp_pemilik.regex' => 'Nomor HP hanya berisi angka, spasi, +, atau -, 8–20 karakter.',
            'catatan_pemilik.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $service = Service::query()->findOrFail($validated['service_id']);
        $pet = $user->pets()->findOrFail($validated['pet_id']);
        $species = $this->petSpecies($pet);

        if ($species === null) {
            throw ValidationException::withMessages(['pet_id' => 'Jenis anabul harus kucing atau anjing.']);
        }

        if (filled($service->target_pet) && ! str_contains(strtolower($service->target_pet), $species)) {
            throw ValidationException::withMessages(['service_id' => "Paket {$service->name} khusus untuk {$service->target_pet}."]);
        }

        $date = Carbon::createFromFormat('!Y-m-d', $validated['tanggal']);
        $time = $validated['jam'];

        $reservation = DB::transaction(function () use ($user, $service, $pet, $species, $date, $time, $validated): Reservation {
            // Satu baris pengaturan jadwal dipakai sebagai kunci: pemesanan grooming lain menunggu sampai transaksi ini selesai.
            $setting = ScheduleSetting::query()->lockForUpdate()->first() ?? ScheduleSetting::current();

            $this->ensureSlotIsBookable($setting->groomingAvailability($date), $time);

            $total = (int) $service->price;
            $deposit = min(max((int) $service->dp_amount, 0), $total);
            $needsPayment = $deposit > 0;
            $isHealthy = $this->isChecked($validated, 'kondisi_sehat', true);
            $hasScreeningConcern = ! $isHealthy || $this->isChecked($validated, 'ada_kutu') || $this->isChecked($validated, 'galak_agresif');

            return Reservation::create([
                'kode_booking' => Reservation::generateKodeBooking('GRM', $date),
                'user_id' => $user->id,
                'pet_id' => $pet->id,
                'service_id' => $service->id,
                'sumber' => 'online',
                'nama_pemilik' => $user->name,
                'no_hp_pemilik' => trim($validated['no_hp_pemilik']),
                'email_pemilik' => $user->email,
                'nama_hewan' => $pet->name,
                'jenis_hewan' => $species,
                'jenis_kelamin' => in_array(strtolower((string) $pet->gender), ['jantan', 'betina'], true) ? strtolower($pet->gender) : null,
                'ras' => $pet->breed,
                'umur' => $pet->age_years !== null ? $pet->age_years.' tahun' : null,
                'berat_kg' => $pet->weight_kg,
                'tanggal' => $date->toDateString(),
                'jam' => $time,
                'jumlah_hari' => 1,
                'harga_satuan' => $total,
                'total_biaya' => $total,
                'dp_persen' => $total > 0 ? (int) round($deposit / $total * 100) : 0,
                'nominal_dp' => $deposit,
                'sisa_bayar' => $total - $deposit,
                'opsi_bayar' => 'dp',
                'status' => $needsPayment ? Reservation::MENUNGGU_PEMBAYARAN : Reservation::DISETUJUI,
                'batas_bayar_at' => $needsPayment ? now()->addHours($this->paymentDeadlineHours()) : null,
                'disetujui_at' => $needsPayment ? null : now(),
                'disetujui_oleh' => $needsPayment ? null : 'Sistem (tanpa DP)',
                'kondisi_sehat' => $isHealthy,
                'ada_kutu' => $this->isChecked($validated, 'ada_kutu'),
                'galak_agresif' => $this->isChecked($validated, 'galak_agresif'),
                'catatan_pemilik' => $validated['catatan_pemilik'] ?? null,
                'perlu_pertimbangan' => $hasScreeningConcern,
            ]);
        });

        $message = $reservation->status === Reservation::MENUNGGU_PEMBAYARAN
            ? "Reservasi {$reservation->kode_booking} berhasil dibuat. Bayar DP Rp ".number_format($reservation->nominal_dp, 0, ',', '.')
                .' sebelum '.$reservation->batas_bayar_at->locale('id')->translatedFormat('j M Y, H.i').' agar jadwal tidak dibatalkan.'
            : "Reservasi {$reservation->kode_booking} berhasil dibuat dan langsung disetujui.";

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'data' => $reservation,
            ], 201);
        }

        return redirect()
            ->route('grooming.create', ['tanggal' => $date->toDateString()])
            ->with('success', $message)
            ->with('kode_booking', $reservation->kode_booking);
    }

    /**
     * @param  array{tutup: bool, alasan: ?string, slot: list<array{jam: string, label: string, kuota: int, terisi: int, sisa: int, tutup: bool, lewat: bool, tersedia: bool}>}  $availability
     *
     * @throws ValidationException
     */
    private function ensureSlotIsBookable(array $availability, string $time): void
    {
        if ($availability['tutup']) {
            throw ValidationException::withMessages([
                'tanggal' => 'Grooming tutup pada tanggal ini'.($availability['alasan'] ? ': '.$availability['alasan'] : '').'. Pilih tanggal lain.',
            ]);
        }

        $slot = collect($availability['slot'])->firstWhere('jam', $time);
        $label = str_replace(':', '.', $time);

        $error = match (true) {
            $slot === null => "Jam {$label} bukan jadwal grooming pada tanggal ini.",
            $slot['tutup'] => "Jam {$label} ditutup. Pilih jam lain.",
            $slot['lewat'] => "Jam {$label} sudah lewat. Pilih jam lain.",
            $slot['sisa'] <= 0 => "Jam {$label} sudah penuh. Pilih jam lain.",
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['jam' => $error]);
        }
    }

    /**
     * pets.species berisi "Kucing" / "Anjing"; reservations.jenis_hewan memakai huruf kecil.
     */
    private function petSpecies(Pet $pet): ?string
    {
        $species = strtolower(trim((string) $pet->species));

        return in_array($species, ['kucing', 'anjing'], true) ? $species : null;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function isChecked(array $validated, string $field, bool $default = false): bool
    {
        return filter_var($validated[$field] ?? $default, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Batas bayar DP dalam jam, dibaca dari angka pertama di Pengaturan ("2 jam setelah reservasi" → 2).
     */
    private function paymentDeadlineHours(): int
    {
        preg_match('/\d+/', (string) Setting::current()->dp_deadline, $matches);

        return max(1, (int) ($matches[0] ?? 2));
    }

    private function requestedDate(Request $request): ?Carbon
    {
        $requested = $request->query('tanggal');

        if (! is_string($requested) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $requested) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $requested);

        if ($date === false || $date->format('Y-m-d') !== $requested) {
            return null;
        }

        if ($date->lt(today()) || $date->gt(today()->addDays(self::MAX_DAYS_AHEAD))) {
            return null;
        }

        return $date;
    }

    private function defaultDate(ScheduleSetting $setting): Carbon
    {
        $hasAvailableSlotToday = collect($setting->groomingAvailability(today())['slot'])
            ->contains('tersedia', true);

        return $hasAvailableSlotToday ? today() : today()->addDay();
    }
}
