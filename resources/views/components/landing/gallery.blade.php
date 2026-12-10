@props(['galleries' => null])

@php
    $galleryCategories = [
        'grooming' => [
            'label' => 'Grooming',
            'number' => '01',
            'kicker' => '01 · GROOMING',
            'heading' => 'Ruang grooming yang bersih, aman, dan nyaman.',
            'description' => 'Setiap area dirancang supaya anabul tenang dan tim kami bisa bekerja sesuai SOP dari awal sampai akhir layanan.',
            'highlights' => [
                'Ruang steril & sterilizer room',
                'Pengerjaan efisien dan sesuai dengan riwayat anabul',
                'Booking cepat, tanpa ribet, cukup pilih tanggal dan bayar!',
            ],
        ],
        'pet-hotel' => [
            'label' => 'Pet Hotel',
            'number' => '02',
            'kicker' => '02 · PET HOTEL',
            'heading' => 'Ruang penitipan yang aman, nyaman, dan terasa seperti di rumah.',
            'description' => 'Area istirahat yang bersih dan terpantau, dengan ruang bermain agar anabul tetap aktif selama dititipkan.',
            'highlights' => [
                'Kandang bersih dengan area istirahat yang nyaman',
                'Update video harian dan waktu bermain terjadwal',
                'Area anjing dan kucing ditata terpisah',
            ],
        ],
        'toko' => [
            'label' => 'Toko',
            'number' => '03',
            'kicker' => '03 · TOKO',
            'heading' => 'Pilih kebutuhan harian anabul dengan lebih mudah.',
            'description' => 'Temukan pakan, camilan, dan perlengkapan pilihan dari tim Hugo untuk menemani keseharian hewan kesayangan.',
            'highlights' => [
                'Pakan dan perlengkapan pilihan untuk anjing & kucing',
                'Konsultasikan kebutuhan langsung dengan tim kami',
                'Gratis ongkir untuk area Purwokerto',
            ],
        ],
    ];

    $defaultGalleries = [
        [
            'category' => 'grooming',
            'image' => 'images/landing/gallery-cover.png',
            'thumbnail' => 'images/landing/gallery-cover.png',
            'alt' => 'Anjing kecil saat menjalani perawatan grooming',
        ],
        [
            'category' => 'grooming',
            'image' => 'images/landing/gallery-grooming-2.png',
            'thumbnail' => 'images/landing/gallery-grooming-2.png',
            'alt' => 'Anjing menjalani perawatan di area grooming',
        ],
        [
            'category' => 'grooming',
            'image' => 'images/landing/gallery-grooming-3.png',
            'thumbnail' => 'images/landing/gallery-grooming-3.png',
            'alt' => 'Kucing di area grooming Hugo Petshop',
        ],
        [
            'category' => 'pet-hotel',
            'image' => 'images/landing/gallery-pet-hotel-1.png',
            'thumbnail' => 'images/landing/gallery-pet-hotel-1.png',
            'alt' => 'Anjing beristirahat di fasilitas Pet Hotel',
        ],
        [
            'category' => 'pet-hotel',
            'image' => 'images/landing/gallery-pet-hotel-2.png',
            'thumbnail' => 'images/landing/gallery-pet-hotel-2.png',
            'alt' => 'Kucing beristirahat di fasilitas Pet Hotel',
        ],
        [
            'category' => 'toko',
            'image' => 'images/landing/gallery-toko-1.png',
            'thumbnail' => 'images/landing/gallery-toko-1.png',
            'alt' => 'Tampak depan toko Hugo Petshop',
        ],
        [
            'category' => 'toko',
            'image' => 'images/landing/gallery-toko-2.png',
            'thumbnail' => 'images/landing/gallery-toko-2.png',
            'alt' => 'Rak pakan dan perlengkapan hewan di Hugo Petshop',
        ],
    ];

    $galleryRecords = collect($galleries ?? $defaultGalleries)->map(function ($gallery) use ($galleryCategories) {
        $category = data_get($gallery, 'category');
        $image = data_get($gallery, 'image');

        if (! is_string($category) || ! array_key_exists($category, $galleryCategories)) {
            throw new InvalidArgumentException('Each gallery photo must use a supported category slug.');
        }

        if (! is_string($image) || trim($image) === '') {
            throw new InvalidArgumentException('Each gallery photo must provide an image path.');
        }

        $thumbnail = data_get($gallery, 'thumbnail');
        $alt = data_get($gallery, 'alt');

        return [
            'category' => $category,
            'image' => ltrim($image, '/'),
            'thumbnail' => is_string($thumbnail) && trim($thumbnail) !== '' ? ltrim($thumbnail, '/') : ltrim($image, '/'),
            'alt' => is_string($alt) && trim($alt) !== '' ? $alt : $galleryCategories[$category]['label'].' facility photo',
        ];
    });

    $galleryCounts = $galleryRecords->countBy('category');
    $galleryItems = collect();

    foreach ($galleryCategories as $category => $details) {
        $categoryPhotos = $galleryRecords->where('category', $category)->values();

        foreach ($categoryPhotos as $position => $photo) {
            $photo['categoryPosition'] = $position + 1;
            $photo['categoryTotal'] = $categoryPhotos->count();
            $photo['index'] = $galleryItems->count();
            $galleryItems->push($photo);
        }
    }

    $galleryTotal = $galleryItems->count();
    $initialPhoto = $galleryItems->first();
    $initialCategory = $initialPhoto['category'] ?? 'grooming';
    $initialCategoryDetails = $galleryCategories[$initialCategory];
    $initialCategoryCount = $galleryCounts->get($initialCategory, 0);
    $coverPath = 'images/landing/gallery-cover.png';
    $initialImagePath = $galleries === null ? $coverPath : ($initialPhoto['image'] ?? null);
    $initialImageExists = is_string($initialImagePath) && file_exists(public_path($initialImagePath));
    $initialImageAlt = $galleries === null
        ? 'A dog relaxing with its caregiver in the grooming area'
        : ($initialPhoto['alt'] ?? '');
@endphp

<section
    id="fasilitas"
    data-gallery
    aria-labelledby="gallery-title"
    class="mx-auto flex w-full max-w-[1040px] scroll-mt-24 flex-col gap-5 py-16 md:scroll-mt-24 md:py-5"
>
    <div
        data-gallery-showcase
        class="relative h-[min(560px,58vw)] min-h-[320px] w-full overflow-hidden rounded-[32px] border-2 border-border-strong bg-bg-muted sm:min-h-[380px] md:min-h-[420px]"
    >
        <img
            data-gallery-main
            @if ($initialImageExists)
                src="{{ asset($initialImagePath) }}"
            @endif
            alt="{{ $initialImageAlt }}"
            class="absolute inset-0 size-full object-cover"
            @if (! $initialImageExists)
                hidden
            @endif
        >
        <div
            data-gallery-main-fallback
            class="absolute inset-0 grid place-items-center bg-bg-muted px-6 text-center"
            @if ($initialImageExists)
                hidden
            @endif
        >
            <span class="rounded-pill border border-border-strong bg-bg-page px-5 py-3 text-ui-label font-semibold text-text-secondary">
                Foto fasilitas Hugo Petshop
            </span>
        </div>

        <div class="absolute inset-x-4 top-4 flex items-start justify-between gap-3 sm:inset-x-7 sm:top-7">
            <span id="gallery-title" class="rounded-pill border border-border-strong bg-bg-page px-4 py-3 text-ui-label font-semibold text-text-primary">
                Fasilitas Hugo
            </span>
            <span
                data-gallery-counter
                aria-live="polite"
                class="rounded-pill border border-border-strong bg-action-primary px-4 py-3 text-ui-label font-semibold text-action-on-primary"
            >
                {{ $initialCategoryDetails['label'] }} {{ $initialPhoto['categoryPosition'] ?? 0 }}/{{ $initialCategoryCount }}
            </span>
        </div>

        <button
            type="button"
            data-gallery-previous
            aria-label="Foto sebelumnya"
            @if ($galleryItems->isEmpty())
                disabled
            @endif
            class="absolute left-3 top-1/2 grid size-[52px] -translate-y-1/2 place-items-center rounded-full border border-border-strong bg-bg-page transition-colors hover:bg-bg-muted disabled:cursor-not-allowed disabled:opacity-50 sm:left-7"
        >
            <img src="{{ asset('images/landing/gallery-arrow-left.svg') }}" alt="" class="shrink-0">
        </button>
        <button
            type="button"
            data-gallery-next
            aria-label="Foto berikutnya"
            @if ($galleryItems->isEmpty())
                disabled
            @endif
            class="absolute right-3 top-1/2 grid size-[52px] -translate-y-1/2 place-items-center rounded-full border border-border-strong bg-bg-page transition-colors hover:bg-bg-muted disabled:cursor-not-allowed disabled:opacity-50 sm:right-7"
        >
            <img src="{{ asset('images/landing/gallery-arrow-right.svg') }}" alt="" class="shrink-0">
        </button>

        <span
            data-gallery-category-title
            class="absolute bottom-5 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-pill border-[5px] border-border-strong bg-action-primary px-6 py-2 font-display text-mobile-h2 font-extrabold leading-[1.05] tracking-tight text-text-primary sm:bottom-7 sm:px-8 md:bottom-8 md:text-desktop-h1"
        >
            {{ $initialCategoryDetails['label'] }}
        </span>
    </div>

    <div class="flex w-full flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2 sm:gap-3" role="group" aria-label="Filter foto berdasarkan kategori">
            @foreach ($galleryCategories as $category => $details)
                @php($categoryCount = $galleryCounts->get($category, 0))
                @php($isActiveCategory = $initialCategory === $category)
                <button
                    type="button"
                    data-gallery-category-filter="{{ $category }}"
                    aria-pressed="{{ $isActiveCategory ? 'true' : 'false' }}"
                    @if ($categoryCount === 0)
                        disabled
                    @endif
                    class="inline-flex h-12 items-center justify-center gap-2 rounded-pill border px-5 text-ui-button font-semibold leading-none transition-colors disabled:cursor-not-allowed disabled:opacity-50 {{ $isActiveCategory ? 'border-transparent bg-action-primary text-action-on-primary' : 'border-border-strong bg-bg-muted text-text-secondary hover:bg-bg-page' }}"
                >
                    {{ $details['label'] }} ({{ $categoryCount }})
                </button>
            @endforeach
        </div>

        <x-button
            variant="ghost"
            size="md"
            class="bg-bg-muted"
            data-gallery-open
            aria-haspopup="dialog"
            aria-controls="gallery-modal"
            :disabled="$galleryItems->isEmpty()"
        >
            Lihat semua foto ({{ $galleryTotal }})
        </x-button>
    </div>

    <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div data-gallery-thumbnails class="flex min-w-0 items-center gap-3 overflow-x-auto pb-2">
            @foreach ($galleryItems->groupBy('category') as $category => $categoryPhotos)
                @if (! $loop->first)
                    <span aria-hidden="true" class="mx-1 h-8 w-px shrink-0 bg-bg-inverse-raised"></span>
                @endif

                <div role="group" aria-label="Foto {{ $galleryCategories[$category]['label'] }}" class="flex shrink-0 items-center gap-3">
                    @foreach ($categoryPhotos as $photo)
                        @php($thumbnailExists = file_exists(public_path($photo['thumbnail'])))
                        <button
                            type="button"
                            data-gallery-slide
                            data-gallery-index="{{ $photo['index'] }}"
                            data-gallery-category="{{ $photo['category'] }}"
                            data-gallery-category-label="{{ $galleryCategories[$photo['category']]['label'] }}"
                            data-gallery-position="{{ $photo['categoryPosition'] }}"
                            data-gallery-count="{{ $photo['categoryTotal'] }}"
                            data-gallery-image="{{ asset($photo['image']) }}"
                            data-gallery-alt="{{ $photo['alt'] }}"
                            aria-label="Tampilkan foto {{ $galleryCategories[$photo['category']]['label'] }} {{ $photo['categoryPosition'] }} dari {{ $photo['categoryTotal'] }}"
                            aria-pressed="{{ $photo['index'] === 0 ? 'true' : 'false' }}"
                            class="group relative h-16 w-24 shrink-0 overflow-hidden rounded-[10px] border-2 bg-bg-surface transition {{ $photo['index'] === 0 ? 'border-border-strong ring-2 ring-action-primary' : 'border-border-default opacity-60' }}"
                        >
                            <span data-gallery-image-wrapper class="absolute inset-0">
                                @if ($thumbnailExists)
                                    <img
                                        data-gallery-photo-image
                                        src="{{ asset($photo['thumbnail']) }}"
                                        alt=""
                                        class="size-full object-cover"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                    <span data-gallery-photo-fallback hidden class="grid size-full place-items-center bg-bg-muted text-ui-caption font-semibold text-text-secondary">
                                        Hugo
                                    </span>
                                @else
                                    <span data-gallery-photo-fallback class="grid size-full place-items-center bg-bg-muted text-ui-caption font-semibold text-text-secondary">
                                        Hugo
                                    </span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            @endforeach
        </div>

        <p data-gallery-displayed-count class="shrink-0 text-right text-ui-caption font-medium uppercase leading-[1.4] text-text-secondary">
            {{ $galleryTotal }} DARI {{ $galleryTotal }} DITAMPILKAN
        </p>
    </div>

    <div class="grid w-full grid-cols-1 gap-8 pt-4 md:grid-cols-2 md:items-end md:gap-12">
        <div class="flex flex-col gap-3">
            <p data-gallery-info-kicker class="font-display text-mobile-h2 font-bold leading-[1.1] tracking-tight text-text-primary md:text-desktop-h2">
                {{ $initialCategoryDetails['kicker'] }}
            </p>
            <h2 data-gallery-info-heading class="font-display text-mobile-h3 font-bold leading-[1.2] tracking-tight text-text-primary md:text-desktop-h3">
                {{ $initialCategoryDetails['heading'] }}
            </h2>
            <p data-gallery-info-description class="max-w-[576px] text-mobile-body-l leading-[1.6] text-text-secondary md:text-desktop-body-l">
                {{ $initialCategoryDetails['description'] }}
            </p>
        </div>

        <div data-gallery-info-highlights class="flex flex-col gap-3">
            @foreach ($initialCategoryDetails['highlights'] as $highlight)
                <div data-gallery-highlight class="flex items-center gap-3 rounded-md border border-border-default bg-bg-surface p-3">
                    <span class="grid size-5 shrink-0 place-items-center rounded-full bg-bg-inverse">
                        <img src="{{ asset('images/landing/gallery-check.svg') }}" alt="" class="shrink-0">
                    </span>
                    <p data-gallery-highlight-text class="text-ui-label font-semibold leading-[1.5] text-text-primary">
                        {{ $highlight }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    <script type="application/json" data-gallery-category-content>@json($galleryCategories)</script>

    <div
        id="gallery-modal"
        data-gallery-modal
        aria-hidden="true"
        class="fixed inset-0 z-[60] hidden p-4 sm:p-8"
    >
        <button
            type="button"
            data-gallery-backdrop
            aria-label="Tutup galeri"
            tabindex="-1"
            class="absolute inset-0 size-full bg-bg-inverse/70 backdrop-blur-sm"
        ></button>

        <section
            role="dialog"
            aria-modal="true"
            aria-labelledby="gallery-modal-heading"
            tabindex="-1"
            data-gallery-dialog
            class="relative z-10 mx-auto flex max-h-full w-full max-w-6xl flex-col overflow-hidden rounded-lg border border-border-default bg-bg-page shadow-lg"
        >
            <header class="flex items-center justify-between gap-4 border-b border-border-default p-4 sm:px-6 sm:py-5">
                <div>
                    <h2 id="gallery-modal-heading" class="font-display text-mobile-h3 font-bold text-text-primary md:text-desktop-h3">
                        Semua foto fasilitas
                    </h2>
                    <p class="text-ui-caption text-text-secondary">{{ $galleryTotal }} foto</p>
                </div>
                <button
                    type="button"
                    data-gallery-close
                    aria-label="Tutup galeri"
                    class="grid size-11 shrink-0 place-items-center rounded-full border border-border-strong bg-bg-surface text-desktop-h3 leading-none text-text-primary transition-colors hover:bg-bg-muted"
                >
                    <span aria-hidden="true">×</span>
                </button>
            </header>

            <div class="flex flex-wrap gap-2 border-b border-border-default p-4 sm:px-6">
                <button
                    type="button"
                    data-gallery-modal-filter="all"
                    aria-pressed="true"
                    class="rounded-pill border border-transparent bg-action-primary px-4 py-2 text-ui-label font-semibold text-action-on-primary"
                >
                    Semua ({{ $galleryTotal }})
                </button>
                @foreach ($galleryCategories as $category => $details)
                    @php($categoryCount = $galleryCounts->get($category, 0))
                    <button
                        type="button"
                        data-gallery-modal-filter="{{ $category }}"
                        aria-pressed="false"
                        class="rounded-pill border border-border-strong bg-bg-muted px-4 py-2 text-ui-label font-semibold text-text-secondary transition-colors hover:bg-bg-page"
                    >
                        {{ $details['label'] }} ({{ $categoryCount }})
                    </button>
                @endforeach
            </div>

            <div data-gallery-modal-grid class="grid grid-cols-2 gap-3 overflow-y-auto p-4 sm:grid-cols-3 sm:gap-4 sm:p-6 lg:grid-cols-4">
                @forelse ($galleryItems as $photo)
                    @php($modalPhotoExists = file_exists(public_path($photo['image'])))
                    <button
                        type="button"
                        data-gallery-modal-photo
                        data-gallery-modal-index="{{ $photo['index'] }}"
                        data-gallery-category="{{ $photo['category'] }}"
                        aria-label="Tampilkan foto {{ $galleryCategories[$photo['category']]['label'] }} {{ $photo['categoryPosition'] }}"
                        aria-pressed="{{ $photo['index'] === 0 ? 'true' : 'false' }}"
                        class="group relative aspect-[4/3] overflow-hidden rounded-md border-2 border-transparent bg-bg-muted text-left transition hover:border-border-strong"
                    >
                        <span data-gallery-image-wrapper class="absolute inset-0">
                            @if ($modalPhotoExists)
                                <img
                                    data-gallery-photo-image
                                    src="{{ asset($photo['image']) }}"
                                    alt=""
                                    class="size-full object-cover transition-transform group-hover:scale-105"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <span data-gallery-photo-fallback hidden class="grid size-full place-items-center bg-bg-muted text-ui-caption font-semibold text-text-secondary">
                                    Hugo
                                </span>
                            @else
                                <span data-gallery-photo-fallback class="grid size-full place-items-center bg-bg-muted text-ui-caption font-semibold text-text-secondary">
                                    Hugo
                                </span>
                            @endif
                        </span>
                        <span class="absolute inset-x-0 bottom-0 bg-bg-inverse/75 px-3 py-2 text-ui-caption font-semibold text-text-inverse">
                            {{ $galleryCategories[$photo['category']]['label'] }}
                        </span>
                    </button>
                @empty
                    <p class="col-span-full rounded-md border border-dashed border-border-strong p-8 text-center text-mobile-body-m text-text-secondary">
                        Belum ada foto fasilitas untuk ditampilkan.
                    </p>
                @endforelse
            </div>
        </section>
    </div>
</section>