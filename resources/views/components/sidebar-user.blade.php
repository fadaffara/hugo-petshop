@props([
    'activeItem' => 'Beranda',
    'name' => null,
    'subtitle' => 'Keluar',
    'avatar' => 'images/design-system/avatar.png',
])

@php
    $displayName = $name ?? auth()->user()?->name ?? 'Pelanggan';
    $resolvedActiveItem = request()->routeIs('riwayat.*', 'health-report.*') ? 'Riwayat' : $activeItem;
    $items = [
        [
            'label' => 'Beranda',
            'icon' => 'house.svg',
            'href' => \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#',
        ],
        [
            'label' => 'Anabul Saya',
            'icon' => 'paw-print.svg',
            'href' => route('anabul.index'),
        ],
        [
            'label' => 'Buat Reservasi',
            'icon' => 'calendar-plus.svg',
            'href' => route('grooming.create'),
        ],
        [
            'label' => 'Riwayat',
            'icon' => 'clock.svg',
            'href' => route('riwayat.index'),
        ],
    ];
@endphp

<aside {{ $attributes->class(['sticky top-0 flex h-screen w-60 shrink-0 flex-col gap-1 border-r border-border-default bg-bg-surface px-4 py-5']) }}>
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
            <span class="text-dashboard-label font-medium leading-[1.4] text-text-tertiary">Akun pelanggan</span>
        </span>
    </a>

    @foreach ($items as $item)
        <x-sidebar-item
            :label="$item['label']"
            :href="$item['href']"
            :state="$resolvedActiveItem === $item['label'] ? 'active' : 'default'"
        >
            <x-slot:icon>
                <img src="{{ asset('images/design-system/' . $item['icon']) }}" alt="">
            </x-slot:icon>
        </x-sidebar-item>
    @endforeach

    <div class="mt-auto flex w-full items-center gap-3 overflow-hidden rounded-md border border-border-default p-3">
        <img src="{{ asset($avatar) }}" alt="" class="size-8 shrink-0 rounded-full">
        <div class="flex min-w-0 flex-col overflow-hidden whitespace-nowrap">
            <span class="truncate text-dashboard-body-strong font-semibold leading-[1.5] text-text-primary">
                {{ $displayName }}
            </span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="cursor-pointer text-left text-dashboard-label font-medium leading-[1.4] text-text-tertiary transition hover:text-text-primary"
                >
                    {{ $subtitle }}
                </button>
            </form>
        </div>
    </div>
</aside>