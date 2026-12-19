<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\PastikanAdministrator314;
use App\Http\Controllers\ManajemenArtikelEdukasi365;
use App\Http\Controllers\ManajemenRekomendasiAksi365;
use App\Http\Controllers\ManajemenPengumuman365;

// Preview publik hanya memakai data dummy; tidak membuka CRUD atau API pengguna.
Route::get('/preview/rekomendasi-aksi', [ManajemenRekomendasiAksi365::class, 'preview'])
    ->name('rekom.preview');

// ===== ROUTE MANAJEMEN ARTIKEL EDUKASI =====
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

        Route::get('/{article}/edit', [ManajemenArtikelEdukasi365::class, 'edit'])
            ->name('edit');

        Route::put('/{article}', [ManajemenArtikelEdukasi365::class, 'update'])
            ->name('update');

        Route::delete('/{article}', [ManajemenArtikelEdukasi365::class, 'destroy'])
            ->name('destroy');
    });

Route::middleware(['auth', PastikanAdministrator314::class])
    ->prefix('admin/pengumuman')->name('umum.')
    ->group(function () {
        Route::get('/', [ManajemenPengumuman365::class, 'index'])->name('index');
        Route::get('/create', [ManajemenPengumuman365::class, 'create'])->name('create');
        Route::post('/', [ManajemenPengumuman365::class, 'store'])->name('store');
        Route::get('/{pengumuman}/edit', [ManajemenPengumuman365::class, 'edit'])->name('edit');
        Route::put('/{pengumuman}', [ManajemenPengumuman365::class, 'update'])->name('update');
        Route::delete('/{pengumuman}', [ManajemenPengumuman365::class, 'destroy'])->name('destroy');
    });

Route::middleware('auth')->prefix('api/pengumuman')->name('umum.')
    ->group(function () {
        Route::get('/aktif', [ManajemenPengumuman365::class, 'aktif'])->name('aktif');
    });

// ===== ROUTE ADMIN PBI-17 MANAJEMEN REKOMENDASI AKSI =====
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

// Alias URL yang dipakai pada laporan/progress PBI-17; CRUD kanonik tetap /admin/rekomendasi.
Route::middleware(['auth', PastikanAdministrator314::class])
    ->get('/admin/rekomendasi-aksi', [ManajemenRekomendasiAksi365::class, 'index'])
    ->name('rekomendasi-aksi.index');

// ===== ROUTE API PBI-17 MANAJEMEN REKOMENDASI AKSI =====
Route::middleware('auth')
    ->prefix('api/rekomendasi')
    ->name('rekom.')
    ->group(function () {
        Route::get('/saya', [ManajemenRekomendasiAksi365::class, 'saya'])
            ->name('saya');

        Route::post('/{rekom}/tutup', [ManajemenRekomendasiAksi365::class, 'tutup'])
            ->whereNumber('rekom')
            ->name('tutup');
    });
