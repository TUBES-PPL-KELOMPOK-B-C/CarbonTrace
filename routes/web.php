<?php

use Illuminate\Support\Facades\Route;
use App\Models\Article365;

// Memanggil seluruh route modul aplikasi
require __DIR__.'/modul-autentikasi-111.php';
require __DIR__.'/modul-kalkulator-publik-111.php';
require __DIR__.'/modul-dashboard-111.php';
require __DIR__.'/modul-notifikasi-111.php';
require __DIR__.'/modul-kuis-awal-111.php';
require __DIR__.'/modul-target-pengingat-dan-laporan-022.php';
require __DIR__.'/modul-edukasi-dan-komunitas-365.php';
require __DIR__.'/modul-pencatatan-aktivitas-221.php';
require __DIR__.'/modul-akun-dan-administrasi-pengguna-314.php';
require __DIR__.'/modul-gamifikasi-015.php';
require __DIR__.'/modul-data-master-emisi-154.php';

// Halaman beranda menampilkan tiga artikel edukasi yang sudah diterbitkan
Route::get('/', function () {
    $articles = Article365::with('category')
        ->where('status', 'terbit')
        ->latest('published_at')
        ->take(3)
        ->get();

    return view('publik.beranda', compact('articles'));
})->name('beranda');

// Redirect ke halaman autentikasi bawaan aplikasi
Route::redirect('/login', '/masuk')->name('login');
Route::redirect('/register', '/daftar')->name('register');
