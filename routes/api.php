<?php

use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\PetController;
use Illuminate\Support\Facades\Route;

Route::apiResource('pets', PetController::class);
Route::apiResource('paket', PaketController::class);
Route::apiResource('services', PaketController::class)->parameters(['services' => 'paket']);
use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\PengaturanController;

Route::prefix('galeri')->group(function () {
    Route::get('/', [GaleriController::class, 'index']);
    Route::post('/', [GaleriController::class, 'store']);
    Route::put('/{gallery}', [GaleriController::class, 'update']);
    Route::patch('/{gallery}/visibility', [GaleriController::class, 'toggleVisibility']);
    Route::delete('/{gallery}', [GaleriController::class, 'destroy']);
});

Route::prefix('pengaturan')->group(function () {
    Route::get('/', [PengaturanController::class, 'index']);
    Route::put('/profil', [PengaturanController::class, 'updateProfile']);
    Route::put('/pembayaran', [PengaturanController::class, 'updatePayment']);
    Route::put('/password', [PengaturanController::class, 'updatePassword']);
});
