<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Edit Anabul' }} — Hugo Petshop</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@500,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg-page font-sans text-text-primary antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <x-sidebar-user active-item="Anabul Saya" />

        <div class="flex-1 px-6 py-6 sm:px-8 lg:px-10 lg:py-8">
            <div class="flex items-center justify-between">
                <div class="inline-flex items-center gap-2 text-ui-label font-medium text-text-secondary">
                    <svg class="h-4 w-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="2.5" />
                        <path d="M16 2v4M8 2v4M3 10h18" />
                    </svg>
                    <span>{{ $currentDate ?? now()->locale('id')->translatedFormat('l, j F Y') }}</span>
                </div>

                <a
                    href="{{ route('anabul.index') }}"
                    class="inline-flex h-10 items-center justify-center rounded-pill border border-border-default bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                >
                    &larr; Kembali ke Anabul Saya
                </a>
            </div>

            <header class="mt-6">
                <h1 class="font-display text-dashboard-page-title font-bold tracking-dashboard-page-title text-text-primary">
                    Edit Anabul: {{ $pet->name }}
                </h1>
                <p class="mt-1 text-dashboard-body text-text-secondary">
                    Perbarui informasi profil anabulmu agar data reservasi tetap akurat.
                </p>
            </header>

            @if ($errors->any())
                <div class="mt-5 max-w-3xl rounded-xl border border-status-cancelled-fg/50 bg-status-cancelled-bg/50 px-4 py-3 text-ui-label text-status-cancelled-fg">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="mt-6 max-w-3xl rounded-2xl border border-border-default bg-bg-surface p-6 sm:p-8">
                <form method="POST" action="{{ route('anabul.update', $pet->id) }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="block text-dashboard-label font-semibold text-text-primary">
                                Nama Anabul <span class="text-status-cancelled-fg">*</span>
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $pet->name) }}"
                                required
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="species" class="block text-dashboard-label font-semibold text-text-primary">
                                Jenis Hewan <span class="text-status-cancelled-fg">*</span>
                            </label>
                            <select
                                id="species"
                                name="species"
                                required
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                            >
                                <option value="">Pilih jenis hewan</option>
                                <option value="Kucing" @selected(old('species', $pet->species) === 'Kucing')>Kucing</option>
                                <option value="Anjing" @selected(old('species', $pet->species) === 'Anjing')>Anjing</option>
                            </select>
                        </div>

                        <div>
                            <label for="gender" class="block text-dashboard-label font-semibold text-text-primary">
                                Jenis Kelamin <span class="text-status-cancelled-fg">*</span>
                            </label>
                            <select
                                id="gender"
                                name="gender"
                                required
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                            >
                                <option value="">Pilih jenis kelamin</option>
                                <option value="Jantan" @selected(old('gender', $pet->gender) === 'Jantan')>Jantan</option>
                                <option value="Betina" @selected(old('gender', $pet->gender) === 'Betina')>Betina</option>
                            </select>
                        </div>

                        <div>
                            <label for="breed" class="block text-dashboard-label font-semibold text-text-primary">
                                Ras / Breed <span class="text-status-cancelled-fg">*</span>
                            </label>
                            <input
                                id="breed"
                                name="breed"
                                type="text"
                                value="{{ old('breed', $pet->breed) }}"
                                required
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="age" class="block text-dashboard-label font-semibold text-text-primary">
                                Umur (dalam tahun)
                            </label>
                            <input
                                id="age"
                                name="age"
                                type="number"
                                min="0"
                                max="40"
                                value="{{ old('age', $pet->age_years ?? $pet->age_months) }}"
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="weight_kg" class="block text-dashboard-label font-semibold text-text-primary">
                                Berat (kg) <span class="text-status-cancelled-fg">*</span>
                            </label>
                            <input
                                id="weight_kg"
                                name="weight_kg"
                                type="number"
                                step="0.1"
                                min="0.1"
                                max="200"
                                value="{{ old('weight_kg', $pet->weight_kg) }}"
                                required
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="hotel_size" class="block text-dashboard-label font-semibold text-text-primary">
                                Ukuran Pet Hotel <span class="text-status-cancelled-fg">*</span>
                            </label>
                            <select
                                id="hotel_size"
                                name="hotel_size"
                                required
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none"
                            >
                                <option value="">Pilih ukuran kandang</option>
                                <option value="Kucing" @selected(old('hotel_size', $pet->hotel_size) === 'Kucing')>Kucing</option>
                                <option value="Small (<= 4 kg)" @selected(old('hotel_size', $pet->hotel_size) === 'Small (<= 4 kg)')>Small (&le; 4 kg)</option>
                                <option value="Medium (4-10 kg)" @selected(old('hotel_size', $pet->hotel_size) === 'Medium (4-10 kg)')>Medium (4-10 kg)</option>
                                <option value="Large (> 10 kg)" @selected(old('hotel_size', $pet->hotel_size) === 'Large (> 10 kg)')>Large (&gt; 10 kg)</option>
                            </select>
                        </div>

                        <div>
                            <label for="photo_path" class="block text-dashboard-label font-semibold text-text-primary">
                                Ganti Foto Anabul (Opsional)
                            </label>
                            <input
                                id="photo_path"
                                name="photo_path"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-3.5 py-2 text-dashboard-label text-text-secondary file:mr-3 file:rounded-pill file:border-0 file:bg-bg-subtle file:px-3 file:py-1 file:text-ui-caption file:font-semibold file:text-text-primary"
                            >
                            @if (! empty($pet->photo_path))
                                <p class="mt-1.5 text-ui-caption text-text-tertiary">
                                    Foto saat ini tersimpan. Biarkan kosong jika tidak ingin mengganti.
                                </p>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label for="notes" class="block text-dashboard-label font-semibold text-text-primary">
                            Catatan Pemilik (Opsional)
                        </label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="3"
                            class="mt-1.5 w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none"
                        >{{ old('notes', $pet->notes) }}</textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-default pt-5">
                        <a
                            href="{{ route('anabul.index') }}"
                            class="inline-flex h-11 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-5 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                        >
                            Batal
                        </a>

                        <x-button type="submit" variant="primary">
                            Simpan Perubahan
                        </x-button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</body>
</html>