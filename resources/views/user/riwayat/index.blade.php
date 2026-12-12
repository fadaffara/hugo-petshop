@use('App\Models\Reservation')
@php
    $pillClass = 'inline-flex shrink-0 items-center rounded-pill px-4 py-2 text-ui-label font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700';
    $clock = fn (?string $time) => $time ? str_replace(':', '.', substr($time, 0, 5)) : null;

    /**
     * Keterangan kecil di bawah badge status. Disetujui sengaja tanpa keterangan.
     *
     * @return array{teks: string, nada: string}|null
     */
    $statusNote = function (Reservation $reservation): ?array {
        $deadline = $reservation->batas_bayar_at;

        return match ($reservation->status) {
            Reservation::MENUNGGU_PEMBAYARAN => match (true) {
                $deadline !== null && $deadline->isPast() => ['teks' => 'Batas bayar lewat', 'nada' => 'danger'],
                $reservation->ditolak_at !== null => ['teks' => 'Bukti ditolak · upload ulang', 'nada' => 'danger'],
                $deadline !== null => ['teks' => 'Bayar sebelum '.$deadline->locale('id')->translatedFormat($deadline->isToday() ? 'H.i' : 'j M, H.i'), 'nada' => 'muted'],
                default => ['teks' => 'Segera bayar DP', 'nada' => 'muted'],
            },
            Reservation::MENUNGGU_VERIFIKASI => ['teks' => 'Bukti sedang dicek admin', 'nada' => 'muted'],
            Reservation::SELESAI => ['teks' => $reservation->healthReport ? 'Health Report tersedia' : 'Health Report disiapkan', 'nada' => 'muted'],
            Reservation::DIBATALKAN => ['teks' => 'Dibatalkan'.($reservation->dibatalkan_oleh ? ' oleh '.$reservation->dibatalkan_oleh : ''), 'nada' => 'danger'],
            default => null,
        };
    };
    $hotelCategory = [
        'kucing' => 'Kucing',
        'small' => 'Anjing kecil',
        'medium' => 'Anjing sedang',
        'large' => 'Anjing besar',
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

            <header>
                <h1 class="font-display text-dashboard-page-title font-bold tracking-dashboard-page-title text-text-primary">Riwayat reservasi</h1>
                <p class="mt-1 text-dashboard-body text-text-secondary">Klik reservasi untuk lihat status, pembayaran &amp; Health Report.</p>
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
                            $pillClass,
                            'bg-[#1C1917] text-white' => $isActiveFilter,
                            'bg-white border border-stone-200 text-stone-700 hover:border-stone-400' => ! $isActiveFilter,
                        ])
                    >{{ $filter['label'] }} &middot; {{ $counts[$filterKey] }}</a>
                @endforeach
            </nav>

            @if ($reservations->isEmpty())
                <section class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-stone-200 bg-white px-6 py-14 text-center">
                    <span class="inline-flex size-12 items-center justify-center rounded-xl bg-[#FEF3C7]" aria-hidden="true">
                        <img src="{{ asset('images/design-system/paw-print.svg') }}" alt="" class="size-6">
                    </span>
                    <p class="text-dashboard-body-strong font-semibold text-text-primary">
                        {{ $status === 'semua' ? 'Belum ada reservasi' : 'Tidak ada reservasi '.mb_strtolower($filters[$status]['label']) }}
                    </p>
                    <p class="max-w-sm text-dashboard-body text-text-secondary">Reservasi grooming dan Pet Hotel yang kamu buat akan muncul di sini.</p>
                </section>
            @else
                <ul class="space-y-3">
                    @foreach ($reservations as $reservation)
                        @php
                            $isHotel = $reservation->jenis_layanan === Reservation::LAYANAN_PET_HOTEL || $reservation->service?->category === 'pet-hotel';
                            $serviceTitle = $isHotel
                                ? 'Pet Hotel · '.($hotelCategory[$reservation->ukuran] ?? $reservation->service?->name ?? 'Kamar')
                                : 'Grooming · '.($reservation->service?->name ?? 'Paket grooming');
                            $checkIn = $reservation->tanggal->locale('id');
                            $checkOut = $reservation->tanggal_checkout?->locale('id');
                            $dateLabel = match (true) {
                                $isHotel && $checkOut !== null => $checkIn->translatedFormat($checkIn->isSameMonth($checkOut) ? 'j' : ($checkIn->isSameYear($checkOut) ? 'j M' : 'j M Y')).' – '.$checkOut->translatedFormat('j M Y'),
                                $isHotel => $checkIn->translatedFormat('j M Y'),
                                default => $checkIn->translatedFormat('D, j M Y'),
                            };
                            $timeLabel = $isHotel
                                ? ($clock($reservation->jam) ? 'Check-in '.$clock($reservation->jam) : null)
                                : $clock($reservation->jam);
                            $note = $statusNote($reservation);
                            $code = $reservation->kode_booking ?? $reservation->id;
                        @endphp
                        <li>
                            <a
                                href="{{ route('riwayat.show', $reservation) }}"
                                aria-label="Lihat detail reservasi #{{ $code }}"
                                class="block bg-white rounded-2xl border border-stone-200 px-5 py-4 hover:border-stone-400 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700"
                            >
                                <span class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-5">
                                    {{-- Kiri: ikon layanan, judul, kode & anabul --}}
                                    <span class="flex min-w-0 flex-1 items-center gap-3.5">
                                        <span class="w-11 h-11 rounded-xl bg-[#FEF3C7] text-[#1C1917] flex items-center justify-center shrink-0" aria-hidden="true">
                                            @if ($isHotel)
                                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M3 10.5 12 3l9 7.5" />
                                                    <path d="M5 9v11a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9" />
                                                </svg>
                                            @else
                                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="6" cy="6" r="3" />
                                                    <circle cx="6" cy="18" r="3" />
                                                    <path d="M20 4 8.12 15.88" />
                                                    <path d="M14.47 14.48 20 20" />
                                                    <path d="M8.12 8.12 12 12" />
                                                </svg>
                                            @endif
                                        </span>
                                        <span class="flex min-w-0 flex-col">
                                            <span class="truncate text-dashboard-body-strong font-bold text-text-primary">{{ $serviceTitle }}</span>
                                            <span class="truncate text-dashboard-label text-stone-500">#{{ $code }} &middot; {{ $reservation->nama_hewan ?? $reservation->pet?->name }}</span>
                                        </span>
                                    </span>

                                    {{-- Tengah: tanggal & jam --}}
                                    <span class="flex flex-col sm:w-44 sm:shrink-0">
                                        <span class="text-dashboard-body font-bold text-text-primary">{{ $dateLabel }}</span>
                                        @if ($timeLabel)
                                            <span class="text-dashboard-label text-stone-500">{{ $timeLabel }}</span>
                                        @endif
                                    </span>

                                    {{-- Kanan: badge, keterangan, panah --}}
                                    <span class="flex items-center gap-4 sm:w-60 sm:shrink-0 sm:justify-end">
                                        <span class="flex flex-1 flex-col items-start gap-1 sm:items-end">
                                            <x-badge-status :status="$reservation->labelStatus()" />
                                            @if ($note)
                                                <span @class([
                                                    'text-dashboard-label font-medium',
                                                    'text-[#991B1B]' => $note['nada'] === 'danger',
                                                    'text-stone-500' => $note['nada'] === 'muted',
                                                ])>{{ $note['teks'] }}</span>
                                            @endif
                                        </span>
                                        <svg data-row-chevron class="w-4 h-4 shrink-0 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m9 18 6-6-6-6" />
                                        </svg>
                                    </span>
                                </span>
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
