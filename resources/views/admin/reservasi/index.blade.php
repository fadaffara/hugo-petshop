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

{{-- Header & Toolbar Responsif (1 baris di desktop lebar, 2 baris rapi di pane sempit/VSC) --}}
                <header class="flex flex-col gap-4 xl:flex-row xl:items-center xl:gap-3">
                    {{-- Baris Atas: Judul + Tombol Aksi --}}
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
                            {{-- Tombol Rekap Data dengan Ikon Dokumen XLS --}}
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

                            {{-- Tombol Tambah Reservasi --}}
                            <a
                                href="{{ $openTambahUrl }}"
                                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-pill bg-action-primary px-4 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover"
                            >
                                <span>Tambah reservasi</span>
                                <span class="text-base leading-none">+</span>
                            </a>
                        </div>
                    </div>

                    {{-- Baris Filter (Otomatis sejajar di desktop lebar, grid rapi di layar sedang/kecil) --}}
                    <form method="GET" action="{{ route('admin.reservasi.index') }}" class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-center xl:order-2 xl:flex-nowrap">
                        @if ($filters['status'])
                            <input type="hidden" name="status" value="{{ $filters['status'] }}">
                        @endif

                        {{-- Input Cari --}}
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

                        {{-- Input Tanggal --}}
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

                        {{-- Dropdown Sumber --}}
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

                        {{-- Tombol Terapkan Filter & Reset --}}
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

                {{-- Tabel Daftar Reservasi (Scroll horizontal hanya di dalam kartu tabel saat layar sempit) --}}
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
    </body>
</html>