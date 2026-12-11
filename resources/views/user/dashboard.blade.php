@php
    use App\Models\Reservation;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;

    $user = auth()->user();
    $firstName = $user ? explode(' ', trim($user->name))[0] : 'Pelanggan';

    $pendingPayments = $pendingPayments ?? collect();
    $firstPending = $pendingPayments->first();

    $createReservationUrl = Route::has('grooming.create')
        ? route('grooming.create')
        : url('/#layanan');

    $petHotelUrl = Route::has('pet-hotel.create')
        ? route('pet-hotel.create')
        : url('/#layanan');

    $reservationListUrl = Route::has('reservasi.index')
        ? route('reservasi.index')
        : '#';
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Beranda &mdash; Hugo Petshop</title>
    <x-favicon />

    {{-- Google Fonts (Outfit) & Fontshare (Cabinet Grotesk) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@500,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg-page font-sans text-text-primary antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Sidebar Pelanggan --}}
        <x-sidebar-user active-item="Beranda" />

        {{-- Konten Utama --}}
        <div class="flex-1 px-6 py-6 sm:px-8 lg:px-10 lg:py-8">
            {{-- Top Bar Tanggal & Notifikasi --}}
            <div class="flex items-center justify-between">
                <div class="inline-flex items-center gap-2 text-ui-label font-medium text-text-secondary">
                    <svg class="h-4 w-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="2.5" />
                        <path d="M16 2v4M8 2v4M3 10h18" />
                    </svg>
                    <span>{{ $currentDate ?? now()->locale('id')->translatedFormat('l, j F Y') }}</span>
                </div>

                <button
                    type="button"
                    class="relative flex h-10 w-10 items-center justify-center rounded-pill border border-border-default bg-bg-surface text-text-primary transition hover:bg-bg-subtle"
                    aria-label="Notifikasi"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5" />
                        <path d="M9.5 17a2.5 2.5 0 0 0 5 0" />
                    </svg>
                    @if (($unreadNotifications ?? 0) > 0)
                        <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-pill bg-marketplace-shopee px-1 text-[10px] font-bold text-text-inverse">
                            {{ $unreadNotifications }}
                        </span>
                    @endif
                </button>
            </div>

            {{-- Header Sapaan --}}
            <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="font-display text-dashboard-page-title font-bold tracking-dashboard-page-title text-text-primary">
                        Halo, {{ $firstName }}
                    </h1>
                    <p class="mt-1 text-dashboard-body text-text-secondary">
                        Ringkasan reservasi dan anabul kamu.
                    </p>
                </div>

                <a href="{{ $createReservationUrl }}">
                    <x-button
                        type="button"
                        variant="primary"
                        content-class="inline-flex items-center justify-center gap-2"
                    >
                        <span>Buat reservasi</span>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                    </x-button>
                </a>
            </header>

            {{-- Banner Peringatan Pembayaran DP (Muncul otomatis jika ada status menunggu_pembayaran) --}}
            @if ($firstPending)
                @php
                    $pendingCode = $firstPending->kode_booking ?: ('#' . str_pad((string) $firstPending->id, 4, '0', STR_PAD_LEFT));
                    $pendingService = $firstPending->jenis_layanan === Reservation::LAYANAN_PET_HOTEL
                        ? 'Pet Hotel'
                        : ($firstPending->service?->name ?? 'Grooming');
                    $pendingPetName = $firstPending->nama_hewan ?: ($firstPending->pet?->name ?? 'Anabul');
                    $pendingDeadline = $firstPending->batas_bayar_at
                        ? $firstPending->batas_bayar_at->locale('id')->translatedFormat('j M Y, H.i')
                        : 'batas waktu yang ditentukan';
                    $pendingDetailUrl = Route::has('reservasi.show')
                        ? route('reservasi.show', $firstPending->id)
                        : $reservationListUrl;
                @endphp

                <section class="mt-6 flex flex-col justify-between gap-4 rounded-2xl border border-action-primary/40 bg-brand-yellow-100 px-5 py-4 sm:flex-row sm:items-center">
                    <div class="flex items-start gap-3.5 sm:items-center">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-action-primary/20 text-text-accent">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-dashboard-body-strong font-semibold text-text-primary">
                                {{ $pendingPayments->count() }} reservasi menunggu pembayaran DP
                            </p>
                            <p class="mt-0.5 text-dashboard-label text-text-secondary">
                                {{ $pendingCode }} &middot; {{ $pendingService }} &middot; {{ $pendingPetName }} &mdash; bayar sebelum {{ $pendingDeadline }}, lewat batas slot dilepas.
                            </p>
                        </div>
                    </div>

                    <a
                        href="{{ $pendingDetailUrl }}"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-pill bg-bg-inverse px-5 text-ui-button-sm font-semibold text-text-inverse transition hover:opacity-90"
                    >
                        Bayar DP
                    </a>
                </section>
            @endif

            {{-- Grid Utama: Reservasi Terdekat (Kiri) & Pintasan Layanan (Kanan) --}}
            <section class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-12">
                {{-- Kartu Gelap: Reservasi Terdekat atau Empty State --}}
                @if ($upcomingReservation)
                    @php
                        $isPetHotel = $upcomingReservation->jenis_layanan === Reservation::LAYANAN_PET_HOTEL;
                        $categoryLabel = $isPetHotel ? 'Pet Hotel' : 'Grooming';
                        $serviceName = $upcomingReservation->service?->name;
                        $cardTitle = $serviceName && Str::lower($serviceName) !== Str::lower($categoryLabel)
                            ? "{$categoryLabel} · {$serviceName}"
                            : ($serviceName ?: $categoryLabel);

                        $petName = $upcomingReservation->nama_hewan ?: $upcomingReservation->pet?->name;
                        $petSpecies = $upcomingReservation->jenis_hewan ?: $upcomingReservation->pet?->species;
                        $petBreed = $upcomingReservation->ras ?: $upcomingReservation->pet?->breed;
                        $petSummary = collect([$petName, $petSpecies, $petBreed])->filter()->implode(' · ');

                        if ($isPetHotel && $upcomingReservation->tanggal && $upcomingReservation->tanggal_checkout) {
                            $dateText = $upcomingReservation->tanggal->locale('id')->translatedFormat('j M')
                                . ' - '
                                . $upcomingReservation->tanggal_checkout->locale('id')->translatedFormat('j M Y');
                            $timeLabel = 'Durasi';
                            $timeText = ($upcomingReservation->jumlah_hari ?? 1) . ' hari';
                        } else {
                            $dateText = $upcomingReservation->tanggal?->locale('id')->translatedFormat('l, j M Y') ?? '-';
                            $timeLabel = 'Jam';
                            $timeText = $upcomingReservation->jam
                                ? Str::of($upcomingReservation->jam)->substr(0, 5)->replace(':', '.')
                                : '-';
                        }

                        $bookingCode = $upcomingReservation->kode_booking
                            ?: ('#' . str_pad((string) $upcomingReservation->id, 4, '0', STR_PAD_LEFT));

                        $remainingText = ($upcomingReservation->is_lunas || (int) $upcomingReservation->sisa_bayar === 0)
                            ? 'Lunas (Rp 0)'
                            : 'Rp ' . number_format((int) $upcomingReservation->sisa_bayar, 0, ',', '.');

                        $badgeClasses = match ($upcomingReservation->status) {
                            Reservation::DISETUJUI => 'bg-emerald-100 text-emerald-800',
                            default => 'bg-brand-yellow-100 text-text-accent',
                        };

                        $dotClasses = match ($upcomingReservation->status) {
                            Reservation::DISETUJUI => 'bg-emerald-600',
                            default => 'bg-action-primary',
                        };

                        $upcomingDetailUrl = Route::has('reservasi.show')
                            ? route('reservasi.show', $upcomingReservation->id)
                            : $reservationListUrl;
                    @endphp

                    <article class="flex flex-col justify-between rounded-2xl bg-bg-inverse p-6 text-text-inverse lg:col-span-8">
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-inverse/60">
                                    RESERVASI TERDEKAT
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-pill px-3 py-1 text-ui-caption font-semibold {{ $badgeClasses }}">
                                    <span class="size-1.5 rounded-full {{ $dotClasses }}"></span>
                                    {{ $upcomingReservation->labelStatus() }}
                                </span>
                            </div>

                            <h2 class="mt-4 font-display text-mobile-h3 font-bold text-text-inverse sm:text-desktop-h3">
                                {{ $cardTitle }}
                            </h2>
                            @if ($petSummary !== '')
                                <p class="mt-1 text-dashboard-body text-text-inverse/70">
                                    {{ $petSummary }}
                                </p>
                            @endif

                            <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-text-inverse/10 pt-5 sm:grid-cols-4">
                                <div>
                                    <dt class="text-dashboard-label text-text-inverse/60">Tanggal</dt>
                                    <dd class="mt-1 text-dashboard-body-strong font-semibold text-text-inverse">
                                        {{ $dateText }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-dashboard-label text-text-inverse/60">{{ $timeLabel }}</dt>
                                    <dd class="mt-1 text-dashboard-body-strong font-semibold text-text-inverse">
                                        {{ $timeText }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-dashboard-label text-text-inverse/60">Kode</dt>
                                    <dd class="mt-1 text-dashboard-body-strong font-semibold text-text-inverse">
                                        {{ $bookingCode }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-dashboard-label text-text-inverse/60">Sisa bayar di toko</dt>
                                    <dd class="mt-1 text-dashboard-body-strong font-semibold text-text-inverse">
                                        {{ $remainingText }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-4">
                            <a href="{{ $upcomingDetailUrl }}">
                                <x-button type="button" variant="primary" size="md">
                                    Lihat detail
                                </x-button>
                            </a>
                            <p class="text-dashboard-label text-text-inverse/60">
                                {{ $upcomingReservation->status === Reservation::MENUNGGU_PEMBAYARAN
                                    ? 'Segera selesaikan pembayaran DP sebelum batas waktu berakhir.'
                                    : 'Datang 10 menit sebelum jadwal ya.' }}
                            </p>
                        </div>
                    </article>
                @else
                    {{-- Empty State jika user belum memiliki reservasi aktif --}}
                    <article class="flex flex-col justify-between rounded-2xl border border-dashed border-border-default bg-bg-surface p-6 sm:p-8 lg:col-span-8">
                        <div>
                            <span class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                RESERVASI TERDEKAT
                            </span>
                            <h2 class="mt-3 font-display text-mobile-h3 font-bold text-text-primary sm:text-desktop-h3">
                                Belum ada reservasi aktif
                            </h2>
                            <p class="mt-1.5 max-w-lg text-dashboard-body text-text-secondary">
                                Kamu belum memiliki jadwal perawatan atau penitipan anabul yang sedang berjalan. Yuk buat reservasi pertama untuk anabul kesayanganmu!
                            </p>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <a href="{{ $createReservationUrl }}">
                                <x-button
                                    type="button"
                                    variant="primary"
                                    size="md"
                                    content-class="inline-flex items-center justify-center gap-2"
                                >
                                    <span>Buat reservasi sekarang</span>
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path d="M5 12h14M13 6l6 6-6 6" />
                                    </svg>
                                </x-button>
                            </a>
                        </div>
                    </article>
                @endif

                {{-- Kolom Kanan: 3 Kartu Pintasan --}}
                <div class="flex flex-col justify-between gap-4 lg:col-span-4">
                    <a
                        href="{{ $createReservationUrl }}"
                        class="flex items-center justify-between gap-4 rounded-2xl border border-border-default bg-bg-surface p-5 transition hover:border-border-strong"
                    >
                        <div class="flex items-center gap-3.5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-yellow-100 text-text-accent">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <circle cx="6" cy="6" r="3" />
                                    <circle cx="6" cy="18" r="3" />
                                    <path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-display text-dashboard-body-strong font-bold text-text-primary">Grooming</h3>
                                <p class="text-dashboard-label text-text-secondary">Pilih paket, tanggal &amp; jam</p>
                            </div>
                        </div>
                        <svg class="h-4 w-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                    </a>

                    <a
                        href="{{ $petHotelUrl }}"
                        class="flex items-center justify-between gap-4 rounded-2xl border border-border-default bg-bg-surface p-5 transition hover:border-border-strong"
                    >
                        <div class="flex items-center gap-3.5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-yellow-100 text-text-accent">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M3 10.5 12 3l9 7.5" />
                                    <path d="M5 9.5V20h14V9.5" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-display text-dashboard-body-strong font-bold text-text-primary">Pet Hotel</h3>
                                <p class="text-dashboard-label text-text-secondary">Pilih tanggal check-in &amp; check-out</p>
                            </div>
                        </div>
                        <svg class="h-4 w-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                    </a>

                    <a
                        href="{{ Route::has('health-report.index') ? route('health-report.index') : '#' }}"
                        class="flex items-center justify-between gap-4 rounded-2xl border border-border-default bg-bg-surface p-5 transition hover:border-border-strong"
                    >
                        <div class="flex items-center gap-3.5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-yellow-100 text-text-accent">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="4" y="3" width="16" height="18" rx="2" />
                                    <path d="M8 7h8M8 11h8M8 15h5" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-display text-dashboard-body-strong font-bold text-text-primary">Health Report terbaru</h3>
                                <p class="text-dashboard-label text-text-secondary">
                                    {{ $latestHealthReportSummary ?? 'Belum ada rapor perawatan' }}
                                </p>
                            </div>
                        </div>
                        <svg class="h-4 w-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                    </a>
                </div>
            </section>

            {{-- Bagian Bawah: Daftar Anabul Kamu (Langsung terhubung ke database) --}}
            <section class="mt-6 rounded-2xl border border-border-default bg-bg-surface p-6">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-display text-dashboard-section-title font-bold text-text-primary">
                        Anabul kamu
                    </h2>
                    <a
                        href="{{ route('anabul.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-pill border border-border-strong bg-bg-surface px-4 py-2 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                    >
                        <span>Kelola</span>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                    </a>
                </div>

                @if ($pets->isEmpty())
                    <div class="mt-4 flex flex-col items-start justify-between gap-3 rounded-xl border border-dashed border-border-default bg-bg-subtle/50 p-4 sm:flex-row sm:items-center">
                        <p class="text-dashboard-body text-text-secondary">
                            Belum ada data anabul terdaftar di akunmu.
                        </p>
                        <a
                            href="{{ route('anabul.index') }}"
                            class="text-ui-button-sm font-semibold text-text-primary underline hover:text-text-accent"
                        >
                            + Tambah anabul sekarang
                        </a>
                    </div>
                @else
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($pets as $pet)
                            @php
                                $petPhoto = $pet->photo_path ?? $pet->photo ?? null;
                                $petPhotoUrl = $petPhoto
                                    ? (Str::startsWith($petPhoto, ['http://', 'https://', 'images/', 'storage/'])
                                        ? asset($petPhoto)
                                        : asset('storage/' . ltrim($petPhoto, '/')))
                                    : null;
                            @endphp
                            <div class="flex items-center gap-3.5 rounded-2xl border border-border-default bg-bg-surface p-3.5">
                                <div class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-bg-subtle font-display text-dashboard-body-strong font-bold text-text-secondary">
                                    @if ($petPhotoUrl)
                                        <img
                                            src="{{ $petPhotoUrl }}"
                                            alt="{{ $pet->name }}"
                                            class="h-full w-full object-cover"
                                        >
                                    @else
                                        {{ strtoupper(mb_substr($pet->name, 0, 1)) }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate font-display text-dashboard-body-strong font-bold text-text-primary">
                                        {{ $pet->name }}
                                    </p>
                                    <p class="truncate text-dashboard-label text-text-secondary">
                                        {{ $pet->species }} &middot; {{ $pet->breed }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</body>
</html>