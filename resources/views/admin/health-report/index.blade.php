@use('App\Models\Reservation')
@php
    $isPetHotel = fn (Reservation $reservation) => $reservation->jenis_layanan === Reservation::LAYANAN_PET_HOTEL
        || $reservation->service?->category === 'pet-hotel';
    $pageQuery = array_filter([
        'status' => $status === 'semua' ? null : $status,
        'page' => $reservations->currentPage() > 1 ? $reservations->currentPage() : null,
    ]);
    $pageUrl = fn (array $extra = []) => route('admin.health-report.index', array_replace($pageQuery, $extra));
    $closeModalUrl = $pageUrl();

    $tabClass = 'inline-flex shrink-0 items-center gap-2 rounded-pill border px-4 py-2 text-ui-label font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700';
    $errorClass = 'text-dashboard-label font-medium text-status-cancelled-fg';
    $doneLabel = fn (Reservation $reservation) => ($reservation->selesai_at ?? $reservation->tanggal)->locale('id')->translatedFormat('j M Y');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Health Report | Hugo Petshop</title>
        <x-favicon />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css'])
        @endif
    </head>
    <body @class(['min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased', 'overflow-hidden' => $modal !== null])>
        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Health Report" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar :date="now()->locale('id')->translatedFormat('l, j F Y')" :show-count="false" />

                <header class="flex flex-col gap-1">
                    <h1 class="text-dashboard-page-title font-semibold text-text-primary">Health Report</h1>
                    <p class="text-dashboard-body text-text-secondary">Isi rapor kesehatan untuk setiap reservasi yang sudah selesai.</p>
                </header>

                @foreach (['success' => ['bg-status-approved-bg', 'text-status-approved-fg'], 'error' => ['bg-status-cancelled-bg', 'text-status-cancelled-fg']] as $flashKey => $flashClasses)
                    @if (session($flashKey))
                        <p role="status" class="rounded-md px-4 py-3 text-dashboard-body font-medium {{ implode(' ', $flashClasses) }}">{{ session($flashKey) }}</p>
                    @endif
                @endforeach

                {{-- Ringkasan --}}
                <section aria-label="Ringkasan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-stat-card class="w-full!" :highlighted="true" label="Belum diisi report" :value="(string) $summary['belum']">
                        <x-slot:icon>
                            <img src="{{ asset('images/design-system/clipboard-text.svg') }}" alt="" class="size-5">
                        </x-slot:icon>
                    </x-stat-card>
                    <x-stat-card class="w-full!" label="Reservasi selesai" :value="(string) $summary['selesai']">
                        <x-slot:icon>
                            <img src="{{ asset('images/design-system/calendar.svg') }}" alt="" class="size-5">
                        </x-slot:icon>
                    </x-stat-card>
                    <x-stat-card class="w-full!" label="Sudah diisi" :value="(string) $summary['sudah']">
                        <x-slot:icon>
                            <img src="{{ asset('images/design-system/paw-print.svg') }}" alt="" class="size-5">
                        </x-slot:icon>
                    </x-stat-card>
                    <x-stat-card class="w-full!" label="Report bulan ini" :value="(string) $summary['bulan_ini']">
                        <x-slot:icon>
                            <img src="{{ asset('images/design-system/calendar-dots.svg') }}" alt="" class="size-5">
                        </x-slot:icon>
                    </x-stat-card>
                </section>

                {{-- Tabel reservasi selesai --}}
                <section aria-labelledby="tabel-selesai" class="flex flex-col rounded-lg border border-border-default bg-bg-surface">
                    <div class="flex flex-col gap-4 border-b border-border-default px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <h2 id="tabel-selesai" class="text-dashboard-section-title font-semibold text-text-primary">Reservasi selesai</h2>
                        <nav aria-label="Filter report" class="flex gap-2 overflow-x-auto">
                            @foreach ($filters as $filterKey => $filterLabel)
                                @php
                                    $isActiveFilter = $status === $filterKey;
                                    $filterCount = ['semua' => $summary['selesai'], 'belum' => $summary['belum'], 'sudah' => $summary['sudah']][$filterKey];
                                @endphp
                                <a
                                    href="{{ route('admin.health-report.index', $filterKey === 'semua' ? [] : ['status' => $filterKey]) }}"
                                    @if ($isActiveFilter) aria-current="page" @endif
                                    @class([
                                        $tabClass,
                                        'border-border-strong bg-bg-inverse text-text-inverse' => $isActiveFilter,
                                        'border-border-default bg-bg-surface text-text-secondary hover:bg-bg-subtle hover:text-text-primary' => ! $isActiveFilter,
                                    ])
                                >
                                    {{ $filterLabel }}
                                    <span @class([
                                        'rounded-pill px-2 py-0.5 text-ui-caption',
                                        'bg-bg-inverse-raised text-text-inverse' => $isActiveFilter,
                                        'bg-bg-subtle text-text-secondary' => ! $isActiveFilter,
                                    ])>{{ $filterCount }}</span>
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[720px] text-left">
                            <thead class="bg-bg-subtle text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                <tr>
                                    <th class="px-5 py-3.5">Reservasi</th>
                                    <th class="px-4 py-3.5">Anabul &amp; pemilik</th>
                                    <th class="px-4 py-3.5">Layanan</th>
                                    <th class="px-4 py-3.5">Report</th>
                                    <th class="px-5 py-3.5 text-right"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-default text-dashboard-body">
                                @forelse ($reservations as $reservation)
                                    @php $report = $reservation->healthReport; @endphp
                                    <tr class="transition-colors hover:bg-bg-subtle/50">
                                        <td class="px-5 py-4 align-middle">
                                            <span class="block font-semibold text-text-primary">#{{ $reservation->kode_booking ?? $reservation->id }}</span>
                                            <span class="text-dashboard-label text-text-tertiary">Selesai {{ $doneLabel($reservation) }}</span>
                                        </td>
                                        <td class="px-4 py-4 align-middle">
                                            <div class="flex items-center gap-3">
                                                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-yellow-100 font-semibold text-text-accent" aria-hidden="true">
                                                    {{ mb_strtoupper(mb_substr((string) $reservation->nama_hewan, 0, 1)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-text-primary">{{ $reservation->nama_hewan }} &middot; {{ ucfirst((string) $reservation->jenis_hewan) }}</p>
                                                    <p class="text-dashboard-label text-text-tertiary">{{ $reservation->nama_pemilik }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-4 align-middle text-text-primary">
                                            {{ $isPetHotel($reservation) ? 'Pet Hotel · '.max(1, (int) $reservation->jumlah_hari).' malam' : ($reservation->service?->name ?? 'Grooming') }}
                                        </td>
                                        <td class="px-4 py-4 align-middle">
                                            <span @class([
                                                'inline-flex items-center gap-1 rounded-pill px-3 py-1 text-ui-caption font-medium',
                                                'bg-status-approved-bg text-status-approved-fg' => $report,
                                                'bg-status-waiting-bg text-status-waiting-fg' => ! $report,
                                            ])>
                                                <span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
                                                {{ $report ? 'Sudah diisi' : 'Belum diisi' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-4 text-right align-middle">
                                            @if ($report)
                                                <x-button variant="ghost" size="sm" :href="$pageUrl(['modal' => 'lihat', 'reservation_id' => $reservation->id])">Lihat report</x-button>
                                            @else
                                                <x-button variant="secondary" size="sm" :href="$pageUrl(['modal' => 'isi', 'reservation_id' => $reservation->id])">Isi report</x-button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-14 text-center">
                                            <p class="text-dashboard-body-strong font-semibold text-text-primary">
                                                {{ $status === 'belum' ? 'Semua report sudah diisi' : 'Belum ada reservasi selesai' }}
                                            </p>
                                            <p class="mt-1 text-dashboard-body text-text-secondary">Reservasi yang ditandai Selesai akan muncul di sini untuk diisi rapornya.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($reservations->hasPages())
                        <nav aria-label="Halaman report" class="flex items-center justify-between gap-4 border-t border-border-default px-5 py-3 text-dashboard-body">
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
                </section>
            </main>
        </div>

        {{-- Modal isi / lihat report: dibuka lewat ?modal=isi|lihat&reservation_id=, ditutup dengan tautan --}}
        @if ($modal !== null && $modalReservation !== null)
            @php $modalReport = $modalReservation->healthReport; @endphp
            <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 sm:py-10" role="dialog" aria-modal="true" aria-labelledby="report-modal-title" data-modal="{{ $modal }}">
                <a href="{{ $closeModalUrl }}" class="fixed inset-0 bg-bg-inverse/45" aria-label="Tutup modal" tabindex="-1"></a>

                <div class="relative w-full max-w-2xl rounded-lg border border-border-default bg-bg-surface shadow-hero">
                    <div class="flex items-start justify-between gap-4 border-b border-border-default px-6 py-5">
                        <div>
                            <h2 id="report-modal-title" class="text-dashboard-section-title font-semibold text-text-primary">
                                {{ $modal === 'isi' ? 'Isi Health Report' : 'Health Report' }}
                            </h2>
                            <p class="mt-1 text-dashboard-label text-text-secondary">
                                #{{ $modalReservation->kode_booking ?? $modalReservation->id }} &middot; {{ $modalReservation->nama_hewan }} ({{ ucfirst((string) $modalReservation->jenis_hewan) }}) &middot; {{ $modalReservation->nama_pemilik }} &middot; selesai {{ $doneLabel($modalReservation) }}
                            </p>
                        </div>
                        <a href="{{ $closeModalUrl }}" class="inline-flex size-9 shrink-0 items-center justify-center rounded-full border border-border-default text-text-secondary transition-colors hover:bg-bg-subtle hover:text-text-primary" aria-label="Tutup">&times;</a>
                    </div>

                    @if ($modal === 'isi')
                        @php
                            $fieldClass = 'w-full rounded-md border border-border-default bg-bg-surface px-4 py-3 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
                            $labelClass = 'text-dashboard-label font-semibold text-text-primary';
                            $oldChecklist = old('checklist', $errors->any() ? [] : array_keys($checklistOptions));
                            $defaultWeight = $modalReservation->berat_kg ? rtrim(rtrim(number_format((float) $modalReservation->berat_kg, 2, '.', ''), '0'), '.') : null;
                        @endphp
                        <form method="POST" action="{{ route('admin.health-report.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5 px-6 py-5">
                            @csrf
                            <input type="hidden" name="reservation_id" value="{{ $modalReservation->id }}">

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="flex flex-col gap-2">
                                    <label for="nama_groomer" class="{{ $labelClass }}">Nama groomer</label>
                                    <input id="nama_groomer" name="nama_groomer" type="text" maxlength="100" required value="{{ old('nama_groomer', auth()->user()->name) }}" class="{{ $fieldClass }}">
                                    @error('nama_groomer')
                                        <span class="{{ $errorClass }}">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label for="berat_saat_datang" class="{{ $labelClass }}">Berat saat datang (kg)</label>
                                    <input id="berat_saat_datang" name="berat_saat_datang" type="number" step="0.01" min="0.1" max="99.99" inputmode="decimal" value="{{ old('berat_saat_datang', $defaultWeight) }}" class="{{ $fieldClass }}">
                                    @error('berat_saat_datang')
                                        <span class="{{ $errorClass }}">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <fieldset class="flex flex-col gap-2">
                                <legend class="mb-2 {{ $labelClass }}">Kondisi umum</legend>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($kondisiOptions as $optionValue => $optionLabel)
                                        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-border-default px-4 py-3 text-dashboard-body text-text-primary transition-colors hover:bg-bg-subtle has-checked:border-border-strong has-checked:bg-bg-muted">
                                            <input type="radio" name="kondisi_umum" value="{{ $optionValue }}" class="size-4 accent-action-secondary" @checked(old('kondisi_umum', \App\Models\HealthReport::KONDISI_BAIK) === $optionValue) required>
                                            {{ $optionLabel }}
                                        </label>
                                    @endforeach
                                </div>
                                @error('kondisi_umum')
                                    <span class="{{ $errorClass }}">{{ $message }}</span>
                                @enderror
                            </fieldset>

                            <fieldset class="flex flex-col gap-2">
                                <legend class="mb-2 {{ $labelClass }}">Checklist perawatan</legend>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($checklistOptions as $checklistKey => $checklistLabel)
                                        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-border-default px-4 py-3 text-dashboard-body text-text-primary transition-colors hover:bg-bg-subtle has-checked:border-border-strong has-checked:bg-bg-muted">
                                            <input type="checkbox" name="checklist[]" value="{{ $checklistKey }}" class="size-4 accent-action-secondary" @checked(in_array($checklistKey, (array) $oldChecklist, true))>
                                            {{ $checklistLabel }}
                                        </label>
                                    @endforeach
                                </div>
                                @error('checklist.*')
                                    <span class="{{ $errorClass }}">{{ $message }}</span>
                                @enderror
                            </fieldset>

                            <div class="flex flex-col gap-2">
                                <label for="temuan" class="{{ $labelClass }}">Temuan <span class="font-normal text-text-tertiary">(kosongkan bila tidak ada)</span></label>
                                <textarea id="temuan" name="temuan" rows="2" maxlength="1000" placeholder="Contoh: Kutu ringan di area leher, sudah diberi obat kutu." class="{{ $fieldClass }}">{{ old('temuan') }}</textarea>
                                @error('temuan')
                                    <span class="{{ $errorClass }}">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-2">
                                <label for="foto" class="{{ $labelClass }}">Foto <span class="font-normal text-text-tertiary">(opsional, maks. {{ \App\Models\HealthReport::MAX_FOTO }})</span></label>
                                <input id="foto" name="foto[]" type="file" multiple accept="image/png,image/jpeg"
                                    class="block w-full text-dashboard-body text-text-secondary file:mr-4 file:rounded-pill file:border-0 file:bg-action-secondary file:px-4 file:py-2 file:text-ui-button-sm file:font-semibold file:text-action-on-secondary">
                                <span class="text-dashboard-label text-text-tertiary">Pilih hingga {{ \App\Models\HealthReport::MAX_FOTO }} foto sekaligus. JPG atau PNG, maksimal 2 MB per foto.</span>
                                @error('foto')
                                    <span class="{{ $errorClass }}">{{ $message }}</span>
                                @enderror
                                @error('foto.*')
                                    <span class="{{ $errorClass }}">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-2">
                                <label for="catatan_groomer" class="{{ $labelClass }}">Catatan groomer</label>
                                <textarea id="catatan_groomer" name="catatan_groomer" rows="4" maxlength="2000" required placeholder="Contoh: Milo kooperatif selama grooming. Lanjutkan sisir 2x seminggu." class="{{ $fieldClass }}">{{ old('catatan_groomer') }}</textarea>
                                @error('catatan_groomer')
                                    <span class="{{ $errorClass }}">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-border-default pt-5 sm:flex-row sm:justify-end">
                                <x-button variant="ghost" size="sm" :href="$closeModalUrl">Batal</x-button>
                                <x-button variant="primary" size="sm" type="submit">Simpan report</x-button>
                            </div>
                        </form>
                    @else
                        <div class="flex flex-col gap-4 px-6 py-5">
                            @include('user.health-report._card', ['report' => $modalReport])
                            <p class="text-dashboard-label text-text-tertiary">
                                Diisi {{ $modalReport->dibuat_oleh ? 'oleh '.$modalReport->dibuat_oleh.' ' : '' }}{{ $modalReport->created_at->locale('id')->translatedFormat('j M Y, H.i') }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </body>
</html>
