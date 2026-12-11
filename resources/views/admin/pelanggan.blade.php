<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Data Pelanggan' }} — Hugo Petshop</title>
    <x-favicon />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@500,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg-page font-sans text-text-primary antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Sidebar Admin --}}
        <x-sidebar-admin active-item="Data Pelanggan" />

        {{-- Konten Utama --}}
        <div class="flex-1 px-6 py-6 sm:px-8 lg:px-10 lg:py-8">
            {{-- Top Bar Tanggal --}}
            <div class="flex items-center justify-between">
                <div class="inline-flex items-center gap-2 text-ui-label font-medium text-text-secondary">
                    <svg class="h-4 w-4 text-text-tertiary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="2.5" />
                        <path d="M16 2v4M8 2v4M3 10h18" />
                    </svg>
                    <span>{{ $currentDate ?? now()->locale('id')->translatedFormat('l, j F Y') }}</span>
                </div>
            </div>

            {{-- Header Halaman --}}
            <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="font-display text-dashboard-page-title font-bold tracking-dashboard-page-title text-text-primary">
                        Data Pelanggan
                    </h1>
                    <p class="mt-1 text-dashboard-body text-text-secondary">
                        Daftar akun pelanggan terdaftar beserta informasi anabul milik mereka.
                    </p>
                </div>
            </header>

            {{-- Ringkasan Statistik --}}
            <section class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <article class="rounded-2xl border border-border-default bg-bg-surface p-5">
                    <p class="text-dashboard-label font-medium text-text-secondary">Total Pelanggan</p>
                    <p class="mt-2 font-display text-dashboard-page-title font-bold text-text-primary">
                        {{ $totalPelanggan }}
                    </p>
                </article>

                <article class="rounded-2xl border border-border-default bg-bg-surface p-5">
                    <p class="text-dashboard-label font-medium text-text-secondary">Total Anabul Terdaftar</p>
                    <p class="mt-2 font-display text-dashboard-page-title font-bold text-text-primary">
                        {{ $totalAnabul }}
                    </p>
                </article>

                <article class="rounded-2xl border border-border-default bg-bg-surface p-5">
                    <p class="text-dashboard-label font-medium text-text-secondary">Pelanggan Baru Bulan Ini</p>
                    <p class="mt-2 font-display text-dashboard-page-title font-bold text-text-primary">
                        {{ $pelangganBaruBulanIni }}
                    </p>
                </article>
            </section>

            {{-- Pencarian & Tabel Pelanggan --}}
            <section class="mt-6 rounded-2xl border border-border-default bg-bg-surface p-6">
                <form method="GET" action="{{ route('admin.pelanggan.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <input
                            type="text"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nama, email, atau nomor HP pelanggan..."
                            class="w-full rounded-xl border border-border-default bg-bg-surface px-4 py-2.5 text-dashboard-body text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center gap-2">
                        <x-button type="submit" variant="primary">
                            Cari
                        </x-button>

                        @if ($search !== '')
                            <a
                                href="{{ route('admin.pelanggan.index') }}"
                                class="inline-flex h-11 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                @if ($customers->isEmpty())
                    <div class="mt-6 rounded-xl border border-dashed border-border-default bg-bg-subtle/50 p-8 text-center">
                        <p class="font-display text-dashboard-body-strong font-bold text-text-primary">
                            Belum ada data pelanggan ditemukan
                        </p>
                        <p class="mt-1 text-dashboard-label text-text-secondary">
                            {{ $search !== '' ? 'Coba gunakan kata kunci pencarian yang lain.' : 'Akun pelanggan yang mendaftar akan otomatis muncul di sini.' }}
                        </p>
                    </div>
                @else
                    <div class="mt-6 overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-border-default text-dashboard-label font-semibold text-text-secondary">
                                    <th class="pb-3 pr-4">Pelanggan</th>
                                    <th class="pb-3 pr-4">Kontak</th>
                                    <th class="pb-3 pr-4">Anabul Terdaftar</th>
                                    <th class="pb-3 pr-4">Bergabung</th>
                                    <th class="pb-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-default text-dashboard-body">
                                @foreach ($customers as $customer)
                                    @php
                                        $phone = data_get($customer, 'phone');
                                    @endphp
                                    <tr class="align-top transition hover:bg-bg-subtle/40">
                                        <td class="py-4 pr-4">
                                            <div class="flex items-center gap-3">
                                                <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-yellow-100 font-display text-dashboard-body-strong font-bold text-text-accent">
                                                    {{ strtoupper(mb_substr($customer->name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <p class="font-display text-dashboard-body-strong font-bold text-text-primary">
                                                        {{ $customer->name }}
                                                    </p>
                                                    <p class="text-ui-caption text-text-tertiary">
                                                        ID #{{ str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT) }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="py-4 pr-4">
                                            <p class="text-dashboard-body text-text-primary">{{ $customer->email }}</p>
                                            <p class="mt-0.5 text-dashboard-label text-text-secondary">
                                                {{ $phone ?: 'No. HP belum diisi' }}
                                            </p>
                                        </td>

                                        <td class="py-4 pr-4">
                                            @if ($customer->pets->isEmpty())
                                                <span class="inline-flex rounded-pill bg-bg-subtle px-3 py-1 text-ui-caption font-medium text-text-tertiary">
                                                    Belum ada anabul
                                                </span>
                                            @else
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach ($customer->pets->take(3) as $pet)
                                                        <span class="inline-flex items-center rounded-pill bg-brand-yellow-100 px-3 py-1 text-ui-caption font-semibold text-text-accent">
                                                            {{ $pet->name }} ({{ $pet->species }})
                                                        </span>
                                                    @endforeach

                                                    @if ($customer->pets->count() > 3)
                                                        <span class="inline-flex items-center rounded-pill bg-bg-subtle px-2.5 py-1 text-ui-caption font-semibold text-text-secondary">
                                                            +{{ $customer->pets->count() - 3 }} lainnya
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>

                                        <td class="py-4 pr-4 text-dashboard-label text-text-secondary">
                                            {{ $customer->created_at?->locale('id')->translatedFormat('j M Y') ?? '-' }}
                                        </td>

                                        <td class="py-4 text-right">
                                            <button
                                                type="button"
                                                onclick="openCustomerModal({{ $customer->id }})"
                                                class="inline-flex h-9 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-4 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                                            >
                                                Detail
                                            </button>

                                            <template id="customer-detail-{{ $customer->id }}">
                                                <div class="space-y-4 text-left">
                                                    <div class="rounded-xl border border-border-default bg-bg-subtle/60 p-4">
                                                        <p class="font-display text-dashboard-body-strong font-bold text-text-primary">
                                                            {{ $customer->name }}
                                                        </p>
                                                        <p class="mt-0.5 text-dashboard-label text-text-secondary">
                                                            {{ $customer->email }} &middot; {{ $phone ?: 'No. HP belum diisi' }}
                                                        </p>
                                                        <p class="mt-1 text-ui-caption text-text-tertiary">
                                                            Bergabung sejak {{ $customer->created_at?->locale('id')->translatedFormat('j F Y') ?? '-' }}
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <h4 class="text-dashboard-label font-semibold text-text-primary">
                                                            Daftar Anabul ({{ $customer->pets->count() }})
                                                        </h4>

                                                        @if ($customer->pets->isEmpty())
                                                            <p class="mt-2 rounded-xl border border-dashed border-border-default p-4 text-center text-dashboard-label text-text-secondary">
                                                                Pelanggan ini belum mendaftarkan data anabul.
                                                            </p>
                                                        @else
                                                            <div class="mt-2.5 max-h-80 space-y-2.5 overflow-y-auto pr-1">
                                                                @foreach ($customer->pets as $pet)
                                                                    <div class="rounded-xl border border-border-default bg-bg-surface p-3.5">
                                                                        <div class="flex items-center justify-between gap-2">
                                                                            <p class="font-display text-dashboard-body-strong font-bold text-text-primary">
                                                                                {{ $pet->name }}
                                                                            </p>
                                                                            <span class="rounded-pill bg-brand-yellow-100 px-2.5 py-0.5 text-ui-caption font-semibold text-text-accent">
                                                                                {{ $pet->species }} &middot; {{ $pet->gender }}
                                                                            </span>
                                                                        </div>
                                                                        <p class="mt-1 text-dashboard-label text-text-secondary">
                                                                            Ras: {{ $pet->breed }} &middot; Berat: {{ $pet->weight_kg }} kg &middot; Kandang: {{ $pet->hotel_size }}
                                                                        </p>
                                                                        @if (! empty(data_get($pet, 'notes')))
                                                                            <p class="mt-1.5 rounded-lg bg-bg-subtle px-2.5 py-1.5 text-ui-caption text-text-secondary">
                                                                                Catatan: {{ data_get($pet, 'notes') }}
                                                                            </p>
                                                                        @endif
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </template>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($customers->hasPages())
                        <div class="mt-6 border-t border-border-default pt-4">
                            {{ $customers->links() }}
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </div>

    {{-- Modal Detail Pelanggan & Anabul --}}
    <div
        id="customerDetailModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-bg-inverse/50 p-4"
        onclick="if (event.target === this) closeCustomerModal()"
    >
        <div class="w-full max-w-lg rounded-2xl border border-border-default bg-bg-surface p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-border-default pb-4">
                <h3 class="font-display text-dashboard-section-title font-bold text-text-primary">
                    Detail Pelanggan &amp; Anabul
                </h3>
                <button
                    type="button"
                    onclick="closeCustomerModal()"
                    class="flex size-8 items-center justify-center rounded-full text-text-secondary transition hover:bg-bg-subtle hover:text-text-primary"
                    aria-label="Tutup modal"
                >
                    &times;
                </button>
            </div>

            <div id="customerDetailModalBody" class="mt-4"></div>

            <div class="mt-6 flex justify-end border-t border-border-default pt-4">
                <button
                    type="button"
                    onclick="closeCustomerModal()"
                    class="inline-flex h-10 items-center justify-center rounded-pill border border-border-strong bg-bg-surface px-5 text-ui-button-sm font-semibold text-text-primary transition hover:bg-bg-subtle"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        function openCustomerModal(customerId) {
            const template = document.getElementById('customer-detail-' + customerId);
            const modal = document.getElementById('customerDetailModal');
            const body = document.getElementById('customerDetailModalBody');
            if (!template || !modal || !body) return;

            body.innerHTML = '';
            body.appendChild(template.content.cloneNode(true));
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeCustomerModal() {
            const modal = document.getElementById('customerDetailModal');
            if (!modal) return;

            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</body>
</html>