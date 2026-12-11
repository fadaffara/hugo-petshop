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

                @if (session('success'))
                    <div role="status" class="rounded-md border border-status-approved-fg/30 bg-status-approved-bg px-4 py-3 text-dashboard-body font-medium text-status-approved-fg" data-booking-success>
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('grooming.store') }}" method="POST" class="flex flex-col gap-6" data-booking-form>
                    @csrf
                    <input type="hidden" name="tanggal" value="{{ $selectedDate }}">

                    <fieldset class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <legend class="contents">
                                <span class="text-dashboard-section-title font-semibold text-text-primary">1. Pilih jam</span>
                            </legend>
                            @unless ($isClosed)
                                <p class="text-dashboard-label text-text-secondary">{{ $availableSlotCount }} dari {{ count($slots) }} jam masih bisa dipesan</p>
                            @endunless
                        </div>

                        @if ($isClosed)
                            <p role="status" class="rounded-md bg-status-cancelled-bg px-4 py-6 text-center text-dashboard-body font-medium text-status-cancelled-fg" data-closed>
                                Grooming tutup pada tanggal ini{{ $closedReason ? ': ' . $closedReason : '' }}. Silakan pilih tanggal lain.
                            </p>
                        @else
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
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
                                            'cursor-pointer border-border-default bg-bg-surface hover:border-border-strong has-checked:border-border-strong has-checked:bg-bg-muted' => $slot['tersedia'],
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
                                            aria-label="Jam {{ $slot['label'] }}"
                                            @checked(old('jam') === $slot['jam'])
                                            @disabled(! $slot['tersedia'])
                                            class="mt-1 size-4 accent-action-primary"
                                        >
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </fieldset>

                    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
                        <fieldset class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                            <legend class="contents">
                                <span class="text-dashboard-section-title font-semibold text-text-primary">2. Pilih paket</span>
                            </legend>

                            @forelse ($services as $service)
                                <label class="flex cursor-pointer items-start justify-between gap-3 rounded-md border border-border-default p-4 hover:border-border-strong has-checked:border-border-strong has-checked:bg-bg-muted">
                                    <span class="flex min-w-0 items-start gap-3">
                                        <input
                                            type="radio"
                                            name="service_id"
                                            value="{{ $service->id }}"
                                            @checked((string) old('service_id') === (string) $service->id)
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
                                        @if ($service->dp_amount > 0)
                                            <span class="text-dashboard-label text-text-tertiary">DP {{ $formatRupiah(min($service->dp_amount, $service->price)) }}</span>
                                        @endif
                                    </span>
                                </label>
                            @empty
                                <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">Belum ada paket grooming aktif.</p>
                            @endforelse
                        </fieldset>

                        <fieldset class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                            <legend class="contents">
                                <span class="text-dashboard-section-title font-semibold text-text-primary">3. Pilih anabul</span>
                            </legend>

                            @forelse ($pets as $pet)
                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-md border border-border-default p-4 hover:border-border-strong has-checked:border-border-strong has-checked:bg-bg-muted">
                                    <span class="flex items-center gap-3">
                                        <input
                                            type="radio"
                                            name="pet_id"
                                            value="{{ $pet->id }}"
                                            @checked((string) old('pet_id') === (string) $pet->id || $pets->count() === 1)
                                            class="size-4 shrink-0 accent-action-primary"
                                        >
                                        <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $pet->name }}</span>
                                    </span>
                                    <span class="text-dashboard-label text-text-secondary">{{ $pet->species }} · {{ $pet->weight }}</span>
                                </label>
                            @empty
                                <p class="rounded-md bg-bg-subtle px-4 py-6 text-center text-dashboard-body text-text-secondary">
                                    {{ auth()->check() ? 'Belum ada anabul terdaftar. Tambahkan anabul dulu di menu Anabul Saya.' : 'Masuk untuk melihat anabul kamu.' }}
                                </p>
                            @endforelse
                        </fieldset>
                    </div>

                    @auth
                        <fieldset class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                            <legend class="contents">
                                <span class="text-dashboard-section-title font-semibold text-text-primary">4. Kontak &amp; skrining</span>
                            </legend>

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
                            >
                                <x-slot:leadingIcon><img src="{{ asset('images/design-system/user.svg') }}" alt=""></x-slot:leadingIcon>
                            </x-input>

                            <div class="flex flex-col gap-2">
                                @foreach (['ada_kutu' => 'Anabul sedang ada kutu / caplak', 'galak_agresif' => 'Anabul mudah galak atau agresif saat dipegang'] as $field => $label)
                                    <label class="inline-flex items-center gap-2 text-dashboard-body text-text-primary">
                                        <input type="hidden" name="{{ $field }}" value="0">
                                        <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field) === '1') class="size-4 accent-action-primary">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>

                            <div class="flex flex-col gap-2">
                                <label for="catatan-pemilik" class="text-ui-label font-semibold text-text-primary">Catatan untuk groomer (opsional)</label>
                                <textarea
                                    id="catatan-pemilik"
                                    name="catatan_pemilik"
                                    rows="3"
                                    maxlength="500"
                                    placeholder="Contoh: takut hair dryer, alergi sampo wangi"
                                    class="w-full rounded-md border border-border-default bg-bg-surface px-4 py-3 text-desktop-body-m text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30"
                                >{{ old('catatan_pemilik') }}</textarea>
                            </div>
                        </fieldset>
                    @endauth

                    <div class="flex flex-wrap items-center justify-end gap-3">
                        @auth
                            <x-button type="submit" :disabled="$isClosed || $availableSlotCount === 0 || $services->isEmpty() || $pets->isEmpty()">
                                Kirim reservasi
                            </x-button>
                        @else
                            <x-button :href="route('login')">Masuk untuk memesan</x-button>
                        @endauth
                    </div>
                </form>
            </main>
        </div>
    </body>
</html>
