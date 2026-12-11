<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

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
            ->when($dateTo, fn ($q) => $q->whereDate('tanggal', '<=', $dateTo))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($source, fn ($q) => $q->where('sumber', $source))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $detailId = $request->integer('detail');
        $detail = $detailId > 0
            ? Reservation::with(['service', 'user', 'pet'])->find($detailId)
            : null;

        $modal = $request->query('modal') === 'tambah' ? 'tambah' : null;
        $manualForm = $modal === 'tambah' ? $this->buildManualFormState($request) : null;

        $waitingVerificationCount = Reservation::where('status', Reservation::MENUNGGU_VERIFIKASI)->count();

        return view('admin.reservasi.index', [
            'reservations' => $reservations,
            'detail' => $detail,
            'modal' => $modal,
            'manualForm' => $manualForm,
            'waitingVerificationCount' => $waitingVerificationCount,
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
     * Siapkan state form modal "Tambah Reservasi" berbasis query string (100% tanpa JS).
     *
     * @return array<string, mixed>
     */
    private function buildManualFormState(Request $request): array
    {
        $setting = ScheduleSetting::current();
        $tipe = $request->query('tipe') === 'terdaftar' ? 'terdaftar' : 'walkin';
        $userId = $tipe === 'terdaftar' ? $request->integer('user_id') : 0;
        $selectedUser = $userId > 0
            ? User::where('role', '!=', User::ROLE_ADMIN)->with('pets')->find($userId)
            : null;

        $petId = $selectedUser ? $request->integer('pet_id') : 0;
        $selectedPet = ($selectedUser && $petId > 0)
            ? $selectedUser->pets->firstWhere('id', $petId)
            : null;

        $layanan = $request->query('layanan') === Reservation::LAYANAN_PET_HOTEL
            ? Reservation::LAYANAN_PET_HOTEL
            : Reservation::LAYANAN_GROOMING;

        $jenisHewan = $selectedPet
            ? strtolower(trim((string) $selectedPet->species))
            : ($request->query('jenis_hewan') === 'anjing' ? 'anjing' : 'kucing');

        $beratKg = $selectedPet
            ? (float) $selectedPet->weight_kg
            : max(0.1, (float) str_replace(',', '.', (string) $request->query('berat_kg', '4')));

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

        $selectedService = $layanan === Reservation::LAYANAN_PET_HOTEL
            ? $hotelService
            : $groomingServices->firstWhere('id', $selectedServiceId);

        $groomingAvailability = $setting->groomingAvailability(Carbon::parse($tanggal));
        $selectedJam = preg_match('/^\d{2}:\d{2}$/', (string) $request->query('jam'))
            ? (string) $request->query('jam')
            : null;

        $baseNights = max(1, (int) Carbon::parse($tanggal)->diffInDays(Carbon::parse($tanggalCheckout)));
        $extraNight = $jamCheckout > $checkoutBatas ? 1 : 0;
        $totalNights = $baseNights + $extraNight;

        $hotelRate = $hotelService
            ? $this->resolvePetHotelRate($hotelService, $jenisHewan, $beratKg)
            : ['ukuran' => 'kucing', 'label' => 'Kucing', 'harga' => 45000];

        $hotelNightsAvailability = $layanan === Reservation::LAYANAN_PET_HOTEL
            ? $setting->petHotelAvailability(Carbon::parse($tanggal), $totalNights, $jenisHewan)
            : [];

        $estimasiTotal = $layanan === Reservation::LAYANAN_PET_HOTEL
            ? $hotelRate['harga'] * $totalNights
            : (int) ($selectedService?->price ?? 0);

        $estimasiDp = $selectedService
            ? min(max((int) $selectedService->dp_amount, 0), $estimasiTotal)
            : 0;

        $customers = User::query()
            ->where('role', '!=', User::ROLE_ADMIN)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email']);

        return [
            'tipe' => $tipe,
            'customers' => $customers,
            'selectedUser' => $selectedUser,
            'selectedPet' => $selectedPet,
            'sumber' => in_array($request->query('sumber'), ['datang_langsung', 'telepon'], true) ? $request->query('sumber') : 'datang_langsung',
            'nama_pemilik' => $selectedUser?->name ?? (string) $request->query('nama_pemilik', ''),
            'no_hp_pemilik' => $selectedUser?->phone ?? (string) $request->query('no_hp_pemilik', ''),
            'email_pemilik' => $selectedUser?->email ?? (string) $request->query('email_pemilik', ''),
            'nama_hewan' => $selectedPet?->name ?? (string) $request->query('nama_hewan', ''),
            'jenis_hewan' => $jenisHewan,
            'jenis_kelamin' => $selectedPet ? strtolower((string) $selectedPet->gender) : ($request->query('jenis_kelamin') === 'betina' ? 'betina' : 'jantan'),
            'ras' => $selectedPet?->breed ?? (string) $request->query('ras', ''),
            'umur' => $selectedPet ? ($selectedPet->age_years . ' tahun') : (string) $request->query('umur', ''),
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
            'base_nights' => $baseNights,
            'extra_night' => $extraNight,
            'total_nights' => $totalNights,
            'hotelRate' => $hotelRate,
            'hotelNightsAvailability' => $hotelNightsAvailability,
            'estimasi_total' => $estimasiTotal,
            'estimasi_dp' => $estimasiDp,
        ];
    }

    /**
     * @return array{ukuran: string, label: string, harga: int}
     */
    private function resolvePetHotelRate(Service $service, string $species, float $weight): array
    {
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