<?php

use App\Http\Controllers\KeikutsertaanTantangan015;
use App\Http\Controllers\ManajemenLencana015;
use App\Http\Controllers\ManajemenTantangan015;
use App\Http\Middleware\PastikanAdministrator314;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Gamifikasi (Man Rezki Setiawan - 102022430015)
| PBI-13 Manajemen Lencana
| PBI-14 Manajemen Tantangan
| PBI-15 Keikutsertaan Tantangan
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // PBI-13 (KF-14): galeri lencana, terbuka untuk semua pengguna yang sudah masuk.
    Route::get('/lencana', [ManajemenLencana015::class, 'galeri'])->name('lencana.galeri');
    Route::post('/lencana/{lencana}/bingkai', [ManajemenLencana015::class, 'pakaiBingkai'])->name('lencana.bingkai.pakai');
    Route::delete('/lencana/bingkai', [ManajemenLencana015::class, 'lepasBingkai'])->name('lencana.bingkai.lepas');

    // PBI-15 (KF-16): keikutsertaan tantangan, untuk semua pengguna yang sudah masuk.
    Route::get('/tantangan', [KeikutsertaanTantangan015::class, 'daftar'])->name('ikut.daftar');
    Route::get('/tantangan-saya', [KeikutsertaanTantangan015::class, 'index'])->name('ikut.index');
    Route::post('/tantangan/{tantangan}/ikuti', [KeikutsertaanTantangan015::class, 'store'])->name('ikut.store');
    Route::delete('/tantangan/{tantangan}/mundur', [KeikutsertaanTantangan015::class, 'destroy'])->name('ikut.destroy');
    Route::get('/api/tantangan-saya/progres', [KeikutsertaanTantangan015::class, 'progres'])->name('ikut.progres');

    // PBI-13 (KF-14): pengelolaan lencana, khusus administrator.
    Route::middleware(PastikanAdministrator314::class)->prefix('admin')->group(function () {
        Route::get('/lencana', [ManajemenLencana015::class, 'index'])->name('lencana.index');
        Route::post('/lencana', [ManajemenLencana015::class, 'store'])->name('lencana.store');
        Route::put('/lencana/{lencana}', [ManajemenLencana015::class, 'update'])->name('lencana.update');
        Route::patch('/lencana/{lencana}/status', [ManajemenLencana015::class, 'status'])->name('lencana.status');
        Route::patch('/lencana/{lencana}/musim', [ManajemenLencana015::class, 'perpanjang'])->name('lencana.perpanjang');
        Route::get('/lencana/{lencana}/pengguna', [ManajemenLencana015::class, 'pengguna'])->name('lencana.pengguna');
        Route::delete('/lencana/{lencana}', [ManajemenLencana015::class, 'destroy'])->name('lencana.destroy');

        // PBI-14 (KF-15): pengelolaan tantangan berjangka, khusus administrator.
        Route::get('/tantangan', [ManajemenTantangan015::class, 'index'])->name('tantangan.index');
        Route::post('/tantangan', [ManajemenTantangan015::class, 'store'])->name('tantangan.store');
        Route::put('/tantangan/{tantangan}', [ManajemenTantangan015::class, 'update'])->name('tantangan.update');
        Route::delete('/tantangan/{tantangan}', [ManajemenTantangan015::class, 'destroy'])->name('tantangan.destroy');
        Route::get('/tantangan/{tantangan}/peserta', [ManajemenTantangan015::class, 'peserta'])->name('tantangan.peserta');
    });
});
