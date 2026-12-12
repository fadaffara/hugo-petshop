<section class="mx-auto w-full max-w-[1272px] pb-16 pt-8 text-text-primary sm:pt-12 lg:pb-10">
    <div class="mx-auto flex max-w-[908px] flex-col items-center gap-10 text-center">
        <div class="flex w-full flex-col items-center gap-10">
            <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-primary">
                PETSHOP &amp; GROOMING PURWOKERTO
            </p>
            <h1 class="w-full font-display text-mobile-display font-extrabold leading-[1.05] tracking-mobile-display md:text-display md:leading-[1.02] md:tracking-display">
                <span class="block">Soft touches, healthy paws,</span>
                <span class="block">and hearts full of joy.</span>
            </h1>
        </div>

        <p class="max-w-[872px] text-mobile-body-l leading-[1.6] text-text-primary md:text-desktop-body-l">
            Thoughtful grooming and digital health tracking crafted to keep your little companion healthy, clean, and endlessly happy.
        </p>

        <div class="flex flex-wrap items-center justify-center gap-3 sm:gap-5">
            <x-button href="#layanan">Lihat layanan</x-button>
            <x-button href="#fasilitas" variant="ghost" class="bg-bg-muted transition-colors duration-200 hover:!bg-action-secondary hover:!text-action-on-secondary">Lihat fasilitas</x-button>
        </div>
    </div>

    <div class="relative mx-auto mb-6 mt-10 w-full max-w-[1272px]">
        <svg class="pointer-events-none absolute size-0" aria-hidden="true" focusable="false">
            <defs>
                <clipPath id="hero-organic-shape" clipPathUnits="objectBoundingBox">
                    <path d="M .01 .01 C .03 0 .05 .02 .09 .01 C .11 0 .13 .02 .17 .01 C .19 0 .21 .02 .25 .01 C .27 0 .29 .02 .33 .01 C .35 0 .37 .02 .41 .01 C .43 0 .45 .02 .49 .01 C .51 0 .53 .02 .57 .01 C .59 0 .61 .02 .65 .01 C .67 0 .69 .02 .73 .01 C .75 0 .77 .02 .81 .01 C .83 0 .85 .02 .89 .01 C .91 0 .93 .02 .97 .01 C .98 0 .98 .02 .99 .01 C .994 .03 .986 .05 .99 .13 C .994 .15 .986 .17 .99 .25 C .994 .27 .986 .29 .99 .37 C .994 .39 .986 .41 .99 .49 C .994 .51 .986 .53 .99 .61 C .994 .63 .986 .65 .99 .73 C .994 .75 .986 .77 .99 .85 C .994 .87 .986 .89 .99 .97 C .97 1 .95 .98 .91 .99 C .89 1 .87 .98 .83 .99 C .81 1 .79 .98 .75 .99 C .73 1 .71 .98 .67 .99 C .65 1 .63 .98 .59 .99 C .57 1 .55 .98 .51 .99 C .49 1 .47 .98 .43 .99 C .41 1 .39 .98 .35 .99 C .33 1 .31 .98 .27 .99 C .25 1 .23 .98 .19 .99 C .17 1 .15 .98 .11 .99 C .09 1 .07 .98 .03 .99 C .02 1 .01 .98 .01 .97 C .006 .95 .014 .93 .01 .85 C .006 .83 .014 .81 .01 .73 C .006 .71 .014 .69 .01 .61 C .006 .59 .014 .57 .01 .49 C .006 .47 .014 .45 .01 .37 C .006 .35 .014 .33 .01 .25 C .006 .23 .014 .21 .01 .13 C .006 .11 .014 .09 .01 .01 Z" />
                </clipPath>
            </defs>
        </svg>

        <div class="relative h-[clamp(14rem,36vw,28.625rem)]">
            <div class="hero-organic-shape hero-organic-shadow absolute inset-0 bg-action-primary"></div>
            <div class="hero-organic-shape absolute inset-[10px] overflow-hidden bg-bg-muted">
                @if (file_exists(public_path('images/landing/hero-puppies.png')))
                    <img
                        src="{{ asset('images/landing/hero-puppies.png') }}"
                        alt="A group of fluffy puppies relaxing together"
                        class="size-full object-cover"
                        fetchpriority="high"
                    >
                @else
                    <div class="grid size-full place-items-center bg-bg-muted p-8">
                        <p class="max-w-sm text-center text-mobile-body-m font-medium text-text-secondary">
                            A happy pack of puppies will be here soon.
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <div class="absolute -bottom-6 left-1/2 z-10 flex w-max max-w-[calc(100%-1rem)] -translate-x-1/2 flex-wrap justify-center gap-2 rounded-2xl border-2 border-border-strong bg-bg-muted p-2 sm:gap-3 md:flex-nowrap md:gap-[22px] md:rounded-pill md:px-[30px] md:py-3">
            <span class="inline-flex h-10 cursor-default select-none items-center justify-center whitespace-nowrap rounded-pill bg-action-secondary px-4 text-ui-button-sm font-semibold leading-none text-action-on-secondary">
                Grooming
            </span>
            <span class="inline-flex h-10 cursor-default select-none items-center justify-center whitespace-nowrap rounded-pill border-[1.5px] border-border-strong px-4 text-ui-button-sm font-semibold leading-none text-text-primary">
                Penitipan
            </span>
            <span class="inline-flex h-10 cursor-default select-none items-center justify-center whitespace-nowrap rounded-pill border-[1.5px] border-border-strong px-4 text-ui-button-sm font-semibold leading-none text-text-primary">
                Produk &amp; Pakan
            </span>
            <span class="inline-flex h-10 cursor-default select-none items-center justify-center whitespace-nowrap rounded-pill bg-action-primary px-4 text-ui-button-sm font-semibold leading-none text-action-on-primary">
                Gratis Ongkir Purwokerto
            </span>
        </div>
    </div>
</section>