<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\ScheduleSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST API (GET, JSON) reservasi beserta status pembayarannya.
 *
 * Wajib login (Basic Auth): admin melihat semua reservasi, pelanggan hanya reservasinya sendiri.
 */
class ReservasiApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reservations = $this->visibleTo($request->user())
            ->with('service:id,name,category')
            ->latest('id')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar reservasi berhasil diambil.',
            'data' => $reservations->map(fn (Reservation $reservation): array => $this->payload($reservation))->values(),
        ]);
    }

    public function show(Request $request, int $reservation): JsonResponse
    {
        $reservation = $this->visibleTo($request->user())
            ->with('service:id,name,category')
            ->findOrFail($reservation);

        return response()->json([
            'status' => 'success',
            'message' => 'Detail reservasi berhasil diambil.',
            'data' => $this->payload($reservation),
        ]);
    }

    /**
     * @return Builder<Reservation>
     */
    private function visibleTo(User $user): Builder
    {
        return Reservation::query()->unless($user->isAdmin(), fn (Builder $query) => $query->where('user_id', $user->id));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'kode_booking' => $reservation->kode_booking,
            'sumber' => $reservation->sumber,
            'jenis_layanan' => $reservation->isPetHotel() ? Reservation::LAYANAN_PET_HOTEL : Reservation::LAYANAN_GROOMING,
            'paket' => $reservation->service?->name,
            'pemilik' => [
                'nama' => $reservation->nama_pemilik,
                'no_hp' => $reservation->no_hp_pemilik,
            ],
            'hewan' => [
                'pet_id' => $reservation->pet_id,
                'nama' => $reservation->nama_hewan,
                'jenis' => $reservation->jenis_hewan,
                'ras' => $reservation->ras,
                'berat_kg' => $reservation->berat_kg,
            ],
            'jadwal' => [
                'tanggal' => $reservation->tanggal?->toDateString(),
                'jam' => ScheduleSetting::toHourMinute($reservation->jam),
                'tanggal_checkout' => $reservation->tanggal_checkout?->toDateString(),
                'jam_checkout' => ScheduleSetting::toHourMinute($reservation->jam_checkout),
                'jumlah_hari' => $reservation->jumlah_hari,
            ],
            'status' => $reservation->status,
            'status_label' => $reservation->labelStatus(),
            'pembayaran' => [
                'total_biaya' => $reservation->total_biaya,
                'nominal_dp' => $reservation->nominal_dp,
                'sisa_bayar' => $reservation->sisa_bayar,
                'metode_bayar' => $reservation->metode_bayar,
                'dp_dibayar' => $reservation->dp_dibayar_at !== null,
                'dp_dibayar_at' => $reservation->dp_dibayar_at?->toIso8601String(),
                'batas_bayar_at' => $reservation->batas_bayar_at?->toIso8601String(),
                'bukti_url' => $reservation->bukti_path ? asset($reservation->bukti_path) : null,
                'lunas' => (bool) $reservation->is_lunas,
                'status_refund' => $reservation->status_refund,
            ],
            'alasan_tolak_bukti' => $reservation->catatan_tolak_bukti,
            'alasan_batal' => $reservation->alasan_batal,
            'dibuat_at' => $reservation->created_at?->toIso8601String(),
        ];
    }
}
