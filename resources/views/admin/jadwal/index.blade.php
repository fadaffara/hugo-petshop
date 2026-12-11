@php
    $hm = fn (?string $time) => $time ? substr($time, 0, 5) : null;
    $serviceLabels = [
        'grooming' => 'Grooming',
        'pet_hotel' => 'Pet Hotel',
        'both' => 'Grooming & Pet Hotel',
    ];
    $settingError = fn (string $field) => $errors->has($field) && old('closure_form') === null ? 'error' : 'default';
    $timeInputClass = 'h-10 w-full min-w-0 rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
    $selectClass = 'h-12 w-full rounded-md border border-border-default bg-bg-surface px-4 text-desktop-body-m text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30';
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
    <body class="min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased">
        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Jadwal & Kuota" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar :date="now()->locale('id')->translatedFormat('l, j F Y')" :show-count="false" />

                <header class="flex flex-col gap-1">
                    <h1 class="text-dashboard-page-title font-semibold text-text-primary">Jadwal &amp; Kuota</h1>
                    <p class="text-dashboard-body text-text-secondary">
                        Atur kuota grooming per jam, jam operasional, kapasitas kandang, dan tanggal tutup
                    </p>
                </header>

                @if (session('success'))
                    <div role="status" class="rounded-md border border-border-default bg-bg-surface px-4 py-3 text-dashboard-body font-medium text-text-primary">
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

                <section aria-label="Ringkasan jadwal" class="flex flex-wrap gap-4">
                    <x-stat-card label="Kuota grooming per jam" :value="$setting->kuota_grooming_per_jam . ' anabul'" :highlighted="true">
                        <x-slot:icon><img src="{{ asset('images/design-system/clock.svg') }}" alt=""></x-slot:icon>
                    </x-stat-card>
                    <x-stat-card label="Durasi tiap slot" :value="$setting->durasi_slot_menit . ' menit'">
                        <x-slot:icon><img src="{{ asset('images/design-system/calendar-dots.svg') }}" alt=""></x-slot:icon>
                    </x-stat-card>
                    <x-stat-card label="Kandang kucing / anjing" :value="$setting->kapasitas_kucing . ' / ' . $setting->kapasitas_anjing">
                        <x-slot:icon><img src="{{ asset('images/design-system/paw-print.svg') }}" alt=""></x-slot:icon>
                    </x-stat-card>
                    <x-stat-card label="Penutupan mendatang" :value="$closures->count()">
                        <x-slot:icon><img src="{{ asset('images/design-system/calendar-plus.svg') }}" alt=""></x-slot:icon>
                    </x-stat-card>
                </section>

                <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-2">
                    <form
                        action="{{ route('admin.jadwal.settings.update') }}"
                        method="POST"
                        class="flex min-w-0 flex-col gap-6 rounded-lg border border-border-default bg-bg-surface p-5"
                        data-schedule-settings-form
                    >
                        @csrf
                        @method('PUT')

                        <h2 class="text-dashboard-section-title font-semibold text-text-primary">Pengaturan jadwal</h2>

                        <fieldset class="flex flex-col gap-4">
                            <legend class="pb-3 text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">Grooming</legend>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <x-input
                                    name="kuota_grooming_per_jam"
                                    label="Kuota per jam"
                                    type="number"
                                    :value="$setting->kuota_grooming_per_jam"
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
                            <legend class="pb-3 text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">Jam operasional</legend>

                            <div class="grid grid-cols-4 items-center gap-2 text-dashboard-label text-text-tertiary">
                                <span>Hari</span>
                                <span>Buka</span>
                                <span>Jam buka</span>
                                <span>Jam tutup</span>
                            </div>

                            @foreach (\App\Models\ScheduleSetting::HARI as $dayOfWeek => $dayName)
                                @php
                                    $day = $setting->jam_buka[(string) $dayOfWeek] ?? ['buka' => false, 'mulai' => '09:00', 'selesai' => '17:00'];
                                    $isOpen = old('hari') !== null ? old("hari.{$dayOfWeek}.buka") === '1' : (bool) $day['buka'];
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
                                        value="{{ old("hari.{$dayOfWeek}.mulai", $day['mulai']) }}"
                                        aria-label="Jam buka {{ $dayName }}"
                                        required
                                        @class([$timeInputClass, 'border-status-cancelled-fg' => $errors->has("hari.{$dayOfWeek}.mulai")])
                                    >
                                    <input
                                        type="time"
                                        name="hari[{{ $dayOfWeek }}][selesai]"
                                        value="{{ old("hari.{$dayOfWeek}.selesai", $day['selesai']) }}"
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
                                        :value="$hm($setting->{$field})"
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
                                        :value="$setting->{$field}"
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
                                        :value="$hm($setting->{$field})"
                                        placeholder=""
                                        required
                                        :state="$settingError($field)"
                                    >
                                        <x-slot:leadingIcon><img src="{{ asset('images/design-system/clock.svg') }}" alt=""></x-slot:leadingIcon>
                                    </x-input>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="flex justify-end">
                            <x-button type="submit" size="sm">Simpan pengaturan</x-button>
                        </div>
                    </form>

                    <div class="flex min-w-0 flex-col gap-4">
                        <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5" aria-labelledby="closure-create-title">
                            <div class="flex flex-col gap-1">
                                <h2 id="closure-create-title" class="text-dashboard-section-title font-semibold text-text-primary">Tutup tanggal atau slot</h2>
                                <p class="text-dashboard-body text-text-secondary">
                                    Tanpa jam dan jenis kandang berarti satu tanggal ditutup penuh.
                                </p>
                            </div>

                            @include('admin.jadwal._closure-form', ['formKey' => 'create', 'closure' => null])
                        </section>

                        <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5" aria-labelledby="closure-list-title">
                            <h2 id="closure-list-title" class="text-dashboard-section-title font-semibold text-text-primary">Penutupan mendatang</h2>

                            @forelse ($closures as $closure)
                                <article class="flex flex-col gap-3 rounded-md border border-border-default p-4" data-closure-id="{{ $closure->id }}">
                                    @if ($editingClosure?->is($closure))
                                        <h3 class="text-dashboard-body-strong font-semibold text-text-primary">Ubah penutupan</h3>
                                        @include('admin.jadwal._closure-form', ['formKey' => 'edit-' . $closure->id, 'closure' => $closure])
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
                                                {{ $closure->tutup ? 'Tutup' : 'Kuota ' . $closure->kuota }}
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
                                            <x-button variant="ghost" size="sm" :href="route('admin.jadwal.index', ['edit' => $closure->id])">Ubah</x-button>
                                            <form action="{{ route('admin.jadwal.closures.destroy', $closure) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="secondary" size="sm">Hapus</x-button>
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
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
