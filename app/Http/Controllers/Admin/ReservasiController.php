<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\GroomingController;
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

class ReservasiController extends Controller
{
    public const SOURCES = [
        'online' => 'Online',
        'datang_langsung' => 'Datang Langsung',
        'telepon' => 'Telepon',
    ];

    public const PAYMENT_METHODS = [
        'tunai' => 'Tunai di tempat',
        'transfer_bank' => 'Transfer bank',
        'qris' => 'QRIS',
    ];

    private const PET_HOTEL_DEFAULT_RATES = [
        'kucing' => 45000,
        'small' => 40000,
        'medium' => 60000,
        'large' => 80000,
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $dateFrom = $this->validDate($request->query('date_from'));
        $dateTo = $this->validDate($request->query('date_to'));

        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        // Filter satu tanggal di toolbar: tampilkan reservasi pada tanggal itu saja, bukan mulai tanggal itu.
        $scheduleUntil = $dateTo ?? $dateFrom;

        $status = array_key_exists((string) $request->query('status'), Reservation::STATUS_LABEL)
            ? (string) $request->query('status')
            : null;
        $source = array_key_exists((string) $request->query('source'), self::SOURCES)
            ? (string) $request->query('source')
            : null;

        $reservations = Reservation::query()
            ->with(['service:id,name,category', 'user:id,name,email,phone'])
            ->when($search !== '', function ($query) use ($search) {
                $numericId = ltrim((string) preg_replace('/\D/', '', $search), '0');

                $query->where(function ($sub) use ($search, $numericId) {
                    $sub->where('kode_booking', 'like', "%{$search}%")
                        ->orWhere('nama_pemilik', 'like', "%{$search}%")
                        ->orWhere('no_hp_pemilik', 'like', "%{$search}%")
                        ->orWhere('nama_hewan', 'like', "%{$search}%");

                    if ($numericId !== '') {
                        $sub->orWhere('id', (int) $numericId);
                    }
                });
            })
            ->when($dateFrom, fn ($q) => $q->whereRaw('COALESCE(tanggal_checkout, tanggal) >= ?', [$dateFrom]))
            ->when($scheduleUntil, fn ($q) => $q->whereDate('tanggal', '<=', $scheduleUntil))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($source, fn ($q) => $q->where('sumber', $source))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $detailId = $request->integer('detail');
        $detail = $detailId > 0
            ? Reservation::with(['service', 'user', 'pet'])->find($detailId)
            : null;

        $aksi = $detail && in_array($request->query('aksi'), ['tolak', 'bayar', 'batal'], true) ? $request->query('aksi') : null;
        $modal = in_array($request->query('modal'), ['tambah', 'rekap'], true) ? $request->query('modal') : null;
        $manualForm = $modal === 'tambah' ? $this->buildManualFormState($request) : null;
        $rekap = $modal === 'rekap' ? $this->buildRekapState($request) : null;

        $waitingVerificationCount = Reservation::where('status', Reservation::MENUNGGU_VERIFIKASI)->count();

        return view('admin.reservasi.index', [
            'reservations' => $reservations,
            'detail' => $detail,
            'modal' => $modal,
            'manualForm' => $manualForm,
            'rekap' => $rekap,
            'aksi' => $aksi,
            'filters' => [
                'q' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'status' => $status,
                'source' => $source,
            ],
            'stats' => [
                'total' => Reservation::count(),
                'waiting_verification' => $waitingVerificationCount,
                'approved' => Reservation::where('status', Reservation::DISETUJUI)->count(),
                'today' => Reservation::whereDate('tanggal', today())
                    ->where('status', '!=', Reservation::DIBATALKAN)
                    ->count(),
            ],
        ]);
    }

    /**
     * State modal "Rekap data": rentang tanggal (bawaan bulan ini), kategori layanan, dan jumlah reservasi yang akan diexport.
     *
     * Unduhan PDF/Excel ditangani RekapController::export().
     *
     * @return array{preset: ?string, date_from: string, date_to: string, kategori: list<string>, count: int}
     */
    private function buildRekapState(Request $request): array
    {
        $presets = [
            'hari_ini' => [today(), today()],
            'minggu_ini' => [today()->startOfWeek(), today()->endOfWeek()],
            'bulan_ini' => [today()->startOfMonth(), today()->endOfMonth()],
        ];

        $preset = array_key_exists((string) $request->query('rentang'), $presets) ? (string) $request->query('rentang') : null;
        $dateFrom = $this->validDate($request->query('rekap_dari'));
        $dateTo = $this->validDate($request->query('rekap_sampai'));

        if ($preset !== null || $dateFrom === null || $dateTo === null) {
            $preset ??= 'bulan_ini';
            [$from, $to] = $presets[$preset];
            $dateFrom = $from->toDateString();
            $dateTo = $to->toDateString();
        } elseif ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $kategori = array_values(array_intersect(
            [Reservation::LAYANAN_GROOMING, Reservation::LAYANAN_PET_HOTEL],
            (array) $request->query('kategori', [Reservation::LAYANAN_GROOMING, Reservation::LAYANAN_PET_HOTEL]),
        ));

        return [
            'preset' => $preset,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'kategori' => $kategori,
            'count' => Reservation::query()->untukRekap($dateFrom, $dateTo, $kategori)->count(),
        ];
    }

    /**
     * Siapkan state form modal "Tambah Reservasi" berbasis query string (100% tanpa JS).
     *
     * @return array<string, mixed>
     */
    private function buildManualFormState(Request $request): array
    {
        $setting = ScheduleSetting::current();
        $layanan = $request->query('layanan') === Reservation::LAYANAN_PET_HOTEL
            ? Reservation::LAYANAN_PET_HOTEL
            : Reservation::LAYANAN_GROOMING;

        $jenisHewan = $request->query('jenis_hewan') === 'anjing' ? 'anjing' : 'kucing';
        // Berat dikosongkan sampai admin mengisinya (form tidak menebak berat hewan).
        $beratKg = filled($request->query('berat_kg'))
            ? max(0.1, (float) str_replace(',', '.', (string) $request->query('berat_kg')))
            : null;

        $tanggal = $this->validDate($request->query('tanggal')) ?? today()->toDateString();
        $tanggalCheckout = $this->validDate($request->query('tanggal_checkout'))
            ?? Carbon::parse($tanggal)->addDay()->toDateString();

        if ($tanggalCheckout <= $tanggal) {
            $tanggalCheckout = Carbon::parse($tanggal)->addDay()->toDateString();
        }

        $checkoutBatas = ScheduleSetting::toHourMinute($setting->checkout_batas) ?? '12:00';
        $jamCheckout = preg_match('/^\d{2}:\d{2}$/', (string) $request->query('jam_checkout'))
            ? (string) $request->query('jam_checkout')
            : $checkoutBatas;

        $groomingServices = Service::where('category', 'grooming')->where('is_active', true)->orderBy('price')->get();
        $hotelService = Service::where('category', 'pet-hotel')->where('is_active', true)->first();

        $selectedServiceId = $layanan === Reservation::LAYANAN_PET_HOTEL
            ? $hotelService?->id
            : ($request->integer('service_id') ?: $groomingServices->first()?->id);

        $groomingAvailability = $setting->groomingAvailability(Carbon::parse($tanggal));
        $selectedJam = preg_match('/^\d{2}:\d{2}$/', (string) $request->query('jam'))
            ? (string) $request->query('jam')
            : null;

        return [
            'sumber' => in_array($request->query('sumber'), ['datang_langsung', 'telepon'], true) ? $request->query('sumber') : 'datang_langsung',
            'nama_pemilik' => (string) $request->query('nama_pemilik', ''),
            'no_hp_pemilik' => (string) $request->query('no_hp_pemilik', ''),
            'email_pemilik' => (string) $request->query('email_pemilik', ''),
            'nama_hewan' => (string) $request->query('nama_hewan', ''),
            'jenis_hewan' => $jenisHewan,
            'jenis_kelamin' => $request->query('jenis_kelamin') === 'betina' ? 'betina' : 'jantan',
            'ras' => (string) $request->query('ras', ''),
            'umur' => (string) $request->query('umur', ''),
            'berat_kg' => $beratKg,
            'layanan' => $layanan,
            'groomingServices' => $groomingServices,
            'hotelService' => $hotelService,
            'selectedServiceId' => $selectedServiceId,
            'tanggal' => $tanggal,
            'jam' => $selectedJam,
            'groomingAvailability' => $groomingAvailability,
            'tanggal_checkout' => $tanggalCheckout,
            'jam_checkout' => $jamCheckout,
            'checkout_batas' => $checkoutBatas,
            'hotelDp' => max(0, (int) ($hotelService?->dp_amount ?? 0)),
            'hotelRates' => $hotelService ? $this->petHotelRates($hotelService) : [],
            'hotelSize' => self::petHotelSize($jenisHewan, $beratKg ?? 0),
            'hotelAvailability' => $layanan === Reservation::LAYANAN_PET_HOTEL ? $this->petHotelAvailabilityMap($setting) : [],
        ];
    }

    /**
     * Simpan reservasi manual (walk-in / telepon) yang dicatat admin.
     *
     * Kuota dicek ulang di dalam transaksi setelah baris schedule_settings dikunci, sama seperti pemesanan online.
     * Tarif Pet Hotel mengikuti matriks Paket & Harga sesuai jenis dan berat hewan; check-out lewat batas jam
     * dikenai tambahan satu malam dengan tarif ukuran yang sama.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $isPetHotel = $request->input('jenis_layanan') === Reservation::LAYANAN_PET_HOTEL;
        $lastBookableDate = today()->addDays(GroomingController::MAX_DAYS_AHEAD)->toDateString();

        $validated = $request->validate([
            'sumber' => ['required', Rule::in(['datang_langsung', 'telepon'])],
            'nama_pemilik' => ['required', 'string', 'max:100'],
            'no_hp_pemilik' => ['required', 'string', 'max:20'],
            'email_pemilik' => ['nullable', 'email', 'max:150'],
            'nama_hewan' => ['required', 'string', 'max:100'],
            'jenis_hewan' => ['required', Rule::in(['kucing', 'anjing'])],
            'jenis_kelamin' => ['required', Rule::in(['jantan', 'betina'])],
            'ras' => ['nullable', 'string', 'max:100'],
            'umur' => ['nullable', 'string', 'max:50'],
            'berat_kg' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'kondisi_sehat' => ['required', 'boolean'],
            'vaksin_valid' => ['required', 'boolean'],
            'ada_kutu' => ['required', 'boolean'],
            'galak_agresif' => ['required', 'boolean'],
            'catatan_pemilik' => ['nullable', 'string', 'max:500'],
            'jenis_layanan' => ['required', Rule::in([Reservation::LAYANAN_GROOMING, Reservation::LAYANAN_PET_HOTEL])],
            'service_id' => $isPetHotel ? ['nullable'] : [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('category', 'grooming')->where('is_active', true),
            ],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.$lastBookableDate],
            'jam' => $isPetHotel ? ['nullable'] : ['required', 'date_format:H:i'],
            'tanggal_checkout' => $isPetHotel ? ['required', 'date_format:Y-m-d', 'after:tanggal'] : ['nullable'],
            'jam_checkout' => $isPetHotel ? ['required', 'date_format:H:i'] : ['nullable'],
            'pembayaran' => ['required', Rule::in(['tunai', 'transfer', 'belum'])],
        ], [
            'nama_pemilik.required' => 'Isi nama pelanggan.',
            'no_hp_pemilik.required' => 'Isi nomor HP pelanggan.',
            'email_pemilik.email' => 'Format email tidak valid.',
            'nama_hewan.required' => 'Isi nama hewan.',
            'berat_kg.required' => 'Isi berat hewan.',
            'berat_kg.min' => 'Berat hewan minimal 0,1 kg.',
            'service_id.required' => 'Pilih paket grooming.',
            'service_id.exists' => 'Paket grooming tidak tersedia.',
            'tanggal.required' => $isPetHotel ? 'Pilih tanggal check-in.' : 'Pilih tanggal grooming.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
            'tanggal.before_or_equal' => 'Pemesanan paling lambat '.GroomingController::MAX_DAYS_AHEAD.' hari dari hari ini.',
            'jam.required' => 'Pilih jam grooming.',
            'tanggal_checkout.required' => 'Pilih tanggal check-out.',
            'tanggal_checkout.after' => 'Tanggal check-out harus setelah check-in.',
            'jam_checkout.required' => 'Pilih jam check-out.',
            'pembayaran.required' => 'Pilih status pembayaran DP.',
        ]);

        $reservation = DB::transaction(function () use ($request, $validated, $isPetHotel): Reservation {
            // Satu baris pengaturan jadwal dipakai sebagai kunci: pemesanan lain menunggu sampai transaksi ini selesai.
            $setting = ScheduleSetting::query()->lockForUpdate()->first() ?? ScheduleSetting::current();

            $booking = $isPetHotel
                ? $this->petHotelBooking($setting, $validated)
                : $this->groomingBooking($setting, $validated);

            return Reservation::create($booking + $this->manualReservationAttributes($request, $validated, $booking['total_biaya'], $booking['dp']));
        });

        return $this->backToDetail($request, $reservation, "Reservasi {$reservation->kode_booking} atas nama {$reservation->nama_pemilik} berhasil disimpan.", 201);
    }

    /**
     * Setujui bukti DP yang sedang menunggu verifikasi: slot terkunci atas nama admin yang login.
     */
    public function setujui(Request $request, Reservation $reservation): RedirectResponse|JsonResponse
    {
        $this->ensureStatus($reservation, [Reservation::MENUNGGU_VERIFIKASI]);

        $reservation->update([
            'status' => Reservation::DISETUJUI,
            'dp_dibayar_at' => $reservation->dp_dibayar_at ?? now(),
            'disetujui_at' => now(),
            'disetujui_oleh' => $request->user()->name,
            'batas_bayar_at' => null,
        ]);

        return $this->backToDetail($request, $reservation, "DP reservasi {$reservation->nomorTampil()} disetujui.");
    }

    /**
     * Tolak bukti DP: minta pelanggan upload ulang (kembali Menunggu Pembayaran dengan batas bayar baru) atau batalkan reservasi.
     */
    public function tolak(Request $request, Reservation $reservation): RedirectResponse|JsonResponse
    {
        $this->ensureStatus($reservation, [Reservation::MENUNGGU_VERIFIKASI]);

        $validated = $request->validate([
            'tindakan' => ['required', Rule::in(['upload_ulang', 'batalkan'])],
            'alasan' => ['nullable', 'string', 'max:255'],
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'tindakan.required' => 'Pilih tindakan penolakan.',
            'catatan.required' => 'Isi alasan penolakan untuk pelanggan.',
        ]);

        $rejection = [
            'alasan_tolak_bukti' => $validated['alasan'] ?? null,
            'catatan_tolak_bukti' => $validated['catatan'],
            'ditolak_at' => now(),
        ];

        $reservation->update($validated['tindakan'] === 'upload_ulang'
            ? $rejection + [
                'status' => Reservation::MENUNGGU_PEMBAYARAN,
                'batas_bayar_at' => now()->addHours($this->paymentDeadlineHours()),
                'bukti_path' => null,
                'bukti_uploaded_at' => null,
            ]
            : $rejection + [
                'status' => Reservation::DIBATALKAN,
                'dibatalkan_at' => now(),
                'dibatalkan_oleh' => 'admin',
                'alasan_batal' => $validated['catatan'],
            ]);

        return $this->backToDetail($request, $reservation, $validated['tindakan'] === 'upload_ulang'
            ? "Bukti DP {$reservation->nomorTampil()} ditolak. Pelanggan diminta upload ulang."
            : "Reservasi {$reservation->nomorTampil()} dibatalkan.");
    }

    /**
     * Tandai DP reservasi yang menunggu pembayaran sudah diterima (tunai di toko atau transfer via WhatsApp).
     *
     * Slot dilepas begitu batas bayar lewat, jadi pembayaran yang terlambat hanya diterima bila slotnya masih ada.
     */
    public function tandaiBayar(Request $request, Reservation $reservation): RedirectResponse|JsonResponse
    {
        $this->ensureStatus($reservation, [Reservation::MENUNGGU_PEMBAYARAN]);

        $validated = $request->validate([
            'metode' => ['required', Rule::in(['tunai', 'transfer'])],
            'nama_pengirim' => ['nullable', 'required_if:metode,transfer', 'string', 'max:100'],
            'bank_pengirim' => ['nullable', 'required_if:metode,transfer', 'string', 'max:60'],
            'bukti_bayar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'metode.required' => 'Pilih cara pembayaran DP.',
            'nama_pengirim.required_if' => 'Isi nama pengirim transfer.',
            'bank_pengirim.required_if' => 'Isi bank pengirim transfer.',
            'bukti_bayar.image' => 'Bukti transfer harus berupa gambar.',
            'bukti_bayar.mimes' => 'Bukti transfer harus JPG atau PNG.',
            'bukti_bayar.max' => 'Ukuran bukti transfer maksimal 2 MB.',
        ]);

        DB::transaction(function () use ($request, $validated, $reservation): void {
            // Baris pengaturan jadwal dikunci seperti saat memesan, supaya slot terakhir tidak terisi dua kali.
            $setting = ScheduleSetting::query()->lockForUpdate()->first() ?? ScheduleSetting::current();
            $reservation->refresh();

            $this->ensureStatus($reservation, [Reservation::MENUNGGU_PEMBAYARAN]);

            if ($reservation->batas_bayar_at?->isPast()) {
                $this->ensureReleasedSlotIsAvailable($setting, $reservation);
            }

            $isTransfer = $validated['metode'] === 'transfer';
            $proofPath = $isTransfer && $request->hasFile('bukti_bayar')
                ? 'storage/'.$request->file('bukti_bayar')->store('bukti-dp', 'public')
                : null;

            $reservation->update([
                'status' => Reservation::DISETUJUI,
                'metode_bayar' => $isTransfer ? 'transfer_bank' : 'tunai',
                'nama_pengirim' => $isTransfer ? $validated['nama_pengirim'] : null,
                'bank_pengirim' => $isTransfer ? $validated['bank_pengirim'] : null,
                'bukti_path' => $proofPath ?? $reservation->bukti_path,
                'bukti_uploaded_at' => $proofPath ? now() : $reservation->bukti_uploaded_at,
                'dp_dibayar_at' => now(),
                'disetujui_at' => now(),
                'disetujui_oleh' => $request->user()->name,
                'batas_bayar_at' => null,
            ]);
        });

        return $this->backToDetail($request, $reservation, "DP reservasi {$reservation->nomorTampil()} ditandai sudah dibayar.");
    }

    /**
     * Batalkan reservasi yang belum selesai; slot dibuka lagi. DP yang dikembalikan dicatat perlu refund manual.
     */
    public function batalkan(Request $request, Reservation $reservation): RedirectResponse|JsonResponse
    {
        $this->ensureStatus($reservation, [Reservation::MENUNGGU_PEMBAYARAN, Reservation::MENUNGGU_VERIFIKASI, Reservation::DISETUJUI]);

        $validated = $request->validate([
            'dp' => ['required', Rule::in(['dikembalikan', 'hangus'])],
            'alasan_batal' => ['required', 'string', 'max:1000'],
        ], [
            'dp.required' => 'Pilih nasib DP pelanggan.',
            'alasan_batal.required' => 'Isi alasan pembatalan untuk pelanggan.',
        ]);

        $dpWasPaid = $reservation->dp_dibayar_at !== null || $reservation->bukti_path !== null;

        $reservation->update([
            'status' => Reservation::DIBATALKAN,
            'dibatalkan_at' => now(),
            'dibatalkan_oleh' => 'admin',
            'alasan_batal' => $validated['alasan_batal'],
            'status_refund' => $dpWasPaid && $validated['dp'] === 'dikembalikan' ? 'perlu_refund_manual' : 'none',
            'batas_bayar_at' => null,
        ]);

        return $this->backToDetail($request, $reservation, "Reservasi {$reservation->nomorTampil()} dibatalkan.");
    }

    /**
     * Tandai layanan reservasi yang disetujui sudah selesai sekaligus lunas (sisa bayar dilunasi di toko),
     * lalu buka form Health Report-nya. Sesuai Figma, satu tombol "Tandai selesai & isi report" untuk ketiganya.
     * Baru bisa mulai hari layanannya (Pet Hotel: mulai tanggal check-in, karena bisa dijemput lebih awal).
     */
    public function selesai(Request $request, Reservation $reservation): RedirectResponse|JsonResponse
    {
        $this->ensureStatus($reservation, [Reservation::DISETUJUI]);

        if (! $reservation->hasServiceDayArrived()) {
            throw ValidationException::withMessages([
                'status' => "Reservasi {$reservation->nomorTampil()} baru bisa ditandai selesai mulai ".$reservation->tanggal->locale('id')->translatedFormat('j F Y').'.',
            ]);
        }

        $reservation->update([
            'status' => Reservation::SELESAI,
            'selesai_at' => now(),
            'is_lunas' => true,
            'lunas_at' => now(),
        ]);

        if ($this->isApiRequest($request)) {
            return $this->backToDetail($request, $reservation, "Reservasi {$reservation->nomorTampil()} ditandai selesai dan lunas. Isi Health Report-nya di halaman admin.");
        }

        return redirect()
            ->route('admin.health-report.index', ['modal' => 'isi', 'reservation_id' => $reservation->id])
            ->with('success', "Reservasi {$reservation->nomorTampil()} ditandai selesai. Lanjut isi Health Report-nya.");
    }

    /**
     * @param  list<string>  $allowedStatuses
     */
    private function ensureStatus(Reservation $reservation, array $allowedStatuses): void
    {
        if (! in_array($reservation->status, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => "Reservasi {$reservation->nomorTampil()} sudah berstatus {$reservation->labelStatus()}, aksi ini tidak bisa dilakukan.",
            ]);
        }
    }

    /**
     * Pastikan slot grooming / kandang Pet Hotel yang sudah dilepas masih kosong untuk reservasi ini.
     */
    private function ensureReleasedSlotIsAvailable(ScheduleSetting $setting, Reservation $reservation): void
    {
        $date = $reservation->tanggal;

        if ($reservation->isPetHotel()) {
            $nights = $reservation->tanggal_checkout ? max(1, (int) $date->diffInDays($reservation->tanggal_checkout)) : 1;
            $fullNight = collect($setting->petHotelAvailability($date, $nights, $reservation->jenis_hewan))
                ->first(fn (array $night) => $night['sisa'] <= 0);
            $isAvailable = $fullNight === null;
            $schedule = $isAvailable ? null : "kandang {$reservation->jenis_hewan} malam ".Carbon::parse($fullNight['tanggal'])->locale('id')->translatedFormat('j M');
        } else {
            $time = ScheduleSetting::toHourMinute($reservation->jam);
            $slot = collect($setting->groomingAvailability($date)['slot'])->firstWhere('jam', $time);
            $isAvailable = $slot !== null && ! $slot['tutup'] && $slot['sisa'] > 0;
            $schedule = 'slot '.$date->locale('id')->translatedFormat('j M').' jam '.str_replace(':', '.', (string) $time);
        }

        if (! $isAvailable) {
            throw ValidationException::withMessages([
                'jadwal' => "Batas bayar sudah lewat dan {$schedule} sudah penuh atau ditutup. Batalkan reservasi ini, lalu buat reservasi baru di jadwal lain.",
            ]);
        }
    }

    /**
     * Permintaan dari REST API (Postman) dijawab JSON, dari halaman web dijawab redirect.
     */
    private function isApiRequest(Request $request): bool
    {
        return $request->is('api/*') || $request->wantsJson();
    }

    private function backToDetail(Request $request, Reservation $reservation, string $message, int $apiStatus = 200): RedirectResponse|JsonResponse
    {
        if ($this->isApiRequest($request)) {
            $reservation->refresh();

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => [
                    'id' => $reservation->id,
                    'kode_booking' => $reservation->kode_booking,
                    'status' => $reservation->status,
                    'status_label' => $reservation->labelStatus(),
                    'total_biaya' => $reservation->total_biaya,
                    'nominal_dp' => $reservation->nominal_dp,
                    'sisa_bayar' => $reservation->sisa_bayar,
                    'dp_dibayar' => $reservation->dp_dibayar_at !== null,
                    'lunas' => (bool) $reservation->is_lunas,
                    'status_refund' => $reservation->status_refund,
                    'disetujui_oleh' => $reservation->disetujui_oleh,
                    'alasan_batal' => $reservation->alasan_batal,
                ],
            ], $apiStatus);
        }

        return redirect()
            ->route('admin.reservasi.index', ['detail' => $reservation->id])
            ->with('success', $message);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function groomingBooking(ScheduleSetting $setting, array $validated): array
    {
        $service = Service::query()->findOrFail($validated['service_id']);
        $date = Carbon::createFromFormat('!Y-m-d', $validated['tanggal']);
        $availability = $setting->groomingAvailability($date);
        $label = str_replace(':', '.', $validated['jam']);

        if ($availability['tutup']) {
            throw ValidationException::withMessages([
                'tanggal' => 'Grooming tutup pada tanggal ini'.($availability['alasan'] ? ': '.$availability['alasan'] : '').'.',
            ]);
        }

        $slot = collect($availability['slot'])->firstWhere('jam', $validated['jam']);

        $slotError = match (true) {
            $slot === null => "Jam {$label} bukan jadwal grooming pada tanggal ini.",
            $slot['tutup'] => "Jam {$label} ditutup. Pilih jam lain.",
            $slot['lewat'] => "Jam {$label} sudah lewat. Pilih jam lain.",
            $slot['sisa'] <= 0 => "Jam {$label} sudah penuh. Pilih jam lain.",
            default => null,
        };

        if ($slotError !== null) {
            throw ValidationException::withMessages(['jam' => $slotError]);
        }

        return [
            'kode_booking' => Reservation::generateKodeBooking('GRM', $date),
            'service_id' => $service->id,
            'jenis_layanan' => Reservation::LAYANAN_GROOMING,
            'tanggal' => $date->toDateString(),
            'jam' => $validated['jam'],
            'jumlah_hari' => 1,
            'harga_satuan' => (int) $service->price,
            'total_biaya' => (int) $service->price,
            'dp' => (int) $service->dp_amount,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function petHotelBooking(ScheduleSetting $setting, array $validated): array
    {
        $service = Service::where('category', 'pet-hotel')->where('is_active', true)->first();

        if ($service === null) {
            throw ValidationException::withMessages(['jenis_layanan' => 'Paket Pet Hotel belum aktif di Paket & Harga.']);
        }

        $checkIn = Carbon::createFromFormat('!Y-m-d', $validated['tanggal']);
        $checkOut = Carbon::createFromFormat('!Y-m-d', $validated['tanggal_checkout']);
        $nights = (int) $checkIn->diffInDays($checkOut);

        if ($nights > GroomingController::MAX_NIGHTS) {
            throw ValidationException::withMessages(['tanggal_checkout' => 'Menginap paling lama '.GroomingController::MAX_NIGHTS.' malam sekali pesan.']);
        }

        $availability = $setting->petHotelAvailability($checkIn, $nights, $validated['jenis_hewan']);

        if ($availability[0]['tutup_checkin']) {
            throw ValidationException::withMessages(['tanggal' => 'Check-in tanggal '.$checkIn->locale('id')->translatedFormat('j M').' ditutup. Pilih tanggal lain.']);
        }

        $fullNight = collect($availability)->first(fn (array $night) => ! $night['tersedia']);

        if ($fullNight !== null) {
            throw ValidationException::withMessages([
                'tanggal' => 'Kandang '.$validated['jenis_hewan'].' penuh pada malam '.Carbon::parse($fullNight['tanggal'])->locale('id')->translatedFormat('j M').'. Pilih tanggal lain.',
            ]);
        }

        $size = self::petHotelSize($validated['jenis_hewan'], (float) $validated['berat_kg']);
        $rate = $this->petHotelRates($service)[$size]['harga'];
        $checkoutLimit = ScheduleSetting::toHourMinute($setting->checkout_batas) ?? '12:00';
        $billedNights = $nights + ($validated['jam_checkout'] > $checkoutLimit ? 1 : 0);

        return [
            'kode_booking' => Reservation::generateKodeBooking('HTL', $checkIn),
            'service_id' => $service->id,
            'jenis_layanan' => Reservation::LAYANAN_PET_HOTEL,
            'ukuran' => $size,
            'tanggal' => $checkIn->toDateString(),
            'jam' => ScheduleSetting::toHourMinute($setting->checkin_mulai),
            'tanggal_checkout' => $checkOut->toDateString(),
            'jam_checkout' => $validated['jam_checkout'],
            'jumlah_hari' => $nights,
            'harga_satuan' => $rate,
            'total_biaya' => $rate * $billedNights,
            'dp' => (int) $service->dp_amount,
            'syarat_disetujui' => true,
        ];
    }

    /**
     * Data pelanggan, hewan, skrining, dan status pembayaran DP reservasi manual.
     *
     * Tunai atau sudah transfer langsung Disetujui; belum bayar menunggu pembayaran sampai batas waktu DP.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function manualReservationAttributes(Request $request, array $validated, int $total, int $depositAmount): array
    {
        $deposit = min(max($depositAmount, 0), $total);
        $isPaid = $validated['pembayaran'] !== 'belum' || $deposit === 0;
        $hasConcern = ! $validated['kondisi_sehat'] || ! $validated['vaksin_valid'] || $validated['ada_kutu'] || $validated['galak_agresif'];

        return [
            'sumber' => $validated['sumber'],
            'nama_pemilik' => $validated['nama_pemilik'],
            'no_hp_pemilik' => $validated['no_hp_pemilik'],
            'email_pemilik' => $validated['email_pemilik'] ?? null,
            'nama_hewan' => $validated['nama_hewan'],
            'jenis_hewan' => $validated['jenis_hewan'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'ras' => $validated['ras'] ?? null,
            'umur' => $validated['umur'] ?? null,
            'berat_kg' => (float) $validated['berat_kg'],
            'total_biaya' => $total,
            'dp_persen' => $total > 0 ? (int) round($deposit / $total * 100) : 0,
            'nominal_dp' => $deposit,
            'sisa_bayar' => $total - $deposit,
            'opsi_bayar' => 'dp',
            'metode_bayar' => match ($validated['pembayaran']) {
                'tunai' => 'tunai',
                'transfer' => 'transfer_bank',
                default => null,
            },
            'status' => $isPaid ? Reservation::DISETUJUI : Reservation::MENUNGGU_PEMBAYARAN,
            'batas_bayar_at' => $isPaid ? null : now()->addHours($this->paymentDeadlineHours()),
            'dp_dibayar_at' => $isPaid && $deposit > 0 ? now() : null,
            'disetujui_at' => $isPaid ? now() : null,
            'disetujui_oleh' => $isPaid ? $request->user()->name : null,
            'kondisi_sehat' => (bool) $validated['kondisi_sehat'],
            'vaksin_valid' => (bool) $validated['vaksin_valid'],
            'ada_kutu' => (bool) $validated['ada_kutu'],
            'galak_agresif' => (bool) $validated['galak_agresif'],
            'catatan_pemilik' => $validated['catatan_pemilik'] ?? null,
            'perlu_pertimbangan' => $hasConcern,
        ];
    }

    /**
     * Ukuran kandang Pet Hotel dari jenis dan berat hewan, sesuai matriks Paket & Harga.
     */
    public static function petHotelSize(string $species, float $weight): string
    {
        return match (true) {
            $species === 'kucing' => 'kucing',
            $weight < 4 => 'small',
            $weight <= 10 => 'medium',
            default => 'large',
        };
    }

    /**
     * Tarif per malam tiap ukuran dari matriks Pet Hotel di Paket & Harga.
     *
     * @return array<string, array{label: string, harga: int}>
     */
    private function petHotelRates(Service $service): array
    {
        $prices = [
            'small' => ['Anjing Small (< 4 kg)', $service->price_dog_small],
            'medium' => ['Anjing Medium (4–10 kg)', $service->price_dog_medium],
            'large' => ['Anjing Large (> 10 kg)', $service->price_dog_large],
            'kucing' => ['Kucing', $service->price_cat],
        ];

        return collect($prices)
            ->map(fn (array $price, string $size) => [
                'label' => $price[0],
                'harga' => (int) ($price[1] ?: self::PET_HOTEL_DEFAULT_RATES[$size]),
            ])
            ->all();
    }

    /**
     * Sisa kandang per malam untuk kucing dan anjing selama rentang yang bisa dipesan, untuk hitungan langsung di form.
     *
     * @return array<string, array<string, array{sisa: int, tutup_checkin: bool, tersedia: bool}>>
     */
    private function petHotelAvailabilityMap(ScheduleSetting $setting): array
    {
        $days = GroomingController::MAX_DAYS_AHEAD + GroomingController::MAX_NIGHTS + 1;

        return collect(['kucing', 'anjing'])
            ->mapWithKeys(fn (string $species) => [
                $species => collect($setting->petHotelAvailability(today(), $days, $species))
                    ->mapWithKeys(fn (array $night) => [$night['tanggal'] => [
                        'sisa' => $night['sisa'],
                        'tutup_checkin' => $night['tutup_checkin'],
                        'tersedia' => $night['tersedia'],
                    ]])
                    ->all(),
            ])
            ->all();
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return ($date !== false && $date->toDateString() === $value) ? $value : null;
    }

    private function paymentDeadlineHours(): int
    {
        preg_match('/\d+/', (string) Setting::current()->dp_deadline, $matches);

        return max(1, (int) ($matches[0] ?? 1));
    }
}
