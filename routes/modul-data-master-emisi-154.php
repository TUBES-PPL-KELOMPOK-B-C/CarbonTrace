<?php

use App\Http\Controllers\ApplianceController;
use App\Http\Controllers\ConversionUnitController;
use App\Http\Controllers\ManajemenFaktorEmisiController154;
use App\Http\Controllers\ManajemenKategoriEmisiController154;
use App\Http\Controllers\PortionUnitController;
use App\Http\Middleware\PastikanAdministrator314;
use Illuminate\Support\Facades\Route;

// Endpoint JSON Faktor Emisi aktif untuk form pencatatan aktivitas (akses: auth)
Route::middleware('auth')->group(function () {
    Route::get('/api/faktor-emisi', [ManajemenFaktorEmisiController154::class, 'data'])
        ->name('faktor.data');
    Route::get('/api/faktor-emisi-master', [ManajemenFaktorEmisiController154::class, 'data'])
        ->name('api.faktor-emisi.index');
});

// Rute Administrator Modul Data Master Emisi (dilindungi PastikanAdministrator314)
Route::middleware(['auth', PastikanAdministrator314::class])
    ->prefix('admin')
    ->group(function () {
        // =========================================================================
        // PBI-07 (SCRUM-8): Manajemen Kategori Emisi
        // =========================================================================
        Route::get('/kategori-emisi', [ManajemenKategoriEmisiController154::class, 'index'])
            ->name('kategori.index');
        Route::post('/kategori-emisi', [ManajemenKategoriEmisiController154::class, 'store'])
            ->name('kategori.store');
        Route::put('/kategori-emisi/{kategori}', [ManajemenKategoriEmisiController154::class, 'update'])
            ->name('kategori.update');
        Route::patch('/kategori-emisi/{kategori}/status', [ManajemenKategoriEmisiController154::class, 'toggleStatus'])
            ->name('kategori.toggle-status');
        Route::delete('/kategori-emisi/{kategori}', [ManajemenKategoriEmisiController154::class, 'destroy'])
            ->name('kategori.destroy');

        // Alias kompatibilitas URL lama (/admin/categories)
        Route::get('/categories', [ManajemenKategoriEmisiController154::class, 'index'])
            ->name('categories.index');

        // =========================================================================
        // PBI-08 (SCRUM-9): Manajemen Faktor Emisi
        // =========================================================================
        Route::get('/faktor-emisi', [ManajemenFaktorEmisiController154::class, 'index'])
            ->name('faktor.index');
        Route::post('/faktor-emisi', [ManajemenFaktorEmisiController154::class, 'store'])
            ->name('faktor.store');
        Route::put('/faktor-emisi/{faktor}', [ManajemenFaktorEmisiController154::class, 'update'])
            ->name('faktor.update');
        Route::patch('/faktor-emisi/{faktor}/arsip', [ManajemenFaktorEmisiController154::class, 'arsip'])
            ->name('faktor.arsip');
        Route::patch('/faktor-emisi/{faktor}/aktifkan', [ManajemenFaktorEmisiController154::class, 'aktifkan'])
            ->name('faktor.aktifkan');

        // Alias kompatibilitas URL lama (/admin/emission-factors)
        Route::get('/emission-factors', [ManajemenFaktorEmisiController154::class, 'index'])
            ->name('emission-factors.index');

        // =========================================================================
        // PBI-09 (SCRUM-10): Acuan Konversi Satuan (sementara tetap aktif)
        // =========================================================================
        Route::get('/conversion-units', [ConversionUnitController::class, 'index'])
            ->name('conversion-units.index');
        Route::resource('portion-units', PortionUnitController::class)
            ->only(['store', 'update', 'destroy']);
        Route::resource('appliances', ApplianceController::class)
            ->only(['store', 'update', 'destroy']);
    });