@php
    $reviews = [
        [
            'number' => '01',
            'name' => 'Kak R. & Mochi',
            'subtitle' => 'Kucing · via WhatsApp',
            'badge' => 'light',
            'messages' => [
                [
                    'type' => 'incoming',
                    'photo' => 'images/landing/review-mochi.png',
                    'photoAlt' => 'Mochi, kucing milik Kak R.',
                    'text' => 'Kak, Mochi udah sampai rumah. Wangi banget, bulunya lembut 🐱',
                    'time' => '09.42',
                ],
                [
                    'type' => 'outgoing',
                    'text' => 'Senang dengarnya, kak! Ditunggu jadwal berikutnya ya 🐾',
                    'time' => '09.44',
                ],
                [
                    'type' => 'incoming',
                    'text' => 'Siap, bulan depan booking lagi!',
                    'time' => '09.45',
                ],
            ],
        ],
        [
            'number' => '02',
            'name' => 'Kak D. & Bruno',
            'subtitle' => 'Anjing · via WhatsApp',
            'badge' => 'dark',
            'messages' => [
                [
                    'type' => 'incoming',
                    'text' => 'Tadi booking lewat web, ternyata gampang. Langsung kelihatan jam yang masih kosong.',
                    'time' => '15.16',
                ],
                [
                    'type' => 'outgoing',
                    'text' => 'Siap kak, DP sudah kami terima. Sampai ketemu Sabtu jam 10 ya!',
                    'time' => '15.19',
                ],
                [
                    'type' => 'incoming',
                    'text' => 'Oke kak, makasih 🙏',
                    'time' => '15.20',
                ],
            ],
        ],
        [
            'number' => '03',
            'name' => 'Kak S. & Kiko',
            'subtitle' => 'Anjing · via WhatsApp',
            'badge' => 'light',
            'messages' => [
                [
                    'type' => 'incoming',
                    'photo' => 'images/landing/review-kiko.png',
                    'photoAlt' => 'Kiko, anjing milik Kak S.',
                    'text' => 'Pakannya udah sampai, kak. Cepet banget, makasih gratis ongkirnya!',
                    'time' => '13.02',
                ],
                [
                    'type' => 'outgoing',
                    'text' => 'Sama-sama kak, semoga Kiko suka 😊',
                    'time' => '13.03',
                ],
                [
                    'type' => 'incoming',
                    'text' => 'Pasti langganan di sini terus',
                    'time' => '13.04',
                ],
            ],
        ],
    ];
@endphp

<section id="reviews" aria-labelledby="reviews-title" class="bg-bg-page">
    <div class="mx-auto max-w-[1200px] pt-12 pb-16 md:pt-16 md:pb-24">
        <header class="flex flex-col items-center gap-3 text-center">
            <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-secondary">
                APA YANG MEREKA KATAKAN TENTANG HUGO?
            </p>
            <h2 id="reviews-title" class="font-display text-mobile-h1 font-extrabold leading-tight text-text-primary md:text-desktop-h2">
                Cerita kecil dari pawrents Hugo
            </h2>
            <p class="max-w-2xl text-mobile-body-m leading-[1.5] text-text-secondary md:text-desktop-body-m">
                Setiap anabul punya ceritanya sendiri setelah pulang dari sini.
            </p>
        </header>

        <div class="mt-10 grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            @foreach ($reviews as $review)
                <article aria-label="Testimoni {{ $review['name'] }}" class="overflow-hidden rounded-2xl border border-border-default bg-bg-surface">
                    <header class="flex items-center gap-3 border-b border-border-default bg-bg-surface px-5 py-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full text-ui-label font-bold {{ $review['badge'] === 'dark' ? 'bg-bg-inverse text-text-inverse' : 'bg-action-primary/25 text-text-primary' }}">
                            {{ $review['number'] }}
                        </span>
                        <div class="min-w-0">
                            <h3 class="font-display text-mobile-body-m font-bold leading-tight text-text-primary">
                                {{ $review['name'] }}
                            </h3>
                            <p class="mt-1 text-ui-caption text-text-secondary">
                                {{ $review['subtitle'] }}
                            </p>
                        </div>
                    </header>

                    <div class="flex flex-col gap-3 bg-bg-muted p-4 sm:p-5">
                        @foreach ($review['messages'] as $message)
                            @php($isOutgoing = $message['type'] === 'outgoing')
                            <div class="max-w-[88%] rounded-2xl px-3 py-2.5 {{ $isOutgoing ? 'self-end rounded-tr-md bg-action-primary text-action-on-primary' : 'self-start rounded-tl-md border border-border-default bg-bg-page text-text-primary' }}">
                                @if (isset($message['photo']))
                                    <img
                                        src="{{ asset($message['photo']) }}"
                                        alt="{{ $message['photoAlt'] }}"
                                        loading="lazy"
                                        decoding="async"
                                        class="mb-2 h-36 w-full rounded-xl bg-bg-page object-cover sm:h-40"
                                    >
                                @endif

                                <p class="text-mobile-body-m leading-[1.4]">
                                    {{ $message['text'] }}
                                </p>
                                <p class="mt-2 text-right text-ui-caption {{ $isOutgoing ? 'text-action-on-primary/70' : 'text-text-secondary' }}">
                                    {{ $message['time'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8 flex flex-col items-center gap-2 text-center">
            <p class="text-ui-caption leading-[1.5] text-text-secondary">
                * Nama dan nomor telepon disamarkan demi privasi. Seluruh testimoni ditampilkan atas izin pelanggan.
            </p>
            <a
                href="https://wa.me/6281286661860"
                target="_blank"
                rel="noopener noreferrer"
                class="text-ui-label font-bold text-text-primary underline underline-offset-4 transition-colors hover:text-text-accent"
            >
                Sudah pernah ke Hugo? Ceritain pengalamanmu lewat WhatsApp ↗
            </a>
        </div>
    </div>
</section>