@use('App\Models\Reservation')
@php
    $rupiah = fn (?int $amount) => 'Rp '.number_format((int) $amount, 0, ',', '.');
    $dateTime = fn ($time, string $format = 'j M Y, H.i') => $time?->locale('id')->translatedFormat($format);
    $status = $reservation->status;
    $report = $reservation->healthReport;
    $isHotel = $reservation->jenis_layanan === Reservation::LAYANAN_PET_HOTEL || $reservation->service?->category === 'pet-hotel';
    $deadline = $reservation->batas_bayar_at;
    $isPaymentExpired = $status === Reservation::MENUNGGU_PEMBAYARAN && $deadline !== null && $deadline->isPast();
    $isProofRejected = $status === Reservation::MENUNGGU_PEMBAYARAN && $reservation->ditolak_at !== null;
    $serviceTitle = $isHotel ? 'Pet Hotel' : 'Grooming · '.($reservation->service?->name ?? 'Paket grooming');
    $scheduleLabel = $isHotel && $reservation->tanggal_checkout
        ? $dateTime($reservation->tanggal, 'D, j M Y').' – '.$dateTime($reservation->tanggal_checkout, 'D, j M Y').' · '.max(1, (int) $reservation->jumlah_hari).' malam'
        : $dateTime($reservation->tanggal, 'l, j F Y').($reservation->jam ? ' · '.str_replace(':', '.', substr((string) $reservation->jam, 0, 5)) : '');
    $detailUrl = fn (array $query = []) => route('riwayat.show', [$reservation, ...$query]);
    $bookAgainUrl = route('grooming.create', array_filter([
        'layanan' => $isHotel ? 'pet-hotel' : 'grooming',
        'pet_id' => $reservation->pet_id,
        'service_id' => $isHotel ? null : $reservation->service_id,
    ]));

    $phoneDigits = preg_replace('/\D+/', '', (string) $setting->shop_phone);
    $waNumber = str_starts_with($phoneDigits, '0') ? '62'.substr($phoneDigits, 1) : $phoneDigits;
    $waUrl = 'https://wa.me/'.$waNumber.'?text='.rawurlencode('Halo Hugo Petshop, saya mau tanya reservasi #'.$reservation->kode_booking.' ('.$reservation->nama_hewan.').');

    $banner = match (true) {
        $isPaymentExpired => ['nada' => 'danger', 'judul' => 'Batas bayar DP sudah lewat', 'isi' => 'Slot dilepas karena DP belum diterima sampai '.$dateTime($deadline).'. Silakan buat reservasi baru.'],
        $isProofRejected => ['nada' => 'danger', 'judul' => 'Bukti bayar ditolak, silakan upload ulang', 'isi' => 'Alasan: '.trim(($reservation->alasan_tolak_bukti ?? 'Bukti tidak dapat diverifikasi').'. '.($reservation->catatan_tolak_bukti ?? '')).($deadline ? ' Upload bukti baru sebelum '.$dateTime($deadline).'.' : '')],
        $status === Reservation::MENUNGGU_PEMBAYARAN => ['nada' => 'warning', 'judul' => $deadline ? 'Bayar DP sebelum '.$dateTime($deadline, 'j M, H.i') : 'Selesaikan pembayaran DP', 'isi' => 'Kirim bukti bayar DP '.$rupiah($reservation->nominal_dp).' agar slot tidak dilepas otomatis.'],
        $status === Reservation::MENUNGGU_VERIFIKASI => ['nada' => 'info', 'judul' => 'Bukti bayar sedang dicek admin', 'isi' => 'Biasanya selesai dalam 1×24 jam. Kamu masih bisa mengganti bukti selama belum diverifikasi.'],
        $status === Reservation::DISETUJUI => ['nada' => 'success', 'judul' => 'Reservasi disetujui, slot sudah terkunci', 'isi' => 'Sisa pembayaran '.$rupiah($reservation->sisa_bayar).' dibayar di toko saat '.($isHotel ? 'penjemputan' : 'datang').'.'],
        $status === Reservation::SELESAI => ['nada' => 'done', 'judul' => $report ? 'Layanan selesai, Health Report sudah tersedia' : 'Layanan selesai, Health Report sedang disiapkan', 'isi' => 'Terima kasih sudah mempercayakan '.$reservation->nama_hewan.' ke Hugo.'],
        $status === Reservation::DIBATALKAN => ['nada' => 'danger', 'judul' => 'Reservasi dibatalkan'.($reservation->dibatalkan_oleh ? ' oleh '.$reservation->dibatalkan_oleh : ''), 'isi' => 'Alasan: '.($reservation->alasan_batal ?: 'Reservasi ini tidak dilanjutkan.')],
        default => null,
    };
    $bannerClass = [
        'danger' => 'border-status-cancelled-fg/20 bg-status-cancelled-bg text-status-cancelled-fg',
        'warning' => 'border-status-waiting-fg/20 bg-status-waiting-bg text-status-waiting-fg',
        'info' => 'border-status-verifying-fg/20 bg-status-verifying-bg text-status-verifying-fg',
        'success' => 'border-status-approved-fg/20 bg-status-approved-bg text-status-approved-fg',
        'done' => 'border-border-strong bg-status-done-bg text-status-done-fg',
    ];

    $screening = [
        ['label' => 'Anabul sehat, tidak demam / diare', 'nilai' => $reservation->kondisi_sehat, 'baik' => (bool) $reservation->kondisi_sehat],
        ['label' => 'Vaksin masih berlaku', 'nilai' => $reservation->vaksin_valid, 'baik' => (bool) $reservation->vaksin_valid],
        ['label' => 'Ada kutu atau caplak', 'nilai' => $reservation->ada_kutu, 'baik' => ! $reservation->ada_kutu],
        ['label' => 'Galak / agresif saat disentuh', 'nilai' => $reservation->galak_agresif, 'baik' => ! $reservation->galak_agresif],
    ];
    $depositState = match ($status) {
        Reservation::DISETUJUI, Reservation::SELESAI => ['Diterima', 'text-status-approved-fg'],
        Reservation::MENUNGGU_VERIFIKASI => ['Sedang dicek', 'text-status-verifying-fg'],
        Reservation::DIBATALKAN => [$reservation->bukti_uploaded_at ? 'Hubungi admin untuk refund' : 'Tidak dibayar', 'text-text-tertiary'],
        default => ['Belum dibayar', 'text-status-waiting-fg'],
    };
    $cardClass = 'rounded-lg border border-border-default bg-bg-surface';
    $cardTitleClass = 'text-dashboard-section-title font-semibold text-text-primary';
    $tabClass = 'inline-flex flex-1 items-center justify-center rounded-pill px-4 py-2 text-ui-label font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>#{{ $reservation->kode_booking }} · Riwayat — Hugo Petshop</title>
    <x-favicon />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@500,700,800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="min-h-screen bg-bg-page font-sans text-text-primary antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <x-sidebar-user active-item="Riwayat" />

        <main class="flex min-w-0 flex-1 flex-col gap-6 px-6 py-6 sm:px-8 lg:px-10 lg:py-8">
            <a href="{{ route('riwayat.index') }}" class="inline-flex w-fit items-center gap-1 text-ui-label font-semibold text-text-secondary transition-colors hover:text-text-primary">
                <span aria-hidden="true">&lsaquo;</span> Riwayat
            </a>

            <header class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="font-display text-dashboard-page-title font-bold tracking-dashboard-page-title text-text-primary">{{ $serviceTitle }}</h1>
                    <p class="mt-1 text-dashboard-body text-text-secondary">
                        #{{ $reservation->kode_booking ?? $reservation->id }} &middot; {{ $reservation->nama_hewan }} &middot; dibuat {{ $dateTime($reservation->created_at, 'j M Y') }}
                    </p>
                </div>
                <x-badge-status class="shrink-0" :status="$reservation->labelStatus()" />
            </header>

            @foreach (['success' => 'bg-status-approved-bg text-status-approved-fg', 'error' => 'bg-status-cancelled-bg text-status-cancelled-fg'] as $flashKey => $flashClass)
                @if (session($flashKey))
                    <p role="status" class="rounded-md px-4 py-3 text-dashboard-body font-medium {{ $flashClass }}">{{ session($flashKey) }}</p>
                @endif
            @endforeach

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                {{-- Kolom kiri --}}
                <div class="flex min-w-0 flex-col gap-6">
                    @if ($banner)
                        <section role="status" data-banner="{{ $banner['nada'] }}" class="flex gap-3 rounded-lg border px-5 py-4 {{ $bannerClass[$banner['nada']] }}">
                            <span class="mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-current/15 text-ui-label font-bold" aria-hidden="true">
                                {!! in_array($banner['nada'], ['success', 'done'], true) ? '&check;' : ($banner['nada'] === 'info' ? 'i' : '!') !!}
                            </span>
                            <div>
                                <p class="text-dashboard-body-strong font-semibold">{{ $banner['judul'] }}</p>
                                <p class="mt-0.5 text-dashboard-body">{{ $banner['isi'] }}</p>
                            </div>
                        </section>
                    @endif

                    {{-- Aksi sesuai status --}}
                    @if ($isProofRejected && $canUploadProof)
                        <section aria-labelledby="upload-ulang" class="{{ $cardClass }} flex flex-col gap-5 p-6">
                            <div class="flex items-center justify-between gap-4">
                                <h2 id="upload-ulang" class="{{ $cardTitleClass }}">Upload ulang bukti</h2>
                                <span class="text-dashboard-section-title font-semibold text-text-primary">{{ $rupiah($reservation->nominal_dp) }}</span>
                            </div>

                            <div data-rejected-proof class="flex items-center gap-4 rounded-md border border-status-cancelled-fg/20 bg-status-cancelled-bg/40 p-3">
                                @if ($reservation->bukti_path)
                                    <img src="{{ asset($reservation->bukti_path) }}" alt="Bukti bayar lama" class="h-16 w-14 shrink-0 rounded-md border border-border-default bg-bg-subtle object-cover opacity-70">
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-dashboard-body-strong font-semibold text-text-primary">{{ $reservation->bukti_path ? basename($reservation->bukti_path) : 'Bukti bayar lama' }}</p>
                                    <p class="text-dashboard-label text-text-secondary">Dikirim {{ $dateTime($reservation->bukti_uploaded_at) ?? '—' }}</p>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-pill bg-status-cancelled-bg px-3 py-1 text-ui-caption font-medium text-status-cancelled-fg">
                                    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span> Ditolak
                                </span>
                            </div>

                            <p class="text-dashboard-label text-text-secondary">Transfer ke {{ $setting->bank_account }} atau QRIS Hugo, nominal tepat {{ $rupiah($reservation->nominal_dp) }}.</p>

                            @include('user.riwayat._upload-form', [
                                'submitLabel' => 'Kirim bukti baru',
                                'metodeBayar' => null,
                            ])
                        </section>
                    @elseif ($status === Reservation::MENUNGGU_PEMBAYARAN && $canUploadProof)
                        <section aria-labelledby="bayar-dp" class="{{ $cardClass }} flex flex-col gap-5 p-6">
                            <div class="flex items-center justify-between gap-4">
                                <h2 id="bayar-dp" class="{{ $cardTitleClass }}">Bayar DP</h2>
                                <span class="text-dashboard-section-title font-semibold text-text-primary">{{ $rupiah($reservation->nominal_dp) }}</span>
                            </div>

                            <nav aria-label="Metode bayar" class="flex gap-1 rounded-pill bg-bg-subtle p-1">
                                @foreach ($paymentTabs as $tabKey => $tabLabel)
                                    <a
                                        href="{{ $detailUrl(['tab' => $tabKey]) }}"
                                        @if ($paymentTab === $tabKey) aria-current="page" @endif
                                        @class([
                                            $tabClass,
                                            'bg-bg-surface text-text-primary shadow-sm' => $paymentTab === $tabKey,
                                            'text-text-secondary hover:text-text-primary' => $paymentTab !== $tabKey,
                                        ])
                                    >{{ $tabLabel }}</a>
                                @endforeach
                            </nav>

                            @if ($paymentTab === 'qris')
                                <div data-payment-tab="qris" class="flex flex-col items-center gap-3 rounded-md bg-bg-muted p-5 text-center">
                                    @if ($setting->qris_image)
                                        <img src="{{ asset($setting->qris_image) }}" alt="QRIS {{ $setting->shop_name }}" class="size-48 rounded-md border border-border-default bg-bg-surface object-contain p-2">
                                    @else
                                        <p class="text-dashboard-body text-text-secondary">QRIS belum tersedia. Silakan pakai transfer bank.</p>
                                    @endif
                                    <p class="text-dashboard-body text-text-primary">Scan dengan aplikasi bank / e-wallet, bayar <strong>{{ $rupiah($reservation->nominal_dp) }}</strong>.</p>
                                </div>
                            @else
                                <div data-payment-tab="transfer" class="flex flex-col gap-1 rounded-md bg-bg-muted p-5">
                                    <span class="text-dashboard-label text-text-tertiary">Transfer ke rekening</span>
                                    <span class="text-dashboard-body-strong font-semibold text-text-primary">{{ $setting->bank_account }}</span>
                                    <span class="text-dashboard-body text-text-secondary">Nominal tepat <strong class="text-text-primary">{{ $rupiah($reservation->nominal_dp) }}</strong>, lalu upload buktinya di bawah.</span>
                                </div>
                            @endif

                            @include('user.riwayat._upload-form', [
                                'submitLabel' => 'Kirim bukti',
                                'metodeBayar' => $paymentTab,
                            ])
                        </section>
                    @elseif ($status === Reservation::MENUNGGU_VERIFIKASI)
                        <section aria-labelledby="bukti-bayar" class="{{ $cardClass }} flex flex-col gap-5 p-6">
                            <div class="flex items-center justify-between gap-4">
                                <h2 id="bukti-bayar" class="{{ $cardTitleClass }}">Bukti bayar</h2>
                                <span class="inline-flex items-center gap-1 rounded-pill bg-status-verifying-bg px-3 py-1 text-ui-caption font-medium text-status-verifying-fg">
                                    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span> Sedang dicek
                                </span>
                            </div>

                            <div class="flex items-center gap-4">
                                @if ($reservation->bukti_path)
                                    <img src="{{ asset($reservation->bukti_path) }}" alt="Bukti bayar DP" class="h-24 w-20 shrink-0 rounded-md border border-border-default bg-bg-subtle object-cover">
                                @endif
                                <dl class="flex flex-col gap-1 text-dashboard-body">
                                    <div class="flex gap-2"><dt class="text-text-tertiary">Dikirim</dt><dd class="text-text-primary">{{ $dateTime($reservation->bukti_uploaded_at) ?? '—' }}</dd></div>
                                    <div class="flex gap-2"><dt class="text-text-tertiary">Nominal DP</dt><dd class="font-semibold text-text-primary">{{ $rupiah($reservation->nominal_dp) }}</dd></div>
                                    @if ($reservation->nama_pengirim || $reservation->bank_pengirim)
                                        <div class="flex gap-2"><dt class="text-text-tertiary">Pengirim</dt><dd class="text-text-primary">{{ collect([$reservation->nama_pengirim, $reservation->bank_pengirim])->filter()->implode(' · ') }}</dd></div>
                                    @endif
                                </dl>
                            </div>

                            @if ($isReplacingProof)
                                <div class="border-t border-border-default pt-5">
                                    @include('user.riwayat._upload-form', [
                                        'submitLabel' => 'Ganti bukti',
                                        'metodeBayar' => null,
                                        'cancelUrl' => $detailUrl(),
                                    ])
                                </div>
                            @else
                                <div class="flex justify-end">
                                    <x-button variant="ghost" size="sm" :href="$detailUrl(['ganti' => 1])">Ganti bukti</x-button>
                                </div>
                            @endif
                        </section>
                    @elseif ($status === Reservation::SELESAI && $report)
                        @include('user.health-report._card', ['report' => $report, 'showActions' => true])
                    @endif

                    {{-- Detail reservasi --}}
                    <section aria-labelledby="detail-reservasi" class="{{ $cardClass }}">
                        <h2 id="detail-reservasi" class="border-b border-border-default px-6 py-4 {{ $cardTitleClass }}">Detail reservasi</h2>
                        <dl class="grid grid-cols-1 gap-x-6 gap-y-4 px-6 py-5 sm:grid-cols-2">
                            @foreach ([
                                'Layanan' => $isHotel ? 'Pet Hotel' : 'Grooming',
                                'Paket' => $reservation->service?->name ?? '—',
                                $isHotel ? 'Check-in – check-out' : 'Jadwal' => $scheduleLabel,
                                'Anabul' => collect([$reservation->nama_hewan, ucfirst((string) $reservation->jenis_hewan), $reservation->ras])->filter()->implode(' · '),
                                'Berat' => $reservation->berat_kg ? rtrim(rtrim(number_format((float) $reservation->berat_kg, 2, ',', '.'), '0'), ',').' kg' : '—',
                                'Pemilik' => $reservation->nama_pemilik.' · '.$reservation->no_hp_pemilik,
                                'Kode booking' => '#'.($reservation->kode_booking ?? $reservation->id),
                                'Metode bayar' => match ($reservation->metode_bayar) { 'qris' => 'QRIS', 'transfer_bank' => 'Transfer bank', 'tunai' => 'Tunai', default => '—' },
                            ] as $detailLabel => $detailValue)
                                <div>
                                    <dt class="text-dashboard-label text-text-tertiary">{{ $detailLabel }}</dt>
                                    <dd class="text-dashboard-body font-medium text-text-primary">{{ $detailValue }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    {{-- Skrining awal --}}
                    <section aria-labelledby="skrining-awal" class="{{ $cardClass }}">
                        <h2 id="skrining-awal" class="border-b border-border-default px-6 py-4 {{ $cardTitleClass }}">Skrining awal</h2>
                        <ul class="divide-y divide-border-default">
                            @foreach ($screening as $question)
                                <li class="flex items-center justify-between gap-4 px-6 py-3 text-dashboard-body">
                                    <span class="text-text-primary">{{ $question['label'] }}</span>
                                    <span @class([
                                        'rounded-pill px-3 py-1 text-ui-caption font-medium',
                                        'bg-status-approved-bg text-status-approved-fg' => $question['baik'],
                                        'bg-status-waiting-bg text-status-waiting-fg' => ! $question['baik'],
                                    ])>{{ $question['nilai'] ? 'Ya' : 'Tidak' }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($reservation->catatan_pemilik)
                            <p class="border-t border-border-default px-6 py-4 text-dashboard-body text-text-secondary">
                                <span class="font-semibold text-text-primary">Catatan pemilik:</span> {{ $reservation->catatan_pemilik }}
                            </p>
                        @endif
                    </section>

                    @if ($status === Reservation::DIBATALKAN || $isPaymentExpired)
                        <x-button variant="primary" class="w-full sm:w-fit" :href="route('grooming.create')">Buat reservasi baru</x-button>
                    @elseif ($status === Reservation::SELESAI)
                        <x-button variant="primary" class="w-full sm:w-fit" :href="$bookAgainUrl">Pesan lagi untuk {{ $reservation->nama_hewan }}</x-button>
                    @endif
                </div>

                {{-- Kolom kanan --}}
                <aside class="flex flex-col gap-6">
                    <section aria-labelledby="perjalanan-status" class="{{ $cardClass }} p-6">
                        <h2 id="perjalanan-status" class="{{ $cardTitleClass }}">Perjalanan status</h2>
                        <ol class="mt-5 flex flex-col">
                            @foreach ($timeline as $step)
                                <li data-step-state="{{ $step['state'] }}" class="relative flex gap-3 pb-5 last:pb-0">
                                    @unless ($loop->last)
                                        <span class="absolute left-[11px] top-6 h-[calc(100%-1.5rem)] w-0.5 {{ $step['state'] === 'done' ? 'bg-action-primary' : 'bg-border-default' }}" aria-hidden="true"></span>
                                    @endunless
                                    <span @class([
                                        'relative z-10 inline-flex size-6 shrink-0 items-center justify-center rounded-full text-ui-caption font-bold',
                                        'bg-action-primary text-action-on-primary' => $step['state'] === 'done',
                                        'border-2 border-border-strong bg-bg-surface text-text-primary' => $step['state'] === 'current',
                                        'border-2 border-border-default bg-bg-surface' => $step['state'] === 'upcoming',
                                        'bg-status-cancelled-bg text-status-cancelled-fg' => $step['state'] === 'failed',
                                    ]) aria-hidden="true">{!! match ($step['state']) { 'done' => '&check;', 'failed' => '&times;', 'current' => '&bull;', default => '' } !!}</span>
                                    <div class="min-w-0">
                                        <p @class([
                                            'text-dashboard-body-strong font-semibold',
                                            'text-text-primary' => in_array($step['state'], ['done', 'current'], true),
                                            'text-text-tertiary' => $step['state'] === 'upcoming',
                                            'text-status-cancelled-fg' => $step['state'] === 'failed',
                                        ])>{{ $step['label'] }}</p>
                                        @if ($step['keterangan'])
                                            <p class="text-dashboard-label text-text-tertiary">{{ $step['keterangan'] }}</p>
                                        @elseif ($step['state'] === 'current')
                                            <p class="text-dashboard-label text-text-secondary">Sedang berjalan</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>

                    <section aria-labelledby="pembayaran" class="{{ $cardClass }} p-6">
                        <h2 id="pembayaran" class="{{ $cardTitleClass }}">Pembayaran</h2>
                        <dl class="mt-4 flex flex-col gap-3 text-dashboard-body">
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-text-secondary">Total</dt>
                                <dd class="font-semibold text-text-primary">{{ $rupiah($reservation->total_biaya) }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-text-secondary">DP <span class="block text-dashboard-label {{ $depositState[1] }}">{{ $depositState[0] }}</span></dt>
                                <dd class="font-semibold text-text-primary">{{ $rupiah($reservation->nominal_dp) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 border-t border-dashed border-border-default pt-3">
                                <dt class="font-semibold text-text-primary">Sisa bayar di toko</dt>
                                <dd class="text-dashboard-section-title font-semibold text-text-primary">{{ $rupiah($reservation->sisa_bayar) }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section aria-labelledby="butuh-bantuan" class="rounded-lg bg-bg-inverse p-6 text-text-inverse">
                        <h2 id="butuh-bantuan" class="text-dashboard-section-title font-semibold">Butuh bantuan?</h2>
                        <p class="mt-1 text-dashboard-body text-text-inverse-secondary">Tanya jadwal, ganti jam, atau konfirmasi pembayaran langsung ke tim Hugo.</p>
                        <x-button variant="marketplace-whatsapp" size="sm" class="mt-4 w-full" :href="$waUrl" target="_blank" rel="noopener">Hubungi via WhatsApp</x-button>
                    </section>
                </aside>
            </div>
        </main>
    </div>
</body>
</html>
