<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Galeri Fasilitas | Hugo Petshop</title>
        <x-favicon />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased">
        @php
            $categories = [
                'all' => 'Semua',
                'grooming' => 'Grooming',
                'pet-hotel' => 'Pet Hotel',
                'toko' => 'Area toko',
            ];
            $galleryCounts = $allGalleries->countBy('category');
        @endphp

        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Galeri Fasilitas" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar />

                <section aria-labelledby="gallery-page-title" class="flex flex-col gap-5">
                    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="flex min-w-0 flex-col gap-1">
                            <h1 id="gallery-page-title" class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">
                                Galeri Fasilitas
                            </h1>
                            <p class="text-dashboard-body text-text-secondary">
                                Foto yang tampil di bagian Galeri &amp; Fasilitas landing page
                            </p>
                        </div>

                        <a
                            href="{{ route('admin.galeri.create') }}"
                            class="inline-flex h-10 shrink-0 items-center justify-center rounded-pill bg-action-primary px-4 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                        >
                            Upload foto
                        </a>
                    </header>

                    @if (session('success'))
                        <div role="status" class="rounded-md border border-border-default bg-bg-surface px-4 py-3 text-dashboard-body font-medium text-text-primary">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <nav aria-label="Filter foto berdasarkan kategori" class="flex flex-wrap gap-2">
                            @foreach ($categories as $category => $label)
                                @php
                                    $count = $category === 'all' ? $allGalleries->count() : $galleryCounts->get($category, 0);
                                    $isActive = $selectedCategory === $category;
                                    $url = $category === 'all'
                                        ? route('admin.galeri.index')
                                        : route('admin.galeri.index', ['category' => $category]);
                                @endphp
                                <a
                                    href="{{ $url }}"
                                    aria-current="{{ $isActive ? 'page' : 'false' }}"
                                    @class([
                                        'inline-flex h-9 items-center gap-1 rounded-pill border px-4 text-ui-label font-semibold leading-[1.5] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong',
                                        'border-transparent bg-bg-inverse text-text-inverse' => $isActive,
                                        'border-border-default bg-bg-surface text-text-secondary hover:bg-bg-muted' => ! $isActive,
                                    ])
                                >
                                    <span>{{ $label }} · {{ $count }}</span>
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    <div
                        aria-label="Foto fasilitas"
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3 2xl:grid-cols-4"
                    >
                        @forelse ($galleries as $gallery)
                            <article class="overflow-hidden rounded-lg border border-border-default bg-bg-surface transition-shadow hover:shadow-md">
                                <div class="relative h-[150px] overflow-hidden bg-bg-muted">
                                    <img
                                        src="{{ asset($gallery->image) }}"
                                        alt="{{ $gallery->alt ?? $gallery->title }}"
                                        class="size-full object-cover"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                    <div class="absolute right-2 top-2 flex gap-2">
                                        <a
                                            href="{{ route('admin.galeri.edit', $gallery) }}"
                                            aria-label="Edit {{ $gallery->title }}"
                                            class="grid size-9 place-items-center rounded-pill border border-border-strong/15 bg-action-primary text-action-on-primary shadow-md transition-colors hover:bg-action-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                                        >
                                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path>
                                            </svg>
                                        </a>

                                        <form
                                            action="{{ route('admin.galeri.destroy', $gallery) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus foto ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                aria-label="Hapus {{ $gallery->title }}"
                                                class="grid size-9 cursor-pointer place-items-center rounded-pill border border-status-cancelled-fg/20 bg-status-cancelled-bg text-status-cancelled-fg shadow-md transition-colors hover:bg-status-cancelled-fg hover:text-text-inverse focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong"
                                            >
                                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4">
                                                    <path d="M3 6h18"></path>
                                                    <path d="M8 6V4h8v2"></path>
                                                    <path d="m19 6-1 14H6L5 6"></path>
                                                    <path d="M10 11v5M14 11v5"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="flex flex-col gap-1 p-3">
                                    <h2 class="truncate text-dashboard-body-strong font-semibold text-text-primary">
                                        {{ $gallery->title }}
                                    </h2>
                                    <p class="text-dashboard-label font-medium text-text-tertiary">
                                        {{ $gallery->category_label }}
                                    </p>
                                    <div class="mt-1 flex items-center justify-between gap-3">
                                        <span class="text-dashboard-label font-medium text-text-secondary">
                                            Tampil di landing
                                        </span>
                                        <form action="{{ route('admin.galeri.visibility', $gallery) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                role="switch"
                                                aria-label="Tampilkan {{ $gallery->title }} di landing"
                                                aria-checked="{{ $gallery->visible ? 'true' : 'false' }}"
                                                class="inline-flex h-6 w-10 shrink-0 cursor-pointer items-center rounded-pill p-1 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong {{ $gallery->visible ? 'bg-bg-inverse' : 'bg-bg-subtle' }}"
                                            >
                                                <span
                                                    class="size-4 rounded-full bg-bg-surface shadow-sm transition-transform {{ $gallery->visible ? 'ml-auto' : 'ml-0' }}"
                                                ></span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <p class="col-span-full rounded-md border border-dashed border-border-default bg-bg-surface p-8 text-center text-dashboard-body text-text-secondary">
                                Belum ada foto dalam kategori ini.
                            </p>
                        @endforelse
                    </div>
                </section>
            </main>
        </div>
    </body>
</html>