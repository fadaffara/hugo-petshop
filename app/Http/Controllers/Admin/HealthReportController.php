<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthReport;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HealthReportController extends Controller
{
    /**
     * Tab filter ?status= untuk tabel reservasi selesai.
     */
    public const FILTERS = [
        'semua' => 'Semua',
        'belum' => 'Belum diisi',
        'sudah' => 'Sudah diisi',
    ];

    /**
     * Modal server-side yang dibuka lewat ?modal=...&reservation_id=.
     */
    public const MODALS = ['isi', 'lihat'];

    /**
     * Ringkasan & tabel reservasi Selesai beserta status rapornya.
     * Modal isi / lihat report dibuka lewat query string, tanpa JavaScript.
     */
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), self::FILTERS)
            ? (string) $request->query('status')
            : 'semua';

        $completedCount = Reservation::query()->where('status', Reservation::SELESAI)->count();
        $reportedCount = Reservation::query()->where('status', Reservation::SELESAI)->has('healthReport')->count();

        $reservations = Reservation::query()
            ->with(['service', 'pet', 'healthReport'])
            ->where('status', Reservation::SELESAI)
            ->when($status === 'belum', fn ($query) => $query->doesntHave('healthReport'))
            ->when($status === 'sudah', fn ($query) => $query->has('healthReport'))
            ->orderByRaw('selesai_at is null')
            ->orderByDesc('selesai_at')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $modal = in_array($request->query('modal'), self::MODALS, true) ? (string) $request->query('modal') : null;
        $modalReservation = null;

        if ($modal !== null) {
            $modalReservation = Reservation::query()
                ->with(['service', 'pet', 'healthReport'])
                ->where('status', Reservation::SELESAI)
                ->whereKey((int) $request->query('reservation_id'))
                ->first();

            $isModalValid = $modalReservation !== null
                && ($modal === 'isi' ? $modalReservation->healthReport === null : $modalReservation->healthReport !== null);

            if (! $isModalValid) {
                $modal = null;
                $modalReservation = null;
            }
        }

        return view('admin.health-report.index', [
            'status' => $status,
            'filters' => self::FILTERS,
            'summary' => [
                'selesai' => $completedCount,
                'belum' => $completedCount - $reportedCount,
                'sudah' => $reportedCount,
                'bulan_ini' => HealthReport::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            ],
            'reservations' => $reservations,
            'modal' => $modal,
            'modalReservation' => $modalReservation,
            'kondisiOptions' => HealthReport::KONDISI,
            'checklistOptions' => HealthReport::CHECKLIST,
        ]);
    }

    /**
     * Simpan Health Report Card baru untuk reservasi Selesai yang belum punya rapor.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'nama_groomer' => ['required', 'string', 'max:100'],
            'berat_saat_datang' => ['nullable', 'numeric', 'min:0.1', 'max:99.99'],
            'kondisi_umum' => ['required', Rule::in(array_keys(HealthReport::KONDISI))],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => [Rule::in(array_keys(HealthReport::CHECKLIST))],
            'temuan' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'array', 'max:'.HealthReport::MAX_FOTO],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'catatan_groomer' => ['required', 'string', 'max:2000'],
        ], [
            'nama_groomer.required' => 'Tulis nama groomer yang menangani.',
            'berat_saat_datang.numeric' => 'Berat saat datang harus berupa angka.',
            'berat_saat_datang.min' => 'Berat saat datang minimal 0,1 kg.',
            'berat_saat_datang.max' => 'Berat saat datang maksimal 99,99 kg.',
            'kondisi_umum.required' => 'Pilih kondisi umum anabul.',
            'kondisi_umum.in' => 'Pilihan kondisi umum tidak valid.',
            'checklist.*.in' => 'Item checklist perawatan tidak valid.',
            'temuan.max' => 'Temuan maksimal 1000 karakter.',
            'foto.max' => 'Unggah maksimal '.HealthReport::MAX_FOTO.' foto.',
            'foto.*.image' => 'Setiap foto harus berupa gambar.',
            'foto.*.mimes' => 'Foto harus JPG atau PNG.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
            'catatan_groomer.required' => 'Tulis catatan groomer untuk pemilik.',
            'catatan_groomer.max' => 'Catatan groomer maksimal 2000 karakter.',
        ]);

        $reservation = Reservation::query()->with('healthReport')->findOrFail($validated['reservation_id']);

        if ($reservation->status !== Reservation::SELESAI || $reservation->healthReport !== null) {
            return redirect()
                ->route('admin.health-report.index')
                ->with('error', 'Health Report hanya bisa diisi sekali untuk reservasi yang sudah selesai.');
        }

        $photoPaths = collect($request->file('foto', []))
            ->map(fn ($photo) => 'storage/'.$photo->store('health-reports', 'public'))
            ->values()
            ->all();

        $reservation->healthReport()->create([
            'pet_id' => $reservation->pet_id,
            'user_id' => $reservation->user_id,
            'nama_groomer' => $validated['nama_groomer'],
            'berat_saat_datang' => $validated['berat_saat_datang'] ?? null,
            'kondisi_umum' => $validated['kondisi_umum'],
            'checklist_perawatan' => array_values(array_intersect(array_keys(HealthReport::CHECKLIST), $validated['checklist'] ?? [])),
            'temuan' => $validated['temuan'] ?? null,
            'foto_paths' => $photoPaths,
            'catatan_groomer' => $validated['catatan_groomer'],
            'dibuat_oleh' => $request->user()->name,
        ]);

        return redirect()
            ->route('admin.health-report.index', ['modal' => 'lihat', 'reservation_id' => $reservation->id])
            ->with('success', 'Health Report '.$reservation->nama_hewan.' tersimpan dan bisa dilihat pemilik.');
    }

    /**
     * Detail rapor: dibuka sebagai modal "lihat" di halaman daftar.
     */
    public function show(HealthReport $healthReport): RedirectResponse
    {
        return redirect()->route('admin.health-report.index', [
            'modal' => 'lihat',
            'reservation_id' => $healthReport->reservation_id,
        ]);
    }
}
