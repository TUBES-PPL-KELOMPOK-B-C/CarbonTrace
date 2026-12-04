<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-15 Keikutsertaan Tantangan - Modul Gamifikasi (Man-015), perbaikan tinjauan.
//
// Garis dasar dan rata-rata sekarang disimpan hasil hitungan penjadwal, supaya API progres
// cukup membaca baris, bukan menghitung ulang dari tabel activities setiap kali halaman dimuat.
// Ketiganya nullable: null berarti "belum dihitung", berbeda dari 0 yang berarti hasil hitungan.
//
// Migrasi baru, bukan menyunting 2026_11_23_000004: berkas itu sudah ada di main.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('challenge_user', function (Blueprint $table) {
            $table->decimal('baseline_emission', 12, 4)->nullable()->after('progress');
            $table->boolean('baseline_is_fallback')->nullable()->after('baseline_emission');
            $table->decimal('current_avg', 12, 4)->nullable()->after('baseline_is_fallback');
        });
    }

    public function down(): void
    {
        Schema::table('challenge_user', function (Blueprint $table) {
            $table->dropColumn(['baseline_emission', 'baseline_is_fallback', 'current_avg']);
        });
    }
};
