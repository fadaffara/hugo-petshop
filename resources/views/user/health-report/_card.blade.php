{{--
    Health Report Card. Variabel: $report (HealthReport dengan relasi reservation & pet),
    $showActions (opsional, default false) untuk menampilkan tombol Cetak / Unduh milik pelanggan.
    Dipakai di detail riwayat pelanggan, halaman cetak/unduh, dan modal "lihat" admin.
--}}
@php
    $showActions ??= false;
    $cardReservation = $report->reservation;
    $cardPet = $report->pet;
    $cardPetName = $cardReservation?->nama_hewan ?? $cardPet?->name ?? 'Anabul';
    $cardPetMeta = collect([
        ucfirst((string) ($cardReservation?->jenis_hewan ?? $cardPet?->species)),
        $cardReservation?->ras ?? $cardPet?->breed,
        $cardReservation?->umur,
    ])->filter()->implode(' · ');
    $cardAvatar = $cardPet?->photo_path;
    $cardPhotos = $report->photos();
    $cardServiceDate = ($cardReservation?->selesai_at ?? $cardReservation?->tanggal ?? $report->created_at)->locale('id')->translatedFormat('j F Y');
    $cardIsHealthy = $report->kondisi_umum === \App\Models\HealthReport::KONDISI_BAIK;
    $cardEyebrowClass = 'text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary';
@endphp
<article data-health-report-card class="overflow-hidden rounded-lg border border-border-strong bg-bg-surface print:break-inside-avoid">
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-border-default bg-bg-muted px-6 py-5">
        <div class="flex min-w-0 items-center gap-4">
            @if ($cardAvatar)
                <img src="{{ asset($cardAvatar) }}" alt="" class="size-14 shrink-0 rounded-full border-2 border-bg-surface object-cover">
            @else
                <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-full border-2 border-bg-surface bg-brand-yellow-200 font-display text-dashboard-section-title font-bold text-text-accent" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($cardPetName, 0, 1)) }}
                </span>
            @endif
            <div class="min-w-0">
                <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-accent">Health Report Card</p>
                <p class="mt-1 truncate font-display text-dashboard-section-title font-bold text-text-primary">{{ $cardPetName }}</p>
                <p class="truncate text-dashboard-label text-text-secondary">
                    {{ $cardPetMeta }}{{ $cardReservation?->service?->name ? ' · '.$cardReservation->service->name : '' }}
                </p>
            </div>
        </div>
        <div class="text-right text-dashboard-label text-text-secondary">
            <p class="font-semibold text-text-primary">{{ $report->nomor() }}</p>
            <p>{{ $cardServiceDate }}</p>
        </div>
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
            <div class="rounded-md border border-border-default px-4 py-3">
                <dt class="text-dashboard-label text-text-tertiary">Kondisi umum</dt>
                <dd @class([
                    'text-dashboard-body-strong font-semibold',
                    'text-status-approved-fg' => $cardIsHealthy,
                    'text-status-waiting-fg' => ! $cardIsHealthy,
                ])>{{ $report->labelKondisiUmum() }}</dd>
            </div>
            <div class="rounded-md border border-border-default px-4 py-3">
                <dt class="text-dashboard-label text-text-tertiary">Dikirim</dt>
                <dd class="text-dashboard-body-strong font-semibold text-text-primary">{{ $report->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</dd>
            </div>
        </dl>

        {{-- Checklist perawatan --}}
        <section aria-label="Checklist perawatan" class="flex flex-col gap-3">
            <h3 class="{{ $cardEyebrowClass }}">Checklist perawatan</h3>
            <ul class="flex flex-wrap gap-2">
                @foreach ($report->checklistItems() as $item)
                    <li @class([
                        'inline-flex items-center gap-1.5 rounded-pill border px-3 py-1.5 text-ui-label font-medium',
                        'border-transparent bg-status-approved-bg text-status-approved-fg' => $item['selesai'],
                        'border-dashed border-border-default bg-bg-surface text-text-tertiary line-through' => ! $item['selesai'],
                    ])>
                        <span aria-hidden="true">{!! $item['selesai'] ? '&check;' : '&ndash;' !!}</span>
                        <span>{{ $item['label'] }}</span>
                        <span class="sr-only">{{ $item['selesai'] ? '(dikerjakan)' : '(tidak dikerjakan)' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Temuan --}}
        <section aria-label="Temuan" class="flex flex-col gap-2">
            <h3 class="{{ $cardEyebrowClass }}">Temuan</h3>
            @if (filled($report->temuan))
                <p class="whitespace-pre-line rounded-md bg-status-waiting-bg px-4 py-3 text-dashboard-body text-status-waiting-fg">{{ $report->temuan }}</p>
            @else
                <p class="rounded-md bg-bg-subtle px-4 py-3 text-dashboard-body text-text-secondary">Tidak ada temuan. Kulit, bulu, telinga, dan kuku dalam kondisi baik.</p>
            @endif
        </section>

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

    @if ($showActions)
        <footer class="flex flex-wrap items-center justify-end gap-3 border-t border-border-default bg-bg-page px-6 py-4 print:hidden">
            <x-button variant="secondary" size="sm" :href="route('health-report.show', $report)">Cetak</x-button>
            <x-button variant="ghost" size="sm" :href="route('health-report.download', $report)">Unduh</x-button>
        </footer>
    @endif
</article>
