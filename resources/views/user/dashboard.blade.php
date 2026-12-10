@php
    $user = auth()->user();
    $firstName = $user ? explode(' ', trim($user->name))[0] : 'Pelanggan';

    // Data placeholder untuk bagian reservasi (akan otomatis terhubung saat modul reservasi siap)
    $pendingPayment = $pendingPayment ?? [
        'code' => '#0247',
        'service' => 'Pet Hotel',
        'pet_name' => 'Bruno',
        'deadline' => '6 Des 2026, 21.00',
    ];

    $upcomingReservation = $upcomingReservation ?? [
        'status' => 'Disetujui',
        'title' => 'Grooming · Paket Kucing',
        'pet_info' => 'Momo · Kucing · Persia',
        'date' => 'Kamis, 10 Des 2026',
        'time' => '11.00',
        'code' => '#0246',
        'remaining_payment' => 'Rp xx.xxx',
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Beranda — Hugo Petshop</title>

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
                    <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-pill bg-marketplace-shopee px-1 text-[10px] font-bold text-text-inverse">
                        {{ $unreadNotifications ?? 1 }}
                    </span>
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

                <a href="#">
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

            {{-- Banner Peringatan Pembayaran DP --}}
            @if ($pendingPayment)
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
                                1 reservasi menunggu pembayaran DP
                            </p>
                            <p class="mt-0.5 text-dashboard-label text-text-secondary">
                                {{ $pendingPayment['code'] }} &middot; {{ $pendingPayment['service'] }} &middot; {{ $pendingPayment['pet_name'] }} &mdash; bayar sebelum {{ $pendingPayment['deadline'] }}, lewat batas slot dilepas.
                            </p>
                        </div>
                    </div>

                    <a
                        href="#"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-pill bg-bg-inverse px-5 text-ui-button-sm font-semibold text-text-inverse transition hover:opacity-90"
                    >
                        Bayar DP
                    </a>
                </section>
            @endif

            {{-- Grid Utama: Reservasi Terdekat (Kiri) & Pintasan Layanan (Kanan) --}}
            <section class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-12">
                {{-- Kartu Gelap: Reservasi Terdekat --}}
                <article class="flex flex-col justify-between rounded-2xl bg-bg-inverse p-6 text-text-inverse lg:col-span-8">
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-inverse/60">
                                RESERVASI TERDEKAT
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-pill bg-emerald-100 px-3 py-1 text-ui-caption font-semibold text-emerald-800">
                                <span class="size-1.5 rounded-full bg-emerald-600"></span>
                                {{ $upcomingReservation['status'] }}
                            </span>
                        </div>

                        <h2 class="mt-4 font-display text-mobile-h3 font-bold text-text-inverse sm:text-desktop-h3">
                            {{ $upcomingReservation['title'] }}
                        </h2>
                        <p class="mt-1 text-dashboard-body text-text-inverse/70">
                            {{ $upcomingReservation['pet_info'] }}
                        </p>

                        <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-text-inverse/10 pt-5 sm:grid-cols-4">
                            <div>
                                <dt class="text-dashboard-label text-text-inverse/60">Tanggal</dt>
                                <dd class="mt-1 text-dashboard-body-strong font-semibold text-text-inverse">
                                    {{ $upcomingReservation['date'] }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-dashboard-label text-text-inverse/60">Jam</dt>
                                <dd class="mt-1 text-dashboard-body-strong font-semibold text-text-inverse">
                                    {{ $upcomingReservation['time'] }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-dashboard-label text-text-inverse/60">Kode</dt>
                                <dd class="mt-1 text-dashboard-body-strong font-semibold text-text-inverse">
                                    {{ $upcomingReservation['code'] }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-dashboard-label text-text-inverse/60">Sisa bayar di toko</dt>
                                <dd class="mt-1 text-dashboard-body-strong font-semibold text-text-inverse">
                                    {{ $upcomingReservation['remaining_payment'] }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-4">
                        <a href="#">
                            <x-button type="button" variant="primary" size="md">
                                Lihat detail
                            </x-button>
                        </a>
                        <p class="text-dashboard-label text-text-inverse/60">
                            Datang 10 menit sebelum jadwal ya.
                        </p>
                    </div>
                </article>

                {{-- Kolom Kanan: 3 Kartu Pintasan --}}
                <div class="flex flex-col justify-between gap-4 lg:col-span-4">
                    <a
                        href="#"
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
                        href="#"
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
                        href="#"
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
                                <p class="text-dashboard-label text-text-secondary">Coco &middot; Grooming &middot; 28 Nov 2026</p>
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
                            <div class="flex items-center gap-3.5 rounded-2xl border border-border-default bg-bg-surface p-3.5">
                                <div class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-bg-subtle font-display text-dashboard-body-strong font-bold text-text-secondary">
                                    @if (!empty($pet->photo))
                                        <img
                                            src="{{ asset($pet->photo) }}"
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