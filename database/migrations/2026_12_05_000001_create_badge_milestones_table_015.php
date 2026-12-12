<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-13 Manajemen Lencana - Modul Gamifikasi (Man-015): tahapan lencana.
//
// Satu lencana dipecah menjadi beberapa tahap kecil (paling banyak empat). Tahap terakhir sama
// dengan lencana penuh dan tetap dicatat di badge_user; tabel ini hanya mencatat tahap-tahap
// sebelumnya, beserta poin yang dibayarkan dan kapan tahap itu sudah dirayakan di galeri.
//
// Kunci unik (user_id, badge_id, tahap) adalah pengaman utamanya: satu tahap hanya bisa tercatat,
// dibayar, dan dirayakan sekali, sekalipun dua pemeriksaan berjalan di detik yang sama.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badge_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
            $table->unsignedTinyInteger('tahap');
            $table->integer('points')->default(0);
            $table->timestamp('reached_at')->nullable();
            // Null = belum dirayakan di galeri; diisi saat animasinya ditampilkan sekali.
            $table->timestamp('celebrated_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'badge_id', 'tahap']);
            $table->index(['user_id', 'celebrated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_milestones');
    }
};
