{{-- Dirender DomPDF: hanya CSS sederhana (tabel), tanpa Tailwind. --}}
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <title>Rekap Reservasi | Hugo Petshop</title>
        <style>
            @page { margin: 28px 32px; }
            body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #1c1b19; }
            h1 { margin: 0; font-size: 18px; }
            .meta { margin: 4px 0 14px; color: #6b6862; }
            table { width: 100%; border-collapse: collapse; }
            thead { display: table-header-group; }
            th { padding: 7px 6px; background: #f8b940; text-align: left; }
            td { padding: 6px; border-bottom: 1px solid #e5e1d8; vertical-align: top; }
            tr { page-break-inside: avoid; }
            .number { text-align: right; white-space: nowrap; }
            .nowrap { white-space: nowrap; }
        </style>
    </head>
    <body>
        <h1>Rekap Reservasi Hugo Petshop</h1>
        <p class="meta">
            Periode {{ $dateFrom->translatedFormat('j F Y') }} – {{ $dateTo->translatedFormat('j F Y') }}
            &middot; {{ count($rows) }} reservasi
            &middot; Dicetak {{ now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB
        </p>
        <table>
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th @class(['number' => $loop->index === 6])>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        @foreach ($row as $value)
                            <td @class(['number' => $loop->index === 6, 'nowrap' => in_array($loop->index, [0, 3], true)])>{{ is_int($value) ? number_format($value, 0, ',', '.') : $value }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </body>
</html>
