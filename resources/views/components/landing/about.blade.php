<section
    id="cerita-hugo"
    aria-labelledby="about-title"
    class="mx-auto flex w-full max-w-[1272px] flex-col items-center gap-10 py-16 text-center md:py-10"
>
    <div class="flex w-full flex-col items-center gap-10">
        <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-primary">
            CERITA HUGO
        </p>

        <h2 id="about-title" class="w-full space-y-3 md:space-y-6">
            <span class="block text-mobile-h2 font-bold leading-[1.1] tracking-tight text-text-secondary md:text-desktop-h2">
                Hadir di Purwokerto sejak 2023,
                <span class="mx-1 inline-flex h-8 w-[5.5rem] align-middle overflow-hidden rounded-pill border-4 border-border-strong bg-bg-muted md:h-12 md:w-[8.6875rem]">
                    @if (file_exists(public_path('images/landing/about-dog.png')))
                        <img
                            src="{{ asset('images/landing/about-dog.png') }}"
                            alt=""
                            class="size-full object-cover"
                            loading="lazy"
                            decoding="async"
                        >
                    @else
                        <span class="grid size-full place-items-center bg-brand-yellow-50 text-ui-caption font-semibold text-text-accent">
                            HUGO
                        </span>
                    @endif
                </span>
                <span class="whitespace-nowrap font-display text-mobile-h2 font-extrabold leading-[1.05] tracking-tight text-text-accent md:text-desktop-h1">
                    Hugo Petshop
                </span>
            </span>

            <span class="block text-mobile-h2 font-bold leading-[1.1] tracking-tight text-text-primary md:text-desktop-h2">
                merupakan pusat kebutuhan dan layanan perawatan hewan
            </span>

            <span class="block text-mobile-h2 font-bold leading-[1.1] tracking-tight text-text-primary md:text-desktop-h2">
                <span class="font-display font-extrabold text-text-accent md:text-desktop-h1 md:leading-[1.05]">
                    <span class="whitespace-nowrap text-status-approved-fg">yang lengkap</span>
                </span>
                <span class="mx-1 inline-flex h-10 w-[5.5rem] align-middle overflow-hidden rounded-pill border-4 border-border-strong bg-bg-muted md:h-[4.6875rem] md:w-[10.125rem]">
                    @if (file_exists(public_path('images/landing/about-cat.png')))
                        <img
                            src="{{ asset('images/landing/about-cat.png') }}"
                            alt=""
                            class="size-full object-cover object-[50%_25%]"
                            loading="lazy"
                            decoding="async"
                        >
                    @else
                        <span class="grid size-full place-items-center bg-brand-yellow-50 text-ui-caption font-semibold text-text-accent">
                            PET
                        </span>
                    @endif
                </span>
                <span class="whitespace-nowrap font-display font-extrabold text-status-approved-fg md:text-desktop-h1 md:leading-[1.05]">
                    dan tepercaya
                </span>
                <span class="whitespace-nowrap"> untuk mendampingi</span>
            </span>

            <span class="block text-mobile-h2 leading-[1.1] tracking-tight md:text-desktop-h2">
                <span class="whitespace-nowrap font-display font-extrabold text-text-tertiary md:text-desktop-h1 md:leading-[1.05]">
                    setiap langkah
                </span>
                <span class="whitespace-nowrap font-bold text-text-accent"> Sahabat berbulumu</span>
            </span>
        </h2>
    </div>

    <div class="flex items-center justify-center gap-3.5 text-left">
        <span class="grid size-[58px] shrink-0 place-items-center overflow-hidden rounded-full border-2 border-action-primary bg-brand-yellow-50">
            @if (file_exists(public_path('images/landing/about-owner-avatar.png')))
                <img
                    src="{{ asset('images/landing/about-owner-avatar.png') }}"
                    alt="Owner Hugo Petshop"
                    class="size-full object-cover"
                    loading="lazy"
                    decoding="async"
                >
            @else
                <span class="text-ui-label font-bold text-text-accent">JA</span>
            @endif
        </span>

        <div class="flex flex-col">
            <p class="text-mobile-body-l font-bold leading-[1.6] text-text-primary md:text-desktop-body-l">
                Julio Adinugroho
            </p>
            <p class="text-mobile-body-m leading-[1.6] text-text-primary md:text-desktop-body-l">
                Owner Hugo Petshop
            </p>
        </div>
    </div>
</section>
