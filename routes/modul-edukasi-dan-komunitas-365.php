<?php

use Illuminate\Support\Facades\Route;

use App\Http\Middleware\PastikanAdministrator314;
use App\Http\Controllers\ManajemenArtikelEdukasi365;
use App\Http\Controllers\ManajemenRekomendasiAksi365;

Route::middleware(['auth', PastikanAdministrator314::class])
    ->prefix('admin/artikel')
    ->name('artikel-edukasi.')
    ->group(function () {
        Route::get('/', [ManajemenArtikelEdukasi365::class, 'index'])
            ->name('index');

        Route::get('/create', [ManajemenArtikelEdukasi365::class, 'create'])
            ->name('create');

        Route::post('/', [ManajemenArtikelEdukasi365::class, 'store'])
            ->name('store');

        // Nama parameter harus sama dengan argumen controller ($article) supaya route model binding berjalan.
        // Menampilkan form edit artikel
        Route::get('/{article}/edit', [ManajemenArtikelEdukasi365::class, 'edit'])
            ->name('edit');

        Route::put('/{article}', [ManajemenArtikelEdukasi365::class, 'update'])
            ->name('update');

        Route::delete('/{article}', [ManajemenArtikelEdukasi365::class, 'destroy'])
            ->name('destroy');
    });

// ===== ROUTE PBI-17 MANAJEMEN REKOMENDASI AKSI =====
Route::middleware(['auth', PastikanAdministrator314::class])
    ->prefix('admin/rekomendasi')
    ->name('rekom.')
    ->group(function () {
        Route::get('/', [ManajemenRekomendasiAksi365::class, 'index'])
            ->name('index');

        Route::get('/create', [ManajemenRekomendasiAksi365::class, 'create'])
            ->name('create');

        Route::post('/', [ManajemenRekomendasiAksi365::class, 'store'])
            ->name('store');

        Route::post('/uji-pemicu', [ManajemenRekomendasiAksi365::class, 'ujiPemicu'])
            ->name('uji-pemicu');

        Route::get('/{rekom}/edit', [ManajemenRekomendasiAksi365::class, 'edit'])
            ->name('edit');

        Route::put('/{rekom}', [ManajemenRekomendasiAksi365::class, 'update'])
            ->name('update');

        Route::delete('/{rekom}', [ManajemenRekomendasiAksi365::class, 'destroy'])
            ->name('destroy');
    });

// ===== API PBI-17 MANAJEMEN REKOMENDASI AKSI =====
Route::middleware('auth')
    ->prefix('api/rekomendasi')
    ->name('rekom.api.')
    ->group(function () {
        Route::get('/saya', [ManajemenRekomendasiAksi365::class, 'saya'])
            ->name('saya');

        Route::post('/{rekom}/tutup', [ManajemenRekomendasiAksi365::class, 'tutup'])
            ->whereNumber('rekom')
            ->name('tutup');
    });
