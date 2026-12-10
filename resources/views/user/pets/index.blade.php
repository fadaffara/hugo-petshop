<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Anabul Saya' }} — Hugo Petshop</title>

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
        <x-sidebar-user active-item="Anabul Saya" name="Rina Ipsum" />

        {{-- Konten Utama --}}
        <div class="flex-1 px-6 py-6 sm:px-8 lg:px-10 lg:py-8">
            {{-- Top Bar Tanggal & Notifikasi --}}
            <div class="flex items-center justify-between">
                <div class="inline-flex items-center gap-2 text-ui-label font-medium text-text-secondary">
                    <svg class="h-4 w-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="2.5" />
                        <path d="M16 2v4M8 2v4M3 10h18" />
                    </svg>
                    <span>{{ $currentDate ?? 'Sabtu, 5 Desember 2026' }}</span>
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

            {{-- Header Halaman --}}
            <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="font-display text-dashboard-page-title font-bold tracking-dashboard-page-title text-text-primary">
                        Anabul Saya
                    </h1>
                    <p class="mt-1 text-dashboard-body text-text-secondary">
                        Data ini dipakai otomatis setiap kamu buat reservasi.
                    </p>
                </div>

                <x-button
                    type="button"
                    variant="primary"
                    onclick="openCreatePetModal()"
                    content-class="inline-flex items-center justify-center gap-2"
                >
                    <span>Tambah anabul</span>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                </x-button>
            </header>

            @if (session('status'))
                <div class="mt-5 rounded-xl border border-border-default bg-bg-surface px-4 py-3 text-ui-label text-text-primary">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Grid Daftar Kartu Anabul --}}
            <section class="mt-6 grid grid-cols-1 items-start gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($pets as $pet)
                    <article class="rounded-2xl border border-border-default bg-bg-surface p-5">
                        {{-- Foto / Placeholder Hewan --}}
                        <div class="h-36 w-full overflow-hidden rounded-xl bg-bg-muted">
                            @if (!empty($pet['photo']))
                                <img
                                    src="{{ asset($pet['photo']) }}"
                                    alt="{{ $pet['name'] }}"
                                    class="h-full w-full object-cover"
                                >
                            @endif
                        </div>

                        {{-- Nama & Jenis Hewan --}}
                        <div class="mt-4">
                            <h2 class="font-display text-dashboard-section-title font-bold text-text-primary">
                                {{ $pet['name'] }}
                            </h2>
                            <p class="text-dashboard-label text-text-secondary">
                                {{ $pet['species'] }} &middot; {{ $pet['gender'] }}
                            </p>
                        </div>

                        {{-- Detail Spesifikasi Hewan --}}
                        <dl class="mt-4 space-y-2.5">
                            <div>
                                <dt class="text-dashboard-label text-text-tertiary">Ras / breed</dt>
                                <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $pet['breed'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-dashboard-label text-text-tertiary">Umur</dt>
                                <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $pet['age'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-dashboard-label text-text-tertiary">Berat</dt>
                                <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $pet['weight'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-dashboard-label text-text-tertiary">Ukuran Pet Hotel</dt>
                                <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $pet['hotel_size'] }}</dd>
                            </div>
                        </dl>

                        {{-- Kotak Catatan Pemilik --}}
                        <div class="mt-4 rounded-xl bg-bg-subtle p-3.5">
                            <p class="text-dashboard-label text-text-tertiary">Catatan pemilik</p>
                            <p class="mt-1 text-dashboard-body leading-snug {{ $pet['notes'] ? 'text-text-primary' : 'text-text-tertiary' }}">
                                {{ $pet['notes'] ?? 'Belum ada catatan' }}
                            </p>
                        </div>

                        {{-- Badge Statistik Reservasi & Healthy Report --}}
                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <span class="rounded-pill bg-bg-subtle px-3 py-1 text-ui-caption font-medium text-text-secondary">
                                {{ $pet['reservations_count'] }} reservasi
                            </span>
                            <span class="rounded-pill bg-bg-subtle px-3 py-1 text-ui-caption font-medium text-text-secondary">
                                {{ $pet['reports_count'] }} Healthy Report
                            </span>
                        </div>

                        {{-- Tombol Aksi Bawah Kartu --}}
                        <div class="mt-5 space-y-2.5">
                            <a href="#" class="block">
                                <x-button
                                    variant="primary"
                                    class="w-full justify-center"
                                    content-class="inline-flex items-center justify-center gap-2 whitespace-nowrap"
                                >
                                    <span>Buat reservasi untuk {{ $pet['name'] }}</span>
                                    <img
                                        src="{{ asset('images/design-system/calendar-plus.svg') }}"
                                        alt=""
                                        class="h-4 w-4 shrink-0"
                                    >
                                </x-button>
                            </a>

                            <div class="grid grid-cols-2 gap-2.5">
                                <button
                                    type="button"
                                    onclick='openEditPetModal(@json($pet))'
                                    class="inline-flex h-10 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                                >
                                    Edit
                                </button>

                                <form method="POST" action="{{ route('pets.destroy', $pet['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex h-10 w-full items-center justify-center rounded-pill border border-status-cancelled-fg/60 bg-bg-surface px-4 text-ui-button-sm font-semibold text-status-cancelled-fg transition hover:bg-status-cancelled-bg/50"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach

                {{-- Kartu Tambah Anabul (Dashed Card) --}}
                <button
                    type="button"
                    onclick="openCreatePetModal()"
                    class="flex min-h-40 w-full flex-col items-center justify-center rounded-2xl border border-dashed border-border-default bg-bg-surface/60 p-6 text-center transition hover:border-border-strong hover:bg-bg-surface"
                >
                    <span class="flex h-10 w-10 items-center justify-center rounded-pill bg-brand-yellow-100 text-text-accent">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                    </span>
                    <span class="mt-3 font-display text-dashboard-body-strong font-bold text-text-primary">
                        Tambah anabul
                    </span>
                    <span class="mt-1 text-dashboard-label text-text-tertiary">
                        Nama, jenis, ras, umur, berat, catatan
                    </span>
                </button>
            </section>
        </div>
    </div>

    {{-- Modal Tambah / Edit Anabul --}}
    <x-pet-form-modal :open="$openCreateModal ?? false" context="pets" />
</body>
</html>