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
        $kueri = ChallengeUser015::query()
            ->with(['tantangan', 'pengguna'])
            ->masihIkut()
            // Peserta yang akunnya dinonaktifkan tidak ikut dihitung maupun dibayar.
            ->whereHas('pengguna', fn ($q) => $q->where('is_active', true));

        if ($id = $this->option('tantangan')) {
            $kueri->where('challenge_id', (int) $id);
        }

        $diperiksa = 0;
        $berubah = 0;
        $dilewati = 0;

        // Dicicil per 200 baris: sekali jalan bisa menyentuh seluruh peserta seluruh tantangan,
        // dan memuat semuanya sekaligus membuat pemakaian memorinya tumbuh seiring jumlah peserta.
        $kueri->chunkById(200, function ($daftar) use ($penghitung, &$diperiksa, &$berubah, &$dilewati) {
            foreach ($daftar as $keikutsertaan) {
                // Baris yatim bisa ada kalau tantangannya dihapus admin sebelum poin dibayar.
                if (! $keikutsertaan->tantangan instanceof Challenge015 || ! $keikutsertaan->pengguna) {
                    $dilewati++;

                    continue;
                }

                $diperiksa++;

                if ($penghitung->perbarui($keikutsertaan)) {
                    $berubah++;
                }
            }
        }, 'challenge_id');

        $this->info("Kemajuan diperiksa: {$diperiksa} peserta, berubah: {$berubah}, dilewati: {$dilewati}.");

        return self::SUCCESS;
    }
}
