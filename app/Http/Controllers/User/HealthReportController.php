<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\HealthReport;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class HealthReportController extends Controller
{
    /**
     * Kartu "Health Report terbaru" di beranda: buka detail reservasi Selesai yang memuat
     * rapor terbaru, atau riwayat reservasi selesai bila belum ada rapor.
     */
    public function index(): RedirectResponse
    {
        $latestReport = HealthReport::query()
            ->where('user_id', Auth::id())
            ->whereHas('reservation', fn ($reservation) => $reservation->where('user_id', Auth::id()))
            ->latest()
            ->latest('id')
            ->first();

        if ($latestReport === null) {
            return redirect()
                ->route('riwayat.index', ['status' => Reservation::SELESAI])
                ->with('info', 'Belum ada Health Report. Rapor muncul setelah layanan selesai dan diisi oleh tim Hugo.');
        }

        return redirect()->route('riwayat.show', $latestReport->reservation_id);
    }

    /**
     * Health Report Card versi siap cetak (Ctrl/Cmd + P → Simpan sebagai PDF).
     */
    public function show(HealthReport $healthReport): View
    {
        return view('user.health-report.show', [
            'report' => $this->ownedReport($healthReport),
            'isDownload' => false,
        ]);
    }

    /**
     * Healthy Report Card yang sama dengan unduhan admin, gambar disematkan. Tombol "Unduh PDF"
     * mengubahnya jadi PDF di browser; tanpa JavaScript, berkas HTML ini yang terunduh.
     */
    public function download(HealthReport $healthReport): Response
    {
        $report = $this->ownedReport($healthReport);
        $fileName = Str::slug('health-report-'.($report->reservation?->nama_hewan ?? 'anabul').'-'.$report->nomor()).'.html';

        return response()
            ->view('admin.health-report.card', ['report' => $report])
            ->header('Content-Disposition', 'attachment; filename="'.$fileName.'"');
    }

    private function ownedReport(HealthReport $healthReport): HealthReport
    {
        abort_unless($healthReport->user_id === Auth::id(), 404);

        return $healthReport->load(['reservation.service', 'pet']);
    }
}
