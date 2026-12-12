@php
    $reservasiUrl = auth()->check()
        ? (auth()->user()->role === 'admin' ? route('admin.galeri.index') : route('dashboard'))
        : route('login');
@endphp

<header data-scroll-spy-header class="sticky top-0 z-40 w-full bg-bg-page/95 px-4 py-3 backdrop-blur-sm sm:px-6 lg:px-10">
    <div class="mx-auto grid max-w-[1272px] grid-cols-[1fr_auto] items-center md:grid-cols-[1fr_auto_1fr]">
        <a href="#top" class="flex items-center gap-2.5 justify-self-start" aria-label="Hugo Petshop home">
            <span class="relative size-9 shrink-0 overflow-hidden rounded-pill bg-action-primary">
                <img
                    src="{{ asset('images/design-system/logo.jpg') }}"
                    alt=""
                    class="absolute left-[-29.09%] top-[-25.43%] h-[138.73%] max-w-none w-[158.18%]"
                >
            </span>
            <span class="whitespace-nowrap font-display text-mobile-h3 font-bold leading-[1.2] text-text-primary sm:text-desktop-h3">
                HUGO PETSHOP
            </span>
        </a>

        <nav class="hidden items-center gap-3 md:flex lg:gap-4" aria-label="Main navigation">
            <a data-scroll-spy-link href="#top" aria-current="page" class="border-b-4 border-action-primary px-3 py-2 text-desktop-body-l font-bold leading-[1.6] text-text-primary transition-colors duration-200 hover:border-action-primary">
                Beranda
            </a>
            <a data-scroll-spy-link href="#layanan" class="border-b-4 border-transparent px-3 py-2 text-desktop-body-l font-normal leading-[1.6] text-text-primary transition-colors duration-200 hover:border-action-primary">
                Layanan
            </a>
            <a data-scroll-spy-link href="#fasilitas" class="border-b-4 border-transparent px-3 py-2 text-desktop-body-l font-normal leading-[1.6] text-text-primary transition-colors duration-200 hover:border-action-primary">
                Fasilitas
            </a>
            <a data-scroll-spy-link href="#faq" class="border-b-4 border-transparent px-3 py-2 text-desktop-body-l font-normal leading-[1.6] text-text-primary transition-colors duration-200 hover:border-action-primary">
                FAQ
            </a>
        </nav>

        <div class="hidden justify-self-end md:block">
            <x-button-tab href="{{ $reservasiUrl }}" class="drop-shadow-cta">Reservasi</x-button-tab>
        </div>

        <details class="relative justify-self-end md:hidden">
            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-pill border border-border-default bg-bg-surface px-3 py-2 text-ui-label font-semibold text-text-primary sm:px-4">
                <span>Menu</span>
                <span class="flex flex-col gap-1" aria-hidden="true">
                    <span class="h-0.5 w-4 rounded-pill bg-text-primary"></span>
                    <span class="h-0.5 w-4 rounded-pill bg-text-primary"></span>
                    <span class="h-0.5 w-4 rounded-pill bg-text-primary"></span>
                </span>
            </summary>
            <div class="absolute right-0 top-full mt-3 w-72 max-w-[calc(100vw-2rem)] rounded-lg border border-border-default bg-bg-surface p-4">
                <nav class="flex flex-col gap-1" aria-label="Mobile navigation">
                    <a data-scroll-spy-link href="#top" aria-current="page" class="block rounded-md border-b-4 border-action-primary px-3 py-2 text-desktop-body-m font-bold text-text-primary transition-colors duration-200 hover:border-action-primary hover:bg-bg-subtle">
                        Beranda
                    </a>
                    <a data-scroll-spy-link href="#layanan" class="block rounded-md border-b-4 border-transparent px-3 py-2 text-desktop-body-m font-normal text-text-primary transition-colors duration-200 hover:bg-bg-subtle">
                        Layanan
                    </a>
                    <a data-scroll-spy-link href="#fasilitas" class="block rounded-md border-b-4 border-transparent px-3 py-2 text-desktop-body-m font-normal text-text-primary transition-colors duration-200 hover:bg-bg-subtle">
                        Fasilitas
                    </a>
                    <a data-scroll-spy-link href="#faq" class="block rounded-md border-b-4 border-transparent px-3 py-2 text-desktop-body-m font-normal text-text-primary transition-colors duration-200 hover:bg-bg-subtle">
                        FAQ
                    </a>
                </nav>
                <div class="mt-4 border-t border-border-default pt-4">
                    <x-button-tab href="{{ $reservasiUrl }}" class="drop-shadow-cta">Reservasi</x-button-tab>
                </div>
            </div>
        </details>
    </div>
</header>