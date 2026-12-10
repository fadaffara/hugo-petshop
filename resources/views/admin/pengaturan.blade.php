<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Pengaturan | Hugo Petshop</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased">
        <div class="min-h-screen bg-bg-page md:flex">
            <x-sidebar-admin active-item="Pengaturan" class="hidden md:flex" />

            <main class="min-w-0 flex-1 p-5 md:p-8">
                <div class="flex flex-col gap-6">
                    <x-admin-topbar />

                    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="flex flex-col gap-1">
                            <h1 class="text-dashboard-page-title font-semibold tracking-dashboard-page-title text-text-primary">
                                Pengaturan
                            </h1>
                            <p class="text-dashboard-body text-text-secondary">
                                Info toko, pembayaran DP, notifikasi, dan akun admin
                            </p>
                        </div>

                        <x-button variant="primary" size="sm" data-open-save-confirmation>
                            Simpan perubahan
                        </x-button>
                    </header>

                    <form class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2" data-settings-form>
                        <div class="flex min-w-0 flex-col gap-4">
                            <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                                <h2 class="text-dashboard-section-title font-semibold text-text-primary">Profil toko</h2>

                                <div class="flex flex-col gap-4">
                                    <div class="flex flex-col gap-2">
                                        <label for="shop-name" class="text-dashboard-label font-medium text-text-secondary">Nama toko</label>
                                        <input id="shop-name" name="shop_name" type="text" value="{{ $shopProfile['name'] }}"
                                            class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>

                                    <div class="flex flex-col gap-2">
                                        <label for="shop-address" class="text-dashboard-label font-medium text-text-secondary">Alamat</label>
                                        <input id="shop-address" name="shop_address" type="text" value="{{ $shopProfile['address'] }}"
                                            class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div class="flex min-w-0 flex-col gap-2">
                                            <label for="shop-phone" class="text-dashboard-label font-medium text-text-secondary">No. telepon</label>
                                            <input id="shop-phone" name="shop_phone" type="tel" value="{{ $shopProfile['phone'] }}"
                                                class="h-10 w-full min-w-0 rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                        </div>
                                        <div class="flex min-w-0 flex-col gap-2">
                                            <label for="shop-email" class="text-dashboard-label font-medium text-text-secondary">Email toko</label>
                                            <input id="shop-email" name="shop_email" type="email" value="{{ $shopProfile['email'] }}"
                                                class="h-10 w-full min-w-0 rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                        </div>
                                    </div>

                                    <div class="flex flex-col gap-2">
                                        <label for="opening-hours" class="text-dashboard-label font-medium text-text-secondary">Jam buka</label>
                                        <input id="opening-hours" name="opening_hours" type="text" value="{{ $shopProfile['openingHours'] }}"
                                            class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>
                                </div>
                            </section>

                            <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                                <h2 class="text-dashboard-section-title font-semibold text-text-primary">Pembayaran DP</h2>

                                <div class="flex flex-col gap-4">
                                    <div class="flex flex-col gap-2">
                                        <label for="dp-deadline" class="text-dashboard-label font-medium text-text-secondary">Batas waktu bayar</label>
                                        <input id="dp-deadline" name="dp_deadline" type="text" value="{{ $dpPayment['deadline'] }}"
                                            class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>

                                    <div class="flex flex-col gap-2">
                                        <label for="bank-account" class="text-dashboard-label font-medium text-text-secondary">Rekening tujuan</label>
                                        <input id="bank-account" name="bank_account" type="text" value="{{ $dpPayment['bankAccount'] }}"
                                            class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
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
                                        <button type="button" role="switch"
                                            aria-label="Batalkan otomatis jika lewat batas bayar"
                                            aria-checked="{{ $dpPayment['automaticCancellation'] ? 'true' : 'false' }}"
                                            class="group relative h-6 w-10 shrink-0 cursor-pointer rounded-pill bg-bg-muted transition-colors aria-checked:bg-bg-inverse">
                                            <span class="absolute left-1 top-1 size-4 rounded-pill bg-bg-surface transition-transform group-aria-checked:translate-x-4"></span>
                                        </button>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <div class="flex min-w-0 flex-col gap-4">
                            <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                                <h2 class="text-dashboard-section-title font-semibold text-text-primary">Notifikasi email</h2>

                                <div class="flex flex-col gap-4">
                                    @foreach ($notifications as $notification)
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex min-w-0 flex-col gap-0.5">
                                                <p class="text-dashboard-body-strong font-semibold text-text-primary">
                                                    {{ $notification['label'] }}
                                                </p>
                                                @if ($notification['description'])
                                                    <p class="text-dashboard-label text-text-tertiary">
                                                        {{ $notification['description'] }}
                                                    </p>
                                                @endif
                                            </div>
                                            <button type="button" role="switch"
                                                aria-label="{{ $notification['label'] }}"
                                                aria-checked="{{ $notification['enabled'] ? 'true' : 'false' }}"
                                                class="group relative h-6 w-10 shrink-0 cursor-pointer rounded-pill bg-bg-muted transition-colors aria-checked:bg-bg-inverse">
                                                <span class="absolute left-1 top-1 size-4 rounded-pill bg-bg-surface transition-transform group-aria-checked:translate-x-4"></span>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            </section>

                            <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5">
                                <h2 class="text-dashboard-section-title font-semibold text-text-primary">Akun admin</h2>

                                <div class="flex flex-col gap-4">
                                    <div class="flex flex-col gap-2">
                                        <label for="admin-email" class="text-dashboard-label font-medium text-text-secondary">Email login</label>
                                        <input id="admin-email" name="admin_email" type="email" value="{{ $adminEmail }}"
                                            class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                    </div>

                                    <div class="flex items-end gap-3">
                                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                                            <label for="admin-password" class="text-dashboard-label font-medium text-text-secondary">Password</label>
                                            <input id="admin-password" name="admin_password" type="text" value="••••••••"
                                                readonly aria-label="Password saat ini"
                                                class="h-10 w-full rounded-md border border-border-default bg-bg-surface px-3 text-dashboard-body text-text-primary focus:border-border-strong focus:outline-none focus:ring-2 focus:ring-action-primary/30">
                                        </div>
                                        <x-button variant="secondary" size="sm" data-toggle-password-edit>
                                            Ganti password
                                        </x-button>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </form>
                </div>
            </main>
        </div>

        <dialog data-confirmation-dialog aria-labelledby="confirmation-title"
            class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-border-default bg-bg-surface p-0 text-text-primary shadow-xl backdrop:bg-bg-inverse/40">
            <div class="flex flex-col gap-6 p-6">
                <div class="flex flex-col gap-2">
                    <h2 id="confirmation-title" class="text-dashboard-section-title font-semibold text-text-primary">
                        Simpan perubahan pengaturan?
                    </h2>
                    <p class="text-dashboard-body text-text-secondary">
                        Perubahan pengaturan toko dan akun admin akan disimpan.
                    </p>
                </div>
                <div class="flex justify-end gap-3">
                    <x-button variant="step" size="sm" data-close-confirmation>Batal</x-button>
                    <x-button variant="primary" size="sm" data-confirm-save>Ya, simpan</x-button>
                </div>
            </div>
        </dialog>

        <p data-save-status role="status" aria-live="polite" hidden
            class="fixed bottom-5 right-5 z-40 rounded-md border border-border-inverse bg-bg-inverse px-4 py-3 text-dashboard-body font-medium text-text-inverse">
            Perubahan berhasil disimpan.
        </p>

        <script>
            const confirmationDialog = document.querySelector('[data-confirmation-dialog]');
            const saveConfirmationButton = document.querySelector('[data-open-save-confirmation]');
            const cancelConfirmationButton = document.querySelector('[data-close-confirmation]');
            const confirmSaveButton = document.querySelector('[data-confirm-save]');
            const saveStatus = document.querySelector('[data-save-status]');
            const passwordInput = document.querySelector('#admin-password');
            const passwordEditButton = document.querySelector('[data-toggle-password-edit]');
            const settingsForm = document.querySelector('[data-settings-form]');

            settingsForm?.addEventListener('submit', (event) => event.preventDefault());
            document.querySelectorAll('[role="switch"]').forEach((toggle) => {
                toggle.addEventListener('click', () => {
                    const isEnabled = toggle.getAttribute('aria-checked') === 'true';
                    toggle.setAttribute('aria-checked', String(!isEnabled));
                });
            });

            if (passwordInput instanceof HTMLInputElement && passwordEditButton instanceof HTMLButtonElement) {
                passwordEditButton.addEventListener('click', () => {
                    const isEditing = passwordEditButton.dataset.editing === 'true';

                    if (isEditing) {
                        passwordEditButton.dataset.editing = 'false';
                        passwordEditButton.textContent = 'Ganti password';
                        passwordInput.type = 'text';
                        passwordInput.value = '••••••••';
                        passwordInput.readOnly = true;
                        passwordInput.placeholder = '';

                        return;
                    }

                    passwordEditButton.dataset.editing = 'true';
                    passwordEditButton.textContent = 'Batal';
                    passwordInput.type = 'password';
                    passwordInput.value = '';
                    passwordInput.readOnly = false;
                    passwordInput.placeholder = 'Masukkan password baru';
                    passwordInput.focus();
                });
            }

            if (confirmationDialog instanceof HTMLDialogElement
                && saveConfirmationButton instanceof HTMLButtonElement
                && cancelConfirmationButton instanceof HTMLButtonElement
                && confirmSaveButton instanceof HTMLButtonElement
                && saveStatus instanceof HTMLElement) {
                let saveStatusTimeout;

                saveConfirmationButton.addEventListener('click', () => confirmationDialog.showModal());
                cancelConfirmationButton.addEventListener('click', () => confirmationDialog.close());
                confirmationDialog.addEventListener('click', (event) => {
                    if (event.target === confirmationDialog) {
                        confirmationDialog.close();
                    }
                });
                confirmSaveButton.addEventListener('click', () => {
                    confirmationDialog.close();
                    saveStatus.hidden = false;
                    window.clearTimeout(saveStatusTimeout);
                    saveStatusTimeout = window.setTimeout(() => {
                        saveStatus.hidden = true;
                    }, 3000);
                });
            }
        </script>
    </body>
</html>