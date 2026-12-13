{{--
    Health Report Card. Variabel: $report (HealthReport dengan relasi reservation & pet),
    $showActions (opsional, default false) untuk menampilkan tombol "Unduh PDF" milik pelanggan di header.
    Dipakai di detail riwayat pelanggan, halaman cetak/unduh, dan modal "lihat" admin.
--}}
@php
    $showActions ??= false;
    $cardReservation = $report->reservation;
    $cardPet = $report->pet;
    $cardPetName = $cardReservation?->nama_hewan ?? $cardPet?->name ?? 'Anabul';
    $cardPhotos = $report->photos();
    $cardDoneItems = array_filter($report->checklistItems(), fn (array $item) => $item['selesai']);
    $cardServiceDate = ($cardReservation?->tanggal ?? $report->created_at)->locale('id')->translatedFormat('j M Y');
    $cardServiceType = $cardReservation?->isPetHotel() ? 'Pet Hotel' : 'Grooming';
    $cardIsHealthy = $report->kondisi_umum === \App\Models\HealthReport::KONDISI_BAIK;
    $cardEyebrowClass = 'text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary';
@endphp
<article data-health-report-card class="overflow-hidden rounded-lg border border-border-strong bg-bg-surface print:break-inside-avoid">
    {{-- Header sesuai Figma "User · Riwayat · Detail Selesai": ikon, judul, tombol Unduh PDF --}}
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-border-default bg-brand-yellow-100 px-6 py-4">
        <div class="flex min-w-0 items-center gap-3">
            <svg class="size-6 shrink-0 text-text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2" /><path d="M9 4V3h6v1" /><path d="M9 10h6" /><path d="M9 14h6" /><path d="M9 18h3" /></svg>
            <div class="min-w-0">
                <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-primary">Health Report Card</p>
                <p class="mt-0.5 truncate font-display text-dashboard-section-title font-bold text-text-primary">{{ $cardPetName }} &middot; {{ $cardServiceType }} &middot; {{ $cardServiceDate }}</p>
            </div>
        </div>
        @if ($showActions)
            <x-button variant="secondary" size="sm" :href="route('health-report.download', $report)" data-download-pdf="{{ \Illuminate\Support\Str::slug('health-report-'.$cardPetName.'-'.$report->nomor()) }}.pdf" class="print:hidden">
                Unduh PDF
                <x-slot:icon>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12" /><path d="m7 11 5 5 5-5" /><path d="M4 20h16" /></svg>
                </x-slot:icon>
            </x-button>
        @endif
    </header>

    <div class="flex flex-col gap-6 p-6">
        {{-- Groomer, berat, kondisi umum, dikirim --}}
        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-md border border-border-default px-4 py-3">
                <dt class="text-dashboard-label text-text-tertiary">Groomer</dt>
                <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $report->nama_groomer }}</dd>
            </div>
            <div class="rounded-md border border-border-default px-4 py-3">
                <dt class="text-dashboard-label text-text-tertiary">Berat saat datang</dt>
                <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $report->labelBerat() ?? '—' }}</dd>
            </div>
            @if ($report->kondisi_umum)
                <div class="rounded-md border border-border-default px-4 py-3">
                    <dt class="text-dashboard-label text-text-tertiary">Kondisi umum</dt>
                    <dd @class([
                        'text-dashboard-body-strong font-semibold',
                        'text-status-approved-fg' => $cardIsHealthy,
                        'text-status-waiting-fg' => ! $cardIsHealthy,
                    ])>{{ $report->labelKondisiUmum() }}</dd>
                </div>
            @endif
            <div class="rounded-md border border-border-default px-4 py-3">
                <dt class="text-dashboard-label text-text-tertiary">Dikirim</dt>
                <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $report->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</dd>
            </div>
        </dl>

        {{-- Checklist perawatan --}}
        <section aria-label="Checklist perawatan" class="flex flex-col gap-3">
            <h3 class="{{ $cardEyebrowClass }}">Checklist perawatan</h3>
            {{-- Sesuai Figma: hanya perawatan yang dikerjakan yang tampil --}}
            @if ($cardDoneItems !== [])
                <ul class="flex flex-wrap gap-2">
                    @foreach ($cardDoneItems as $item)
                        <li class="inline-flex items-center gap-1.5 rounded-pill border border-transparent bg-status-approved-bg px-3 py-1.5 text-ui-label font-medium text-status-approved-fg">
                            <span aria-hidden="true">&check;</span>
                            <span>{{ $item['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-dashboard-body text-text-tertiary">Tidak ada perawatan yang dicentang.</p>
            @endif
        </section>

        {{-- Temuan: hanya tampil bila dicatat --}}
        @if (filled($report->temuan))
            <section aria-label="Temuan" class="flex flex-col gap-2">
                <h3 class="{{ $cardEyebrowClass }}">Temuan</h3>
                <p class="whitespace-pre-line rounded-md bg-status-waiting-bg px-4 py-3 text-dashboard-body text-status-waiting-fg">{{ $report->temuan }}</p>
            </section>
        @endif

        {{-- Foto --}}
        @if ($cardPhotos !== [])
            <section aria-label="Foto perawatan" class="flex flex-col gap-2">
                <h3 class="{{ $cardEyebrowClass }}">Foto ({{ count($cardPhotos) }})</h3>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($cardPhotos as $photoIndex => $photoPath)
                        <img src="{{ asset($photoPath) }}" alt="Foto {{ $cardPetName }} {{ $photoIndex + 1 }}" class="aspect-square w-full rounded-md border border-border-default bg-bg-subtle object-cover">
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Catatan groomer --}}
        <section aria-label="Catatan groomer" class="flex flex-col gap-2">
            <h3 class="{{ $cardEyebrowClass }}">Catatan groomer</h3>
            <blockquote class="whitespace-pre-line rounded-md border-l-4 border-action-primary bg-bg-page px-4 py-3 text-dashboard-body text-text-primary">{{ $report->catatan_groomer }}</blockquote>
            <p class="text-dashboard-label text-text-tertiary">— {{ $report->nama_groomer }}, Hugo Petshop</p>
        </section>
    </div>
</article>
