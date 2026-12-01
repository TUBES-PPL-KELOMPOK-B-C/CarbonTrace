<?php

namespace Database\Seeders;

use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Services\PenghitungKemajuanTantangan015;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// PBI-15: menanam riwayat emisi bagi peserta yang sudah dibuat seeder PBI-14, supaya batang
// kemajuan di /tantangan-saya menunjukkan angka nyata, bukan nol.
//
// Kemajuan tidak bisa diseed sebagai angka: ia hasil hitungan dari tabel `activities`. Jadi yang
// ditanam di sini adalah catatan aktivitasnya, lalu kemajuannya dihitung oleh service yang sama
// yang dipakai penjadwal harian — dengan begitu data contoh tidak mungkin melanggar aturannya.
//
// Riwayat ditanam **satu kali per pengguna**, bukan per keikutsertaan. Seorang peserta bisa ikut
// beberapa tantangan dengan periode yang saling tumpang tindih, dan catatan yang sama dibaca oleh
// semua tantangan yang periodenya memuat tanggal itu. Menanam per keikutsertaan membuat emisi
// seseorang bertumpuk dan angka kemajuannya tidak bisa dijelaskan dari mana pun.
class KeikutsertaanTantanganSeeder015 extends Seeder
{
    // Pola penurunan emisi per pengguna. Dibuat berbeda-beda supaya layar memuat beberapa keadaan
    // sekaligus: jauh melewati target, pas di target, masih tertinggal, dan tidak mencatat sama sekali.
    private const PENURUNAN = [0.20, 0.35, 0.10, 0.05, 0.50, null];

    private const EMISI_DASAR_HARIAN = 5.0;

    public function run(PenghitungKemajuanTantangan015 $penghitung): void
    {
        $faktor = DB::table('emission_factors')->value('id');

        if (! $faktor) {
            return;
        }

        $semua = ChallengeUser015::query()
            ->with(['tantangan', 'pengguna'])
            ->masihIkut()
            ->get()
            ->filter(fn (ChallengeUser015 $baris) => $baris->tantangan && $baris->pengguna);

        $urutan = 0;

        // Satu pengguna, satu riwayat utuh: kebiasaan lama lalu penurunan yang berlaku sejak
        // tantangan pertamanya mulai. Titik baliknya satu, jadi berapa pun tantangan yang ia
        // ikuti, angka kemajuannya bisa ditelusuri ke satu perubahan kebiasaan yang sama.
        foreach ($semua->groupBy('user_id') as $barisPengguna) {
            $turun = self::PENURUNAN[$urutan % count(self::PENURUNAN)];
            $urutan++;

            // null berarti peserta ini sengaja tidak mencatat apa pun: kartunya harus
            // menunjukkan kemajuan nol, bukan seratus.
            if ($turun === null) {
                continue;
            }

            $titikBalik = $barisPengguna
                ->map(fn (ChallengeUser015 $baris) => $penghitung->tanggalMasuk($baris, $baris->tantangan))
                ->sort()
                ->first();

            $this->tanamRiwayat((int) $barisPengguna->first()->user_id, (int) $faktor, $titikBalik, $turun);
        }

        // Seluruh baris dihitung ulang setelah riwayatnya lengkap — termasuk peserta tanpa catatan,
        // supaya status warisan "aktif" ikut tertulis dengan nilai baku.
        foreach ($semua as $baris) {
            $penghitung->perbarui($baris);
        }
    }

    // Riwayat 90 hari sebelum titik balik dipakai supaya periode pembanding tantangan terpanjang
    // pun (seeder PBI-14 memakai sampai 30 hari) seluruhnya jatuh di zona kebiasaan lama.
    private const HARI_KEBIASAAN_LAMA = 90;

    private function tanamRiwayat(int $penggunaId, int $faktorId, CarbonImmutable $titikBalik, float $turun): void
    {
        // Sebelum titik balik: kebiasaan lamanya, yang menjadi garis dasar tiap tantangan.
        for ($i = 1; $i <= self::HARI_KEBIASAAN_LAMA; $i++) {
            $this->catat($penggunaId, $faktorId, $titikBalik->subDays($i), self::EMISI_DASAR_HARIAN);
        }

        // Sejak titik balik sampai hari ini: emisi yang sudah turun.
        for ($hari = $titikBalik; ! $hari->greaterThan(Challenge015::hariIni()); $hari = $hari->addDay()) {
            $this->catat($penggunaId, $faktorId, $hari, self::EMISI_DASAR_HARIAN * (1 - $turun));
        }
    }

    private function catat(int $penggunaId, int $faktorId, CarbonImmutable $tanggal, float $emisi): void
    {
        DB::table('activities')->insert([
            'user_id' => $penggunaId,
            'emission_factor_id' => $faktorId,
            'amount' => 1,
            'emission' => round($emisi, 4),
            'activity_date' => $tanggal->toDateString(),
            'note' => 'Contoh data kemajuan tantangan (seeder PBI-15)',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
