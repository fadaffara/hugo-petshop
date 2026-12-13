@use('App\Models\Reservation')
@php
    $listQuery = array_filter([
        'q' => $search !== '' ? $search : null,
        'page' => $reservations->currentPage() > 1 ? $reservations->currentPage() : null,
    ]);
    $selectUrl = fn (Reservation $reservation, array $extra = []) => route('admin.health-report.index', [...$listQuery, 'reservation_id' => $reservation->id, ...$extra]);
    $date = fn ($value, string $format = 'j M') => $value?->locale('id')->translatedFormat($format);

    $packageLabel = fn (Reservation $reservation) => $reservation->isPetHotel() ? 'Pet Hotel' : ($reservation->service?->name ?? 'Grooming');
    $scheduleLabel = fn (Reservation $reservation) => $reservation->isPetHotel() && $reservation->tanggal_checkout
        ? $date($reservation->tanggal, $reservation->tanggal->isSameMonth($reservation->tanggal_checkout) ? 'j' : 'j M').'–'.$date($reservation->tanggal_checkout)
        : $date($reservation->tanggal);
    $petLabel = fn (Reservation $reservation) => $reservation->nama_hewan.' · '.ucfirst((string) $reservation->jenis_hewan);

    $isSent = $report !== null && ! $report->is_draft;
    $isHotel = $selected?->isPetHotel() ?? false;
    $leavesToday = fn (Reservation $reservation) => $reservation->isPetHotel() && $reservation->tanggal_checkout?->isToday();
    $pdfName = $report ? Str::slug('health-report-'.$selected->nama_hewan.'-'.$report->nomor()).'.pdf' : null;
    $panelClass = 'rounded-lg border border-border-default bg-bg-surface p-5';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Health Report | Hugo Petshop</title>
        <x-favicon />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700&family=Barlow&family=Bricolage+Grotesque:opsz,wght@12,800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800,900&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css'])
        @endif
    </head>
    <body @class(['min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased', 'overflow-hidden' => $showPreview])>
        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Health Report" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar :date="now()->locale('id')->translatedFormat('l, j F Y')" />

                <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex flex-col gap-1">
                        <h1 class="text-dashboard-page-title font-semibold text-text-primary">Health Report</h1>
                        <p class="text-dashboard-body text-text-secondary">Catatan pengamatan setelah layanan selesai, bukan diagnosis</p>
                    </div>
                    <form method="GET" action="{{ route('admin.health-report.index') }}" role="search">
                        <label class="flex h-10 w-full items-center gap-2 rounded-pill border border-border-default bg-bg-surface px-4 focus-within:border-border-strong sm:w-56">
                            <svg class="size-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" stroke-linecap="round" />
                            </svg>
                            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama hewan" aria-label="Cari nama hewan" class="w-full min-w-0 border-0 bg-transparent p-0 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-0">
                        </label>
                    </form>
                </header>

                @foreach (['success' => 'bg-status-approved-bg text-status-approved-fg', 'error' => 'bg-status-cancelled-bg text-status-cancelled-fg'] as $flashKey => $flashClass)
                    @if (session($flashKey))
                        <p role="status" class="rounded-md px-4 py-3 text-dashboard-body font-medium {{ $flashClass }}">{{ session($flashKey) }}</p>
                    @endif
                @endforeach

                <div class="grid flex-1 items-stretch gap-4 lg:grid-cols-[300px_minmax(0,1fr)] xl:grid-cols-[360px_minmax(0,1fr)]">
                    {{-- Daftar reservasi selesai, yang perlu diisi lebih dulu --}}
                    <section aria-labelledby="daftar-rapor" class="{{ $panelClass }} flex flex-col">
                        <h2 id="daftar-rapor" class="text-dashboard-section-title font-semibold text-text-primary">Perlu diisi &middot; {{ $pendingCount }}</h2>

                        <ul class="mt-4 flex flex-col gap-3">
                            @forelse ($reservations as $reservation)
                                @php
                                    $isSelected = $selected?->is($reservation) ?? false;
                                    $rowReport = $reservation->healthReportWithDraft;
                                    $rowStatus = match (true) {
                                        $rowReport === null => 'Belum diisi',
                                        $rowReport->is_draft => 'Draf',
                                        default => 'Terkirim',
                                    };
                                @endphp
                                <li>
                                    <a
                                        href="{{ $selectUrl($reservation) }}"
                                        @if ($isSelected) aria-current="true" @endif
                                        @class([
                                            'flex items-center gap-3 rounded-md border p-3 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700',
                                            'border-border-strong bg-bg-subtle' => $isSelected,
                                            'border-transparent hover:bg-bg-subtle' => ! $isSelected,
                                        ])
                                    >
                                        @if ($reservation->pet?->photo_path)
                                            <img src="{{ asset($reservation->pet->photo_path) }}" alt="" class="size-9 shrink-0 rounded-full object-cover">
                                        @else
                                            <span class="size-9 shrink-0 rounded-full bg-bg-muted" aria-hidden="true"></span>
                                        @endif
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-dashboard-body font-semibold text-text-primary">{{ $petLabel($reservation) }}</span>
                                            <span class="block truncate text-dashboard-label text-text-tertiary">{{ $packageLabel($reservation) }} &middot; {{ $rowStatus !== 'Terkirim' && $leavesToday($reservation) ? 'check-out 12.00' : $scheduleLabel($reservation) }}</span>
                                        </span>
                                        <span @class(['shrink-0 text-dashboard-label', 'font-medium text-text-primary' => $rowStatus !== 'Terkirim', 'text-text-tertiary' => $rowStatus === 'Terkirim'])>{{ $rowStatus }}</span>
                                    </a>
                                </li>
                            @empty
                                <li class="rounded-md bg-bg-subtle px-4 py-8 text-center text-dashboard-body text-text-secondary">
                                    {{ $search !== '' ? 'Tidak ada hewan bernama "'.$search.'".' : 'Belum ada reservasi selesai.' }}
                                </li>
                            @endforelse
                        </ul>

                        @if ($reservations->hasPages())
                            <nav aria-label="Halaman rapor" class="mt-auto flex items-center justify-between gap-2 pt-5 text-dashboard-label text-text-secondary">
                                <span>{{ $reservations->currentPage() }} dari {{ $reservations->lastPage() }}</span>
                                <span class="flex gap-4 font-semibold text-text-primary">
                                    @if ($reservations->previousPageUrl())
                                        <a href="{{ $reservations->previousPageUrl() }}" class="underline">Sebelumnya</a>
                                    @endif
                                    @if ($reservations->nextPageUrl())
                                        <a href="{{ $reservations->nextPageUrl() }}" class="underline">Berikutnya</a>
                                    @endif
                                </span>
                            </nav>
                        @endif
                    </section>

                    {{-- Rapor yang dipilih, terkunci bila sudah dikirim --}}
                    <section aria-labelledby="judul-rapor" class="{{ $panelClass }} min-w-0">
                        @if ($selected === null)
                            <h2 id="judul-rapor" class="text-dashboard-body-strong font-semibold text-text-primary">Belum ada rapor yang dipilih</h2>
                            <p class="mt-1 text-dashboard-body text-text-secondary">Reservasi yang ditandai Selesai akan muncul di daftar untuk diisi rapornya.</p>
                        @else
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                                <h2 id="judul-rapor" class="text-dashboard-section-title font-semibold text-text-primary">Health Report Card &middot; {{ $selected->nama_hewan }} ({{ ucfirst((string) $selected->jenis_hewan) }})</h2>
                                <a href="{{ route('admin.reservasi.index', ['detail' => $selected->id]) }}" class="text-dashboard-label text-text-secondary underline underline-offset-2 hover:text-text-primary">Lihat reservasi #{{ str_pad((string) $selected->id, 4, '0', STR_PAD_LEFT) }}</a>
                            </div>
                            <p class="mt-4 text-dashboard-label text-text-tertiary">
                                {{ $packageLabel($selected) }} &middot;
                                {{ $isHotel ? $scheduleLabel($selected).' '.$selected->tanggal->year.' ('.max(1, (int) $selected->jumlah_hari).' malam)' : $date($selected->tanggal, 'l, j M Y') }}
                                &middot; {{ $leavesToday($selected) && ! $isSent ? 'check-out hari ini' : ($isHotel ? 'dijaga' : 'dikerjakan').' oleh '.($report?->nama_groomer ?: auth()->user()->name) }}
                            </p>

                            @include('admin.health-report._form')
                        @endif
                    </section>
                </div>
            </main>
        </div>

        {{-- Pratinjau card: dibuka lewat ?modal=pratinjau, ditutup dengan tautan --}}
        @if ($showPreview)
            <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 sm:py-7" role="dialog" aria-modal="true" aria-labelledby="judul-pratinjau" data-modal="pratinjau">
                <a href="{{ $selectUrl($selected) }}" class="fixed inset-0 bg-bg-inverse/70" aria-label="Tutup pratinjau" tabindex="-1"></a>

                <div class="relative w-full max-w-[498px] rounded-xl bg-bg-surface px-6 pt-4 pb-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 id="judul-pratinjau" class="text-dashboard-section-title font-semibold text-text-primary">Pratinjau card &middot; {{ $selected->nama_hewan }}</h2>
                            <p class="text-dashboard-label text-text-tertiary">Tampilan yang diterima pelanggan</p>
                        </div>
                        <a href="{{ $selectUrl($selected) }}" class="inline-flex size-9 shrink-0 items-center justify-center text-text-primary" aria-label="Tutup">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m5 5 14 14M19 5 5 19" /></svg>
                        </a>
                    </div>

                    <div class="mt-4">
                        @include('admin.health-report._card', ['report' => $report])
                    </div>

                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <x-button variant="ghost" size="md" :href="route('admin.health-report.download', $report->id)" data-download-pdf="{{ $pdfName }}">
                            Unduh PDF
                            <x-slot:icon>@include('admin.health-report._icon', ['name' => 'unduh'])</x-slot:icon>
                        </x-button>
                        @if ($isSent)
                            <x-button variant="secondary" size="md" :href="$selectUrl($selected)">Tutup</x-button>
                        @else
                            <x-button variant="secondary" size="md" :href="$selectUrl($selected)">Kembali edit</x-button>
                            <form method="POST" action="{{ route('admin.health-report.kirim', $selected) }}">
                                @csrf
                                @method('PATCH')
                                <x-button variant="primary" size="md" type="submit">Kirim card</x-button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @include('admin.health-report._script')
        @include('admin.health-report._download-pdf')
    </body>
</html>
