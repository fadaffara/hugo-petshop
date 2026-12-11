@php
    $rupiah = fn (?int $amount) => 'Rp '.number_format((int) $amount, 0, ',', '.');
    $hourLabel = fn (?string $time) => $time ? str_replace(':', '.', substr($time, 0, 5)) : null;
    $isPetHotel = fn (\App\Models\Reservation $reservation) => $reservation->jenis_layanan === \App\Models\Reservation::LAYANAN_PET_HOTEL
        || $reservation->service?->category === 'pet-hotel';

    $panelClass = 'flex flex-col rounded-lg border border-border-default bg-bg-surface';
    $panelHeaderClass = 'flex items-center justify-between gap-3 border-b border-border-default px-5 py-4';
    $hasFollowUps = $pendingVerifications->isNotEmpty() || $pendingPayments->isNotEmpty() || $completedTodayCount > 0;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Beranda | Hugo Petshop</title>
        <x-favicon />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css'])
        @endif
    </head>
    <body class="min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased">
        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Beranda" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar :date="$today->locale('id')->translatedFormat('l, j F Y')" :show-count="false" />

                <header class="flex flex-col gap-1">
                    <h1 class="text-dashboard-page-title font-semibold text-text-primary">Beranda</h1>
                    <p class="text-dashboard-body text-text-secondary">Ringkasan reservasi dan pekerjaan hari ini.</p>
                </header>

                {{-- Kartu ringkasan --}}
                <section aria-label="Ringkasan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-stat-card class="w-full!" :highlighted="true" label="Bukti DP perlu dicek" :value="(string) $pendingVerificationCount">
                        <x-slot:icon>
                            <img src="{{ asset('images/design-system/clipboard-text.svg') }}" alt="" class="size-5">
                        </x-slot:icon>
                    </x-stat-card>

                    <x-stat-card class="w-full!" label="Reservasi hari ini" :value="(string) $todaySchedule->count()">
                        <x-slot:icon>
                            <img src="{{ asset('images/design-system/calendar.svg') }}" alt="" class="size-5">
                        </x-slot:icon>
                    </x-stat-card>

                    <x-stat-card class="w-full!" label="Menunggu pembayaran" :value="(string) $pendingPaymentCount">
                        <x-slot:icon>
                            <img src="{{ asset('images/design-system/clock.svg') }}" alt="" class="size-5">
                        </x-slot:icon>
                    </x-stat-card>

                    <x-stat-card
                        class="w-full!"
                        :label="$groomingQuota['tutup'] ? 'Sisa kuota hari ini · tutup' : 'Sisa kuota hari ini'"
                        :value="$groomingQuota['sisa'].'/'.$groomingQuota['kapasitas']"
                    >
                        <x-slot:icon>
                            <img src="{{ asset('images/design-system/calendar-dots.svg') }}" alt="" class="size-5">
                        </x-slot:icon>
                    </x-stat-card>
                </section>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    {{-- Jadwal hari ini --}}
                    <section aria-labelledby="jadwal-hari-ini" class="{{ $panelClass }}">
                        <div class="{{ $panelHeaderClass }}">
                            <h2 id="jadwal-hari-ini" class="text-dashboard-section-title font-semibold text-text-primary">Jadwal hari ini</h2>
                            <a
                                href="{{ route('admin.jadwal.index') }}"
                                class="text-dashboard-label font-semibold text-text-secondary transition-colors hover:text-text-primary"
                            >
                                Lihat jadwal <span aria-hidden="true">&rsaquo;</span>
                            </a>
                        </div>

                        @if ($todaySchedule->isEmpty())
                            <div class="flex flex-col items-center gap-3 px-5 py-14 text-center">
                                <span class="inline-flex size-12 items-center justify-center rounded-full bg-bg-muted" aria-hidden="true">
                                    <img src="{{ asset('images/design-system/paw-print.svg') }}" alt="" class="size-6">
                                </span>
                                <p class="text-dashboard-body-strong font-semibold text-text-primary">Belum ada jadwal hari ini</p>
                                <p class="max-w-xs text-dashboard-body text-text-secondary">Reservasi grooming dan Pet Hotel untuk hari ini akan muncul di sini.</p>
                            </div>
                        @else
                            <ul class="divide-y divide-border-default">
                                @foreach ($todaySchedule as $reservation)
                                    @php
                                        $isHotel = $isPetHotel($reservation);
                                        $photoPath = $reservation->pet?->photo_path;
                                        $serviceLabel = $isHotel
                                            ? 'Pet Hotel · '.max(1, (int) $reservation->jumlah_hari).' malam'
                                            : ($reservation->service?->name ?? 'Grooming');
                                    @endphp
                                    <li class="flex items-center gap-4 px-5 py-4">
                                        <span @class([
                                            'w-16 shrink-0 text-dashboard-body-strong font-semibold',
                                            'text-text-accent' => $isHotel,
                                            'text-text-primary' => ! $isHotel,
                                        ])>
                                            {{ $isHotel ? 'Pet Hotel' : ($hourLabel($reservation->jam) ?? '—') }}
                                        </span>

                                        @if ($photoPath)
                                            <img src="{{ asset($photoPath) }}" alt="" class="size-10 shrink-0 rounded-full object-cover">
                                        @else
                                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-yellow-100 text-dashboard-body-strong font-semibold text-text-accent" aria-hidden="true">
                                                {{ mb_strtoupper(mb_substr((string) $reservation->nama_hewan, 0, 1)) }}
                                            </span>
                                        @endif

                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-dashboard-body-strong font-semibold text-text-primary">
                                                {{ $reservation->nama_hewan }} &middot; {{ ucfirst((string) $reservation->jenis_hewan) }}
                                            </p>
                                            <p class="truncate text-dashboard-label text-text-secondary">
                                                {{ $serviceLabel }} &middot; {{ $reservation->nama_pemilik }}
                                            </p>
                                        </div>

                                        <x-badge-status class="shrink-0" :status="$reservation->labelStatus()" />
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    {{-- Perlu dicek --}}
                    <section aria-labelledby="perlu-dicek" class="{{ $panelClass }}">
                        <div class="{{ $panelHeaderClass }}">
                            <h2 id="perlu-dicek" class="text-dashboard-section-title font-semibold text-text-primary">Perlu dicek</h2>
                            <a
                                href="{{ route('admin.reservasi.index') }}"
                                class="text-dashboard-label font-semibold text-text-secondary transition-colors hover:text-text-primary"
                            >
                                Semua reservasi <span aria-hidden="true">&rsaquo;</span>
                            </a>
                        </div>

                        @if (! $hasFollowUps)
                            <div class="flex flex-col items-center gap-3 px-5 py-14 text-center">
                                <span class="inline-flex size-12 items-center justify-center rounded-full bg-status-approved-bg text-dashboard-section-title font-semibold text-status-approved-fg" aria-hidden="true">&check;</span>
                                <p class="text-dashboard-body-strong font-semibold text-text-primary">Semua beres</p>
                                <p class="max-w-xs text-dashboard-body text-text-secondary">Tidak ada bukti DP, pembayaran, atau health report yang menunggu.</p>
                            </div>
                        @else
                            <ul class="divide-y divide-border-default">
                                @foreach ($pendingVerifications as $reservation)
                                    <li class="flex items-center gap-4 px-5 py-4">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-dashboard-body-strong font-semibold text-text-primary">
                                                Bukti DP &middot; #{{ $reservation->kode_booking ?? $reservation->id }} {{ $reservation->nama_hewan }}
                                            </p>
                                            <p class="text-dashboard-label text-text-secondary">DP {{ $rupiah($reservation->nominal_dp) }}</p>
                                        </div>
                                        <x-button
                                            variant="secondary"
                                            size="sm"
                                            class="shrink-0"
                                            :href="route('admin.reservasi.index', ['detail' => $reservation->id])"
                                        >
                                            Verifikasi
                                        </x-button>
                                    </li>
                                @endforeach

                                @foreach ($pendingPayments as $reservation)
                                    @php
                                        $deadline = $reservation->batas_bayar_at;
                                        $deadlineLabel = match (true) {
                                            $deadline === null => 'Belum ada batas waktu bayar',
                                            $deadline->isToday() => 'Batas bayar '.$deadline->format('H.i'),
                                            default => 'Batas bayar '.$deadline->locale('id')->translatedFormat('j M, H.i'),
                                        };
                                    @endphp
                                    <li class="flex items-center gap-4 px-5 py-4">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-dashboard-body-strong font-semibold text-text-primary">
                                                #{{ $reservation->kode_booking ?? $reservation->id }} belum bayar
                                            </p>
                                            <p class="text-dashboard-label text-text-secondary">{{ $deadlineLabel }}</p>
                                        </div>
                                        <x-badge-status class="shrink-0" status="Menunggu Pembayaran" />
                                    </li>
                                @endforeach

                                @if ($completedTodayCount > 0)
                                    <li class="flex items-center gap-4 px-5 py-4">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-dashboard-body-strong font-semibold text-text-primary">Health Report belum diisi</p>
                                            <p class="text-dashboard-label text-text-secondary">{{ $completedTodayCount }} reservasi selesai hari ini</p>
                                        </div>
                                        <x-button variant="ghost" size="sm" class="shrink-0" :href="$healthReportUrl">
                                            Isi report
                                        </x-button>
                                    </li>
                                @endif
                            </ul>

                            @if ($pendingVerificationCount + $pendingPaymentCount > $pendingVerifications->count() + $pendingPayments->count())
                                <p class="border-t border-border-default px-5 py-3 text-dashboard-label text-text-tertiary">
                                    Menampilkan sebagian. Buka <a href="{{ route('admin.reservasi.index') }}" class="font-semibold text-text-primary underline underline-offset-2">Reservasi</a> untuk daftar lengkap.
                                </p>
                            @endif
                        @endif
                    </section>
                </div>
            </main>
        </div>
    </body>
</html>
