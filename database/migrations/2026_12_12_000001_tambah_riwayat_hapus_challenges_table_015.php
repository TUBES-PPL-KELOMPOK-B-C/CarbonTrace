<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-14 Manajemen Tantangan - Modul Gamifikasi (Man-015): riwayat tantangan yang dihapus.
//
// Tantangan yang dihapus admin tidak lagi hilang dari basis data. deleted_at menyembunyikannya dari
// semua halaman (SoftDeletes), dan deleted_by mencatat admin yang menghapusnya untuk tab "Dihapus".
//
// deleted_by sengaja tanpa kunci asing: di SQLite, menambah kunci asing membangun ulang seluruh
// tabel challenges, yang dirujuk challenge_user dengan cascadeOnDelete.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            $table->dropColumn(['deleted_at', 'deleted_by']);
        });
    }
};
