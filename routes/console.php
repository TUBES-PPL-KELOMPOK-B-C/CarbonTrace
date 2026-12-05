<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PBI-11 Pengingat Pencatatan Harian (Alvin-022): periksa pengingat yang jatuh tempo setiap menit.
// Di laptop jalankan "php artisan schedule:work"; di server cukup satu cron untuk schedule:run.
Schedule::command('pengingat:kirim')->everyMinute()->withoutOverlapping();

// Lonceng notifikasi (Alvin-111): pengingat otomatis bagi pengguna yang 24 jam belum mencatat.
Schedule::command('notifikasi:pengingat-otomatis')->hourly()->withoutOverlapping();

// PBI-15 Keikutsertaan Tantangan (Man-015): hitung ulang kemajuan peserta sekali sehari dan
// bayarkan poin hadiah tantangan yang sudah berakhir. Jam 00.30 Asia/Jakarta, bukan 00.00,
// supaya perhitungan tidak jatuh tepat di pergantian tanggal yang menentukan status tantangan.
Schedule::command('tantangan:hitung-kemajuan')
    ->dailyAt('00:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// PBI-13 Manajemen Lencana (Man-015): sapuan syarat lencana seluruh pengguna aktif. Jam 01.00,
// setelah tantangan:hitung-kemajuan, supaya tantangan yang baru selesai malam itu ikut terhitung.
Schedule::command('lencana:periksa')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
