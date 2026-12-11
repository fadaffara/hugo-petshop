<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    /**
     * Batas jumlah baris per kelompok di panel "Perlu dicek".
     */
    private const FOLLOW_UP_LIMIT = 5;

    /**
     * Admin · Beranda: ringkasan reservasi, jadwal hari ini, dan daftar tindak lanjut.
     */
    public function index(): View
    {
        $today = today();

        $todaySchedule = $this->todaySchedule();

        $pendingVerifications = Reservation::query()
            ->with('pet')
            ->where('status', Reservation::MENUNGGU_VERIFIKASI)
            ->orderBy('bukti_uploaded_at')
            ->orderBy('id')
            ->get();

        $pendingPayments = Reservation::query()
            ->where('status', Reservation::MENUNGGU_PEMBAYARAN)
            ->where(fn (Builder $query) => $query->whereNull('batas_bayar_at')->orWhere('batas_bayar_at', '>', now()))
            ->orderByRaw('batas_bayar_at is null')
            ->orderBy('batas_bayar_at')
            ->orderBy('id')
            ->get();

        $completedTodayCount = Reservation::query()
            ->where('status', Reservation::SELESAI)
            ->where(fn (Builder $query) => $query
                ->whereDate('selesai_at', $today)
                ->orWhere(fn (Builder $query) => $query->whereNull('selesai_at')->whereDate('tanggal', $today)))
            ->count();

        return view('admin.dashboard', [
            'today' => $today,
            'todaySchedule' => $todaySchedule,
            'pendingVerifications' => $pendingVerifications->take(self::FOLLOW_UP_LIMIT),
            'pendingVerificationCount' => $pendingVerifications->count(),
            'pendingPayments' => $pendingPayments->take(self::FOLLOW_UP_LIMIT),
            'pendingPaymentCount' => $pendingPayments->count(),
            'groomingQuota' => $this->groomingQuotaToday(),
            'completedTodayCount' => $completedTodayCount,
            'healthReportUrl' => Route::has('admin.health-report.index')
                ? route('admin.health-report.index')
                : route('admin.reservasi.index'),
        ]);
    }

    /**
     * Reservasi aktif hari ini: grooming bertanggal hari ini (urut jam) disusul Pet Hotel
     * yang check-in hari ini atau masih menginap. Reservasi batal / kedaluwarsa tidak ikut.
     *
     * @return Collection<int, Reservation>
     */
    private function todaySchedule(): Collection
    {
        $today = today()->toDateString();

        return Reservation::query()
            ->with(['pet', 'service'])
            ->holdingQuota()
            ->where(fn (Builder $query) => $query
                ->whereDate('tanggal', $today)
                ->orWhere(fn (Builder $query) => $query
                    ->where(fn (Builder $query) => $query
                        ->where('jenis_layanan', Reservation::LAYANAN_PET_HOTEL)
                        ->orWhereHas('service', fn (Builder $service) => $service->where('category', 'pet-hotel')))
                    ->whereDate('tanggal', '<', $today)
                    ->whereDate('tanggal_checkout', '>=', $today)))
            ->get()
            ->sortBy(fn (Reservation $reservation) => [
                $this->isPetHotel($reservation) ? 1 : 0,
                ScheduleSetting::toHourMinute($reservation->jam) ?? '99:99',
                $reservation->id,
            ])
            ->values();
    }

    /**
     * Sisa & kapasitas kuota grooming hari ini dari slot yang tidak ditutup.
     * Sisa hanya menghitung slot yang jamnya belum lewat.
     *
     * @return array{sisa: int, kapasitas: int, tutup: bool}
     */
    private function groomingQuotaToday(): array
    {
        $availability = ScheduleSetting::current()->groomingAvailability(today());
        $openSlots = collect($availability['slot'])->reject(fn (array $slot) => $slot['tutup']);

        return [
            'sisa' => (int) $openSlots->reject(fn (array $slot) => $slot['lewat'])->sum('sisa'),
            'kapasitas' => (int) $openSlots->sum('kuota'),
            'tutup' => $availability['tutup'],
        ];
    }

    private function isPetHotel(Reservation $reservation): bool
    {
        return $reservation->jenis_layanan === Reservation::LAYANAN_PET_HOTEL
            || $reservation->service?->category === 'pet-hotel';
    }
}
