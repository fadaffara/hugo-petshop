<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Buat Akun' }} — Hugo Petshop</title>
    <x-favicon />

    {{-- Google Fonts (Outfit) & Fontshare (Cabinet Grotesk) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@500,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg-page font-sans text-text-primary antialiased">
    <div class="mx-auto grid min-h-screen max-w-[1440px] grid-cols-1 lg:grid-cols-2">
        {{-- Kolom Kiri: Form Buat Akun --}}
        <div class="flex flex-col justify-between px-6 py-8 sm:px-12 lg:px-16">
            {{-- Top Bar: Logo & Kembali ke Beranda --}}
            <header class="flex items-center justify-between">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-pill bg-bg-inverse">
                        <img
                            src="{{ asset('images/design-system/logo.jpg') }}"
                            alt="Logo Hugo Petshop"
                            class="h-full w-full translate-x-[1.2%] -translate-y-[7.6%] scale-[1.35] object-cover"
                        >
                    </span>
                    <span class="font-display text-desktop-body-l font-bold text-text-primary">
                        Hugo Petshop
                    </span>
                </a>

                <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-ui-label font-medium text-text-secondary transition hover:text-text-primary">
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali ke beranda</span>
                </a>
            </header>

            {{-- Konten Utama Form --}}
            <main class="my-auto py-8">
                <div class="mx-auto w-full max-w-md">
                    {{-- Stepper: 1 Akun -> 2 Data Anabul --}}
                    <div class="mb-5 flex items-center gap-3 text-ui-caption">
                        <div class="flex items-center gap-2 font-semibold text-text-primary">
                            <span class="flex h-6 w-6 items-center justify-center rounded-pill bg-bg-inverse text-text-inverse">
                                1
                            </span>
                            <span>Akun</span>
                        </div>
                        <div class="h-px w-8 bg-border-default"></div>
                        <div class="flex items-center gap-2 text-text-tertiary">
                            <span class="flex h-6 w-6 items-center justify-center rounded-pill bg-bg-subtle text-text-tertiary">
                                2
                            </span>
                            <span>Data anabul</span>
                        </div>
                    </div>

                    <h1 class="font-display text-mobile-h1 font-bold text-text-primary lg:text-desktop-h2">
                        Buat akun, lalu kenalkan anabulmu.
                    </h1>
                    <p class="mt-3 text-mobile-body-m text-text-secondary lg:text-desktop-body-m">
                        Satu akun untuk semua anjing dan kucingmu. Data anabul diisi setelah akun jadi.
                    </p>

                    @if (session('status'))
                        <div class="mt-5 rounded-xl border border-border-default bg-bg-surface px-4 py-3 text-ui-label text-text-primary">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-input
                                name="name"
                                type="text"
                                label="Nama lengkap"
                                placeholder="Sari Dolar"
                                :value="old('name')"
                            >
                                <x-slot:leadingIcon>
                                    <svg class="h-4 w-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <circle cx="12" cy="8" r="3.5" />
                                        <path d="M5 19c1.5-3.2 4-4.5 7-4.5s5.5 1.3 7 4.5" />
                                    </svg>
                                </x-slot:leadingIcon>
                            </x-input>

                            <x-input
                                name="phone"
                                type="tel"
                                label="No. HP"
                                placeholder="0812-xxxx-xxxx"
                                :value="old('phone')"
                            >
                                <x-slot:leadingIcon>
                                    <svg class="h-4 w-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M6.5 4.5h3l1.5 4-2 1.5a13 13 0 0 0 5 5l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A15.5 15.5 0 0 1 4.5 6.7 2 2 0 0 1 6.5 4.5Z" />
                                    </svg>
                                </x-slot:leadingIcon>
                            </x-input>
                        </div>

                        <x-input
                            name="email"
                            type="email"
                            label="Email"
                            placeholder="sari@email.com"
                            :value="old('email')"
                        >
                            <x-slot:leadingIcon>
                                <svg class="h-4 w-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2.5" />
                                    <path d="m3 7 9 6 9-6" />
                                </svg>
                            </x-slot:leadingIcon>
                        </x-input>

                        <x-input
                            name="password"
                            type="password"
                            label="Password"
                            placeholder="Minimal 8 karakter"
                            :show-helper="true"
                            helper="Min. 8 karakter. Kamu tidak perlu konfirmasi password."
                            :show-trailing="true"
                        >
                            <x-slot:leadingIcon>
                                <svg class="h-4 w-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="4" y="11" width="16" height="9" rx="2" />
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                </svg>
                            </x-slot:leadingIcon>
                            <x-slot:trailingIcon>
                                <button
                                    type="button"
                                    onclick="const input = this.closest('div').querySelector('input'); input.type = input.type === 'password' ? 'text' : 'password';"
                                    class="text-text-tertiary transition hover:text-text-primary focus:outline-none"
                                    aria-label="Tampilkan atau sembunyikan password"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" />
                                        <circle cx="12" cy="12" r="2.5" />
                                    </svg>
                                </button>
                            </x-slot:trailingIcon>
                        </x-input>

                        <div class="pt-1">
                            <label class="flex cursor-pointer items-start gap-2.5 text-ui-caption text-text-secondary">
                                <input
                                    type="checkbox"
                                    name="terms"
                                    value="1"
                                    class="mt-0.5 h-4 w-4 rounded-sm border-border-default accent-bg-inverse"
                                >
                                <span>
                                    Saya setuju dengan
                                    <a href="#" class="font-semibold text-text-primary underline underline-offset-2">Syarat &amp; Ketentuan</a>
                                    Hugo Petshop.
                                </span>
                            </label>
                        </div>

                        <div class="pt-2">
                            <x-button type="submit" variant="primary" class="w-full justify-center">
                                Buat akun
                            </x-button>
                        </div>
                    </form>

                    <p class="mt-6 text-center text-ui-label text-text-secondary">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="font-bold text-text-primary underline-offset-2 hover:underline">
                            Masuk
                        </a>
                    </p>
                </div>
            </main>

            {{-- Footer --}}
            <footer class="text-ui-caption text-text-tertiary">
                &copy; 2026 Hugo Petshop &middot; Purwokerto
            </footer>
        </div>

        {{-- Kolom Kanan: Foto Visual --}}
        <div class="hidden p-5 lg:block">
            <div class="relative h-full w-full overflow-hidden rounded-2xl bg-bg-subtle">
                <img
                    src="{{ asset('images/landing/hero-puppies.png') }}"
                    alt="Anak Anjing di Hugo Petshop"
                    class="h-full w-full object-cover"
                >

                <div class="absolute inset-x-6 bottom-6 rounded-xl border border-border-inverse/30 bg-bg-inverse/60 p-5 backdrop-blur-md">
                    <p class="flex items-center gap-1.5 text-ui-eyebrow font-bold uppercase text-action-primary">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <circle cx="7.5" cy="7.5" r="2.2" />
                            <circle cx="16.5" cy="7.5" r="2.2" />
                            <circle cx="4.5" cy="12.5" r="2" />
                            <circle cx="19.5" cy="12.5" r="2" />
                            <path d="M12 11.5c-3.1 0-5.5 2.2-5.5 4.8 0 1.6 1.2 2.7 2.8 2.7 1 0 1.8-.4 2.7-.4s1.7.4 2.7.4c1.6 0 2.8-1.1 2.8-2.7 0-2.6-2.4-4.8-5.5-4.8z" />
                        </svg>
                        <span>Satu akun, banyak anabul</span>
                    </p>
                    <p class="mt-2 text-mobile-body-m text-text-inverse lg:text-desktop-body-m">
                        Tambahkan kucing dan anjingmu kapan saja dari dashboard.
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>