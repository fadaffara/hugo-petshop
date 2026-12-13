@php
    $closeDetailUrl = route('admin.reservasi.index', request()->except('detail'));
    $openTambahUrl = route('admin.reservasi.index', array_merge(request()->except('detail'), ['modal' => 'tambah']));
    $closeModalUrl = route('admin.reservasi.index', array_filter($filters));
    $openRekapUrl = route('admin.reservasi.index', array_merge(request()->except(['detail', 'modal']), ['modal' => 'rekap']));

    /**
     * URL ke fitur modul Health Report & Rekap Laporan bila rutenya sudah dibuat; null selama belum ada.
     */
    $routeIfReady = fn (string $name, array $parameters = []): ?string => \Illuminate\Support\Facades\Route::has($name) ? route($name, $parameters) : null;
    $pendingButtonClass = 'inline-flex h-12 cursor-not-allowed items-center justify-center gap-2 rounded-pill px-6 text-ui-button font-semibold leading-none opacity-50';

    $manualBaseQuery = $manualForm ? array_filter([
        'modal' => 'tambah',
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

    $formatJam = fn (?string $jam): string => $jam ? str_replace(':', '.', substr($jam, 0, 5)) : '-';
    $formatRupiah = fn (int|float|null $nominal): string => 'Rp ' . number_format((int) $nominal, 0, ',', '.');

    $formatTanggalFilter = function (string $tanggal, bool $denganBulan = true): string {
        $date = \Illuminate\Support\Carbon::parse($tanggal)->locale('id');

        return $date->translatedFormat($denganBulan ? ($date->isCurrentYear() ? 'j M' : 'j M Y') : 'j');
    };
    ['date_from' => $dari, 'date_to' => $sampai] = $filters;
    $labelTanggal = match (true) {
        ! $dari && ! $sampai => 'Semua tanggal',
        ! $dari => 's.d. ' . $formatTanggalFilter($sampai),
        ! $sampai || $dari === $sampai => $formatTanggalFilter($dari),
        substr($dari, 0, 7) === substr($sampai, 0, 7) => $formatTanggalFilter($dari, false) . '–' . $formatTanggalFilter($sampai),
        default => $formatTanggalFilter($dari) . ' – ' . $formatTanggalFilter($sampai),
    };

    $eyebrowClass = 'text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary';
    $pillActiveClass = 'inline-flex h-10 items-center gap-2 rounded-pill border border-transparent bg-bg-inverse px-4 text-ui-label font-semibold text-text-inverse';
    $pillIdleClass = 'inline-flex h-10 items-center gap-2 rounded-pill border border-border-default bg-bg-surface px-4 text-ui-label font-semibold text-text-primary transition-colors hover:bg-bg-muted';
    $radioPillClass = 'inline-flex h-10 cursor-pointer select-none items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 text-ui-label font-semibold text-text-primary transition-colors hover:bg-bg-muted has-[:checked]:border-transparent has-[:checked]:bg-bg-inverse has-[:checked]:text-text-inverse has-[:disabled]:cursor-default has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-action-primary/40';
    $fieldLabelClass = 'mb-1.5 block text-dashboard-label font-semibold text-text-primary';
    $iconFieldClass = 'flex h-12 w-full items-center gap-3 rounded-lg border border-border-default bg-bg-surface px-4 text-text-tertiary focus-within:border-border-strong focus-within:ring-2 focus-within:ring-action-primary/30';
    $iconInputClass = 'w-full min-w-0 border-0 bg-transparent p-0 text-dashboard-body text-text-primary placeholder:text-text-tertiary read-only:text-text-secondary focus:outline-none focus:ring-0';
    $plainInputClass = 'h-12 w-full rounded-lg border border-border-default bg-bg-surface px-4 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
    $toolbarFieldClass = 'flex h-10 items-center gap-2.5 rounded-pill border border-border-default bg-bg-surface px-4 text-dashboard-body text-text-primary focus-within:border-border-strong';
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

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:px-8 md:py-8">
                <x-admin-topbar :date="now()->locale('id')->translatedFormat('l, j F Y')" />

                {{-- Judul & toolbar --}}
                <header class="flex flex-col gap-4 xl:flex-row xl:items-center xl:gap-2">
                    <div class="min-w-0 xl:mr-1 xl:flex-1">
                        <h1 class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">Reservasi</h1>
                        <p class="mt-0.5 truncate text-dashboard-body text-text-secondary">Klik baris untuk melihat detail dan verifikasi DP</p>
                    </div>

                    <form
                        method="GET"
                        action="{{ route('admin.reservasi.index') }}"
                        class="flex flex-wrap items-center gap-2 xl:flex-nowrap"
                    >
                        @if ($filters['status'])
                            <input type="hidden" name="status" value="{{ $filters['status'] }}">
                        @endif

                        <label class="{{ $toolbarFieldClass }} w-full sm:w-56">
                            <svg class="size-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m20 20-3.5-3.5" stroke-linecap="round" />
                            </svg>
                            <input
                                type="search"
                                name="q"
                                value="{{ $filters['q'] }}"
                                placeholder="Cari nama / no. reservasi"
                                aria-label="Cari nama atau nomor reservasi"
                                class="w-full min-w-0 border-0 bg-transparent p-0 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-0"
                            >
                        </label>

                        {{-- Filter tanggal: <details> bawaan HTML; lapisan before: pada summary menutup menu saat area luar diklik --}}
                        <details class="group relative">
                            <summary
                                aria-label="Filter tanggal: {{ $labelTanggal }}"
                                class="{{ $toolbarFieldClass }} cursor-pointer list-none select-none whitespace-nowrap font-medium transition-colors hover:bg-bg-muted focus-visible:border-border-strong focus-visible:outline-none group-open:border-border-strong group-open:before:fixed group-open:before:inset-0 group-open:before:z-20 group-open:before:cursor-default [&::-webkit-details-marker]:hidden"
                            >
                                <svg class="size-4 shrink-0 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="17" rx="2.5" />
                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                </svg>
                                <span>{{ $labelTanggal }}</span>
                                <svg class="size-4 shrink-0 text-text-secondary transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </summary>

                            <div class="absolute left-0 top-full z-30 mt-2 w-72 rounded-xl border border-border-default bg-bg-surface p-4 shadow-hero">
                                <label class="block">
                                    <span class="{{ $fieldLabelClass }}">Dari tanggal</span>
                                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="{{ $plainInputClass }}">
                                </label>
                                <label class="mt-3 block">
                                    <span class="{{ $fieldLabelClass }}">Sampai tanggal</span>
                                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="{{ $plainInputClass }}">
                                </label>
                                <p class="mt-2 text-ui-caption text-text-tertiary">Isi tanggal awal saja untuk melihat satu hari.</p>
                                <div class="mt-4 flex items-center justify-end gap-2">
                                    @if ($filters['date_from'] || $filters['date_to'])
                                        <a href="{{ route('admin.reservasi.index', array_filter(\Illuminate\Support\Arr::except($filters, ['date_from', 'date_to']))) }}" class="{{ $pillIdleClass }}">Hapus</a>
                                    @endif
                                    <button type="submit" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-pill bg-action-primary px-5 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover">Terapkan</button>
                                </div>
                            </div>
                        </details>

                        <label class="{{ $toolbarFieldClass }} pr-3">
                            <svg class="size-4 shrink-0 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M3 9.5 5 4h14l2 5.5a2.5 2.5 0 0 1-5 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-5 0Z" />
                                <path d="M5 11.5V20h14v-8.5" />
                            </svg>
                            <select
                                name="source"
                                aria-label="Filter sumber"
                                onchange="this.form.requestSubmit()"
                                class="min-w-0 cursor-pointer border-0 bg-transparent py-0 pl-0 pr-7 text-dashboard-body font-medium text-text-primary focus:outline-none focus:ring-0"
                            >
                                <option value="">Semua sumber</option>
                                @foreach (\App\Http\Controllers\Admin\ReservasiController::SOURCES as $key => $label)
                                    <option value="{{ $key }}" @selected($filters['source'] === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>

                        <button type="submit" class="sr-only">Terapkan filter</button>

                        @if (array_filter($filters))
                            <a href="{{ route('admin.reservasi.index') }}" class="px-1 text-dashboard-label font-semibold text-text-secondary underline hover:text-text-primary">
                                Reset
                            </a>
                        @endif
                    </form>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <a
                            href="{{ $openRekapUrl }}"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-pill bg-bg-inverse px-4 text-ui-button-sm font-semibold text-text-inverse transition-colors hover:bg-bg-inverse-raised"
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
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-pill bg-action-primary px-4 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover"
                        >
                            <span>Tambah reservasi</span>
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M12 5v14M5 12h14" stroke-linecap="round" />
                            </svg>
                        </a>
                    </div>
                </header>

                @if (session('success'))
                    <div role="status" class="rounded-lg bg-status-approved-bg px-4 py-3 text-dashboard-body font-medium text-status-approved-fg">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="rounded-lg bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg">
                        <p class="font-semibold">Periksa kembali isian reservasi:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Tabel daftar reservasi --}}
                <section aria-label="Tabel daftar reservasi" class="w-full overflow-hidden rounded-xl border border-border-default bg-bg-surface">
                    <div class="w-full overflow-x-auto">
                        <table class="w-full min-w-[960px] border-collapse text-left">
                            <thead>
                                <tr class="border-b border-border-default bg-bg-muted/60 {{ $eyebrowClass }}">
                                    <th scope="col" class="w-[84px] py-3.5 pl-4 pr-2 font-bold">No.</th>
                                    <th scope="col" class="px-4 py-3.5 font-bold">Pelanggan &amp; Hewan</th>
                                    <th scope="col" class="px-4 py-3.5 font-bold">Layanan</th>
                                    <th scope="col" class="px-4 py-3.5 font-bold">Jadwal</th>
                                    <th scope="col" class="px-4 py-3.5 font-bold">DP</th>
                                    <th scope="col" class="px-4 py-3.5 font-bold">Status</th>
                                    <th scope="col" class="px-4 py-3.5 font-bold">Batas Bayar</th>
                                    <th scope="col" class="w-24 py-3.5 pl-4 pr-6"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-default text-dashboard-body">
                                @forelse ($reservations as $res)
                                    @php
                                        $isHotel = $res->jenis_layanan === \App\Models\Reservation::LAYANAN_PET_HOTEL || $res->service?->category === 'pet-hotel';
                                        $detailUrl = route('admin.reservasi.index', array_merge(request()->query(), ['detail' => $res->id]));
                                        $sisaDetik = $res->batas_bayar_at ? (int) ceil(now()->diffInSeconds($res->batas_bayar_at, false)) : 0;
                                        $sisaMenit = (int) ceil($sisaDetik / 60);
                                    @endphp
                                    <tr
                                        onclick="window.location.href = this.dataset.href"
                                        data-href="{{ $detailUrl }}"
                                        @class(['cursor-pointer transition-colors hover:bg-bg-subtle', 'bg-brand-yellow-50' => $detail?->id === $res->id])
                                    >
                                        <td class="py-4 pl-4 pr-2 align-middle">
                                            <span class="block font-semibold text-text-primary">#{{ str_pad((string) $res->id, 4, '0', STR_PAD_LEFT) }}</span>
                                            @if ($res->sumber !== 'online')
                                                <span class="mt-1 inline-flex rounded-pill bg-brand-yellow-100 px-2 py-0.5 text-ui-caption font-medium text-text-primary">Manual</span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-4 align-middle">
                                            <div class="flex items-center gap-3">
                                                <span class="size-7 shrink-0 rounded-full bg-brand-yellow-50" aria-hidden="true"></span>
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-text-primary">{{ $res->nama_pemilik }}</p>
                                                    <p class="text-ui-caption text-text-tertiary">{{ $res->nama_hewan }} &middot; {{ ucfirst((string) $res->jenis_hewan) }}</p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-4 py-4 align-middle text-text-primary">
                                            {{ $isHotel ? 'Pet Hotel · ' . $res->jumlah_hari . ' mlm' : ($res->service?->name ?? 'Grooming') }}
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4 align-middle text-text-primary">
                                            @if ($isHotel && $res->tanggal_checkout)
                                                {{ $res->tanggal->format('j') }}&ndash;{{ $res->tanggal_checkout->locale('id')->translatedFormat('j M') }}
                                            @else
                                                {{ $res->tanggal->locale('id')->translatedFormat('j M') }} &middot; {{ $formatJam($res->jam) }}
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4 align-middle text-text-primary">
                                            {{ (int) $res->nominal_dp > 0 ? $formatRupiah($res->nominal_dp) : '–' }}
                                        </td>

                                        <td class="px-4 py-4 align-middle">
                                            <x-badge-status :status="$res->labelStatus()" class="whitespace-nowrap" />
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4 align-middle">
                                            @if ($res->status === \App\Models\Reservation::MENUNGGU_PEMBAYARAN && $sisaDetik > 0)
                                                <span class="font-semibold tabular-nums text-text-primary" data-sisa-detik="{{ $sisaDetik }}">{{ sprintf('%d:%02d tersisa', intdiv($sisaMenit, 60), $sisaMenit % 60) }}</span>
                                            @elseif ($res->status === \App\Models\Reservation::MENUNGGU_PEMBAYARAN && $res->batas_bayar_at)
                                                <span class="text-text-tertiary">Waktu habis</span>
                                            @elseif ($res->status === \App\Models\Reservation::DIBATALKAN && $res->dibatalkan_oleh === 'sistem')
                                                <span class="text-text-tertiary">Kedaluwarsa</span>
                                            @else
                                                <span class="text-text-tertiary">–</span>
                                            @endif
                                        </td>

                                        <td class="py-4 pl-4 pr-6 text-right align-middle">
                                            <a
                                                href="{{ $detailUrl }}"
                                                class="inline-flex items-center gap-2 text-ui-caption font-semibold text-text-primary hover:underline"
                                            >
                                                <span>Detail</span>
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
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

                {{-- Paginasi --}}
                <footer class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-ui-caption font-medium text-text-tertiary">
                        Menampilkan {{ $reservations->firstItem() ?? 0 }}&ndash;{{ $reservations->lastItem() ?? 0 }} dari {{ $reservations->total() }}
                    </p>

                    <div class="flex items-center gap-2">
                        @foreach ([
                            ['label' => 'Sebelumnya', 'url' => $reservations->previousPageUrl(), 'disabled' => $reservations->onFirstPage()],
                            ['label' => 'Berikutnya', 'url' => $reservations->nextPageUrl(), 'disabled' => ! $reservations->hasMorePages()],
                        ] as $pageLink)
                            <a
                                @if ($pageLink['url'] && ! $pageLink['disabled']) href="{{ $pageLink['url'] }}" @endif
                                @if ($pageLink['disabled']) aria-disabled="true" tabindex="-1" @endif
                                @class([
                                    'inline-flex h-10 items-center justify-center rounded-pill border-[1.5px] border-border-strong px-4 text-ui-button-sm font-semibold text-text-primary transition-colors hover:bg-bg-muted',
                                    'pointer-events-none opacity-40' => $pageLink['disabled'],
                                ])
                            >
                                {{ $pageLink['label'] }}
                            </a>
                        @endforeach
                    </div>
                </footer>
            </main>
        </div>

        {{-- ================= DRAWER DETAIL RESERVASI ================= --}}
        @if ($detail)
            @php
                $detailIsHotel = $detail->jenis_layanan === \App\Models\Reservation::LAYANAN_PET_HOTEL || $detail->service?->category === 'pet-hotel';
                $detailSourceLabel = \App\Http\Controllers\Admin\ReservasiController::SOURCES[$detail->sumber] ?? ucfirst((string) $detail->sumber);
                $detailCreatedAt = $detail->created_at;
                $formatWaktuRiwayat = fn (?\Carbon\CarbonInterface $waktu): string => match (true) {
                    $waktu === null => '–',
                    $detailCreatedAt && $waktu->isSameDay($detailCreatedAt) => $waktu->format('H.i'),
                    default => $waktu->locale('id')->translatedFormat('j M · H.i'),
                };
                $beratLabel = rtrim(rtrim(number_format((float) $detail->berat_kg, 2, ',', '.'), '0'), ',');
                $hewanLabel = collect([
                    $detail->nama_hewan,
                    ucfirst((string) $detail->jenis_hewan),
                    $detail->ras,
                    $detail->jenis_kelamin ? ucfirst((string) $detail->jenis_kelamin) : null,
                    $detail->umur,
                    $detail->berat_kg ? '± ' . $beratLabel . ' kg' : null,
                ])->filter()->implode(' · ');
                $isDibatalkan = $detail->status === \App\Models\Reservation::DIBATALKAN;
                $dpDisetujuiAt = $detail->disetujui_at ?? $detail->dp_dibayar_at;
                $riwayatStatus = [
                    ['label' => 'Reservasi dibuat · slot ditahan', 'waktu' => $detail->created_at, 'done' => true],
                    ['label' => 'Bukti DP diupload', 'waktu' => $detail->bukti_uploaded_at, 'done' => $detail->bukti_uploaded_at !== null],
                    ['label' => 'DP disetujui', 'waktu' => $dpDisetujuiAt, 'done' => $dpDisetujuiAt !== null],
                ];
                $riwayatStatus[] = $isDibatalkan
                    ? ['label' => 'Dibatalkan' . ($detail->alasan_batal ? ' · ' . $detail->alasan_batal : ''), 'waktu' => $detail->dibatalkan_at, 'done' => true]
                    : ['label' => 'Selesai · health report', 'waktu' => $detail->selesai_at, 'done' => $detail->selesai_at !== null];
                $rekeningToko = \App\Models\Setting::current()->bank_account;
                $detailUrlTanpaAksi = route('admin.reservasi.index', request()->except('aksi'));
                $actionUrl = fn (string $aksiBaru): string => route('admin.reservasi.index', array_merge(request()->except('aksi'), ['aksi' => $aksiBaru]));
                $skrining = [
                    ['Kondisi sehat', $detail->kondisi_sehat],
                    ['Kutu / caplak', $detail->ada_kutu],
                    ['Vaksin (≤ 1 tahun)', $detail->vaksin_valid],
                    ['Galak / agresif', $detail->galak_agresif],
                ];
            @endphp
            <div class="fixed inset-0 z-50 flex justify-end bg-bg-inverse/40">
                <a href="{{ $closeDetailUrl }}" aria-label="Tutup detail reservasi" class="flex-1"></a>

                <aside
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="detail-drawer-title"
                    class="flex h-full w-full max-w-[540px] flex-col bg-bg-surface shadow-xl"
                >
                    <header class="flex items-start justify-between gap-3 border-b border-border-default px-6 py-5">
                        <div>
                            <h2 id="detail-drawer-title" class="text-dashboard-section-title font-semibold text-text-primary">
                                Reservasi #{{ str_pad((string) $detail->id, 4, '0', STR_PAD_LEFT) }}
                            </h2>
                            <p class="mt-0.5 text-ui-caption text-text-tertiary">
                                Dibuat {{ $detail->created_at->locale('id')->translatedFormat('j M · H.i') }}
                                @if ($detail->sumber !== 'online')
                                    &middot; {{ $detailSourceLabel }}
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <x-badge-status :status="$detail->labelStatus()" />
                            <a
                                href="{{ $closeDetailUrl }}"
                                aria-label="Tutup"
                                class="grid size-8 place-items-center rounded-full border border-border-default text-text-primary transition-colors hover:bg-bg-muted"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" />
                                </svg>
                            </a>
                        </div>
                    </header>

                    <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5 text-dashboard-body">
                        @if (session('success'))
                            <p role="status" class="rounded-lg bg-status-approved-bg px-4 py-3 font-medium text-status-approved-fg">{{ session('success') }}</p>
                        @endif
                        @if ($errors->has('status'))
                            <p role="alert" class="rounded-lg bg-status-cancelled-bg px-4 py-3 font-medium text-status-cancelled-fg">{{ $errors->first('status') }}</p>
                        @endif

                        <section>
                            <h3 class="{{ $eyebrowClass }}">Pelanggan</h3>
                            <dl class="mt-2 grid grid-cols-[142px_1fr] gap-x-2 gap-y-2.5">
                                <dt class="text-text-tertiary">Nama</dt>
                                <dd class="font-semibold text-text-primary">{{ $detail->nama_pemilik }}</dd>
                                <dt class="text-text-tertiary">Email</dt>
                                <dd class="break-all font-semibold text-text-primary">{{ $detail->email_pemilik ?: '–' }}</dd>
                                <dt class="text-text-tertiary">No. HP</dt>
                                <dd class="font-semibold text-text-primary">{{ $detail->no_hp_pemilik ?: '–' }}</dd>
                            </dl>
                        </section>

                        <section>
                            <h3 class="{{ $eyebrowClass }}">Hewan &amp; Layanan</h3>
                            <dl class="mt-2 grid grid-cols-[142px_1fr] gap-x-2 gap-y-2.5">
                                <dt class="text-text-tertiary">Hewan</dt>
                                <dd class="font-semibold text-text-primary">{{ $hewanLabel }}</dd>
                                <dt class="text-text-tertiary">{{ $detailIsHotel ? 'Layanan' : 'Paket' }}</dt>
                                <dd class="font-semibold text-text-primary">{{ $detailIsHotel ? 'Pet Hotel · ' . $detail->jumlah_hari . ' malam' : ($detail->service?->name ?? 'Grooming') }}</dd>
                                <dt class="text-text-tertiary">Jadwal</dt>
                                <dd class="font-semibold text-text-primary">
                                    @if ($detailIsHotel && $detail->tanggal_checkout)
                                        {{ $detail->tanggal->locale('id')->translatedFormat('j M') }} &rarr; {{ $detail->tanggal_checkout->locale('id')->translatedFormat('j M Y') }}
                                        @if ($detail->jam_checkout)
                                            &middot; check-out {{ $formatJam($detail->jam_checkout) }}
                                        @endif
                                    @else
                                        {{ $detail->tanggal->locale('id')->translatedFormat('l, j M') }} &middot; {{ $formatJam($detail->jam) }}
                                    @endif
                                </dd>
                            </dl>
                        </section>

                        <section>
                            <h3 class="{{ $eyebrowClass }}">Skrining &amp; Catatan</h3>
                            <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-2.5">
                                @foreach ($skrining as [$labelSkrining, $nilaiSkrining])
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-text-secondary">{{ $labelSkrining }}</dt>
                                        <dd class="font-semibold text-text-primary">{{ $nilaiSkrining ? 'Ya' : 'Tidak' }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                            <p class="mt-2.5 text-ui-caption text-text-tertiary">
                                Catatan pelanggan: {{ $detail->catatan_pemilik ?: '–' }}
                            </p>
                        </section>

                        <section>
                            <h3 class="{{ $eyebrowClass }}">Pembayaran DP</h3>

                            @if ($isDibatalkan)
                                <p class="mt-2 flex items-start gap-2 rounded-lg bg-status-cancelled-bg px-4 py-3 font-semibold text-status-cancelled-fg">
                                    <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="m5.6 5.6 12.8 12.8" stroke-linecap="round" /></svg>
                                    <span>
                                        @if ($detail->dibatalkan_oleh === 'sistem')
                                            Dibatalkan otomatis &middot; DP tidak masuk sampai batas bayar
                                        @else
                                            Dibatalkan {{ $detail->dibatalkan_oleh ?? 'admin' }}{{ $detail->dibatalkan_at ? ' ' . $detail->dibatalkan_at->locale('id')->translatedFormat('j M · H.i') : '' }}{{ $detail->status_refund === 'perlu_refund_manual' ? ' · DP perlu dikembalikan' : '' }}
                                        @endif
                                    </span>
                                </p>
                            @elseif ($detail->status === \App\Models\Reservation::MENUNGGU_PEMBAYARAN)
                                <div class="mt-2 rounded-lg bg-status-waiting-bg px-4 py-3 text-status-waiting-fg">
                                    @if ($detail->ditolak_at)
                                        <p class="font-semibold">Bukti DP ditolak{{ $detail->alasan_tolak_bukti ? ' · ' . $detail->alasan_tolak_bukti : '' }}</p>
                                        <p class="mt-1">{{ $detail->catatan_tolak_bukti }}</p>
                                    @elseif ($detail->sumber !== 'online')
                                        <p class="font-semibold">Belum ada pembayaran</p>
                                        <p class="mt-1">Reservasi {{ $detail->sumber === 'telepon' ? 'telepon' : 'manual' }} tidak upload bukti lewat sistem. Klik "Tandai sudah bayar" saat DP diterima, tunai atau transfer dengan bukti via WhatsApp.</p>
                                    @else
                                        <p class="font-semibold">Menunggu pelanggan membayar DP</p>
                                        <p class="mt-1">Pelanggan belum upload bukti. Klik "Tandai sudah bayar" bila DP diterima di luar sistem.</p>
                                    @endif
                                </div>
                            @endif

                            @if ($dpDisetujuiAt && ! $isDibatalkan)
                                <p class="mt-2 flex items-center gap-2 rounded-lg bg-status-approved-bg px-4 py-3 font-semibold text-status-approved-fg">
                                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9" />
                                        <path d="m8.5 12 2.5 2.5 4.5-5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <span>
                                        DP disetujui {{ $dpDisetujuiAt->locale('id')->translatedFormat('j M · H.i') }}
                                        @if ($detail->disetujui_oleh)
                                            oleh {{ $detail->disetujui_oleh }}
                                        @endif
                                    </span>
                                </p>
                            @endif

                            <dl class="mt-2 grid grid-cols-[142px_1fr] gap-x-2 gap-y-2.5">
                                <dt class="text-text-tertiary">Estimasi total</dt>
                                <dd class="font-semibold text-text-primary">{{ $formatRupiah($detail->total_biaya) }}</dd>
                                <dt class="text-text-tertiary">DP</dt>
                                <dd class="font-semibold text-text-primary">{{ $formatRupiah($detail->nominal_dp) }}</dd>
                                <dt class="text-text-tertiary">Sisa bayar</dt>
                                <dd class="font-semibold text-text-primary">{{ $formatRupiah($detail->sisa_bayar) }}</dd>
                                <dt class="text-text-tertiary">Metode</dt>
                                <dd class="font-semibold text-text-primary">{{ \App\Http\Controllers\Admin\ReservasiController::PAYMENT_METHODS[$detail->metode_bayar] ?? '–' }}</dd>
                                @if ($rekeningToko && $detail->metode_bayar !== 'tunai')
                                    <dt class="text-text-tertiary">Ke rekening</dt>
                                    <dd class="font-semibold text-text-primary">{{ $rekeningToko }}</dd>
                                @endif
                                @if ($detail->status === \App\Models\Reservation::MENUNGGU_PEMBAYARAN && $detail->batas_bayar_at)
                                    <dt class="text-text-tertiary">Batas bayar</dt>
                                    <dd class="font-semibold text-text-primary">{{ $detail->batas_bayar_at->locale('id')->translatedFormat('j M · H.i') }}</dd>
                                @endif
                            </dl>

                            @if ($detail->bukti_path && $detail->status === \App\Models\Reservation::MENUNGGU_VERIFIKASI)
                                <div class="mt-4 flex gap-4 rounded-xl border border-border-default p-3">
                                    <a
                                        href="{{ asset($detail->bukti_path) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="grid h-[150px] w-[120px] shrink-0 place-items-center overflow-hidden rounded-lg bg-brand-yellow-50 text-ui-caption text-text-tertiary"
                                    >
                                        <img src="{{ asset($detail->bukti_path) }}" alt="Bukti transfer DP" class="size-full object-cover">
                                    </a>
                                    <dl class="grid flex-1 grid-cols-[1fr_auto] content-start gap-x-3 gap-y-2.5 py-1 sm:grid-cols-[122px_1fr]">
                                        <dt class="text-text-tertiary">Diupload</dt>
                                        <dd class="font-semibold text-text-primary">{{ $detail->bukti_uploaded_at?->locale('id')->translatedFormat('j M · H.i') ?? '–' }}</dd>
                                        <dt class="text-text-tertiary">Nama pengirim</dt>
                                        <dd class="font-semibold text-text-primary">{{ $detail->nama_pengirim ?: '–' }}</dd>
                                        <dt class="text-text-tertiary">Bank pengirim</dt>
                                        <dd class="font-semibold text-text-primary">{{ $detail->bank_pengirim ?: '–' }}</dd>
                                        <dt class="text-text-tertiary">Nominal</dt>
                                        <dd class="font-semibold text-text-primary">{{ $formatRupiah($detail->nominal_dp) }}</dd>
                                    </dl>
                                </div>
                            @elseif ($detail->bukti_path)
                                <a
                                    href="{{ asset($detail->bukti_path) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="mt-3 inline-flex items-center gap-1.5 font-semibold text-text-primary underline underline-offset-2"
                                >
                                    Lihat bukti transfer
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </a>
                            @endif
                        </section>

                        <section>
                            <h3 class="{{ $eyebrowClass }}">Riwayat Status</h3>
                            <ol class="mt-2 space-y-2.5">
                                @foreach ($riwayatStatus as $langkah)
                                    <li class="flex items-center gap-3">
                                        <span @class([
                                            'size-2.5 shrink-0 rounded-full',
                                            'bg-bg-inverse' => $langkah['done'],
                                            'border-[1.5px] border-border-strong' => ! $langkah['done'],
                                        ]) aria-hidden="true"></span>
                                        <span @class(['flex-1', 'text-text-primary' => $langkah['done'], 'text-text-tertiary' => ! $langkah['done']])>
                                            {{ $langkah['label'] }}
                                        </span>
                                        <span class="text-ui-caption text-text-tertiary">{{ $langkah['done'] ? $formatWaktuRiwayat($langkah['waktu']) : '–' }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    </div>

                    <footer class="flex flex-wrap justify-end gap-3 border-t border-border-default px-6 py-4">
                        @if ($detail->status === \App\Models\Reservation::MENUNGGU_VERIFIKASI)
                            <x-button variant="ghost" size="md" :href="$actionUrl('tolak')" class="flex-1">Tolak</x-button>
                            <form method="POST" action="{{ route('admin.reservasi.setujui', $detail) }}" class="flex flex-1">
                                @csrf
                                @method('PATCH')
                                <x-button variant="primary" size="md" type="submit" class="flex-1">Setujui DP</x-button>
                            </form>
                        @elseif ($detail->status === \App\Models\Reservation::MENUNGGU_PEMBAYARAN)
                            <x-button variant="ghost" size="md" :href="$actionUrl('batal')" class="flex-1">Batalkan</x-button>
                            <x-button variant="primary" size="md" :href="$actionUrl('bayar')" class="flex-1">Tandai sudah bayar</x-button>
                        @elseif ($detail->status === \App\Models\Reservation::DISETUJUI)
                            <x-button variant="ghost" size="md" :href="$actionUrl('batal')">Batalkan</x-button>
                            @if ($detail->hasServiceDayArrived())
                                <form method="POST" action="{{ route('admin.reservasi.selesai', $detail) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button variant="primary" size="md" type="submit">
                                        Tandai selesai &amp; isi report
                                        <x-slot:icon>
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="m8.5 12 2.5 2.5 4.5-5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        </x-slot:icon>
                                    </x-button>
                                </form>
                            @else
                                <span role="button" aria-disabled="true" title="Layanan belum dimulai" class="{{ $pendingButtonClass }} bg-action-primary text-action-on-primary">Bisa ditandai selesai mulai {{ $detail->tanggal->locale('id')->translatedFormat('j M') }}</span>
                            @endif
                        @elseif ($detail->status === \App\Models\Reservation::SELESAI)
                            @php
                                $healthReport = $detail->healthReport;
                                $unduhCardUrl = $healthReport ? $routeIfReady('admin.health-report.download', ['healthReport' => $healthReport]) : null;
                                $lihatCardUrl = $healthReport ? $routeIfReady('admin.health-report.show', ['healthReport' => $healthReport]) : null;
                            @endphp
                            @if ($unduhCardUrl)
                                <x-button variant="ghost" size="md" :href="$unduhCardUrl">Unduh card</x-button>
                            @else
                                <span role="button" aria-disabled="true" title="Menunggu modul Health Report" class="{{ $pendingButtonClass }} border-[1.5px] border-border-strong text-text-primary">Unduh card</span>
                            @endif
                            @if ($lihatCardUrl)
                                <x-button variant="primary" size="md" :href="$lihatCardUrl">Lihat card</x-button>
                            @else
                                <x-button variant="primary" size="md" :href="route('admin.health-report.index', ['modal' => 'isi', 'reservation_id' => $detail->id])">Isi report</x-button>
                            @endif
                        @else
                            <a href="{{ $closeDetailUrl }}" class="inline-flex h-12 items-center justify-center rounded-pill bg-bg-inverse px-6 text-ui-button font-semibold leading-none text-text-inverse transition-colors hover:bg-bg-inverse-raised">Tutup</a>
                        @endif
                    </footer>
                </aside>
            </div>

            {{-- ================= MODAL AKSI RESERVASI (tolak / tandai bayar / batalkan) ================= --}}
            @if ($aksi)
                @php
                    $nomorDetail = '#' . str_pad((string) $detail->id, 4, '0', STR_PAD_LEFT);
                    $dpLabel = $formatRupiah($detail->nominal_dp);
                    $choiceCardClass = 'flex cursor-pointer gap-3 rounded-xl border border-border-default bg-bg-surface p-4 transition-colors hover:bg-bg-subtle has-[:checked]:border-[1.5px] has-[:checked]:border-border-strong has-[:checked]:bg-bg-muted has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-action-primary/40';
                    $reasonChipClass = 'inline-flex h-8 cursor-pointer items-center rounded-pill border border-border-default bg-bg-surface px-3 text-ui-caption font-medium text-text-primary transition-colors hover:bg-bg-muted has-[:checked]:border-transparent has-[:checked]:bg-bg-inverse has-[:checked]:text-text-inverse';
                    $textareaClass = 'mt-2 block min-h-24 w-full rounded-lg border-[1.5px] border-border-strong bg-bg-surface px-4 py-3 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-2 focus:ring-action-primary/30';
                    $aksiConfig = match ($aksi) {
                        'tolak' => [
                            'title' => "Tolak pembayaran {$nomorDetail}?",
                            'subtitle' => 'Pilih tindakannya. Pelanggan bisa melihat hasilnya di halaman Riwayat.',
                            'tone' => 'danger',
                            'action' => route('admin.reservasi.tolak', $detail),
                            'submit' => 'Tolak & kirim',
                            'cancel' => 'Batal',
                        ],
                        'bayar' => [
                            'title' => "Tandai DP {$nomorDetail} sudah dibayar?",
                            'subtitle' => 'Status langsung jadi Disetujui dan slot terkunci. Tercatat atas nama admin yang login.',
                            'tone' => 'success',
                            'action' => route('admin.reservasi.tandai-bayar', $detail),
                            'submit' => 'Simpan & setujui',
                            'cancel' => 'Batal',
                        ],
                        'batal' => [
                            'title' => "Batalkan reservasi {$nomorDetail}?",
                            'subtitle' => 'Slot dibuka lagi dan status jadi Dibatalkan. Pelanggan bisa melihatnya di halaman Riwayat.',
                            'tone' => 'danger',
                            'action' => route('admin.reservasi.batalkan', $detail),
                            'submit' => 'Batalkan reservasi',
                            'cancel' => 'Kembali',
                        ],
                    };
                    $reasonTemplates = match ($aksi) {
                        'tolak' => [
                            'Nominal tidak sesuai DP' => "Nominal transfer tidak sesuai DP {$dpLabel}. Mohon upload ulang bukti transfer yang sesuai.",
                            'Bukti tidak terbaca' => 'Bukti transfer tidak terbaca. Mohon upload ulang foto atau screenshot yang jelas.',
                            'Rekening tujuan salah' => 'Transfer masuk ke rekening yang salah. Mohon transfer ke ' . ($rekeningToko ?: 'rekening Hugo Petshop') . ' lalu upload ulang bukti.',
                        ],
                        'batal' => [
                            'Permintaan pelanggan' => 'Pelanggan minta batal.',
                            'Anabul sakit' => 'Anabul sedang sakit sehingga reservasi dibatalkan.',
                            'Toko tutup' => 'Hugo Petshop tutup pada jadwal ini sehingga reservasi dibatalkan.',
                        ],
                        default => [],
                    };
                @endphp
                <div class="fixed inset-0 z-[60] grid place-items-center overflow-y-auto bg-bg-inverse/40 p-4">
                    <a href="{{ $detailUrlTanpaAksi }}" aria-label="Tutup" class="absolute inset-0"></a>

                    <section role="dialog" aria-modal="true" aria-labelledby="aksi-modal-title" class="relative w-full max-w-[520px] rounded-2xl bg-bg-surface p-6 shadow-xl">
                        <header class="flex items-start gap-3">
                            <span @class([
                                'grid size-12 shrink-0 place-items-center rounded-full',
                                'bg-status-cancelled-bg text-status-cancelled-fg' => $aksiConfig['tone'] === 'danger',
                                'bg-status-approved-bg text-status-approved-fg' => $aksiConfig['tone'] === 'success',
                            ]) aria-hidden="true">
                                @if ($aksiConfig['tone'] === 'danger')
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9" /><path d="M12 7.5v5.5" stroke-linecap="round" /><circle cx="12" cy="16.3" r=".6" fill="currentColor" /></svg>
                                @else
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9" /><path d="m8.5 12 2.5 2.5 4.5-5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                @endif
                            </span>
                            <div class="flex-1">
                                <h2 id="aksi-modal-title" class="text-dashboard-section-title font-semibold text-text-primary">{{ $aksiConfig['title'] }}</h2>
                                <p class="mt-1 text-dashboard-body text-text-secondary">{{ $aksiConfig['subtitle'] }}</p>
                            </div>
                            <a href="{{ $detailUrlTanpaAksi }}" aria-label="Tutup" class="grid size-8 place-items-center rounded-full text-text-primary hover:bg-bg-muted">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                            </a>
                        </header>

                        <form method="POST" action="{{ $aksiConfig['action'] }}" enctype="multipart/form-data" class="mt-5 space-y-4" data-aksi-form>
                            @csrf
                            @method('PATCH')

                            @if ($errors->any() && ! $errors->has('status'))
                                <div role="alert" class="rounded-lg bg-status-cancelled-bg px-4 py-3 text-dashboard-label text-status-cancelled-fg">
                                    @foreach ($errors->all() as $error)
                                        <p>{{ $error }}</p>
                                    @endforeach
                                </div>
                            @endif

                            @php
                                $choices = match ($aksi) {
                                    'tolak' => ['name' => 'tindakan', 'default' => 'upload_ulang', 'options' => [
                                        'upload_ulang' => ['Tolak bukti, minta upload ulang', 'Status kembali ke Menunggu Pembayaran. Pelanggan mengunggah bukti baru.', 'retry'],
                                        'batalkan' => ['Batalkan reservasi', 'Status jadi Dibatalkan dan slot dibuka lagi untuk pelanggan lain.', 'ban'],
                                    ]],
                                    'bayar' => ['name' => 'metode', 'default' => 'tunai', 'options' => [
                                        'tunai' => ['Tunai di tempat', 'Pelanggan bayar langsung di kasir Hugo.', 'store'],
                                        'transfer' => ['Transfer (bukti via WhatsApp)', 'Isi nama dan bank pengirim, upload bukti kalau ada.', 'check'],
                                    ]],
                                    'batal' => ['name' => 'dp', 'default' => 'dikembalikan', 'options' => [
                                        'dikembalikan' => ['DP dikembalikan', 'Admin transfer balik DP ke pelanggan.', 'retry'],
                                        'hangus' => ['DP hangus', 'DP tidak dikembalikan sesuai aturan pembatalan.', 'ban'],
                                    ]],
                                };
                                $pilihanTerpilih = old($choices['name'], $choices['default']);
                            @endphp

                            <div class="space-y-2.5" role="radiogroup">
                                @foreach ($choices['options'] as $value => [$judul, $keterangan, $ikon])
                                    <label class="{{ $choiceCardClass }}">
                                        <input type="radio" name="{{ $choices['name'] }}" value="{{ $value }}" @checked($pilihanTerpilih === $value) class="mt-0.5 size-5 shrink-0 cursor-pointer accent-bg-inverse">
                                        <span>
                                            <span class="flex items-center gap-2 font-semibold text-text-primary">
                                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                    @switch($ikon)
                                                        @case('retry')
                                                            <path d="M4 12a8 8 0 1 0 2.4-5.7M4 4v4h4" stroke-linecap="round" stroke-linejoin="round" />
                                                            @break
                                                        @case('ban')
                                                            <circle cx="12" cy="12" r="9" /><path d="m5.6 5.6 12.8 12.8" stroke-linecap="round" />
                                                            @break
                                                        @case('store')
                                                            <path d="M3 9.5 5 4h14l2 5.5a2.5 2.5 0 0 1-5 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-5 0Z" /><path d="M5 11.5V20h14v-8.5" />
                                                            @break
                                                        @default
                                                            <circle cx="12" cy="12" r="9" /><path d="m8.5 12 2.5 2.5 4.5-5" stroke-linecap="round" stroke-linejoin="round" />
                                                    @endswitch
                                                </svg>
                                                {{ $judul }}
                                            </span>
                                            <span class="mt-1 block text-ui-caption text-text-secondary">{{ $keterangan }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            @if ($aksi === 'bayar')
                                <div class="space-y-3" data-transfer-detail>
                                    <p class="text-dashboard-label font-semibold text-text-primary">Detail transfer</p>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="bayar-nama-pengirim" class="{{ $fieldLabelClass }}">Nama pengirim</label>
                                            <div class="{{ $iconFieldClass }}">
                                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="8" r="4" /><path d="M4 20c1.5-3.5 4.5-5 8-5s6.5 1.5 8 5" stroke-linecap="round" /></svg>
                                                <input id="bayar-nama-pengirim" type="text" name="nama_pengirim" value="{{ old('nama_pengirim', $detail->nama_pemilik) }}" placeholder="Nama di rekening" class="{{ $iconInputClass }}">
                                            </div>
                                        </div>
                                        <div>
                                            <label for="bayar-bank-pengirim" class="{{ $fieldLabelClass }}">Bank pengirim</label>
                                            <div class="{{ $iconFieldClass }}">
                                                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 9.5 5 4h14l2 5.5a2.5 2.5 0 0 1-5 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-5 0Z" /><path d="M5 11.5V20h14v-8.5" /></svg>
                                                <input id="bayar-bank-pengirim" type="text" name="bank_pengirim" value="{{ old('bank_pengirim') }}" placeholder="BCA / BRI / ..." class="{{ $iconInputClass }}">
                                            </div>
                                        </div>
                                    </div>
                                    <label class="block cursor-pointer rounded-xl border-[1.5px] border-dashed border-border-strong px-4 py-5 text-dashboard-body text-text-primary hover:bg-bg-subtle">
                                        <input type="file" name="bukti_bayar" accept="image/png,image/jpeg" class="sr-only" data-file-input>
                                        <span data-file-label>+ Upload bukti transfer (opsional) &middot; foto/screenshot dari WhatsApp</span>
                                    </label>
                                    <p class="text-ui-caption text-text-tertiary">Pastikan nominal sesuai DP {{ $dpLabel }}. Bukti bisa ditambah belakangan.</p>
                                </div>
                            @else
                                @php
                                    $reasonField = $aksi === 'tolak' ? 'catatan' : 'alasan_batal';
                                    $reasonChosen = old('alasan', old('alasan_kategori'));
                                @endphp
                                <fieldset>
                                    <legend class="text-dashboard-label font-semibold text-text-primary">
                                        Alasan {{ $aksi === 'tolak' ? 'penolakan' : 'pembatalan' }} <span class="text-status-cancelled-fg">*</span>
                                    </legend>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($reasonTemplates as $reasonLabel => $reasonText)
                                            <label class="{{ $reasonChipClass }}">
                                                <input type="radio" name="{{ $aksi === 'tolak' ? 'alasan' : 'alasan_kategori' }}" value="{{ $reasonLabel }}" data-reason-template="{{ $reasonText }}" @checked($reasonChosen === $reasonLabel) class="sr-only">
                                                {{ $reasonLabel }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <label for="aksi-alasan" class="sr-only">Tulis alasan</label>
                                    <textarea id="aksi-alasan" name="{{ $reasonField }}" required rows="3" placeholder="Tulis alasan untuk pelanggan" class="{{ $textareaClass }}" data-reason-text>{{ old($reasonField) }}</textarea>
                                    <p class="mt-1.5 text-ui-caption text-text-tertiary">Wajib diisi. Alasan ini ikut dikirim ke pelanggan.</p>
                                </fieldset>
                            @endif

                            <div class="flex justify-end gap-2 pt-1">
                                <x-button variant="ghost" size="md" :href="$detailUrlTanpaAksi">{{ $aksiConfig['cancel'] }}</x-button>
                                <x-button variant="primary" size="md" type="submit">{{ $aksiConfig['submit'] }}</x-button>
                            </div>
                        </form>
                    </section>
                </div>

                <script>
                    (() => {
                        const form = document.querySelector('[data-aksi-form]');
                        const reasonText = form.querySelector('[data-reason-text]');
                        const templates = [...form.querySelectorAll('[data-reason-template]')].map((input) => input.dataset.reasonTemplate);

                        form.querySelectorAll('[data-reason-template]').forEach((input) => {
                            input.addEventListener('change', () => {
                                if (reasonText.value.trim() === '' || templates.includes(reasonText.value.trim())) {
                                    reasonText.value = input.dataset.reasonTemplate;
                                }

                                reasonText.focus();
                            });
                        });

                        const transferDetail = form.querySelector('[data-transfer-detail]');

                        if (transferDetail) {
                            const syncTransferDetail = () => {
                                transferDetail.hidden = form.querySelector('input[name="metode"]:checked')?.value !== 'transfer';
                            };

                            form.querySelectorAll('input[name="metode"]').forEach((input) => input.addEventListener('change', syncTransferDetail));
                            syncTransferDetail();

                            const fileInput = form.querySelector('[data-file-input]');
                            fileInput.addEventListener('change', () => {
                                if (fileInput.files.length > 0) {
                                    form.querySelector('[data-file-label]').textContent = fileInput.files[0].name;
                                }
                            });
                        }
                    })();
                </script>
            @endif
        @endif

        {{-- ================= PANEL REKAP DATA (tanpa JavaScript) ================= --}}
        @if ($modal === 'rekap' && $rekap)
            @php
                $rekapBaseQuery = array_merge(request()->except(['rentang', 'rekap_dari', 'rekap_sampai']), ['modal' => 'rekap', 'kategori' => $rekap['kategori'] ?: ['']]);
                $rekapPresets = ['hari_ini' => 'Hari ini', 'minggu_ini' => 'Minggu ini', 'bulan_ini' => 'Bulan ini'];
                $rekapDateFieldClass = 'flex h-11 flex-1 items-center gap-2.5 rounded-pill border border-border-default bg-brand-yellow-50 px-4 focus-within:border-border-strong';
            @endphp
            <div class="fixed inset-0 z-50 flex justify-end bg-bg-inverse/40">
                <a href="{{ $closeModalUrl }}" aria-label="Tutup rekap data" class="flex-1"></a>

                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="rekap-modal-title"
                    class="flex h-full w-full max-w-[520px] flex-col bg-bg-surface shadow-xl"
                >
                    <header class="flex items-start gap-3 border-b border-border-default px-6 py-5">
                        <span class="grid size-12 shrink-0 place-items-center rounded-full bg-status-approved-bg text-status-approved-fg" aria-hidden="true">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-linejoin="round" />
                                <polyline points="14 2 14 8 20 8" stroke-linejoin="round" />
                                <text x="12" y="17.5" text-anchor="middle" fill="currentColor" stroke="none" font-size="6.2" font-weight="700" font-family="sans-serif">XLS</text>
                            </svg>
                        </span>
                        <div class="flex-1">
                            <h2 id="rekap-modal-title" class="text-dashboard-section-title font-semibold text-text-primary">Rekap data</h2>
                            <p class="text-ui-caption text-text-secondary">File .xlsx, atau .pdf</p>
                        </div>
                        <a href="{{ $closeModalUrl }}" aria-label="Tutup" class="grid size-8 place-items-center rounded-full text-text-primary hover:bg-bg-muted">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                        </a>
                    </header>

                    <form method="GET" action="{{ route('admin.reservasi.index') }}" class="flex min-h-0 flex-1 flex-col">
                        <input type="hidden" name="modal" value="rekap">
                        @foreach (array_filter($filters) as $filterName => $filterValue)
                            <input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
                        @endforeach
                        {{-- Nilai kosong: bila semua kategori tidak dicentang, jumlahnya 0 (bukan kembali ke semua kategori). --}}
                        <input type="hidden" name="kategori[]" value="">

                        <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
                            @error('rekap')
                                <p role="alert" class="rounded-lg bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg">{{ $message }}</p>
                            @enderror

                            <section class="space-y-2">
                                <h3 class="{{ $eyebrowClass }}">Rentang tanggal</h3>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($rekapPresets as $presetKey => $presetLabel)
                                        <a href="{{ route('admin.reservasi.index', array_merge($rekapBaseQuery, ['rentang' => $presetKey])) }}" class="{{ $rekap['preset'] === $presetKey ? $pillActiveClass : $pillIdleClass }}">
                                            {{ $presetLabel }}
                                        </a>
                                    @endforeach
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="{{ $rekapDateFieldClass }}">
                                        <svg class="size-5 shrink-0 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2.5" /><path d="M16 2v4M8 2v4M3 10h18" /></svg>
                                        <span class="sr-only">Dari tanggal</span>
                                        <input type="date" name="rekap_dari" value="{{ $rekap['date_from'] }}" class="w-full min-w-0 border-0 bg-transparent p-0 text-dashboard-body text-text-primary focus:outline-none focus:ring-0">
                                    </label>
                                    <span class="text-text-tertiary" aria-hidden="true">–</span>
                                    <label class="{{ $rekapDateFieldClass }}">
                                        <svg class="size-5 shrink-0 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2.5" /><path d="M16 2v4M8 2v4M3 10h18" /></svg>
                                        <span class="sr-only">Sampai tanggal</span>
                                        <input type="date" name="rekap_sampai" value="{{ $rekap['date_to'] }}" class="w-full min-w-0 border-0 bg-transparent p-0 text-dashboard-body text-text-primary focus:outline-none focus:ring-0">
                                    </label>
                                </div>
                            </section>

                            <section class="space-y-2">
                                <h3 class="{{ $eyebrowClass }}">Kategori layanan</h3>
                                <div class="flex flex-wrap gap-5">
                                    @foreach ([\App\Models\Reservation::LAYANAN_GROOMING => 'Grooming', \App\Models\Reservation::LAYANAN_PET_HOTEL => 'Pet Hotel'] as $kategoriValue => $kategoriLabel)
                                        <label class="inline-flex cursor-pointer items-center gap-2 text-dashboard-body text-text-primary">
                                            <input type="checkbox" name="kategori[]" value="{{ $kategoriValue }}" @checked(in_array($kategoriValue, $rekap['kategori'], true)) class="size-5 cursor-pointer rounded accent-bg-inverse">
                                            {{ $kategoriLabel }}
                                        </label>
                                    @endforeach
                                </div>
                            </section>

                            <section class="space-y-1">
                                <h3 class="{{ $eyebrowClass }}">Isi file</h3>
                                <p class="text-ui-caption text-text-secondary">No. reservasi, tanggal &amp; jam, pelanggan, No. HP, hewan, paket, DP, status, sumber (online / manual).</p>
                            </section>

                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-bg-muted px-4 py-3">
                                <p class="font-semibold text-text-primary">{{ $rekap['count'] }} reservasi akan diexport</p>
                                <button type="submit" class="cursor-pointer text-dashboard-label font-semibold text-text-secondary underline hover:text-text-primary">
                                    Perbarui jumlah
                                </button>
                                <p class="w-full text-ui-caption text-text-tertiary">Klik "Perbarui jumlah" setelah mengganti tanggal atau kategori.</p>
                            </div>
                        </div>

                        <footer class="flex flex-wrap justify-end gap-2 border-t border-border-default px-6 py-4">
                            @foreach (['pdf' => ['Unduh .pdf', 'bg-[#ff5c5c] text-text-primary'], 'xlsx' => ['Unduh .xlsx', 'bg-[#5ef59a] text-text-primary']] as $formatValue => [$formatLabel, $formatClass])
                                <button
                                    type="submit"
                                    name="format"
                                    value="{{ $formatValue }}"
                                    formaction="{{ route('admin.rekap.export') }}"
                                    @disabled($rekap['count'] === 0)
                                    class="inline-flex h-12 cursor-pointer items-center gap-2 rounded-pill px-6 text-ui-button font-semibold leading-none transition hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-50 {{ $formatClass }}"
                                >
                                    {{ $formatLabel }}
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </button>
                            @endforeach
                            <x-button variant="ghost" size="md" :href="$closeModalUrl">Batal</x-button>
                        </footer>
                    </form>
                </section>
            </div>
        @endif

        {{-- ================= MODAL TAMBAH RESERVASI MANUAL ================= --}}
        @if ($modal === 'tambah' && $manualForm)
            @php
                $isGrooming = $manualForm['layanan'] === \App\Models\Reservation::LAYANAN_GROOMING;
                $skriningFields = [
                    ['name' => 'kondisi_sehat', 'label' => 'Kondisi sehat', 'default' => '1'],
                    ['name' => 'vaksin_valid', 'label' => 'Vaksin (≤ 1 tahun)', 'default' => '1'],
                    ['name' => 'ada_kutu', 'label' => 'Kutu / caplak', 'default' => '0'],
                    ['name' => 'galak_agresif', 'label' => 'Galak / agresif', 'default' => '0'],
                ];
                $pembayaranOptions = [
                    'tunai' => ['Bayar tunai', 'Tunai. Langsung Disetujui, slot terkunci.', 'check'],
                    'transfer' => ['Sudah transfer', 'Bukti dikirim via WA. Langsung Disetujui.', 'check'],
                    'belum' => ['Belum bayar', 'Menunggu Pembayaran. Tandai lunas dari detail reservasi.', 'clock'],
                ];
                $pembayaranTerpilih = old('pembayaran', request()->query('pembayaran', 'tunai'));
            @endphp
            <div class="fixed inset-0 z-50 flex justify-end bg-bg-inverse/40">
                <a href="{{ $closeModalUrl }}" aria-label="Tutup form tambah reservasi" class="flex-1"></a>

                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="manual-modal-title"
                    class="flex h-full w-full max-w-[640px] flex-col bg-bg-surface shadow-xl"
                >
                    <header class="flex items-start justify-between gap-3 border-b border-border-default px-6 py-5">
                        <div>
                            <h2 id="manual-modal-title" class="text-dashboard-section-title font-semibold text-text-primary">Tambah reservasi</h2>
                            <p class="mt-0.5 text-ui-caption text-text-tertiary">Untuk pelanggan yang datang langsung atau menelepon</p>
                        </div>

                        <a href="{{ $closeModalUrl }}" aria-label="Tutup" class="grid size-8 place-items-center rounded-full text-text-primary transition-colors hover:bg-bg-muted">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" />
                            </svg>
                        </a>
                    </header>

                    {{-- Form simpan; field-nya tersebar di bawah lewat atribut form="manual-store-form" --}}
                    <form id="manual-store-form" method="POST" action="{{ route('admin.reservasi.store') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="sumber" value="{{ $manualForm['sumber'] }}">
                        <input type="hidden" name="jenis_layanan" value="{{ $manualForm['layanan'] }}">
                        <input type="hidden" name="service_id" value="{{ $manualForm['selectedServiceId'] }}">
                        @if ($isGrooming)
                            <input type="hidden" name="tanggal" value="{{ $manualForm['tanggal'] }}">
                            <input type="hidden" name="jam" value="{{ $manualForm['jam'] }}">
                        @endif
                    </form>

                    <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
                        {{-- Sumber --}}
                        <section class="space-y-2">
                            <h3 class="{{ $eyebrowClass }}">Sumber</h3>
                            <div class="flex flex-wrap gap-2">
                                <a
                                    href="{{ $manualUrl(['sumber' => 'datang_langsung']) }}"
                                    data-keep-state
                                    class="{{ $manualForm['sumber'] === 'datang_langsung' ? $pillActiveClass : $pillIdleClass }}"
                                >
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path d="M3 9.5 5 4h14l2 5.5a2.5 2.5 0 0 1-5 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-4 0 2.5 2.5 0 0 1-5 0Z" />
                                        <path d="M5 11.5V20h14v-8.5" />
                                    </svg>
                                    Datang langsung
                                </a>
                                <a
                                    href="{{ $manualUrl(['sumber' => 'telepon']) }}"
                                    data-keep-state
                                    class="{{ $manualForm['sumber'] === 'telepon' ? $pillActiveClass : $pillIdleClass }}"
                                >
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path d="M5 4h3.5l1.8 4.5-2.3 1.4a11 11 0 0 0 6.1 6.1l1.4-2.3L20 15.5V19a1.5 1.5 0 0 1-1.6 1.5A16.5 16.5 0 0 1 3.5 5.6 1.5 1.5 0 0 1 5 4Z" stroke-linejoin="round" />
                                    </svg>
                                    Telepon
                                </a>
                            </div>
                        </section>

                        {{-- Pelanggan --}}
                        <section class="space-y-3">
                            <h3 class="{{ $eyebrowClass }}">Pelanggan</h3>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="post-nama-pemilik" class="{{ $fieldLabelClass }}">Nama</label>
                                    <div class="{{ $iconFieldClass }}">
                                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <circle cx="12" cy="8" r="4" />
                                            <path d="M4 20c1.5-3.5 4.5-5 8-5s6.5 1.5 8 5" stroke-linecap="round" />
                                        </svg>
                                        <input id="post-nama-pemilik" form="manual-store-form" type="text" name="nama_pemilik" value="{{ old('nama_pemilik', $manualForm['nama_pemilik']) }}" required placeholder="Nama pelanggan" class="{{ $iconInputClass }}">
                                    </div>
                                </div>
                                <div>
                                    <label for="post-hp-pemilik" class="{{ $fieldLabelClass }}">No. HP</label>
                                    <div class="{{ $iconFieldClass }}">
                                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M5 4h3.5l1.8 4.5-2.3 1.4a11 11 0 0 0 6.1 6.1l1.4-2.3L20 15.5V19a1.5 1.5 0 0 1-1.6 1.5A16.5 16.5 0 0 1 3.5 5.6 1.5 1.5 0 0 1 5 4Z" stroke-linejoin="round" />
                                        </svg>
                                        <input id="post-hp-pemilik" form="manual-store-form" type="tel" name="no_hp_pemilik" value="{{ old('no_hp_pemilik', $manualForm['no_hp_pemilik']) }}" required placeholder="08xx-xxxx-xxxx" class="{{ $iconInputClass }}">
                                    </div>
                                </div>
                                <div>
                                    <label for="post-email-pemilik" class="{{ $fieldLabelClass }}">Email (opsional)</label>
                                    <div class="{{ $iconFieldClass }}">
                                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <rect x="3" y="5" width="18" height="14" rx="2" />
                                            <path d="m3.5 6 8.5 7 8.5-7" stroke-linejoin="round" />
                                        </svg>
                                        <input id="post-email-pemilik" form="manual-store-form" type="email" name="email_pemilik" value="{{ old('email_pemilik', $manualForm['email_pemilik']) }}" placeholder="Kirim report" class="{{ $iconInputClass }}">
                                    </div>
                                </div>
                            </div>
                        </section>

                        {{-- Hewan --}}
                        <section class="space-y-3">
                            <h3 class="{{ $eyebrowClass }}">Hewan</h3>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                <div>
                                    <label for="post-nama-hewan" class="{{ $fieldLabelClass }}">Nama hewan</label>
                                    <div class="{{ $iconFieldClass }}">
                                        @include('admin.reservasi.partials.icon-paw')
                                        <input id="post-nama-hewan" form="manual-store-form" type="text" name="nama_hewan" value="{{ old('nama_hewan', $manualForm['nama_hewan']) }}" required placeholder="Momo" class="{{ $iconInputClass }}">
                                    </div>
                                </div>
                                <div>
                                    <label for="post-berat-kg" class="{{ $fieldLabelClass }}">Berat (kg)</label>
                                    <div class="{{ $iconFieldClass }}">
                                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M12 3v18M7 21h10M5 7h14M5 7l-3 7a3 3 0 0 0 6 0Zm14 0-3 7a3 3 0 0 0 6 0Z" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <input id="post-berat-kg" form="manual-store-form" type="number" step="0.1" min="0.1" name="berat_kg" value="{{ old('berat_kg', $manualForm['berat_kg']) }}" required class="{{ $iconInputClass }}">
                                    </div>
                                </div>
                                <div class="flex h-12 items-center gap-2" role="radiogroup" aria-label="Jenis hewan">
                                    @foreach (['anjing' => 'Anjing', 'kucing' => 'Kucing'] as $jenisValue => $jenisLabel)
                                        <label class="{{ $radioPillClass }}">
                                            <input type="radio" form="manual-store-form" name="jenis_hewan" value="{{ $jenisValue }}" class="sr-only" @checked(old('jenis_hewan', $manualForm['jenis_hewan']) === $jenisValue)>
                                            {{ $jenisLabel }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                <div>
                                    <label for="post-ras" class="{{ $fieldLabelClass }}">Ras</label>
                                    <div class="{{ $iconFieldClass }}">
                                        @include('admin.reservasi.partials.icon-paw')
                                        <input id="post-ras" form="manual-store-form" type="text" name="ras" value="{{ old('ras', $manualForm['ras']) }}" placeholder="Domestik" class="{{ $iconInputClass }}">
                                    </div>
                                </div>
                                <div>
                                    <label for="post-umur" class="{{ $fieldLabelClass }}">Umur</label>
                                    <div class="{{ $iconFieldClass }}">
                                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <rect x="3" y="4" width="18" height="17" rx="2.5" />
                                            <path d="M16 2v4M8 2v4M3 10h18" />
                                        </svg>
                                        <input id="post-umur" form="manual-store-form" type="text" name="umur" value="{{ old('umur', $manualForm['umur']) }}" placeholder="2 tahun 0 bulan" class="{{ $iconInputClass }}">
                                    </div>
                                </div>
                                <div class="flex h-12 items-center gap-2" role="radiogroup" aria-label="Jenis kelamin">
                                    @foreach (['jantan' => 'Jantan', 'betina' => 'Betina'] as $kelaminValue => $kelaminLabel)
                                        <label class="{{ $radioPillClass }}">
                                            <input type="radio" form="manual-store-form" name="jenis_kelamin" value="{{ $kelaminValue }}" class="sr-only" @checked(old('jenis_kelamin', $manualForm['jenis_kelamin']) === $kelaminValue)>
                                            {{ $kelaminLabel }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </section>

                        {{-- Skrining awal --}}
                        <section class="space-y-3">
                            <div>
                                <h3 class="{{ $eyebrowClass }}">Skrining Awal</h3>
                                <p class="mt-1 text-ui-caption text-text-secondary">Tanyakan saat telepon. Semua poin wajib dipilih Ya atau Tidak.</p>
                            </div>

                            <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2">
                                @foreach ($skriningFields as $field)
                                    @php
                                        $nilaiSkrining = (string) old($field['name'], request()->query($field['name'], $field['default']));
                                    @endphp
                                    <fieldset>
                                        <legend class="{{ $fieldLabelClass }}">{{ $field['label'] }}</legend>
                                        <div class="flex gap-2">
                                            @foreach (['1' => 'Ya', '0' => 'Tidak'] as $skriningValue => $skriningLabel)
                                                <label class="{{ $radioPillClass }}">
                                                    <input type="radio" form="manual-store-form" name="{{ $field['name'] }}" value="{{ $skriningValue }}" class="sr-only" @checked($nilaiSkrining === (string) $skriningValue)>
                                                    {{ $skriningLabel }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach
                            </div>

                            <div>
                                <label for="post-catatan" class="{{ $fieldLabelClass }}">Catatan pemilik (opsional)</label>
                                <div class="{{ $iconFieldClass }}">
                                    @include('admin.reservasi.partials.icon-paw')
                                    <input id="post-catatan" form="manual-store-form" type="text" name="catatan_pemilik" value="{{ old('catatan_pemilik', request()->query('catatan_pemilik')) }}" placeholder="Takut hair dryer, kulit agak sensitif" class="{{ $iconInputClass }}">
                                </div>
                            </div>
                        </section>

                        {{-- Layanan & jadwal --}}
                        <section class="space-y-3">
                            <h3 class="{{ $eyebrowClass }}">Layanan &amp; Jadwal</h3>

                            <div class="flex flex-wrap gap-2">
                                <a
                                    href="{{ $manualUrl(['layanan' => \App\Models\Reservation::LAYANAN_GROOMING, 'service_id' => $manualForm['groomingServices']->first()?->id, 'jam' => null]) }}"
                                    data-keep-state
                                    class="{{ $isGrooming ? $pillActiveClass : $pillIdleClass }}"
                                >Grooming</a>
                                <a
                                    href="{{ $manualUrl(['layanan' => \App\Models\Reservation::LAYANAN_PET_HOTEL, 'service_id' => $manualForm['hotelService']?->id, 'jam' => null]) }}"
                                    data-keep-state
                                    class="{{ ! $isGrooming ? $pillActiveClass : $pillIdleClass }}"
                                >Pet Hotel</a>
                            </div>

                            @if ($isGrooming)
                                <div class="space-y-2.5">
                                    @forelse ($manualForm['groomingServices'] as $srv)
                                        @php $isPaketTerpilih = $manualForm['selectedServiceId'] === $srv->id; @endphp
                                        <a
                                            href="{{ $manualUrl(['service_id' => $srv->id]) }}"
                                            data-keep-state
                                            aria-current="{{ $isPaketTerpilih ? 'true' : 'false' }}"
                                            @class([
                                                'flex items-start gap-3 rounded-xl px-4 py-3.5 transition-colors',
                                                'border-[1.5px] border-border-strong bg-bg-muted' => $isPaketTerpilih,
                                                'border border-border-default bg-bg-surface hover:bg-bg-subtle' => ! $isPaketTerpilih,
                                            ])
                                        >
                                            <span @class([
                                                'mt-0.5 grid size-5 shrink-0 place-items-center rounded-full border-[1.5px]',
                                                'border-border-strong' => $isPaketTerpilih,
                                                'border-border-default' => ! $isPaketTerpilih,
                                            ]) aria-hidden="true">
                                                @if ($isPaketTerpilih)
                                                    <span class="size-2.5 rounded-full bg-bg-inverse"></span>
                                                @endif
                                            </span>
                                            <span>
                                                <span class="block font-semibold text-text-primary">{{ $srv->name }}</span>
                                                <span class="mt-1 block text-ui-caption text-text-secondary">{{ $formatRupiah($srv->price) }} &middot; DP {{ $formatRupiah($srv->dp_amount) }}</span>
                                            </span>
                                        </a>
                                    @empty
                                        <p class="text-ui-caption text-text-tertiary">Belum ada paket grooming aktif.</p>
                                    @endforelse
                                </div>

                                <form method="GET" action="{{ route('admin.reservasi.index') }}" data-keep-state>
                                    @foreach ($manualBaseQuery as $qk => $qv)
                                        @if (! in_array($qk, ['tanggal', 'jam'], true))
                                            <input type="hidden" name="{{ $qk }}" value="{{ $qv }}">
                                        @endif
                                    @endforeach
                                    <label class="inline-flex h-10 items-center gap-2.5 rounded-pill border border-border-default bg-bg-surface px-4 focus-within:border-border-strong">
                                        <svg class="size-5 shrink-0 text-text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <rect x="3" y="4" width="18" height="17" rx="2.5" />
                                            <path d="M16 2v4M8 2v4M3 10h18" />
                                        </svg>
                                        <span class="sr-only">Tanggal grooming</span>
                                        <input type="date" name="tanggal" min="{{ today()->toDateString() }}" value="{{ $manualForm['tanggal'] }}" onchange="this.form.requestSubmit()" class="border-0 bg-transparent p-0 text-dashboard-body font-semibold text-text-primary focus:outline-none focus:ring-0">
                                    </label>
                                    <noscript>
                                        <button type="submit" class="{{ $pillIdleClass }} ml-2">Cek slot</button>
                                    </noscript>
                                </form>

                                @if ($manualForm['groomingAvailability']['tutup'])
                                    <p class="rounded-lg bg-status-cancelled-bg px-4 py-3 text-dashboard-label font-medium text-status-cancelled-fg">
                                        Grooming tutup pada tanggal ini{{ $manualForm['groomingAvailability']['alasan'] ? ': ' . $manualForm['groomingAvailability']['alasan'] : '' }}.
                                    </p>
                                @else
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($manualForm['groomingAvailability']['slot'] as $slot)
                                            @if ($slot['tersedia'])
                                                <a
                                                    href="{{ $manualUrl(['jam' => $slot['jam']]) }}"
                                                    data-keep-state
                                                    @class([
                                                        'flex h-14 min-w-[4.5rem] flex-col items-center justify-center rounded-pill px-4 transition-colors',
                                                        'bg-bg-inverse text-text-inverse' => $manualForm['jam'] === $slot['jam'],
                                                        'border border-border-default bg-bg-surface text-text-primary hover:bg-bg-muted' => $manualForm['jam'] !== $slot['jam'],
                                                    ])
                                                >
                                                    <span class="text-dashboard-body font-semibold leading-tight">{{ $slot['label'] }}</span>
                                                    <span @class(['text-ui-caption leading-tight', 'text-text-inverse-secondary' => $manualForm['jam'] === $slot['jam'], 'text-text-tertiary' => $manualForm['jam'] !== $slot['jam']])>{{ $slot['sisa'] }} sisa</span>
                                                </a>
                                            @else
                                                <span class="flex h-14 min-w-[4.5rem] flex-col items-center justify-center rounded-pill border border-dashed border-brand-yellow-300 bg-brand-yellow-50 px-4 text-text-tertiary">
                                                    <span class="text-dashboard-body font-semibold leading-tight">{{ $slot['label'] }}</span>
                                                    <span class="text-ui-caption leading-tight">{{ $slot['tutup'] ? 'Tutup' : ($slot['lewat'] ? 'Lewat' : 'Penuh') }}</span>
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            @else
                                <div data-hotel-calculator class="space-y-3">
                                    @php
                                        $hotelPricing = [
                                            'rates' => $manualForm['hotelRates'],
                                            'dp' => $manualForm['hotelDp'],
                                            'checkoutLimit' => $manualForm['checkout_batas'],
                                            'availability' => $manualForm['hotelAvailability'],
                                        ];
                                    @endphp
                                    <script type="application/json" data-hotel-pricing>@json($hotelPricing)</script>

                                    @if (empty($manualForm['hotelRates']))
                                        <p class="rounded-lg bg-status-cancelled-bg px-4 py-3 text-dashboard-label font-medium text-status-cancelled-fg">
                                            Paket Pet Hotel belum aktif. Aktifkan dulu di menu Paket &amp; Harga.
                                        </p>
                                    @endif

                                    <div class="space-y-2.5" aria-live="polite">
                                        @foreach ($manualForm['hotelRates'] as $ukuran => $tarif)
                                            <div
                                                data-hotel-size="{{ $ukuran }}"
                                                data-active="{{ $manualForm['hotelSize'] === $ukuran ? 'true' : 'false' }}"
                                                class="group flex items-start gap-3 rounded-xl border border-border-default bg-bg-surface px-4 py-3.5 data-[active=true]:border-[1.5px] data-[active=true]:border-border-strong data-[active=true]:bg-bg-muted"
                                            >
                                                <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full border-[1.5px] border-border-default group-data-[active=true]:border-border-strong" aria-hidden="true">
                                                    <span class="hidden size-2.5 rounded-full bg-bg-inverse group-data-[active=true]:block"></span>
                                                </span>
                                                <span>
                                                    <span class="block font-semibold text-text-primary">{{ $tarif['label'] }}</span>
                                                    <span class="mt-1 block text-ui-caption text-text-secondary">{{ $formatRupiah($tarif['harga']) }} / malam &middot; DP {{ $formatRupiah($manualForm['hotelDp']) }}</span>
                                                </span>
                                            </div>
                                        @endforeach
                                        <p class="text-ui-caption text-text-tertiary">Tarif dipilih otomatis dari jenis dan berat hewan di atas.</p>
                                    </div>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <div>
                                            <label for="hotel-checkin" class="{{ $fieldLabelClass }}">Check-in</label>
                                            <input id="hotel-checkin" form="manual-store-form" type="date" name="tanggal" min="{{ today()->toDateString() }}" max="{{ today()->addDays(\App\Http\Controllers\GroomingController::MAX_DAYS_AHEAD)->toDateString() }}" value="{{ old('tanggal', $manualForm['tanggal']) }}" required class="{{ $plainInputClass }}">
                                        </div>
                                        <div>
                                            <label for="hotel-checkout" class="{{ $fieldLabelClass }}">Check-out</label>
                                            <input id="hotel-checkout" form="manual-store-form" type="date" name="tanggal_checkout" min="{{ today()->addDay()->toDateString() }}" value="{{ old('tanggal_checkout', $manualForm['tanggal_checkout']) }}" required class="{{ $plainInputClass }}">
                                        </div>
                                        <div>
                                            <label for="hotel-checkout-time" class="{{ $fieldLabelClass }}">Jam check-out</label>
                                            <select id="hotel-checkout-time" form="manual-store-form" name="jam_checkout" class="{{ $plainInputClass }} cursor-pointer">
                                                @foreach (['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'] as $jamOpsi)
                                                    <option value="{{ $jamOpsi }}" @selected(old('jam_checkout', $manualForm['jam_checkout']) === $jamOpsi)>
                                                        {{ $formatJam($jamOpsi) }}{{ $jamOpsi > $manualForm['checkout_batas'] ? ' (kena denda)' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div data-hotel-nights class="flex flex-wrap gap-2"></div>

                                    <div class="rounded-xl bg-bg-subtle px-4 py-3.5">
                                        <dl class="space-y-1.5 text-dashboard-label">
                                            <div class="flex justify-between gap-3">
                                                <dt class="text-text-secondary" data-hotel-base-label>Tarif menginap</dt>
                                                <dd class="font-semibold text-text-primary" data-hotel-base-total>–</dd>
                                            </div>
                                            <div class="flex justify-between gap-3" data-hotel-penalty-row hidden>
                                                <dt class="text-text-secondary" data-hotel-penalty-label>Denda check-out lewat {{ $formatJam($manualForm['checkout_batas']) }}</dt>
                                                <dd class="font-semibold text-text-primary" data-hotel-penalty-total>–</dd>
                                            </div>
                                            <div class="flex justify-between gap-3 border-t border-border-default pt-1.5">
                                                <dt class="font-semibold text-text-primary">Estimasi total</dt>
                                                <dd class="font-semibold text-text-primary" data-hotel-total>–</dd>
                                            </div>
                                            <div class="flex justify-between gap-3">
                                                <dt class="text-text-secondary">DP</dt>
                                                <dd class="font-semibold text-text-primary" data-hotel-dp>–</dd>
                                            </div>
                                        </dl>
                                        <p class="mt-2 text-ui-caption text-text-tertiary" data-hotel-note>
                                            Check-out paling lambat {{ $formatJam($manualForm['checkout_batas']) }}. Lewat dari itu dikenai tambahan 1 malam sesuai tarif ukuran hewan.
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </section>

                        {{-- Pembayaran DP --}}
                        <section class="space-y-2">
                            <h3 class="{{ $eyebrowClass }}">Pembayaran DP</h3>
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                @foreach ($pembayaranOptions as $pembayaranValue => [$pembayaranJudul, $pembayaranKeterangan, $pembayaranIkon])
                                    <label class="flex cursor-pointer gap-2.5 rounded-xl border border-border-default bg-bg-surface p-3.5 transition-colors hover:bg-bg-subtle has-[:checked]:border-border-strong has-[:checked]:bg-bg-muted has-[:checked]:ring-1 has-[:checked]:ring-inset has-[:checked]:ring-border-strong has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-action-primary/40">
                                        <input type="radio" form="manual-store-form" name="pembayaran" value="{{ $pembayaranValue }}" @checked($pembayaranTerpilih === $pembayaranValue) class="size-5 shrink-0 cursor-pointer accent-bg-inverse">
                                        <span class="min-w-0">
                                            <span class="flex items-center gap-1.5 whitespace-nowrap text-[14px] font-semibold leading-5 text-text-primary">
                                                @if ($pembayaranIkon === 'clock')
                                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="9" />
                                                        <path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round" />
                                                    </svg>
                                                @else
                                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="9" />
                                                        <path d="m8.5 12 2.5 2.5 4.5-5" stroke-linecap="round" stroke-linejoin="round" />
                                                    </svg>
                                                @endif
                                                {{ $pembayaranJudul }}
                                            </span>
                                            <span class="mt-1 block text-ui-caption text-text-secondary">{{ $pembayaranKeterangan }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </section>
                    </div>

                    <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-border-default px-6 py-4">
                        <p class="text-ui-caption text-text-tertiary">Reservasi tercatat sebagai "Manual" di laporan.</p>
                        <div class="flex items-center gap-2">
                            <x-button variant="ghost" size="md" :href="$closeModalUrl">Batal</x-button>
                            <x-button variant="primary" size="md" type="submit" form="manual-store-form">Simpan reservasi</x-button>
                        </div>
                    </footer>
                </section>
            </div>

            <script>
                (() => {
                    const storeForm = document.getElementById('manual-store-form');
                    const carriedKeys = ['nama_pemilik', 'no_hp_pemilik', 'email_pemilik', 'nama_hewan', 'jenis_hewan', 'berat_kg', 'ras', 'umur', 'jenis_kelamin', 'kondisi_sehat', 'vaksin_valid', 'ada_kutu', 'galak_agresif', 'catatan_pemilik', 'pembayaran', 'tanggal_checkout', 'jam_checkout'];

                    const hotelCalculator = document.querySelector('[data-hotel-calculator]');

                    if (hotelCalculator) {
                        carriedKeys.push('tanggal');
                    }

                    const typedValues = (skipKeys) => {
                        const data = new FormData(storeForm);

                        return carriedKeys
                            .filter((key) => data.has(key) && ! skipKeys.includes(key))
                            .map((key) => [key, data.get(key)]);
                    };

                    const skipKeysOf = (element) => (element.dataset.keepState || '').split(',').filter(Boolean);

                    document.addEventListener('click', (event) => {
                        const link = event.target.closest('a[data-keep-state]');

                        if (! link) {
                            return;
                        }

                        const url = new URL(link.href);
                        typedValues(skipKeysOf(link)).forEach(([key, value]) => url.searchParams.set(key, value));
                        link.href = url.toString();
                    });

                    document.addEventListener('submit', (event) => {
                        const form = event.target;

                        if (! form.matches('form[data-keep-state]')) {
                            return;
                        }

                        typedValues(skipKeysOf(form)).forEach(([key, value]) => {
                            const existing = form.querySelector(`input[type="hidden"][name="${key}"]`);

                            if (existing) {
                                existing.value = value;

                                return;
                            }

                            const hidden = document.createElement('input');
                            hidden.type = 'hidden';
                            hidden.name = key;
                            hidden.value = value;
                            form.appendChild(hidden);
                        });
                    });

                    if (! hotelCalculator) {
                        return;
                    }

                    const pricing = JSON.parse(hotelCalculator.querySelector('[data-hotel-pricing]').textContent);
                    const checkInInput = document.getElementById('hotel-checkin');
                    const checkOutInput = document.getElementById('hotel-checkout');
                    const checkOutTimeInput = document.getElementById('hotel-checkout-time');
                    const nightsList = hotelCalculator.querySelector('[data-hotel-nights]');
                    const rupiah = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                    const parseDate = (value) => (/^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(value + 'T00:00:00') : null);
                    const toIsoDate = (date) => [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
                    const dayLabel = (date) => date.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric' }).replace(/\./g, '');

                    // Sama dengan ReservasiController::petHotelSize().
                    const sizeOf = (species, weight) => {
                        if (species === 'kucing') {
                            return 'kucing';
                        }

                        if (weight < 4) {
                            return 'small';
                        }

                        return weight <= 10 ? 'medium' : 'large';
                    };

                    const setText = (selector, text) => {
                        hotelCalculator.querySelector(selector).textContent = text;
                    };

                    const recalculate = () => {
                        const data = new FormData(storeForm);
                        const species = data.get('jenis_hewan') === 'anjing' ? 'anjing' : 'kucing';
                        const weight = parseFloat(String(data.get('berat_kg') || '0').replace(',', '.')) || 0;
                        const size = sizeOf(species, weight);
                        const rate = pricing.rates[size]?.harga ?? 0;

                        hotelCalculator.querySelectorAll('[data-hotel-size]').forEach((card) => {
                            card.dataset.active = card.dataset.hotelSize === size ? 'true' : 'false';
                        });

                        const checkIn = parseDate(checkInInput.value);

                        if (checkIn) {
                            const minCheckOut = new Date(checkIn);
                            minCheckOut.setDate(minCheckOut.getDate() + 1);
                            checkOutInput.min = toIsoDate(minCheckOut);
                        }

                        const checkOut = parseDate(checkOutInput.value);
                        const nights = checkIn && checkOut ? Math.round((checkOut - checkIn) / 86400000) : 0;
                        const isLate = checkOutTimeInput.value > pricing.checkoutLimit;
                        const penaltyNights = nights > 0 && isLate ? 1 : 0;
                        const total = rate * (nights + penaltyNights);
                        const sizeLabel = pricing.rates[size]?.label ?? '';

                        setText('[data-hotel-base-label]', nights > 0 ? `${nights} malam × ${rupiah(rate)} (${sizeLabel})` : 'Pilih tanggal check-in & check-out');
                        setText('[data-hotel-base-total]', nights > 0 ? rupiah(rate * nights) : '–');
                        hotelCalculator.querySelector('[data-hotel-penalty-row]').hidden = penaltyNights === 0;
                        setText('[data-hotel-penalty-total]', `+ ${rupiah(rate * penaltyNights)}`);
                        setText('[data-hotel-total]', nights > 0 ? rupiah(total) : '–');
                        setText('[data-hotel-dp]', nights > 0 ? rupiah(Math.min(pricing.dp, total)) : '–');

                        nightsList.replaceChildren();

                        for (let night = 0; night < nights; night++) {
                            const date = new Date(checkIn);
                            date.setDate(date.getDate() + night);

                            const info = pricing.availability[species]?.[toIsoDate(date)];
                            const isClosed = night === 0 && info?.tutup_checkin;
                            const isAvailable = info ? info.tersedia && ! isClosed : false;
                            const chip = document.createElement('span');
                            const title = document.createElement('span');
                            const note = document.createElement('span');

                            chip.className = isAvailable
                                ? 'flex h-14 min-w-[6.5rem] flex-col justify-center rounded-pill border border-border-default bg-bg-surface px-4'
                                : 'flex h-14 min-w-[6.5rem] flex-col justify-center rounded-pill border border-dashed border-brand-yellow-300 bg-brand-yellow-50 px-4 text-text-tertiary';
                            title.className = 'text-dashboard-body font-semibold leading-tight';
                            note.className = 'text-ui-caption leading-tight text-text-tertiary';
                            title.textContent = dayLabel(date);
                            note.textContent = ! info ? 'Di luar jadwal' : (isClosed ? 'Check-in tutup' : (info.tersedia ? `${info.sisa} kandang sisa` : 'Penuh'));
                            chip.append(title, note);
                            nightsList.append(chip);
                        }
                    };

                    document.addEventListener('input', recalculate);
                    document.addEventListener('change', recalculate);
                    recalculate();
                })();
            </script>
        @endif

        {{-- Hitungan mundur batas bayar. Hanya tampilan: pembatalannya dilakukan server (CancelOverdueReservations). --}}
        <script>
            (() => {
                const countdowns = [...document.querySelectorAll('[data-sisa-detik]')];

                if (countdowns.length === 0) {
                    return;
                }

                // Dihitung dari sisa detik kiriman server, jadi tidak terpengaruh jam laptop yang salah.
                const openedAt = performance.now();
                const isPanelOpen = @json($detail !== null || $modal !== null);
                const twoDigits = (number) => String(number).padStart(2, '0');

                const tick = () => {
                    const elapsedSeconds = Math.floor((performance.now() - openedAt) / 1000);
                    let hasExpired = false;

                    countdowns.forEach((element) => {
                        const left = Number(element.dataset.sisaDetik) - elapsedSeconds;

                        if (left <= 0) {
                            element.textContent = 'Waktu habis';
                            hasExpired = true;

                            return;
                        }

                        // Menit dibulatkan ke atas, jadi menit terakhir tampil 0:01, bukan 0:00.
                        const minutesLeft = Math.ceil(left / 60);

                        element.textContent = `${Math.floor(minutesLeft / 60)}:${twoDigits(minutesLeft % 60)} tersisa`;
                    });

                    // Muat ulang supaya status terbarunya tampil, kecuali admin sedang mengisi sesuatu.
                    const isBusy = isPanelOpen || document.querySelector('details[open]') || document.activeElement?.matches('input, select');

                    if (hasExpired && ! isBusy) {
                        clearInterval(timer);
                        window.location.reload();
                    }
                };

                const timer = setInterval(tick, 1000);
            })();
        </script>
    </body>
</html>
