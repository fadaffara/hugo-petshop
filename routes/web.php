<?php

use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\PengaturanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin/galeri', [GaleriController::class, 'index'])
    ->name('admin.galeri.index');
Route::get('/admin/pengaturan', [PengaturanController::class, 'index'])
    ->name('admin.pengaturan.index');
