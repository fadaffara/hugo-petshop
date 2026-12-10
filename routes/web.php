<?php

use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Models\Gallery;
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

    return view('welcome', [
        'galleries' => $galleries,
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

Route::get('/admin/pengaturan', [PengaturanController::class, 'index'])
    ->name('admin.pengaturan.index');