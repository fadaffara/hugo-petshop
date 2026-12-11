@php
    $date = \Illuminate\Support\Carbon::parse($selectedDate);
    $previousDate = $date->copy()->subDay();
    $nextDate = $date->copy()->addDay();
    $formatRupiah = fn (?int $amount) => 'Rp ' . number_format((int) $amount, 0, ',', '.');
    $availableSlotCount = collect($slots)->where('tersedia', true)->count();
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
                <header class="flex flex-col gap-1">
                    <h1 class="text-dashboard-page-title font-semibold text-text-primary">Pesan Grooming</h1>
                    <p class="text-dashboard-body text-text-secondary">Pilih tanggal, lalu lihat jam yang masih tersedia.</p>
                </header>

                <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5" aria-labelledby="date-title">
                    <h2 id="date-title" class="text-dashboard-section-title font-semibold text-text-primary">Tanggal grooming</h2>

                    <form action="{{ route('grooming.create') }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <x-input
                            name="tanggal"
                            id="tanggal"
                            label="Tanggal"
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
                        <x-button type="submit">Lihat jadwal</x-button>
                    </form>

                    <div class="flex flex-wrap items-center gap-3">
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

                <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5" aria-labelledby="slot-title">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="slot-title" class="text-dashboard-section-title font-semibold text-text-primary">Jam tersedia</h2>
                        @unless ($isClosed)
                            <p class="text-dashboard-label text-text-secondary">{{ $availableSlotCount }} dari {{ count($slots) }} jam masih bisa dipesan</p>
                        @endunless
                    </div>

                    @if ($isClosed)
                        <p role="status" class="rounded-md bg-status-cancelled-bg px-4 py-6 text-center text-dashboard-body font-medium text-status-cancelled-fg" data-closed>
                            Grooming tutup pada tanggal ini{{ $closedReason ? ': ' . $closedReason : '' }}. Silakan pilih tanggal lain.
                        </p>
                    @else
                        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                            @foreach ($slots as $slot)
                                @php
                                    $slotStatus = match (true) {
                                        $slot['tutup'] => 'Tutup',
                                        $slot['lewat'] => 'Lewat',
                                        $slot['sisa'] === 0 => 'Penuh',
                                        default => 'Sisa ' . $slot['sisa'],
                                    };
                                @endphp
                                <li
                                    data-slot="{{ $slot['jam'] }}"
                                    @class([
                                        'flex flex-col gap-1 rounded-md border p-4',
                                        'border-border-strong bg-bg-surface' => $slot['tersedia'],
                                        'border-border-default bg-bg-subtle text-text-tertiary' => ! $slot['tersedia'],
                                    ])
                                >
                                    <span @class([
                                        'font-display text-desktop-h3 font-bold',
                                        'text-text-primary' => $slot['tersedia'],
                                    ])>{{ $slot['label'] }}</span>
                                    <span @class([
                                        'text-dashboard-label font-medium',
                                        'text-status-approved-fg' => $slot['tersedia'],
                                    ])>{{ $slotStatus }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
                    <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5" aria-labelledby="service-title">
                        <h2 id="service-title" class="text-dashboard-section-title font-semibold text-text-primary">Paket grooming</h2>

                        @forelse ($services as $service)
                            <article class="flex items-start justify-between gap-3 rounded-md border border-border-default p-4">
                                <div class="flex min-w-0 flex-col gap-1">
                                    <p class="text-dashboard-body-strong font-semibold text-text-primary">{{ $service->name }}</p>
                                    <p class="text-dashboard-label text-text-secondary">
                                        {{ collect([$service->target_pet, $service->duration_note])->filter()->implode(' · ') }}
                                    </p>
                                    @if (! empty($service->features))
                                        <p class="text-dashboard-label text-text-tertiary">{{ implode(', ', $service->features) }}</p>
                                    @endif
                                </div>
                                <p class="shrink-0 text-dashboard-body-strong font-semibold text-text-accent">{{ $formatRupiah($service->price) }}</p>
                            </article>
                        @empty
                            <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">Belum ada paket grooming aktif.</p>
                        @endforelse
                    </section>

                    <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5" aria-labelledby="pet-title">
                        <h2 id="pet-title" class="text-dashboard-section-title font-semibold text-text-primary">Anabul kamu</h2>

                        @forelse ($pets as $pet)
                            <article class="flex items-center justify-between gap-3 rounded-md border border-border-default p-4">
                                <p class="text-dashboard-body-strong font-semibold text-text-primary">{{ $pet->name }}</p>
                                <p class="text-dashboard-label text-text-secondary">{{ $pet->species }} · {{ $pet->weight }}</p>
                            </article>
                        @empty
                            <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">
                                {{ auth()->check() ? 'Belum ada anabul terdaftar.' : 'Masuk untuk melihat anabul kamu.' }}
                            </p>
                        @endforelse
                    </section>
                </div>
            </main>
        </div>
    </body>
</html>
