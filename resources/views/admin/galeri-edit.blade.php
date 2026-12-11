<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Edit Foto Galeri | Hugo Petshop</title>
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
        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Galeri Fasilitas" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar />

                <section aria-labelledby="gallery-edit-title" class="mx-auto flex w-full max-w-2xl flex-col gap-5">
                    <header class="flex flex-col gap-1">
                        <a href="{{ route('admin.galeri.index') }}" class="text-dashboard-label font-medium text-text-secondary hover:text-text-primary">
                            &larr; Kembali ke Galeri Fasilitas
                        </a>
                        <h1 id="gallery-edit-title" class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">
                            Edit Foto Fasilitas
                        </h1>
                        <p class="text-dashboard-body text-text-secondary">
                            Perbarui keterangan, kategori, atau ganti file gambar
                        </p>
                    </header>

                    @if ($errors->any())
                        <div class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg p-4 text-dashboard-body text-status-cancelled-fg">
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('admin.galeri.update', $gallery) }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6">
                        @csrf
                        @method('PUT')

                        <div class="flex flex-col gap-1.5">
                            <span class="text-dashboard-label font-semibold text-text-primary">Foto Saat Ini</span>
                            <img
                                src="{{ asset($gallery->image) }}"
                                alt="{{ $gallery->alt ?? $gallery->title }}"
                                class="h-44 w-full rounded-md border border-border-default object-cover"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="photo" class="text-dashboard-label font-semibold text-text-primary">
                                Ganti File Foto (opsional, JPG / PNG, maks. 2 MB)
                            </label>
                            <input
                                id="photo"
                                type="file"
                                name="photo"
                                accept=".jpg,.jpeg,.png"
                                class="rounded-md border border-border-default bg-bg-page px-3 py-2 text-dashboard-body text-text-primary"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="title" class="text-dashboard-label font-semibold text-text-primary">
                                Judul / Keterangan Foto
                            </label>
                            <input
                                id="title"
                                type="text"
                                name="title"
                                value="{{ old('title', $gallery->title) }}"
                                required
                                class="h-10 rounded-md border border-border-default bg-bg-page px-3 text-dashboard-body text-text-primary"
                            >
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="category" class="text-dashboard-label font-semibold text-text-primary">
                                Kategori Fasilitas
                            </label>
                            <select
                                id="category"
                                name="category"
                                required
                                class="h-10 rounded-md border border-border-default bg-bg-page px-3 text-dashboard-body text-text-primary"
                            >
                                @foreach (\App\Models\Gallery::CATEGORIES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category', $gallery->category) === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <label class="inline-flex cursor-pointer items-center gap-2 text-dashboard-body text-text-primary">
                            <input type="hidden" name="visible" value="0">
                            <input
                                type="checkbox"
                                name="visible"
                                value="1"
                                @checked(old('visible', $gallery->visible ? '1' : '0') == '1')
                                class="size-4 rounded border-border-default"
                            >
                            <span>Tampilkan di landing page</span>
                        </label>

                        <div class="mt-2 flex items-center justify-end gap-3">
                            <a
                                href="{{ route('admin.galeri.index') }}"
                                class="inline-flex h-10 items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-secondary hover:bg-bg-muted"
                            >
                                Batal
                            </a>
                            <button
                                type="submit"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-pill bg-action-primary px-5 text-ui-button-sm font-semibold text-action-on-primary hover:bg-action-primary-hover"
                            >
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </body>
</html>