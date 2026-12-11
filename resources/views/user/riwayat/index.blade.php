@use('App\Models\Reservation')
@php
    $tabClass = 'inline-flex shrink-0 items-center gap-2 rounded-pill border px-4 py-2 text-ui-label font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700';

    /**
     * Keterangan di bawah badge status beserta nada warnanya.
     *
     * @return array{teks: string, nada: string}|null
     */
    $statusNote = function (Reservation $reservation): ?array {
        $deadline = $reservation->batas_bayar_at;

        return match ($reservation->status) {
            Reservation::MENUNGGU_PEMBAYARAN => match (true) {
                $deadline !== null && $deadline->isPast() => ['teks' => 'Batas bayar lewat', 'nada' => 'danger'],
                $reservation->ditolak_at !== null => ['teks' => 'Bukti ditolak · upload ulang', 'nada' => 'danger'],
                $deadline !== null => ['teks' => 'Bayar sebelum '.$deadline->locale('id')->translatedFormat($deadline->isToday() ? 'H.i' : 'j M, H.i'), 'nada' => 'warning'],
                default => ['teks' => 'Segera bayar DP', 'nada' => 'warning'],
            },
            Reservation::MENUNGGU_VERIFIKASI => ['teks' => 'Bukti sedang dicek admin', 'nada' => 'info'],
            Reservation::DISETUJUI => ['teks' => 'Slot terkunci', 'nada' => 'success'],
            Reservation::SELESAI => $reservation->healthReport
                ? ['teks' => 'Health Report tersedia', 'nada' => 'success']
                : ['teks' => 'Health Report disiapkan', 'nada' => 'muted'],
            Reservation::DIBATALKAN => ['teks' => 'Dibatalkan'.($reservation->dibatalkan_oleh ? ' oleh '.$reservation->dibatalkan_oleh : ''), 'nada' => 'danger'],
            default => null,
        };
    };
    $noteToneClass = [
        'danger' => 'text-status-cancelled-fg',
        'warning' => 'text-status-waiting-fg',
        'info' => 'text-status-verifying-fg',
        'success' => 'text-status-approved-fg',
        'muted' => 'text-text-tertiary',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Riwayat Reservasi — Hugo Petshop</title>
    <x-favicon />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@500,700,800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="min-h-screen bg-bg-page font-sans text-text-primary antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <x-sidebar-user active-item="Riwayat" />

        <main class="flex min-w-0 flex-1 flex-col gap-6 px-6 py-6 sm:px-8 lg:px-10 lg:py-8">
            <div class="inline-flex items-center gap-2 text-ui-label font-medium text-text-secondary">
                <img src="{{ asset('images/design-system/calendar-blank.svg') }}" alt="" class="size-4">
                <span>{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
            </div>

            <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="font-display text-dashboard-page-title font-bold tracking-dashboard-page-title text-text-primary">Riwayat</h1>
                    <p class="mt-1 text-dashboard-body text-text-secondary">Klik reservasi untuk lihat status, pembayaran &amp; Health Report.</p>
                </div>
                <x-button variant="primary" size="sm" :href="route('grooming.create')">Buat reservasi</x-button>
            </header>

            @foreach (['success' => 'bg-status-approved-bg text-status-approved-fg', 'error' => 'bg-status-cancelled-bg text-status-cancelled-fg', 'info' => 'bg-status-verifying-bg text-status-verifying-fg'] as $flashKey => $flashClass)
                @if (session($flashKey))
                    <p role="status" class="rounded-md px-4 py-3 text-dashboard-body font-medium {{ $flashClass }}">{{ session($flashKey) }}</p>
                @endif
            @endforeach

            {{-- Pill filter (?status=) --}}
            <nav aria-label="Filter status" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                @foreach ($filters as $filterKey => $filter)
                    @php $isActiveFilter = $status === $filterKey; @endphp
                    <a
                        href="{{ route('riwayat.index', ['status' => $filterKey]) }}"
                        @if ($isActiveFilter) aria-current="page" @endif
                        @class([
                            $tabClass,
                            'border-border-strong bg-bg-inverse text-text-inverse' => $isActiveFilter,
                            'border-border-default bg-bg-surface text-text-secondary hover:bg-bg-subtle hover:text-text-primary' => ! $isActiveFilter,
                        ])
                    >
                        <span>{{ $filter['label'] }}</span>
                        <span @class([
                            'rounded-pill px-2 py-0.5 text-ui-caption',
                            'bg-bg-inverse-raised text-text-inverse' => $isActiveFilter,
                            'bg-bg-subtle text-text-secondary' => ! $isActiveFilter,
                        ])>{{ $filterCounts[$filterKey] }}</span>
                    </a>
                @endforeach
            </nav>

            @if ($reservations->isEmpty())
                <section class="flex flex-col items-center gap-3 rounded-lg border border-dashed border-border-default bg-bg-surface px-6 py-14 text-center">
                    <span class="inline-flex size-12 items-center justify-center rounded-full bg-bg-muted" aria-hidden="true">
                        <img src="{{ asset('images/design-system/paw-print.svg') }}" alt="" class="size-6">
                    </span>
                    <p class="text-dashboard-body-strong font-semibold text-text-primary">
                        {{ $status === 'semua' ? 'Belum ada reservasi' : 'Tidak ada reservasi '.mb_strtolower($filters[$status]['label']) }}
                    </p>
                    <p class="max-w-sm text-dashboard-body text-text-secondary">Reservasi grooming dan Pet Hotel yang kamu buat akan muncul di sini.</p>
                </section>
            @else
                <ul class="divide-y divide-border-default overflow-hidden rounded-lg border border-border-default bg-bg-surface">
                    @foreach ($reservations as $reservation)
                        @php
                            $isHotel = $reservation->jenis_layanan === Reservation::LAYANAN_PET_HOTEL || $reservation->service?->category === 'pet-hotel';
                            $serviceTitle = $isHotel
                                ? 'Pet Hotel · '.max(1, (int) $reservation->jumlah_hari).' malam'
                                : 'Grooming · '.($reservation->service?->name ?? 'Paket grooming');
                            $scheduleLabel = $isHotel && $reservation->tanggal_checkout
                                ? $reservation->tanggal->locale('id')->translatedFormat('j M').' – '.$reservation->tanggal_checkout->locale('id')->translatedFormat('j M Y')
                                : $reservation->tanggal->locale('id')->translatedFormat('D, j M Y').($reservation->jam ? ' · '.str_replace(':', '.', substr((string) $reservation->jam, 0, 5)) : '');
                            $note = $statusNote($reservation);
                        @endphp
                        <li>
                            <a
                                href="{{ route('riwayat.show', $reservation) }}"
                                aria-label="Lihat detail reservasi #{{ $reservation->kode_booking ?? $reservation->id }}"
                                class="group relative flex flex-col gap-3 py-4 pl-5 pr-12 transition-colors hover:bg-bg-subtle/60 focus-visible:bg-bg-subtle focus-visible:outline-none sm:flex-row sm:items-center sm:gap-5"
                            >
                                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-yellow-100" aria-hidden="true">
                                    <img src="{{ asset('images/design-system/'.($isHotel ? 'house.svg' : 'paw-print.svg')) }}" alt="" class="size-5">
                                </span>

                                <span class="flex min-w-0 flex-1 flex-col">
                                    <span class="truncate text-dashboard-body-strong font-semibold text-text-primary">{{ $serviceTitle }}</span>
                                    <span class="truncate text-dashboard-label text-text-secondary">#{{ $reservation->kode_booking ?? $reservation->id }} &middot; {{ $reservation->nama_hewan }}</span>
                                </span>

                                <span class="text-dashboard-body text-text-primary sm:w-48 sm:shrink-0">{{ $scheduleLabel }}</span>

                                <span class="flex flex-col items-start gap-1 sm:w-52 sm:shrink-0 sm:items-end">
                                    <x-badge-status :status="$reservation->labelStatus()" />
                                    @if ($note)
                                        <span class="text-dashboard-label font-medium {{ $noteToneClass[$note['nada']] }}">{{ $note['teks'] }}</span>
                                    @endif
                                </span>

                                <svg data-row-chevron class="absolute right-5 top-1/2 size-4 -translate-y-1/2 text-text-tertiary transition-transform group-hover:translate-x-0.5 group-hover:text-text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" />
                                </svg>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($reservations->hasPages())
                    <nav aria-label="Halaman riwayat" class="flex items-center justify-between gap-4 text-dashboard-body">
                        <span class="text-text-secondary">Halaman {{ $reservations->currentPage() }} dari {{ $reservations->lastPage() }}</span>
                        <div class="flex gap-2">
                            @if ($reservations->previousPageUrl())
                                <x-button variant="ghost" size="sm" :href="$reservations->previousPageUrl()">Sebelumnya</x-button>
                            @endif
                            @if ($reservations->nextPageUrl())
                                <x-button variant="ghost" size="sm" :href="$reservations->nextPageUrl()">Berikutnya</x-button>
                            @endif
                        </div>
                    </nav>
                @endif
            @endif
        </main>
    </div>
</body>
</html>
