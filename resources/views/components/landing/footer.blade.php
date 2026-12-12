@props([
    'setting' => null,
])

@php
    $shopName = $setting->shop_name ?? 'Hugo Petshop';
    $shopAddress = $setting->shop_address ?? 'Jl. Brigjen. Katamso Jl. Pasar Wage No.11, Kauman Lama, Purwokerto Lor, Kec. Purwokerto Tim., Kabupaten Banyumas, Jawa Tengah 53114';
    $shopPhone = $setting->shop_phone ?? '0812-8666-1860';

    $waDigits = preg_replace('/\D+/', '', $shopPhone);
    if (str_starts_with($waDigits, '0')) {
        $waDigits = '62' . substr($waDigits, 1);
    }
    $waUrl = 'https://wa.me/' . ($waDigits ?: '6281286661860');

    $reservasiUrl = auth()->check()
        ? (auth()->user()->role === 'admin' ? route('admin.galeri.index') : route('dashboard'))
        : route('login');

    $weekdayHours = ($setting->weekday_open ?? '09.00') . ' - ' . ($setting->weekday_close ?? '20.00') . ' WIB';
    $sundayHours = ($setting->sunday_open ?? '09.00') . ' - ' . ($setting->sunday_close ?? '17.00') . ' WIB';
    $lastGrooming = $setting->weekday_last_grooming ?? '18.00';

    $footerContacts = [
        [
            'label' => 'ALAMAT',
            'value' => $shopAddress,
            'href' => null,
        ],
        [
            'label' => 'WHATSAPP',
            'value' => $shopPhone,
            'href' => $waUrl,
        ],
        [
            'label' => 'INSTAGRAM',
            'value' => '@hugo.petshop',
            'href' => 'https://www.instagram.com/hugo.petshop/',
        ],
    ];

    $footerSocials = [
        [
            'label' => 'Instagram',
            'href' => 'https://www.instagram.com/hugo.petshop/',
        ],
        [
            'label' => 'GrabMart',
            'href' => 'https://r.grab.com/g/2-2-6-C7KFRXJWVUMCHA',
        ],
        [
            'label' => 'Shopee',
            'href' => 'https://shopee.co.id/hugo.petshop',
        ],
        [
            'label' => 'TikTok Shop',
            'href' => 'https://vt.tiktok.com/ZSGRLKtBK/?page=Mall',
        ],
    ];
@endphp

<footer class="relative left-1/2 right-1/2 -ml-[50vw] -mr-[50vw] w-screen overflow-hidden">
    <section aria-labelledby="final-cta-title" class="bg-bg-cta">
        <div class="mx-auto flex max-w-[1272px] flex-col justify-between gap-8 px-4 py-16 sm:px-6 md:flex-row md:items-center md:py-20 lg:px-10">
            <div>
                <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-accent">
                    DATANG &amp; RESERVASI
                </p>
                <h2
                    id="final-cta-title"
                    class="mt-3 font-display text-mobile-h1 font-extrabold leading-[1.08] tracking-tight text-text-accent md:text-desktop-h1"
                >
                    <span class="block">Kapan terakhir kali</span>
                    <span class="block">Anabul kamu pulang wangi?</span>
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                <x-button href="{{ $reservasiUrl }}" variant="footer-outline-primary" size="footer">
                    Cek Jadwal Kosong
                </x-button>
                <x-button
                    href="{{ $waUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    variant="footer-outline-whatsapp"
                    size="footer"
                >
                    Tanya Via WhatsApp
                </x-button>
            </div>
        </div>
    </section>

    <section aria-label="Informasi {{ $shopName }}" class="relative overflow-hidden bg-bg-inverse text-text-inverse">
        <span
            aria-hidden="true"
            class="pointer-events-none absolute bottom-0 right-0 select-none font-display text-[130px] font-extrabold leading-none text-text-inverse/[0.03] sm:text-[180px] md:text-[230px]"
        >
            Hugo.
        </span>

        <div class="relative z-10 mx-auto max-w-[1272px] px-4 pt-16 pb-10 sm:px-6 md:pt-20 lg:px-10">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-[1.05fr_1.1fr_1fr] lg:gap-12">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="grid size-[42px] shrink-0 place-items-center rounded-full bg-action-primary font-display text-desktop-h3 font-extrabold text-action-on-primary">
                            {{ mb_strtoupper(mb_substr($shopName, 0, 1)) }}
                        </span>
                        <span class="font-display text-desktop-h3 font-bold text-text-inverse">
                            {{ $shopName }}
                        </span>
                    </div>

                    <p class="mt-4 max-w-[320px] text-mobile-body-m leading-[1.6] text-text-inverse-secondary">
                        Pet shop dan grooming untuk anjing &amp; kucing di Purwokerto. Dirawat dengan tangan yang lembut, dipesan cukup dari rumah.
                    </p>

                    <div class="mt-6 flex flex-col gap-4">
                        @foreach ($footerContacts as $contact)
                            <div class="flex items-start gap-3">
                                <span class="grid size-[34px] shrink-0 place-items-center rounded-full border border-text-inverse/10 bg-bg-inverse-raised">
                                    <span aria-hidden="true" class="size-1.5 rounded-full bg-action-primary"></span>
                                </span>
                                <div class="min-w-0 pt-0.5">
                                    <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-inverse-secondary">
                                        {{ $contact['label'] }}
                                    </p>
                                    @if ($contact['href'])
                                        <a
                                            href="{{ $contact['href'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="mt-1 inline-block text-mobile-body-m leading-[1.6] text-text-inverse transition-colors hover:text-action-primary"
                                        >
                                            {{ $contact['value'] }}
                                        </a>
                                    @else
                                        <p class="mt-1 text-mobile-body-m leading-[1.6] text-text-inverse">
                                            {{ $contact['value'] }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="rounded-2xl border border-text-inverse/10 bg-bg-inverse-raised p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="font-display text-desktop-body-l font-bold text-text-inverse">
                                Jam Buka
                            </h3>
                            <span class="inline-flex items-center gap-1.5 rounded-pill bg-action-primary px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-action-on-primary">
                                <span aria-hidden="true">●</span>
                                BUKA HARI INI
                            </span>
                        </div>

                        <dl class="mt-4 divide-y divide-text-inverse/10 text-mobile-body-m">
                            <div class="flex items-center justify-between gap-4 py-3 first:pt-0">
                                <dt class="text-text-inverse-secondary">Senin - Sabtu</dt>
                                <dd class="font-semibold text-text-inverse">{{ $weekdayHours }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-3">
                                <dt class="text-text-inverse-secondary">Minggu</dt>
                                <dd class="font-semibold text-text-inverse">{{ $sundayHours }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-3 last:pb-0">
                                <dt class="text-action-primary">Grooming</dt>
                                <dd class="font-semibold text-action-primary">Reservasi terakhir {{ $lastGrooming }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="relative mt-4 h-[140px] overflow-hidden rounded-2xl border border-text-inverse/10 bg-bg-map">
                        <svg
                            viewBox="0 0 640 280"
                            preserveAspectRatio="xMidYMid slice"
                            aria-hidden="true"
                            class="absolute inset-0 size-full text-text-secondary/20"
                        >
                            <g fill="currentColor" opacity=".8">
                                <rect x="18" y="18" width="72" height="48" rx="8" />
                                <rect x="116" y="18" width="76" height="48" rx="8" />
                                <rect x="218" y="18" width="62" height="48" rx="8" />
                                <rect x="388" y="18" width="78" height="48" rx="8" />
                                <rect x="492" y="18" width="112" height="48" rx="8" />
                                <rect x="18" y="112" width="82" height="58" rx="8" />
                                <rect x="128" y="112" width="68" height="58" rx="8" />
                                <rect x="218" y="112" width="64" height="58" rx="8" />
                                <rect x="388" y="112" width="84" height="58" rx="8" />
                                <rect x="500" y="112" width="104" height="58" rx="8" />
                                <rect x="18" y="214" width="72" height="48" rx="8" />
                                <rect x="118" y="214" width="88" height="48" rx="8" />
                                <rect x="226" y="214" width="56" height="48" rx="8" />
                                <rect x="388" y="214" width="78" height="48" rx="8" />
                                <rect x="492" y="214" width="112" height="48" rx="8" />
                            </g>
                            <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="14">
                                <path d="M0 88h640M0 190h640M310 0v280M360 0v280" />
                                <path d="M548 0v280" stroke-width="8" />
                            </g>
                            <path d="M324 0v280" fill="none" stroke="currentColor" stroke-dasharray="10 14" stroke-width="2" />
                        </svg>

                        <div class="absolute left-1/2 top-5 flex -translate-x-1/2 flex-col items-center">
                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-pill bg-action-primary px-3 py-1 text-ui-caption font-bold text-action-on-primary shadow-xs">
                                <span aria-hidden="true">🐾</span>
                                {{ $shopName }}
                            </span>
                            <span aria-hidden="true" class="mt-1 size-2.5 rounded-full bg-accent-orange-500 ring-4 ring-bg-page/70"></span>
                        </div>

                        <a
                            href="https://maps.google.com/?q={{ urlencode($shopAddress) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="absolute bottom-3 left-3 rounded-pill border border-border-strong bg-bg-page px-3.5 py-1.5 text-ui-caption font-bold text-text-primary transition hover:brightness-95"
                        >
                            Lihat di Google Maps ↗
                        </a>
                    </div>
                </div>

                <div>
                    <h3 class="font-display text-desktop-body-l font-bold text-text-inverse">
                        Terhubung dengan Hugo
                    </h3>

                    <div class="mt-4 flex flex-wrap gap-2.5">
                        @foreach ($footerSocials as $social)
                            @if ($social['href'])
                                <a
                                    href="{{ $social['href'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-2 rounded-pill border border-text-inverse/15 bg-bg-inverse-raised px-4 py-2 text-ui-label font-semibold text-text-inverse transition hover:border-action-primary"
                                >
                                    <span aria-hidden="true" class="size-1.5 rounded-full bg-action-primary"></span>
                                    {{ $social['label'] }}
                                </a>
                            @else
                                <span class="inline-flex items-center gap-2 rounded-pill border border-text-inverse/15 bg-bg-inverse-raised px-4 py-2 text-ui-label font-semibold text-text-inverse">
                                    <span aria-hidden="true" class="size-1.5 rounded-full bg-action-primary"></span>
                                    {{ $social['label'] }}
                                </span>
                            @endif
                        @endforeach

                        <a
                            href="{{ $waUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-pill bg-action-primary px-4 py-2 text-ui-label font-bold text-action-on-primary transition hover:brightness-95"
                        >
                            <span aria-hidden="true" class="size-1.5 rounded-full bg-bg-inverse"></span>
                            WhatsApp
                        </a>
                    </div>

                    <div class="mt-6 flex items-center gap-2.5">
                        <x-button href="{{ $reservasiUrl }}" variant="footer-primary" size="footer-lg">
                            Reservasi Sekarang
                        </x-button>
                        <x-button
                            href="{{ $reservasiUrl }}"
                            variant="footer-icon"
                            size="icon"
                            aria-label="Buat reservasi"
                            class="!gap-0 !p-0"
                        >
                            <img
                                src="{{ asset('images/design-system/button-tab-calendar.svg') }}"
                                alt=""
                                class="size-5 shrink-0"
                                loading="lazy"
                            >
                        </x-button>
                    </div>

                    <nav class="mt-7" aria-label="Footer navigation">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-text-inverse-secondary">
                            MENU
                        </p>
                        <div class="mt-2.5 flex flex-wrap gap-5 text-mobile-body-m text-text-inverse">
                            <a href="#cerita-hugo" class="transition-colors hover:text-action-primary">Tentang</a>
                            <a href="#layanan" class="transition-colors hover:text-action-primary">Layanan</a>
                            <a href="#fasilitas" class="transition-colors hover:text-action-primary">Fasilitas</a>
                            <a href="#faq" class="transition-colors hover:text-action-primary">FAQ</a>
                        </div>
                    </nav>
                </div>
            </div>

            <div class="mt-14 flex flex-wrap items-center gap-4 border-t border-text-inverse/10 pt-6 text-ui-caption text-text-inverse-secondary">
                <p>© 2026 {{ $shopName }} Purwokerto. Dirawat dengan sepenuh hati.</p>
            </div>
        </div>
    </section>
</footer>