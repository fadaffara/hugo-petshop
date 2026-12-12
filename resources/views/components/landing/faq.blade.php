@props(['setting' => null])

@php
    $waUrl = $setting?->whatsappUrl() ?? 'https://wa.me/6281286661860';

    $faqCategories = [
        'reservasi' => [
            'label' => 'Reservasi & DP (4)',
            'questions' => [
                [
                    'question' => 'Bagaimana cara reservasi grooming?',
                    'answer' => 'Masuk ke akunmu, pilih anabul, layanan, dan jadwal yang masih kosong. Transfer DP sesuai paket lalu upload bukti transfernya. Setelah admin memverifikasi, jadwalmu langsung terkunci.',
                ],
                [
                    'question' => 'Berapa DP yang harus dibayar dan kapan batasnya?',
                    'answer' => 'Nominal DP tertera otomatis saat kamu memilih layanan atau durasi penitipan. Upload bukti transfer maksimal 2 jam setelah pengajuan reservasi agar slot jadwal atau kandang tidak dilepas ke pelanggan lain.',
                ],
                [
                    'question' => 'Bisakah saya mengubah jadwal atau membatalkan?',
                    'answer' => 'Perubahan jadwal (reschedule) bisa diajukan maksimal H-1 sebelum jadwal layanan selama slot pengganti masih tersedia. Untuk pembatalan mendadak di hari H, DP yang sudah masuk tidak dapat dikembalikan.',
                ],
                [
                    'question' => 'Apakah perlu membuat akun untuk reservasi?',
                    'answer' => 'Ya, akun diperlukan agar data profil anabul, riwayat vaksin, status verifikasi DP, serta laporan kesehatan (Healthy Report Card) setelah grooming tersimpan rapi di dashboard-mu.',
                ],
            ],
        ],
        'grooming' => [
            'label' => 'Grooming (2)',
            'questions' => [
                [
                    'question' => 'Apakah anabul dicek kesehatannya dulu sebelum grooming?',
                    'answer' => 'Ya, setiap sesi grooming selalu diawali skrining kondisi telinga, kuku, kulit, dan bulu untuk memastikan anabul dalam kondisi fit serta menentukan penanganan yang paling nyaman.',
                ],
                [
                    'question' => 'Berapa lama proses grooming berlangsung?',
                    'answer' => 'Rata-rata pengerjaan memakan waktu 1,5 hingga 2,5 jam tergantung ukuran tubuh, ketebalan bulu, dan jenis paket yang dipilih. Kamu akan mendapat laporan lengkap begitu anabul selesai dirawat.',
                ],
            ],
        ],
        'pet-hotel' => [
            'label' => 'Pet Hotel (2)',
            'questions' => [
                [
                    'question' => 'Apa saja syarat wajib menitipkan anabul di Pet Hotel?',
                    'answer' => 'Anabul wajib dalam kondisi sehat, sudah divaksin dalam 1 tahun terakhir, serta bebas kutu atau caplak (jika ditemukan kutu saat cek awal, wajib bersedia diberikan obat kutu).',
                ],
                [
                    'question' => 'Apakah pemilik mendapat kabar kondisi anabul selama dititipkan?',
                    'answer' => 'Tentu! Tim kami mengirimkan update video kondisi anabul minimal 1× sehari lewat WhatsApp, lengkap dengan jadwal makan, minum, dan waktu bermain di luar kandang pada pagi serta sore hari.',
                ],
            ],
        ],
        'produk' => [
            'label' => 'Produk & Pengiriman (2)',
            'questions' => [
                [
                    'question' => 'Bagaimana syarat gratis ongkir untuk pembelian pakan & perlengkapan?',
                    'answer' => 'Gratis ongkir berlaku untuk seluruh pengiriman di area Purwokerto tanpa minimum ribet. Cukup kirim daftar pesananmu lewat WhatsApp, tim kami akan konfirmasi stok dan jadwal pengantarannya.',
                ],
                [
                    'question' => 'Apakah produk Hugo Petshop juga tersedia di marketplace?',
                    'answer' => 'Ya, kamu bisa belanja langsung lewat toko resmi Hugo Petshop di Shopee dan TikTok Shop, atau konsultasi kebutuhan pakan dan vitamin yang paling cocok untuk anabulmu via WhatsApp.',
                ],
            ],
        ],
    ];
@endphp

<section
    id="faq"
    data-faq
    aria-labelledby="faq-title"
    class="mx-auto flex w-full max-w-[1200px] scroll-mt-24 flex-col gap-7 pt-6 pb-16 md:pt-8 md:pb-20"
>
    <header class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
        <div>
            <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-primary">
                PERTANYAAN UMUM | FAQ
            </p>
            <h2
                id="faq-title"
                class="mt-3 font-display text-mobile-h1 font-extrabold leading-[1.08] tracking-tight text-text-primary md:text-desktop-h1"
            >
                <span class="block">Hal yang sering di-</span>
                <span class="block">ditanyakan oleh pawrents</span>
            </h2>
        </div>
        <p class="max-w-[410px] text-mobile-body-m leading-[1.6] text-text-secondary md:text-desktop-body-m">
            Buat akun, pilih layanan dan jadwal yang masih kosong, lalu bayar DP dan upload buktinya. Status reservasimu bisa dipantau langsung dari dashboard.
        </p>
    </header>

    <div
        class="flex flex-wrap gap-2.5"
        role="tablist"
        aria-label="Kategori pertanyaan umum"
        data-faq-tablist
    >
        @foreach ($faqCategories as $categoryKey => $category)
            <button
                id="faq-tab-{{ $categoryKey }}"
                type="button"
                role="tab"
                aria-controls="faq-panel-{{ $categoryKey }}"
                aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                tabindex="{{ $loop->first ? '0' : '-1' }}"
                data-faq-tab
                data-faq-category="{{ $categoryKey }}"
                class="inline-flex h-11 items-center justify-center rounded-pill border px-5 text-ui-button-sm font-semibold transition-colors {{ $loop->first ? 'border-transparent bg-action-primary text-action-on-primary' : 'border-border-strong bg-transparent text-text-primary hover:bg-bg-muted' }}"
            >
                {{ $category['label'] }}
            </button>
        @endforeach
    </div>

    <div class="border-t border-border-strong" aria-hidden="true"></div>

    @foreach ($faqCategories as $categoryKey => $category)
        <div
            id="faq-panel-{{ $categoryKey }}"
            role="tabpanel"
            aria-labelledby="faq-tab-{{ $categoryKey }}"
            aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
            tabindex="0"
            data-faq-panel="{{ $categoryKey }}"
            @unless ($loop->first)
                hidden
                inert
            @endunless
        >
            <div class="grid grid-cols-1 gap-x-8 md:grid-cols-2">
                @foreach ($category['questions'] as $questionIndex => $item)
                    @php
                        $isOpen = $loop->parent->first && $questionIndex === 0;
                        $questionId = "faq-question-{$categoryKey}-{$questionIndex}";
                        $answerId = "faq-answer-{$categoryKey}-{$questionIndex}";
                    @endphp

                    <article class="border-b border-border-strong">
                        <button
                            id="{{ $questionId }}"
                            type="button"
                            aria-controls="{{ $answerId }}"
                            aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                            data-faq-question
                            class="flex w-full items-center justify-between gap-5 py-5 text-left"
                        >
                            <span class="text-mobile-body-l font-bold leading-[1.4] text-text-primary md:text-desktop-body-m">
                                {{ $item['question'] }}
                            </span>
                            <span
                                data-faq-icon
                                aria-hidden="true"
                                class="grid size-9 shrink-0 place-items-center rounded-full border border-border-strong text-xl leading-none text-text-primary"
                            >{{ $isOpen ? '−' : '+' }}</span>
                        </button>
                        <div
                            id="{{ $answerId }}"
                            aria-hidden="{{ $isOpen ? 'false' : 'true' }}"
                            data-faq-answer
                            class="grid {{ $isOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0' }} transition-[grid-template-rows,opacity] duration-300 ease-in-out"
                        >
                            <div class="min-h-0 overflow-hidden">
                                <p class="pb-5 pr-14 text-mobile-body-m leading-[1.6] text-text-secondary md:text-desktop-body-m">
                                    {{ $item['answer'] }}
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endforeach

    <aside class="mt-2 flex flex-col items-start justify-between gap-4 rounded-pill border border-dashed border-border-strong px-6 py-4 sm:flex-row sm:items-center">
        <div>
            <h3 class="text-mobile-body-l font-bold leading-[1.4] text-text-primary md:text-desktop-body-m">
                Masih punya pertanyaan terkait Hugo Petshop?
            </h3>
            <p class="text-mobile-body-m leading-[1.6] text-text-secondary md:text-desktop-body-m">
                Hubungi kami untuk pertanyaan lebih lanjut!
            </p>
        </div>
        <x-button
            href="{{ $waUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            variant="marketplace-whatsapp"
            size="sm"
        >
            WhatsApp ↗
        </x-button>
    </aside>
</section>