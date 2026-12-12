<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthReport;
use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HealthReportController extends Controller
{
    /**
     * Tombol di form: simpan draf, simpan draf lalu buka pratinjau, atau kirim ke pelanggan.
     */
    public const AKSI = ['draf', 'pratinjau', 'kirim'];

    private const PESAN_FOTO_WAJIB = 'Unggah minimal 1 foto sebelum card dikirim.';

    private const PESAN_CATATAN_WAJIB = 'Tulis catatan untuk pemilik.';

    /**
     * Daftar reservasi Selesai di kiri (yang perlu diisi lebih dulu) dan rapor yang dipilih di kanan.
     * Pilihan, pencarian, dan pratinjau dibuka lewat query string, tanpa JavaScript.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $reservations = Reservation::query()
            ->with(['service', 'pet', 'healthReportWithDraft'])
            ->withExists('healthReport')
            ->where('status', Reservation::SELESAI)
            ->when($search !== '', fn ($query) => $query->where('nama_hewan', 'like', "%{$search}%"))
            ->orderBy('health_report_exists')
            ->orderByRaw('selesai_at is null')
            ->orderByDesc('selesai_at')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        $selected = $request->filled('reservation_id')
            ? Reservation::query()
                ->with(['service', 'pet', 'healthReportWithDraft'])
                ->where('status', Reservation::SELESAI)
                ->find((int) $request->query('reservation_id'))
            : $reservations->first();

        $report = $selected?->healthReportWithDraft;
        $report?->setRelation('reservation', $selected);

        return view('admin.health-report.index', [
            'search' => $search,
            'reservations' => $reservations,
            'pendingCount' => Reservation::query()->where('status', Reservation::SELESAI)->doesntHave('healthReport')->count(),
            'selected' => $selected,
            'report' => $report,
            'showPreview' => $report !== null && $request->query('modal') === 'pratinjau',
            'checklistOptions' => $selected ? HealthReport::checklistFor($selected) : [],
        ]);
    }

    /**
     * Simpan rapor sebagai draf atau langsung kirim ke pelanggan. Draf boleh belum lengkap.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'aksi' => ['nullable', Rule::in(self::AKSI)],
        ]);

        $action = $request->input('aksi', 'kirim');
        $isSending = $action === 'kirim';
        $reservation = Reservation::query()->with(['service', 'healthReportWithDraft'])->findOrFail($request->input('reservation_id'));
        $report = $reservation->healthReportWithDraft;

        if ($reservation->status !== Reservation::SELESAI || ($report !== null && ! $report->is_draft)) {
            return redirect()
                ->route('admin.health-report.index')
                ->with('error', 'Health Report hanya bisa dikirim sekali untuk reservasi yang sudah selesai.');
        }

        $savedPhotos = $report?->photos() ?? [];
        $removedPhotos = array_values(array_intersect($savedPhotos, (array) $request->input('hapus_foto', [])));
        $keptPhotos = array_values(array_diff($savedPhotos, $removedPhotos));
        $checklistOptions = HealthReport::checklistFor($reservation);

        // Berat ditulis dengan koma seperti di tampilannya, mis. "3,2".
        $request->merge(['berat_saat_datang' => str_replace(',', '.', (string) $request->input('berat_saat_datang')) ?: null]);

        $validated = $request->validate([
            'berat_saat_datang' => ['nullable', 'numeric', 'min:0.1', 'max:99.99'],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => [Rule::in(array_keys($checklistOptions))],
            'foto' => [Rule::requiredIf($isSending && $keptPhotos === []), 'nullable', 'array', 'max:'.(HealthReport::MAX_FOTO - count($keptPhotos))],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'catatan_groomer' => [Rule::requiredIf($isSending), 'nullable', 'string', 'max:2000'],
        ], [
            'berat_saat_datang.numeric' => 'Berat saat datang harus berupa angka.',
            'berat_saat_datang.min' => 'Berat saat datang minimal 0,1 kg.',
            'berat_saat_datang.max' => 'Berat saat datang maksimal 99,99 kg.',
            'checklist.*.in' => 'Item checklist tidak valid.',
            'foto.required' => self::PESAN_FOTO_WAJIB,
            'foto.max' => 'Unggah maksimal '.HealthReport::MAX_FOTO.' foto.',
            'foto.*.image' => 'Setiap foto harus berupa gambar.',
            'foto.*.mimes' => 'Foto harus JPG atau PNG.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
            'catatan_groomer.required' => self::PESAN_CATATAN_WAJIB,
            'catatan_groomer.max' => 'Catatan maksimal 2000 karakter.',
        ]);

        $newPhotos = collect($request->file('foto', []))
            ->map(fn ($photo) => 'storage/'.$photo->store('health-reports', 'public'))
            ->values()
            ->all();

        $report ??= new HealthReport(['reservation_id' => $reservation->id]);
        $report->fill([
            'pet_id' => $reservation->pet_id,
            'user_id' => $reservation->user_id,
            'nama_groomer' => $request->user()->name,
            'berat_saat_datang' => $validated['berat_saat_datang'] ?? null,
            'checklist_perawatan' => array_values(array_intersect(array_keys($checklistOptions), $validated['checklist'] ?? [])),
            'foto_paths' => [...$keptPhotos, ...$newPhotos],
            'catatan_groomer' => $validated['catatan_groomer'] ?? '',
            'dibuat_oleh' => $request->user()->name,
            'is_draft' => true,
        ])->save();

        Storage::disk('public')->delete(array_map(fn (string $path) => Str::after($path, 'storage/'), $removedPhotos));

        if ($isSending) {
            return $this->send($report, $reservation);
        }

        return redirect()
            ->route('admin.health-report.index', array_filter([
                'reservation_id' => $reservation->id,
                'modal' => $action === 'pratinjau' ? 'pratinjau' : null,
            ]))
            ->with('success', 'Draf '.$reservation->nama_hewan.' tersimpan. Pelanggan belum bisa melihatnya.');
    }

    /**
     * Kirim draf dari jendela pratinjau. Isi yang belum lengkap dikembalikan ke form.
     */
    public function kirim(Reservation $reservation): RedirectResponse
    {
        $report = $reservation->healthReportWithDraft;

        abort_unless($report?->is_draft === true, 404);

        $errors = array_filter([
            'catatan_groomer' => blank($report->catatan_groomer) ? self::PESAN_CATATAN_WAJIB : null,
            'foto' => $report->photos() === [] ? self::PESAN_FOTO_WAJIB : null,
        ]);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors)
                ->redirectTo(route('admin.health-report.index', ['reservation_id' => $reservation->id]));
        }

        return $this->send($report, $reservation);
    }

    /**
     * Tautan langsung ke satu rapor: dibuka di panel kanan halaman daftar.
     */
    public function show(HealthReport $healthReport): RedirectResponse
    {
        return redirect()->route('admin.health-report.index', ['reservation_id' => $healthReport->reservation_id]);
    }

    /**
     * Isi card, termasuk yang masih draf, dengan gambar disematkan. Tombol "Unduh PNG" mengubahnya
     * jadi gambar di browser; tanpa JavaScript, berkas HTML ini yang terunduh.
     */
    public function download(int $healthReport): Response
    {
        $healthReport = HealthReport::query()
            ->withoutGlobalScope(HealthReport::SCOPE_TERKIRIM)
            ->with(['reservation.service', 'pet'])
            ->findOrFail($healthReport);
        $fileName = Str::slug('health-report-'.($healthReport->reservation?->nama_hewan ?? 'anabul').'-'.$healthReport->nomor()).'.html';

        return response()
            ->view('admin.health-report.card', ['report' => $healthReport])
            ->header('Content-Disposition', 'attachment; filename="'.$fileName.'"');
    }

    /**
     * created_at dipakai sebagai waktu "Dikirim" di card dan urutan rapor terbaru, jadi diisi saat dikirim.
     */
    private function send(HealthReport $report, Reservation $reservation): RedirectResponse
    {
        $report->forceFill(['is_draft' => false, 'created_at' => now()])->save();

        return redirect()
            ->route('admin.health-report.index', ['reservation_id' => $reservation->id])
            ->with('success', 'Health Report '.$reservation->nama_hewan.' terkirim dan bisa dilihat pemilik.');
    }
}
