<?php

namespace App\Console\Commands;

use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Services\PenghitungKemajuanTantangan015;
use Illuminate\Console\Command;

// PBI-15: dijalankan penjadwal sekali sehari (routes/console.php), pukul 00.30 Asia/Jakarta.
//
// Kenapa terjadwal, bukan dihitung saat halaman dibuka: satu kali membuka /tantangan-saya bisa
// memaksa sistem membaca seluruh riwayat emisi tiap peserta tiap tantangan. Dijalankan sekali
// sehari, bebannya tetap dan angkanya cukup segar — kemajuan harian memang berubah per hari.
//
// Kenapa pukul 00.30, bukan 00.00: tantangan yang berakhir kemarin baru benar-benar "berakhir"
// setelah tengah malam Jakarta, dan jeda setengah jam menjauhkan perhitungan dari pergantian
// tanggal supaya status yang dinilai sudah pasti.
class HitungKemajuanTantangan015 extends Command
{
    protected $signature = 'tantangan:hitung-kemajuan
                            {--tantangan= : Hanya hitung satu tantangan menurut id-nya}';

    protected $description = 'Hitung ulang kemajuan peserta tantangan dan bayarkan poin hadiah yang jatuh tempo (PBI-15)';

    public function handle(PenghitungKemajuanTantangan015 $penghitung): int
    {
        $diperiksa = 0;
        $berubah = 0;
        $dilewati = 0;

        // Iterasi per tantangan dulu, baru peserta dicicil per 200 baris di dalamnya.
        //
        // Kenapa tidak langsung chunkById(..., 'challenge_id') atas seluruh challenge_user:
        // kunci utamanya gabungan (user_id + challenge_id), jadi challenge_id tidak unik.
        // chunkById meneruskan halaman dengan "challenge_id > id terakhir", sehingga peserta
        // yang tersisa di tantangan yang sama saat batas 200 baris jatuh di tengahnya
        // terlewat selamanya dan tidak pernah dibayar. Di dalam satu tantangan, user_id unik,
        // jadi kolom itulah yang aman dipakai sebagai penanda halaman.
        $tantanganIds = Challenge015::query()
            // Tantangan yang ditutup admin tidak dinilai: kemajuannya dibekukan di angka terakhir.
            ->whereNull('closed_at')
            ->when($this->option('tantangan'), fn ($q, $id) => $q->whereKey((int) $id))
            ->orderBy('id')
            ->pluck('id');

        foreach ($tantanganIds as $tantanganId) {
            ChallengeUser015::query()
                ->with(['tantangan', 'pengguna'])
                ->where('challenge_id', $tantanganId)
                ->masihIkut()
                // Peserta yang akunnya dinonaktifkan tidak ikut dihitung maupun dibayar.
                ->whereHas('pengguna', fn ($q) => $q->where('is_active', true))
                // Dicicil per 200 baris: tantangan populer bisa punya ribuan peserta, dan
                // memuat semuanya sekaligus membuat pemakaian memori tumbuh seiring jumlahnya.
                ->chunkById(200, function ($daftar) use ($penghitung, &$diperiksa, &$berubah, &$dilewati) {
                    foreach ($daftar as $keikutsertaan) {
                        if (! $keikutsertaan->tantangan instanceof Challenge015 || ! $keikutsertaan->pengguna) {
                            $dilewati++;

                            continue;
                        }

                        $diperiksa++;

                        if ($penghitung->perbarui($keikutsertaan)) {
                            $berubah++;
                        }
                    }
                }, 'user_id');
        }

        // Urutan "penurunan" di papan peringkat PBI-20 merata-ratakan kolom progress, jadi
        // cache-nya ikut dibersihkan bila ada kemajuan yang berubah malam ini.
        if ($berubah > 0) {
            $penghitung->lupakanPapanPeringkat();
        }

        $this->info("Kemajuan diperiksa: {$diperiksa} peserta, berubah: {$berubah}, dilewati: {$dilewati}.");

        return self::SUCCESS;
    }
}
