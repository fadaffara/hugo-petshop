@use('App\Models\Reservation')
@php
    $rupiah = fn (?int $amount) => 'Rp '.number_format((int) $amount, 0, ',', '.');
    $dateTime = fn ($time, string $format = 'j M Y, H.i') => $time?->locale('id')->translatedFormat($format);
    $clock = fn (?string $time) => $time ? str_replace(':', '.', substr($time, 0, 5)) : null;
    $longDateTime = fn ($time) => $time ? $time->locale('id')->translatedFormat('l, j F Y').' pukul '.$time->format('H.i').' WIB' : null;
    $status = $reservation->status;
    $report = $reservation->healthReport;
    $code = $reservation->kode_booking ?? $reservation->id;
    $petName = $reservation->nama_hewan ?? $reservation->pet?->name ?? 'Anabul';
    $isHotel = $reservation->jenis_layanan === Reservation::LAYANAN_PET_HOTEL || $reservation->service?->category === 'pet-hotel';
    $deadline = $reservation->batas_bayar_at;
    $isPaymentExpired = $status === Reservation::MENUNGGU_PEMBAYARAN && $deadline !== null && $deadline->isPast();
    $isProofRejected = $status === Reservation::MENUNGGU_PEMBAYARAN && $reservation->ditolak_at !== null;
    $hotelCategory = ['kucing' => 'Kucing', 'small' => 'Anjing kecil', 'medium' => 'Anjing sedang', 'large' => 'Anjing besar'];
    $serviceTitle = $isHotel
        ? 'Pet Hotel · '.($hotelCategory[$reservation->ukuran] ?? $reservation->service?->name ?? 'Kamar')
        : 'Grooming · '.($reservation->service?->name ?? 'Paket grooming');
    $checkInTime = $clock($reservation->jam);
    $checkOutTime = $clock($reservation->jam_checkout);
    $detailUrl = fn (array $query = []) => route('riwayat.show', [$reservation, ...$query]);
    $bookAgainUrl = route('grooming.create', array_filter([
        'layanan' => $isHotel ? 'pet-hotel' : 'grooming',
        'pet_id' => $reservation->pet_id,
        'service_id' => $isHotel ? null : $reservation->service_id,
    ]));
    $waUrl = $setting->whatsappUrl().'?text='.rawurlencode('Halo Hugo Petshop, saya mau tanya reservasi #'.$code.' ('.$petName.').');

    [$bankAccount, $bankHolder] = array_pad(array_map('trim', explode('· a.n.', (string) $setting->bank_account, 2)), 2, null);
    $bankAccount = rtrim((string) $bankAccount, ' ·');
    $accountDigits = preg_replace('/\D+/', '', $bankAccount);

    $arrivalLabel = $isHotel
        ? 'Check-in '.$dateTime($reservation->tanggal, 'l, j F Y').($checkInTime ? ' pukul '.$checkInTime : '').($reservation->tanggal_checkout ? ', check-out '.$dateTime($reservation->tanggal_checkout, 'l, j F Y').($checkOutTime ? ' pukul '.$checkOutTime : '') : '').'. Sebaiknya 10 menit lebih awal.'
        : 'Datang '.$dateTime($reservation->tanggal, 'l, j F Y').($checkInTime ? ' pukul '.$checkInTime : '').'. Sebaiknya 10 menit lebih awal.';
    $shopBranch = trim($setting->shop_name.(str_contains((string) $setting->shop_address, 'Purwokerto') ? ' Purwokerto' : ''));
    $rejectionReason = trim(($reservation->alasan_tolak_bukti ?? 'Bukti tidak dapat diverifikasi').'. '.($reservation->catatan_tolak_bukti ?? ''));

    /** @var array{nada: string, ikon: string, judul: string, isi: list<string>}|null $banner */
    $banner = match (true) {
        $isPaymentExpired => ['nada' => 'danger', 'ikon' => 'alert', 'judul' => 'Batas bayar DP sudah lewat', 'isi' => [
            'Slot dilepas karena DP belum diterima sampai '.$dateTime($deadline).'.',
            'Silakan buat reservasi baru untuk memilih jadwal lain.',
        ]],
        $isProofRejected => ['nada' => 'danger', 'ikon' => 'alert', 'judul' => 'Bukti bayar ditolak, silakan upload ulang', 'isi' => array_filter([
            'Alasan dari admin: "'.$rejectionReason.'"',
            'Reservasi belum batal. Upload bukti baru '.($deadline ? 'sebelum '.$longDateTime($deadline).' ' : 'secepatnya ').'supaya slot tetap aman.',
        ])],
        $status === Reservation::MENUNGGU_PEMBAYARAN => ['nada' => 'warning', 'ikon' => 'clock', 'judul' => 'Menunggu pembayaran DP', 'isi' => [
            'Bayar DP '.$rupiah($reservation->nominal_dp).' '.($deadline ? 'sebelum '.$longDateTime($deadline) : 'secepatnya').'.',
            'Lewat batas, reservasi otomatis dibatalkan dan slot/kandang dilepas untuk pelanggan lain.',
        ]],
        $status === Reservation::MENUNGGU_VERIFIKASI => ['nada' => 'info', 'ikon' => 'clock', 'judul' => 'Bukti bayar sedang dicek admin', 'isi' => array_filter([
            ($reservation->bukti_uploaded_at ? 'Bukti dikirim '.$dateTime($reservation->bukti_uploaded_at, 'j M Y, H.i').'. ' : '').'Biasanya dicek dalam ± 1 jam.',
            'Kamu akan dapat notifikasi di dashboard begitu disetujui. Slot ditahan selama proses ini.',
        ])],
        $status === Reservation::DISETUJUI => ['nada' => 'success', 'ikon' => 'check', 'judul' => 'Reservasi disetujui, slot sudah terkunci', 'isi' => [
            $arrivalLabel,
            'Sisa pembayaran '.$rupiah($reservation->sisa_bayar).' dibayar di toko setelah layanan. Health Report akan muncul di sini setelah selesai.',
        ]],
        $status === Reservation::SELESAI => ['nada' => 'done', 'ikon' => 'check', 'judul' => $report ? 'Layanan selesai, Health Report sudah tersedia' : 'Layanan selesai, Health Report sedang disiapkan', 'isi' => [
            $report ? 'Lihat hasil pemeriksaan '.$petName.' di Health Report di bawah ini.' : 'Groomer sedang menyiapkan Health Report '.$petName.'.',
        ]],
        $status === Reservation::DIBATALKAN => ['nada' => 'danger', 'ikon' => 'ban', 'judul' => 'Reservasi dibatalkan'.($reservation->dibatalkan_oleh ? ' oleh '.$reservation->dibatalkan_oleh : ''), 'isi' => [
            'Alasan dari admin: "'.($reservation->alasan_batal ?: 'Reservasi ini tidak dilanjutkan').'"',
            'Slot sudah dibuka lagi. Kalau masih ingin layanan ini, silakan buat reservasi baru.',
        ]],
        default => null,
    };
    $bannerClass = [
        'warning' => 'bg-[#FEF3C7] text-[#92400E]',
        'danger' => 'bg-[#FEE2E2] text-[#991B1B]',
        'info' => 'bg-[#DBEAFE] text-[#1D4ED8]',
        'success' => 'bg-[#DCFCE7] text-[#166534]',
        'done' => 'bg-[#1C1917] text-white',
    ];
    $bannerIcon = [
        'clock' => '<circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />',
        'alert' => '<circle cx="12" cy="12" r="9" /><path d="M12 7.5v5.5" /><path d="M12 16.5h.01" />',
        'check' => '<circle cx="12" cy="12" r="9" /><path d="m8 12.5 2.8 2.8L16.5 9.5" />',
        'ban' => '<circle cx="12" cy="12" r="9" /><path d="m5.6 5.6 12.8 12.8" />',
    ];

    $screening = [
        ['label' => 'Kondisi sehat', 'nilai' => (bool) $reservation->kondisi_sehat],
        ['label' => 'Vaksin ≤ 1 tahun', 'nilai' => (bool) $reservation->vaksin_valid],
        ['label' => 'Kutu / caplak', 'nilai' => (bool) $reservation->ada_kutu],
        ['label' => 'Galak / agresif', 'nilai' => (bool) $reservation->galak_agresif],
    ];
    // Sesuai Figma: "Bruno · Anjing · Golden Retriever", Pet Hotel "mulai 09.00" / "maks 12.00".
    $petLine = collect([$petName, ucfirst((string) ($reservation->jenis_hewan ?? $reservation->pet?->species)), $reservation->ras])->filter()->implode(' · ');
    $nights = $isHotel
        ? ($reservation->jumlah_hari ?: ($reservation->tanggal_checkout ? (int) $reservation->tanggal->diffInDays($reservation->tanggal_checkout) : null))
        : null;
    $details = $isHotel
        ? [
            'Anabul' => $petLine,
            'Layanan' => $serviceTitle,
            'Check-in' => $dateTime($reservation->tanggal, 'l, j M Y').($checkInTime ? ' · mulai '.$checkInTime : ''),
            'Check-out' => $reservation->tanggal_checkout ? $dateTime($reservation->tanggal_checkout, 'l, j M Y').($checkOutTime ? ' · maks '.$checkOutTime : '') : '—',
        ]
        : [
            'Anabul' => $petLine,
            'Layanan' => $serviceTitle,
            'Jadwal' => $dateTime($reservation->tanggal, 'l, j M Y'),
            'Jam' => $checkInTime ?? '—',
        ];

    $depositSuffix = match (true) {
        in_array($status, [Reservation::DISETUJUI, Reservation::SELESAI], true) => 'lunas',
        $status === Reservation::MENUNGGU_VERIFIKASI => 'dicek',
        $isProofRejected => 'ditolak',
        $status === Reservation::DIBATALKAN => match (true) {
            $reservation->ditolak_at !== null => 'ditolak',
            $reservation->dp_dibayar_at !== null => 'lunas',
            default => 'belum',
        },
        default => 'belum',
    };
    $depositStatusAfterCancel = 'Tidak diproses / Hubungi admin';
    $isSettledAtShop = $status === Reservation::SELESAI && $reservation->is_lunas;
    $paymentRows = [
        ($nights ? "Total ({$nights} malam)" : 'Total') => $rupiah($reservation->total_biaya),
        'DP' => $rupiah($reservation->nominal_dp).($depositSuffix ? ' · '.$depositSuffix : ''),
        ...match (true) {
            $status === Reservation::DIBATALKAN => ['Status DP' => $depositStatusAfterCancel],
            $isSettledAtShop => ['Pelunasan di toko' => $rupiah($reservation->sisa_bayar).' · lunas'],
            default => ['Sisa bayar di toko' => $rupiah($reservation->sisa_bayar)],
        },
    ];

    $helpText = match (true) {
        $isPaymentExpired, $status === Reservation::DIBATALKAN => 'Merasa ini keliru? Hubungi Hugo dengan bukti mutasi rekening.',
        $isProofRejected => 'Merasa sudah bayar sesuai? Kirim pesan ke Hugo dengan bukti mutasi.',
        $status === Reservation::MENUNGGU_PEMBAYARAN => 'Kesulitan bayar atau mau ubah tanggal? Chat Hugo sebelum batas bayar.',
        $status === Reservation::MENUNGGU_VERIFIKASI => 'Sudah lebih dari 1 jam belum ada kabar? Hubungi Hugo.',
        $status === Reservation::DISETUJUI => 'Mau ubah jadwal atau batal? Hubungi Hugo maksimal H-1 sebelum jadwal.',
        $status === Reservation::SELESAI => 'Ada pertanyaan soal Health Report atau perawatan lanjutan di rumah? Tanya groomer kami.',
        default => 'Tanya jadwal, pembayaran, atau layanan langsung ke tim Hugo.',
    };

    $proofMethod = match ($reservation->metode_bayar) { 'qris' => 'QRIS', 'transfer_bank' => 'Transfer bank', default => 'Bukti DP' };
    $cardClass = 'bg-white rounded-2xl border border-stone-200 p-6';
    $cardTitleClass = 'text-dashboard-section-title font-bold text-text-primary';
    $fileCardClass = 'border border-stone-200 rounded-xl p-3.5 flex items-center justify-between gap-4';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>#{{ $code }} · Riwayat — Hugo Petshop</title>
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
            <div class="inline-flex items-center gap-2 text-ui-label font-medium text-text-secondary">
                <img src="{{ asset('images/design-system/calendar-blank.svg') }}" alt="" class="size-4">
                <span>{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
            </div>

            {{-- Header --}}
            <header class="flex flex-col gap-4">
                <a href="{{ route('riwayat.index') }}" class="inline-flex w-fit items-center gap-2 rounded-full border border-[#1C1917] bg-white px-4 py-2 text-sm font-semibold text-[#1C1917] transition hover:bg-[#EFECE6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5" />
                        <path d="m12 19-7-7 7-7" />
                    </svg>
                    Kembali ke Riwayat
                </a>
                <div>
                    <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-stone-500">Reservasi #{{ $code }}</p>
                    <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <h1 class="font-display text-dashboard-page-title font-bold tracking-dashboard-page-title text-text-primary">{{ $serviceTitle }}</h1>
                        <x-badge-status class="w-fit shrink-0" :status="$reservation->labelStatus()" />
                    </div>
                </div>
            </header>

            @foreach (['success' => 'bg-[#DCFCE7] text-[#166534]', 'error' => 'bg-[#FEE2E2] text-[#991B1B]'] as $flashKey => $flashClass)
                @if (session($flashKey))
                    <p role="status" class="rounded-2xl px-5 py-3 text-dashboard-body font-medium {{ $flashClass }}">{{ session($flashKey) }}</p>
                @endif
            @endforeach

            {{-- Banner status: full-width, sejajar dengan sisi kanan kolom Perjalanan status --}}
            @if ($banner)
                <section role="status" data-banner="{{ $banner['nada'] }}" class="rounded-2xl p-5 flex items-start gap-3.5 {{ $bannerClass[$banner['nada']] }}">
                    <svg class="mt-0.5 w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $bannerIcon[$banner['ikon']] !!}</svg>
                    <div class="min-w-0">
                        <p class="text-dashboard-body-strong font-bold">{{ $banner['judul'] }}</p>
                        @foreach ($banner['isi'] as $bannerLine)
                            <p class="mt-0.5 text-dashboard-body">{{ $bannerLine }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Kolom kiri --}}
                <div class="flex min-w-0 flex-col gap-6 lg:col-span-2">
                    {{-- Aksi sesuai status --}}
                    @if ($isProofRejected && $canUploadProof)
                        <section aria-labelledby="upload-ulang" class="{{ $cardClass }}">
                            <div class="flex items-center justify-between gap-4">
                                <h2 id="upload-ulang" class="{{ $cardTitleClass }}">Upload ulang bukti</h2>
                                <span class="text-dashboard-body-strong font-bold text-text-primary">DP {{ $rupiah($reservation->nominal_dp) }}</span>
                            </div>

                            <div data-rejected-proof class="mt-4 {{ $fileCardClass }}">
                                <div class="flex min-w-0 items-center gap-3.5">
                                    @if ($reservation->bukti_path)
                                        <a href="{{ asset($reservation->bukti_path) }}" target="_blank" rel="noopener" class="w-11 h-11 shrink-0 overflow-hidden rounded-xl bg-[#EFECE6]" aria-label="Lihat bukti bayar lama">
                                            <img src="{{ asset($reservation->bukti_path) }}" alt="" class="size-full object-cover opacity-70">
                                        </a>
                                    @else
                                        <span class="w-11 h-11 inline-flex shrink-0 items-center justify-center rounded-xl bg-[#EFECE6]" aria-hidden="true">
                                            <img src="{{ asset('images/design-system/image-square.svg') }}" alt="" class="w-5 h-5">
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-[#1C1917]">{{ $reservation->bukti_path ? basename($reservation->bukti_path) : 'Bukti bayar lama' }}</p>
                                        <p class="text-dashboard-label text-stone-500">{{ $proofMethod }} &middot; dikirim {{ $dateTime($reservation->bukti_uploaded_at, 'j M, H.i') ?? '—' }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 bg-[#FEE2E2] text-[#991B1B] px-3 py-1 rounded-full text-xs font-semibold">Ditolak</span>
                            </div>

                            @include('user.riwayat._upload-form', [
                                'submitLabel' => 'Kirim bukti baru',
                                'dropLabel' => 'Upload bukti bayar yang baru',
                                'metodeBayar' => null,
                            ])
                        </section>
                    @elseif ($status === Reservation::MENUNGGU_PEMBAYARAN && $canUploadProof)
                        <section aria-labelledby="bayar-dp" class="{{ $cardClass }}">
                            <h2 id="bayar-dp" class="{{ $cardTitleClass }}">Bayar DP</h2>

                            <nav aria-label="Metode bayar" class="mt-4 grid grid-cols-2 gap-2">
                                @foreach ($paymentTabs as $tabKey => $tabLabel)
                                    @php $isActiveTab = $paymentTab === $tabKey; @endphp
                                    <a
                                        href="{{ $detailUrl(['tab' => $tabKey]) }}"
                                        @if ($isActiveTab) aria-current="page" @endif
                                        @class([
                                            'flex items-center justify-start gap-3 rounded-xl border px-4 py-3 text-ui-label font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-yellow-700',
                                            'border-[1.5px] border-[#1C1917] bg-[#EFECE6] text-[#1C1917]' => $isActiveTab,
                                            'border-stone-200 bg-white text-[#1C1917] hover:border-stone-400' => ! $isActiveTab,
                                        ])
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            @if ($tabKey === 'qris')
                                                <rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><path d="M14 14h3v3h-3z" /><path d="M21 14v.01" /><path d="M21 21h-4v-4" />
                                            @else
                                                <path d="M3 10h18" /><path d="m12 3 9 5H3z" /><path d="M5 10v8" /><path d="M10 10v8" /><path d="M14 10v8" /><path d="M19 10v8" /><path d="M3 21h18" />
                                            @endif
                                        </svg>
                                        {{ $tabLabel }}
                                    </a>
                                @endforeach
                            </nav>

                            @if ($paymentTab === 'qris')
                                <div data-payment-tab="qris" class="mt-4 bg-[#EFECE6] rounded-2xl p-5 flex flex-col sm:flex-row items-center gap-5">
                                    <div class="w-36 h-36 shrink-0 rounded-2xl bg-white p-3 flex items-center justify-center">
                                        @if ($setting->qris_image)
                                            <img src="{{ asset($setting->qris_image) }}" alt="QRIS {{ $shopBranch }}" class="size-full object-contain">
                                        @else
                                            <span class="flex flex-col items-center gap-1.5 text-center text-stone-500">
                                                <svg class="size-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><path d="M14 14h3v3h-3z" /><path d="M21 14v.01" /><path d="M21 21h-4v-4" />
                                                </svg>
                                                <span class="text-[11px] leading-tight">QRIS belum diunggah admin</span>
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex flex-col items-center gap-1 text-center sm:items-start sm:text-left">
                                        <p class="text-sm text-stone-600">{{ $shopBranch }}</p>
                                        <p class="text-2xl font-bold text-[#1C1917]">{{ $rupiah($reservation->nominal_dp) }}</p>
                                        @if ($setting->qris_image)
                                            <a href="{{ asset($setting->qris_image) }}" download class="mt-3 inline-flex items-center gap-2 rounded-full bg-[#1C1917] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-bg-inverse-raised">
                                                Unduh QR
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12" /><path d="m7 11 5 5 5-5" /><path d="M4 20h16" /></svg>
                                            </a>
                                        @else
                                            <p class="mt-2 text-xs text-stone-500">Sementara pakai tab Transfer bank, ya.</p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div data-payment-tab="transfer" class="mt-4 bg-[#EFECE6] rounded-2xl p-5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Transfer ke</p>
                                            <p class="mt-1.5 text-lg font-bold text-[#1C1917]">{{ $bankAccount }}</p>
                                            @if ($bankHolder)
                                                <p class="text-sm text-stone-600">a.n. {{ $bankHolder }}</p>
                                            @endif
                                        </div>
                                        @if ($accountDigits !== '')
                                            <button type="button" onclick="navigator.clipboard.writeText('{{ $accountDigits }}').then(() => { this.textContent = 'Tersalin ✓' })" class="inline-flex shrink-0 items-center rounded-full bg-[#1C1917] px-5 py-2 text-sm font-semibold text-white transition hover:bg-bg-inverse-raised">Salin</button>
                                        @endif
                                    </div>
                                    <div class="mt-4 flex items-center justify-between gap-4 border-t border-stone-300 pt-4">
                                        <p class="text-sm text-stone-600">Nominal DP</p>
                                        <p class="text-2xl font-bold text-[#1C1917]">{{ $rupiah($reservation->nominal_dp) }}</p>
                                    </div>
                                </div>
                            @endif

                            @include('user.riwayat._upload-form', [
                                'submitLabel' => 'Kirim bukti',
                                'metodeBayar' => $paymentTab,
                            ])
                        </section>
                    @elseif ($status === Reservation::MENUNGGU_VERIFIKASI)
                        <section aria-labelledby="bukti-bayar" class="{{ $cardClass }}">
                            <h2 id="bukti-bayar" class="{{ $cardTitleClass }}">Bukti bayar</h2>

                            <div class="mt-4 {{ $fileCardClass }}">
                                <div class="flex min-w-0 items-center gap-3.5">
                                    @if ($reservation->bukti_path)
                                        <a href="{{ asset($reservation->bukti_path) }}" target="_blank" rel="noopener" class="w-11 h-11 shrink-0 overflow-hidden rounded-xl bg-[#EFECE6]" aria-label="Lihat bukti bayar ukuran penuh">
                                            <img src="{{ asset($reservation->bukti_path) }}" alt="" class="size-full object-cover transition hover:opacity-80">
                                        </a>
                                    @else
                                        <span class="w-11 h-11 inline-flex shrink-0 items-center justify-center rounded-xl bg-[#EFECE6]" aria-hidden="true">
                                            <img src="{{ asset('images/design-system/image-square.svg') }}" alt="" class="w-5 h-5">
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-[#1C1917]">{{ $reservation->bukti_path ? basename($reservation->bukti_path) : 'Bukti bayar DP' }}</p>
                                        <p class="text-dashboard-label text-stone-500">{{ $proofMethod }} &middot; dikirim {{ $dateTime($reservation->bukti_uploaded_at, 'j M, H.i') ?? '—' }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 bg-[#DBEAFE] text-[#1D4ED8] px-3 py-1 rounded-full text-xs font-semibold">Sedang dicek</span>
                            </div>

                            @if ($isReplacingProof)
                                <div class="mt-4 flex flex-col gap-3 border-t border-stone-200 pt-4">
                                    <p class="text-dashboard-body-strong font-semibold text-text-primary">Ganti bukti</p>
                                    @include('user.riwayat._upload-form', [
                                        'submitLabel' => 'Kirim bukti pengganti',
                                        'dropLabel' => 'Upload bukti bayar pengganti',
                                        'metodeBayar' => null,
                                        'cancelUrl' => $detailUrl(),
                                    ])
                                </div>
                            @else
                                <p class="text-xs text-stone-500 mt-4">Salah kirim? Kamu masih bisa ganti bukti selama belum dicek admin.</p>
                                <a href="{{ $detailUrl(['ganti_bukti' => 1]) }}" class="mt-3 inline-flex items-center gap-2 rounded-full border border-[#1C1917] bg-white px-4 py-2 text-sm font-semibold text-[#1C1917] transition hover:bg-[#EFECE6]">
                                    Ganti bukti
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4" /><path d="m7 9 5-5 5 5" /><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>
                                </a>
                            @endif
                        </section>
                    @elseif ($status === Reservation::SELESAI && $report)
                        @include('user.health-report._card', ['report' => $report, 'showActions' => true])
                    @endif

                    {{-- Detail reservasi --}}
                    <section aria-labelledby="detail-reservasi" class="{{ $cardClass }}">
                        <h2 id="detail-reservasi" class="{{ $cardTitleClass }}">Detail reservasi</h2>
                        <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($details as $detailLabel => $detailValue)
                                <div class="min-w-0">
                                    <dt class="text-dashboard-label text-stone-500">{{ $detailLabel }}</dt>
                                    <dd class="mt-0.5 text-dashboard-body font-bold text-[#1C1917]">{{ $detailValue }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    {{-- Skrining awal --}}
                    <section aria-labelledby="skrining-awal" class="{{ $cardClass }}">
                        <h2 id="skrining-awal" class="{{ $cardTitleClass }}">Skrining awal</h2>
                        <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($screening as $question)
                                <div class="min-w-0">
                                    <dt class="text-dashboard-label text-stone-500">{{ $question['label'] }}</dt>
                                    <dd class="mt-0.5 text-sm font-bold text-[#1C1917]">{{ $question['nilai'] ? 'Ya' : 'Tidak' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div class="bg-[#EFECE6] rounded-xl p-4 mt-4">
                            <p class="text-dashboard-label text-stone-500">Catatan pemilik</p>
                            <p class="mt-0.5 text-dashboard-body text-text-primary">{{ $reservation->catatan_pemilik ?: 'Tidak ada catatan.' }}</p>
                        </div>
                    </section>

                    @if ($status === Reservation::DIBATALKAN || $isPaymentExpired)
                        <a href="{{ route('grooming.create') }}" class="bg-[#E5A93C] text-[#1C1917] font-semibold rounded-full px-6 py-3 inline-flex items-center gap-2 w-fit transition hover:brightness-95">Buat reservasi baru <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4" /><path d="M8 3v4" /><path d="M3 10h18" /></svg></a>
                    @elseif ($status === Reservation::SELESAI)
                        <a href="{{ $bookAgainUrl }}" class="bg-[#E5A93C] text-[#1C1917] font-semibold rounded-full px-6 py-3 inline-flex items-center gap-2 w-fit transition hover:brightness-95">Pesan lagi untuk {{ $petName }} <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4" /><path d="M8 3v4" /><path d="M3 10h18" /></svg></a>
                    @endif
                </div>

                {{-- Kolom kanan --}}
                <aside class="flex flex-col gap-6 lg:col-span-1">
                    <section aria-labelledby="perjalanan-status" class="{{ $cardClass }}">
                        <h2 id="perjalanan-status" class="{{ $cardTitleClass }}">Perjalanan status</h2>
                        <ol class="mt-4 flex flex-col">
                            @foreach ($timeline as $step)
                                <li data-step-state="{{ $step['state'] }}" class="relative flex gap-3 pb-4 last:pb-0">
                                    @unless ($loop->last)
                                        <span class="absolute left-[5.5px] top-4 bottom-0 w-px bg-stone-300" aria-hidden="true"></span>
                                    @endunless
                                    <span @class([
                                        'relative z-10 mt-1 size-3 shrink-0 rounded-full',
                                        'bg-[#1C1917]' => $step['state'] === 'done',
                                        'bg-[#D97706]' => $step['state'] === 'current',
                                        'bg-[#DC2626]' => $step['state'] === 'failed',
                                        'border border-stone-400 bg-white' => $step['state'] === 'upcoming',
                                    ]) aria-hidden="true"></span>
                                    <div class="min-w-0">
                                        <p @class([
                                            'text-sm font-semibold',
                                            'text-[#1C1917]' => in_array($step['state'], ['done', 'current'], true),
                                            'text-stone-500' => $step['state'] === 'upcoming',
                                            'text-[#991B1B]' => $step['state'] === 'failed',
                                        ])>{{ $step['label'] }}</p>
                                        @if ($step['keterangan'])
                                            <p class="text-dashboard-label text-stone-500">{{ $step['keterangan'] }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>

                    <section aria-labelledby="pembayaran" class="{{ $cardClass }}">
                        <h2 id="pembayaran" class="{{ $cardTitleClass }}">Pembayaran</h2>
                        <dl class="mt-4 flex flex-col gap-3">
                            @foreach ($paymentRows as $paymentLabel => $paymentValue)
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-sm font-normal text-stone-600">{{ $paymentLabel }}</dt>
                                    <dd class="text-right text-sm font-bold text-[#1C1917]">{{ $paymentValue }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>

                    <section aria-labelledby="butuh-bantuan" class="{{ $cardClass }}">
                        <h2 id="butuh-bantuan" class="{{ $cardTitleClass }}">Butuh bantuan?</h2>
                        <p class="mt-1 text-dashboard-body text-stone-600">{{ $helpText }}</p>
                        <x-button variant="secondary" size="sm" class="mt-4 w-full" :href="$waUrl" target="_blank" rel="noopener">Hubungi via WhatsApp</x-button>
                    </section>
                </aside>
            </div>
        </main>
    </div>

    @if ($status === Reservation::SELESAI && $report)
        @include('admin.health-report._download-pdf')
    @endif
</body>
</html>
