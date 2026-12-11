<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Pengaturan | Hugo Petshop</title>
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
            <x-sidebar-admin active-item="Pengaturan" class="hidden md:flex" />

            <main class="flex min-w-0 flex-1 flex-col gap-6 p-4 sm:p-6 md:p-8">
                <x-admin-topbar />

                <header class="flex flex-col gap-1">
                    <h1 class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">
                        Pengaturan
                    </h1>
                    <p class="text-dashboard-body text-text-secondary">
                        Info toko, pembayaran DP, dan password admin
                    </p>
                </header>

                @if (session('success'))
                    <div role="status" class="rounded-md border border-border-default bg-bg-surface px-4 py-3 text-dashboard-body font-medium text-text-primary">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="rounded-md border border-status-cancelled-fg/30 bg-status-cancelled-bg px-4 py-3 text-dashboard-body text-status-cancelled-fg">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
                    <div class="flex min-w-0 flex-col gap-4">
                        <form action="{{ route('admin.pengaturan.profile') }}" method="POST"
                            class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                            @csrf
                            @method('PUT')

                            <h2 class="text-dashboard-section-title font-semibold text-text-primary">Profil toko</h2>

                            <div class="flex flex-col gap-4">
                                <div class="flex flex-col gap-2">
                                    <label for="shop-name" class="text-dashboard-label font-medium text-text-secondary">Nama toko</label>
                                    <input id="shop-name" name="shop_name" type="text"
                                        value="{{ old('shop_name', $setting->shop_name) }}" required
                                        class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                </div>

                                <div class="flex flex-col gap-2">
                                    <label for="shop-address" class="text-dashboard-label font-medium text-text-secondary">Alamat</label>
                                    <input id="shop-address" name="shop_address" type="text"
                                        value="{{ old('shop_address', $setting->shop_address) }}" required
                                        class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="flex min-w-0 flex-col gap-2">
                                        <label for="shop-phone" class="text-dashboard-label font-medium text-text-secondary">No. telepon</label>
                                        <input id="shop-phone" name="shop_phone" type="tel"
                                            value="{{ old('shop_phone', $setting->shop_phone) }}" required
                                            class="h-10 w-full min-w-0 rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>
                                    <div class="flex min-w-0 flex-col gap-2">
                                        <label for="shop-email" class="text-dashboard-label font-medium text-text-secondary">Email toko</label>
                                        <input id="shop-email" name="shop_email" type="email"
                                            value="{{ old('shop_email', $setting->shop_email) }}" required
                                            class="h-10 w-full min-w-0 rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>
                                </div>

                                <div class="flex flex-col gap-2">
                                    <span class="text-dashboard-label font-medium text-text-secondary">Jam buka</span>

                                    <div class="grid grid-cols-4 items-center gap-2 text-dashboard-label text-text-tertiary">
                                        <span></span>
                                        <span>Buka</span>
                                        <span>Tutup</span>
                                        <span>Grooming terakhir</span>
                                    </div>

                                    <div class="grid grid-cols-4 items-center gap-2">
                                        <span class="text-dashboard-body text-text-primary">Senin - Sabtu</span>
                                        <input name="weekday_open" type="text" aria-label="Jam buka Senin - Sabtu"
                                            value="{{ old('weekday_open', $setting->weekday_open) }}" required
                                            class="h-9 w-full rounded-md border border-border-default bg-bg-surface px-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                        <input name="weekday_close" type="text" aria-label="Jam tutup Senin - Sabtu"
                                            value="{{ old('weekday_close', $setting->weekday_close) }}" required
                                            class="h-9 w-full rounded-md border border-border-default bg-bg-surface px-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                        <input name="weekday_last_grooming" type="text" aria-label="Grooming terakhir Senin - Sabtu"
                                            value="{{ old('weekday_last_grooming', $setting->weekday_last_grooming) }}" required
                                            class="h-9 w-full rounded-md border border-border-default bg-bg-surface px-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>

                                    <div class="grid grid-cols-4 items-center gap-2">
                                        <span class="text-dashboard-body text-text-primary">Minggu</span>
                                        <input name="sunday_open" type="text" aria-label="Jam buka Minggu"
                                            value="{{ old('sunday_open', $setting->sunday_open) }}" required
                                            class="h-9 w-full rounded-md border border-border-default bg-bg-surface px-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                        <input name="sunday_close" type="text" aria-label="Jam tutup Minggu"
                                            value="{{ old('sunday_close', $setting->sunday_close) }}" required
                                            class="h-9 w-full rounded-md border border-border-default bg-bg-surface px-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                        <input name="sunday_last_grooming" type="text" aria-label="Grooming terakhir Minggu"
                                            value="{{ old('sunday_last_grooming', $setting->sunday_last_grooming) }}" required
                                            class="h-9 w-full rounded-md border border-border-default bg-bg-surface px-2.5 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>
                                </div>
                            </div>

                            <div class="mt-1 flex justify-end">
                                <button type="submit"
                                    class="inline-flex h-10 cursor-pointer items-center justify-center rounded-pill bg-action-primary px-5 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong">
                                    Simpan profil
                                </button>
                            </div>
                        </form>

                        <form action="{{ route('admin.pengaturan.payment') }}" method="POST" enctype="multipart/form-data"
                            class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                            @csrf
                            @method('PUT')

                            <h2 class="text-dashboard-section-title font-semibold text-text-primary">Pembayaran DP</h2>

                            <div class="flex flex-col gap-4">
                                <div class="flex flex-col gap-2">
                                    <label for="bank-account" class="text-dashboard-label font-medium text-text-secondary">Rekening tujuan</label>
                                    <input id="bank-account" name="bank_account" type="text"
                                        value="{{ old('bank_account', $setting->bank_account) }}" required
                                        class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                </div>

                                <div class="flex flex-col gap-2">
                                    <label for="qris-image" class="text-dashboard-label font-medium text-text-secondary">Kode QRIS pembayaran</label>

                                    @if ($setting->qris_image)
                                        <div class="flex items-center gap-4 rounded-md border border-border-default bg-bg-subtle p-3">
                                            <img
                                                src="{{ asset($setting->qris_image) }}"
                                                alt="QRIS {{ $setting->shop_name }}"
                                                class="size-24 shrink-0 rounded-md border border-border-default bg-bg-surface object-contain p-1"
                                            >
                                            <div class="flex min-w-0 flex-col gap-1.5">
                                                <p class="text-dashboard-body-strong font-semibold text-text-primary">
                                                    QRIS aktif terpasang
                                                </p>
                                                <p class="text-dashboard-label text-text-tertiary">
                                                    Pilih file baru di bawah jika ingin mengganti kode QRIS.
                                                </p>
                                                <label class="mt-0.5 inline-flex cursor-pointer items-center gap-2 text-dashboard-label font-medium text-status-cancelled-fg">
                                                    <input type="checkbox" name="remove_qris" value="1" class="rounded border-border-default">
                                                    <span>Hapus gambar QRIS saat ini</span>
                                                </label>
                                            </div>
                                        </div>
                                    @endif

                                    <input id="qris-image" name="qris_image" type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="w-full rounded-md border border-border-default bg-bg-surface px-3 py-2 text-dashboard-label text-text-secondary file:mr-3 file:rounded-pill file:border-0 file:bg-bg-subtle file:px-3 file:py-1 file:text-ui-caption file:font-semibold file:text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    <p class="text-dashboard-label text-text-tertiary">
                                        Format JPG, PNG, atau WEBP (maks. 2 MB). Otomatis tampil di halaman pembayaran pelanggan.
                                    </p>
                                </div>

                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex min-w-0 flex-col gap-0.5">
                                        <p class="text-dashboard-body-strong font-semibold text-text-primary">
                                            Batalkan otomatis jika lewat batas bayar
                                        </p>
                                        <p class="text-dashboard-label text-text-tertiary">
                                            Slot dibuka kembali untuk pelanggan lain
                                        </p>
                                    </div>

                                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                        <input type="hidden" name="automatic_cancellation" value="0">
                                        <input type="checkbox" name="automatic_cancellation" value="1"
                                            @checked(old('automatic_cancellation', $setting->automatic_cancellation))
                                            aria-label="Batalkan otomatis jika lewat batas bayar"
                                            class="peer sr-only">
                                        <span class="h-6 w-10 rounded-pill bg-bg-muted transition-colors peer-checked:bg-bg-inverse"></span>
                                        <span class="absolute left-1 top-1 size-4 rounded-pill bg-bg-surface transition-transform peer-checked:translate-x-4"></span>
                                    </label>
                                </div>
                            </div>

                            <div class="mt-1 flex justify-end">
                                <button type="submit"
                                    class="inline-flex h-10 cursor-pointer items-center justify-center rounded-pill bg-action-primary px-5 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong">
                                    Simpan pembayaran
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="flex min-w-0 flex-col gap-4">
                        <form action="{{ route('admin.pengaturan.password') }}" method="POST"
                            class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                            @csrf
                            @method('PUT')

                            <h2 class="text-dashboard-section-title font-semibold text-text-primary">Ganti password</h2>

                            <div class="flex flex-col gap-4">
                                <div class="flex flex-col gap-2">
                                    <label for="current-password" class="text-dashboard-label font-medium text-text-secondary">Password lama</label>
                                    <input id="current-password" name="current_password" type="password"
                                        placeholder="Masukkan password lama" required
                                        class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                </div>

                                <div class="flex flex-col gap-2">
                                    <label for="new-password" class="text-dashboard-label font-medium text-text-secondary">Password baru</label>
                                    <input id="new-password" name="password" type="password"
                                        placeholder="Masukkan password baru" required
                                        class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                </div>

                                <div class="flex flex-col gap-2">
                                    <label for="password-confirmation" class="text-dashboard-label font-medium text-text-secondary">Konfirmasi password baru</label>
                                    <input id="password-confirmation" name="password_confirmation" type="password"
                                        placeholder="Ulangi password baru" required
                                        class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                </div>
                            </div>

                            <div class="mt-1 flex justify-end">
                                <button type="submit"
                                    class="inline-flex h-10 cursor-pointer items-center justify-center rounded-pill bg-action-primary px-5 text-ui-button-sm font-semibold text-action-on-primary transition-colors hover:bg-action-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-border-strong">
                                    Ganti password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>