<?php

use App\Http\Controllers\ApplianceController;
use App\Http\Controllers\ConversionUnitController;
use App\Http\Controllers\EmissionFactorController;
use App\Http\Controllers\ManajemenKategoriEmisiController154;
use App\Http\Controllers\PortionUnitController;
use App\Http\Middleware\PastikanAdministrator314;
use Illuminate\Support\Facades\Route;

// Rute API publik/pengguna yang sudah ada (akan direvisi lengkap di PBI-08 & PBI-09)
Route::middleware('auth')->group(function () {
    Route::get('/api/faktor-emisi', [EmissionFactorController::class, 'apiIndex'])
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
        // PBI-08 (SCRUM-9): Manajemen Faktor Emisi (sementara tetap aktif)
        // =========================================================================
        Route::resource('emission-factors', EmissionFactorController::class)
            ->except(['show']);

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