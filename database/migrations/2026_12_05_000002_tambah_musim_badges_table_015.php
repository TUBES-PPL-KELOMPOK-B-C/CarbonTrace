<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-13 Manajemen Lencana - Modul Gamifikasi (Man-015): musim berlaku lencana.
//
// Lencana boleh diberi rentang tanggal, misalnya lencana event "Desember Hijau". Kedua kolom
// nullable: kosong berarti lencana permanen, jadi seluruh lencana yang sudah ada tetap berlaku
// tanpa perlu diisi ulang. Statusnya (akan datang, berjalan, selesai) dihitung dari tanggal,
// tidak disimpan, sama seperti status tantangan.
//
// Migrasi baru, bukan menyunting 2026_11_23_000001: berkas itu sudah ada di main.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->date('starts_at')->nullable()->after('is_active');
            $table->date('ends_at')->nullable()->after('starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->dropColumn(['starts_at', 'ends_at']);
        });
    }
};
