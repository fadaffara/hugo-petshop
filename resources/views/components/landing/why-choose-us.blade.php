@php
    $whySteps = [
        'Skrining & cek kesehatan awal',
        'Pelayanan sesuai SOP',
        'Laporan kesehatan setelah layanan',
        'Tips perawatan di rumah',
        'Konsultasi lanjutan via WhatsApp',
    ];

    $reportCards = [
        [
            'image' => 'images/landing/report-card-1.png',
            'alt' => 'Healthy Report Card Garry - Munchkin Cat',
        ],
        [
            'image' => 'images/landing/report-card-2.png',
            'alt' => 'Healthy Report Card Golden Retriever',
        ],
        [
            'image' => 'images/landing/report-card-3.png',
            'alt' => 'Healthy Report Card Beagle',
        ],
    ];
@endphp

<section
    id="kenapa-pilih-hugo"
    aria-labelledby="why-choose-us-title"
    class="relative left-1/2 right-1/2 mt-20 -ml-[50vw] -mr-[50vw] w-screen overflow-hidden bg-bg-inverse pb-0 md:mt-28"
>
    <div class="relative isolate bg-linear-to-b from-bg-inverse to-bg-inverse-raised">
        <div class="relative mx-auto max-w-[1272px] px-4 pt-10 sm:px-6 md:min-h-[760px] md:pt-12 lg:px-10">
            <p class="text-center text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-inverse-secondary">
                KENAPA PILIH HUGO?
            </p>

            <div class="mt-10 md:mt-14 md:max-w-[494px]">
                <div class="flex flex-col gap-5">
                    <div class="flex flex-col gap-4">
                        <h2 id="why-choose-us-title" class="font-display text-mobile-h1 font-extrabold leading-[1.05] tracking-tight text-action-primary md:text-desktop-h1">
                            <span class="block">Dirawat tuntas,</span>
                            <span class="block">dilaporkan jelas</span>
                        </h2>
                        <p class="max-w-[460px] text-mobile-body-l leading-[1.6] text-text-inverse-secondary md:text-desktop-body-m">
                            Setiap layanan dimulai dari cek kesehatan dan ditutup dengan laporan, supaya kamu tahu persis apa yang sudah dilakukan.
                        </p>
                    </div>

                    <div class="mt-1 flex flex-col gap-3">
                        @foreach ($whySteps as $index => $step)
                            @php
                                $isHighlighted = $loop->first;
                            @endphp
                            <div
                                class="flex min-h-[54px] w-full items-center gap-4 rounded-xl px-4 py-3 select-none {{ $isHighlighted ? 'bg-action-primary text-action-on-primary' : 'bg-bg-surface text-text-primary' }}"
                            >
                                <span
                                    class="grid size-[30px] shrink-0 place-items-center rounded-full text-ui-label font-bold {{ $isHighlighted ? 'bg-bg-inverse text-text-inverse' : 'bg-action-primary text-action-on-primary' }}"
                                >
                                    {{ $index + 1 }}
                                </span>
                                <span class="flex-1 text-left text-mobile-body-m leading-[1.4] sm:text-desktop-body-m {{ $isHighlighted ? 'font-bold' : 'font-medium' }}">
                                    {{ $step }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div
            aria-label="Contoh laporan kesehatan anabul"
            class="relative mx-auto mt-12 flex items-end justify-center px-4 md:absolute md:bottom-0 md:right-0 md:mt-0 md:h-[640px] md:justify-end md:px-0"
        >
            @foreach ($reportCards as $index => $card)
                @if (file_exists(public_path($card['image'])))
                    <div
                        style="z-index: {{ count($reportCards) - $index }};"
                        class="shrink-0 {{ $loop->first ? 'block' : 'hidden md:block md:-ml-[240px]' }}"
                    >
                        <img
                            src="{{ asset($card['image']) }}"
                            alt="{{ $card['alt'] }}"
                            class="block h-auto w-full max-w-[420px] select-none md:h-[640px] md:w-auto md:max-w-none"
                            loading="lazy"
                            decoding="async"
                        >
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>