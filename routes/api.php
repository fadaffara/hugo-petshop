<?php

use App\Http\Controllers\Admin\GaleriController;
use Illuminate\Support\Facades\Route;

Route::prefix('galeri')->name('api.galeri.')->group(function () {
    Route::get('/', [GaleriController::class, 'index'])->name('index');
    Route::post('/', [GaleriController::class, 'store'])->name('store');
    Route::put('/{gallery}', [GaleriController::class, 'update'])->name('update');
    Route::patch('/{gallery}/visibility', [GaleriController::class, 'toggleVisibility'])->name('visibility');
    Route::delete('/{gallery}', [GaleriController::class, 'destroy'])->name('destroy');
});