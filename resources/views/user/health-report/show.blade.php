@php
    $petName = $report->reservation?->nama_hewan ?? $report->pet?->name ?? 'Anabul';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Health Report {{ $petName }} {{ $report->nomor() }} — Hugo Petshop</title>
    <x-favicon />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@500,700,800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="min-h-screen bg-bg-page font-sans text-text-primary antialiased print:bg-bg-surface">
    <main class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-8 sm:px-6 print:max-w-none print:p-0">
        @unless ($isDownload)
            <div class="flex flex-col gap-4 print:hidden sm:flex-row sm:items-center sm:justify-between">
                <a
                    href="{{ $report->reservation ? route('riwayat.show', $report->reservation) : route('riwayat.index') }}"
                    class="inline-flex w-fit items-center gap-1 text-ui-label font-semibold text-text-secondary transition-colors hover:text-text-primary"
                >
                    <span aria-hidden="true">&lsaquo;</span> Kembali ke detail reservasi
                </a>
                <x-button variant="ghost" size="sm" :href="route('health-report.download', $report)">Unduh</x-button>
            </div>

            <p class="rounded-md bg-bg-muted px-4 py-3 text-dashboard-body text-text-secondary print:hidden">
                Tekan <kbd class="rounded-sm border border-border-default bg-bg-surface px-1.5 font-semibold text-text-primary">Ctrl</kbd> + <kbd class="rounded-sm border border-border-default bg-bg-surface px-1.5 font-semibold text-text-primary">P</kbd>
                (atau <kbd class="rounded-sm border border-border-default bg-bg-surface px-1.5 font-semibold text-text-primary">⌘</kbd> + <kbd class="rounded-sm border border-border-default bg-bg-surface px-1.5 font-semibold text-text-primary">P</kbd> di Mac) untuk mencetak, lalu pilih <strong class="text-text-primary">Simpan sebagai PDF</strong> untuk menyimpannya.
            </p>
        @endunless

        <div class="flex items-center gap-3">
            <img src="{{ asset('images/design-system/favicon.png') }}" alt="" class="size-10">
            <div>
                <p class="font-display text-dashboard-section-title font-bold text-text-primary">Hugo Petshop</p>
                <p class="text-dashboard-label text-text-secondary">Rapor perawatan {{ $petName }}</p>
            </div>
        </div>

        @include('user.health-report._card', ['report' => $report])
    </main>
</body>
</html>
