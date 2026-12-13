<?php

use App\Models\Service;
use Illuminate\Support\Str;

test('button components render their selected variants', function () {
    $this->blade(
        '<x-button variant="ghost" size="sm" state="hover">Batal</x-button>'
        .'<x-button variant="step">Tahap aktif</x-button>'
        .'<x-button-tab tab="bottom" state="hover">Reservasi</x-button-tab>'
    )
        ->assertSee('Batal')
        ->assertSee('text-ui-button-sm', false)
        ->assertSee('rounded-md', false)
        ->assertSee('data-tab="bottom"', false)
        ->assertSee('pb-[30px]', false)
        ->assertSee('button-tab-calendar.svg');
});

test('button tab renders as a link when an href is supplied', function () {
    $this->blade('<x-button-tab href="#reservasi">Reservasi</x-button-tab>')
        ->assertSee('<a href="#reservasi"', false)
        ->assertSee('data-tab="right"', false)
        ->assertSee('button-tab-calendar.svg');
});

test('input renders its error state, icon, and helper message', function () {
    $this->blade(
        '<x-input name="email" state="error" :show-helper="true" helper="Email tidak valid" />'
        .'<x-input name="search" :show-trailing="true" />'
    )
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('envelope-error.svg')
        ->assertSee('input-trailing.svg')
        ->assertSee('Email tidak valid');
});

test('reservation status badge renders its semantic state', function () {
    $this->blade('<x-badge-status status="Menunggu Verifikasi" />')
        ->assertSee('bg-status-verifying-bg', false)
        ->assertSee('text-status-verifying-fg', false)
        ->assertSee('Menunggu Verifikasi');
});

test('stat card renders its highlighted appearance', function () {
    $this->blade('<x-stat-card label="Reservasi" value="12" :highlighted="true" />')
        ->assertSee('Reservasi')
        ->assertSee('12')
        ->assertSee('border-border-strong', false);
});

test('sidebar variants render selected items and profile details', function () {
    // Sidebar admin menghitung badge Reservasi dari tabel reservations.
    $this->artisan('migrate');

    $this->blade(
        '<x-sidebar-admin active-item="Reservasi" name="Admin Test" />'
        .'<x-sidebar-user active-item="Riwayat" name="Rina Test" />'
    )
        ->assertSee('aria-current="page"', false)
        ->assertSee('Admin Test')
        ->assertSee('Rina Test')
        ->assertSee('calendar.svg')
        ->assertSee('clock.svg');
});

test('sidebar brand links to the dashboard of its role', function (string $sidebar, string $routeName) {
    // Sidebar admin menghitung badge Reservasi dari tabel reservations.
    $this->artisan('migrate');

    $this->blade($sidebar)
        ->assertSeeInOrder(['<a href="'.route($routeName).'"', 'Hugo Petshop', '</a>'], false);
})->with([
    'admin' => ['<x-sidebar-admin />', 'admin.dashboard'],
    'customer' => ['<x-sidebar-user />', 'dashboard'],
]);

test('admin topbar renders its date without a notification bell', function () {
    $this->blade('<x-admin-topbar date="Selasa, 17 November 2026" />')
        ->assertSee('Selasa, 17 November 2026')
        ->assertDontSee('Notifikasi');
});

test('welcome page renders the About Us story, images, and attribution', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('CERITA HUGO')
        ->assertSee('Hadir di Purwokerto sejak 2023,')
        ->assertSee('merupakan pusat kebutuhan dan layanan perawatan hewan')
        ->assertSee('dan tepercaya')
        ->assertSee('Sahabat berbulumu')
        ->assertSee('about-dog.png')
        ->assertSee('about-cat.png')
        ->assertSee('about-owner-avatar.png')
        ->assertSee('Julio Adinugroho')
        ->assertSee('Owner Hugo Petshop');
});

test('welcome page renders the responsive Services section and marketplace actions', function () {
    // Daftar layanan & harga dibaca dari paket aktif di tabel services.
    $this->artisan('migrate');
    Service::create(['name' => 'Cukur bulu (belum mandi)', 'category' => 'grooming', 'target_pet' => 'Anjing & Kucing', 'price' => 75000, 'dp_amount' => 20000, 'is_active' => true]);
    Service::create([
        'name' => 'Pet Hotel',
        'category' => 'pet-hotel',
        'target_pet' => 'Anjing & Kucing',
        'price' => 40000,
        'price_cat' => 45000,
        'price_dog_small' => 40000,
        'price_dog_medium' => 60000,
        'price_dog_large' => 80000,
        'dp_amount' => 25000,
        'is_active' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('id="layanan"', false)
        ->assertSee('LAYANAN HUGO')
        ->assertSee('Perawatan yang pas untuk setiap anabul.')
        ->assertSee('Buat akun, pilih layanan, cek jadwal yang masih kosong, lalu kirim reservasi.')
        ->assertSee('Mandi, bersih-bersih, dan rapi lagi, ditangani pelan-pelan supaya anabul tetap nyaman.')
        ->assertSee('Titip anabul saat kamu bepergian. Ada waktu main pagi &amp; sore.', false)
        ->assertSee('Skrining sebelum grooming')
        ->assertSee('75.000')
        ->assertSee('40.000/')
        ->assertSee('Pakan dan Perlengkapan Hewan')
        ->assertSee('gratis ongkir untuk area Purwokerto.')
        ->assertSee('Shopee')
        ->assertSee('TikTok Shop')
        ->assertSee('WhatsApp')
        ->assertSee('services-marketplace.png')
        ->assertSee('services-plus.svg')
        ->assertSee('services-minus.svg')
        ->assertSee('services-check.svg')
        ->assertSee('services-info.svg')
        ->assertSee('bg-marketplace-shopee', false)
        ->assertSee('bg-marketplace-whatsapp', false)
        ->assertSee('data-service-toggle', false)
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('service-grooming-panel', false)
        ->assertSee('service-hotel-panel', false)
        ->assertSee('DAFTAR HARGA')
        ->assertSee('Cukur bulu (belum mandi)')
        ->assertSee('HARGA PER HARI')
        ->assertSee('di bawah 4 kg')
        ->assertSee('4 – 10 kg')
        ->assertSee('di atas 10 kg')
        ->assertSee('45.000')
        ->assertSee('Tempat makan &amp; minum', false)
        ->assertSee('Update video 1× sehari')
        ->assertSee('Tidak ada kutu atau caplak. Kalau ada, wajib bersedia diberi obat kutu.')
        ->assertSee('Lihat jadwal kosong')
        ->assertSee('Reservasi grooming')
        ->assertSee('Cek kandang kosong')
        ->assertSee('Reservasi Pet Hotel')
        ->assertSee('DP Rp 20.000 untuk mengunci jadwal. Sisanya dibayar di tempat.')
        ->assertSee('DP Rp 25.000 untuk mengunci kandang. Sisanya dibayar saat penjemputan.');
});

test('welcome page renders the Fasilitas gallery with its default categories and modal', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('id="fasilitas"', false)
        ->assertSee('scroll-mt-24', false)
        ->assertSee('Fasilitas Hugo')
        ->assertSee('Grooming (3)')
        ->assertSee('Pet Hotel (2)')
        ->assertSee('Toko (2)')
        ->assertSee('Lihat semua foto (7)')
        ->assertSee('7 DARI 7 DITAMPILKAN')
        ->assertSee('01 · GROOMING')
        ->assertSee('Ruang grooming yang bersih, aman, dan nyaman.')
        ->assertSee('Setiap area dirancang supaya anabul tenang dan tim kami bisa bekerja sesuai SOP dari awal sampai akhir layanan.')
        ->assertSee('Ruang steril &amp; sterilizer room', false)
        ->assertSee('Pengerjaan efisien dan sesuai dengan riwayat anabul')
        ->assertSee('Booking cepat, tanpa ribet, cukup pilih tanggal dan bayar!')
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('gallery-cover.png')
        ->assertSee('gallery-grooming-2.png')
        ->assertSee('gallery-pet-hotel-1.png')
        ->assertSee('gallery-toko-2.png')
        ->assertSee('gallery-arrow-left.svg')
        ->assertSee('gallery-arrow-right.svg')
        ->assertSee('gallery-check.svg');
});

test('gallery renders a collection of photo records with dynamic category and modal counts', function () {
    $galleryRows = collect([
        [
            'category' => 'toko',
            'image' => 'images/landing/gallery-toko-1.png',
            'alt' => 'Tampak depan toko Hugo Petshop',
        ],
        [
            'category' => 'toko',
            'image' => 'images/landing/gallery-toko-2.png',
            'alt' => 'Rak pakan dan perlengkapan hewan di Hugo Petshop',
        ],
    ]);

    $this->blade('<x-landing.gallery :galleries="$galleryRows" />', ['galleryRows' => $galleryRows])
        ->assertSee('Toko (2)')
        ->assertSee('Lihat semua foto (2)')
        ->assertSee('2 DARI 2 DITAMPILKAN')
        ->assertSee('03 · TOKO')
        ->assertSee('Pilih kebutuhan harian anabul dengan lebih mudah.')
        ->assertSee('data-gallery-category="toko"', false);
});

test('welcome page renders the static Why Choose Us steps and report card deck', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('id="kenapa-pilih-hugo"', false)
        ->assertSee('relative left-1/2 right-1/2 mt-20 -ml-[50vw] -mr-[50vw] w-screen', false)
        ->assertSee('overflow-x-hidden', false)
        ->assertSee('mt-20 -ml-[50vw] -mr-[50vw] w-screen overflow-hidden bg-bg-inverse pb-0 md:mt-28', false)
        ->assertSee('pt-10 sm:px-6 md:min-h-[760px] md:pt-12', false)
        ->assertSee('KENAPA PILIH HUGO?')
        ->assertSee('Dirawat tuntas,')
        ->assertSee('dilaporkan jelas')
        ->assertSee('Setiap layanan dimulai dari cek kesehatan dan ditutup dengan laporan, supaya kamu tahu persis apa yang sudah dilakukan.')
        ->assertSee('Skrining &amp; cek kesehatan awal', false)
        ->assertSee('Pelayanan sesuai SOP')
        ->assertSee('Laporan kesehatan setelah layanan')
        ->assertSee('Tips perawatan di rumah')
        ->assertSee('Konsultasi lanjutan via WhatsApp')
        ->assertSee('bg-action-primary text-action-on-primary', false)
        ->assertSee('bg-bg-surface text-text-primary', false)
        ->assertSee('md:-ml-[240px]', false)
        ->assertSee('report-card-1.png')
        ->assertSee('report-card-2.png')
        ->assertSee('report-card-3.png');

    $sectionMarkup = Str::of($response->getContent())
        ->after('<section id="kenapa-pilih-hugo"')
        ->before('</section>')
        ->toString();

    expect($sectionMarkup)->not->toContain('<button');
});

test('welcome page renders static WhatsApp reviews with only the CTA as a link', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('id="reviews"', false)
        ->assertSee('max-w-[1200px] pt-12 pb-16 md:pt-16 md:pb-24', false)
        ->assertSee('APA YANG MEREKA KATAKAN TENTANG HUGO?')
        ->assertSee('Cerita kecil dari pawrents Hugo')
        ->assertSee('Setiap anabul punya ceritanya sendiri setelah pulang dari sini.')
        ->assertSee('Kak R. &amp; Mochi', false)
        ->assertSee('Kucing · via WhatsApp')
        ->assertSee('Kak, Mochi udah sampai rumah. Wangi banget, bulunya lembut 🐱')
        ->assertSee('09.42')
        ->assertSee('Senang dengarnya, kak! Ditunggu jadwal berikutnya ya 🐾')
        ->assertSee('09.44')
        ->assertSee('Siap, bulan depan booking lagi!')
        ->assertSee('09.45')
        ->assertSee('Kak D. &amp; Bruno', false)
        ->assertSee('Anjing · via WhatsApp')
        ->assertSee('Tadi booking lewat web, ternyata gampang. Langsung kelihatan jam yang masih kosong.')
        ->assertSee('15.16')
        ->assertSee('Siap kak, DP sudah kami terima. Sampai ketemu Sabtu jam 10 ya!')
        ->assertSee('15.19')
        ->assertSee('Oke kak, makasih 🙏')
        ->assertSee('15.20')
        ->assertSee('Kak S. &amp; Kiko', false)
        ->assertSee('Pakannya udah sampai, kak. Cepet banget, makasih gratis ongkirnya!')
        ->assertSee('13.02')
        ->assertSee('Sama-sama kak, semoga Kiko suka 😊')
        ->assertSee('13.03')
        ->assertSee('Pasti langganan di sini terus')
        ->assertSee('13.04')
        ->assertSee('review-mochi.png')
        ->assertSee('review-kiko.png')
        ->assertSee('* Nama dan nomor telepon disamarkan demi privasi.')
        ->assertSee('Sudah pernah ke Hugo? Ceritain pengalamanmu lewat WhatsApp ↗')
        ->assertSee('https://wa.me/6281286661860');

    $sectionMarkup = Str::of($response->getContent())
        ->after('<section id="reviews"')
        ->before('</section>')
        ->toString();

    expect(substr_count($sectionMarkup, '<article'))->toBe(3);
    expect(substr_count($sectionMarkup, 'href="'))->toBe(1);
    expect($sectionMarkup)->not->toContain('<button');
});

test('welcome page renders all FAQ categories with the first question open by default', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('id="faq"', false)
        ->assertSee('data-faq', false)
        ->assertSee('aria-labelledby="faq-title"', false)
        ->assertSee('PERTANYAAN UMUM | FAQ')
        ->assertSee('Hal yang sering di-')
        ->assertSee('ditanyakan oleh pawrents')
        ->assertSee('Buat akun, pilih layanan dan jadwal yang masih kosong, lalu bayar DP dan upload buktinya. Status reservasimu bisa dipantau langsung dari dashboard.')
        ->assertSee('Reservasi & DP (4)')
        ->assertSee('Grooming (2)')
        ->assertSee('Pet Hotel (2)')
        ->assertSee('Produk & Pengiriman (2)')
        ->assertSee('Masih punya pertanyaan terkait Hugo Petshop?')
        ->assertSee('Hubungi kami untuk pertanyaan lebih lanjut!')
        ->assertSee('https://wa.me/6281286661860')
        ->assertSee('bg-marketplace-whatsapp', false);

    foreach ([
        'Bagaimana cara reservasi grooming?',
        'Masuk ke akunmu, pilih anabul, layanan, dan jadwal yang masih kosong. Transfer DP sesuai paket lalu upload bukti transfernya. Setelah admin memverifikasi, jadwalmu langsung terkunci.',
        'Berapa DP yang harus dibayar dan kapan batasnya?',
        'Nominal DP tertera otomatis saat kamu memilih layanan atau durasi penitipan. Upload bukti transfer maksimal 2 jam setelah pengajuan reservasi agar slot jadwal atau kandang tidak dilepas ke pelanggan lain.',
        'Bisakah saya mengubah jadwal atau membatalkan?',
        'Perubahan jadwal (reschedule) bisa diajukan maksimal H-1 sebelum jadwal layanan selama slot pengganti masih tersedia. Untuk pembatalan mendadak di hari H, DP yang sudah masuk tidak dapat dikembalikan.',
        'Apakah perlu membuat akun untuk reservasi?',
        'Ya, akun diperlukan agar data profil anabul, riwayat vaksin, status verifikasi DP, serta laporan kesehatan (Healthy Report Card) setelah grooming tersimpan rapi di dashboard-mu.',
        'Apakah anabul dicek kesehatannya dulu sebelum grooming?',
        'Ya, setiap sesi grooming selalu diawali skrining kondisi telinga, kuku, kulit, dan bulu untuk memastikan anabul dalam kondisi fit serta menentukan penanganan yang paling nyaman.',
        'Berapa lama proses grooming berlangsung?',
        'Rata-rata pengerjaan memakan waktu 1,5 hingga 2,5 jam tergantung ukuran tubuh, ketebalan bulu, dan jenis paket yang dipilih. Kamu akan mendapat laporan lengkap begitu anabul selesai dirawat.',
        'Apa saja syarat wajib menitipkan anabul di Pet Hotel?',
        'Anabul wajib dalam kondisi sehat, sudah divaksin dalam 1 tahun terakhir, serta bebas kutu atau caplak (jika ditemukan kutu saat cek awal, wajib bersedia diberikan obat kutu).',
        'Apakah pemilik mendapat kabar kondisi anabul selama dititipkan?',
        'Tentu! Tim kami mengirimkan update video kondisi anabul minimal 1× sehari lewat WhatsApp, lengkap dengan jadwal makan, minum, dan waktu bermain di luar kandang pada pagi serta sore hari.',
        'Bagaimana syarat gratis ongkir untuk pembelian pakan & perlengkapan?',
        'Gratis ongkir berlaku untuk seluruh pengiriman di area Purwokerto tanpa minimum ribet. Cukup kirim daftar pesananmu lewat WhatsApp, tim kami akan konfirmasi stok dan jadwal pengantarannya.',
        'Apakah produk Hugo Petshop juga tersedia di marketplace?',
        'Ya, kamu bisa belanja langsung lewat toko resmi Hugo Petshop di Shopee dan TikTok Shop, atau konsultasi kebutuhan pakan dan vitamin yang paling cocok untuk anabulmu via WhatsApp.',
    ] as $copy) {
        $response->assertSee($copy);
    }

    $sectionMarkup = Str::of($response->getContent())
        ->after('id="faq"')
        ->before('</section>')
        ->toString();

    expect(substr_count($sectionMarkup, 'role="tab"'))->toBe(4);
    expect(substr_count($sectionMarkup, 'data-faq-panel='))->toBe(4);
    expect(substr_count($sectionMarkup, 'data-faq-question'))->toBe(10);
    expect(substr_count($sectionMarkup, 'aria-expanded="true"'))->toBe(1);
    expect(substr_count($sectionMarkup, 'href="'))->toBe(1);
});

test('welcome page renders the final CTA and full-bleed footer', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('<footer class="relative left-1/2 right-1/2 -ml-[50vw] -mr-[50vw] w-screen overflow-hidden">', false)
        ->assertSee('bg-bg-cta', false)
        ->assertSee('Kapan terakhir kali')
        ->assertSee('Anabul kamu pulang wangi?')
        ->assertSee('Cek Jadwal Kosong')
        ->assertSee('Tanya Via WhatsApp')
        ->assertSee('href="#layanan"', false)
        ->assertSee('data-variant="footer-outline-primary"', false)
        ->assertSee('data-variant="footer-outline-whatsapp"', false)
        ->assertSee('Hugo.')
        ->assertSee('Pet shop dan grooming untuk anjing &amp; kucing di Purwokerto.', false)
        ->assertSee('Jl. Brigjen. Katamso Jl. Pasar Wage No.11, Kauman Lama, Purwokerto Lor, Kec. Purwokerto Tim., Kabupaten Banyumas, Jawa Tengah 53114')
        ->assertSee('0812-8666-1860')
        ->assertSee('@hugo.petshop')
        ->assertSee('BUKA HARI INI')
        ->assertSee('Senin - Sabtu')
        ->assertSee('09.00 - 20.00 WIB')
        ->assertSee('Minggu')
        ->assertSee('09.00 - 17.00 WIB')
        ->assertSee('Reservasi terakhir 18.00')
        ->assertSee('Hugo Petshop')
        ->assertSee('maps.google.com/?q='.urlencode('Jl. Brigjen. Katamso Jl. Pasar Wage No.11, Kauman Lama, Purwokerto Lor, Kec. Purwokerto Tim., Kabupaten Banyumas, Jawa Tengah 53114'), false)
        ->assertSee('Lihat di Google Maps ↗')
        ->assertSee('GrabMart')
        ->assertSee('Shopee')
        ->assertSee('TikTok Shop')
        ->assertSee('Reservasi Sekarang')
        ->assertSee('button-tab-calendar.svg')
        ->assertSee('href="#cerita-hugo"', false)
        ->assertSee('href="#fasilitas"', false)
        ->assertSee('© 2026 Hugo Petshop Purwokerto. Dirawat dengan sepenuh hati.')
        ->assertDontSee('href="/kebijakan-privasi"', false)
        ->assertDontSee('Kebijakan Privasi');

    $footerMarkup = Str::of($response->getContent())
        ->after('<footer')
        ->before('</footer>')
        ->toString();

    expect(strpos($footerMarkup, 'bg-bg-cta'))->toBeLessThan(strpos($footerMarkup, 'bg-bg-inverse text-text-inverse'));
    expect(substr_count($footerMarkup, 'bg-bg-cta'))->toBe(1);
    expect(substr_count($footerMarkup, 'bg-bg-inverse text-text-inverse'))->toBe(1);
});
