<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HealthReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST API (GET, JSON) Health Report yang sudah dikirim ke pemilik. Draf tidak pernah ikut.
 *
 * Wajib login (Basic Auth): admin melihat semua rapor, pelanggan hanya rapor anabulnya sendiri.
 */
class HealthReportApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reports = $this->visibleTo($request->user())
            ->with('reservation.service')
            ->latest()
            ->latest('id')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar Health Report berhasil diambil.',
            'data' => $reports->map(fn (HealthReport $report): array => $this->payload($report))->values(),
        ]);
    }

    public function show(Request $request, int $healthReport): JsonResponse
    {
        $report = $this->visibleTo($request->user())
            ->with('reservation.service')
            ->findOrFail($healthReport);

        return response()->json([
            'status' => 'success',
            'message' => 'Detail Health Report berhasil diambil.',
            'data' => $this->payload($report),
        ]);
    }

    /**
     * @return Builder<HealthReport>
     */
    private function visibleTo(User $user): Builder
    {
        return HealthReport::query()->unless($user->isAdmin(), fn (Builder $query) => $query->where('user_id', $user->id));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(HealthReport $report): array
    {
        return [
            'id' => $report->id,
            'nomor' => $report->nomor(),
            'reservation_id' => $report->reservation_id,
            'kode_booking' => $report->reservation?->kode_booking,
            'pet_id' => $report->pet_id,
            'nama_hewan' => $report->reservation?->nama_hewan,
            'layanan' => $report->reservation?->service?->name,
            'nama_groomer' => $report->nama_groomer,
            'berat_saat_datang' => $report->berat_saat_datang,
            'checklist' => $report->checklistItems(),
            'catatan_groomer' => $report->catatan_groomer,
            'foto_urls' => array_map(fn (string $path): string => asset($path), $report->photos()),
            'dikirim_at' => $report->created_at?->toIso8601String(),
        ];
    }
}
