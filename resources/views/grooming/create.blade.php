@php
    $date = \Illuminate\Support\Carbon::parse($selectedDate);
    $previousDate = $date->copy()->subDay();
    $nextDate = $date->copy()->addDay();
    $formatRupiah = fn (?int $amount) => 'Rp ' . number_format((int) $amount, 0, ',', '.');
    $availableSlotCount = collect($slots)->where('tersedia', true)->count();
    $isSignedIn = auth()->check();
    $canSubmit = $isSignedIn && ! $isClosed && $availableSlotCount > 0 && $services->isNotEmpty() && $pets->isNotEmpty();
    $sectionClass = 'flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5';
    $stepTitleClass = 'text-dashboard-section-title font-semibold text-text-primary';
    $stepNumberClass = 'inline-flex size-7 shrink-0 items-center justify-center rounded-pill bg-action-primary text-ui-label font-bold text-action-on-primary';
    $choiceClass = 'flex cursor-pointer gap-3 rounded-md border border-border-default bg-bg-surface p-4 transition-colors hover:border-border-strong has-checked:border-border-strong has-checked:bg-bg-muted';
    $fieldErrorClass = 'text-ui-caption font-medium text-status-cancelled-fg';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Pesan Grooming | Hugo Petshop</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css'])
        @endif
    </head>
    <body class="min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased">
        <div class="flex min-h-screen">
            <x-sidebar-user
                active-item="Buat Reservasi"
                :name="auth()->user()?->name ?? 'Tamu'"
                class="hidden md:flex"
            />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar :date="now()->locale('id')->translatedFormat('l, j F Y')" :show-count="false" />

                <header class="flex flex-col gap-1">
                    <h1 class="text-dashboard-page-title font-semibold text-text-primary">Pesan Grooming</h1>
                    <p class="text-dashboard-body text-text-secondary">
                        Pilih tanggal untuk melihat jam yang masih kosong, lalu lengkapi paket, anabul, dan kondisi awalnya.
                    </p>
                </header>

                @if (session('success'))
                    <section
                        role="status"
                        aria-labelledby="booking-success-title"
                        class="flex flex-col gap-4 rounded-lg border border-status-approved-fg/30 bg-status-approved-bg p-5"
                        data-booking-success
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <h2 id="booking-success-title" class="text-dashboard-section-title font-semibold text-status-approved-fg">Reservasi terkirim</h2>
                                <p class="text-dashboard-body text-status-approved-fg">{{ session('success') }}</p>
                            </div>
                            @if ($latestReservation)
                                <x-badge-status :status="$latestReservation->labelStatus()" />
                            @endif
                        </div>

                        @if ($latestReservation)
                            <dl class="grid grid-cols-2 gap-3 rounded-md bg-bg-surface p-4 sm:grid-cols-3 lg:grid-cols-6">
                                @foreach ([
                                    'Kode booking' => $latestReservation->kode_booking,
                                    'Jadwal' => $latestReservation->tanggal->locale('id')->translatedFormat('j M Y') . ', ' . str_replace(':', '.', substr((string) $latestReservation->jam, 0, 5)),
                                    'Paket' => $latestReservation->service?->name ?? '-',
                                    'Anabul' => $latestReservation->nama_hewan,
                                    'Total' => $formatRupiah($latestReservation->total_biaya),
                                    'DP' => $latestReservation->nominal_dp > 0 ? $formatRupiah($latestReservation->nominal_dp) : 'Tanpa DP',
                                ] as $term => $description)
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <dt class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">{{ $term }}</dt>
                                        <dd class="truncate text-dashboard-body-strong font-semibold text-text-primary">{{ $description }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </section>
                @endif

                @if ($errors->any())
                    <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg" data-booking-errors>
                        <p class="font-semibold">Reservasi belum terkirim. Periksa lagi:</p>
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Langkah 1: cek jam kosong lewat form GET (tanpa JavaScript). --}}
                <section class="{{ $sectionClass }}" aria-labelledby="date-title" data-step="tanggal">
                    <h2 id="date-title" class="flex items-center gap-3 {{ $stepTitleClass }}">
                        <span class="{{ $stepNumberClass }}" aria-hidden="true">1</span>
                        Pilih tanggal
                    </h2>

                    <nav aria-label="Pilihan tanggal cepat" class="flex flex-wrap gap-2">
                        @foreach ($dateOptions as $option)
                            <x-button
                                :href="route('grooming.create', ['tanggal' => $option['date']])"
                                :variant="$option['date'] === $selectedDate ? 'step-active' : 'step'"
                                size="footer"
                                :aria-current="$option['date'] === $selectedDate ? 'date' : null"
                                content-class="flex flex-col items-start gap-1 text-left"
                                data-date-option="{{ $option['date'] }}"
                            >
                                <span class="text-ui-caption font-semibold">{{ $option['day'] }} · {{ $option['label'] }}</span>
                                <span class="text-ui-caption font-normal">{{ $option['closed'] ? 'Tutup' : ($option['available'] > 0 ? $option['available'] . ' jam kosong' : 'Penuh') }}</span>
                            </x-button>
                        @endforeach
                    </nav>

                    <form action="{{ route('grooming.create') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end" data-date-form>
                        <x-input
                            name="tanggal"
                            id="tanggal"
                            label="Atau pilih tanggal lain"
                            type="date"
                            :value="$selectedDate"
                            placeholder=""
                            :min="$minDate"
                            :max="$maxDate"
                            required
                            wrapper-class="sm:max-w-xs"
                        >
                            <x-slot:leadingIcon><img src="{{ asset('images/design-system/calendar-blank.svg') }}" alt=""></x-slot:leadingIcon>
                        </x-input>
                        <x-button type="submit" variant="secondary">Cek jam kosong</x-button>
                    </form>

                    <div class="flex flex-wrap items-center gap-3 border-t border-border-default pt-4">
                        @if ($previousDate->gte(today()))
                            <x-button variant="ghost" size="sm" :href="route('grooming.create', ['tanggal' => $previousDate->toDateString()])">
                                ‹ {{ $previousDate->locale('id')->translatedFormat('j M') }}
                            </x-button>
                        @endif
                        <p class="text-dashboard-body-strong font-semibold text-text-primary">
                            {{ $date->locale('id')->translatedFormat('l, j F Y') }}
                        </p>
                        @if ($nextDate->toDateString() <= $maxDate)
                            <x-button variant="ghost" size="sm" :href="route('grooming.create', ['tanggal' => $nextDate->toDateString()])">
                                {{ $nextDate->locale('id')->translatedFormat('j M') }} ›
                            </x-button>
                        @endif
                    </div>
                </section>

                {{-- Langkah 2–5: satu form POST untuk mengirim reservasi. --}}
                <form action="{{ route('grooming.store') }}" method="POST" class="flex flex-col gap-6" data-booking-form>
                    @csrf
                    <input type="hidden" name="tanggal" value="{{ $selectedDate }}">

                    <fieldset class="{{ $sectionClass }}" data-step="jam">
                        <legend class="contents">
                            <span class="flex flex-wrap items-center justify-between gap-2">
                                <span class="flex items-center gap-3 {{ $stepTitleClass }}">
                                    <span class="{{ $stepNumberClass }}" aria-hidden="true">2</span>
                                    Pilih jam
                                </span>
                                @unless ($isClosed)
                                    <span class="text-dashboard-label font-normal text-text-secondary">{{ $availableSlotCount }} dari {{ count($slots) }} jam masih bisa dipesan</span>
                                @endunless
                            </span>
                        </legend>

                        @if ($isClosed)
                            <p role="status" class="rounded-md bg-status-cancelled-bg px-4 py-6 text-center text-dashboard-body font-medium text-status-cancelled-fg" data-closed>
                                Grooming tutup pada tanggal ini{{ $closedReason ? ': ' . $closedReason : '' }}. Silakan pilih tanggal lain.
                            </p>
                        @elseif ($availableSlotCount === 0)
                            <p role="status" class="rounded-md bg-status-waiting-bg px-4 py-3 text-dashboard-body font-medium text-status-waiting-fg">
                                Semua jam di tanggal ini sudah penuh atau lewat. Coba tanggal lain di atas.
                            </p>
                        @endif

                        @unless ($isClosed)
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                                @foreach ($slots as $slot)
                                    @php
                                        $slotStatus = match (true) {
                                            $slot['tutup'] => 'Tutup',
                                            $slot['lewat'] => 'Lewat',
                                            $slot['sisa'] === 0 => 'Penuh',
                                            default => 'Sisa ' . $slot['sisa'],
                                        };
                                    @endphp
                                    <label
                                        data-slot="{{ $slot['jam'] }}"
                                        @class([
                                            'flex items-start justify-between gap-2 rounded-md border p-4',
                                            'cursor-pointer border-border-default bg-bg-surface transition-colors hover:border-border-strong has-checked:border-border-strong has-checked:bg-bg-muted' => $slot['tersedia'],
                                            'cursor-not-allowed border-border-default bg-bg-subtle text-text-tertiary' => ! $slot['tersedia'],
                                        ])
                                    >
                                        <span class="flex flex-col gap-1">
                                            <span @class([
                                                'font-display text-desktop-h3 font-bold',
                                                'text-text-primary' => $slot['tersedia'],
                                            ])>{{ $slot['label'] }}</span>
                                            <span @class([
                                                'text-dashboard-label font-medium',
                                                'text-status-approved-fg' => $slot['tersedia'],
                                            ])>{{ $slotStatus }}</span>
                                        </span>
                                        <input
                                            type="radio"
                                            name="jam"
                                            value="{{ $slot['jam'] }}"
                                            aria-label="Jam {{ $slot['label'] }}, {{ $slotStatus }}"
                                            @checked(old('jam') === $slot['jam'])
                                            @disabled(! $slot['tersedia'])
                                            required
                                            class="mt-1 size-4 accent-action-primary"
                                        >
                                    </label>
                                @endforeach
                            </div>
                        @endunless

                        @error('jam')
                            <p class="{{ $fieldErrorClass }}" data-field-error="jam">{{ $message }}</p>
                        @enderror
                        @error('tanggal')
                            <p class="{{ $fieldErrorClass }}" data-field-error="tanggal">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-2">
                        <fieldset class="{{ $sectionClass }}" data-step="paket">
                            <legend class="contents">
                                <span class="flex items-center gap-3 {{ $stepTitleClass }}">
                                    <span class="{{ $stepNumberClass }}" aria-hidden="true">3</span>
                                    Pilih paket
                                </span>
                            </legend>

                            @forelse ($services as $service)
                                <label class="{{ $choiceClass }} items-start justify-between">
                                    <span class="flex min-w-0 items-start gap-3">
                                        <input
                                            type="radio"
                                            name="service_id"
                                            value="{{ $service->id }}"
                                            @checked((string) old('service_id') === (string) $service->id || $services->count() === 1)
                                            required
                                            class="mt-1 size-4 shrink-0 accent-action-primary"
                                        >
                                        <span class="flex min-w-0 flex-col gap-1">
                                            <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $service->name }}</span>
                                            <span class="text-dashboard-label text-text-secondary">
                                                {{ collect([$service->target_pet, $service->duration_note])->filter()->implode(' · ') }}
                                            </span>
                                            @if (! empty($service->features))
                                                <span class="text-dashboard-label text-text-tertiary">{{ implode(', ', $service->features) }}</span>
                                            @endif
                                        </span>
                                    </span>
                                    <span class="flex shrink-0 flex-col items-end gap-1">
                                        <span class="text-dashboard-body-strong font-semibold text-text-accent">{{ $formatRupiah($service->price) }}</span>
                                        <span class="text-dashboard-label text-text-tertiary">
                                            {{ $service->dp_amount > 0 ? 'DP ' . $formatRupiah(min($service->dp_amount, $service->price)) : 'Tanpa DP' }}
                                        </span>
                                    </span>
                                </label>
                            @empty
                                <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">Belum ada paket grooming aktif.</p>
                            @endforelse

                            @error('service_id')
                                <p class="{{ $fieldErrorClass }}" data-field-error="service_id">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <fieldset class="{{ $sectionClass }}" data-step="anabul">
                            <legend class="contents">
                                <span class="flex items-center gap-3 {{ $stepTitleClass }}">
                                    <span class="{{ $stepNumberClass }}" aria-hidden="true">4</span>
                                    Pilih anabul
                                </span>
                            </legend>

                            @forelse ($pets as $pet)
                                <label class="{{ $choiceClass }} items-center justify-between">
                                    <span class="flex items-center gap-3">
                                        <input
                                            type="radio"
                                            name="pet_id"
                                            value="{{ $pet->id }}"
                                            @checked((string) old('pet_id') === (string) $pet->id || $pets->count() === 1)
                                            required
                                            class="size-4 shrink-0 accent-action-primary"
                                        >
                                        <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $pet->name }}</span>
                                    </span>
                                    <span class="text-dashboard-label text-text-secondary">{{ $pet->species }} · {{ $pet->weight }}</span>
                                </label>
                            @empty
                                <div class="flex flex-col items-center gap-3 rounded-md bg-bg-subtle px-4 py-6 text-center" data-empty-pets>
                                    <p class="text-dashboard-body text-text-secondary">
                                        {{ $isSignedIn ? 'Belum ada anabul terdaftar. Tambahkan anabul dulu supaya bisa memesan.' : 'Masuk untuk melihat anabul kamu.' }}
                                    </p>
                                    @if ($isSignedIn)
                                        <x-button :href="route('anabul.create')" variant="secondary" size="sm">Tambah anabul</x-button>
                                    @else
                                        <x-button :href="route('login')" variant="ghost" size="sm">Masuk</x-button>
                                    @endif
                                </div>
                            @endforelse

                            @if ($pets->isNotEmpty())
                                <a href="{{ route('anabul.create') }}" class="self-start text-dashboard-label font-medium text-text-accent underline underline-offset-2 hover:text-text-primary">
                                    + Tambah anabul lain
                                </a>
                            @endif

                            @error('pet_id')
                                <p class="{{ $fieldErrorClass }}" data-field-error="pet_id">{{ $message }}</p>
                            @enderror
                        </fieldset>
                    </div>

                    @auth
                        <fieldset class="{{ $sectionClass }}" data-step="kondisi">
                            <legend class="contents">
                                <span class="flex items-center gap-3 {{ $stepTitleClass }}">
                                    <span class="{{ $stepNumberClass }}" aria-hidden="true">5</span>
                                    Kondisi awal &amp; kontak
                                </span>
                            </legend>

                            <div class="flex flex-col gap-3 rounded-md bg-bg-muted p-4">
                                <p class="text-dashboard-label font-medium text-text-secondary">Centang yang sesuai dengan kondisi anabul saat ini:</p>
                                @foreach ([
                                    'kondisi_sehat' => ['Anabul sehat (tidak demam, diare, atau luka terbuka)', true],
                                    'ada_kutu' => ['Ada kutu / caplak', false],
                                    'galak_agresif' => ['Mudah galak atau agresif saat dipegang', false],
                                ] as $field => [$label, $checkedByDefault])
                                    <label class="inline-flex items-start gap-2 text-dashboard-body text-text-primary">
                                        <input type="hidden" name="{{ $field }}" value="0">
                                        <input
                                            type="checkbox"
                                            name="{{ $field }}"
                                            value="1"
                                            @checked(old($field) !== null ? old($field) === '1' : $checkedByDefault)
                                            class="mt-1 size-4 shrink-0 accent-action-primary"
                                        >
                                        {{ $label }}
                                    </label>
                                @endforeach
                                <p class="text-ui-caption text-text-tertiary">Kondisi khusus tetap bisa dipesan; groomer akan mengecek ulang sebelum mulai.</p>
                            </div>

                            <div class="flex flex-col gap-2">
                                <label for="catatan-pemilik" class="text-ui-label font-semibold text-text-primary">Catatan untuk groomer (opsional)</label>
                                <textarea
                                    id="catatan-pemilik"
                                    name="catatan_pemilik"
                                    rows="3"
                                    maxlength="500"
                                    placeholder="Contoh: takut hair dryer, alergi sampo wangi"
                                    @class([
                                        'w-full rounded-md bg-bg-surface px-4 py-3 text-desktop-body-m text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30',
                                        'border border-border-default' => ! $errors->has('catatan_pemilik'),
                                        'border-[1.5px] border-status-cancelled-fg' => $errors->has('catatan_pemilik'),
                                    ])
                                >{{ old('catatan_pemilik') }}</textarea>
                                @error('catatan_pemilik')
                                    <p class="{{ $fieldErrorClass }}" data-field-error="catatan_pemilik">{{ $message }}</p>
                                @enderror
                            </div>

                            <x-input
                                name="no_hp_pemilik"
                                label="Nomor HP / WhatsApp"
                                type="tel"
                                :value="auth()->user()->phone"
                                placeholder="0812-3456-7890"
                                maxlength="20"
                                required
                                wrapper-class="sm:max-w-sm"
                                :state="$errors->has('no_hp_pemilik') ? 'error' : 'default'"
                                :show-helper="true"
                                :helper="$errors->first('no_hp_pemilik') ?: 'Dipakai admin untuk konfirmasi jadwal lewat WhatsApp.'"
                            >
                                <x-slot:leadingIcon><img src="{{ asset('images/design-system/user.svg') }}" alt=""></x-slot:leadingIcon>
                            </x-input>
                        </fieldset>
                    @endauth

                    <div class="flex flex-col gap-3 rounded-lg border border-border-default bg-bg-surface p-5 sm:flex-row sm:items-center sm:justify-between" data-booking-summary>
                        <p class="text-dashboard-body text-text-secondary">
                            Grooming pada <span class="font-semibold text-text-primary">{{ $date->locale('id')->translatedFormat('l, j F Y') }}</span>.
                            @if ($isSignedIn)
                                DP dibayar setelah reservasi terkirim; sisanya dibayar di toko.
                            @endif
                        </p>

                        @auth
                            <x-button type="submit" :disabled="! $canSubmit">Kirim reservasi</x-button>
                        @else
                            <x-button :href="route('login')">Masuk untuk memesan</x-button>
                        @endauth
                    </div>
                </form>
            </main>
        </div>
    </body>
</html>
