<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\HealthReportController as AdminHealthReportController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\RekapController;
use App\Http\Controllers\Admin\ReservasiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\GroomingController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\User\HealthReportController;
use App\Http\Controllers\User\RiwayatController;
use App\Models\Gallery;
use App\Models\HealthReport;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $galleries = Schema::hasTable('galleries')
        ? Gallery::query()
            ->where('visible', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
        : null;

    $services = Schema::hasTable('services')
        ? Service::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
        : collect();

    $setting = Schema::hasTable('settings')
        ? Setting::current()
        : null;

    return view('welcome', [
        'galleries' => $galleries,
        'services' => $services,
        'setting' => $setting,
    ]);
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    // Modul Paket & Harga (Yusuf)
    Route::get('/admin/paket', [PaketController::class, 'index'])
        ->name('admin.paket.index');
    Route::get('/admin/paket/create', [PaketController::class, 'create'])
        ->name('admin.paket.create');
    Route::post('/admin/paket', [PaketController::class, 'store'])
        ->name('admin.paket.store');
    Route::get('/admin/paket/{paket}/edit', [PaketController::class, 'edit'])
        ->name('admin.paket.edit');
    Route::put('/admin/paket/{paket}', [PaketController::class, 'update'])
        ->name('admin.paket.update');
    Route::patch('/admin/paket/{paket}/toggle', [PaketController::class, 'toggle'])
        ->name('admin.paket.toggle');
    Route::delete('/admin/paket/{paket}', [PaketController::class, 'destroy'])
        ->name('admin.paket.destroy');

    // Modul Data Pelanggan Admin (Yusuf)
    Route::get('/admin/pelanggan', [PelangganController::class, 'index'])
        ->name('admin.pelanggan.index');
});

// Modul Akun, Anabul & Paket (Yusuf)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/dashboard', function () {
        $userId = Auth::id();

        $petsQuery = Pet::query();
        if (Schema::hasColumn('pets', 'user_id')) {
            $petsQuery->where('user_id', $userId);
        }

        $pendingPayments = collect();
        $upcomingReservation = null;

        if (Schema::hasTable('reservations')) {
            $pendingPayments = Reservation::query()
                ->with(['service', 'pet'])
                ->where('user_id', $userId)
                ->where('status', Reservation::MENUNGGU_PEMBAYARAN)
                ->where(function ($query) {
                    $query->whereNull('batas_bayar_at')
                        ->orWhere('batas_bayar_at', '>', now());
                })
                ->orderBy('batas_bayar_at')
                ->orderByDesc('id')
                ->get();

            $upcomingReservation = Reservation::query()
                ->with(['service', 'pet'])
                ->where('user_id', $userId)
                ->whereIn('status', [
                    Reservation::MENUNGGU_PEMBAYARAN,
                    Reservation::MENUNGGU_VERIFIKASI,
                    Reservation::DISETUJUI,
                ])
                // Abaikan DP yang sudah lewat batas bayar dan jadwal yang sudah lewat (WIB);
                // Pet Hotel yang sedang menginap tetap tampil sampai tanggal check-out.
                ->where(function ($query) {
                    $query->where('status', '!=', Reservation::MENUNGGU_PEMBAYARAN)
                        ->orWhereNull('batas_bayar_at')
                        ->orWhere('batas_bayar_at', '>', now());
                })
                ->where(function ($query) {
                    $query->whereDate('tanggal', '>', today())
                        ->orWhere(function ($query) {
                            $query->whereDate('tanggal', today())
                                ->where(fn ($query) => $query->whereNull('jam')->orWhere('jam', '>=', now()->format('H:i')));
                        })
                        ->orWhereDate('tanggal_checkout', '>=', today());
                })
                ->orderBy('tanggal')
                ->orderBy('jam')
                ->first();
        }

        $latestHealthReport = Schema::hasTable('health_reports')
            ? HealthReport::query()->with('reservation')->where('user_id', $userId)->latest()->latest('id')->first()
            : null;

        return view('user.dashboard', [
            'pets' => $petsQuery->latest()->get(),
            'latestHealthReportSummary' => $latestHealthReport
                ? $latestHealthReport->reservation?->nama_hewan.' · '.$latestHealthReport->created_at->locale('id')->translatedFormat('j M Y')
                : null,
            'pendingPayments' => $pendingPayments,
            'upcomingReservation' => $upcomingReservation,
        ]);
    })->name('dashboard');

    Route::get('/anabul', [PetController::class, 'index'])->name('anabul.index');
    Route::get('/anabul/create', [PetController::class, 'create'])->name('anabul.create');
    Route::post('/anabul', [PetController::class, 'store'])->name('anabul.store');
    Route::get('/anabul/{pet}/edit', [PetController::class, 'edit'])->name('anabul.edit');
    Route::put('/anabul/{pet}', [PetController::class, 'update'])->name('anabul.update');
    Route::delete('/anabul/{pet}', [PetController::class, 'destroy'])->name('anabul.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/galeri')->name('admin.galeri.')->group(function () {
    Route::get('/', [GaleriController::class, 'index'])->name('index');
    Route::get('/create', [GaleriController::class, 'create'])->name('create');
    Route::post('/', [GaleriController::class, 'store'])->name('store');
    Route::get('/{gallery}/edit', [GaleriController::class, 'edit'])->name('edit');
    Route::put('/{gallery}', [GaleriController::class, 'update'])->name('update');
    Route::patch('/{gallery}/visibility', [GaleriController::class, 'toggleVisibility'])->name('visibility');
    Route::delete('/{gallery}', [GaleriController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/pengaturan')->name('admin.pengaturan.')->group(function () {
    Route::get('/', [PengaturanController::class, 'index'])->name('index');
    Route::put('/profil', [PengaturanController::class, 'updateProfile'])->name('profile');
    Route::put('/pembayaran', [PengaturanController::class, 'updatePayment'])->name('payment');
    Route::put('/password', [PengaturanController::class, 'updatePassword'])->name('password');
});

/*
|--------------------------------------------------------------------------
| Daffa — Modul 3: Jadwal & Kuota, Pemesanan Grooming
|--------------------------------------------------------------------------
*/

Route::get('/admin', [DashboardController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.dashboard');

Route::middleware(['auth', 'role:admin'])->prefix('admin/jadwal')->name('admin.jadwal.')->group(function () {
    Route::get('/', [JadwalController::class, 'index'])->name('index');
    Route::put('/settings', [JadwalController::class, 'updateSettings'])->name('settings.update');
    Route::put('/settings/grooming', [JadwalController::class, 'updateGroomingSettings'])->name('settings.grooming.update');
    Route::put('/settings/pet-hotel', [JadwalController::class, 'updatePetHotelSettings'])->name('settings.pet-hotel.update');
    Route::put('/slot', [JadwalController::class, 'updateSlot'])->name('slot.update');
    Route::post('/closures/tanggal', [JadwalController::class, 'storeDateClosure'])->name('closures.dates.store');
    Route::post('/closures', [JadwalController::class, 'storeClosure'])->name('closures.store');
    Route::put('/closures/{closure}', [JadwalController::class, 'updateClosure'])->name('closures.update');
    Route::delete('/closures/{closure}', [JadwalController::class, 'destroyClosure'])->name('closures.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/reservasi', [ReservasiController::class, 'index'])->name('reservasi.index');
    Route::post('/reservasi', [ReservasiController::class, 'store'])->name('reservasi.store');
    Route::patch('/reservasi/{reservation}/setujui', [ReservasiController::class, 'setujui'])->name('reservasi.setujui');
    Route::patch('/reservasi/{reservation}/tolak', [ReservasiController::class, 'tolak'])->name('reservasi.tolak');
    Route::patch('/reservasi/{reservation}/tandai-bayar', [ReservasiController::class, 'tandaiBayar'])->name('reservasi.tandai-bayar');
    Route::patch('/reservasi/{reservation}/batalkan', [ReservasiController::class, 'batalkan'])->name('reservasi.batalkan');
    Route::patch('/reservasi/{reservation}/selesai', [ReservasiController::class, 'selesai'])->name('reservasi.selesai');
    Route::get('/rekap/unduh', [RekapController::class, 'export'])->name('rekap.export');
});

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/grooming/pesan', [GroomingController::class, 'create'])->name('grooming.create');
    Route::post('/grooming/pesan', [GroomingController::class, 'store'])->name('grooming.store');
    Route::post('/grooming/anabul', [GroomingController::class, 'storePet'])->name('grooming.pets.store');
});

/*
|--------------------------------------------------------------------------
| Daffa — Riwayat Reservasi & Health Report
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    Route::get('/riwayat/{reservation}', [RiwayatController::class, 'show'])->name('riwayat.show');
    Route::post('/riwayat/{reservation}/bukti-dp', [RiwayatController::class, 'uploadBuktiDp'])->name('riwayat.bukti-dp');

    Route::get('/health-report', [HealthReportController::class, 'index'])->name('health-report.index');
    Route::get('/health-report/{healthReport}', [HealthReportController::class, 'show'])->name('health-report.show');
    Route::get('/health-report/{healthReport}/unduh', [HealthReportController::class, 'download'])->name('health-report.download');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin/health-report')->name('admin.health-report.')->group(function () {
    Route::get('/', [AdminHealthReportController::class, 'index'])->name('index');
    Route::post('/', [AdminHealthReportController::class, 'store'])->name('store');
    Route::get('/{healthReport}', [AdminHealthReportController::class, 'show'])->name('show');
    Route::get('/{healthReport}/unduh', [AdminHealthReportController::class, 'download'])->name('download');
    Route::patch('/{reservation}/kirim', [AdminHealthReportController::class, 'kirim'])->name('kirim');
});
