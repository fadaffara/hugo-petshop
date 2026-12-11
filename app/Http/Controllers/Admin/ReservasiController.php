<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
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
        $reservations = Reservation::query()
            ->with(['service:id,name,category', 'user:id,name,email,phone'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $waitingVerificationCount = Reservation::where('status', Reservation::MENUNGGU_VERIFIKASI)->count();

        return view('admin.reservasi.index', [
            'reservations' => $reservations,
            'detail' => null,
            'modal' => null,
            'manualForm' => null,
            'waitingVerificationCount' => $waitingVerificationCount,
            'filters' => [
                'q' => '',
                'date_from' => null,
                'date_to' => null,
                'status' => null,
                'source' => null,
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

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return ($date !== false && $date->toDateString() === $value) ? $value : null;
    }
}