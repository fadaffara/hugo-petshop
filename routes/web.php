<?php

use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\GroomingController;
use App\Models\Gallery;
use App\Models\Setting;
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

    $setting = Schema::hasTable('settings')
        ? Setting::current()
        : null;

    return view('welcome', [
        'galleries' => $galleries,
        'setting' => $setting,
    ]);
});

Route::prefix('admin/galeri')->name('admin.galeri.')->group(function () {
    Route::get('/', [GaleriController::class, 'index'])->name('index');
    Route::get('/create', [GaleriController::class, 'create'])->name('create');
    Route::post('/', [GaleriController::class, 'store'])->name('store');
    Route::get('/{gallery}/edit', [GaleriController::class, 'edit'])->name('edit');
    Route::put('/{gallery}', [GaleriController::class, 'update'])->name('update');
    Route::patch('/{gallery}/visibility', [GaleriController::class, 'toggleVisibility'])->name('visibility');
    Route::delete('/{gallery}', [GaleriController::class, 'destroy'])->name('destroy');
});

Route::prefix('admin/pengaturan')->name('admin.pengaturan.')->group(function () {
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

Route::prefix('admin/jadwal')->name('admin.jadwal.')->group(function () {
    Route::get('/', [JadwalController::class, 'index'])->name('index');
    Route::put('/settings', [JadwalController::class, 'updateSettings'])->name('settings.update');
    Route::post('/closures', [JadwalController::class, 'storeClosure'])->name('closures.store');
    Route::put('/closures/{closure}', [JadwalController::class, 'updateClosure'])->name('closures.update');
    Route::delete('/closures/{closure}', [JadwalController::class, 'destroyClosure'])->name('closures.destroy');
});

Route::get('/grooming/pesan', [GroomingController::class, 'create'])->name('grooming.create');
