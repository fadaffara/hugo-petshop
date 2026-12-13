{{--
    Health Report Card versi PDF untuk pelanggan (dirender DomPDF). Variabel: $report.
    DomPDF tidak membaca Tailwind, jadi gaya ditulis langsung dan foto disematkan sebagai data URI.
--}}
@php
    $embed = function (string $path): ?string {
        $file = str_starts_with($path, 'storage/')
            ? \Illuminate\Support\Facades\Storage::disk('public')->path(\Illuminate\Support\Str::after($path, 'storage/'))
            : public_path($path);

        return is_file($file) ? 'data:'.mime_content_type($file).';base64,'.base64_encode((string) file_get_contents($file)) : null;
    };

    $pdfReservation = $report->reservation;
    $pdfPetName = $pdfReservation?->nama_hewan ?? $report->pet?->name ?? 'Anabul';
    $pdfServiceDate = ($pdfReservation?->tanggal ?? $report->created_at)->locale('id')->translatedFormat('j M Y');
    $pdfServiceType = $pdfReservation?->isPetHotel() ? 'Pet Hotel' : 'Grooming';
    $pdfDoneItems = array_values(array_filter($report->checklistItems(), fn (array $item) => $item['selesai']));
    $pdfPhotos = array_values(array_filter(array_map($embed, $report->photos())));
    $pdfLogo = $embed('images/design-system/favicon.png');
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <title>Health Report {{ $pdfPetName }} {{ $report->nomor() }} | Hugo Petshop</title>
        <style>
            @page { margin: 32px 36px; }
            body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1c1917; }
            .brand { margin-bottom: 16px; }
            .brand img { width: 30px; height: 30px; vertical-align: middle; }
            .brand span { font-size: 14px; font-weight: bold; vertical-align: middle; margin-left: 6px; }
            .card { border: 1px solid #e7e5e4; border-radius: 12px; }
            .card-header { background: #fdf1c7; padding: 16px 20px; border-radius: 12px 12px 0 0; }
            .eyebrow { font-size: 8px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: #78716c; margin: 0 0 6px; }
            .title { font-size: 16px; font-weight: bold; margin: 0; }
            .card-body { padding: 16px 20px; }
            .info { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
            .info td { width: 25%; padding: 0 8px 0 0; vertical-align: top; }
            .label { color: #78716c; font-size: 9px; margin: 0 0 2px; }
            .value { font-weight: bold; font-size: 11px; margin: 0; }
            .section { margin-top: 14px; }
            .chip { display: inline-block; border: 1px solid #e7e5e4; border-radius: 10px; padding: 4px 10px; margin: 0 4px 4px 0; }
            .photos { width: 100%; border-collapse: separate; border-spacing: 4px; margin-left: -4px; }
            .photos td { width: 25%; }
            .photos img { width: 100%; height: 110px; border-radius: 8px; }
            .text { margin: 0; line-height: 1.5; }
            .footer { margin-top: 14px; color: #78716c; font-size: 8px; }
        </style>
    </head>
    <body>
        <div class="brand">
            @if ($pdfLogo)
                <img src="{{ $pdfLogo }}" alt="">
            @endif
            <span>Hugo Petshop</span>
        </div>

        <div class="card">
            <div class="card-header">
                <p class="eyebrow">Health Report Card</p>
                <p class="title">{{ $pdfPetName }} &middot; {{ $pdfServiceType }} &middot; {{ $pdfServiceDate }}</p>
            </div>

            <div class="card-body">
                <table class="info">
                    <tr>
                        <td>
                            <p class="label">Groomer</p>
                            <p class="value">{{ $report->nama_groomer }}</p>
                        </td>
                        <td>
                            <p class="label">Berat saat datang</p>
                            <p class="value">{{ $report->labelBerat() ?? '—' }}</p>
                        </td>
                        <td>
                            @if ($report->kondisi_umum)
                                <p class="label">Kondisi umum</p>
                                <p class="value">{{ $report->labelKondisiUmum() }}</p>
                            @endif
                        </td>
                        <td>
                            <p class="label">Dikirim</p>
                            <p class="value">{{ $report->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</p>
                        </td>
                    </tr>
                </table>

                <div class="section">
                    <p class="eyebrow">Checklist perawatan</p>
                    @forelse ($pdfDoneItems as $item)
                        <span class="chip">&#10003; {{ $item['label'] }}</span>
                    @empty
                        <p class="text">—</p>
                    @endforelse
                </div>

                @if (filled($report->temuan))
                    <div class="section">
                        <p class="eyebrow">Temuan</p>
                        <p class="text">{{ $report->temuan }}</p>
                    </div>
                @endif

                @if ($pdfPhotos !== [])
                    <div class="section">
                        <p class="eyebrow">Foto</p>
                        <table class="photos">
                            <tr>
                                @foreach ($pdfPhotos as $photo)
                                    <td><img src="{{ $photo }}" alt=""></td>
                                @endforeach
                            </tr>
                        </table>
                    </div>
                @endif

                <div class="section">
                    <p class="eyebrow">Catatan groomer</p>
                    <p class="text">{{ $report->catatan_groomer }}</p>
                </div>
            </div>
        </div>

        <p class="footer">{{ $report->nomor() }} &middot; Diunduh {{ now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB</p>
    </body>
</html>
