<?php

use App\Http\Controllers\Dashboard111;
use App\Http\Controllers\GrafikTrenEmisi111;
use Illuminate\Support\Facades\Route;

// KF-21 Dashboard Jejak Karbon. Hanya untuk pengguna yang sudah masuk.
Route::get('/dashboard', [Dashboard111::class, 'index'])
    ->middleware('auth')
    ->name('dashboard.index');

Route::get('/dashboard-alt', [Dashboard111::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

// KF-22 Grafik Tren Emisi (JSON). Pergantian rentang memanggil ini tanpa memuat ulang halaman.
Route::get('/api/dashboard/tren', GrafikTrenEmisi111::class)
    ->middleware(['auth', 'throttle:60,1,dashboard-tren'])
    ->name('dashboard.tren');
