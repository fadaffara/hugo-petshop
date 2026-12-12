@php
    $hm = fn (?string $time) => $time ? substr($time, 0, 5) : null;
    $pageUrl = fn (array $extra = []) => route('admin.jadwal.index', array_replace($pageQuery, $extra));
    $closeModalUrl = $pageUrl();
    $isGrooming = $tab === 'grooming';

    $roundNavClass = 'inline-flex size-9 shrink-0 items-center justify-center rounded-full border border-border-default bg-bg-surface text-text-primary transition-colors hover:bg-bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700';
    $eyebrowClass = 'text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary';
    $settingRowClass = 'flex items-center justify-between gap-4 border-b border-border-default py-3 last:border-b-0';
    $pillClass = 'h-9 rounded-pill border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
    $compactNumberClass = $pillClass.' w-20 text-center';
    $timePillClass = 'inline-flex h-9 items-center gap-1 rounded-pill border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-secondary focus-within:border-border-strong';
    $bareTimeClass = 'w-[4.75rem] border-0 bg-transparent p-0 text-dashboard-body text-text-primary focus:outline-none focus:ring-0';

    $tabs = [
        'grooming' => ['label' => 'Grooming', 'badge' => 'per jam'],
        'pet-hotel' => ['label' => 'Pet Hotel', 'badge' => 'per hari'],
    ];
    $checkoutLabel = str_replace(':', '.', $hm($setting->checkout_batas) ?? '12:00');
    $pageCopy = $isGrooming
        ? [
            'subjudul' => 'Atur slot per jam dan tutup tanggal libur',
            'tombol' => 'Atur Kuota',
            'panel' => 'atur-kuota',
            'info' => 'Kuota default: '.$setting->kuota_grooming_per_jam.' hewan / jam',
            'kolom' => 'Jam',
            'catatan' => 'Klik slot untuk ubah kuota atau menutupnya. Slot yang menunggu pembayaran ikut dihitung sampai batas bayar habis.',
        ]
        : [
            'subjudul' => 'Atur kapasitas kandang dan tutup tanggal check-in',
            'tombol' => 'Atur kapasitas',
            'panel' => 'atur-kapasitas',
            'info' => 'Kapasitas: kucing '.$setting->kapasitas_kucing.' kandang · anjing '.$setting->kapasitas_anjing.' kandang',
            'kolom' => 'Jenis',
            'catatan' => 'Kandang dihitung per malam: check-in hari ini, check-out maks. '.$checkoutLabel.' besok. Reservasi yang menunggu pembayaran ikut dihitung sampai batas bayar habis.',
        ];
    $closureScopeHints = [
        'grooming' => 'Semua slot jam di tanggal ini ditutup.',
        'pet_hotel' => 'Hanya check-in baru yang ditutup. Anabul yang sedang menginap tetap dirawat.',
        'both' => 'Grooming tutup dan tidak ada check-in baru.',
    ];
    $durationOptions = collect([30, 45, 60, 90])->push((int) $setting->durasi_slot_menit)->unique()->sort()->values();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Jadwal &amp; Kuota | Hugo Petshop</title>
        <x-favicon />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css'])
        @endif
    </head>
    <body @class(['min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased', 'overflow-hidden' => $panel !== null])>
        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Jadwal & Kuota" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar :date="now()->locale('id')->translatedFormat('l, j F Y')" />

                {{-- Header & tombol aksi --}}
                <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex flex-col gap-1">
                        <h1 class="text-dashboard-page-title font-semibold text-text-primary">Jadwal &amp; Kuota</h1>
                        <p class="text-dashboard-body text-text-secondary">{{ $pageCopy['subjudul'] }}</p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-3">
                        <x-button variant="secondary" size="sm" :href="$pageUrl(['panel' => 'tutup-tanggal'])">Tutup tanggal</x-button>
                        <x-button variant="primary" size="sm" :href="$pageUrl(['panel' => $pageCopy['panel']])">{{ $pageCopy['tombol'] }}</x-button>
                    </div>
                </header>

                @if (session('success'))
                    <div role="status" class="rounded-md border border-border-default bg-bg-surface px-4 py-3 text-dashboard-body font-medium text-text-primary">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any() && $modal === null && $panel === null)
                    <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <section aria-labelledby="schedule-matrix-title" class="flex min-w-0 flex-col gap-5 rounded-lg border border-border-default bg-bg-surface p-5">
                    <h2 id="schedule-matrix-title" class="sr-only">Matriks jadwal mingguan</h2>

                    {{-- Tab switcher --}}
                    <nav aria-label="Layanan" class="inline-flex w-fit items-center gap-1 rounded-pill bg-bg-subtle p-1">
                        @foreach ($tabs as $tabKey => $tabItem)
                            <a
                                href="{{ route('admin.jadwal.index', ['tab' => $tabKey, 'week' => $pageQuery['week']]) }}"
                                data-tab="{{ $tabKey }}"
                                @if ($tab === $tabKey) aria-current="page" @endif
                                @class([
                                    'inline-flex h-9 items-center gap-2 rounded-pill px-4 text-ui-button-sm font-semibold transition-colors',
                                    'bg-action-secondary text-action-on-secondary' => $tab === $tabKey,
                                    'text-text-secondary hover:text-text-primary' => $tab !== $tabKey,
                                ])
                            >
                                {{ $tabItem['label'] }}
                                <span @class([
                                    'rounded-pill px-2 py-0.5 text-ui-caption font-medium',
                                    'bg-action-primary text-action-on-primary' => $tab === $tabKey,
                                    'bg-bg-surface text-text-tertiary' => $tab !== $tabKey,
                                ])>{{ $tabItem['badge'] }}</span>
                            </a>
                        @endforeach
                    </nav>

                    {{-- Navigasi minggu --}}
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <a href="{{ $pageUrl(['week' => $previousWeek]) }}" class="{{ $roundNavClass }}" aria-label="Minggu sebelumnya">
                                <span aria-hidden="true">&lsaquo;</span>
                            </a>
                            <p class="text-dashboard-section-title font-semibold text-text-primary">{{ $weekRangeLabel }}</p>
                            <a href="{{ $pageUrl(['week' => $nextWeek]) }}" class="{{ $roundNavClass }}" aria-label="Minggu berikutnya">
                                <span aria-hidden="true">&rsaquo;</span>
                            </a>
                        </div>
                        <p class="text-dashboard-body text-text-tertiary">{{ $pageCopy['info'] }}</p>
                    </div>

                    {{-- Matriks jadwal mingguan --}}
                    @if ($rows === [])
                        <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">
                            Toko libur sepanjang minggu ini. Atur jam buka lewat tombol Atur Kuota.
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[760px] table-fixed border-separate border-spacing-2" data-schedule-matrix="{{ $tab }}">
                                <thead>
                                    <tr>
                                        <th scope="col" class="w-20 px-2 text-left {{ $eyebrowClass }}">{{ $pageCopy['kolom'] }}</th>
                                        @foreach ($days as $day)
                                            <th scope="col" @class([
                                                'px-2 text-left text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow',
                                                'text-text-accent' => $day['hari_ini'],
                                                'text-text-tertiary' => ! $day['hari_ini'],
                                            ])>
                                                {{ $day['singkatan'] }} <span class="text-dashboard-body-strong text-text-primary">{{ $day['angka'] }}</span>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr>
                                            <th scope="row" class="px-2 text-left align-middle text-dashboard-body-strong font-semibold text-text-primary">
                                                {{ $row['label'] }}
                                            </th>
                                            @foreach ($row['sel'] as $cell)
                                                @php
                                                    $isSelected = $selectedSlot !== null
                                                        && $selectedSlot['tanggal'] === $cell['tanggal']
                                                        && $selectedSlot['jam'] === $cell['jam']
                                                        && $selectedSlot['jenis_hewan'] === $cell['jenis_hewan'];
                                                @endphp
                                                <td class="p-0 align-top">
                                                    <a
                                                        href="{{ $cell['url'] }}"
                                                        data-slot-status="{{ $cell['status'] }}"
                                                        @if ($isSelected) data-selected="true" aria-current="true" @endif
                                                        aria-label="{{ $row['label'] }}, {{ $cell['tanggal'] }}: {{ ucfirst($cell['status']) }}"
                                                        @class([
                                                            'relative flex min-h-16 flex-col justify-center gap-0.5 rounded-md px-3 py-2.5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700',
                                                            'bg-bg-subtle text-text-primary hover:bg-bg-muted' => $cell['status'] === 'tersedia',
                                                            'bg-bg-inverse text-text-inverse hover:bg-bg-inverse-raised' => $cell['status'] === 'penuh',
                                                            'border border-dashed border-neutral-300 text-text-tertiary hover:border-border-strong' => $cell['status'] === 'tutup',
                                                            'opacity-50' => $cell['lewat'] && ! $isSelected,
                                                            'ring-2 ring-border-strong ring-offset-2 ring-offset-bg-surface' => $isSelected,
                                                        ])
                                                    >
                                                        @if ($cell['status'] === 'tersedia')
                                                            <span class="text-dashboard-body-strong font-bold">{{ $cell['sisa'] }} sisa</span>
                                                            <span class="text-dashboard-label text-text-secondary">{{ $cell['terisi'] }} / {{ $cell['kapasitas'] }} terisi</span>
                                                        @elseif ($cell['status'] === 'penuh')
                                                            <span class="text-dashboard-body-strong font-bold">Penuh</span>
                                                            <span class="text-dashboard-label text-text-inverse-secondary">{{ $cell['terisi'] }} / {{ $cell['kapasitas'] }} terisi</span>
                                                        @else
                                                            <span class="text-dashboard-body-strong font-semibold text-text-secondary">Tutup</span>
                                                            <span class="text-dashboard-label">{{ $cell['catatan'] }}</span>
                                                        @endif
                                                    </a>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    {{-- Legend --}}
                    <div class="flex flex-col gap-3 border-t border-border-default pt-4 lg:flex-row lg:items-center lg:justify-between">
                        <ul class="flex flex-wrap items-center gap-4 text-dashboard-label text-text-secondary">
                            <li class="inline-flex items-center gap-2"><span class="size-3.5 rounded-sm bg-bg-subtle ring-1 ring-border-default" aria-hidden="true"></span>Tersedia</li>
                            <li class="inline-flex items-center gap-2"><span class="size-3.5 rounded-sm bg-bg-inverse" aria-hidden="true"></span>Penuh</li>
                            <li class="inline-flex items-center gap-2"><span class="size-3.5 rounded-sm border border-dashed border-neutral-400" aria-hidden="true"></span>Tutup</li>
                        </ul>
                        <p class="text-dashboard-label text-text-tertiary lg:max-w-xl lg:text-right">{{ $pageCopy['catatan'] }}</p>
                    </div>
                </section>
            </main>
        </div>

        {{-- Panel samping server-side (pola Rekap data / Tambah reservasi): dibuka lewat ?panel=, ditutup dengan tautan (tanpa JavaScript) --}}
        @if ($panel !== null)
            <div class="fixed inset-0 z-50 flex justify-end bg-bg-inverse/40" data-panel="{{ $panel }}">
                <a href="{{ $closeModalUrl }}" aria-label="Tutup panel" class="flex-1" tabindex="-1"></a>

                <section role="dialog" aria-modal="true" aria-labelledby="schedule-panel-title" class="flex h-full w-full max-w-[520px] flex-col bg-bg-surface shadow-xl">
                    <header class="flex items-start justify-between gap-3 border-b border-border-default px-6 py-5">
                        <div class="flex flex-col gap-0.5">
                            <h2 id="schedule-panel-title" class="text-dashboard-section-title font-semibold text-text-primary">
                                {{ [
                                    'tutup-tanggal' => 'Tutup tanggal',
                                    'atur-kuota' => 'Atur kuota & jam buka',
                                    'atur-kapasitas' => 'Atur kapasitas Pet Hotel',
                                ][$panel] }}
                            </h2>
                            <p class="text-ui-caption text-text-secondary">
                                {{ [
                                    'tutup-tanggal' => 'Pelanggan tidak bisa memilih tanggal ini',
                                    'atur-kuota' => 'Berlaku untuk jadwal ke depan',
                                    'atur-kapasitas' => 'Jumlah kandang = batas maksimal anabul per hari',
                                ][$panel] }}
                            </p>
                        </div>
                        <a href="{{ $closeModalUrl }}" aria-label="Tutup" class="grid size-8 shrink-0 place-items-center rounded-full text-text-primary transition-colors hover:bg-bg-muted">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                        </a>
                    </header>

                    @if ($errors->any())
                        <div role="alert" class="mx-6 mt-5 rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg">
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($panel === 'tutup-tanggal')
                        @php
                            $selectedScope = old('berlaku_untuk', 'both');
                        @endphp
                        <form action="{{ route('admin.jadwal.closures.dates.store') }}" method="POST" class="flex min-h-0 flex-1 flex-col" data-closure-form="tanggal">
                            @csrf
                            <input type="hidden" name="tab" value="{{ $pageQuery['tab'] }}">
                            <input type="hidden" name="week" value="{{ $pageQuery['week'] }}">

                            <div class="flex flex-1 flex-col gap-5 overflow-y-auto px-6 py-5">

                            <x-input
                                name="tanggal"
                                id="tutup-tanggal"
                                label="Tanggal"
                                type="date"
                                :value="old('tanggal')"
                                placeholder=""
                                :min="today()->toDateString()"
                                :state="$errors->has('tanggal') ? 'error' : 'default'"
                                required
                            >
                                <x-slot:leadingIcon><img src="{{ asset('images/design-system/calendar-blank.svg') }}" alt=""></x-slot:leadingIcon>
                            </x-input>

                            <fieldset class="flex flex-col gap-2">
                                <legend class="pb-3 {{ $eyebrowClass }}">Berlaku untuk</legend>

                                @foreach (\App\Http\Controllers\Admin\JadwalController::CLOSURE_SCOPES as $scope => $scopeLabel)
                                    <label class="relative block cursor-pointer">
                                        <input
                                            type="radio"
                                            name="berlaku_untuk"
                                            value="{{ $scope }}"
                                            @checked($selectedScope === $scope)
                                            class="peer sr-only"
                                        >
                                        <span class="flex flex-col gap-0.5 rounded-md border border-border-default py-3 pl-4 pr-12 transition-colors hover:bg-bg-subtle peer-checked:border-border-strong peer-checked:bg-bg-muted peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-yellow-700">
                                            <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $scopeLabel }}</span>
                                            <span class="text-dashboard-label text-text-secondary">{{ $closureScopeHints[$scope] }}</span>
                                        </span>
                                        <span class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 rounded-full border-[1.5px] border-neutral-400 bg-bg-surface transition-all peer-checked:border-[5px] peer-checked:border-border-strong" aria-hidden="true"></span>
                                    </label>
                                @endforeach
                            </fieldset>

                            <x-input
                                name="alasan"
                                id="tutup-tanggal-alasan"
                                label="Alasan (opsional)"
                                :value="old('alasan')"
                                placeholder="Contoh: Libur operasional"
                                maxlength="150"
                                :state="$errors->has('alasan') ? 'error' : 'default'"
                            >
                                <x-slot:leadingIcon>
                                    <svg class="size-5 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9" />
                                        <path d="M5.6 5.6 18.4 18.4" />
                                    </svg>
                                </x-slot:leadingIcon>
                            </x-input>

                            </div>

                            <footer class="flex justify-end gap-3 border-t border-border-default px-6 py-4">
                                <x-button variant="ghost" size="sm" class="bg-bg-surface" :href="$closeModalUrl">Batal</x-button>
                                <x-button type="submit" size="sm">Tutup tanggal</x-button>
                            </footer>
                        </form>
                    @elseif ($panel === 'atur-kuota')
                        <form action="{{ route('admin.jadwal.settings.grooming.update') }}" method="POST" class="flex min-h-0 flex-1 flex-col" data-schedule-settings-form="grooming">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="tab" value="{{ $pageQuery['tab'] }}">
                            <input type="hidden" name="week" value="{{ $pageQuery['week'] }}">

                            <div class="flex flex-1 flex-col gap-5 overflow-y-auto px-6 py-5">

                            <section class="flex flex-col">
                                <h3 class="pb-1 {{ $eyebrowClass }}">Kuota</h3>

                                <div class="{{ $settingRowClass }}">
                                    <label for="kuota-grooming-per-jam" class="flex flex-col gap-0.5">
                                        <span class="text-dashboard-body-strong font-semibold text-text-primary">Hewan per jam</span>
                                        <span class="text-dashboard-label text-text-secondary">Sesuaikan dengan jumlah groomer yang bertugas</span>
                                    </label>
                                    <input
                                        id="kuota-grooming-per-jam"
                                        type="number"
                                        name="kuota_grooming_per_jam"
                                        value="{{ old('kuota_grooming_per_jam', $setting->kuota_grooming_per_jam) }}"
                                        min="1"
                                        max="50"
                                        required
                                        @class([$compactNumberClass, 'border-status-cancelled-fg' => $errors->has('kuota_grooming_per_jam')])
                                    >
                                </div>

                                <div class="{{ $settingRowClass }}">
                                    <label for="durasi-slot-menit" class="flex flex-col gap-0.5">
                                        <span class="text-dashboard-body-strong font-semibold text-text-primary">Durasi per slot</span>
                                        <span class="text-dashboard-label text-text-secondary">Lama satu sesi layanan</span>
                                    </label>
                                    <select id="durasi-slot-menit" name="durasi_slot_menit" required class="{{ $pillClass }} pr-8">
                                        @foreach ($durationOptions as $minutes)
                                            <option value="{{ $minutes }}" @selected((int) old('durasi_slot_menit', $setting->durasi_slot_menit) === $minutes)>{{ $minutes }} menit</option>
                                        @endforeach
                                    </select>
                                </div>
                            </section>

                            <section class="flex flex-col">
                                <h3 class="pb-1 {{ $eyebrowClass }}">Jam buka</h3>

                                @foreach (\App\Models\ScheduleSetting::HARI as $dayOfWeek => $dayName)
                                    @php
                                        $openingDay = $setting->jam_buka[(string) $dayOfWeek] ?? ['buka' => false, 'mulai' => '09:00', 'selesai' => '17:00'];
                                        $isOpen = old('hari') !== null ? old("hari.{$dayOfWeek}.buka") === '1' : (bool) $openingDay['buka'];
                                        $hasDayError = $errors->has("hari.{$dayOfWeek}.mulai") || $errors->has("hari.{$dayOfWeek}.selesai");
                                    @endphp
                                    <div class="{{ $settingRowClass }}" data-day="{{ $dayOfWeek }}">
                                        <div class="flex items-center gap-3">
                                            @include('admin.jadwal._switch', [
                                                'name' => "hari[{$dayOfWeek}][buka]",
                                                'id' => "hari-{$dayOfWeek}-buka",
                                                'label' => "Buka hari {$dayName}",
                                                'checked' => $isOpen,
                                            ])
                                            <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $dayName }}</span>
                                        </div>
                                        <span @class([$timePillClass, 'border-status-cancelled-fg' => $hasDayError])>
                                            <input type="time" name="hari[{{ $dayOfWeek }}][mulai]" value="{{ old("hari.{$dayOfWeek}.mulai", $openingDay['mulai']) }}" aria-label="Jam buka {{ $dayName }}" required class="{{ $bareTimeClass }}">
                                            <span aria-hidden="true">–</span>
                                            <input type="time" name="hari[{{ $dayOfWeek }}][selesai]" value="{{ old("hari.{$dayOfWeek}.selesai", $openingDay['selesai']) }}" aria-label="Jam tutup {{ $dayName }}" required class="{{ $bareTimeClass }}">
                                        </span>
                                    </div>
                                @endforeach

                                <div class="{{ $settingRowClass }}">
                                    <span class="text-dashboard-body-strong font-semibold text-text-primary">Jeda istirahat</span>
                                    <span @class([$timePillClass, 'border-status-cancelled-fg' => $errors->has('istirahat_mulai') || $errors->has('istirahat_selesai')])>
                                        <input type="time" name="istirahat_mulai" value="{{ old('istirahat_mulai', $hm($setting->istirahat_mulai)) }}" aria-label="Istirahat mulai" class="{{ $bareTimeClass }}">
                                        <span aria-hidden="true">–</span>
                                        <input type="time" name="istirahat_selesai" value="{{ old('istirahat_selesai', $hm($setting->istirahat_selesai)) }}" aria-label="Istirahat selesai" class="{{ $bareTimeClass }}">
                                    </span>
                                </div>

                                <div class="{{ $settingRowClass }}">
                                    <span class="text-dashboard-body-strong font-semibold text-text-primary">Reservasi terakhir</span>
                                    <span class="flex flex-wrap justify-end gap-2">
                                        <span @class([$timePillClass, 'border-status-cancelled-fg' => $errors->has('last_slot_weekday')])>
                                            <span class="text-dashboard-label">Sen–Sab</span>
                                            <input type="time" name="last_slot_weekday" value="{{ old('last_slot_weekday', $hm($setting->last_slot_weekday)) }}" aria-label="Reservasi terakhir Senin sampai Sabtu" required class="{{ $bareTimeClass }}">
                                        </span>
                                        <span @class([$timePillClass, 'border-status-cancelled-fg' => $errors->has('last_slot_sunday')])>
                                            <span class="text-dashboard-label">Min</span>
                                            <input type="time" name="last_slot_sunday" value="{{ old('last_slot_sunday', $hm($setting->last_slot_sunday)) }}" aria-label="Reservasi terakhir Minggu" required class="{{ $bareTimeClass }}">
                                        </span>
                                    </span>
                                </div>
                            </section>

                            </div>

                            <footer class="flex justify-end gap-3 border-t border-border-default px-6 py-4">
                                <x-button variant="ghost" size="sm" class="bg-bg-surface" :href="$closeModalUrl">Batal</x-button>
                                <x-button type="submit" size="sm">Simpan</x-button>
                            </footer>
                        </form>
                    @else
                        <form action="{{ route('admin.jadwal.settings.pet-hotel.update') }}" method="POST" class="flex min-h-0 flex-1 flex-col" data-schedule-settings-form="pet-hotel">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="tab" value="{{ $pageQuery['tab'] }}">
                            <input type="hidden" name="week" value="{{ $pageQuery['week'] }}">

                            <div class="flex flex-1 flex-col gap-5 overflow-y-auto px-6 py-5">

                            <section class="flex flex-col">
                                <h3 class="pb-1 {{ $eyebrowClass }}">Kapasitas kandang</h3>

                                @foreach ([
                                    'kapasitas_kucing' => ['Kandang kucing', 'Maksimal kucing yang menginap per malam'],
                                    'kapasitas_anjing' => ['Kandang anjing', 'Maksimal anjing yang menginap per malam'],
                                ] as $field => [$fieldLabel, $fieldHint])
                                    <div class="{{ $settingRowClass }}">
                                        <label for="{{ str_replace('_', '-', $field) }}" class="flex flex-col gap-0.5">
                                            <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $fieldLabel }}</span>
                                            <span class="text-dashboard-label text-text-secondary">{{ $fieldHint }}</span>
                                        </label>
                                        <input
                                            id="{{ str_replace('_', '-', $field) }}"
                                            type="number"
                                            name="{{ $field }}"
                                            value="{{ old($field, $setting->{$field}) }}"
                                            min="0"
                                            max="200"
                                            required
                                            @class([$compactNumberClass, 'border-status-cancelled-fg' => $errors->has($field)])
                                        >
                                    </div>
                                @endforeach
                            </section>

                            <section class="flex flex-col">
                                <h3 class="pb-1 {{ $eyebrowClass }}">Jam check-in &amp; check-out</h3>

                                <div class="{{ $settingRowClass }}">
                                    <label for="checkin-mulai" class="text-dashboard-body-strong font-semibold text-text-primary">Check-in mulai</label>
                                    <span @class([$timePillClass, 'border-status-cancelled-fg' => $errors->has('checkin_mulai')])>
                                        <input id="checkin-mulai" type="time" name="checkin_mulai" value="{{ old('checkin_mulai', $hm($setting->checkin_mulai)) }}" required class="{{ $bareTimeClass }}">
                                    </span>
                                </div>

                                <div class="{{ $settingRowClass }}">
                                    <label for="checkout-batas" class="text-dashboard-body-strong font-semibold text-text-primary">Check-out paling lambat</label>
                                    <span class="flex items-center gap-2">
                                        <span @class([$timePillClass, 'border-status-cancelled-fg' => $errors->has('checkout_batas')])>
                                            <input id="checkout-batas" type="time" name="checkout_batas" value="{{ old('checkout_batas', $hm($setting->checkout_batas)) }}" required class="{{ $bareTimeClass }}">
                                        </span>
                                        <span class="text-dashboard-body text-text-secondary">besok</span>
                                    </span>
                                </div>
                            </section>

                            </div>

                            <footer class="flex justify-end gap-3 border-t border-border-default px-6 py-4">
                                <x-button variant="ghost" size="sm" class="bg-bg-surface" :href="$closeModalUrl">Batal</x-button>
                                <x-button type="submit" size="sm">Simpan</x-button>
                            </footer>
                        </form>
                    @endif
                </section>
            </div>
        @elseif ($modal === 'slot')
            @php
                $isPetHotelSlot = $selectedSlot['layanan'] === 'pet_hotel';
                $slotDate = \Illuminate\Support\Carbon::parse($selectedSlot['tanggal'])->locale('id');
                $isSlotClosed = $selectedSlot['status'] === 'tutup' && $selectedDayClosure === null;
                $isOutsideHours = ! $isPetHotelSlot && $selectedSlot['catatan'] !== null && $selectedSlot['catatan'] !== 'Ditutup admin';
                $canEditSlot = $selectedDayClosure === null && ! $selectedSlot['lewat'] && ! $isOutsideHours;
            @endphp
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="slot-popover-title" data-modal="slot">
                <a href="{{ $closeModalUrl }}" class="fixed inset-0 bg-bg-inverse/10" aria-label="Tutup popover" tabindex="-1"></a>

                <div class="relative flex max-h-[90vh] w-full max-w-sm flex-col gap-4 overflow-y-auto rounded-2xl border border-border-default bg-bg-surface p-5 shadow-2xl" data-slot-popover>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex flex-col gap-0.5">
                            <h2 id="slot-popover-title" class="text-dashboard-body-strong font-semibold text-text-primary">
                                {{ $slotDate->translatedFormat('l, d M') }} · {{ $selectedSlot['judul'] }}
                            </h2>
                            <p class="text-dashboard-label text-text-secondary">{{ $selectedSlot['terisi'] }} dari {{ $selectedSlot['kapasitas'] }} slot terisi</p>
                        </div>
                        <a href="{{ $closeModalUrl }}" class="{{ $roundNavClass }} size-8" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </a>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-3 py-2 text-dashboard-label text-status-cancelled-fg">
                            <ul class="list-disc pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($selectedDayClosure)
                        <form action="{{ route('admin.jadwal.closures.destroy', $selectedDayClosure) }}" method="POST" class="flex flex-col gap-3 rounded-md bg-bg-muted p-3">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="tab" value="{{ $pageQuery['tab'] }}">
                            <input type="hidden" name="week" value="{{ $pageQuery['week'] }}">
                            <p class="text-dashboard-label text-text-primary">
                                Tanggal ini ditutup penuh{{ $selectedDayClosure->alasan ? ' ('.$selectedDayClosure->alasan.')' : '' }}.
                            </p>
                            <x-button type="submit" variant="ghost" size="sm" class="self-start bg-bg-surface">Buka kembali tanggal</x-button>
                        </form>
                    @elseif ($selectedSlot['lewat'])
                        <p class="rounded-md bg-bg-subtle px-3 py-2 text-dashboard-label text-text-secondary">Slot ini sudah lewat sehingga tidak bisa diubah.</p>
                    @elseif ($isOutsideHours)
                        <p class="rounded-md bg-bg-subtle px-3 py-2 text-dashboard-label text-text-secondary">
                            {{ $selectedSlot['catatan'] }}. Ubah jam buka lewat
                            <a href="{{ $pageUrl(['panel' => 'atur-kuota']) }}" class="font-semibold text-text-accent underline">Atur Kuota</a>.
                        </p>
                    @else
                        <form id="slot-form" action="{{ route('admin.jadwal.slot.update') }}" method="POST" class="flex flex-col" data-closure-form="slot">
                            @csrf
                            @method('PUT')
                            @foreach ([
                                'tanggal' => $selectedSlot['tanggal'],
                                'layanan' => $selectedSlot['layanan'],
                                'jam' => $selectedSlot['jam'],
                                'jenis_hewan' => $selectedSlot['jenis_hewan'],
                                'tab' => $pageQuery['tab'],
                                'week' => $pageQuery['week'],
                            ] as $field => $value)
                                @if ($value !== null)
                                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                                @endif
                            @endforeach

                            <div class="{{ $settingRowClass }}">
                                <label for="slot-kuota" class="flex flex-col gap-0.5">
                                    <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $isPetHotelSlot ? 'Kapasitas hari ini' : 'Kuota jam ini' }}</span>
                                    <span class="text-dashboard-label text-text-secondary">Minimal {{ $selectedSlot['terisi'] }}, sesuai yang sudah terisi</span>
                                </label>
                                <input
                                    id="slot-kuota"
                                    type="number"
                                    name="kuota"
                                    value="{{ old('kuota', $selectedSlot['kapasitas']) }}"
                                    min="{{ $selectedSlot['terisi'] }}"
                                    max="200"
                                    required
                                    @class([$compactNumberClass, 'border-status-cancelled-fg' => $errors->has('kuota')])
                                >
                            </div>

                            <div class="{{ $settingRowClass }}">
                                <span class="flex flex-col gap-0.5">
                                    <span class="text-dashboard-body-strong font-semibold text-text-primary">Tutup slot ini</span>
                                    <span class="text-dashboard-label text-text-secondary">
                                        {{ $isPetHotelSlot ? 'Pelanggan tidak bisa check-in di tanggal ini' : 'Pelanggan tidak bisa memilih jam ini' }}
                                    </span>
                                </span>
                                @include('admin.jadwal._switch', [
                                    'name' => 'tutup',
                                    'id' => 'slot-tutup',
                                    'label' => 'Tutup slot ini',
                                    'checked' => old('tutup') !== null ? old('tutup') === '1' : $isSlotClosed,
                                ])
                            </div>
                        </form>
                    @endif

                    <section class="flex flex-col gap-2" aria-labelledby="slot-reservations-title">
                        <h3 id="slot-reservations-title" class="{{ $eyebrowClass }}">{{ $isPetHotelSlot ? 'Reservasi di hari ini' : 'Reservasi di jam ini' }}</h3>

                        @forelse ($selectedReservations as $reservation)
                            <article class="flex items-start justify-between gap-3 rounded-md bg-bg-subtle px-3 py-2.5" data-reservation-id="{{ $reservation->id }}">
                                <div class="flex min-w-0 flex-col gap-0.5">
                                    <p class="text-dashboard-body-strong font-semibold text-text-primary">{{ $reservation->nama_hewan }} · {{ ucfirst((string) $reservation->jenis_hewan) }}</p>
                                    <p class="truncate text-dashboard-label text-text-secondary">
                                        @if ($reservation->kode_booking)
                                            #{{ $reservation->kode_booking }} ·
                                        @endif
                                        {{ $reservation->service?->name }}
                                    </p>
                                </div>
                                <x-badge-status :status="$reservation->labelStatus()" class="shrink-0" />
                            </article>
                        @empty
                            <p class="rounded-md bg-bg-subtle px-3 py-3 text-center text-dashboard-label text-text-secondary">Belum ada reservasi di slot ini</p>
                        @endforelse
                    </section>

                    @if ($canEditSlot)
                        <div class="flex items-center justify-between gap-3 border-t border-border-default pt-4">
                            <p class="text-ui-caption text-text-tertiary">Perubahan langsung tersimpan. Reservasi yang sudah masuk tidak terpengaruh.</p>
                            <x-button type="submit" size="sm" form="slot-form" class="shrink-0">Simpan</x-button>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </body>
</html>
