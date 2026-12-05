<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-13 Manajemen Lencana - Modul Gamifikasi (Man-015): medali rakitan dan bingkai profil.
//
// badges: admin merakit medali dari bentuk dan warna logam (ikonnya sudah ada di kolom icon),
// lalu boleh menandai lencana sebagai pemberi bingkai profil. Nilai bawaannya bulat + zamrud,
// sama dengan tampilan hijau sebelum fitur ini, jadi lencana lama tidak berubah rupa.
//
// badge_user: bingkai yang sedang dipakai pengguna disimpan di baris lencana yang ia raih, bukan
// di tabel users milik modul akun. Paling banyak satu baris aktif per pengguna (dijaga layanan
// BingkaiAvatar015 di dalam transaksi).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->string('shape', 20)->default('bulat')->after('icon');
            $table->string('metal', 20)->default('zamrud')->after('shape');
            $table->boolean('gives_frame')->default(false)->after('metal');
        });

        Schema::table('badge_user', function (Blueprint $table) {
            $table->boolean('frame_active')->default(false)->after('earned_at');
            $table->index(['user_id', 'frame_active']);
        });
    }

    public function down(): void
    {
        Schema::table('badge_user', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'frame_active']);
            $table->dropColumn('frame_active');
        });

        Schema::table('badges', function (Blueprint $table) {
            $table->dropColumn(['shape', 'metal', 'gives_frame']);
        });
    }
};
