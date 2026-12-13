<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RekapController extends Controller
{
    /**
     * Judul kolom rekap beserta lebar kolomnya di Excel.
     */
    public const COLUMNS = [
        'No. Reservasi' => 14,
        'Tanggal & Jam' => 38,
        'Pelanggan' => 24,
        'No. HP' => 18,
        'Hewan' => 24,
        'Paket' => 24,
        'DP (Rp)' => 14,
        'Status' => 22,
        'Sumber' => 26,
    ];

    /**
     * Unduh rekap reservasi dari panel "Rekap data" sebagai PDF atau Excel.
     *
     * Lewat REST API (/api/rekap) tersedia juga format "json" berisi baris yang sama.
     * Di API, kategori yang tidak dikirim berarti semua kategori (di web: kotak yang tidak dicentang).
     */
    public function export(Request $request): Response|BinaryFileResponse|RedirectResponse|JsonResponse
    {
        $isApiRequest = $request->is('api/*');

        $validated = $request->validate([
            'format' => ['required', Rule::in($isApiRequest ? ['pdf', 'xlsx', 'json'] : ['pdf', 'xlsx'])],
            'rekap_dari' => ['required', 'date_format:Y-m-d'],
            'rekap_sampai' => ['required', 'date_format:Y-m-d'],
            'kategori' => ['nullable', 'array'],
        ], [
            'format.*' => 'Pilih format rekap PDF atau Excel.',
            'rekap_dari.*' => 'Isi tanggal awal rekap.',
            'rekap_sampai.*' => 'Isi tanggal akhir rekap.',
        ]);

        $dateFrom = min($validated['rekap_dari'], $validated['rekap_sampai']);
        $dateTo = max($validated['rekap_dari'], $validated['rekap_sampai']);

        $reservations = Reservation::query()
            ->with('service:id,name,category')
            ->untukRekap($dateFrom, $dateTo, $validated['kategori'] ?? ($isApiRequest ? [Reservation::LAYANAN_GROOMING, Reservation::LAYANAN_PET_HOTEL] : []))
            ->orderBy('tanggal')
            ->orderBy('jam')
            ->orderBy('id')
            ->get();

        if ($reservations->isEmpty()) {
            $message = 'Tidak ada reservasi pada tanggal dan kategori yang dipilih.';

            return $isApiRequest
                ? response()->json(['status' => 'error', 'message' => $message, 'errors' => ['rekap' => [$message]]], 422)
                : back()->withErrors(['rekap' => $message]);
        }

        $rows = $this->rows($reservations);

        if ($validated['format'] === 'json') {
            return response()->json([
                'status' => 'success',
                'message' => "Rekap reservasi {$dateFrom} s.d. {$dateTo}.",
                'data' => array_map(fn (array $row): array => array_combine(['no_reservasi', 'tanggal_jam', 'pelanggan', 'no_hp', 'hewan', 'paket', 'dp', 'status', 'sumber'], $row), $rows),
            ]);
        }

        $fileName = "rekap-reservasi_{$dateFrom}_{$dateTo}.{$validated['format']}";

        return $validated['format'] === 'pdf'
            ? $this->downloadPdf($rows, $dateFrom, $dateTo, $fileName)
            : $this->downloadExcel($rows, $fileName);
    }

    /**
     * @param  Collection<int, Reservation>  $reservations
     * @return list<list<string|int>>
     */
    private function rows(Collection $reservations): array
    {
        return $reservations->map(fn (Reservation $reservation): array => [
            $reservation->nomorTampil(),
            $this->schedule($reservation),
            (string) $reservation->nama_pemilik,
            (string) $reservation->no_hp_pemilik,
            $reservation->nama_hewan.' ('.ucfirst((string) $reservation->jenis_hewan).')',
            $reservation->service?->name ?? ($reservation->isPetHotel() ? 'Pet Hotel' : 'Grooming'),
            (int) $reservation->nominal_dp,
            $reservation->labelStatus(),
            $reservation->sumber === 'online' ? 'Online' : 'Manual ('.(ReservasiController::SOURCES[$reservation->sumber] ?? '-').')',
        ])->values()->all();
    }

    private function schedule(Reservation $reservation): string
    {
        $formatDate = fn (Carbon $date): string => $date->locale('id')->translatedFormat('j M Y');
        $start = $formatDate($reservation->tanggal);

        if ($reservation->isPetHotel() && $reservation->tanggal_checkout) {
            return "{$start} – {$formatDate($reservation->tanggal_checkout)} ({$reservation->jumlah_hari} malam)";
        }

        return $reservation->jam ? $start.', '.str_replace(':', '.', substr($reservation->jam, 0, 5)) : $start;
    }

    /**
     * @param  list<list<string|int>>  $rows
     */
    private function downloadPdf(array $rows, string $dateFrom, string $dateTo, string $fileName): Response
    {
        return Pdf::loadView('admin.rekap.pdf', [
            'columns' => array_keys(self::COLUMNS),
            'rows' => $rows,
            'dateFrom' => Carbon::parse($dateFrom)->locale('id'),
            'dateTo' => Carbon::parse($dateTo)->locale('id'),
        ])->setPaper('a4', 'landscape')->setOption('isFontSubsettingEnabled', true)->download($fileName);
    }

    /**
     * @param  list<list<string|int>>  $rows
     */
    private function downloadExcel(array $rows, string $fileName): BinaryFileResponse|RedirectResponse
    {
        if (! extension_loaded('zip')) {
            return back()->withErrors(['rekap' => 'Unduh Excel butuh ekstensi zip. Aktifkan extension=zip di php.ini, lalu jalankan ulang server.']);
        }

        $options = new Options;
        foreach (array_values(self::COLUMNS) as $index => $width) {
            $options->setColumnWidth($width, $index + 1);
        }

        $path = tempnam(sys_get_temp_dir(), 'rekap');
        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->addRow(Row::fromValuesWithStyle(array_keys(self::COLUMNS), new Style(fontBold: true, backgroundColor: 'F8B940')));

        // detectFormulas: false, supaya isian pelanggan yang diawali "=" tetap jadi teks, bukan rumus Excel.
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValuesWithStyles($row, [6 => new Style(format: '#,##0')], detectFormulas: false));
        }

        $writer->close();

        return response()->download($path, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
