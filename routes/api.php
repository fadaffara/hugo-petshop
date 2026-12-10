<?php

use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\PengaturanController;
use Illuminate\Support\Facades\Route;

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