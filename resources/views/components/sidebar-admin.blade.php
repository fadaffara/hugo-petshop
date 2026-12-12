@props([
    'activeItem' => 'Beranda',
    'name' => 'Julio Adinugroho',
    'subtitle' => 'Keluar',
    'avatar' => 'images/design-system/avatar.png',
])

@php
    $resolvedActiveItem = match (true) {
        request()->routeIs('admin.dashboard') => 'Beranda',
        request()->routeIs('admin.pelanggan.*') => 'Pelanggan',
        request()->routeIs('admin.health-report.*') => 'Health Report',
        default => $activeItem,
    };

    $sections = [
        [
            'items' => [
                ['label' => 'Beranda', 'icon' => 'house.svg', 'href' => route('admin.dashboard')],
                ['label' => 'Reservasi', 'icon' => 'calendar.svg', 'count' => (string) \App\Models\Reservation::whereIn('status', ['menunggu_pembayaran', 'menunggu_verifikasi'])->count(), 'href' => route('admin.reservasi.index')],
                ['label' => 'Jadwal & Kuota', 'icon' => 'calendar-dots.svg', 'href' => route('admin.jadwal.index')],
                ['label' => 'Health Report', 'icon' => 'clipboard-text.svg', 'href' => route('admin.health-report.index')],
                ['label' => 'Pelanggan', 'icon' => 'user.svg', 'href' => route('admin.pelanggan.index')],
            ],
        ],
        [
            'label' => 'KONTEN',
            'items' => [
                ['label' => 'Galeri Fasilitas', 'icon' => 'image-square.svg', 'href' => route('admin.galeri.index')],
                ['label' => 'Paket & Harga', 'icon' => 'tag.svg', 'href' => route('admin.paket.index')],
            ],
        ],
        [
            'label' => 'LAINNYA',
            'items' => [
                ['label' => 'Pengaturan', 'icon' => 'gear-six.svg', 'href' => route('admin.pengaturan.index')],
            ],
        ],
    ];

    $logoutAction = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '#';
@endphp

<aside {{ $attributes->class(['sticky top-0 flex h-screen w-60 shrink-0 flex-col gap-1 overflow-y-auto border-r border-border-default bg-bg-surface px-4 py-5']) }}>
    <a href="{{ url('/') }}" title="Ke halaman depan Hugo Petshop" class="mb-4 flex shrink-0 items-center gap-3 overflow-hidden rounded-md px-2 py-1 transition-colors hover:bg-bg-muted focus-visible:outline-2 focus-visible:outline-border-strong">
        <span class="relative size-9 shrink-0 overflow-hidden rounded-pill bg-action-primary">
            <img
                src="{{ asset('images/design-system/logo.jpg') }}"
                alt=""
                class="absolute left-[-29.09%] top-[-25.43%] h-[138.73%] max-w-none w-[158.18%]"
            >
        </span>
        <span class="flex min-w-0 flex-col overflow-hidden whitespace-nowrap">
            <span class="text-dashboard-section-title font-semibold leading-[1.35] text-text-primary">Hugo Petshop</span>
            <span class="text-dashboard-label font-medium leading-[1.4] text-text-tertiary">Admin</span>
        </span>
    </a>

    @foreach ($sections as $section)
        @if (isset($section['label']))
            <p class="shrink-0 px-3 pb-2 pt-6 text-ui-eyebrow font-bold uppercase leading-none tracking-ui-eyebrow text-text-tertiary">
                {{ $section['label'] }}
            </p>
        @endif

        @foreach ($section['items'] as $item)
            <x-sidebar-item
                :label="$item['label']"
                :href="$item['href'] ?? '#'"
                :state="$resolvedActiveItem === $item['label'] ? 'active' : 'default'"
                :show-count="isset($item['count'])"
                :count="$item['count'] ?? '4'"
            >
                <x-slot:icon>
                    <img src="{{ asset('images/design-system/' . $item['icon']) }}" alt="">
                </x-slot:icon>
            </x-sidebar-item>
        @endforeach
    @endforeach

    <div class="mt-auto flex w-full items-center gap-3 overflow-hidden rounded-md border border-border-default p-3">
        <img src="{{ asset($avatar) }}" alt="" class="size-8 shrink-0 rounded-full">
        <span class="flex min-w-0 flex-col overflow-hidden whitespace-nowrap">
            <span class="text-dashboard-body-strong font-semibold leading-[1.5] text-text-primary">{{ $name }}</span>
            <form method="POST" action="{{ $logoutAction }}">
                @csrf
                <button
                    type="submit"
                    class="cursor-pointer text-left text-dashboard-label font-medium leading-[1.4] text-text-tertiary transition-colors hover:text-status-cancelled-fg"
                >
                    {{ $subtitle }}
                </button>
            </form>
        </span>
    </div>
</aside>