<?php

use App\Http\Controllers\StatistikKomunitas111;
use Illuminate\Support\Facades\Route;

// KF-27 Statistik Dampak Komunitas. Publik: hanya angka gabungan, tanpa nama siapa pun.
Route::get('/komunitas', [StatistikKomunitas111::class, 'index'])->name('komunitas.index');

Route::get('/api/komunitas/statistik', [StatistikKomunitas111::class, 'data'])
    ->middleware('throttle:60,1,komunitas-statistik')
    ->name('komunitas.data');
