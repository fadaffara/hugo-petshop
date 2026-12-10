<?php

use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\PetController;
use Illuminate\Support\Facades\Route;

Route::apiResource('pets', PetController::class);
Route::apiResource('paket', PaketController::class);
Route::apiResource('services', PaketController::class)->parameters(['services' => 'paket']);