<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Wizard "Buat reservasi" pelanggan untuk Grooming (per jam) dan Pet Hotel (per malam).
 */
class GroomingController extends Controller
{
    /**
     * Batas pemesanan (tanggal grooming / check-in) paling jauh dari hari ini.
     */
    public const MAX_DAYS_AHEAD = 30;

    /**
     * Lama menginap maksimal sekali pesan.
     */
    public const MAX_NIGHTS = 14;

    /**
     * Jumlah kartu tanggal menginap di langkah 2 Pet Hotel.
     */
    public const PET_HOTEL_DATE_CARDS = 10;

    /**
     * Langkah wizard (?step=1..4).
     */
    public const STEPS = [
        1 => 'Layanan & anabul',
        2 => 'Paket & jadwal',
        3 => 'Skrining awal',
        4 => 'Bayar DP',
    ];

    /**
     * Pertanyaan skrining awal: kolom reservations => [label, jawaban bawaan].
     */
    public const SCREENING_QUESTIONS = [
        'kondisi_sehat' => ['Kondisi sehat', true],
        'vaksin_valid' => ['Vaksin ≤ 1 tahun', true],
        'ada_kutu' => ['Ada kutu / caplak', false],
        'galak_agresif' => ['Galak / agresif', false],
    ];

    /**
     * Syarat penitipan Pet Hotel yang wajib disetujui di langkah 3.
     */
    public const PET_HOTEL_TERMS = [
        'Hewan WAJIB sudah divaksinasi dalam jangka waktu 1 tahun terakhir.',
        'Tidak ada kutu / caplak (jika ada, WAJIB bersedia diberikan obat kutu).',
        'Hewan WAJIB dalam kondisi sehat.',
    ];

    /**
     * Harga per malam bila paket Pet Hotel belum mengisi harga per ukuran.
     */
    private const PET_HOTEL_DEFAULT_RATES = [
        'kucing' => 45000,
        'small' => 40000,
        'medium' => 60000,
        'large' => 80000,
    ];

    /**
     * Wizard tanpa JavaScript.
     *
     * Semua pilihan dibawa lewat query string (layanan, pet_id, service_id, tanggal, jam, checkin, checkout,
     * skrining, syarat_disetujui). Kartu pilihan di langkah 1–2 adalah tautan, sehingga RINGKASAN langsung
     * diperbarui setiap kali diklik. Bila langkah sebelumnya belum lengkap, halaman berhenti di langkah itu
     * dan menampilkan pesan kesalahannya.
     */
    public function create(Request $request): View|JsonResponse
    {
        $setting = ScheduleSetting::current();
        $wizard = $this->wizardState($request);
        $pets = $request->user()?->pets()->orderBy('id')->get() ?? collect();

        if ($wizard['pet_id'] !== null && ! $pets->contains('id', $wizard['pet_id'])) {
            $wizard['pet_id'] = null;
        }

        if ($wizard['pet_id'] === null && $pets->count() === 1) {
            $wizard['pet_id'] = $pets->first()->id;
        }

        $selectedDate = $this->parseBookableDate($wizard['tanggal']) ?? $this->defaultDate($setting);
        $availability = $setting->groomingAvailability($selectedDate);

        $services = Service::query()
            ->where('category', 'grooming')
            ->where('is_active', true)
            ->orderBy('price')
            ->orderBy('id')
            ->get();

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

        $wizard['tanggal'] = $selectedDate->toDateString();
        $isPetHotel = $wizard['layanan'] === 'pet-hotel';

        $pet = $pets->firstWhere('id', $wizard['pet_id']);
        $species = $pet ? $this->petSpecies($pet) : null;
        $matchingServices = $services->filter(fn (Service $service) => $this->serviceFitsSpecies($service, $species))->values();
        $service = $matchingServices->firstWhere('id', $wizard['service_id']);
        $slot = collect($availability['slot'])->firstWhere('jam', $wizard['jam']);

        $hotelService = $this->petHotelService();
        $hotelRate = $hotelService && $pet && $species ? $this->petHotelRate($hotelService, $pet, $species) : null;
        $hotelNights = $species ? $setting->petHotelAvailability(today(), self::PET_HOTEL_DATE_CARDS + 1, $species) : [];
        [$stay, $stayError] = $isPetHotel && $species ? $this->resolveStay($setting, $wizard['checkin'], $wizard['checkout'], $species) : [null, null];

        $requestedStep = min(4, max(1, $request->integer('step', 1)));
        [$step, $stepErrors] = $this->reachableStep($requestedStep, $wizard, $pet, $species, $service, $availability, $slot, $hotelService, $stay, $stayError);

        $wizard['catatan_pemilik'] ??= $pet?->notes;
        $wizard['max_step'] = max($wizard['max_step'], $step);

        $total = match (true) {
            $isPetHotel => $hotelRate && $stay ? $hotelRate['harga'] * $stay['malam'] : 0,
            default => (int) ($service?->price ?? 0),
        };
        $depositSource = $isPetHotel ? $hotelService : $service;
        $deposit = $total > 0 && $depositSource ? min(max((int) $depositSource->dp_amount, 0), $total) : 0;
        $shop = Setting::current();

        $view = view('grooming.create', $data + [
            'step' => $step,
            'wizard' => $wizard,
            'isPetHotel' => $isPetHotel,
            'modal' => $step === 1 && $request->query('modal') === 'tambah-anabul' ? 'tambah-anabul' : null,
            'selectedPet' => $pet,
            'selectedService' => $service,
            'selectedSlot' => $slot,
            'matchingServices' => $matchingServices,
            'cheapestPrice' => $services->min('price'),
            'slotDuration' => $setting->durasi_slot_menit,
            'petHotelStartingPrice' => $this->petHotelStartingPrice($hotelService),
            'dateOptions' => $this->upcomingDateOptions($setting),
            'openingHoursSummary' => $this->openingHoursSummary($setting),
            'breakSummary' => $this->breakSummary($setting),
            'hotelService' => $hotelService,
            'hotelRate' => $hotelRate,
            'hotelDeposit' => max((int) ($hotelService?->dp_amount ?? 0), 0),
            'hotelDateCards' => $this->petHotelDateCards($hotelNights, $wizard['checkin'], $wizard['checkout']),
            'stay' => $stay,
            'checkInTime' => $this->dotTime($setting->checkin_mulai) ?? '09.00',
            'checkOutTime' => $this->dotTime($setting->checkout_batas) ?? '12.00',
            'summaryRows' => $this->summaryRows($wizard, $pet, $service, $hotelService, $hotelRate, $stay, $step),
            'summary' => [
                'ada_harga' => $step >= 2 && ($total > 0 || ($service !== null && ! $isPetHotel)),
                'total' => $total,
                'dp' => $deposit,
                'sisa' => $total - $deposit,
            ],
            'payment' => [
                'shop_name' => $shop->shop_name,
                'shop_label' => $this->shopLabel($shop),
                'qris_url' => $shop->qris_image ? asset($shop->qris_image) : null,
                'bank' => $this->bankAccountParts((string) $shop->bank_account),
                'deadline_hours' => $this->paymentDeadlineHours(),
                'deadline_label' => $this->paymentDeadlineLabel(),
            ],
            'petSpeciesById' => $pets->mapWithKeys(fn (Pet $item) => [$item->id => $this->petSpecies($item)])->all(),
            'latestReservation' => $this->latestBookedReservation($request),
        ]);

        return $stepErrors->isEmpty() ? $view : $view->withErrors($stepErrors);
    }

    /**
     * Modal "Tambah anabul": simpan anabul baru ke Anabul Saya lalu kembali ke langkah 1 dengan anabul itu terpilih.
     */
    public function storePet(Request $request): RedirectResponse
    {
        $this->normalizeWeightInput($request);

        $validated = $request->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'name' => ['required', 'string', 'max:100'],
            'species' => ['required', Rule::in(['Anjing', 'Kucing'])],
            'gender' => ['required', Rule::in(['Jantan', 'Betina'])],
            'breed' => ['required', 'string', 'max:100'],
            'age_years' => ['required', 'integer', 'min:0', 'max:40'],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'layanan' => ['nullable', Rule::in(['grooming', 'pet-hotel'])],
        ], [
            'photo.image' => 'Foto anabul harus berupa gambar.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'name.required' => 'Nama anabul wajib diisi.',
            'species.required' => 'Pilih jenis anabul.',
            'species.in' => 'Jenis anabul harus Anjing atau Kucing.',
            'gender.required' => 'Pilih jenis kelamin anabul.',
            'gender.in' => 'Jenis kelamin harus Jantan atau Betina.',
            'breed.required' => 'Ras / breed wajib diisi.',
            'age_years.required' => 'Umur anabul wajib diisi.',
            'age_years.integer' => 'Umur ditulis dalam angka tahun.',
            'weight_kg.required' => 'Berat anabul wajib diisi.',
            'weight_kg.min' => 'Berat minimal 0,1 kg.',
        ]);

        $pet = $request->user()->pets()->make(Arr::only($validated, ['name', 'species', 'gender', 'breed', 'weight_kg', 'notes']));

        // age_years & hotel_size tidak ada di $fillable model Pet, jadi diisi langsung.
        $pet->forceFill([
            'age_years' => (int) $validated['age_years'],
            'hotel_size' => Pet::resolveHotelSize($validated['species'], (float) $validated['weight_kg']),
            'photo_path' => $request->hasFile('photo') ? 'storage/'.$request->file('photo')->store('pets', 'public') : null,
        ])->save();

        return redirect()
            ->route('grooming.create', ['step' => 1, 'layanan' => $validated['layanan'] ?? 'grooming', 'pet_id' => $pet->id])
            ->with('success', "{$pet->name} tersimpan ke Anabul Saya dan langsung terpilih.");
    }

    /**
     * Simpan reservasi (langkah 4) untuk Grooming atau Pet Hotel.
     *
     * Kuota dicek ulang di dalam transaksi setelah baris schedule_settings dikunci (lockForUpdate):
     * slot jam untuk Grooming, kandang per malam untuk Pet Hotel. Dua pemesanan bersamaan pada sisa terakhir
     * dijalankan bergiliran sehingga yang kedua ditolak. "Bayar nanti" menyimpan reservasi menunggu pembayaran;
     * "Kirim bukti" menyertakan bukti DP sehingga reservasi menunggu verifikasi admin.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $isPetHotel = $request->input('layanan') === 'pet-hotel';

        $validated = $request->validate([
            'layanan' => ['nullable', Rule::in(['grooming', 'pet-hotel'])],
            'service_id' => $isPetHotel ? ['nullable'] : [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('category', 'grooming')->where('is_active', true),
            ],
            'pet_id' => [
                'required',
                'integer',
                Rule::exists('pets', 'id')->where('user_id', $user->id),
            ],
            'tanggal' => $isPetHotel ? ['nullable'] : [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.today()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
            ],
            'jam' => $isPetHotel ? ['nullable'] : ['required', 'date_format:H:i'],
            'checkin' => $isPetHotel ? [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.today()->addDays(self::MAX_DAYS_AHEAD)->toDateString(),
            ] : ['nullable'],
            'checkout' => $isPetHotel ? ['required', 'date_format:Y-m-d', 'after:checkin'] : ['nullable'],
            'syarat_disetujui' => $isPetHotel ? ['accepted'] : ['nullable'],
            'kondisi_sehat' => ['nullable', 'boolean'],
            'vaksin_valid' => ['nullable', 'boolean'],
            'ada_kutu' => ['nullable', 'boolean'],
            'galak_agresif' => ['nullable', 'boolean'],
            'catatan_pemilik' => ['nullable', 'string', 'max:500'],
            'metode_bayar' => ['nullable', Rule::in(['qris', 'transfer', 'transfer_bank'])],
            'aksi' => ['nullable', Rule::in(['bayar_nanti', 'kirim_bukti'])],
            'bukti_bayar' => ['exclude_unless:aksi,kirim_bukti', 'nullable', 'required_if:aksi,kirim_bukti', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'service_id.required' => 'Pilih paket grooming.',
            'service_id.exists' => 'Paket grooming tidak tersedia.',
            'pet_id.required' => 'Pilih anabul untuk reservasi ini.',
            'pet_id.exists' => 'Anabul tidak ditemukan di akun kamu.',
            'tanggal.required' => 'Pilih tanggal grooming.',
            'tanggal.date_format' => 'Format tanggal harus TTTT-BB-HH.',
            'tanggal.after_or_equal' => 'Tanggal grooming tidak boleh di masa lalu.',
            'tanggal.before_or_equal' => 'Pemesanan paling lambat '.self::MAX_DAYS_AHEAD.' hari dari hari ini.',
            'jam.required' => 'Pilih jam grooming.',
            'jam.date_format' => 'Format jam harus JJ:MM.',
            'checkin.required' => 'Pilih tanggal check-in.',
            'checkin.after_or_equal' => 'Tanggal check-in tidak boleh di masa lalu.',
            'checkin.before_or_equal' => 'Check-in paling lambat '.self::MAX_DAYS_AHEAD.' hari dari hari ini.',
            'checkout.required' => 'Pilih tanggal check-out.',
            'checkout.after' => 'Tanggal check-out harus setelah check-in.',
            'syarat_disetujui.accepted' => 'Centang persetujuan syarat penitipan untuk lanjut ke pembayaran DP.',
            'catatan_pemilik.max' => 'Catatan maksimal 500 karakter.',
            'metode_bayar.in' => 'Metode bayar harus QRIS atau transfer bank.',
            'bukti_bayar.required_if' => 'Unggah bukti bayar DP, atau pilih Bayar nanti.',
            'bukti_bayar.image' => 'Bukti bayar harus berupa gambar.',
            'bukti_bayar.mimes' => 'Bukti bayar harus JPG atau PNG.',
            'bukti_bayar.max' => 'Ukuran bukti bayar maksimal 2 MB.',
        ]);

        $pet = $user->pets()->findOrFail($validated['pet_id']);
        $species = $this->petSpecies($pet);

        if ($species === null) {
            throw ValidationException::withMessages(['pet_id' => 'Jenis anabul harus kucing atau anjing.']);
        }

        $reservation = $isPetHotel
            ? $this->storePetHotel($request, $validated, $pet, $species)
            : $this->storeGrooming($request, $validated, $pet, $species);

        $message = match ($reservation->status) {
            Reservation::MENUNGGU_PEMBAYARAN => "Reservasi {$reservation->kode_booking} berhasil dibuat. Bayar DP Rp ".number_format($reservation->nominal_dp, 0, ',', '.')
                .' sebelum '.$reservation->batas_bayar_at->locale('id')->translatedFormat('j M Y, H.i').' agar jadwal tidak dibatalkan.',
            Reservation::MENUNGGU_VERIFIKASI => "Reservasi {$reservation->kode_booking} berhasil dibuat. Bukti DP sedang diverifikasi admin.",
            default => "Reservasi {$reservation->kode_booking} berhasil dibuat dan langsung disetujui.",
        };

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'data' => $reservation,
            ], 201);
        }

        return redirect()
            ->route('grooming.create')
            ->with('success', $message)
            ->with('kode_booking', $reservation->kode_booking);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function storeGrooming(Request $request, array $validated, Pet $pet, string $species): Reservation
    {
        $service = Service::query()->findOrFail($validated['service_id']);

        if (! $this->serviceFitsSpecies($service, $species)) {
            throw ValidationException::withMessages(['service_id' => "Paket {$service->name} khusus untuk {$service->target_pet}."]);
        }

        $date = Carbon::createFromFormat('!Y-m-d', $validated['tanggal']);
        $time = $validated['jam'];

        return DB::transaction(function () use ($request, $validated, $pet, $species, $service, $date, $time): Reservation {
            // Satu baris pengaturan jadwal dipakai sebagai kunci: pemesanan lain menunggu sampai transaksi ini selesai.
            $setting = ScheduleSetting::query()->lockForUpdate()->first() ?? ScheduleSetting::current();

            $this->ensureSlotIsBookable($setting->groomingAvailability($date), $time);

            $total = (int) $service->price;

            return Reservation::create([
                'kode_booking' => Reservation::generateKodeBooking('GRM', $date),
                'service_id' => $service->id,
                'jenis_layanan' => Reservation::LAYANAN_GROOMING,
                'tanggal' => $date->toDateString(),
                'jam' => $time,
                'jumlah_hari' => 1,
                'harga_satuan' => $total,
            ] + $this->commonReservationAttributes($request, $validated, $pet, $species, $total, (int) $service->dp_amount));
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function storePetHotel(Request $request, array $validated, Pet $pet, string $species): Reservation
    {
        $service = $this->petHotelService();

        if ($service === null) {
            throw ValidationException::withMessages(['layanan' => 'Pet Hotel belum bisa dipesan online. Hubungi admin lewat WhatsApp.']);
        }

        $rate = $this->petHotelRate($service, $pet, $species);

        return DB::transaction(function () use ($request, $validated, $pet, $species, $service, $rate): Reservation {
            $setting = ScheduleSetting::query()->lockForUpdate()->first() ?? ScheduleSetting::current();

            [$stay, $error] = $this->resolveStay($setting, $validated['checkin'], $validated['checkout'], $species);

            if ($error !== null) {
                throw ValidationException::withMessages(['checkin' => $error]);
            }

            $total = $rate['harga'] * $stay['malam'];

            return Reservation::create([
                'kode_booking' => Reservation::generateKodeBooking('HTL', $stay['checkin']),
                'service_id' => $service->id,
                'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
                'ukuran' => $rate['ukuran'],
                'tanggal' => $stay['checkin']->toDateString(),
                'jam' => ScheduleSetting::toHourMinute($setting->checkin_mulai),
                'tanggal_checkout' => $stay['checkout']->toDateString(),
                'jam_checkout' => ScheduleSetting::toHourMinute($setting->checkout_batas),
                'jumlah_hari' => $stay['malam'],
                'harga_satuan' => $rate['harga'],
                'syarat_disetujui' => true,
            ] + $this->commonReservationAttributes($request, $validated, $pet, $species, $total, (int) $service->dp_amount));
        });
    }

    /**
     * Data pemilik, anabul, biaya, pembayaran DP, dan skrining yang sama untuk Grooming & Pet Hotel.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function commonReservationAttributes(Request $request, array $validated, Pet $pet, string $species, int $total, int $depositAmount): array
    {
        $user = $request->user();
        $deposit = min(max($depositAmount, 0), $total);
        $needsPayment = $deposit > 0;
        $hasProof = $needsPayment && ($validated['aksi'] ?? 'bayar_nanti') === 'kirim_bukti';
        $isHealthy = $this->isChecked($validated, 'kondisi_sehat', true);
        $isVaccinated = $this->isChecked($validated, 'vaksin_valid', true);

        return [
            'user_id' => $user->id,
            'pet_id' => $pet->id,
            'sumber' => 'online',
            'nama_pemilik' => $user->name,
            'no_hp_pemilik' => $this->customerPhone($user),
            'email_pemilik' => $user->email,
            'nama_hewan' => $pet->name,
            'jenis_hewan' => $species,
            'jenis_kelamin' => in_array(strtolower((string) $pet->gender), ['jantan', 'betina'], true) ? strtolower($pet->gender) : null,
            'ras' => $pet->breed,
            'umur' => $pet->age_years !== null ? $pet->age_years.' tahun' : null,
            'berat_kg' => $pet->weight_kg,
            'total_biaya' => $total,
            'dp_persen' => $total > 0 ? (int) round($deposit / $total * 100) : 0,
            'nominal_dp' => $deposit,
            'sisa_bayar' => $total - $deposit,
            'opsi_bayar' => 'dp',
            'metode_bayar' => match ($validated['metode_bayar'] ?? null) {
                'transfer', 'transfer_bank' => 'transfer_bank',
                'qris' => 'qris',
                default => null,
            },
            'bukti_path' => $hasProof ? 'storage/'.$request->file('bukti_bayar')->store('bukti-dp', 'public') : null,
            'bukti_uploaded_at' => $hasProof ? now() : null,
            'status' => match (true) {
                ! $needsPayment => Reservation::DISETUJUI,
                $hasProof => Reservation::MENUNGGU_VERIFIKASI,
                default => Reservation::MENUNGGU_PEMBAYARAN,
            },
            'batas_bayar_at' => $needsPayment ? now()->addHours($this->paymentDeadlineHours()) : null,
            'disetujui_at' => $needsPayment ? null : now(),
            'disetujui_oleh' => $needsPayment ? null : 'Sistem (tanpa DP)',
            'kondisi_sehat' => $isHealthy,
            'vaksin_valid' => $isVaccinated,
            'ada_kutu' => $this->isChecked($validated, 'ada_kutu'),
            'galak_agresif' => $this->isChecked($validated, 'galak_agresif'),
            'catatan_pemilik' => $validated['catatan_pemilik'] ?? null,
            'perlu_pertimbangan' => ! $isHealthy || ! $isVaccinated || $this->isChecked($validated, 'ada_kutu') || $this->isChecked($validated, 'galak_agresif'),
        ];
    }

    /**
     * Terima berat dengan koma maupun titik desimal (mis. "5,6" menjadi "5.6") sebelum divalidasi.
     */
    private function normalizeWeightInput(Request $request): void
    {
        if (is_string($request->input('weight_kg'))) {
            $request->merge(['weight_kg' => str_replace(',', '.', trim($request->input('weight_kg')))]);
        }
    }

    /**
     * Pilihan wizard dari query string. Nilai yang tidak dikenali diabaikan; layanan bawaan grooming.
     *
     * @return array{layanan: string, pet_id: ?int, service_id: ?int, tanggal: ?string, jam: ?string, checkin: ?string, checkout: ?string, kondisi_sehat: bool, vaksin_valid: bool, ada_kutu: bool, galak_agresif: bool, syarat_disetujui: bool, catatan_pemilik: ?string, metode_bayar: ?string, max_step: int}
     */
    private function wizardState(Request $request): array
    {
        $time = $request->query('jam');
        $dateOrNull = fn (mixed $value) => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;

        $state = [
            'layanan' => $request->query('layanan') === 'pet-hotel' ? 'pet-hotel' : 'grooming',
            'pet_id' => $request->integer('pet_id') ?: null,
            'service_id' => $request->integer('service_id') ?: null,
            'tanggal' => $dateOrNull($request->query('tanggal')),
            'jam' => is_string($time) && preg_match('/^\d{2}:\d{2}$/', $time) === 1 ? $time : null,
            'checkin' => $dateOrNull($request->query('checkin')),
            'checkout' => $dateOrNull($request->query('checkout')),
        ];

        foreach (self::SCREENING_QUESTIONS as $field => [, $default]) {
            $state[$field] = $request->has($field) ? $request->boolean($field) : $default;
        }

        $state['syarat_disetujui'] = $request->boolean('syarat_disetujui');
        $state['catatan_pemilik'] = $request->has('catatan_pemilik') ? (string) $request->query('catatan_pemilik', '') : null;
        $state['metode_bayar'] = match ($request->query('metode_bayar')) {
            'qris' => 'qris',
            'transfer', 'transfer_bank' => 'transfer',
            default => null,
        };
        $state['max_step'] = min(4, max(1, $request->integer('max_step', 1)));

        return $state;
    }

    /**
     * Langkah terjauh yang boleh ditampilkan untuk langkah yang diminta, beserta pesan kesalahan langkah yang belum lengkap.
     *
     * @param  array<string, mixed>  $wizard
     * @param  array{tutup: bool, alasan: ?string, slot: list<array<string, mixed>>}  $availability
     * @param  array<string, mixed>|null  $slot
     * @param  array{checkin: Carbon, checkout: Carbon, malam: int}|null  $stay
     * @return array{0: int, 1: MessageBag}
     */
    private function reachableStep(int $requestedStep, array $wizard, ?Pet $pet, ?string $species, ?Service $service, array $availability, ?array $slot, ?Service $hotelService, ?array $stay, ?string $stayError): array
    {
        $errors = new MessageBag;

        if ($requestedStep === 1) {
            return [1, $errors];
        }

        if ($pet === null) {
            $errors->add('pet_id', 'Pilih anabul untuk reservasi ini.');
        } elseif ($species === null) {
            $errors->add('pet_id', 'Jenis anabul harus kucing atau anjing.');
        }

        if ($errors->isNotEmpty()) {
            return [1, $errors];
        }

        if ($requestedStep === 2) {
            return [2, $errors];
        }

        if ($wizard['layanan'] === 'pet-hotel') {
            if ($hotelService === null) {
                $errors->add('layanan', 'Pet Hotel belum bisa dipesan online. Hubungi admin lewat WhatsApp.');
            } elseif ($stay === null) {
                $errors->add('checkin', $stayError ?? 'Pilih tanggal check-in dan check-out.');
            }
        } else {
            if ($service === null) {
                $errors->add('service_id', 'Pilih paket grooming yang sesuai.');
            }

            if ($availability['tutup']) {
                $errors->add('tanggal', 'Grooming tutup pada tanggal ini'.($availability['alasan'] ? ': '.$availability['alasan'] : '').'. Pilih tanggal lain.');
            } elseif ($slot === null || ! $slot['tersedia']) {
                $errors->add('jam', 'Pilih jam yang masih tersedia.');
            }
        }

        if ($errors->isNotEmpty()) {
            return [2, $errors];
        }

        if ($requestedStep === 3) {
            return [3, $errors];
        }

        if ($wizard['layanan'] === 'pet-hotel' && ! $wizard['syarat_disetujui']) {
            $errors->add('syarat_disetujui', 'Centang persetujuan syarat penitipan untuk lanjut ke pembayaran DP.');

            return [3, $errors];
        }

        return [4, $errors];
    }

    /**
     * Periksa tanggal menginap: check-in dalam rentang pesan, check-out setelahnya, check-in tidak ditutup,
     * dan kandang jenis tersebut masih ada untuk setiap malam.
     *
     * @return array{0: array{checkin: Carbon, checkout: Carbon, malam: int}|null, 1: ?string}
     */
    private function resolveStay(ScheduleSetting $setting, ?string $checkIn, ?string $checkOut, string $species): array
    {
        $checkInDate = $this->parseBookableDate($checkIn);

        if ($checkInDate === null) {
            return [null, 'Pilih tanggal check-in.'];
        }

        $checkOutDate = is_string($checkOut) ? Carbon::createFromFormat('!Y-m-d', $checkOut) : null;

        if (! $checkOutDate instanceof Carbon || $checkOutDate->format('Y-m-d') !== $checkOut) {
            return [null, 'Pilih tanggal check-out.'];
        }

        if ($checkOutDate->lte($checkInDate)) {
            return [null, 'Tanggal check-out harus setelah check-in.'];
        }

        $nights = (int) $checkInDate->diffInDays($checkOutDate);

        if ($nights > self::MAX_NIGHTS) {
            return [null, 'Menginap paling lama '.self::MAX_NIGHTS.' malam sekali pesan.'];
        }

        $availability = $setting->petHotelAvailability($checkInDate, $nights, $species);

        if ($availability[0]['tutup_checkin']) {
            return [null, 'Check-in tanggal '.$checkInDate->locale('id')->translatedFormat('j M').' ditutup. Pilih tanggal lain.'];
        }

        $fullNight = collect($availability)->first(fn (array $night) => ! $night['tersedia']);

        if ($fullNight !== null) {
            return [null, 'Kandang '.$species.' penuh pada malam '.Carbon::parse($fullNight['tanggal'])->locale('id')->translatedFormat('j M').'. Pilih tanggal lain.'];
        }

        return [['checkin' => $checkInDate, 'checkout' => $checkOutDate, 'malam' => $nights], null];
    }

    /**
     * Kartu tanggal menginap: tiap kartu menyimpan tautan hasil klik (check-in baru, atau check-out bila sudah ada check-in).
     *
     * @param  list<array{tanggal: string, sisa: int, tutup_checkin: bool, tersedia: bool}>  $nights
     * @return list<array{date: string, day: string, number: int, month: string, note: string, role: ?string, query: ?array{checkin: string, checkout: ?string}}>
     */
    private function petHotelDateCards(array $nights, ?string $checkIn, ?string $checkOut): array
    {
        $cards = [];
        $nightsByDate = collect($nights)->keyBy('tanggal');

        foreach (array_slice($nights, 0, self::PET_HOTEL_DATE_CARDS) as $night) {
            $date = $night['tanggal'];
            $carbon = Carbon::parse($date)->locale('id');
            $canCheckIn = $night['tersedia'] && ! $night['tutup_checkin'];
            $canCheckOut = $checkIn !== null
                && $checkOut === null
                && $date > $checkIn
                && $this->nightsAvailableBetween($nightsByDate, $checkIn, $date);

            $cards[] = [
                'date' => $date,
                'day' => strtoupper(mb_substr($carbon->translatedFormat('l'), 0, 3)),
                'number' => $carbon->day,
                'month' => $carbon->translatedFormat('M'),
                'note' => match (true) {
                    $date === $checkOut => 'Out',
                    $night['tutup_checkin'] => 'Tutup',
                    ! $night['tersedia'] => 'Penuh',
                    default => $night['sisa'].' sisa',
                },
                'role' => match (true) {
                    $date === $checkIn => 'checkin',
                    $date === $checkOut => 'checkout',
                    $checkIn !== null && $checkOut !== null && $date > $checkIn && $date < $checkOut => 'menginap',
                    default => null,
                },
                'query' => match (true) {
                    $canCheckOut => ['checkin' => $checkIn, 'checkout' => $date],
                    $canCheckIn => ['checkin' => $date, 'checkout' => null],
                    default => null,
                },
            ];
        }

        return $cards;
    }

    /**
     * Semua malam dari check-in sampai sebelum check-out masih tersedia dan berada di jendela kartu.
     *
     * @param  Collection<string, array{tersedia: bool}>  $nightsByDate
     */
    private function nightsAvailableBetween(Collection $nightsByDate, string $checkIn, string $checkOut): bool
    {
        for ($day = Carbon::parse($checkIn); $day->toDateString() < $checkOut; $day->addDay()) {
            if (! ($nightsByDate->get($day->toDateString())['tersedia'] ?? false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Paket Pet Hotel aktif yang dipakai untuk harga per malam & DP.
     */
    private function petHotelService(): ?Service
    {
        return Service::query()
            ->where('category', 'pet-hotel')
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }

    /**
     * Harga per malam otomatis dari jenis & berat anabul: kucing, atau anjing small (< 4 kg) / medium (4–10 kg) / large (> 10 kg).
     *
     * @return array{ukuran: string, label: string, harga: int}
     */
    private function petHotelRate(Service $service, Pet $pet, string $species): array
    {
        $weight = (float) $pet->weight_kg;

        [$size, $label, $price] = match (true) {
            $species === 'kucing' => ['kucing', 'Kucing', $service->price_cat],
            $weight < 4 => ['small', 'Anjing Small (< 4 kg)', $service->price_dog_small],
            $weight <= 10 => ['medium', 'Anjing Medium (4–10 kg)', $service->price_dog_medium],
            default => ['large', 'Anjing Large (> 10 kg)', $service->price_dog_large],
        };

        return [
            'ukuran' => $size,
            'label' => $label,
            'harga' => (int) ($price ?: self::PET_HOTEL_DEFAULT_RATES[$size]),
        ];
    }

    /**
     * Harga per malam termurah dari paket Pet Hotel aktif (Rp 40.000 bila belum ada paket).
     */
    private function petHotelStartingPrice(?Service $service): int
    {
        if ($service === null) {
            return self::PET_HOTEL_DEFAULT_RATES['small'];
        }

        return (int) collect([$service->price_cat, $service->price_dog_small, $service->price_dog_medium, $service->price_dog_large, $service->price])
            ->filter(fn (?int $price) => $price !== null && $price > 0)
            ->min() ?: self::PET_HOTEL_DEFAULT_RATES['small'];
    }

    /**
     * Baris RINGKASAN: Layanan, Anabul (Nama · Ras), Paket, dan Jadwal / Menginap.
     *
     * @param  array<string, mixed>  $wizard
     * @param  array{ukuran: string, label: string, harga: int}|null  $hotelRate
     * @param  array{checkin: Carbon, checkout: Carbon, malam: int}|null  $stay
     * @return array<string, ?string>
     */
    private function summaryRows(array $wizard, ?Pet $pet, ?Service $service, ?Service $hotelService, ?array $hotelRate, ?array $stay, int $step): array
    {
        $isPetHotel = $wizard['layanan'] === 'pet-hotel';
        $rows = [
            'Layanan' => $isPetHotel ? 'Pet Hotel' : 'Grooming',
            'Anabul' => $pet ? $pet->name.' · '.$pet->breed : null,
        ];

        if ($step === 1) {
            return $rows + ['Paket' => null, $isPetHotel ? 'Menginap' : 'Jadwal' => null];
        }

        if ($isPetHotel) {
            $rows['Paket'] = $hotelService && $hotelRate ? $hotelRate['label'].' · Rp '.number_format($hotelRate['harga'], 0, ',', '.').' / malam' : null;
            $rows['Menginap'] = $stay
                ? $stay['checkin']->locale('id')->translatedFormat('j M').' – '.$stay['checkout']->locale('id')->translatedFormat('j M').' · '.$stay['malam'].' malam'
                : null;

            return $rows;
        }

        $rows['Paket'] = $service?->name;
        $rows['Jadwal'] = $wizard['jam']
            ? Carbon::parse($wizard['tanggal'])->locale('id')->translatedFormat('D, j M').' · '.str_replace(':', '.', $wizard['jam'])
            : null;

        return $rows;
    }

    /**
     * Pilihan 7 hari ke depan untuk grooming beserta status tutup / penuh.
     *
     * @return list<array{date: string, day: string, number: int, month: string, available: int, closed: bool}>
     */
    private function upcomingDateOptions(ScheduleSetting $setting): array
    {
        $options = [];

        foreach (range(0, 6) as $offset) {
            $date = today()->addDays($offset)->locale('id');
            $availability = $setting->groomingAvailability($date);

            $options[] = [
                'date' => $date->toDateString(),
                'day' => strtoupper(mb_substr($date->translatedFormat('l'), 0, 3)),
                'number' => $date->day,
                'month' => $date->translatedFormat('M'),
                'available' => collect($availability['slot'])->where('tersedia', true)->count(),
                'closed' => $availability['tutup'],
            ];
        }

        return $options;
    }

    /**
     * Ringkasan jam buka, mis. "Senin–Sabtu 09.00–20.00 · Minggu 09.00–17.00".
     */
    private function openingHoursSummary(ScheduleSetting $setting): string
    {
        $groups = [];

        foreach (ScheduleSetting::HARI as $dayOfWeek => $dayName) {
            $day = $setting->jam_buka[(string) $dayOfWeek] ?? [];
            $hours = ($day['buka'] ?? false)
                ? $this->dotTime($day['mulai'] ?? '09:00').'–'.$this->dotTime($day['selesai'] ?? '17:00')
                : 'Tutup';
            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['hours'] === $hours) {
                $groups[$last]['to'] = $dayName;
            } else {
                $groups[] = ['from' => $dayName, 'to' => $dayName, 'hours' => $hours];
            }
        }

        return collect($groups)
            ->map(fn (array $group) => ($group['from'] === $group['to'] ? $group['from'] : $group['from'].'–'.$group['to']).' '.$group['hours'])
            ->implode(' · ');
    }

    /**
     * Ringkasan jeda istirahat & reservasi terakhir, mis. "Istirahat 12.00–13.00 · Reservasi terakhir 18.00 (Minggu 15.00)".
     */
    private function breakSummary(ScheduleSetting $setting): string
    {
        $parts = [];

        if ($setting->istirahat_mulai && $setting->istirahat_selesai) {
            $parts[] = 'Istirahat '.$this->dotTime($setting->istirahat_mulai).'–'.$this->dotTime($setting->istirahat_selesai);
        }

        $parts[] = 'Reservasi terakhir '.$this->dotTime($setting->last_slot_weekday).' (Minggu '.$this->dotTime($setting->last_slot_sunday).')';

        return implode(' · ', $parts);
    }

    /**
     * "09:00:00" → "09.00".
     */
    private function dotTime(?string $time): ?string
    {
        $hourMinute = ScheduleSetting::toHourMinute($time);

        return $hourMinute === null ? null : str_replace(':', '.', $hourMinute);
    }

    /**
     * "BCA · 1234 5678 90 · a.n. Julio Adinugroho" → bank, nomor rekening, atas nama.
     *
     * @return array{bank: string, nomor: ?string, atas_nama: ?string}
     */
    private function bankAccountParts(string $bankAccount): array
    {
        $parts = array_values(array_filter(array_map('trim', explode('·', $bankAccount)), 'strlen'));

        if (count($parts) < 3) {
            return ['bank' => $bankAccount, 'nomor' => null, 'atas_nama' => null];
        }

        return [
            'bank' => $parts[0],
            'nomor' => $parts[1],
            'atas_nama' => trim((string) preg_replace('/^a\.?\s*n\.?\s*/i', '', $parts[2])),
        ];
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
     * Paket tanpa target_pet, atau target_pet yang menyebut jenis anabul (mis. "Anjing & Kucing"), cocok.
     */
    private function serviceFitsSpecies(Service $service, ?string $species): bool
    {
        return $species === null
            || blank($service->target_pet)
            || str_contains(strtolower($service->target_pet), $species);
    }

    /**
     * Nomor HP pemilik diambil otomatis dari profil akun (kolom phone, atau no_hp bila ada),
     * dipotong ke 20 karakter sesuai kolom reservations.no_hp_pemilik; "-" bila profil belum diisi.
     */
    private function customerPhone(User $user): string
    {
        $phone = trim((string) ($user->getAttribute('phone') ?? $user->getAttribute('no_hp') ?? ''));

        return $phone === '' ? '-' : mb_substr($phone, 0, 20);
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

    /**
     * Batas bayar DP untuk banner langkah 4: kelipatan 24 jam ditulis "1 × 24 jam", selainnya "2 jam".
     */
    private function paymentDeadlineLabel(): string
    {
        $hours = $this->paymentDeadlineHours();

        return $hours % 24 === 0 ? ($hours / 24).' × 24 jam' : $hours.' jam';
    }

    /**
     * Nama toko beserta kota dari alamat, mis. "Hugo Petshop Purwokerto".
     * Kota diambil dari segmen alamat terakhir yang tidak memuat angka (melewati provinsi + kode pos),
     * tanpa awalan administratif seperti "Kabupaten" atau "Kota".
     */
    private function shopLabel(Setting $shop): string
    {
        $segments = array_map('trim', explode(',', (string) $shop->shop_address));
        $citySegment = Arr::last($segments, fn (string $segment) => $segment !== '' && preg_match('/\d/', $segment) !== 1);
        $city = trim((string) preg_replace('/^(Kabupaten|Kab\.|Kota)\s+/i', '', (string) $citySegment));

        return $city === '' || str_contains((string) $shop->shop_name, $city) ? (string) $shop->shop_name : $shop->shop_name.' '.$city;
    }

    /**
     * Tanggal YYYY-MM-DD yang valid dan berada di rentang pemesanan, atau null.
     */
    private function parseBookableDate(mixed $requested): ?Carbon
    {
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
