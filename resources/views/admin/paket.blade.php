<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Paket &amp; Harga | Hugo Petshop</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased">
        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Paket & Harga" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar />

                <section aria-labelledby="paket-page-title" class="flex flex-col gap-5">
                    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="flex min-w-0 flex-col gap-1">
                            <h1 id="paket-page-title" class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">
                                Paket &amp; Harga
                            </h1>
                            <p class="text-dashboard-body text-text-secondary">
                                Harga dan isi paket yang tampil di landing page dan form reservasi
                            </p>
                        </div>

                        <a
                            href="{{ route('admin.paket.create') }}"
                            class="inline-flex h-10 shrink-0 items-center justify-center rounded-pill bg-action-primary px-4 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                        >
                            Tambah paket
                        </a>
                    </header>

                    @if (session('success'))
                        <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-ui-label font-medium text-emerald-900">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-ui-label font-medium text-red-900">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($services->isEmpty())
                        <div class="rounded-2xl border border-dashed border-border-default bg-bg-surface p-10 text-center">
                            <p class="font-display text-dashboard-section-title font-bold text-text-primary">
                                Belum ada paket layanan
                            </p>
                            <p class="mt-1 text-dashboard-body text-text-secondary">
                                Tambahkan paket Grooming atau Pet Hotel agar muncul di halaman pelanggan.
                            </p>
                            <a
                                href="{{ route('admin.paket.create') }}"
                                class="mt-4 inline-flex h-10 items-center justify-center rounded-pill bg-action-primary px-5 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover"
                            >
                                + Tambah paket pertama
                            </a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 items-stretch gap-5 lg:grid-cols-3">
                            @foreach ($services as $service)
                                @php
                                    $subtitle = $service->category === 'pet-hotel'
                                        ? 'Menginap · per hari'
                                        : 'Grooming ' . strtolower($service->target_pet ?: 'hewan');

                                    $subNote = 'DP Rp ' . number_format($service->dp_amount, 0, ',', '.');
                                    if (! empty($service->duration_note)) {
                                        $subNote .= ' · ' . $service->duration_note;
                                    }
                                @endphp

                                <article class="flex flex-col justify-between rounded-2xl border border-border-default bg-bg-surface p-5">
                                    <div>
                                        {{-- Header Kartu Paket --}}
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <div class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-brand-yellow-100 text-ui-caption font-medium text-text-accent">
                                                    @if (! empty($service->photo_path))
                                                        <img
                                                            src="{{ asset($service->photo_path) }}"
                                                            alt="{{ $service->name }}"
                                                            class="size-full object-cover"
                                                        >
                                                    @else
                                                        <span>[ Foto ]</span>
                                                    @endif
                                                </div>
                                                <div>
                                                    <h2 class="font-display text-dashboard-section-title font-bold text-text-primary">
                                                        {{ $service->name }}
                                                    </h2>
                                                    <p class="text-dashboard-label text-text-secondary">
                                                        {{ $subtitle }}
                                                    </p>
                                                </div>
                                            </div>

                                            <form
                                                method="POST"
                                                action="{{ route('admin.paket.toggle', $service->id) }}"
                                                class="inline-flex shrink-0"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    title="Ubah status paket"
                                                    aria-label="Status {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}"
                                                    class="inline-flex h-6 w-10 shrink-0 cursor-pointer items-center rounded-pill p-1 transition-colors {{ $service->is_active ? 'bg-bg-inverse' : 'bg-bg-subtle' }}"
                                                >
                                                    <span class="size-4 rounded-full bg-bg-surface shadow-sm transition-all {{ $service->is_active ? 'ml-auto' : 'ml-0' }}"></span>
                                                </button>
                                            </form>
                                        </div>

                                        {{-- Kotak Harga Utama --}}
                                        <div class="mt-4 rounded-xl bg-bg-subtle p-4">
                                            <p class="text-dashboard-label text-text-secondary">Mulai dari</p>
                                            <p class="mt-1 font-display text-dashboard-page-title font-bold text-text-primary">
                                                Rp {{ number_format($service->price, 0, ',', '.') }}
                                            </p>
                                            <p class="mt-1 text-dashboard-label text-text-tertiary">
                                                {{ $subNote }}
                                            </p>
                                        </div>

                                        {{-- Daftar Isi Paket --}}
                                        <div class="mt-5">
                                            <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                                ISI PAKET
                                            </p>
                                            @if (! empty($service->features))
                                                <ul class="mt-2.5 space-y-2 text-dashboard-body text-text-primary">
                                                    @foreach ($service->features as $feature)
                                                        <li class="flex items-start gap-2.5">
                                                            <span class="mt-2 size-1.5 shrink-0 rounded-full bg-text-primary"></span>
                                                            <span>{{ $feature }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="mt-2 text-dashboard-label text-text-tertiary">
                                                    Belum ada rincian isi paket.
                                                </p>
                                            @endif
                                        </div>

                                        {{-- Rincian Harga Per Hari (Khusus Pet Hotel) --}}
                                        @if ($service->category === 'pet-hotel')
                                            <div class="mt-5 border-t border-border-default pt-4">
                                                <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                                    HARGA PER HARI
                                                </p>
                                                <dl class="mt-2.5 space-y-2 text-dashboard-label">
                                                    <div class="flex items-center justify-between">
                                                        <dt class="text-text-secondary">Kucing</dt>
                                                        <dd class="font-semibold text-text-primary">Rp {{ number_format((int) $service->price_cat, 0, ',', '.') }}</dd>
                                                    </div>
                                                    <div class="flex items-center justify-between">
                                                        <dt class="text-text-secondary">Anjing Small (&le; 4 kg)</dt>
                                                        <dd class="font-semibold text-text-primary">Rp {{ number_format((int) $service->price_dog_small, 0, ',', '.') }}</dd>
                                                    </div>
                                                    <div class="flex items-center justify-between">
                                                        <dt class="text-text-secondary">Anjing Medium (4-10 kg)</dt>
                                                        <dd class="font-semibold text-text-primary">Rp {{ number_format((int) $service->price_dog_medium, 0, ',', '.') }}</dd>
                                                    </div>
                                                    <div class="flex items-center justify-between">
                                                        <dt class="text-text-secondary">Anjing Large (&gt; 10 kg)</dt>
                                                        <dd class="font-semibold text-text-primary">Rp {{ number_format((int) $service->price_dog_large, 0, ',', '.') }}</dd>
                                                    </div>
                                                </dl>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Footer Kartu: Status & Aksi Edit / Hapus --}}
                                    <div class="mt-6 flex items-center justify-between gap-2 border-t border-border-default pt-4">
                                        <span class="text-dashboard-label font-medium {{ $service->is_active ? 'text-text-secondary' : 'text-text-tertiary' }}">
                                            {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>

                                        <div class="flex items-center gap-2">
                                            <form
                                                method="POST"
                                                action="{{ route('admin.paket.destroy', $service->id) }}"
                                                onsubmit="return confirm('Yakin ingin menghapus paket {{ addslashes($service->name) }}? Tindakan ini tidak dapat dibatalkan.')"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="inline-flex h-9 cursor-pointer items-center justify-center rounded-pill border border-status-cancelled-fg/50 bg-bg-surface px-3.5 text-ui-button-sm font-semibold text-status-cancelled-fg transition hover:bg-status-cancelled-bg/50"
                                                >
                                                    Hapus
                                                </button>
                                            </form>

                                            <a
                                                href="{{ route('admin.paket.edit', $service->id) }}"
                                                class="inline-flex h-9 items-center justify-center rounded-pill bg-bg-inverse px-4 text-ui-button-sm font-semibold text-text-inverse transition hover:opacity-90"
                                            >
                                                Edit
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            </main>
        </div>
    </body>
</html>