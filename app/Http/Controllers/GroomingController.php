<?php

namespace App\Http\Controllers;

use App\Models\ScheduleSetting;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        return view('grooming.create', $data);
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
