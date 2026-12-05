<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// PBI-13 Manajemen Lencana - Modul Gamifikasi (Man-015): tahap yang ditentukan admin, masing-masing
// dengan warna logamnya, dan template bingkai profil.
//
// badges.tiers: daftar tahap [{"ambang": 300, "logam": "perunggu"}, ...], 1 sampai 5 tahap, angka
// naik. Tahap terakhir sama dengan required_value (lencana penuh), dan logamnya disalin ke kolom
// metal supaya bingkai dan data lama tetap punya satu warna utama. Disimpan sebagai JSON di baris
// lencana, bukan tabel sendiri: tahap selalu dibaca bersama lencananya, jadi galeri dan sapuan
// pemeriksaan tidak butuh kueri tambahan per lencana.
//
// badges.frame_style: template bingkai (cincin, daun, gerigi, orbit, aurora) atau null = lencana
// tidak memberi bingkai. Menggantikan centang gives_frame; lencana yang dulu memberi bingkai
// menjadi "cincin", rupa yang sama dengan bingkai sebelumnya.
//
// Lencana lama diisi dari pembagian empat tahap yang dipakai selama ini, jadi nomor tahap di
// badge_milestones tetap cocok.
return new class extends Migration
{
    private const LOGAM_BAWAAN = ['perunggu', 'perak', 'emas', 'zamrud', 'obsidian'];

    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->json('tiers')->nullable()->after('required_value');
            $table->string('frame_style', 20)->nullable()->after('metal');
        });

        DB::table('badges')->orderBy('id')->get()->each(function ($lencana) {
            $ambang = $this->ambangLama((float) $lencana->required_value);
            $tahap = array_map(fn (float $nilai, int $i) => [
                'ambang' => $nilai,
                'logam' => self::LOGAM_BAWAAN[$i],
            ], $ambang, array_keys($ambang));

            DB::table('badges')->where('id', $lencana->id)->update([
                'tiers' => json_encode($tahap),
                'metal' => end($tahap)['logam'] ?? $lencana->metal,
                'frame_style' => $lencana->gives_frame ? 'cincin' : null,
            ]);
        });

        Schema::table('badges', function (Blueprint $table) {
            $table->dropColumn('gives_frame');
        });
    }

    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            $table->boolean('gives_frame')->default(false)->after('metal');
        });

        DB::table('badges')->whereNotNull('frame_style')->update(['gives_frame' => true]);

        Schema::table('badges', function (Blueprint $table) {
            $table->dropColumn(['tiers', 'frame_style']);
        });
    }

    // Salinan rumus lama Badge015::ambangTahap() (sebelum migration ini), ditulis ulang di sini
    // supaya migration tidak berubah hasilnya kalau rumus di model berubah.
    private function ambangLama(float $syarat): array
    {
        if ($syarat <= 0) {
            return [];
        }

        $ambang = [];

        for ($n = 1; $n < 4; $n++) {
            $nilai = (float) ceil($syarat * $n / 4 - 1e-9);

            if ($nilai > 0 && $nilai < $syarat && ! in_array($nilai, $ambang, true)) {
                $ambang[] = $nilai;
            }
        }

        $ambang[] = $syarat;

        return $ambang;
    }
};
