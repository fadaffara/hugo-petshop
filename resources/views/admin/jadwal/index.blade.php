@php
    $hm = fn (?string $time) => $time ? substr($time, 0, 5) : null;
    $serviceLabels = [
        'grooming' => 'Grooming',
        'pet_hotel' => 'Pet Hotel',
        'both' => 'Grooming & Pet Hotel',
    ];
    $pageUrl = fn (array $extra = []) => route('admin.jadwal.index', array_replace($pageQuery, $extra));
    $closeModalUrl = $pageUrl();
    $settingError = fn (string $field) => $errors->has($field) && old('closure_form') === null ? 'error' : 'default';
    $timeInputClass = 'h-10 w-full min-w-0 rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
    $selectClass = 'h-12 w-full rounded-md border border-border-default bg-bg-surface px-4 text-desktop-body-m text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
    $roundNavClass = 'inline-flex size-9 shrink-0 items-center justify-center rounded-full border border-border-default bg-bg-surface text-text-primary transition-colors hover:bg-bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700';
    $tabs = [
        'grooming' => ['label' => 'Grooming', 'badge' => 'per jam'],
        'pet-hotel' => ['label' => 'Pet Hotel', 'badge' => 'per hari'],
    ];
    $modalTitles = [
        'atur-kuota' => 'Atur kuota',
        'tutup-tanggal' => 'Tutup tanggal',
        'slot' => 'Atur slot',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Jadwal &amp; Kuota | Hugo Petshop</title>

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
            <x-sidebar-admin active-item="Jadwal & Kuota" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar :date="now()->locale('id')->translatedFormat('l, j F Y')" :show-count="false" />

                {{-- Header & tombol aksi --}}
                <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex flex-col gap-1">
                        <h1 class="text-dashboard-page-title font-semibold text-text-primary">Jadwal &amp; Kuota</h1>
                        <p class="text-dashboard-body text-text-secondary">Atur slot per jam dan tutup tanggal libur</p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-3">
                        <x-button variant="secondary" size="sm" :href="$pageUrl(['modal' => 'tutup-tanggal'])">Tutup tanggal</x-button>
                        <x-button variant="primary" size="sm" :href="$pageUrl(['modal' => 'atur-kuota'])">Atur Kuota</x-button>
                    </div>
                </header>

                @if (session('success'))
                    <div role="status" class="rounded-md border border-border-default bg-bg-surface px-4 py-3 text-dashboard-body font-medium text-text-primary">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any() && $modal === null)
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
                        <p class="text-dashboard-body text-text-tertiary">Kuota default: {{ $defaultQuotaLabel }}</p>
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
                                        <th scope="col" class="w-20 px-2 text-left text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                            {{ $tab === 'grooming' ? 'Jam' : 'Kandang' }}
                                        </th>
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
                                                {{ $tab === 'grooming' ? $row['label'] : ucfirst($row['kunci']) }}
                                            </th>
                                            @foreach ($row['sel'] as $cell)
                                                <td class="p-0 align-top">
                                                    <a
                                                        href="{{ $cell['url'] }}"
                                                        data-slot-status="{{ $cell['status'] }}"
                                                        aria-label="{{ $row['label'] }}, {{ $cell['tanggal'] }}: {{ ucfirst($cell['status']) }}"
                                                        @class([
                                                            'flex min-h-16 flex-col justify-center gap-0.5 rounded-md px-3 py-2.5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700',
                                                            'bg-bg-subtle text-text-primary hover:bg-bg-muted' => $cell['status'] === 'tersedia',
                                                            'bg-bg-inverse text-text-inverse hover:bg-bg-inverse-raised' => $cell['status'] === 'penuh',
                                                            'border border-dashed border-neutral-300 text-text-tertiary hover:border-border-strong' => $cell['status'] === 'tutup',
                                                            'opacity-50' => $cell['lewat'],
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
                        <p class="text-dashboard-label text-text-tertiary">
                            Klik slot untuk ubah kuota atau menutupnya. Slot yang menunggu pembayaran ikut dihitung sampai batas bayar habis.
                        </p>
                    </div>
                </section>
            </main>
        </div>

        {{-- Modal server-side (dibuka lewat ?modal=, ditutup dengan tautan) --}}
        @if ($modal !== null)
            <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 sm:py-10" role="dialog" aria-modal="true" aria-labelledby="schedule-modal-title" data-modal="{{ $modal }}">
                <a href="{{ $closeModalUrl }}" class="fixed inset-0 bg-bg-inverse/45" aria-label="Tutup modal" tabindex="-1"></a>

                <div class="relative flex w-full max-w-2xl flex-col gap-5 rounded-lg bg-bg-surface p-6 shadow-xl">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex flex-col gap-1">
                            <h2 id="schedule-modal-title" class="text-dashboard-section-title font-semibold text-text-primary">{{ $modalTitles[$modal] }}</h2>
                            @if ($modal === 'atur-kuota')
                                <p class="text-dashboard-body text-text-secondary">Kuota grooming, durasi slot, jam operasional, dan kapasitas kandang.</p>
                            @elseif ($modal === 'tutup-tanggal')
                                <p class="text-dashboard-body text-text-secondary">Tanpa jam dan jenis kandang berarti satu tanggal ditutup penuh.</p>
                            @else
                                <p class="text-dashboard-body text-text-secondary">
                                    {{ $selectedSlot['layanan'] === 'grooming' ? 'Grooming · Jam '.str_replace(':', '.', $selectedSlot['jam']) : 'Pet Hotel · Kandang '.$selectedSlot['jenis_hewan'] }}
                                    · {{ \Illuminate\Support\Carbon::parse($selectedSlot['tanggal'])->locale('id')->translatedFormat('l, j F Y') }}
                                </p>
                            @endif
                        </div>
                        <a href="{{ $closeModalUrl }}" class="{{ $roundNavClass }}" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </a>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg">
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($modal === 'atur-kuota')
                        <form action="{{ route('admin.jadwal.settings.update') }}" method="POST" class="flex flex-col gap-6" data-schedule-settings-form>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="tab" value="{{ $pageQuery['tab'] }}">
                            <input type="hidden" name="week" value="{{ $pageQuery['week'] }}">

                            <fieldset class="flex flex-col gap-4">
                                <legend class="pb-3 text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">Grooming</legend>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <x-input
                                        name="kuota_grooming_per_jam"
                                        label="Kuota default per jam"
                                        type="number"
                                        :value="old('kuota_grooming_per_jam', $setting->kuota_grooming_per_jam)"
                                        placeholder="4"
                                        min="1"
                                        max="50"
                                        required
                                        :state="$settingError('kuota_grooming_per_jam')"
                                    >
                                        <x-slot:leadingIcon><img src="{{ asset('images/design-system/paw-print.svg') }}" alt=""></x-slot:leadingIcon>
                                    </x-input>

                                    <div class="flex flex-col gap-2">
                                        <label for="durasi-slot-menit" class="text-ui-label font-semibold text-text-primary">Durasi slot</label>
                                        <select id="durasi-slot-menit" name="durasi_slot_menit" required class="{{ $selectClass }}">
                                            @foreach ([30, 45, 60, 90, 120] as $minutes)
                                                <option value="{{ $minutes }}" @selected((int) old('durasi_slot_menit', $setting->durasi_slot_menit) === $minutes)>{{ $minutes }} menit</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset class="flex flex-col gap-3">
                                <legend class="pb-3 text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">Jam buka / tutup per hari</legend>

                                <div class="grid grid-cols-4 items-center gap-2 text-dashboard-label text-text-tertiary">
                                    <span>Hari</span>
                                    <span>Buka</span>
                                    <span>Jam buka</span>
                                    <span>Jam tutup</span>
                                </div>

                                @foreach (\App\Models\ScheduleSetting::HARI as $dayOfWeek => $dayName)
                                    @php
                                        $openingDay = $setting->jam_buka[(string) $dayOfWeek] ?? ['buka' => false, 'mulai' => '09:00', 'selesai' => '17:00'];
                                        $isOpen = old('hari') !== null ? old("hari.{$dayOfWeek}.buka") === '1' : (bool) $openingDay['buka'];
                                    @endphp
                                    <div class="grid grid-cols-4 items-center gap-2" data-day="{{ $dayOfWeek }}">
                                        <span class="text-dashboard-body text-text-primary">{{ $dayName }}</span>
                                        <span class="flex justify-center">
                                            <input type="hidden" name="hari[{{ $dayOfWeek }}][buka]" value="0">
                                            <input
                                                type="checkbox"
                                                name="hari[{{ $dayOfWeek }}][buka]"
                                                value="1"
                                                aria-label="Buka hari {{ $dayName }}"
                                                @checked($isOpen)
                                                class="size-4 rounded-sm border-border-default accent-action-primary"
                                            >
                                        </span>
                                        <input
                                            type="time"
                                            name="hari[{{ $dayOfWeek }}][mulai]"
                                            value="{{ old("hari.{$dayOfWeek}.mulai", $openingDay['mulai']) }}"
                                            aria-label="Jam buka {{ $dayName }}"
                                            required
                                            @class([$timeInputClass, 'border-status-cancelled-fg' => $errors->has("hari.{$dayOfWeek}.mulai")])
                                        >
                                        <input
                                            type="time"
                                            name="hari[{{ $dayOfWeek }}][selesai]"
                                            value="{{ old("hari.{$dayOfWeek}.selesai", $openingDay['selesai']) }}"
                                            aria-label="Jam tutup {{ $dayName }}"
                                            required
                                            @class([$timeInputClass, 'border-status-cancelled-fg' => $errors->has("hari.{$dayOfWeek}.selesai")])
                                        >
                                    </div>
                                @endforeach
                            </fieldset>

                            <fieldset class="flex flex-col gap-4">
                                <legend class="pb-3 text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">Istirahat &amp; slot terakhir</legend>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    @foreach ([
                                        'istirahat_mulai' => ['Istirahat mulai', false],
                                        'istirahat_selesai' => ['Istirahat selesai', false],
                                        'last_slot_weekday' => ['Slot terakhir Senin–Sabtu', true],
                                        'last_slot_sunday' => ['Slot terakhir Minggu', true],
                                    ] as $field => [$label, $isRequired])
                                        <x-input
                                            :name="$field"
                                            :label="$label"
                                            type="time"
                                            :value="old($field, $hm($setting->{$field}))"
                                            placeholder=""
                                            :required="$isRequired"
                                            :state="$settingError($field)"
                                        >
                                            <x-slot:leadingIcon><img src="{{ asset('images/design-system/clock.svg') }}" alt=""></x-slot:leadingIcon>
                                        </x-input>
                                    @endforeach
                                </div>
                            </fieldset>

                            <fieldset class="flex flex-col gap-4">
                                <legend class="pb-3 text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">Pet hotel</legend>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    @foreach ([
                                        'kapasitas_kucing' => 'Kapasitas kandang kucing',
                                        'kapasitas_anjing' => 'Kapasitas kandang anjing',
                                    ] as $field => $label)
                                        <x-input
                                            :name="$field"
                                            :label="$label"
                                            type="number"
                                            :value="old($field, $setting->{$field})"
                                            placeholder="0"
                                            min="0"
                                            max="200"
                                            required
                                            :state="$settingError($field)"
                                        >
                                            <x-slot:leadingIcon><img src="{{ asset('images/design-system/paw-print.svg') }}" alt=""></x-slot:leadingIcon>
                                        </x-input>
                                    @endforeach

                                    @foreach ([
                                        'checkin_mulai' => 'Check-in mulai',
                                        'checkout_batas' => 'Batas check-out',
                                    ] as $field => $label)
                                        <x-input
                                            :name="$field"
                                            :label="$label"
                                            type="time"
                                            :value="old($field, $hm($setting->{$field}))"
                                            placeholder=""
                                            required
                                            :state="$settingError($field)"
                                        >
                                            <x-slot:leadingIcon><img src="{{ asset('images/design-system/clock.svg') }}" alt=""></x-slot:leadingIcon>
                                        </x-input>
                                    @endforeach
                                </div>
                            </fieldset>

                            <div class="flex justify-end gap-3">
                                <x-button variant="ghost" size="sm" :href="$closeModalUrl">Batal</x-button>
                                <x-button type="submit" size="sm">Simpan pengaturan</x-button>
                            </div>
                        </form>
                    @elseif ($modal === 'tutup-tanggal')
                        @if ($editingClosure === null)
                            @include('admin.jadwal._closure-form', ['formKey' => 'create', 'closure' => null])
                        @endif

                        <section class="flex flex-col gap-3 border-t border-border-default pt-5" aria-labelledby="closure-list-title">
                            <h3 id="closure-list-title" class="text-dashboard-body-strong font-semibold text-text-primary">Penutupan aktif</h3>

                            @forelse ($closures as $closure)
                                <article class="flex flex-col gap-3 rounded-md border border-border-default p-4" data-closure-id="{{ $closure->id }}">
                                    @if ($editingClosure?->is($closure))
                                        <h4 class="text-dashboard-body-strong font-semibold text-text-primary">Ubah penutupan</h4>
                                        @include('admin.jadwal._closure-form', ['formKey' => 'edit-'.$closure->id, 'closure' => $closure])
                                    @else
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="flex min-w-0 flex-col gap-1">
                                                <p class="text-dashboard-body-strong font-semibold text-text-primary">
                                                    {{ $closure->tanggal->locale('id')->translatedFormat('l, j F Y') }}
                                                </p>
                                                <p class="text-dashboard-label text-text-secondary">
                                                    {{ $serviceLabels[$closure->layanan] ?? $closure->layanan }}
                                                    @if ($closure->jam)
                                                        · Jam {{ str_replace(':', '.', $hm($closure->jam)) }}
                                                    @elseif ($closure->jenis_hewan)
                                                        · Kandang {{ $closure->jenis_hewan }}
                                                    @else
                                                        · Seharian
                                                    @endif
                                                </p>
                                                @if ($closure->alasan)
                                                    <p class="text-dashboard-label text-text-tertiary">{{ $closure->alasan }}</p>
                                                @endif
                                            </div>

                                            <span @class([
                                                'inline-flex shrink-0 items-center rounded-pill px-3 py-1 text-ui-caption font-medium',
                                                'bg-status-cancelled-bg text-status-cancelled-fg' => $closure->tutup,
                                                'bg-status-waiting-bg text-status-waiting-fg' => ! $closure->tutup,
                                            ])>
                                                {{ $closure->tutup ? 'Tutup' : 'Kuota '.$closure->kuota }}
                                            </span>
                                        </div>

                                        @if (($affectedReservations[$closure->id] ?? collect())->isNotEmpty())
                                            <div class="flex flex-col gap-2 rounded-md bg-bg-muted p-3">
                                                <p class="text-dashboard-label font-medium text-text-accent">
                                                    {{ $affectedReservations[$closure->id]->count() }} reservasi aktif terdampak — hubungi pelanggan untuk menjadwalkan ulang.
                                                </p>
                                                <ul class="flex flex-col gap-2">
                                                    @foreach ($affectedReservations[$closure->id] as $reservation)
                                                        <li class="flex flex-wrap items-center justify-between gap-2 text-dashboard-label text-text-primary">
                                                            <span>
                                                                {{ $reservation->nama_hewan }} · {{ $reservation->nama_pemilik }}
                                                                @if ($reservation->jam)
                                                                    · {{ str_replace(':', '.', $hm($reservation->jam)) }}
                                                                @endif
                                                            </span>
                                                            <x-badge-status :status="$reservation->labelStatus()" />
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif

                                        <div class="flex flex-wrap justify-end gap-3">
                                            <x-button variant="ghost" size="sm" :href="$pageUrl(['modal' => 'tutup-tanggal', 'edit' => $closure->id])">Ubah</x-button>
                                            <form action="{{ route('admin.jadwal.closures.destroy', $closure) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="tab" value="{{ $pageQuery['tab'] }}">
                                                <input type="hidden" name="week" value="{{ $pageQuery['week'] }}">
                                                <x-button type="submit" variant="secondary" size="sm">{{ $closure->tutup ? 'Buka kembali' : 'Hapus' }}</x-button>
                                            </form>
                                        </div>
                                    @endif
                                </article>
                            @empty
                                <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">
                                    Belum ada tanggal atau slot yang ditutup.
                                </p>
                            @endforelse
                        </section>
                    @elseif ($modal === 'slot')
                        @php
                            $slotHiddenFields = [
                                'tanggal' => $selectedSlot['tanggal'],
                                'layanan' => $selectedSlot['layanan'],
                                'jam' => $selectedSlot['jam'],
                                'jenis_hewan' => $selectedSlot['jenis_hewan'],
                                'tab' => $pageQuery['tab'],
                                'week' => $pageQuery['week'],
                            ];
                            $slotFormAction = $selectedSlotClosure
                                ? route('admin.jadwal.closures.update', $selectedSlotClosure)
                                : route('admin.jadwal.closures.store');
                            $isSlotKuotaOld = old('closure_form') === 'slot-kuota';
                            $isSlotTutupOld = old('closure_form') === 'slot-tutup';
                        @endphp

                        <dl class="grid grid-cols-3 gap-3">
                            @foreach ([
                                'Status' => ucfirst($selectedSlot['status']),
                                'Terisi' => $selectedSlot['terisi'].' / '.$selectedSlot['kapasitas'],
                                'Sisa' => $selectedSlot['sisa'],
                            ] as $term => $description)
                                <div class="flex flex-col gap-1 rounded-md bg-bg-subtle px-4 py-3">
                                    <dt class="text-dashboard-label text-text-tertiary">{{ $term }}</dt>
                                    <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $description }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        @if ($selectedDayClosure)
                            <p class="rounded-md bg-bg-muted px-4 py-3 text-dashboard-body text-text-primary">
                                Tanggal ini ditutup penuh{{ $selectedDayClosure->alasan ? ' ('.$selectedDayClosure->alasan.')' : '' }}.
                                Buka kembali lewat
                                <a href="{{ $pageUrl(['modal' => 'tutup-tanggal']) }}" class="font-semibold text-text-accent underline">Tutup tanggal</a>.
                            </p>
                        @elseif ($selectedSlot['lewat'])
                            <p class="rounded-md bg-bg-subtle px-4 py-3 text-dashboard-body text-text-secondary">
                                Slot ini sudah lewat sehingga kuotanya tidak bisa diubah.
                            </p>
                        @elseif ($selectedSlot['layanan'] === 'grooming' && $selectedSlot['catatan'] !== null && $selectedSlot['catatan'] !== 'Ditutup admin')
                            <p class="rounded-md bg-bg-subtle px-4 py-3 text-dashboard-body text-text-secondary">
                                {{ $selectedSlot['catatan'] }}. Ubah jam operasional lewat
                                <a href="{{ $pageUrl(['modal' => 'atur-kuota']) }}" class="font-semibold text-text-accent underline">Atur Kuota</a>.
                            </p>
                        @else
                            <form action="{{ $slotFormAction }}" method="POST" class="flex flex-col gap-4 rounded-md border border-border-default p-4" data-closure-form="slot-kuota">
                                @csrf
                                @if ($selectedSlotClosure)
                                    @method('PUT')
                                @endif
                                <input type="hidden" name="closure_form" value="slot-kuota">
                                @foreach ($slotHiddenFields as $field => $value)
                                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                                @endforeach
                                <input type="hidden" name="tutup" value="0">

                                <h3 class="text-dashboard-body-strong font-semibold text-text-primary">Ubah kuota slot ini</h3>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <x-input
                                        name="kuota"
                                        id="slot-kuota-pengganti"
                                        label="Kuota pengganti"
                                        type="number"
                                        :value="$isSlotKuotaOld ? old('kuota') : ($selectedSlotClosure?->kuota ?? $selectedSlot['kapasitas'])"
                                        placeholder="Contoh: 2"
                                        min="0"
                                        max="200"
                                        required
                                        :state="$isSlotKuotaOld && $errors->has('kuota') ? 'error' : 'default'"
                                    >
                                        <x-slot:leadingIcon><img src="{{ asset('images/design-system/paw-print.svg') }}" alt=""></x-slot:leadingIcon>
                                    </x-input>
                                    <x-input
                                        name="alasan"
                                        id="slot-kuota-alasan"
                                        label="Alasan (opsional)"
                                        :value="$isSlotKuotaOld ? old('alasan') : $selectedSlotClosure?->alasan"
                                        placeholder="Contoh: Groomer cuti"
                                        maxlength="150"
                                    >
                                        <x-slot:leadingIcon><img src="{{ asset('images/design-system/clipboard-text.svg') }}" alt=""></x-slot:leadingIcon>
                                    </x-input>
                                </div>
                                <div class="flex justify-end">
                                    <x-button type="submit" size="sm">Simpan kuota</x-button>
                                </div>
                            </form>

                            @if (! $selectedSlotClosure?->tutup)
                                <form action="{{ $slotFormAction }}" method="POST" class="flex flex-col gap-4 rounded-md border border-dashed border-neutral-300 p-4" data-closure-form="slot-tutup">
                                    @csrf
                                    @if ($selectedSlotClosure)
                                        @method('PUT')
                                    @endif
                                    <input type="hidden" name="closure_form" value="slot-tutup">
                                    @foreach ($slotHiddenFields as $field => $value)
                                        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                                    @endforeach
                                    <input type="hidden" name="tutup" value="1">

                                    <h3 class="text-dashboard-body-strong font-semibold text-text-primary">Tutup slot ini</h3>
                                    <x-input
                                        name="alasan"
                                        id="slot-tutup-alasan"
                                        label="Alasan (opsional)"
                                        :value="$isSlotTutupOld ? old('alasan') : null"
                                        placeholder="Contoh: Groomer izin"
                                        maxlength="150"
                                    >
                                        <x-slot:leadingIcon><img src="{{ asset('images/design-system/clipboard-text.svg') }}" alt=""></x-slot:leadingIcon>
                                    </x-input>
                                    <div class="flex justify-end">
                                        <x-button type="submit" variant="secondary" size="sm">Tutup slot</x-button>
                                    </div>
                                </form>
                            @endif

                            @if ($selectedSlotClosure)
                                <form action="{{ route('admin.jadwal.closures.destroy', $selectedSlotClosure) }}" method="POST" class="flex flex-wrap items-center justify-between gap-3 rounded-md bg-bg-muted p-4">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="tab" value="{{ $pageQuery['tab'] }}">
                                    <input type="hidden" name="week" value="{{ $pageQuery['week'] }}">
                                    <p class="text-dashboard-body text-text-primary">
                                        {{ $selectedSlotClosure->tutup ? 'Slot ini ditutup admin.' : 'Slot ini memakai kuota pengganti '.$selectedSlotClosure->kuota.'.' }}
                                    </p>
                                    <x-button type="submit" variant="ghost" size="sm">
                                        {{ $selectedSlotClosure->tutup ? 'Buka kembali slot' : 'Kembalikan kuota default' }}
                                    </x-button>
                                </form>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
        @endif
    </body>
</html>
