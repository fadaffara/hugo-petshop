<?php

use App\Http\Controllers\Admin\GaleriController;
use Illuminate\Support\Facades\Route;

Route::prefix('galeri')->group(function () {
    Route::get('/', [GaleriController::class, 'index']);
    Route::post('/', [GaleriController::class, 'store']);
    Route::put('/{gallery}', [GaleriController::class, 'update']);
    Route::patch('/{gallery}/visibility', [GaleriController::class, 'toggleVisibility']);
    Route::delete('/{gallery}', [GaleriController::class, 'destroy']);
});