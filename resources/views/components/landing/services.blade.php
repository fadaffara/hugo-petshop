@props(['services' => null, 'setting' => null])

@php
    $waUrl = $setting?->whatsappUrl() ?? 'https://wa.me/6281286661860';

    $activeServices = $services !== null
        ? collect($services)->where('is_active', true)->values()
        : (\Illuminate\Support\Facades\Schema::hasTable('services')
            ? \App\Models\Service::query()->where('is_active', true)->orderBy('id')->get()
            : collect());

    $groomingServices = $activeServices->where('category', 'grooming')->values();
    $hotelServices = $activeServices->where('category', 'pet-hotel')->values();

    $groomingMinPrice = $groomingServices->min('price') ?? 0;
    $groomingMinDp = $groomingServices->min('dp_amount') ?? 0;

    $groomingTargets = $groomingServices
        ->pluck('target_pet')
        ->filter()
        ->map(fn ($pet) => ucfirst(strtolower(trim($pet))))
        ->unique()
        ->values();

    $groomingIncluded = $groomingServices
        ->pluck('features')
        ->flatten()
        ->filter()
        ->unique()
        ->values();

    if ($groomingIncluded->isEmpty()) {
        $groomingIncluded = collect([
            'Mandi & keringkan',
            'Potong kuku',
            'Bersihkan telinga',
            'Sisir bulu & parfum',
        ]);
    }

    $groomingNotes = [
        'Kondisi anabul diperiksa (skrining) terlebih dahulu sebelum sesi grooming dimulai.',
        'Jika ditemukan kutu, jamur, atau kondisi khusus, tim akan menginformasikan penanganan sebelum tindakan.',
    ];

    $primaryHotel = $hotelServices->first();
    $hotelMinPrice = 0;
    if ($primaryHotel) {
        $rates = array_filter([
            $primaryHotel->price_cat,
            $primaryHotel->price_dog_small,
            $primaryHotel->price_dog_medium,
            $primaryHotel->price_dog_large,
            $primaryHotel->price,
        ], fn ($v) => $v !== null && (int) $v > 0);
        $hotelMinPrice = ! empty($rates) ? min($rates) : 0;
    }

    $hotelPrices = [];
    if ($primaryHotel) {
        $dogItems = [];
        if ((int) $primaryHotel->price_dog_small > 0) {
            $dogItems[] = [
                'name' => 'Small',
                'detail' => 'di bawah 4 kg',
                'amount' => number_format((int) $primaryHotel->price_dog_small, 0, ',', '.'),
            ];
        }
        if ((int) $primaryHotel->price_dog_medium > 0) {
            $dogItems[] = [
                'name' => 'Medium',
                'detail' => '4 – 10 kg',
                'amount' => number_format((int) $primaryHotel->price_dog_medium, 0, ',', '.'),
            ];
        }
        if ((int) $primaryHotel->price_dog_large > 0) {
            $dogItems[] = [
                'name' => 'Large',
                'detail' => 'di atas 10 kg',
                'amount' => number_format((int) $primaryHotel->price_dog_large, 0, ',', '.'),
            ];
        }
        if (! empty($dogItems)) {
            $hotelPrices[] = ['group' => 'Anjing'];
            foreach ($dogItems as $di) {
                $hotelPrices[] = $di;
            }
        }

        if ((int) $primaryHotel->price_cat > 0) {
            $hotelPrices[] = ['group' => 'Kucing'];
            $hotelPrices[] = [
                'name' => 'Semua ukuran',
                'detail' => null,
                'amount' => number_format((int) $primaryHotel->price_cat, 0, ',', '.'),
            ];
        }

        if (empty($hotelPrices) && (int) $primaryHotel->price > 0) {
            $hotelPrices[] = [
                'name' => $primaryHotel->name,
                'detail' => $primaryHotel->duration_note ?: 'per hari',
                'amount' => number_format((int) $primaryHotel->price, 0, ',', '.'),
            ];
        }

        foreach ($hotelServices->slice(1) as $extraHotel) {
            $hotelPrices[] = ['group' => $extraHotel->name];
            $hotelPrices[] = [
                'name' => $extraHotel->target_pet ? ucfirst($extraHotel->target_pet) : 'Tarif Harian',
                'detail' => $extraHotel->duration_note ?: 'per hari',
                'amount' => number_format((int) $extraHotel->price, 0, ',', '.'),
            ];
        }
    }

    $hotelIncluded = ($primaryHotel && ! empty($primaryHotel->features))
        ? collect($primaryHotel->features)
        : collect([
            'Tempat makan & minum',
            'Air minum',
            'Update video 1× sehari',
            'Waktu bermain di luar kandang pagi & sore',
            'Pasir kucing',
        ]);

    $hotelRequirements = [
        'Sudah divaksin dalam 1 tahun terakhir',
        'Tidak ada kutu atau caplak. Kalau ada, wajib bersedia diberi obat kutu.',
        'Dalam kondisi sehat',
    ];

    $reservasiUrl = auth()->check()
        ? (auth()->user()->role === 'admin' ? route('admin.paket.index') : route('dashboard'))
        : route('login');

    $sectionNumber = 1;
@endphp

<section
    id="layanan"
    aria-labelledby="services-title"
    class="mx-auto flex w-full max-w-[1272px] flex-col gap-5 py-16 md:py-20"
>
    <header class="flex w-full flex-col items-start justify-between gap-5 md:flex-row md:items-end md:gap-8">
        <div class="flex max-w-[396px] flex-col gap-2">
            <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-primary">
                LAYANAN HUGO
            </p>
            <h2 id="services-title" class="font-display text-mobile-h2 font-bold leading-[1.1] tracking-tight text-text-primary md:text-desktop-h2">
                Perawatan yang pas untuk setiap anabul.
            </h2>
        </div>
        <p class="max-w-[370px] text-mobile-body-l leading-[1.6] text-text-secondary md:text-desktop-body-l">
            Buat akun, pilih layanan, cek jadwal yang masih kosong, lalu kirim reservasi.
        </p>
    </header>

    <div class="w-full divide-y divide-border-strong border-y border-border-strong">
        @if ($groomingServices->isEmpty() && $hotelServices->isEmpty())
            <div class="py-10 text-center">
                <p class="text-mobile-body-l font-medium text-text-secondary md:text-desktop-body-l">
                    Saat ini belum ada paket layanan yang aktif.
                </p>
            </div>
        @endif

        @if ($groomingServices->isNotEmpty())
            <article data-service-accordion class="w-full py-6 md:py-8">
                <div class="mt-5 flex flex-col gap-4 md:mt-0 md:grid md:grid-cols-[minmax(0,0.8fr)_minmax(0,1.15fr)_auto] md:items-center md:gap-8">
                    <div class="flex items-baseline gap-2">
                        <span class="text-desktop-body-m text-text-primary">{{ str_pad((string) $sectionNumber++, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 id="service-grooming-title" class="font-display text-mobile-h1 font-extrabold leading-[1.05] tracking-tight text-text-primary md:text-desktop-h1">
                            Grooming
                        </h3>
                    </div>

                    <div class="flex flex-col gap-4">
                        <p class="text-mobile-body-m leading-[1.6] text-text-secondary md:text-desktop-body-l">
                            Mandi, bersih-bersih, dan rapi lagi, ditangani pelan-pelan supaya anabul tetap nyaman.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @forelse ($groomingTargets as $target)
                                <x-button variant="ghost" size="sm">{{ $target }}</x-button>
                            @empty
                                <x-button variant="ghost" size="sm">Anjing</x-button>
                                <x-button variant="ghost" size="sm">Kucing</x-button>
                            @endforelse
                            <x-button variant="ghost" size="sm">Skrining sebelum grooming</x-button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 md:justify-end md:gap-6">
                        <div class="flex flex-col items-end text-right">
                            <span class="text-mobile-body-m text-text-secondary md:text-desktop-body-m">Mulai dari</span>
                            <span class="font-display text-mobile-h2 font-bold leading-[1.1] tracking-tight text-text-primary md:text-desktop-h2">
                                {{ number_format($groomingMinPrice, 0, ',', '.') }}
                            </span>
                        </div>
                        <x-button
                            variant="secondary"
                            aria-label="Buka detail Grooming"
                            aria-expanded="false"
                            aria-controls="service-grooming-panel"
                            data-service-toggle
                            data-service-name="Grooming"
                            class="!size-[62px] !gap-0 !rounded-full !p-0"
                        >
                            <x-slot:icon>
                                <img
                                    src="{{ asset('images/landing/services-plus.svg') }}"
                                    alt=""
                                    width="62"
                                    height="62"
                                    data-service-icon-open
                                >
                                <img
                                    src="{{ asset('images/landing/services-minus.svg') }}"
                                    alt=""
                                    width="62"
                                    height="62"
                                    data-service-icon-close
                                    hidden
                                >
                            </x-slot:icon>
                        </x-button>
                    </div>
                </div>

                <div
                    id="service-grooming-panel"
                    data-service-panel
                    aria-labelledby="service-grooming-title"
                    role="region"
                    class="mt-6 rounded-lg bg-bg-surface p-5 sm:p-8"
                    hidden
                >
                    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3 lg:gap-12">
                        <div class="flex flex-col gap-4">
                            <h4 class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                DAFTAR HARGA
                            </h4>
                            @foreach ($groomingServices as $serviceItem)
                                @php
                                    $itemDetail = collect([
                                        $serviceItem->target_pet ? ucfirst($serviceItem->target_pet) : null,
                                        $serviceItem->duration_note,
                                    ])->filter()->implode(' · ');
                                @endphp
                                <div class="flex items-center justify-between gap-4 border-b border-border-default py-3">
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <p class="text-mobile-body-m leading-[1.6] text-text-primary md:text-desktop-body-m">
                                            {{ $serviceItem->name }}
                                        </p>
                                        @if ($itemDetail !== '')
                                            <p class="text-ui-caption font-medium text-text-tertiary">
                                                {{ $itemDetail }}
                                            </p>
                                        @endif
                                    </div>
                                    <p class="shrink-0 font-display text-desktop-h3 font-bold leading-[1.2] tracking-tight text-text-primary">
                                        {{ number_format((int) $serviceItem->price, 0, ',', '.') }}
                                    </p>
                                </div>
                            @endforeach
                            <p class="text-ui-caption font-medium text-text-tertiary">
                                Harga sama untuk semua ukuran.
                            </p>
                        </div>

                        <div class="flex flex-col gap-4">
                            <h4 class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                SUDAH TERMASUK
                            </h4>
                            @foreach ($groomingIncluded as $item)
                                <div class="flex items-start gap-3">
                                    <img
                                        src="{{ asset('images/landing/services-check.svg') }}"
                                        alt=""
                                        width="20"
                                        height="20"
                                        class="shrink-0"
                                    >
                                    <p class="text-mobile-body-m leading-[1.6] text-text-primary md:text-desktop-body-m">
                                        {{ $item }}
                                    </p>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-col gap-4">
                            <h4 class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                CATATAN
                            </h4>
                            @foreach ($groomingNotes as $item)
                                <div class="flex items-start gap-3">
                                    <img
                                        src="{{ asset('images/landing/services-info.svg') }}"
                                        alt=""
                                        width="20"
                                        height="20"
                                        class="shrink-0"
                                    >
                                    <p class="text-mobile-body-m leading-[1.6] text-text-primary md:text-desktop-body-m">
                                        {{ $item }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-8 flex flex-col gap-4 border-t border-border-default pt-6 lg:flex-row lg:items-center">
                        <p class="flex-1 text-mobile-body-m leading-[1.6] text-text-secondary md:text-desktop-body-m">
                            DP Rp {{ number_format((int) $groomingMinDp, 0, ',', '.') }} untuk mengunci jadwal. Sisanya dibayar di tempat.
                        </p>
                        <div class="flex flex-wrap gap-3 lg:justify-end">
                            <x-button href="{{ $reservasiUrl }}" variant="secondary" size="md">Lihat jadwal kosong</x-button>
                            <x-button href="{{ $reservasiUrl }}" variant="primary" size="md">Reservasi grooming</x-button>
                        </div>
                    </div>
                </div>
            </article>
        @endif

        @if ($hotelServices->isNotEmpty())
            <article data-service-accordion class="w-full py-6 md:py-8">
                <div class="mt-5 flex flex-col gap-4 md:mt-0 md:grid md:grid-cols-[minmax(0,0.8fr)_minmax(0,1.15fr)_auto] md:items-center md:gap-8">
                    <div class="flex items-baseline gap-2">
                        <span class="text-desktop-body-m text-text-primary">{{ str_pad((string) $sectionNumber++, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 id="service-hotel-title" class="font-display text-mobile-h1 font-extrabold leading-[1.05] tracking-tight text-text-primary md:text-desktop-h1">
                            {{ $primaryHotel->name }}
                        </h3>
                    </div>

                    <div class="flex flex-col gap-4">
                        <p class="text-mobile-body-m leading-[1.6] text-text-secondary md:text-desktop-body-l">
                            Titip anabul saat kamu bepergian. Ada waktu main pagi &amp; sore.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <x-button variant="ghost" size="sm">Anjing</x-button>
                            <x-button variant="ghost" size="sm">Kucing</x-button>
                            <x-button variant="ghost" size="sm">Harian</x-button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 md:justify-end md:gap-6">
                        <div class="flex flex-col items-end text-right">
                            <span class="text-mobile-body-m text-text-secondary md:text-desktop-body-m">Mulai dari</span>
                            <span class="flex items-baseline font-display text-mobile-h2 font-bold leading-[1.1] tracking-tight text-text-primary md:text-desktop-h2">
                                {{ number_format((int) $hotelMinPrice, 0, ',', '.') }}/
                                <span class="font-sans text-ui-label font-regular tracking-normal">hari</span>
                            </span>
                        </div>
                        <x-button
                            variant="secondary"
                            aria-label="Buka detail {{ $primaryHotel->name }}"
                            aria-expanded="false"
                            aria-controls="service-hotel-panel"
                            data-service-toggle
                            data-service-name="{{ $primaryHotel->name }}"
                            class="!size-[62px] !gap-0 !rounded-full !p-0"
                        >
                            <x-slot:icon>
                                <img
                                    src="{{ asset('images/landing/services-plus.svg') }}"
                                    alt=""
                                    width="62"
                                    height="62"
                                    data-service-icon-open
                                >
                                <img
                                    src="{{ asset('images/landing/services-minus.svg') }}"
                                    alt=""
                                    width="62"
                                    height="62"
                                    data-service-icon-close
                                    hidden
                                >
                            </x-slot:icon>
                        </x-button>
                    </div>
                </div>

                <div
                    id="service-hotel-panel"
                    data-service-panel
                    aria-labelledby="service-hotel-title"
                    role="region"
                    class="mt-6 rounded-lg bg-bg-surface p-5 sm:p-8"
                    hidden
                >
                    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3 lg:gap-12">
                        <div class="flex flex-col gap-4">
                            <h4 class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                HARGA PER HARI
                            </h4>
                            @foreach ($hotelPrices as $price)
                                @if (isset($price['group']))
                                    <p class="text-mobile-body-m leading-[1.6] text-text-tertiary md:text-desktop-body-m">
                                        {{ $price['group'] }}
                                    </p>
                                @else
                                    <div class="flex items-center justify-between gap-4 border-b border-border-default py-3">
                                        <div class="flex min-w-0 flex-col gap-1">
                                            <p class="text-mobile-body-m leading-[1.6] text-text-primary md:text-desktop-body-m">
                                                {{ $price['name'] }}
                                            </p>
                                            @if ($price['detail'])
                                                <p class="text-ui-caption font-medium text-text-tertiary">
                                                    {{ $price['detail'] }}
                                                </p>
                                            @endif
                                        </div>
                                        <p class="shrink-0 font-display text-desktop-h3 font-bold leading-[1.2] tracking-tight text-text-primary">
                                            {{ $price['amount'] }}
                                        </p>
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        <div class="flex flex-col gap-4">
                            <h4 class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                SUDAH TERMASUK
                            </h4>
                            @foreach ($hotelIncluded as $item)
                                <div class="flex items-start gap-3">
                                    <img
                                        src="{{ asset('images/landing/services-check.svg') }}"
                                        alt=""
                                        width="20"
                                        height="20"
                                        class="shrink-0"
                                    >
                                    <p class="text-mobile-body-m leading-[1.6] text-text-primary md:text-desktop-body-m">
                                        {{ $item }}
                                    </p>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-col gap-4">
                            <h4 class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-tertiary">
                                SYARAT PENITIPAN
                            </h4>
                            @foreach ($hotelRequirements as $item)
                                <div class="flex items-start gap-3">
                                    <img
                                        src="{{ asset('images/landing/services-info.svg') }}"
                                        alt=""
                                        width="20"
                                        height="20"
                                        class="shrink-0"
                                    >
                                    <p class="text-mobile-body-m leading-[1.6] text-text-primary md:text-desktop-body-m">
                                        {{ $item }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-8 flex flex-col gap-4 border-t border-border-default pt-6 lg:flex-row lg:items-center">
                        <p class="flex-1 text-mobile-body-m leading-[1.6] text-text-secondary md:text-desktop-body-m">
                            DP Rp {{ number_format((int) $primaryHotel->dp_amount, 0, ',', '.') }} untuk mengunci kandang. Sisanya dibayar saat penjemputan.
                        </p>
                        <div class="flex flex-wrap gap-3 lg:justify-end">
                            <x-button href="{{ $reservasiUrl }}" variant="secondary" size="md">Cek kandang kosong</x-button>
                            <x-button href="{{ $reservasiUrl }}" variant="primary" size="md">Reservasi {{ $primaryHotel->name }}</x-button>
                        </div>
                    </div>
                </div>
            </article>
        @endif
    </div>

    <div class="flex w-full flex-col gap-5">
        <div class="flex flex-col items-start gap-5 rounded-pill border border-dashed border-border-strong bg-transparent p-4 sm:p-6 lg:flex-row lg:items-center lg:justify-between lg:px-7">
            <div class="flex min-w-0 items-center gap-4">
                <span class="grid size-[72px] shrink-0 place-items-center overflow-hidden rounded-full border border-border-default bg-bg-subtle">
                    @if (file_exists(public_path('images/landing/services-marketplace.png')))
                        <img
                            src="{{ asset('images/landing/services-marketplace.png') }}"
                            alt=""
                            width="72"
                            height="72"
                            class="size-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >
                    @else
                        <span class="text-ui-label font-bold text-text-secondary">HUGO</span>
                    @endif
                </span>
                <div class="flex min-w-0 flex-col">
                    <h3 class="text-mobile-body-l font-semibold leading-[1.6] text-text-primary md:text-desktop-body-m">
                        Pakan dan Perlengkapan Hewan
                    </h3>
                    <p class="text-mobile-body-m leading-[1.6] text-text-secondary md:text-desktop-body-m">
                        Belanja kebutuhan harian anabul, gratis ongkir untuk area Purwokerto.
                    </p>
                </div>
            </div>

            <div class="flex w-full flex-wrap gap-2 sm:gap-3 lg:w-auto">
                <x-button
                    href="https://shopee.co.id/hugo.petshop"
                    target="_blank"
                    rel="noopener noreferrer"
                    variant="marketplace-shopee"
                    size="sm"
                >
                    Shopee
                    <x-slot:icon>
                        <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" class="size-4">
                            <path d="M4 12 12 4M5 4h7v7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-button>
                <x-button
                    href="https://vt.tiktok.com/ZSGRLKtBK/?page=Mall"
                    target="_blank"
                    rel="noopener noreferrer"
                    variant="marketplace-tiktok"
                    size="sm"
                >
                    TikTok Shop
                    <x-slot:icon>
                        <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" class="size-4">
                            <path d="M4 12 12 4M5 4h7v7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-button>
                <x-button
                    href="{{ $waUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    variant="marketplace-whatsapp"
                    size="sm"
                >
                    WhatsApp
                    <x-slot:icon>
                        <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" class="size-4">
                            <path d="M4 12 12 4M5 4h7v7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-button>
            </div>
        </div>

        <p class="text-center text-ui-label font-semibold leading-[1.3] text-text-secondary">
            Masih bingung pilih layanan? Konsultasi kebutuhan hewan peliharaan via
            <a
                href="{{ $waUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="text-text-accent underline underline-offset-2"
            >
                WhatsApp
            </a>
        </p>
    </div>
</section>