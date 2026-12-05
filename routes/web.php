<?php

use Illuminate\Support\Facades\Route;
use App\Models\Article365;
use App\Http\Controllers\AuthController;

require __DIR__.'/modul-edukasi-dan-komunitas-365.php';

// Halaman login
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Halaman beranda
Route::get('/', function () {
    $articles = Article365::with('category')
        ->where('status', 'terbit')
        ->latest('published_at')
        ->take(3)
        ->get();

    return view('publik.beranda', compact('articles'));
});
