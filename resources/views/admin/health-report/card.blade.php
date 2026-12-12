{{-- Berkas unduhan Healthy Report Card. Variabel: $report. --}}
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Healthy Report Card {{ $report->reservation?->nama_hewan }} {{ $report->nomor() }} | Hugo Petshop</title>
        <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700&family=Barlow&family=Bricolage+Grotesque:opsz,wght@12,800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800,900&display=swap" rel="stylesheet">
    </head>
    <body style="margin: 0; padding: 24px 0; background: #fff;">
        @include('admin.health-report._card', ['report' => $report])
    </body>
</html>
