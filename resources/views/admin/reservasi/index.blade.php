@php
    $closeDetailUrl = route('admin.reservasi.index', request()->except('detail'));
    $openTambahUrl = route('admin.reservasi.index', array_merge(request()->except('detail'), ['modal' => 'tambah']));
    $closeModalUrl = route('admin.reservasi.index', array_filter($filters));

    $manualBaseQuery = $manualForm ? array_filter([
        'modal' => 'tambah',
        'tipe' => $manualForm['tipe'],
        'user_id' => $manualForm['selectedUser']?->id,
        'pet_id' => $manualForm['selectedPet']?->id,
        'sumber' => $manualForm['sumber'],
        'nama_pemilik' => $manualForm['nama_pemilik'],
        'no_hp_pemilik' => $manualForm['no_hp_pemilik'],
        'email_pemilik' => $manualForm['email_pemilik'],
        'nama_hewan' => $manualForm['nama_hewan'],
        'jenis_hewan' => $manualForm['jenis_hewan'],
        'jenis_kelamin' => $manualForm['jenis_kelamin'],
        'ras' => $manualForm['ras'],
        'umur' => $manualForm['umur'],
        'berat_kg' => $manualForm['berat_kg'],
        'layanan' => $manualForm['layanan'],
        'service_id' => $manualForm['selectedServiceId'],
        'tanggal' => $manualForm['tanggal'],
        'jam' => $manualForm['jam'],
        'tanggal_checkout' => $manualForm['tanggal_checkout'],
        'jam_checkout' => $manualForm['jam_checkout'],
    ], fn ($v) => $v !== null && $v !== '') : [];

    $manualUrl = fn (array $override = []) => route('admin.reservasi.index', array_filter(
        array_replace($manualBaseQuery, $override),
        fn ($v) => $v !== null && $v !== ''
    ));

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
        <title>Reservasi | Hugo Petshop</title>
        <x-favicon />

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

                {{-- Header & Toolbar Responsif --}}
                <header class="flex flex-col gap-4 xl:flex-row xl:items-center xl:gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-3 xl:contents">
                        <div class="min-w-0 xl:mr-auto">
                            <h1 class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">
                                Reservasi
                            </h1>
                            <p class="mt-0.5 text-dashboard-body text-text-secondary">
                                Klik baris untuk melihat detail dan verifikasi DP
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2 xl:order-3">
                            <a
                                href="#"
                                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-pill bg-bg-inverse px-4 text-ui-button-sm font-semibold text-text-inverse transition-opacity hover:opacity-90"
                            >
                                <span>Rekap data</span>
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-linecap="round" stroke-linejoin="round" />
                                    <polyline points="14 2 14 8 20 8" stroke-linecap="round" stroke-linejoin="round" />
                                    <text x="12" y="17.5" text-anchor="middle" fill="currentColor" stroke="none" font-size="6.2" font-weight="700" font-family="sans-serif">XLS</text>
                                </svg>
                            </a>

                            <a
                                href="{{ $openTambahUrl }}"
                                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-pill bg-action-primary px-4 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover"
                            >
                                <span>Tambah reservasi</span>
                                <span class="text-base leading-none">+</span>
                            </a>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('admin.reservasi.index') }}" class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-center xl:order-2 xl:flex-nowrap">
                        @if ($filters['status'])
                            <input type="hidden" name="status" value="{{ $filters['status'] }}">
                        @endif

                        <label class="flex h-10 w-full items-center gap-2.5 rounded-pill border border-border-default bg-bg-surface px-3.5 text-dashboard-body text-text-primary focus-within:border-border-strong sm:col-span-2 lg:w-52 xl:w-56">
                            <svg class="size-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" stroke-linecap="round" />
                            </svg>
                            <input
                                type="text"
                                name="q"
                                value="{{ $filters['q'] }}"
                                placeholder="Cari nama / no. reservasi"
                                class="w-full min-w-0 border-0 bg-transparent p-0 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-0"
                            >
                        </label>

                        <label class="flex h-10 w-full items-center gap-2 rounded-pill border border-border-default bg-bg-surface px-3.5 text-dashboard-body text-text-primary focus-within:border-border-strong lg:w-auto">
                            <svg class="size-4 shrink-0 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="17" rx="2.5" />
                                <path d="M16 2v4M8 2v4M3 10h18" />
                            </svg>
                            <input
                                type="date"
                                name="date_from"
                                value="{{ $filters['date_from'] }}"
                                aria-label="Filter tanggal"
                                class="w-full min-w-0 border-0 bg-transparent p-0 text-dashboard-body text-text-primary focus:outline-none focus:ring-0 lg:w-[7.75rem]"
                            >
                        </label>

                        <label class="flex h-10 w-full items-center gap-2 rounded-pill border border-border-default bg-bg-surface pl-3.5 pr-3 text-dashboard-body text-text-primary focus-within:border-border-strong lg:w-auto">
                            <svg class="size-4 shrink-0 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M3 9.5 5 4h14l2 5.5a2.5 2.5 0 0 1-5 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-5 0Z" />
                                <path d="M5 11.5V20h14v-8.5" />
                            </svg>
                            <select
                                name="source"
                                aria-label="Filter sumber"
                                class="w-full min-w-0 border-0 bg-transparent py-0 pl-0 pr-5 text-dashboard-body font-medium text-text-primary focus:outline-none focus:ring-0 lg:w-auto"
                            >
                                <option value="">Semua sumber</option>
                                @foreach (\App\Http\Controllers\Admin\ReservasiController::SOURCES as $key => $label)
                                    <option value="{{ $key }}" @selected($filters['source'] === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>

                        <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-1">
                            <button
                                type="submit"
                                title="Terapkan filter"
                                aria-label="Terapkan filter"
                                class="inline-flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-pill border border-border-default bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition-colors hover:bg-bg-muted lg:size-10 lg:px-0"
                            >
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span class="lg:hidden">Terapkan filter</span>
                            </button>

                            @if (array_filter($filters))
                                <a
                                    href="{{ route('admin.reservasi.index') }}"
                                    class="shrink-0 text-dashboard-label font-semibold text-text-secondary underline hover:text-text-primary"
                                >
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>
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

                {{-- Tabel Daftar Reservasi --}}
                <section aria-label="Tabel daftar reservasi" class="w-full overflow-hidden rounded-2xl border border-border-default bg-bg-surface">
                    <div class="w-full overflow-x-auto">
                        <table class="w-full min-w-[920px] border-collapse text-left">
                            <thead>
                                <tr class="border-b border-border-default bg-bg-subtle/70 text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                    <th class="w-24 px-5 py-3.5">No.</th>
                                    <th class="min-w-[180px] px-4 py-3.5">Pelanggan &amp; Hewan</th>
                                    <th class="min-w-[140px] px-4 py-3.5">Layanan</th>
                                    <th class="min-w-[120px] px-4 py-3.5">Jadwal</th>
                                    <th class="min-w-[105px] px-4 py-3.5">DP</th>
                                    <th class="min-w-[160px] px-4 py-3.5">Status</th>
                                    <th class="min-w-[120px] px-4 py-3.5">Batas Bayar</th>
                                    <th class="w-24 px-5 py-3.5 text-right"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-default text-dashboard-body">
                                @forelse ($reservations as $res)
                                    @php
                                        $isHotel = $res->jenis_layanan === \App\Models\Reservation::LAYANAN_PET_HOTEL || $res->service?->category === 'pet-hotel';
                                        $detailUrl = route('admin.reservasi.index', array_merge(request()->query(), ['detail' => $res->id]));
                                        $nomorTampil = '#' . str_pad((string) $res->id, 4, '0', STR_PAD_LEFT);
                                        $sisaMenit = $res->batas_bayar_at ? (int) now()->diffInMinutes($res->batas_bayar_at, false) : 0;
                                    @endphp
                                    <tr @class(['transition-colors hover:bg-bg-subtle/50', 'bg-brand-yellow-50/60' => $detail?->id === $res->id])>
                                        <td class="px-5 py-4 align-middle">
                                            <span class="block font-semibold text-text-primary">{{ $nomorTampil }}</span>
                                            @if ($res->sumber !== 'online')
                                                <span class="mt-1 inline-flex rounded-pill bg-bg-subtle px-2.5 py-0.5 text-ui-caption font-medium text-text-secondary">
                                                    Manual
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-4 align-middle">
                                            <div class="flex items-center gap-3">
                                                <span class="size-9 shrink-0 rounded-full bg-brand-yellow-100" aria-hidden="true"></span>
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-text-primary">{{ $res->nama_pemilik }}</p>
                                                    <p class="text-dashboard-label text-text-tertiary">
                                                        {{ $res->nama_hewan }} &middot; {{ ucfirst((string) $res->jenis_hewan) }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-4 py-4 align-middle text-text-primary">
                                            {{ $isHotel ? 'Pet Hotel · ' . $res->jumlah_hari . ' mlm' : ($res->service?->name ?? 'Grooming') }}
                                        </td>

                                        <td class="px-4 py-4 align-middle text-text-primary">
                                            @if ($isHotel && $res->tanggal_checkout)
                                                {{ $res->tanggal->format('j') }}&ndash;{{ $res->tanggal_checkout->locale('id')->translatedFormat('j M') }}
                                            @else
                                                {{ $res->tanggal->locale('id')->translatedFormat('j M') }} &middot; {{ $res->jam ? str_replace(':', '.', substr((string) $res->jam, 0, 5)) : '-' }}
                                            @endif
                                        </td>

                                        <td class="px-4 py-4 align-middle text-text-primary">
                                            {{ (int) $res->nominal_dp > 0 ? 'Rp ' . number_format((int) $res->nominal_dp, 0, ',', '.') : '-' }}
                                        </td>

                                        <td class="px-4 py-4 align-middle">
                                            <x-badge-status :status="$res->labelStatus()" />
                                        </td>

                                        <td class="px-4 py-4 align-middle">
                                            @if ($res->status === \App\Models\Reservation::MENUNGGU_PEMBAYARAN && $sisaMenit > 0)
                                                <span class="font-semibold text-text-primary">
                                                    {{ sprintf('%d:%02d tersisa', intdiv($sisaMenit, 60), $sisaMenit % 60) }}
                                                </span>
                                            @elseif ($res->status === \App\Models\Reservation::DIBATALKAN && ($res->dibatalkan_oleh === 'sistem' || $sisaMenit <= 0))
                                                <span class="text-text-tertiary">Kedaluwarsa</span>
                                            @else
                                                <span class="text-text-tertiary">-</span>
                                            @endif
                                        </td>

                                        <td class="px-5 py-4 text-right align-middle">
                                            <a
                                                href="{{ $detailUrl }}"
                                                class="inline-flex items-center gap-1 text-dashboard-label font-semibold text-text-primary transition-colors hover:text-text-secondary"
                                            >
                                                <span>Detail</span>
                                                <span aria-hidden="true">&rsaquo;</span>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-5 py-14 text-center text-dashboard-body text-text-secondary">
                                            Tidak ada reservasi yang cocok dengan filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- Footer Paginasi --}}
                <footer class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-dashboard-label text-text-tertiary">
                        Menampilkan {{ $reservations->firstItem() ?? 0 }}&ndash;{{ $reservations->lastItem() ?? 0 }} dari {{ $reservations->total() }}
                    </p>

                    <div class="flex items-center gap-2">
                        <a
                            href="{{ $reservations->previousPageUrl() ?? '#' }}"
                            @class([
                                'inline-flex h-9 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition-colors hover:bg-bg-muted',
                                'pointer-events-none opacity-40' => $reservations->onFirstPage(),
                            ])
                        >
                            Sebelumnya
                        </a>
                        <a
                            href="{{ $reservations->nextPageUrl() ?? '#' }}"
                            @class([
                                'inline-flex h-9 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition-colors hover:bg-bg-muted',
                                'pointer-events-none opacity-40' => ! $reservations->hasMorePages(),
                            ])
                        >
                            Berikutnya
                        </a>
                    </div>
                </footer>
            </main>
        </div>

        {{-- ================= DRAWER DETAIL RESERVASI ================= --}}
        @if ($detail)
            @php
                $detailIsHotel = $detail->jenis_layanan === \App\Models\Reservation::LAYANAN_PET_HOTEL || $detail->service?->category === 'pet-hotel';
                $detailSourceLabel = \App\Http\Controllers\Admin\ReservasiController::SOURCES[$detail->sumber] ?? ucfirst((string) $detail->sumber);
            @endphp
            <div class="fixed inset-0 z-50 flex justify-end bg-bg-inverse/50 backdrop-blur-xs">
                <a href="{{ $closeDetailUrl }}" aria-label="Tutup detail reservasi" class="flex-1"></a>

                <aside
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="detail-drawer-title"
                    class="flex h-full w-full max-w-lg flex-col bg-bg-surface shadow-xl"
                >
                    <header class="flex items-start justify-between gap-3 border-b border-border-default px-6 py-5">
                        <div>
                            <h2 id="detail-drawer-title" class="font-display text-dashboard-section-title font-bold text-text-primary">
                                Reservasi #{{ str_pad((string) $detail->id, 4, '0', STR_PAD_LEFT) }}
                            </h2>
                            <p class="mt-0.5 text-dashboard-label text-text-secondary">
                                {{ $detailSourceLabel }} &middot; Dibuat {{ $detail->created_at->locale('id')->translatedFormat('j M Y, H.i') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <x-badge-status :status="$detail->labelStatus()" />
                            <a
                                href="{{ $closeDetailUrl }}"
                                aria-label="Tutup"
                                class="grid size-9 place-items-center rounded-full border border-border-default text-text-primary hover:bg-bg-muted"
                            >
                                &times;
                            </a>
                        </div>
                    </header>

                    <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5 text-dashboard-body">
                        <section class="rounded-lg border border-border-default p-4">
                            <p class="{{ $eyebrowClass }}">Pelanggan</p>
                            <dl class="mt-2 grid grid-cols-[110px_1fr] gap-y-2 text-dashboard-label">
                                <dt class="text-text-secondary">Nama</dt>
                                <dd class="font-semibold text-text-primary">{{ $detail->nama_pemilik }}</dd>
                                <dt class="text-text-secondary">No. HP / WA</dt>
                                <dd class="font-semibold text-text-primary">{{ $detail->no_hp_pemilik }}</dd>
                                <dt class="text-text-secondary">Email</dt>
                                <dd class="font-semibold text-text-primary">{{ $detail->email_pemilik ?: '-' }}</dd>
                            </dl>
                        </section>

                        <section class="rounded-lg border border-border-default p-4">
                            <p class="{{ $eyebrowClass }}">Anabul &amp; Layanan</p>
                            <dl class="mt-2 grid grid-cols-[110px_1fr] gap-y-2 text-dashboard-label">
                                <dt class="text-text-secondary">Anabul</dt>
                                <dd class="font-semibold text-text-primary">
                                    {{ $detail->nama_hewan }} &middot; {{ ucfirst((string) $detail->jenis_hewan) }} ({{ rtrim(rtrim(number_format((float) $detail->berat_kg, 2, ',', '.'), '0'), ',') }} kg)
                                </dd>
                                <dt class="text-text-secondary">Ras / Umur</dt>
                                <dd class="font-semibold text-text-primary">{{ $detail->ras ?: '-' }} &middot; {{ $detail->umur ?: '-' }}</dd>
                                <dt class="text-text-secondary">Layanan</dt>
                                <dd class="font-semibold text-text-primary">{{ $detailIsHotel ? 'Pet Hotel' : ($detail->service?->name ?? 'Grooming') }}</dd>
                                <dt class="text-text-secondary">Jadwal</dt>
                                <dd class="font-semibold text-text-primary">
                                    @if ($detailIsHotel && $detail->tanggal_checkout)
                                        Check-in {{ $detail->tanggal->locale('id')->translatedFormat('j M Y') }} &rarr; Check-out {{ $detail->tanggal_checkout->locale('id')->translatedFormat('j M Y') }} ({{ $detail->jumlah_hari }} malam)
                                    @else
                                        {{ $detail->tanggal->locale('id')->translatedFormat('l, j F Y') }} &middot; Pukul {{ $detail->jam ? str_replace(':', '.', substr((string) $detail->jam, 0, 5)) : '-' }}
                                    @endif
                                </dd>
                            </dl>
                        </section>

                        <section class="rounded-lg border border-border-default p-4">
                            <p class="{{ $eyebrowClass }}">Skrining &amp; Catatan</p>
                            <dl class="mt-2 grid grid-cols-2 gap-2 text-dashboard-label">
                                <div class="flex justify-between rounded-md bg-bg-subtle px-3 py-2">
                                    <dt class="text-text-secondary">Kondisi sehat</dt>
                                    <dd class="font-semibold text-text-primary">{{ $detail->kondisi_sehat ? 'Ya' : 'Tidak' }}</dd>
                                </div>
                                <div class="flex justify-between rounded-md bg-bg-subtle px-3 py-2">
                                    <dt class="text-text-secondary">Vaksin &le; 1 thn</dt>
                                    <dd class="font-semibold text-text-primary">{{ $detail->vaksin_valid ? 'Ya' : 'Tidak' }}</dd>
                                </div>
                                <div class="flex justify-between rounded-md bg-bg-subtle px-3 py-2">
                                    <dt class="text-text-secondary">Ada kutu</dt>
                                    <dd class="font-semibold text-text-primary">{{ $detail->ada_kutu ? 'Ya' : 'Tidak' }}</dd>
                                </div>
                                <div class="flex justify-between rounded-md bg-bg-subtle px-3 py-2">
                                    <dt class="text-text-secondary">Galak / agresif</dt>
                                    <dd class="font-semibold text-text-primary">{{ $detail->galak_agresif ? 'Ya' : 'Tidak' }}</dd>
                                </div>
                            </dl>
                            <p class="mt-3 text-dashboard-label text-text-secondary">
                                <span class="font-semibold text-text-primary">Catatan:</span> {{ $detail->catatan_pemilik ?: '-' }}
                            </p>
                        </section>

                        <section class="rounded-lg border border-border-default p-4">
                            <p class="{{ $eyebrowClass }}">Rincian Biaya</p>
                            <dl class="mt-2 grid grid-cols-[120px_1fr] gap-y-2 text-dashboard-label">
                                <dt class="text-text-secondary">Tarif Satuan</dt>
                                <dd class="font-semibold text-text-primary">Rp {{ number_format((int) $detail->harga_satuan, 0, ',', '.') }}{{ $detailIsHotel ? ' / malam' : '' }}</dd>
                                <dt class="text-text-secondary">Total Biaya</dt>
                                <dd class="font-bold text-text-primary">Rp {{ number_format((int) $detail->total_biaya, 0, ',', '.') }}</dd>
                                <dt class="text-text-secondary">Nominal DP</dt>
                                <dd class="font-semibold text-text-primary">Rp {{ number_format((int) $detail->nominal_dp, 0, ',', '.') }}</dd>
                                <dt class="text-text-secondary">Sisa Bayar</dt>
                                <dd class="font-semibold text-text-primary">Rp {{ number_format((int) $detail->sisa_bayar, 0, ',', '.') }}</dd>
                                <dt class="text-text-secondary">Metode Bayar</dt>
                                <dd class="font-semibold text-text-primary">{{ \App\Http\Controllers\Admin\ReservasiController::PAYMENT_METHODS[$detail->metode_bayar] ?? '-' }}</dd>
                            </dl>
                        </section>
                    </div>

                    <footer class="flex justify-end border-t border-border-default px-6 py-4">
                        <x-button variant="ghost" size="sm" :href="$closeDetailUrl">Tutup</x-button>
                    </footer>
                </aside>
            </div>
        @endif

        {{-- ================= MODAL TAMBAH RESERVASI MANUAL ================= --}}
        @if ($modal === 'tambah' && $manualForm)
            <div class="fixed inset-0 z-50 flex justify-end bg-bg-inverse/50 backdrop-blur-xs">
                <a href="{{ $closeModalUrl }}" aria-label="Tutup form tambah reservasi" class="flex-1"></a>

                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="manual-modal-title"
                    class="flex h-full w-full max-w-2xl flex-col bg-bg-surface shadow-xl"
                >
                    <header class="flex items-start justify-between gap-3 border-b border-border-default px-6 py-5">
                        <div>
                            <h2 id="manual-modal-title" class="font-display text-dashboard-section-title font-bold text-text-primary">
                                Tambah Reservasi Manual
                            </h2>
                            <p class="mt-0.5 text-dashboard-label text-text-secondary">
                                Catat pesanan pelanggan yang datang langsung ke toko atau via telepon
                            </p>
                        </div>

                        <a
                            href="{{ $closeModalUrl }}"
                            aria-label="Tutup"
                            class="grid size-9 place-items-center rounded-full border border-border-default text-text-primary hover:bg-bg-muted"
                        >
                            &times;
                        </a>
                    </header>

                    <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                        <section class="space-y-3">
                            <p class="{{ $eyebrowClass }}">1. Tipe Pelanggan &amp; Sumber</p>

                            <div class="flex flex-wrap gap-2">
                                <a
                                    href="{{ $manualUrl(['tipe' => 'walkin', 'user_id' => null, 'pet_id' => null]) }}"
                                    class="{{ $manualForm['tipe'] === 'walkin' ? $pillActiveClass : $pillIdleClass }}"
                                >
                                    Tamu Walk-in (Tanpa Akun)
                                </a>
                                <a
                                    href="{{ $manualUrl(['tipe' => 'terdaftar']) }}"
                                    class="{{ $manualForm['tipe'] === 'terdaftar' ? $pillActiveClass : $pillIdleClass }}"
                                >
                                    Pelanggan Terdaftar
                                </a>
                            </div>

                            @if ($manualForm['tipe'] === 'terdaftar')
                                <form method="GET" action="{{ route('admin.reservasi.index') }}" class="flex flex-wrap items-end gap-3 rounded-lg border border-border-default bg-bg-subtle p-4">
                                    @foreach ($manualBaseQuery as $qk => $qv)
                                        @if (! in_array($qk, ['user_id', 'pet_id'], true))
                                            <input type="hidden" name="{{ $qk }}" value="{{ $qv }}">
                                        @endif
                                    @endforeach

                                    <div class="min-w-0 flex-1">
                                        <label for="select-user-id" class="block text-dashboard-label font-semibold text-text-primary">Pilih Pelanggan</label>
                                        <select id="select-user-id" name="user_id" class="{{ $inputClass }} mt-1">
                                            <option value="">-- Pilih akun pelanggan --</option>
                                            @foreach ($manualForm['customers'] as $cust)
                                                <option value="{{ $cust->id }}" @selected($manualForm['selectedUser']?->id === $cust->id)>
                                                    {{ $cust->name }} ({{ $cust->phone ?: $cust->email }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <button type="submit" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-pill bg-bg-inverse px-4 text-ui-button-sm font-semibold text-text-inverse">
                                        Muat data
                                    </button>
                                </form>

                                @if ($manualForm['selectedUser'])
                                    <div class="space-y-2">
                                        <p class="text-dashboard-label font-medium text-text-secondary">Pilih anabul terdaftar atau isi baru:</p>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($manualForm['selectedUser']->pets as $p)
                                                <a
                                                    href="{{ $manualUrl(['pet_id' => $p->id, 'jenis_hewan' => strtolower($p->species), 'berat_kg' => $p->weight_kg]) }}"
                                                    class="{{ $manualForm['selectedPet']?->id === $p->id ? $pillActiveClass : $pillIdleClass }}"
                                                >
                                                    {{ $p->name }} ({{ $p->species }} &middot; {{ $p->weight_kg }} kg)
                                                </a>
                                            @endforeach
                                            <a
                                                href="{{ $manualUrl(['pet_id' => null]) }}"
                                                class="{{ ! $manualForm['selectedPet'] ? $pillActiveClass : $pillIdleClass }}"
                                            >
                                                + Anabul baru
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </section>

                        <section class="space-y-4 rounded-lg border border-border-default bg-bg-subtle/60 p-4">
                            <p class="{{ $eyebrowClass }}">2. Pilih Layanan &amp; Cek Ketersediaan</p>

                            <div class="flex flex-wrap gap-2">
                                <a
                                    href="{{ $manualUrl(['layanan' => \App\Models\Reservation::LAYANAN_GROOMING, 'service_id' => $manualForm['groomingServices']->first()?->id]) }}"
                                    class="{{ $manualForm['layanan'] === \App\Models\Reservation::LAYANAN_GROOMING ? $pillActiveClass : $pillIdleClass }}"
                                >
                                    Grooming
                                </a>
                                <a
                                    href="{{ $manualUrl(['layanan' => \App\Models\Reservation::LAYANAN_PET_HOTEL, 'service_id' => $manualForm['hotelService']?->id]) }}"
                                    class="{{ $manualForm['layanan'] === \App\Models\Reservation::LAYANAN_PET_HOTEL ? $pillActiveClass : $pillIdleClass }}"
                                >
                                    Pet Hotel
                                </a>
                            </div>

                            <form method="GET" action="{{ route('admin.reservasi.index') }}" class="space-y-3">
                                @foreach ($manualBaseQuery as $qk => $qv)
                                    @if (! in_array($qk, ['service_id', 'tanggal', 'tanggal_checkout', 'jam_checkout', 'jenis_hewan', 'berat_kg'], true))
                                        <input type="hidden" name="{{ $qk }}" value="{{ $qv }}">
                                    @endif
                                @endforeach

                                @if ($manualForm['layanan'] === \App\Models\Reservation::LAYANAN_GROOMING)
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="calc-service" class="block text-dashboard-label font-semibold text-text-primary">Paket Grooming</label>
                                            <select id="calc-service" name="service_id" class="{{ $inputClass }} mt-1">
                                                @foreach ($manualForm['groomingServices'] as $srv)
                                                    <option value="{{ $srv->id }}" @selected($manualForm['selectedServiceId'] === $srv->id)>
                                                        {{ $srv->name }} (Rp {{ number_format($srv->price, 0, ',', '.') }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="calc-tanggal" class="block text-dashboard-label font-semibold text-text-primary">Tanggal Grooming</label>
                                            <input id="calc-tanggal" type="date" name="tanggal" min="{{ today()->toDateString() }}" value="{{ $manualForm['tanggal'] }}" class="{{ $inputClass }} mt-1">
                                        </div>
                                    </div>

                                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary hover:bg-bg-muted">
                                        Cek slot jam tersedia
                                    </button>
                                @else
                                    <input type="hidden" name="service_id" value="{{ $manualForm['hotelService']?->id }}">

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="calc-species" class="block text-dashboard-label font-semibold text-text-primary">Jenis Hewan</label>
                                            <select id="calc-species" name="jenis_hewan" class="{{ $inputClass }} mt-1" @disabled($manualForm['selectedPet'] !== null)>
                                                <option value="kucing" @selected($manualForm['jenis_hewan'] === 'kucing')>Kucing (Rp 45.000/malam)</option>
                                                <option value="anjing" @selected($manualForm['jenis_hewan'] === 'anjing')>Anjing (sesuai berat)</option>
                                            </select>
                                            @if ($manualForm['selectedPet'])
                                                <input type="hidden" name="jenis_hewan" value="{{ $manualForm['jenis_hewan'] }}">
                                            @endif
                                        </div>
                                        <div>
                                            <label for="calc-weight" class="block text-dashboard-label font-semibold text-text-primary">Berat Badan (kg)</label>
                                            <input id="calc-weight" type="number" step="0.1" min="0.1" name="berat_kg" value="{{ $manualForm['berat_kg'] }}" @readonly($manualForm['selectedPet'] !== null) class="{{ $inputClass }} mt-1">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <div>
                                            <label for="calc-checkin" class="block text-dashboard-label font-semibold text-text-primary">Check-in</label>
                                            <input id="calc-checkin" type="date" name="tanggal" min="{{ today()->toDateString() }}" value="{{ $manualForm['tanggal'] }}" class="{{ $inputClass }} mt-1">
                                        </div>
                                        <div>
                                            <label for="calc-checkout" class="block text-dashboard-label font-semibold text-text-primary">Check-out</label>
                                            <input id="calc-checkout" type="date" name="tanggal_checkout" min="{{ today()->addDay()->toDateString() }}" value="{{ $manualForm['tanggal_checkout'] }}" class="{{ $inputClass }} mt-1">
                                        </div>
                                        <div>
                                            <label for="calc-checkout-time" class="block text-dashboard-label font-semibold text-text-primary">Jam Check-out</label>
                                            <select id="calc-checkout-time" name="jam_checkout" class="{{ $inputClass }} mt-1">
                                                @foreach (['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'] as $t)
                                                    <option value="{{ $t }}" @selected($manualForm['jam_checkout'] === $t)>
                                                        {{ str_replace(':', '.', $t) }} {{ $t > $manualForm['checkout_batas'] ? '(+1 malam)' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary hover:bg-bg-muted">
                                        Hitung tarif &amp; cek kandang
                                    </button>
                                @endif
                            </form>

                            @if ($manualForm['layanan'] === \App\Models\Reservation::LAYANAN_GROOMING)
                                @if ($manualForm['groomingAvailability']['tutup'])
                                    <p class="rounded-md bg-status-cancelled-bg px-3 py-2 text-dashboard-label font-medium text-status-cancelled-fg">
                                        Grooming tutup pada tanggal ini{{ $manualForm['groomingAvailability']['alasan'] ? ': ' . $manualForm['groomingAvailability']['alasan'] : '' }}.
                                    </p>
                                @else
                                    <div>
                                        <p class="mb-2 text-dashboard-label font-medium text-text-secondary">Pilih jam slot:</p>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($manualForm['groomingAvailability']['slot'] as $slot)
                                                @if ($slot['tersedia'])
                                                    <a
                                                        href="{{ $manualUrl(['jam' => $slot['jam']]) }}"
                                                        class="{{ $manualForm['jam'] === $slot['jam'] ? $pillActiveClass : $pillIdleClass }}"
                                                    >
                                                        {{ $slot['label'] }} ({{ $slot['sisa'] }} sisa)
                                                    </a>
                                                @else
                                                    <span class="inline-flex h-9 items-center rounded-pill border border-dashed border-border-default px-3.5 text-ui-label text-text-tertiary">
                                                        {{ $slot['label'] }} &middot; {{ $slot['tutup'] ? 'Tutup' : ($slot['lewat'] ? 'Lewat' : 'Penuh') }}
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @else
                                <div class="rounded-lg border border-border-default bg-brand-yellow-50 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="text-dashboard-label font-semibold text-text-primary">
                                                Kategori: <span class="text-text-accent">{{ $manualForm['hotelRate']['label'] }}</span> (Rp {{ number_format($manualForm['hotelRate']['harga'], 0, ',', '.') }}/malam)
                                            </p>
                                            <p class="mt-0.5 text-ui-caption text-text-secondary">
                                                {{ $manualForm['base_nights'] }} malam
                                                @if ($manualForm['extra_night'] > 0)
                                                    + 1 malam tambahan (check-out &gt; {{ str_replace(':', '.', $manualForm['checkout_batas']) }}) = <strong>{{ $manualForm['total_nights'] }} malam</strong>
                                                @endif
                                                &middot; DP Rp {{ number_format($manualForm['estimasi_dp'], 0, ',', '.') }}
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-ui-caption text-text-secondary">Total Biaya</p>
                                            <p class="font-display text-dashboard-section-title font-bold text-text-primary">
                                                Rp {{ number_format($manualForm['estimasi_total'], 0, ',', '.') }}
                                            </p>
                                        </div>
                                    </div>

                                    @if (! empty($manualForm['hotelNightsAvailability']))
                                        <div class="mt-3 flex flex-wrap gap-1.5 border-t border-border-default pt-2.5">
                                            @foreach ($manualForm['hotelNightsAvailability'] as $night)
                                                <span @class([
                                                    'rounded-md px-2.5 py-1 text-ui-caption font-medium',
                                                    'bg-status-approved-bg text-status-approved-fg' => $night['tersedia'] && ! $night['tutup_checkin'],
                                                    'bg-status-cancelled-bg text-status-cancelled-fg' => ! $night['tersedia'] || $night['tutup_checkin'],
                                                ])>
                                                    {{ \Carbon\Carbon::parse($night['tanggal'])->locale('id')->translatedFormat('j M') }}: {{ $night['tutup_checkin'] ? 'Tutup' : $night['sisa'] . ' kandang' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </section>

                        <form method="POST" action="{{ route('admin.reservasi.store') }}" enctype="multipart/form-data" class="space-y-5">
                            @csrf
                            <input type="hidden" name="tipe_pelanggan" value="{{ $manualForm['tipe'] }}">
                            <input type="hidden" name="user_id" value="{{ $manualForm['selectedUser']?->id }}">
                            <input type="hidden" name="pet_id" value="{{ $manualForm['selectedPet']?->id }}">
                            <input type="hidden" name="jenis_layanan" value="{{ $manualForm['layanan'] }}">
                            <input type="hidden" name="service_id" value="{{ $manualForm['selectedServiceId'] }}">
                            <input type="hidden" name="tanggal" value="{{ $manualForm['tanggal'] }}">
                            <input type="hidden" name="jam" value="{{ $manualForm['jam'] }}">
                            <input type="hidden" name="tanggal_checkout" value="{{ $manualForm['tanggal_checkout'] }}">
                            <input type="hidden" name="jam_checkout" value="{{ $manualForm['jam_checkout'] }}">

                            <section class="space-y-3">
                                <p class="{{ $eyebrowClass }}">3. Data Pemilik &amp; Anabul</p>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <label for="post-sumber" class="block text-dashboard-label font-semibold text-text-primary">Sumber</label>
                                        <select id="post-sumber" name="sumber" class="{{ $inputClass }} mt-1">
                                            <option value="datang_langsung" @selected(old('sumber', $manualForm['sumber']) === 'datang_langsung')>Datang Langsung</option>
                                            <option value="telepon" @selected(old('sumber', $manualForm['sumber']) === 'telepon')>Telepon</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="post-nama-pemilik" class="block text-dashboard-label font-semibold text-text-primary">Nama Pemilik</label>
                                        <input id="post-nama-pemilik" type="text" name="nama_pemilik" value="{{ old('nama_pemilik', $manualForm['nama_pemilik']) }}" @readonly($manualForm['selectedUser'] !== null) required class="{{ $inputClass }} mt-1">
                                    </div>
                                    <div>
                                        <label for="post-hp-pemilik" class="block text-dashboard-label font-semibold text-text-primary">No. HP / WA</label>
                                        <input id="post-hp-pemilik" type="tel" name="no_hp_pemilik" value="{{ old('no_hp_pemilik', $manualForm['no_hp_pemilik']) }}" required placeholder="0812-3456-7890" class="{{ $inputClass }} mt-1">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <label for="post-nama-hewan" class="block text-dashboard-label font-semibold text-text-primary">Nama Anabul</label>
                                        <input id="post-nama-hewan" type="text" name="nama_hewan" value="{{ old('nama_hewan', $manualForm['nama_hewan']) }}" @readonly($manualForm['selectedPet'] !== null) required class="{{ $inputClass }} mt-1">
                                    </div>
                                    <div>
                                        <label for="post-jenis-hewan" class="block text-dashboard-label font-semibold text-text-primary">Jenis Hewan</label>
                                        @if ($manualForm['selectedPet'])
                                            <input type="hidden" name="jenis_hewan" value="{{ $manualForm['jenis_hewan'] }}">
                                            <input type="text" value="{{ ucfirst($manualForm['jenis_hewan']) }}" readonly class="{{ $inputClass }} mt-1">
                                        @else
                                            <select id="post-jenis-hewan" name="jenis_hewan" class="{{ $inputClass }} mt-1">
                                                <option value="kucing" @selected(old('jenis_hewan', $manualForm['jenis_hewan']) === 'kucing')>Kucing</option>
                                                <option value="anjing" @selected(old('jenis_hewan', $manualForm['jenis_hewan']) === 'anjing')>Anjing</option>
                                            </select>
                                        @endif
                                    </div>
                                    <div>
                                        <label for="post-berat-kg" class="block text-dashboard-label font-semibold text-text-primary">Berat (kg)</label>
                                        <input id="post-berat-kg" type="number" step="0.1" min="0.1" name="berat_kg" value="{{ old('berat_kg', $manualForm['berat_kg']) }}" @readonly($manualForm['selectedPet'] !== null) required class="{{ $inputClass }} mt-1">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <label for="post-ras" class="block text-dashboard-label font-semibold text-text-primary">Ras (opsional)</label>
                                        <input id="post-ras" type="text" name="ras" value="{{ old('ras', $manualForm['ras']) }}" @readonly($manualForm['selectedPet'] !== null) placeholder="Persia / Domestik" class="{{ $inputClass }} mt-1">
                                    </div>
                                    <div>
                                        <label for="post-umur" class="block text-dashboard-label font-semibold text-text-primary">Umur (opsional)</label>
                                        <input id="post-umur" type="text" name="umur" value="{{ old('umur', $manualForm['umur']) }}" @readonly($manualForm['selectedPet'] !== null) placeholder="2 tahun" class="{{ $inputClass }} mt-1">
                                    </div>
                                    <div>
                                        <label for="post-kelamin" class="block text-dashboard-label font-semibold text-text-primary">Jenis Kelamin</label>
                                        <select id="post-kelamin" name="jenis_kelamin" class="{{ $inputClass }} mt-1">
                                            <option value="jantan" @selected(old('jenis_kelamin', $manualForm['jenis_kelamin']) === 'jantan')>Jantan</option>
                                            <option value="betina" @selected(old('jenis_kelamin', $manualForm['jenis_kelamin']) === 'betina')>Betina</option>
                                        </select>
                                    </div>
                                </div>
                            </section>

                            <section class="space-y-3">
                                <p class="{{ $eyebrowClass }}">4. Skrining Awal &amp; Pembayaran DP</p>

                                <div class="grid grid-cols-2 gap-2.5 text-dashboard-label">
                                    <label class="flex cursor-pointer items-center gap-2 rounded-md border border-border-default bg-bg-page px-3 py-2">
                                        <input type="hidden" name="kondisi_sehat" value="0">
                                        <input type="checkbox" name="kondisi_sehat" value="1" @checked(old('kondisi_sehat', '1') == '1') class="size-4">
                                        <span>Kondisi sehat</span>
                                    </label>
                                    <label class="flex cursor-pointer items-center gap-2 rounded-md border border-border-default bg-bg-page px-3 py-2">
                                        <input type="hidden" name="vaksin_valid" value="0">
                                        <input type="checkbox" name="vaksin_valid" value="1" @checked(old('vaksin_valid', '1') == '1') class="size-4">
                                        <span>Vaksin &le; 1 tahun</span>
                                    </label>
                                    <label class="flex cursor-pointer items-center gap-2 rounded-md border border-border-default bg-bg-page px-3 py-2">
                                        <input type="hidden" name="ada_kutu" value="0">
                                        <input type="checkbox" name="ada_kutu" value="1" @checked(old('ada_kutu') == '1') class="size-4">
                                        <span>Ada kutu / caplak</span>
                                    </label>
                                    <label class="flex cursor-pointer items-center gap-2 rounded-md border border-border-default bg-bg-page px-3 py-2">
                                        <input type="hidden" name="galak_agresif" value="0">
                                        <input type="checkbox" name="galak_agresif" value="1" @checked(old('galak_agresif') == '1') class="size-4">
                                        <span>Galak / agresif</span>
                                    </label>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="post-pembayaran" class="block text-dashboard-label font-semibold text-text-primary">Status Pembayaran DP</label>
                                        <select id="post-pembayaran" name="pembayaran" class="{{ $inputClass }} mt-1">
                                            <option value="tunai" @selected(old('pembayaran') === 'tunai')>Tunai di toko (Langsung Disetujui)</option>
                                            <option value="transfer" @selected(old('pembayaran') === 'transfer')>Sudah transfer (Langsung Disetujui)</option>
                                            <option value="belum" @selected(old('pembayaran') === 'belum')>Belum bayar (Menunggu Pembayaran)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="post-catatan" class="block text-dashboard-label font-semibold text-text-primary">Catatan Tambahan</label>
                                        <input id="post-catatan" type="text" name="catatan_pemilik" value="{{ old('catatan_pemilik') }}" placeholder="Alergi, pakan khusus, dll." class="{{ $inputClass }} mt-1">
                                    </div>
                                </div>
                            </section>

                            <div class="flex items-center justify-end gap-3 border-t border-border-default pt-4">
                                <x-button variant="ghost" size="sm" :href="$closeModalUrl">Batal</x-button>
                                <x-button variant="primary" size="sm" type="submit">Simpan reservasi</x-button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        @endif
    </body>
</html>