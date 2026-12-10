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

// Modul Akun, Anabul & Paket (Yusuf)
Route::get('/login', [\App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'login']);
Route::post('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'register']);

Route::get('/anabul', [\App\Http\Controllers\PetController::class, 'index'])->name('pets.index');
Route::get('/anabul/create', [\App\Http\Controllers\PetController::class, 'create'])->name('pets.create');
Route::post('/anabul', [\App\Http\Controllers\PetController::class, 'store'])->name('pets.store');
Route::put('/anabul/{pet}', [\App\Http\Controllers\PetController::class, 'update'])->name('pets.update');
Route::delete('/anabul/{pet}', [\App\Http\Controllers\PetController::class, 'destroy'])->name('pets.destroy');