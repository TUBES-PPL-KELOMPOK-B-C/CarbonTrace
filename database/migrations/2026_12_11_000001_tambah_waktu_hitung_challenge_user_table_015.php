<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-15 Keikutsertaan Tantangan (KF-16) - Modul Gamifikasi (Man-015).
//
// Waktu terakhir kemajuan peserta dihitung, untuk tulisan "Terakhir dihitung" di kartu.
// updated_at tidak bisa dipakai: kolom itu hanya bergeser saat angkanya berubah, sehingga
// peserta yang angkanya tetap akan terlihat seperti tidak pernah dihitung ulang.
// Null berarti belum pernah dihitung sejak mendaftar.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('challenge_user', function (Blueprint $table) {
            $table->timestamp('calculated_at')->nullable()->after('current_avg');
        });
    }

    public function down(): void
    {
        Schema::table('challenge_user', function (Blueprint $table) {
            $table->dropColumn('calculated_at');
        });
    }
};
