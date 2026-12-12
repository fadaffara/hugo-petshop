<?php

namespace App\Http\Middleware;

use App\Models\Reservation;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatalkan reservasi yang telat dibayar setiap kali halaman web dibuka, jadi tidak perlu cron / scheduler.
 *
 * Mengikuti saklar "Batalkan otomatis jika lewat batas bayar" di Pengaturan.
 */
class CancelOverdueReservations
{
    public function handle(Request $request, Closure $next): Response
    {
        // Landing page tidak menampilkan reservasi dan harus tetap terbuka tanpa database.
        if (! $request->is('/') && Setting::current()->automatic_cancellation) {
            Reservation::cancelOverdue();
        }

        return $next($request);
    }
}
