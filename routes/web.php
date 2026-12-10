<?php

use App\Http\Controllers\Admin\GaleriController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin/galeri', [GaleriController::class, 'index'])
    ->name('admin.galeri.index');
