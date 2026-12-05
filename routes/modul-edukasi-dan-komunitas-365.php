<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ManajemenArtikelEdukasi365;

Route::middleware(['auth', 'admin'])
    ->prefix('admin/artikel')
    ->name('artikel-edukasi.')
    ->group(function () {

        // Menampilkan daftar artikel
        Route::get('/', [ManajemenArtikelEdukasi365::class, 'index'])
            ->name('index');

        // Menampilkan form tambah artikel
        Route::get('/create', [ManajemenArtikelEdukasi365::class, 'create'])
            ->name('create');

        // Menyimpan artikel baru
        Route::post('/', [ManajemenArtikelEdukasi365::class, 'store'])
            ->name('store');

        // Menampilkan form edit artikel
        // Parameter {article} disesuaikan dengan argumen controller ($article).
        Route::get('/{article}/edit', [ManajemenArtikelEdukasi365::class, 'edit'])
            ->name('edit');

        // Memperbarui artikel
        Route::put('/{article}', [ManajemenArtikelEdukasi365::class, 'update'])
            ->name('update');

        // Menghapus artikel
        Route::delete('/{article}', [ManajemenArtikelEdukasi365::class, 'destroy'])
            ->name('destroy');
    });