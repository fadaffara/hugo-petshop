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

        $counts = collect(self::FILTERS)->map(fn (array $filter) => $filter['statuses'] === []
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
            'counts' => $counts,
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
            'isReplacingProof' => $reservation->status === Reservation::MENUNGGU_VERIFIKASI && $request->boolean('ganti_bukti'),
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
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'nama_pengirim' => ['nullable', 'string', 'max:100'],
            'bank_pengirim' => ['nullable', 'string', 'max:50'],
            'metode_bayar' => ['nullable', 'in:qris,transfer'],
        ], [
            'payment_proof.required' => 'Unggah foto bukti transfer DP.',
            'payment_proof.image' => 'Bukti bayar harus berupa gambar.',
            'payment_proof.mimes' => 'Bukti bayar harus JPG atau PNG.',
            'payment_proof.max' => 'Ukuran bukti bayar maksimal 2 MB.',
        ]);

        $isReplacement = $reservation->status === Reservation::MENUNGGU_VERIFIKASI;

        $reservation->update([
            'bukti_path' => 'storage/'.$request->file('payment_proof')->store('bukti-dp', 'public'),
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
     * Langkah "Perjalanan status" sesuai Figma. State: done (hitam), current (amber),
     * failed (merah), upcoming (lingkaran kosong).
     *
     * @return list<array{label: string, keterangan: ?string, state: string}>
     */
    private function timeline(Reservation $reservation): array
    {
        $format = fn ($time) => $time?->locale('id')->translatedFormat('j M, H.i');
        $step = fn (string $label, string $state, ?string $keterangan = null) => ['label' => $label, 'keterangan' => $keterangan, 'state' => $state];
        $deadline = $reservation->batas_bayar_at;
        $deadlineNote = $deadline ? 'Batas '.$format($deadline) : null;
        $method = match ($reservation->metode_bayar) {
            'qris' => 'QRIS',
            'transfer_bank' => 'Transfer bank',
            'tunai' => 'Tunai',
            default => null,
        };
        $paidAt = $reservation->bukti_uploaded_at ?? $reservation->dp_dibayar_at;
        $depositPaid = $step('DP dibayar', 'done', collect([$method, $format($paidAt)])->filter()->implode(' · ') ?: null);
        $created = $step('Reservasi dibuat', 'done', $format($reservation->created_at));
        $reportNote = $reservation->healthReport !== null ? 'Health Report dikirim' : null;

        return match ($reservation->status) {
            Reservation::MENUNGGU_PEMBAYARAN => $reservation->ditolak_at !== null
                ? [
                    $created,
                    $depositPaid,
                    $step('Bukti ditolak admin', 'failed', collect([$format($reservation->ditolak_at), $reservation->alasan_tolak_bukti])->filter()->implode(' · ')),
                    $step('Upload ulang bukti', $deadline?->isPast() ? 'failed' : 'current', $deadlineNote),
                    $step('Disetujui · slot terkunci', 'upcoming'),
                ]
                : [
                    $created,
                    $step('Menunggu pembayaran DP', $deadline?->isPast() ? 'failed' : 'current', $deadlineNote),
                    $step('Menunggu verifikasi admin', 'upcoming'),
                    $step('Disetujui · slot terkunci', 'upcoming'),
                    $step('Selesai', 'upcoming'),
                ],
            Reservation::MENUNGGU_VERIFIKASI => [
                $created,
                $depositPaid,
                $step('Menunggu verifikasi admin', 'current', 'Sedang dicek'),
                $step('Disetujui · slot terkunci', 'upcoming'),
                $step('Selesai', 'upcoming'),
            ],
            Reservation::DISETUJUI => [
                $created,
                $depositPaid,
                $step('Disetujui admin', 'current', $format($reservation->disetujui_at)),
                $step('Selesai', 'upcoming', 'Health Report dikirim'),
            ],
            Reservation::SELESAI => [
                $created,
                $depositPaid,
                $step('Disetujui admin', 'done', $format($reservation->disetujui_at)),
                $step('Selesai', $reportNote ? 'done' : 'current', $reportNote ?? 'Health Report disiapkan'),
            ],
            Reservation::DIBATALKAN => array_values(array_filter([
                $created,
                $paidAt !== null ? $depositPaid : null,
                $step(
                    'Dibatalkan '.($reservation->dibatalkan_oleh ?: 'admin'),
                    'failed',
                    collect([$format($reservation->dibatalkan_at), $reservation->alasan_batal])->filter()->implode(' · ') ?: null,
                ),
            ])),
            default => [$created],
        };
    }
}
