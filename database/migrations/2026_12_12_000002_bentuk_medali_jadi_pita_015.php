<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// PBI-13 Manajemen Lencana - Modul Gamifikasi (Man-015): medali berganti rupa menjadi pita kain
// bordir, dan kolom shape sekarang menyimpan potongan ujung bawah pitanya.
//
// Hanya nilai yang dipetakan; struktur tabel tidak disentuh, karena di SQLite mengubah kolom
// membangun ulang tabel badges yang dirujuk badge_user. Default kolom tetap 'bulat': nilai yang
// tidak dikenali jatuh ke ujung bawaan jenisnya lewat Badge015::kelasMedali().
return new class extends Migration
{
    private const PETA = [
        'bulat' => 'runcing',
        'perisai' => 'datar',
        'heksagon' => 'lengkung',
        'bintang' => 'walet',
        'ketupat' => 'zigzag',
    ];

    public function up(): void
    {
        foreach (self::PETA as $lama => $baru) {
            DB::table('badges')->where('shape', $lama)->update(['shape' => $baru]);
        }
    }

    public function down(): void
    {
        foreach (self::PETA as $lama => $baru) {
            DB::table('badges')->where('shape', $baru)->update(['shape' => $lama]);
        }
    }
};
