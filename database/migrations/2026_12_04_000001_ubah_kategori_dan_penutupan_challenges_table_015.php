<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-14 Manajemen Tantangan - Modul Gamifikasi (Man-015), perbaikan tinjauan.
//
// 1. category_id: kategori yang dihapus di PBI-07 tidak lagi ikut menghapus tantangannya.
//    Tantangan tetap ada dengan label "Kategori kosong" (kasus batas README PBI-14).
// 2. closed_at: tanda tantangan ditutup admin. Sebelumnya penutupan memangkas end_date, yang
//    merusak riwayat periode dan gagal untuk tantangan yang mulai hari ini atau belum mulai.
//
// Migrasi baru, bukan menyunting 2026_11_23_000003: berkas itu sudah ada di main dan sudah
// dijalankan di basis data anggota lain, jadi suntingan di sana tidak akan pernah sampai.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('challenges', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->change();
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
            $table->timestamp('closed_at')->nullable()->after('reward_points');
        });
    }

    public function down(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn('closed_at');
        });

        Schema::table('challenges', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable(false)->change();
            $table->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
        });
    }
};
