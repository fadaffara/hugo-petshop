<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Edit Paket | Hugo Petshop</title>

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
            $featuresText = old('features', is_array($service->features) ? implode("\n", $service->features) : '');
        @endphp

        <div class="flex min-h-screen">
            <x-sidebar-admin active-item="Paket & Harga" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar />

                <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">
                            Edit Paket: {{ $service->name }}
                        </h1>
                        <p class="mt-1 text-dashboard-body text-text-secondary">
                            Perubahan harga &amp; DP berlaku untuk reservasi baru. Reservasi yang sudah masuk tidak berubah.
                        </p>
                    </div>

                    <a
                        href="{{ route('admin.paket.index') }}"
                        class="inline-flex h-10 shrink-0 items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                    >
                        &larr; Kembali ke Paket &amp; Harga
                    </a>
                </header>

                @if ($errors->any())
                    <div class="max-w-3xl rounded-xl border border-status-cancelled-fg/50 bg-status-cancelled-bg/50 px-4 py-3 text-ui-label text-status-cancelled-fg">
                        <p class="font-semibold">Periksa kembali isian berikut:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <section class="max-w-3xl rounded-2xl border border-border-default bg-bg-surface p-6 sm:p-8">
                    <form method="POST" action="{{ route('admin.paket.update', $service->id) }}" enctype="multipart/form-data" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="name" class="block text-dashboard-label font-semibold text-text-primary">
                                    Nama Paket <span class="text-status-cancelled-fg">*</span>
                                </label>
                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name', $service->name) }}"
                                    required
                                    class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                                >
                            </div>

                            <div>
                                <label for="category" class="block text-dashboard-label font-semibold text-text-primary">
                                    Jenis Layanan <span class="text-status-cancelled-fg">*</span>
                                </label>
                                <select
                                    id="category"
                                    name="category"
                                    required
                                    class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                                >
                                    <option value="grooming" @selected(old('category', $service->category) === 'grooming')>Grooming</option>
                                    <option value="pet-hotel" @selected(old('category', $service->category) === 'pet-hotel')>Pet Hotel</option>
                                </select>
                            </div>

                            <div>
                                <label for="target_pet" class="block text-dashboard-label font-semibold text-text-primary">
                                    Untuk Hewan
                                </label>
                                <select
                                    id="target_pet"
                                    name="target_pet"
                                    class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                                >
                                    <option value="Anjing" @selected(old('target_pet', $service->target_pet) === 'Anjing')>Anjing</option>
                                    <option value="Kucing" @selected(old('target_pet', $service->target_pet) === 'Kucing')>Kucing</option>
                                    <option value="Anjing & Kucing" @selected(old('target_pet', $service->target_pet) === 'Anjing & Kucing')>Anjing &amp; Kucing</option>
                                </select>
                            </div>

                            <div>
                                <label for="photo_path" class="block text-dashboard-label font-semibold text-text-primary">
                                    Ganti Foto Paket (Opsional)
                                </label>
                                <input
                                    id="photo_path"
                                    name="photo_path"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-3.5 py-2 text-dashboard-label text-text-secondary file:mr-3 file:rounded-pill file:border-0 file:bg-bg-subtle file:px-3 file:py-1 file:text-ui-caption file:font-semibold file:text-text-primary"
                                >
                                @if (! empty($service->photo_path))
                                    <p class="mt-1 text-ui-caption text-text-tertiary">
                                        Foto saat ini tersimpan. Biarkan kosong jika tidak ingin mengganti.
                                    </p>
                                @endif
                            </div>

                            <div>
                                <label for="price" class="block text-dashboard-label font-semibold text-text-primary">
                                    Harga Mulai Dari (Rp) <span class="text-status-cancelled-fg">*</span>
                                </label>
                                <input
                                    id="price"
                                    name="price"
                                    type="number"
                                    min="0"
                                    step="1000"
                                    value="{{ old('price', $service->price) }}"
                                    required
                                    class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                                >
                            </div>

                            <div>
                                <label for="dp_amount" class="block text-dashboard-label font-semibold text-text-primary">
                                    DP Nominal Tetap (Rp) <span class="text-status-cancelled-fg">*</span>
                                </label>
                                <input
                                    id="dp_amount"
                                    name="dp_amount"
                                    type="number"
                                    min="0"
                                    step="1000"
                                    value="{{ old('dp_amount', $service->dp_amount) }}"
                                    required
                                    class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="duration_note" class="block text-dashboard-label font-semibold text-text-primary">
                                    Keterangan Durasi / Check-out
                                </label>
                                <input
                                    id="duration_note"
                                    name="duration_note"
                                    type="text"
                                    value="{{ old('duration_note', $service->duration_note) }}"
                                    class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                                >
                            </div>
                        </div>

                        {{-- Bagian Tarif Per Hari Khusus Pet Hotel --}}
                        <div class="rounded-xl border border-border-default bg-bg-subtle/60 p-4 sm:p-5">
                            <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-secondary">
                                HARGA PER HARI (KHUSUS JENIS LAYANAN PET HOTEL)
                            </p>
                            <p class="mt-0.5 text-dashboard-label text-text-tertiary">
                                Kosongkan bagian ini jika paket yang diubah adalah layanan Grooming.
                            </p>

                            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="price_cat" class="block text-dashboard-label font-semibold text-text-primary">
                                        Kucing (Rp / hari)
                                    </label>
                                    <input
                                        id="price_cat"
                                        name="price_cat"
                                        type="number"
                                        min="0"
                                        step="1000"
                                        value="{{ old('price_cat', $service->price_cat) }}"
                                        class="mt-1 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2 text-dashboard-body text-text-primary"
                                    >
                                </div>
                                <div>
                                    <label for="price_dog_small" class="block text-dashboard-label font-semibold text-text-primary">
                                        Anjing Small &le; 4 kg (Rp / hari)
                                    </label>
                                    <input
                                        id="price_dog_small"
                                        name="price_dog_small"
                                        type="number"
                                        min="0"
                                        step="1000"
                                        value="{{ old('price_dog_small', $service->price_dog_small) }}"
                                        class="mt-1 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2 text-dashboard-body text-text-primary"
                                    >
                                </div>
                                <div>
                                    <label for="price_dog_medium" class="block text-dashboard-label font-semibold text-text-primary">
                                        Anjing Medium 4-10 kg (Rp / hari)
                                    </label>
                                    <input
                                        id="price_dog_medium"
                                        name="price_dog_medium"
                                        type="number"
                                        min="0"
                                        step="1000"
                                        value="{{ old('price_dog_medium', $service->price_dog_medium) }}"
                                        class="mt-1 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2 text-dashboard-body text-text-primary"
                                    >
                                </div>
                                <div>
                                    <label for="price_dog_large" class="block text-dashboard-label font-semibold text-text-primary">
                                        Anjing Large &gt; 10 kg (Rp / hari)
                                    </label>
                                    <input
                                        id="price_dog_large"
                                        name="price_dog_large"
                                        type="number"
                                        min="0"
                                        step="1000"
                                        value="{{ old('price_dog_large', $service->price_dog_large) }}"
                                        class="mt-1 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2 text-dashboard-body text-text-primary"
                                    >
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="features" class="block text-dashboard-label font-semibold text-text-primary">
                                Isi Paket (Satu poin per baris)
                            </label>
                            <textarea
                                id="features"
                                name="features"
                                rows="4"
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                            >{{ $featuresText }}</textarea>
                        </div>

                        <div class="flex items-center justify-between rounded-xl border border-border-default bg-bg-subtle/40 px-4 py-3">
                            <div>
                                <p class="text-dashboard-body-strong font-semibold text-text-primary">
                                    Tampil di landing &amp; form reservasi
                                </p>
                                <p class="text-dashboard-label text-text-tertiary">
                                    Jika tidak dicentang, paket tidak bisa dipilih pelanggan.
                                </p>
                            </div>
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                @checked(old('is_active', $service->is_active))
                                class="size-5 accent-bg-inverse"
                            >
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-default pt-5">
                            <a
                                href="{{ route('admin.paket.index') }}"
                                class="inline-flex h-10 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-5 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                            >
                                Batal
                            </a>

                            <button
                                type="submit"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-pill bg-action-primary px-5 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover"
                            >
                                Simpan paket
                            </button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </body>
</html>