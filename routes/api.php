<?php

use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\PetController;
use Illuminate\Support\Facades\Route;

// Anabul: wajib login (Postman: Authorization > Basic Auth), tiap pelanggan hanya bisa mengakses anabulnya sendiri.
Route::apiResource('pets', PetController::class)->middleware('auth.basic');

// Paket: data boleh dibaca siapa saja; yang mengubah data wajib login admin.
Route::apiResource('paket', PaketController::class)->only(['index', 'show']);
Route::apiResource('services', PaketController::class)->parameters(['services' => 'paket'])->only(['index', 'show']);

Route::middleware(['auth.basic', 'role:admin'])->group(function () {
    Route::apiResource('paket', PaketController::class)->except(['index', 'show']);
    Route::apiResource('services', PaketController::class)->parameters(['services' => 'paket'])->except(['index', 'show']);
});

use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\PengaturanController;

// Data boleh dibaca siapa saja; yang mengubah data wajib login admin (Postman: Authorization > Basic Auth).
Route::prefix('galeri')->group(function () {
    Route::get('/', [GaleriController::class, 'index']);
    Route::get('/{gallery}', [GaleriController::class, 'show'])->whereNumber('gallery');

    Route::middleware(['auth.basic', 'role:admin'])->group(function () {
        Route::post('/', [GaleriController::class, 'store']);
        Route::put('/{gallery}', [GaleriController::class, 'update']);
        Route::patch('/{gallery}/visibility', [GaleriController::class, 'toggleVisibility']);
        Route::delete('/{gallery}', [GaleriController::class, 'destroy']);
    });
});

Route::prefix('pengaturan')->group(function () {
    Route::get('/', [PengaturanController::class, 'index']);

    Route::middleware(['auth.basic', 'role:admin'])->group(function () {
        Route::put('/profil', [PengaturanController::class, 'updateProfile']);
        Route::put('/pembayaran', [PengaturanController::class, 'updatePayment']);
        Route::put('/password', [PengaturanController::class, 'updatePassword']);
    });
});

// ==========================================================
// Daffa: Modul 3 (REST API jadwal & slot grooming, GET JSON)
// ==========================================================
use App\Http\Controllers\Api\JadwalApiController;

Route::get('/jadwal', [JadwalApiController::class, 'index'])->name('api.jadwal.index');
Route::get('/jadwal/{closure}', [JadwalApiController::class, 'show'])->whereNumber('closure')->name('api.jadwal.show');
Route::get('/grooming/slots', [JadwalApiController::class, 'slots'])->name('api.grooming.slots');

// ==========================================================
// Reservasi & Pembayaran, Health Report (GET JSON)
// Data pribadi pelanggan: wajib login (Postman: Authorization > Basic Auth).
// Admin melihat semua data, pelanggan hanya miliknya sendiri.
// ==========================================================
use App\Http\Controllers\Api\HealthReportApiController;
use App\Http\Controllers\Api\ReservasiApiController;

Route::middleware('auth.basic')->name('api.')->group(function () {
    Route::get('/reservasi', [ReservasiApiController::class, 'index'])->name('reservasi.index');
    Route::get('/reservasi/{reservation}', [ReservasiApiController::class, 'show'])->whereNumber('reservation')->name('reservasi.show');
    Route::get('/health-report', [HealthReportApiController::class, 'index'])->name('health-report.index');
    Route::get('/health-report/{healthReport}', [HealthReportApiController::class, 'show'])->whereNumber('healthReport')->name('health-report.show');
});

// ==========================================================
// Rizky: aksi admin Reservasi & Pembayaran, Rekap (sama dengan tombol di halaman admin)
// Wajib login admin (Postman: Authorization > Basic Auth). Logikanya dipakai bersama dengan halaman web.
// ==========================================================
use App\Http\Controllers\Admin\RekapController;
use App\Http\Controllers\Admin\ReservasiController;
use App\Http\Middleware\CancelOverdueReservations;

Route::middleware(['auth.basic', 'role:admin', CancelOverdueReservations::class])->name('api.')->group(function () {
    Route::post('/reservasi', [ReservasiController::class, 'store'])->name('reservasi.store');
    Route::patch('/reservasi/{reservation}/setujui', [ReservasiController::class, 'setujui'])->name('reservasi.setujui');
    Route::patch('/reservasi/{reservation}/tolak', [ReservasiController::class, 'tolak'])->name('reservasi.tolak');
    Route::patch('/reservasi/{reservation}/tandai-bayar', [ReservasiController::class, 'tandaiBayar'])->name('reservasi.tandai-bayar');
    Route::patch('/reservasi/{reservation}/batalkan', [ReservasiController::class, 'batalkan'])->name('reservasi.batalkan');
    Route::patch('/reservasi/{reservation}/selesai', [ReservasiController::class, 'selesai'])->name('reservasi.selesai');
    Route::get('/rekap', [RekapController::class, 'export'])->name('rekap');
});

// ==========================================================
// Pelanggan membuat reservasi Grooming / Pet Hotel (sama dengan form "Pesan" di halaman web)
// Wajib login pelanggan (Postman: Authorization > Basic Auth). Pet Hotel: kirim "layanan": "pet-hotel".
// ==========================================================
use App\Http\Controllers\GroomingController;

Route::middleware(['auth.basic', 'role:user', CancelOverdueReservations::class])->name('api.')->group(function () {
    Route::post('/grooming/pesan', [GroomingController::class, 'store'])->name('grooming.store');
});
