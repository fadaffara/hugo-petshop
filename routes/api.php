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
Route::get('/grooming/slots', [JadwalApiController::class, 'slots'])->name('api.grooming.slots');
