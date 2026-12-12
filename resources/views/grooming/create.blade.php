@php
    $formatRupiah = fn (?int $amount) => 'Rp ' . number_format((int) $amount, 0, ',', '.');
    $timeLabel = fn (?string $time) => $time ? str_replace(':', '.', substr($time, 0, 5)) : null;
    $wizardSteps = \App\Http\Controllers\GroomingController::STEPS;
    $screeningQuestions = \App\Http\Controllers\GroomingController::SCREENING_QUESTIONS;

    /** Pilihan wizard yang dibawa antar langkah: boolean jadi 1/0, nilai kosong dibuang. */
    $stateQuery = collect($wizard)
        ->map(fn ($value) => is_bool($value) ? (int) $value : $value)
        ->reject(fn ($value) => $value === null)
        ->all();
    $stepUrl = fn (int $target, array $extra = []) => route('grooming.create', array_filter(
        array_replace($stateQuery, ['step' => $target], $extra),
        fn ($value) => $value !== null,
    ));
    $hiddenState = fn (array $except = []) => collect($stateQuery)->except($except);

    $cardClass = 'flex flex-col gap-6 rounded-2xl border border-border-default bg-bg-surface p-5 sm:p-6';
    $eyebrowClass = 'text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary';
    $sectionHeadClass = 'flex flex-col gap-1';
    $hintClass = 'text-dashboard-label text-text-secondary';
    $choiceClass = fn (bool $isSelected) => \Illuminate\Support\Arr::toCssClasses([
        'relative flex gap-3 rounded-2xl border p-4 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700',
        'border-border-strong bg-neutral-100 ring-1 ring-border-strong' => $isSelected,
        'border-border-default bg-bg-surface hover:border-border-strong' => ! $isSelected,
    ]);
    $radioDotClass = fn (bool $isSelected) => $isSelected
        ? 'size-5 shrink-0 rounded-full border-[6px] border-border-strong bg-bg-surface'
        : 'size-5 shrink-0 rounded-full border-2 border-neutral-300 bg-bg-surface';
    $pillOptionClass = 'inline-flex h-9 cursor-pointer items-center justify-center rounded-pill border border-border-default px-4 text-ui-button-sm font-semibold text-text-secondary transition-colors peer-checked:border-border-strong peer-checked:bg-bg-inverse peer-checked:text-text-inverse peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-yellow-700';
    $fieldErrorClass = 'text-ui-caption font-medium text-status-cancelled-fg';
    $closeButtonClass = 'inline-flex size-9 shrink-0 items-center justify-center rounded-md text-neutral-700 transition-colors hover:bg-bg-subtle';
    $iconFieldClass = 'group flex h-11 items-center gap-2.5 rounded-md border border-border-default bg-bg-surface px-3 focus-within:border-border-strong focus-within:ring-2 focus-within:ring-action-primary/30';
    $iconInputClass = 'min-w-0 flex-1 border-0 bg-transparent p-0 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-0';
    $arrowLeftIcon = '<svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5" /><path d="m12 19-7-7 7-7" /></svg>';
    $arrowRightIcon = '<svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="m12 5 7 7-7 7" /></svg>';
    $pawIcon = '<svg class="size-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-icon="paw"><circle cx="11" cy="4" r="2" /><circle cx="18" cy="8" r="2" /><circle cx="20" cy="16" r="2" /><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z" /></svg>';
    $clipboardIcon = '<svg class="size-5 shrink-0 text-text-tertiary transition-colors group-focus-within:text-text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-icon="clipboard"><rect x="8" y="2" width="8" height="4" rx="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><path d="M9 12h6M9 16h4" /></svg>';
    $petInitial = fn ($pet) => mb_strtoupper(mb_substr((string) $pet->name, 0, 1));
    $speciesLabel = $selectedPet ? ucfirst(strtolower((string) $selectedPet->species)) : null;
    $caretaker = $isPetHotel ? 'penjaga' : 'groomer';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Buat Reservasi | Hugo Petshop</title>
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
            <x-sidebar-user
                active-item="Buat Reservasi"
                :name="auth()->user()?->name ?? 'Tamu'"
                class="hidden md:flex"
            />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar :date="now()->locale('id')->translatedFormat('l, j F Y')" />

                <header class="flex flex-col gap-1">
                    <h1 class="text-dashboard-page-title font-semibold text-text-primary">Buat reservasi</h1>
                    <p class="text-dashboard-body text-text-secondary">4 langkah singkat. Slot terkunci setelah DP diverifikasi admin.</p>
                </header>

                {{-- Konfirmasi booking berhasil --}}
                @if (session('success'))
                    <section
                        role="status"
                        aria-labelledby="booking-success-title"
                        class="flex flex-col gap-4 rounded-2xl border border-status-approved-fg/30 bg-status-approved-bg p-5"
                        data-booking-success
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <h2 id="booking-success-title" class="text-dashboard-section-title font-semibold text-status-approved-fg">
                                    {{ $latestReservation ? 'Reservasi terkirim' : 'Berhasil' }}
                                </h2>
                                <p class="text-dashboard-body text-status-approved-fg">{{ session('success') }}</p>
                            </div>
                            @if ($latestReservation)
                                <x-badge-status :status="$latestReservation->labelStatus()" />
                            @endif
                        </div>

                        @if ($latestReservation)
                            @php
                                $bookedSchedule = $latestReservation->tanggal_checkout
                                    ? $latestReservation->tanggal->locale('id')->translatedFormat('j M') . ' – ' . $latestReservation->tanggal_checkout->locale('id')->translatedFormat('j M Y') . ' · ' . $latestReservation->jumlah_hari . ' malam'
                                    : $latestReservation->tanggal->locale('id')->translatedFormat('j M Y') . ', ' . $timeLabel((string) $latestReservation->jam);
                            @endphp
                            <dl class="grid grid-cols-2 gap-3 rounded-md bg-bg-surface p-4 sm:grid-cols-3 lg:grid-cols-6">
                                @foreach ([
                                    'Kode booking' => $latestReservation->kode_booking,
                                    'Jadwal' => $bookedSchedule,
                                    'Paket' => $latestReservation->service?->name ?? '-',
                                    'Anabul' => $latestReservation->nama_hewan,
                                    'Total' => $formatRupiah($latestReservation->total_biaya),
                                    'DP' => $latestReservation->nominal_dp > 0 ? $formatRupiah($latestReservation->nominal_dp) : 'Tanpa DP',
                                ] as $term => $description)
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <dt class="{{ $eyebrowClass }}">{{ $term }}</dt>
                                        <dd class="truncate text-dashboard-body-strong font-semibold text-text-primary">{{ $description }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </section>
                @endif

                {{-- Stepper 4 langkah, selebar konten. Langkah yang pernah dicapai (<= max_step) tetap bisa diklik bolak-balik. --}}
                <nav aria-label="Langkah reservasi">
                    <ol class="grid w-full grid-cols-1 gap-3 sm:grid-cols-4">
                        @foreach ($wizardSteps as $number => $stepLabel)
                            @php
                                $isActive = $number === $step;
                                $isReachable = ! $isActive && $number <= $wizard['max_step'];
                                $isDone = $isReachable && $number < $wizard['max_step'];
                                $stepState = match (true) {
                                    $isActive => 'active',
                                    $isDone => 'done',
                                    $isReachable => 'reached',
                                    default => 'todo',
                                };
                                $stepBoxClass = [
                                    'flex items-center gap-3 rounded-2xl bg-bg-surface px-4 py-3.5 text-ui-button-sm font-semibold transition-colors',
                                    'border-2 border-border-strong text-text-primary' => $isActive,
                                    'border border-border-default text-text-primary hover:border-border-strong' => $isReachable,
                                    'border border-border-default text-text-tertiary' => ! $isActive && ! $isReachable,
                                ];
                            @endphp
                            <li data-step-state="{{ $stepState }}">
                                @if ($isReachable)
                                    <a href="{{ $stepUrl($number) }}" @class($stepBoxClass)>
                                        @if ($isDone)
                                            <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-yellow-600 text-text-primary" aria-hidden="true">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7" /></svg>
                                            </span>
                                        @else
                                            <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-bg-subtle text-ui-label font-bold text-text-primary">{{ $number }}</span>
                                        @endif
                                        {{ $stepLabel }}
                                    </a>
                                @else
                                    <span @class($stepBoxClass) @if ($isActive) aria-current="step" @endif>
                                        <span @class([
                                            'inline-flex size-7 shrink-0 items-center justify-center rounded-full text-ui-label font-bold',
                                            'bg-bg-inverse text-text-inverse' => $isActive,
                                            'bg-bg-subtle text-text-tertiary' => ! $isActive,
                                        ])>{{ $number }}</span>
                                        {{ $stepLabel }}
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>

                <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div class="{{ $cardClass }}" data-wizard-step="{{ $step }}" data-layanan="{{ $wizard['layanan'] }}">
                        @if ($errors->any() && $modal === null)
                            <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg" data-booking-errors>
                                <ul class="list-disc pl-5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($step === 1)
                            {{-- Langkah 1: layanan & anabul (kartu = tautan, RINGKASAN ikut berubah) --}}
                            <section class="flex flex-col gap-3" aria-labelledby="layanan-title">
                                <h2 id="layanan-title" class="{{ $eyebrowClass }}">Pilih layanan</h2>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @foreach ([
                                        'grooming' => ['Grooming', 'Mandi & perawatan · ± ' . $slotDuration . ' menit', $cheapestPrice !== null ? 'Mulai ' . $formatRupiah($cheapestPrice) : 'Paket segera hadir'],
                                        'pet-hotel' => ['Pet Hotel', 'Menginap · dihitung per hari', 'Mulai ' . $formatRupiah($petHotelStartingPrice) . ' / hari'],
                                    ] as $serviceKey => [$serviceTitle, $serviceHint, $servicePrice])
                                        @php $isSelectedService = $wizard['layanan'] === $serviceKey; @endphp
                                        <a
                                            href="{{ route('grooming.create', array_filter(['layanan' => $serviceKey, 'pet_id' => $wizard['pet_id']])) }}"
                                            class="{{ $choiceClass($isSelectedService) }} items-start"
                                            data-choice="layanan-{{ $serviceKey }}"
                                            @if ($isSelectedService) aria-current="true" @endif
                                        >
                                            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-yellow-100 text-text-primary" aria-hidden="true">
                                                @if ($serviceKey === 'grooming')
                                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-icon="scissors"><circle cx="6" cy="6" r="3" /><circle cx="6" cy="18" r="3" /><path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12" /></svg>
                                                @else
                                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-icon="house"><path d="M3 10.5 12 3l9 7.5" /><path d="M5 9.5V21h14V9.5" /><path d="M10 21v-6h4v6" /></svg>
                                                @endif
                                            </span>
                                            <span class="flex min-w-0 flex-1 flex-col gap-0.5 pr-6">
                                                <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $serviceTitle }}</span>
                                                <span class="{{ $hintClass }}">{{ $serviceHint }}</span>
                                                <span class="pt-1 text-dashboard-body font-bold text-text-primary">{{ $servicePrice }}</span>
                                            </span>
                                            <span class="absolute right-4 top-4 {{ $radioDotClass($isSelectedService) }}" aria-hidden="true" data-radio="{{ $isSelectedService ? 'on' : 'off' }}"></span>
                                        </a>
                                    @endforeach
                                </div>
                            </section>

                            <section class="flex flex-col gap-3" aria-labelledby="anabul-title">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="{{ $sectionHeadClass }}">
                                        <h2 id="anabul-title" class="{{ $eyebrowClass }}">Pilih anabul</h2>
                                        <p class="{{ $hintClass }}">Data ras, berat &amp; catatan diambil dari Anabul Saya.</p>
                                    </div>
                                    <x-button variant="secondary" size="sm" :href="$stepUrl(1, ['modal' => 'tambah-anabul'])">Tambah anabul +</x-button>
                                </div>

                                @if ($pets->isEmpty())
                                    <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">
                                        Belum ada anabul di akunmu. Tambahkan dulu lewat tombol Tambah anabul.
                                    </p>
                                @else
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        @foreach ($pets as $pet)
                                            @php
                                                $isSelectedPet = $wizard['pet_id'] === $pet->id;
                                                $petChange = match (true) {
                                                    $isSelectedPet => [],
                                                    ($petSpeciesById[$pet->id] ?? null) === ($selectedPet ? ($petSpeciesById[$selectedPet->id] ?? null) : null) => ['pet_id' => $pet->id, 'catatan_pemilik' => null],
                                                    default => ['pet_id' => $pet->id, 'service_id' => null, 'catatan_pemilik' => null],
                                                };
                                            @endphp
                                            <a
                                                href="{{ $stepUrl(1, $petChange) }}"
                                                class="{{ $choiceClass($isSelectedPet) }} flex-col"
                                                data-pet-id="{{ $pet->id }}"
                                                @if ($isSelectedPet) aria-current="true" @endif
                                            >
                                                <span class="flex items-start gap-3">
                                                    @if ($pet->photo_path)
                                                        <img src="{{ asset($pet->photo_path) }}" alt="" class="size-11 shrink-0 rounded-full object-cover">
                                                    @else
                                                        <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-neutral-100 text-dashboard-body-strong font-bold text-text-primary" aria-hidden="true">{{ $petInitial($pet) }}</span>
                                                    @endif
                                                    <span class="flex min-w-0 flex-1 flex-col">
                                                        <span class="truncate text-dashboard-body-strong font-semibold text-text-primary">{{ $pet->name }}</span>
                                                        <span class="{{ $hintClass }}">{{ ucfirst(strtolower($pet->species)) }} · {{ ucfirst(strtolower($pet->gender)) }}</span>
                                                    </span>
                                                    <span class="{{ $radioDotClass($isSelectedPet) }}" aria-hidden="true" data-radio="{{ $isSelectedPet ? 'on' : 'off' }}"></span>
                                                </span>
                                                <span class="grid grid-cols-2 gap-2 border-t border-neutral-100 pt-3">
                                                    <span class="flex min-w-0 flex-col">
                                                        <span class="text-ui-caption text-text-tertiary">Ras</span>
                                                        <span class="truncate text-dashboard-label font-bold text-text-primary">{{ $pet->breed }}</span>
                                                    </span>
                                                    <span class="flex min-w-0 flex-col">
                                                        <span class="text-ui-caption text-text-tertiary">Berat</span>
                                                        <span class="truncate text-dashboard-label font-bold text-text-primary">{{ $pet->weight }}</span>
                                                    </span>
                                                </span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                                @error('pet_id')
                                    <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                @enderror
                            </section>

                            <div class="flex items-center justify-between gap-3 border-t border-border-default pt-5">
                                <span class="text-dashboard-label text-text-tertiary">Langkah 1 dari 4</span>
                                <x-button size="sm" :href="$stepUrl(2)" content-class="inline-flex items-center gap-2"><span>Lanjut</span>{!! $arrowRightIcon !!}</x-button>
                            </div>
                        @elseif ($step === 2 && ! $isPetHotel)
                            {{-- Langkah 2 Grooming: paket, tanggal, jam --}}
                            <section class="flex flex-col gap-3" aria-labelledby="paket-title">
                                <div class="{{ $sectionHeadClass }}">
                                    <h2 id="paket-title" class="{{ $eyebrowClass }}">Paket grooming</h2>
                                    <p class="{{ $hintClass }}">Paket ditampilkan sesuai jenis anabul ({{ $selectedPet->name }} · {{ $speciesLabel }}).</p>
                                </div>

                                @forelse ($matchingServices as $service)
                                    @php $isSelectedPackage = $wizard['service_id'] === $service->id; @endphp
                                    <a
                                        href="{{ $stepUrl(2, ['service_id' => $service->id]) }}"
                                        class="{{ $choiceClass($isSelectedPackage) }} flex-col"
                                        data-service-id="{{ $service->id }}"
                                        @if ($isSelectedPackage) aria-current="true" @endif
                                    >
                                        <span class="flex items-start gap-3">
                                            <span class="mt-0.5 {{ $radioDotClass($isSelectedPackage) }}" aria-hidden="true" data-radio="{{ $isSelectedPackage ? 'on' : 'off' }}"></span>
                                            <span class="flex flex-col gap-0.5">
                                                <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $service->name }}</span>
                                                @if ($service->target_pet)
                                                    <span class="{{ $hintClass }}">Untuk {{ $service->target_pet }}</span>
                                                @endif
                                            </span>
                                        </span>
                                        @if (! empty($service->features))
                                            <ul class="flex flex-wrap gap-x-4 gap-y-1 pl-8 text-dashboard-label text-text-secondary">
                                                @foreach ($service->features as $feature)
                                                    <li>✓ {{ is_array($feature) ? ($feature['label'] ?? implode(' ', $feature)) : $feature }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        <span class="mt-3 flex flex-wrap gap-8 pl-8" data-package-facts>
                                            @foreach ([
                                                'Harga' => $formatRupiah($service->price),
                                                'DP' => $formatRupiah(min(max((int) $service->dp_amount, 0), (int) $service->price)),
                                                'Durasi' => $service->duration_note ?: '± ' . $slotDuration . ' menit',
                                            ] as $factLabel => $factValue)
                                                <span class="flex flex-col gap-0.5">
                                                    <span class="text-ui-caption text-text-tertiary">{{ $factLabel }}</span>
                                                    <span class="text-dashboard-body-strong font-bold text-text-primary">{{ $factValue }}</span>
                                                </span>
                                            @endforeach
                                        </span>
                                    </a>
                                @empty
                                    <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">Belum ada paket grooming untuk {{ strtolower((string) $speciesLabel) }}.</p>
                                @endforelse
                                @error('service_id')
                                    <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                @enderror
                            </section>

                            <section class="flex flex-col gap-3" aria-labelledby="tanggal-title">
                                <div class="{{ $sectionHeadClass }}">
                                    <h2 id="tanggal-title" class="{{ $eyebrowClass }}">Pilih tanggal</h2>
                                    <p class="{{ $hintClass }}">{{ $openingHoursSummary }}</p>
                                </div>

                                <div class="flex flex-wrap gap-2" data-date-options>
                                    @foreach ($dateOptions as $option)
                                        @php
                                            $isSelectedDate = $option['date'] === $selectedDate;
                                            $isDateDisabled = $option['closed'] || $option['available'] === 0;
                                            $dateCardClass = \Illuminate\Support\Arr::toCssClasses([
                                                'flex w-[72px] flex-col items-center justify-center gap-0.5 rounded-2xl border py-3.5 text-center transition-colors',
                                                'border-border-strong bg-bg-inverse text-text-inverse' => $isSelectedDate,
                                                'border-border-default bg-bg-surface text-text-primary hover:border-border-strong' => ! $isSelectedDate && ! $isDateDisabled,
                                                'cursor-not-allowed border-dashed border-border-default bg-bg-subtle text-text-tertiary' => ! $isSelectedDate && $isDateDisabled,
                                            ]);
                                        @endphp
                                        @if ($isDateDisabled && ! $isSelectedDate)
                                            <span class="{{ $dateCardClass }}" data-date="{{ $option['date'] }}" aria-disabled="true">
                                                <span class="text-ui-caption font-semibold uppercase">{{ $option['day'] }}</span>
                                                <span class="text-dashboard-page-title font-bold leading-none">{{ $option['number'] }}</span>
                                                <span class="text-ui-caption">{{ $option['closed'] ? 'Tutup' : 'Penuh' }}</span>
                                            </span>
                                        @else
                                            <a href="{{ $stepUrl(2, ['tanggal' => $option['date'], 'jam' => null]) }}" class="{{ $dateCardClass }}" data-date="{{ $option['date'] }}" @if ($isSelectedDate) aria-current="date" @endif>
                                                <span class="text-ui-caption font-semibold uppercase">{{ $option['day'] }}</span>
                                                <span class="text-dashboard-page-title font-bold leading-none">{{ $option['number'] }}</span>
                                                <span class="text-ui-caption">{{ $option['month'] }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                                @error('tanggal')
                                    <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                @enderror
                            </section>

                            <section class="flex flex-col gap-3" aria-labelledby="jam-title">
                                <div class="{{ $sectionHeadClass }}">
                                    <h2 id="jam-title" class="{{ $eyebrowClass }}">Pilih jam</h2>
                                    <p class="{{ $hintClass }}">
                                        {{ \Illuminate\Support\Carbon::parse($selectedDate)->locale('id')->translatedFormat('l, j F Y') }} · {{ $breakSummary }}
                                    </p>
                                </div>

                                @if ($isClosed)
                                    <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">
                                        Grooming tutup pada tanggal ini{{ $closedReason ? ': ' . $closedReason : '' }}. Pilih tanggal lain.
                                    </p>
                                @else
                                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-7">
                                        @foreach ($slots as $slot)
                                            @php
                                                $isSelectedTime = $wizard['jam'] === $slot['jam'] && $slot['tersedia'];
                                                $slotNote = match (true) {
                                                    $slot['tutup'] => 'Tutup',
                                                    $slot['lewat'] => 'Lewat',
                                                    $slot['sisa'] <= 0 => 'Penuh',
                                                    default => $slot['sisa'] . ' sisa',
                                                };
                                                $slotCardClass = \Illuminate\Support\Arr::toCssClasses([
                                                    'flex flex-col items-center rounded-2xl border py-2.5 text-center transition-colors',
                                                    'border-border-strong bg-bg-inverse text-text-inverse' => $isSelectedTime,
                                                    'border-border-default bg-bg-surface text-text-primary hover:border-border-strong' => ! $isSelectedTime && $slot['tersedia'],
                                                    'cursor-not-allowed border-dashed border-border-default bg-bg-subtle text-text-tertiary' => ! $slot['tersedia'],
                                                ]);
                                            @endphp
                                            @if ($slot['tersedia'])
                                                <a href="{{ $stepUrl(2, ['jam' => $slot['jam']]) }}" class="{{ $slotCardClass }}" data-slot="{{ $slot['jam'] }}" @if ($isSelectedTime) aria-current="time" @endif>
                                                    <span class="text-dashboard-body-strong font-semibold">{{ $slot['label'] }}</span>
                                                    <span class="text-ui-caption">{{ $slotNote }}</span>
                                                </a>
                                            @else
                                                <span class="{{ $slotCardClass }}" data-slot="{{ $slot['jam'] }}" aria-disabled="true">
                                                    <span class="text-dashboard-body-strong font-semibold">{{ $slot['label'] }}</span>
                                                    <span class="text-ui-caption">{{ $slotNote }}</span>
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                                @error('jam')
                                    <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                @enderror
                            </section>

                            <div class="flex flex-wrap items-center gap-3 border-t border-border-default pt-5">
                                <x-button variant="ghost" size="sm" :href="$stepUrl(1)" content-class="inline-flex items-center gap-2">{!! $arrowLeftIcon !!}<span>Kembali</span></x-button>
                                <div class="ml-auto flex items-center gap-4">
                                    <span class="text-dashboard-label text-text-tertiary">Langkah 2 dari 4</span>
                                    <x-button size="sm" :href="$stepUrl(3)" content-class="inline-flex items-center gap-2"><span>Lanjut</span>{!! $arrowRightIcon !!}</x-button>
                                </div>
                            </div>
                        @elseif ($step === 2)
                            {{-- Langkah 2 Pet Hotel: harga otomatis & tanggal menginap --}}
                            <section class="flex flex-col gap-3" aria-labelledby="harga-hotel-title">
                                <div class="{{ $sectionHeadClass }}">
                                    <h2 id="harga-hotel-title" class="{{ $eyebrowClass }}">Harga per hari</h2>
                                    <p class="{{ $hintClass }}">Ukuran dipilih otomatis dari berat di Anabul Saya.</p>
                                </div>

                                @if ($hotelRate)
                                    <div class="{{ $choiceClass(true) }} flex-wrap items-center justify-between" data-hotel-rate="{{ $hotelRate['ukuran'] }}">
                                        <span class="flex min-w-0 items-center gap-3">
                                            <span class="{{ $radioDotClass(true) }}" aria-hidden="true" data-radio="on"></span>
                                            <span class="flex min-w-0 flex-col gap-0.5">
                                                <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $hotelRate['label'] }}</span>
                                                <span class="{{ $hintClass }}">{{ $formatRupiah($hotelRate['harga']) }} / hari · DP {{ $formatRupiah($stay ? $summary['dp'] : $hotelDeposit) }}</span>
                                            </span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 rounded-pill bg-brand-yellow-100 px-3 py-1.5 text-ui-caption font-semibold text-text-primary" data-pet-weight>
                                            <svg class="size-4 shrink-0 text-text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-icon="scale"><rect x="3" y="3" width="18" height="18" rx="4" /><path d="M8 8.5a6 6 0 0 1 8 0l-2.5 3a2 2 0 0 0-3 0z" /></svg>
                                            {{ $selectedPet->name }} · {{ $selectedPet->weight }}
                                        </span>
                                    </div>
                                @else
                                    <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">Pet Hotel belum bisa dipesan online. Hubungi admin lewat WhatsApp.</p>
                                @endif
                                @error('layanan')
                                    <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                @enderror
                            </section>

                            <section class="flex flex-col gap-3" aria-labelledby="menginap-title">
                                <div class="{{ $sectionHeadClass }}">
                                    <h2 id="menginap-title" class="{{ $eyebrowClass }}">Pilih tanggal menginap</h2>
                                    <p class="{{ $hintClass }}">Klik tanggal check-in, lalu tanggal check-out. Sisa = kandang {{ strtolower((string) $speciesLabel) }} kosong per malam.</p>
                                </div>

                                <div class="grid grid-cols-5 gap-2 sm:grid-cols-10">
                                    @foreach ($hotelDateCards as $card)
                                        @php
                                            $isEdge = in_array($card['role'], ['checkin', 'checkout'], true);
                                            $hotelCardClass = \Illuminate\Support\Arr::toCssClasses([
                                                'flex flex-col items-center gap-0.5 rounded-2xl border px-2 py-3 text-center transition-colors',
                                                'border-border-strong bg-bg-inverse text-text-inverse' => $isEdge,
                                                'border-brand-yellow-300 bg-brand-yellow-100 text-text-primary' => $card['role'] === 'menginap',
                                                'border-border-default bg-bg-surface text-text-primary hover:border-border-strong' => $card['role'] === null && $card['query'] !== null,
                                                'cursor-not-allowed border-dashed border-border-default bg-bg-subtle text-text-tertiary' => $card['role'] === null && $card['query'] === null,
                                            ]);
                                        @endphp
                                        @if ($card['query'] !== null)
                                            <a href="{{ $stepUrl(2, $card['query']) }}" class="{{ $hotelCardClass }}" data-stay-date="{{ $card['date'] }}" data-stay-role="{{ $card['role'] ?? 'none' }}">
                                                <span class="text-ui-eyebrow font-bold tracking-ui-eyebrow">{{ $card['day'] }}</span>
                                                <span class="text-dashboard-section-title font-bold">{{ $card['number'] }}</span>
                                                <span class="text-ui-caption">{{ $card['note'] }}</span>
                                            </a>
                                        @else
                                            <span class="{{ $hotelCardClass }}" data-stay-date="{{ $card['date'] }}" data-stay-role="{{ $card['role'] ?? 'none' }}" aria-disabled="true">
                                                <span class="text-ui-eyebrow font-bold tracking-ui-eyebrow">{{ $card['day'] }}</span>
                                                <span class="text-dashboard-section-title font-bold">{{ $card['number'] }}</span>
                                                <span class="text-ui-caption">{{ $card['note'] }}</span>
                                            </span>
                                        @endif
                                    @endforeach
                                </div>

                                <div class="grid grid-cols-1 items-stretch gap-2 sm:grid-cols-[1fr_auto_1fr_auto]" data-stay-summary>
                                    <div class="flex flex-col gap-0.5 rounded-2xl bg-neutral-100 px-5 py-4" data-stay-box="checkin">
                                        <span class="{{ $eyebrowClass }}">Check-in</span>
                                        <span class="text-dashboard-body-strong font-semibold text-text-primary">
                                            {{ $wizard['checkin'] ? \Illuminate\Support\Carbon::parse($wizard['checkin'])->locale('id')->translatedFormat('l, j M Y') : 'Pilih tanggal' }}
                                        </span>
                                        <span class="text-dashboard-label text-text-secondary">Mulai {{ $checkInTime }}</span>
                                    </div>
                                    <span class="hidden items-center text-text-tertiary sm:flex" aria-hidden="true">→</span>
                                    <div class="flex flex-col gap-0.5 rounded-2xl bg-neutral-100 px-5 py-4" data-stay-box="checkout">
                                        <span class="{{ $eyebrowClass }}">Check-out</span>
                                        <span class="text-dashboard-body-strong font-semibold text-text-primary">
                                            {{ $wizard['checkout'] ? \Illuminate\Support\Carbon::parse($wizard['checkout'])->locale('id')->translatedFormat('l, j M Y') : 'Pilih tanggal' }}
                                        </span>
                                        <span class="text-dashboard-label text-text-secondary">Paling lambat {{ $checkOutTime }}</span>
                                    </div>
                                    <div class="flex min-w-20 flex-col items-center justify-center rounded-2xl bg-bg-inverse px-5 py-3 text-text-inverse" data-stay-nights>
                                        <span class="text-dashboard-page-title font-bold leading-none">{{ $stay['malam'] ?? 0 }}</span>
                                        <span class="text-dashboard-label">malam</span>
                                    </div>
                                </div>
                                @error('checkin')
                                    <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                @enderror
                            </section>

                            <div class="flex flex-wrap items-center gap-3 border-t border-border-default pt-5">
                                <x-button variant="ghost" size="sm" :href="$stepUrl(1)" content-class="inline-flex items-center gap-2">{!! $arrowLeftIcon !!}<span>Kembali</span></x-button>
                                <div class="ml-auto flex items-center gap-4">
                                    <span class="text-dashboard-label text-text-tertiary">Langkah 2 dari 4</span>
                                    <x-button size="sm" :href="$stepUrl(3)" content-class="inline-flex items-center gap-2"><span>Lanjut</span>{!! $arrowRightIcon !!}</x-button>
                                </div>
                            </div>
                        @elseif ($step === 3)
                            {{-- Langkah 3: skrining awal (+ syarat penitipan untuk Pet Hotel) --}}
                            <form action="{{ route('grooming.create') }}" method="GET" class="flex flex-col gap-6" data-step-form="3">
                                <button type="submit" name="step" value="4" class="sr-only" tabindex="-1" aria-hidden="true">Lanjut</button>
                                @foreach ($hiddenState([...array_keys($screeningQuestions), 'catatan_pemilik', 'syarat_disetujui', 'step']) as $field => $value)
                                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                                @endforeach

                                <fieldset class="flex flex-col gap-3">
                                    <div class="{{ $sectionHeadClass }}">
                                        <legend class="{{ $eyebrowClass }}">Skrining awal</legend>
                                        <p class="{{ $hintClass }}">Jawab sesuai kondisi {{ $selectedPet->name }} saat ini. {{ ucfirst($caretaker) }} tetap cek ulang saat anabul datang.</p>
                                    </div>

                                    <div class="flex w-full max-w-[440px] flex-col gap-3">
                                        @foreach ($screeningQuestions as $field => [$question])
                                            <div class="flex items-center justify-between gap-4 rounded-xl border border-border-default px-4 py-3" data-screening="{{ $field }}">
                                                <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $question }}</span>
                                                <span class="flex items-center gap-2" role="radiogroup" aria-label="{{ $question }}">
                                                    @foreach ([1 => 'Ya', 0 => 'Tidak'] as $answer => $answerLabel)
                                                        <label class="block">
                                                            <input type="radio" name="{{ $field }}" value="{{ $answer }}" class="peer sr-only" @checked((int) $wizard[$field] === $answer)>
                                                            <span class="{{ $pillOptionClass }} h-8">{{ $answerLabel }}</span>
                                                        </label>
                                                    @endforeach
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </fieldset>

                                <div class="flex flex-col gap-2">
                                    <label for="catatan-pemilik" class="text-ui-label font-semibold text-text-primary">Catatan pemilik untuk {{ $caretaker }} (opsional)</label>
                                    <span class="group flex h-12 items-center gap-3 rounded-xl border border-border-default bg-bg-surface px-4 focus-within:border-border-strong focus-within:ring-2 focus-within:ring-action-primary/30">
                                        {!! $clipboardIcon !!}
                                        <input
                                            id="catatan-pemilik"
                                            type="text"
                                            name="catatan_pemilik"
                                            value="{{ $wizard['catatan_pemilik'] }}"
                                            maxlength="500"
                                            placeholder="{{ $isPetHotel ? 'Makan 2x sehari, bawa makanan sendiri' : 'Takut hair dryer, lebih tenang kalau dipegang pelan' }}"
                                            class="min-w-0 flex-1 border-0 bg-transparent p-0 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-0"
                                        >
                                    </span>
                                    <p class="text-ui-caption text-text-tertiary">Terisi dari catatan di Anabul Saya. Perubahan di sini hanya disimpan untuk reservasi ini.</p>
                                </div>

                                @if ($isPetHotel)
                                    <section class="flex flex-col gap-4 rounded-2xl border border-brand-yellow-700 bg-neutral-100 p-6" aria-labelledby="syarat-title" data-pet-hotel-terms>
                                        <h3 id="syarat-title" class="text-dashboard-body-strong font-semibold text-text-primary">Syarat penitipan</h3>
                                        <ol class="flex flex-col gap-1.5 text-dashboard-body text-text-primary">
                                            @foreach (\App\Http\Controllers\GroomingController::PET_HOTEL_TERMS as $index => $term)
                                                <li class="flex gap-2"><span class="font-semibold">{{ $index + 1 }}.</span><span>{{ $term }}</span></li>
                                            @endforeach
                                        </ol>
                                        <label for="syarat-disetujui" class="flex cursor-pointer items-start gap-3">
                                            <input id="syarat-disetujui" type="checkbox" name="syarat_disetujui" value="1" @checked($wizard['syarat_disetujui']) class="mt-0.5 size-5 shrink-0 rounded-sm border-border-default accent-action-secondary">
                                            <span class="flex flex-col gap-0.5">
                                                <span class="text-dashboard-body-strong font-semibold text-text-primary">Saya sudah membaca dan menyetujui syarat penitipan di atas.</span>
                                                <span class="text-dashboard-label text-text-secondary">Wajib dicentang untuk lanjut ke pembayaran DP.</span>
                                            </span>
                                        </label>
                                        @error('syarat_disetujui')
                                            <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                        @enderror
                                    </section>
                                @endif

                                <div class="flex flex-wrap items-center gap-3 border-t border-border-default pt-5">
                                    <x-button type="submit" variant="ghost" size="sm" name="step" value="2" content-class="inline-flex items-center gap-2">{!! $arrowLeftIcon !!}<span>Kembali</span></x-button>
                                    <div class="ml-auto flex items-center gap-4">
                                        <span class="text-dashboard-label text-text-tertiary">Langkah 3 dari 4</span>
                                        <x-button type="submit" size="sm" name="step" value="4" content-class="inline-flex items-center gap-2"><span>Lanjut</span>{!! $arrowRightIcon !!}</x-button>
                                    </div>
                                </div>
                            </form>
                        @else
                            {{-- Langkah 4: bayar DP --}}
                            @php
                                $submittedFields = $isPetHotel
                                    ? ['layanan', 'pet_id', 'checkin', 'checkout', 'syarat_disetujui']
                                    : ['layanan', 'pet_id', 'service_id', 'tanggal', 'jam'];
                                $selectedMethod = old('metode_bayar', $wizard['metode_bayar'] ?? 'qris') === 'transfer' ? 'transfer' : 'qris';
                                $paymentMethods = [
                                    'qris' => [
                                        'QRIS',
                                        'GoPay, OVO, DANA, ShopeePay, m-banking',
                                        '[#metode\_qris:checked~*_&]:border-border-strong [#metode\_qris:checked~*_&]:bg-neutral-100 [#metode\_qris:checked~*_&]:ring-1 [#metode\_qris:checked~*_&]:ring-border-strong [#metode\_qris:focus-visible~*_&]:outline-2 [#metode\_qris:focus-visible~*_&]:outline-offset-2 [#metode\_qris:focus-visible~*_&]:outline-brand-yellow-700',
                                        '[#metode\_qris:checked~*_&]:border-[6px] [#metode\_qris:checked~*_&]:border-border-strong',
                                    ],
                                    'transfer' => [
                                        'Transfer bank',
                                        'Transfer manual ke rekening ' . $payment['shop_name'],
                                        '[#metode\_transfer:checked~*_&]:border-border-strong [#metode\_transfer:checked~*_&]:bg-neutral-100 [#metode\_transfer:checked~*_&]:ring-1 [#metode\_transfer:checked~*_&]:ring-border-strong [#metode\_transfer:focus-visible~*_&]:outline-2 [#metode\_transfer:focus-visible~*_&]:outline-offset-2 [#metode\_transfer:focus-visible~*_&]:outline-brand-yellow-700',
                                        '[#metode\_transfer:checked~*_&]:border-[6px] [#metode\_transfer:checked~*_&]:border-border-strong',
                                    ],
                                ];
                            @endphp
                            <form action="{{ route('grooming.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-6" data-step-form="4">
                                @csrf
                                @foreach ([...$submittedFields, ...array_keys($screeningQuestions), 'catatan_pemilik'] as $field)
                                    @if (isset($stateQuery[$field]))
                                        <input type="hidden" name="{{ $field }}" value="{{ $stateQuery[$field] }}">
                                    @endif
                                @endforeach

                                @if ($summary['dp'] > 0)
                                    {{--
                                        Radio metode bayar = sibling langsung dari grid kartu & kedua panel, jadi panel dibuka murni
                                        lewat peer-checked/qris dan peer-checked/transfer. Kartu ada di dalam grid (bukan sibling),
                                        sehingga border & titik radionya memakai selektor sibling yang sama: #metode_x:checked ~ * .kartu.
                                    --}}
                                    <fieldset class="flex flex-col gap-4" data-payment-methods>
                                        <legend class="sr-only">Metode bayar DP</legend>
                                        <div class="{{ $sectionHeadClass }}">
                                            <h3 class="{{ $eyebrowClass }}">Metode bayar DP</h3>
                                            <p class="{{ $hintClass }}">Nominal DP tetap sesuai paket. Sisa dibayar di toko saat layanan.</p>
                                        </div>

                                        <input type="radio" name="metode_bayar" id="metode_qris" value="qris" class="peer/qris sr-only" @checked($selectedMethod === 'qris')>
                                        <input type="radio" name="metode_bayar" id="metode_transfer" value="transfer" class="peer/transfer sr-only" @checked($selectedMethod === 'transfer')>

                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            @foreach ($paymentMethods as $method => [$methodLabel, $methodHint, $cardCheckedClass, $dotCheckedClass])
                                                <label for="metode_{{ $method }}" class="flex h-full cursor-pointer items-center gap-3 rounded-2xl border border-border-default bg-bg-surface p-4 transition-colors hover:border-border-strong {{ $cardCheckedClass }}" data-payment-method="{{ $method }}">
                                                    <span class="size-5 shrink-0 rounded-full border-2 border-neutral-300 bg-bg-surface {{ $dotCheckedClass }}" aria-hidden="true" data-radio-dot></span>
                                                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-yellow-100 text-text-primary" aria-hidden="true">
                                                        @if ($method === 'qris')
                                                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-icon="qr"><rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3" /></svg>
                                                        @else
                                                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-icon="bank"><path d="M3 9.5 12 4l9 5.5" /><path d="M4 10h16M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 21h18" /></svg>
                                                        @endif
                                                    </span>
                                                    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                                        <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $methodLabel }}</span>
                                                        <span class="{{ $hintClass }}">{{ $methodHint }}</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>

                                        <div class="hidden rounded-2xl bg-neutral-100 p-6 peer-checked/qris:block" data-payment-panel="qris">
                                            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                                                <figure class="flex shrink-0 flex-col items-center gap-2 self-center rounded-xl bg-bg-surface p-3">
                                                    @if ($payment['qris_url'])
                                                        <img src="{{ $payment['qris_url'] }}" alt="QRIS {{ $payment['shop_name'] }}" class="size-40 object-contain">
                                                    @else
                                                        <span class="flex size-40 items-center justify-center rounded-md border border-dashed border-border-default px-4 text-center text-dashboard-label text-text-tertiary">QRIS belum diunggah toko. Pilih transfer bank dulu, ya.</span>
                                                    @endif
                                                    <figcaption class="text-ui-caption text-text-tertiary">QR dari Hugo</figcaption>
                                                </figure>
                                                <div class="flex min-w-0 flex-1 flex-col gap-3">
                                                    <div class="flex flex-col gap-0.5">
                                                        <span class="{{ $hintClass }}">Scan pakai e-wallet atau m-banking</span>
                                                        <span class="text-dashboard-section-title font-semibold text-text-primary">{{ $payment['shop_label'] }}</span>
                                                    </div>
                                                    <div class="flex items-center justify-between gap-3 border-t border-border-default pt-3">
                                                        <span class="text-dashboard-label text-text-secondary">Nominal DP</span>
                                                        <strong class="text-dashboard-page-title font-bold text-text-primary">{{ $formatRupiah($summary['dp']) }}</strong>
                                                    </div>
                                                    @if ($payment['qris_url'])
                                                        <x-button variant="secondary" size="sm" class="w-fit" :href="$payment['qris_url']" download>Unduh QR ↓</x-button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="hidden rounded-2xl bg-neutral-100 p-6 peer-checked/transfer:block" data-payment-panel="transfer">
                                            <div class="flex flex-wrap items-center justify-between gap-3">
                                                <div class="flex min-w-0 flex-col gap-0.5">
                                                    <span class="{{ $eyebrowClass }}">Transfer ke</span>
                                                    <span class="text-dashboard-section-title font-bold text-text-primary">
                                                        {{ $payment['bank']['bank'] }}@if ($payment['bank']['nomor']) · <span class="cursor-text select-all" data-account-number>{{ $payment['bank']['nomor'] }}</span>@endif
                                                    </span>
                                                    @if ($payment['bank']['atas_nama'])
                                                        <span class="{{ $hintClass }}">a.n. {{ $payment['bank']['atas_nama'] }}</span>
                                                    @endif
                                                </div>
                                                @if ($payment['bank']['nomor'])
                                                    <button type="button" class="inline-flex h-9 shrink-0 cursor-pointer select-none items-center rounded-pill bg-action-secondary px-4 text-ui-button-sm font-semibold text-action-on-secondary transition-opacity hover:opacity-90" data-copy-text="{{ preg_replace('/\D+/', '', $payment['bank']['nomor']) }}" data-copy-hint>Salin</button>
                                                @endif
                                            </div>
                                            <hr class="my-4 border-border-strong/10">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="text-dashboard-label text-text-secondary">Nominal DP</span>
                                                <strong class="text-dashboard-page-title font-bold text-text-primary">{{ $formatRupiah($summary['dp']) }}</strong>
                                            </div>
                                        </div>
                                        @error('metode_bayar')
                                            <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                        @enderror
                                    </fieldset>

                                    <p role="note" class="flex items-start gap-3 rounded-2xl bg-brand-yellow-100 px-4 py-3 text-dashboard-body text-brand-yellow-800" data-payment-deadline>
                                        <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-icon="clock"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
                                        <span><strong class="font-semibold">Bayar sebelum {{ $payment['deadline_label'] }}.</strong> Lewat batas, reservasi otomatis dibatalkan dan slot dilepas.</span>
                                    </p>

                                    <div class="flex flex-col gap-2">
                                        <span class="{{ $eyebrowClass }}">Upload bukti bayar</span>
                                        <label for="bukti-bayar" class="block w-full cursor-pointer rounded-2xl border border-dashed border-neutral-400 bg-neutral-100 px-4 py-8 text-center transition hover:bg-neutral-200">
                                            <svg class="mx-auto size-7 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-icon="upload"><path d="M12 15V3M7 8l5-5 5 5" /><path d="M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4" /></svg>
                                            <span class="mt-2 block text-dashboard-body-strong font-bold text-text-primary">Klik atau seret screenshot bukti bayar</span>
                                            <span class="mt-1 block text-dashboard-label text-text-tertiary">JPG / PNG · maks 2 MB</span>
                                            <span class="mt-3 hidden text-dashboard-label font-semibold text-text-primary" data-file-name-for="bukti-bayar"></span>
                                            <input id="bukti-bayar" type="file" name="bukti_bayar" accept="image/png,image/jpeg" class="hidden">
                                        </label>
                                        @error('bukti_bayar')
                                            <p class="{{ $fieldErrorClass }}">{{ $message }}</p>
                                        @enderror
                                        <p class="text-ui-caption text-text-tertiary">Bisa juga upload nanti dari Riwayat. Status “Menunggu Pembayaran” sampai bukti diupload, lalu “Menunggu Verifikasi” sampai admin cek.</p>
                                    </div>
                                @else
                                    <p class="rounded-md bg-status-approved-bg px-4 py-3 text-dashboard-body text-status-approved-fg">Paket ini tanpa DP, jadi reservasi langsung disetujui setelah dikirim.</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-3 border-t border-border-default pt-5">
                                    <x-button variant="ghost" size="sm" :href="$stepUrl(3)" content-class="inline-flex items-center gap-2">{!! $arrowLeftIcon !!}<span>Kembali</span></x-button>
                                    @if ($summary['dp'] > 0)
                                        <x-button type="submit" variant="ghost" size="sm" name="aksi" value="bayar_nanti" class="bg-bg-surface">Bayar nanti</x-button>
                                        <x-button type="submit" size="sm" name="aksi" value="kirim_bukti">Kirim bukti &amp; selesai ✓</x-button>
                                    @else
                                        <x-button type="submit" size="sm" name="aksi" value="bayar_nanti">Kirim reservasi ✓</x-button>
                                    @endif
                                </div>
                            </form>
                        @endif
                    </div>

                    {{-- Ringkasan --}}
                    <aside class="flex flex-col gap-4 rounded-2xl border border-border-default bg-bg-surface p-5 lg:sticky lg:top-6" aria-labelledby="summary-title" data-booking-summary>
                        <h2 id="summary-title" class="{{ $eyebrowClass }}">Ringkasan</h2>

                        <dl class="flex flex-col gap-3">
                            @foreach ($summaryRows as $term => $description)
                                <div class="flex items-start justify-between gap-3" data-summary="{{ \Illuminate\Support\Str::slug($term) }}">
                                    <dt class="text-dashboard-label text-text-secondary">{{ $term }}</dt>
                                    <dd class="text-right text-dashboard-body-strong font-semibold text-text-primary">{{ $description ?? '—' }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        <dl class="flex flex-col gap-3 border-t border-border-default pt-4">
                            <div class="flex items-center justify-between gap-3" data-summary="total">
                                <dt class="text-dashboard-label text-text-secondary">Total</dt>
                                <dd class="text-dashboard-body-strong font-bold text-text-primary">{{ $summary['ada_harga'] ? $formatRupiah($summary['total']) : '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3" data-summary="dp">
                                <dt class="text-dashboard-label text-text-secondary">DP dibayar sekarang</dt>
                                <dd class="text-dashboard-body-strong font-bold text-text-primary">{{ $summary['ada_harga'] ? $formatRupiah($summary['dp']) : '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3" data-summary="sisa">
                                <dt class="text-dashboard-label text-text-secondary">Sisa bayar di toko</dt>
                                <dd class="text-dashboard-body-strong font-bold text-text-primary">{{ $summary['ada_harga'] ? $formatRupiah($summary['sisa']) : '—' }}</dd>
                            </div>
                        </dl>
                    </aside>
                </div>
            </main>
        </div>

        {{-- Modal Tambah anabul (server-side, dibuka lewat ?modal=tambah-anabul) --}}
        @if ($modal === 'tambah-anabul')
            @php
                $closeModalUrl = $stepUrl(1);
                $oldSpecies = old('species', 'Kucing');
                $oldGender = old('gender', 'Jantan');
            @endphp
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="pet-modal-title" data-modal="tambah-anabul">
                <a href="{{ $closeModalUrl }}" class="fixed inset-0 bg-bg-inverse/45" aria-label="Tutup modal" tabindex="-1"></a>

                <form action="{{ route('grooming.pets.store') }}" method="POST" enctype="multipart/form-data" class="relative flex max-h-[90vh] w-full max-w-lg flex-col gap-5 overflow-y-auto rounded-2xl border border-border-default bg-bg-surface p-6 shadow-2xl">
                    @csrf
                    <input type="hidden" name="layanan" value="{{ $wizard['layanan'] }}">

                    <div class="flex items-start justify-between gap-4">
                        <div class="flex flex-col gap-1">
                            <h2 id="pet-modal-title" class="text-dashboard-section-title font-semibold text-text-primary">Tambah anabul</h2>
                            <p class="{{ $hintClass }}">Tersimpan ke Anabul Saya dan langsung terpilih di reservasi ini.</p>
                        </div>
                        <a href="{{ $closeModalUrl }}" class="{{ $closeButtonClass }}" aria-label="Tutup">
                            <svg class="h-5 w-5 text-neutral-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
                        </a>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-label text-status-cancelled-fg">
                            <ul class="list-disc pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="flex items-center gap-4">
                        <label for="pet_photo" class="relative flex h-24 w-24 shrink-0 cursor-pointer flex-col overflow-hidden items-center justify-center gap-1 rounded-full border border-dashed border-neutral-400 bg-neutral-100 text-center text-ui-caption text-text-secondary transition-colors hover:bg-bg-subtle" title="JPG / PNG / WEBP · maks 2 MB">
                            <svg class="size-5 text-neutral-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                            <span>Foto (opsional)</span>
                            <input id="pet_photo" type="file" name="photo" accept="image/*" class="hidden">
                            <img src="" alt="Pratinjau foto anabul" class="absolute inset-0 hidden h-full w-full rounded-full object-cover" data-preview-for="pet_photo">
                        </label>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <label for="pet-name" class="text-ui-label font-semibold text-text-primary">Nama anabul</label>
                            <span class="{{ $iconFieldClass }}">
                                {!! $pawIcon !!}
                                <input id="pet-name" type="text" name="name" value="{{ old('name') }}" maxlength="100" required placeholder="Contoh: Momo" class="{{ $iconInputClass }}">
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <fieldset class="flex flex-col gap-2">
                            <legend class="pb-2 text-ui-label font-semibold text-text-primary">Jenis</legend>
                            <div class="flex gap-2">
                                @foreach (['Anjing', 'Kucing'] as $species)
                                    <label class="block">
                                        <input type="radio" name="species" value="{{ $species }}" class="peer sr-only" @checked($oldSpecies === $species)>
                                        <span class="{{ $pillOptionClass }}">{{ $species }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <fieldset class="flex flex-col gap-2">
                            <legend class="pb-2 text-ui-label font-semibold text-text-primary">Jenis kelamin</legend>
                            <div class="flex gap-2">
                                @foreach (['Jantan', 'Betina'] as $gender)
                                    <label class="block">
                                        <input type="radio" name="gender" value="{{ $gender }}" class="peer sr-only" @checked($oldGender === $gender)>
                                        <span class="{{ $pillOptionClass }}">{{ $gender }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="flex flex-col gap-2">
                            <label for="pet-breed" class="text-ui-label font-semibold text-text-primary">Ras / breed</label>
                            <span class="{{ $iconFieldClass }}">
                                {!! $pawIcon !!}
                                <input id="pet-breed" type="text" name="breed" value="{{ old('breed') }}" maxlength="100" required placeholder="Persia" class="{{ $iconInputClass }}">
                            </span>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="pet-age" class="text-ui-label font-semibold text-text-primary">Umur</label>
                            <span class="{{ $iconFieldClass }}">
                                <svg class="size-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-icon="calendar"><rect x="3" y="4" width="18" height="17" rx="2.5" /><path d="M16 2v4M8 2v4M3 10h18" /></svg>
                                <input id="pet-age" type="number" name="age_years" value="{{ old('age_years') }}" min="0" max="40" required placeholder="2 tahun" class="{{ $iconInputClass }}">
                            </span>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="pet-weight" class="text-ui-label font-semibold text-text-primary">Berat (kg)</label>
                            <span class="{{ $iconFieldClass }}">
                                <svg class="size-4 shrink-0 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-icon="scale"><rect x="3" y="3" width="18" height="18" rx="4" /><path d="M8 8.5a6 6 0 0 1 8 0l-2.5 3a2 2 0 0 0-3 0z" /></svg>
                                <input id="pet-weight" type="text" inputmode="decimal" pattern="[0-9]+([.,][0-9]+)?" name="weight_kg" value="{{ old('weight_kg') }}" required placeholder="3,5" class="{{ $iconInputClass }}">
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="pet-notes" class="text-ui-label font-semibold text-text-primary">Catatan pemilik (opsional)</label>
                        <span class="{{ $iconFieldClass }}">
                            {!! $clipboardIcon !!}
                            <input id="pet-notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="1000" placeholder="Contoh: alergi sampo, takut suara keras" class="{{ $iconInputClass }}">
                        </span>
                    </div>

                    <p class="flex items-start gap-2.5 rounded-xl bg-neutral-100 px-4 py-3 text-xs text-neutral-700" data-weight-info>
                        <svg class="mt-px size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 8v5M12 16h.01" /></svg>
                        <span>Berat menentukan ukuran &amp; harga Pet Hotel anjing (Small &lt; 4 kg · Medium 4–10 kg · Large &gt; 10 kg).</span>
                    </p>

                    <div class="flex justify-end gap-3 border-t border-border-default pt-4">
                        <x-button variant="ghost" size="sm" class="bg-bg-surface" :href="$closeModalUrl">Batal</x-button>
                        <x-button type="submit" size="sm">Simpan &amp; pilih ✓</x-button>
                    </div>
                </form>
            </div>
        @endif
        @if ($modal === 'tambah-anabul' || ($step === 4 && $summary['dp'] > 0))
            {{-- Helper UI ringan: salin nomor rekening, pratinjau foto anabul, dan nama file bukti bayar. Form tetap jalan tanpa JS. --}}
            <script>
                document.querySelectorAll('[data-copy-text]').forEach((button) => {
                    button.addEventListener('click', async () => {
                        const text = button.dataset.copyText;
                        try {
                            await navigator.clipboard.writeText(text);
                        } catch {
                            const field = Object.assign(document.createElement('textarea'), { value: text });
                            document.body.append(field);
                            field.select();
                            document.execCommand('copy');
                            field.remove();
                        }
                        button.textContent = 'Tersalin ✓';
                        clearTimeout(button.resetTimer);
                        button.resetTimer = setTimeout(() => { button.textContent = 'Salin'; }, 2000);
                    });
                });

                document.querySelectorAll('[data-preview-for]').forEach((preview) => {
                    document.getElementById(preview.dataset.previewFor)?.addEventListener('change', (event) => {
                        const [file] = event.target.files;
                        if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
                        preview.src = file ? URL.createObjectURL(file) : '';
                        preview.classList.toggle('hidden', ! file);
                    });
                });

                document.querySelectorAll('[data-file-name-for]').forEach((label) => {
                    document.getElementById(label.dataset.fileNameFor)?.addEventListener('change', (event) => {
                        const [file] = event.target.files;
                        label.textContent = file ? `File dipilih: ${file.name}` : '';
                        label.classList.toggle('hidden', ! file);
                    });
                });
            </script>
        @endif
    </body>
</html>
