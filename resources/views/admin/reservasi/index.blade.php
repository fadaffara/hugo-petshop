@php
    $closeDetailUrl = route('admin.reservasi.index', request()->except('detail'));
    $openTambahUrl = route('admin.reservasi.index', array_merge(request()->except('detail'), ['modal' => 'tambah']));
    $closeModalUrl = route('admin.reservasi.index', array_filter($filters));

    $pillActiveClass = 'inline-flex h-9 items-center gap-1.5 rounded-pill border border-transparent bg-bg-inverse px-4 text-ui-label font-semibold text-text-inverse';
    $pillIdleClass = 'inline-flex h-9 items-center gap-1.5 rounded-pill border border-border-default bg-bg-surface px-4 text-ui-label font-semibold text-text-secondary transition-colors hover:bg-bg-muted hover:text-text-primary';
    $inputClass = 'h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
    $eyebrowClass = 'text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Daftar Reservasi | Hugo Petshop</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css'])
        @endif
    </head>
    <body @class(['min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased', 'overflow-hidden' => $modal !== null || $detail !== null])>
        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Reservasi" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar
                    :date="now()->locale('id')->translatedFormat('l, j F Y')"
                    :count="(string) $waitingVerificationCount"
                    :show-count="$waitingVerificationCount > 0"
                />

                <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex min-w-0 flex-col gap-1">
                        <h1 class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">
                            Daftar Reservasi
                        </h1>
                        <p class="text-dashboard-body text-text-secondary">
                            Kelola pesanan Grooming &amp; Pet Hotel, filter jadwal, dan catat reservasi manual toko
                        </p>
                    </div>

                    <x-button variant="primary" size="sm" :href="$openTambahUrl">
                        + Tambah reservasi
                    </x-button>
                </header>

                @if (session('success'))
                    <div role="status" class="rounded-md border border-status-approved-fg/30 bg-status-approved-bg px-4 py-3 text-dashboard-body font-medium text-status-approved-fg">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg">
                        <p class="font-semibold">Periksa kembali isian reservasi:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <section aria-label="Ringkasan reservasi" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <article class="rounded-lg border border-border-default bg-bg-surface p-5">
                        <p class="text-dashboard-label font-medium text-text-secondary">Total Reservasi</p>
                        <p class="mt-2 font-display text-dashboard-page-title font-bold text-text-primary">{{ $stats['total'] }}</p>
                    </article>
                    <article class="rounded-lg border border-border-default bg-bg-surface p-5">
                        <p class="text-dashboard-label font-medium text-text-secondary">Perlu Verifikasi DP</p>
                        <p class="mt-2 font-display text-dashboard-page-title font-bold text-status-verifying-fg">{{ $stats['waiting_verification'] }}</p>
                    </article>
                    <article class="rounded-lg border border-border-default bg-bg-surface p-5">
                        <p class="text-dashboard-label font-medium text-text-secondary">Jadwal Disetujui</p>
                        <p class="mt-2 font-display text-dashboard-page-title font-bold text-status-approved-fg">{{ $stats['approved'] }}</p>
                    </article>
                    <article class="rounded-lg border border-border-default bg-bg-surface p-5">
                        <p class="text-dashboard-label font-medium text-text-secondary">Jadwal Hari Ini</p>
                        <p class="mt-2 font-display text-dashboard-page-title font-bold text-text-primary">{{ $stats['today'] }}</p>
                    </article>
                </section>
            </main>
        </div>
    </body>
</html>