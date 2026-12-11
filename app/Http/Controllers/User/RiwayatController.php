<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RiwayatController extends Controller
{
    /**
     * Pill filter ?status= beserta status reservasi yang termasuk di dalamnya.
     * "semua" tidak menyaring status.
     *
     * @var array<string, array{label: string, statuses: list<string>}>
     */
    public const FILTERS = [
        'semua' => ['label' => 'Semua', 'statuses' => []],
        'aktif' => ['label' => 'Aktif', 'statuses' => [Reservation::MENUNGGU_PEMBAYARAN, Reservation::MENUNGGU_VERIFIKASI, Reservation::DISETUJUI]],
        'selesai' => ['label' => 'Selesai', 'statuses' => [Reservation::SELESAI]],
        'dibatalkan' => ['label' => 'Dibatalkan', 'statuses' => [Reservation::DIBATALKAN]],
    ];

    /**
     * Tab metode bayar pada detail reservasi yang menunggu pembayaran (?tab=).
     */
    public const PAYMENT_TABS = ['qris' => 'QRIS', 'transfer' => 'Transfer bank'];

    /**
     * Daftar riwayat reservasi milik pelanggan yang login, difilter lewat ?status=.
     */
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), self::FILTERS)
            ? (string) $request->query('status')
            : 'semua';

        $countsPerStatus = $this->ownReservations()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $filterCounts = collect(self::FILTERS)->map(fn (array $filter) => $filter['statuses'] === []
            ? (int) $countsPerStatus->sum()
            : (int) $countsPerStatus->only($filter['statuses'])->sum());

        $reservations = $this->ownReservations()
            ->with(['service', 'pet', 'healthReport'])
            ->when(self::FILTERS[$status]['statuses'] !== [], fn (Builder $query) => $query->whereIn('status', self::FILTERS[$status]['statuses']))
            ->orderByDesc('tanggal')
            ->orderByDesc('jam')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('user.riwayat.index', [
            'status' => $status,
            'filters' => self::FILTERS,
            'filterCounts' => $filterCounts,
            'reservations' => $reservations,
        ]);
    }

    /**
     * Detail satu reservasi milik sendiri: banner & aksi sesuai status, detail, skrining,
     * perjalanan status, rincian pembayaran, dan Health Report Card bila sudah selesai.
     */
    public function show(Request $request, Reservation $reservation): View
    {
        $this->ensureOwnedByCurrentUser($reservation);

        $reservation->load(['service', 'pet', 'healthReport.reservation.service', 'healthReport.pet']);

        $paymentTab = array_key_exists((string) $request->query('tab'), self::PAYMENT_TABS)
            ? (string) $request->query('tab')
            : 'qris';

        return view('user.riwayat.show', [
            'reservation' => $reservation,
            'setting' => Setting::current(),
            'paymentTab' => $paymentTab,
            'paymentTabs' => self::PAYMENT_TABS,
            'canUploadProof' => $this->canUploadProof($reservation),
            'isReplacingProof' => $reservation->status === Reservation::MENUNGGU_VERIFIKASI && $request->boolean('ganti'),
            'timeline' => $this->timeline($reservation),
        ]);
    }

    /**
     * Unggah bukti DP. Berlaku untuk reservasi Menunggu Pembayaran (baru / bukti ditolak)
     * dan untuk mengganti bukti selama Menunggu Verifikasi; status menjadi Menunggu Verifikasi.
     */
    public function uploadBuktiDp(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->ensureOwnedByCurrentUser($reservation);

        if (! $this->canUploadProof($reservation)) {
            return redirect()
                ->route('riwayat.show', $reservation)
                ->with('error', 'Bukti DP hanya bisa diunggah selama reservasi menunggu pembayaran atau verifikasi.');
        }

        $validated = $request->validate([
            'bukti_bayar' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'nama_pengirim' => ['nullable', 'string', 'max:100'],
            'bank_pengirim' => ['nullable', 'string', 'max:50'],
            'metode_bayar' => ['nullable', 'in:qris,transfer'],
        ], [
            'bukti_bayar.required' => 'Unggah foto bukti transfer DP.',
            'bukti_bayar.image' => 'Bukti bayar harus berupa gambar.',
            'bukti_bayar.mimes' => 'Bukti bayar harus JPG atau PNG.',
            'bukti_bayar.max' => 'Ukuran bukti bayar maksimal 2 MB.',
        ]);

        $isReplacement = $reservation->status === Reservation::MENUNGGU_VERIFIKASI;

        $reservation->update([
            'bukti_path' => 'storage/'.$request->file('bukti_bayar')->store('bukti-dp', 'public'),
            'bukti_uploaded_at' => now(),
            'nama_pengirim' => $validated['nama_pengirim'] ?? null,
            'bank_pengirim' => $validated['bank_pengirim'] ?? null,
            'metode_bayar' => match ($validated['metode_bayar'] ?? null) {
                'qris' => 'qris',
                'transfer' => 'transfer_bank',
                default => $reservation->metode_bayar,
            },
            'status' => Reservation::MENUNGGU_VERIFIKASI,
        ]);

        return redirect()
            ->route('riwayat.show', $reservation)
            ->with('success', $isReplacement
                ? 'Bukti DP diganti. Admin akan mengecek bukti terbaru.'
                : 'Bukti DP terkirim. Admin akan memverifikasinya.');
    }

    /**
     * @return Builder<Reservation>
     */
    private function ownReservations(): Builder
    {
        return Reservation::query()->where('user_id', Auth::id());
    }

    private function ensureOwnedByCurrentUser(Reservation $reservation): void
    {
        abort_unless($reservation->user_id === Auth::id(), 404);
    }

    /**
     * Bukti DP diterima selama Menunggu Pembayaran dengan batas bayar yang belum lewat,
     * atau untuk mengganti bukti selama Menunggu Verifikasi.
     */
    private function canUploadProof(Reservation $reservation): bool
    {
        return match ($reservation->status) {
            Reservation::MENUNGGU_PEMBAYARAN => $reservation->batas_bayar_at === null || $reservation->batas_bayar_at->isFuture(),
            Reservation::MENUNGGU_VERIFIKASI => true,
            default => false,
        };
    }

    /**
     * Langkah "Perjalanan status" berurutan. State: done, current, upcoming, failed.
     *
     * @return list<array{label: string, keterangan: ?string, state: string}>
     */
    private function timeline(Reservation $reservation): array
    {
        $format = fn ($time) => $time?->locale('id')->translatedFormat('j M Y, H.i');
        $status = $reservation->status;
        $isCancelled = $status === Reservation::DIBATALKAN;
        $needsDeposit = (int) $reservation->nominal_dp > 0;
        $isRejected = $reservation->ditolak_at !== null && $status === Reservation::MENUNGGU_PEMBAYARAN;

        $steps = [['label' => 'Reservasi dibuat', 'keterangan' => $format($reservation->created_at), 'state' => 'done']];

        if ($needsDeposit) {
            if ($isRejected) {
                $steps[] = ['label' => 'Bukti DP ditolak', 'keterangan' => $format($reservation->ditolak_at), 'state' => 'failed'];
            }

            $steps[] = [
                'label' => $isRejected ? 'Upload ulang bukti DP' : 'Bukti DP dikirim',
                'keterangan' => $isRejected ? null : $format($reservation->bukti_uploaded_at),
                'state' => match (true) {
                    ! $isRejected && ($reservation->bukti_uploaded_at !== null || in_array($status, [Reservation::MENUNGGU_VERIFIKASI, Reservation::DISETUJUI, Reservation::SELESAI], true)) => 'done',
                    $status === Reservation::MENUNGGU_PEMBAYARAN => 'current',
                    default => 'upcoming',
                },
            ];
        }

        $steps[] = [
            'label' => $needsDeposit ? 'Diverifikasi admin · slot terkunci' : 'Slot terkunci',
            'keterangan' => $format($reservation->disetujui_at),
            'state' => match (true) {
                $reservation->disetujui_at !== null || in_array($status, [Reservation::DISETUJUI, Reservation::SELESAI], true) => 'done',
                $status === Reservation::MENUNGGU_VERIFIKASI => 'current',
                default => 'upcoming',
            },
        ];

        $steps[] = [
            'label' => 'Layanan selesai',
            'keterangan' => $format($reservation->selesai_at),
            'state' => match ($status) {
                Reservation::SELESAI => 'done',
                Reservation::DISETUJUI => 'current',
                default => 'upcoming',
            },
        ];

        $steps[] = [
            'label' => 'Health Report terbit',
            'keterangan' => $format($reservation->healthReport?->created_at),
            'state' => match (true) {
                $reservation->healthReport !== null => 'done',
                $status === Reservation::SELESAI => 'current',
                default => 'upcoming',
            },
        ];

        if ($isCancelled) {
            $steps = array_values(array_filter($steps, fn (array $step) => $step['state'] === 'done' || $step['state'] === 'failed'));
            $steps[] = [
                'label' => 'Dibatalkan'.($reservation->dibatalkan_oleh ? ' oleh '.$reservation->dibatalkan_oleh : ''),
                'keterangan' => $format($reservation->dibatalkan_at),
                'state' => 'failed',
            ];
        }

        return $steps;
    }
}
