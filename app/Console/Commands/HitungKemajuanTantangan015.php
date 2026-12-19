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
        $ringkas = ['diperiksa' => 0, 'berubah' => 0, 'dilewati' => 0];

        $tantanganIds = Challenge015::query()
            ->whereNull('closed_at')
            ->when($this->option('tantangan'), fn ($q, $id) => $q->whereKey((int) $id))
            ->orderBy('id')
            ->pluck('id');

        foreach ($tantanganIds as $tantanganId) {
            $this->prosesTantangan((int) $tantanganId, $penghitung, $ringkas);
        }

        if ($ringkas['berubah'] > 0) {
            $penghitung->lupakanPapanPeringkat();
        }

        $this->info("Kemajuan diperiksa: {$ringkas['diperiksa']} peserta, berubah: {$ringkas['berubah']}, dilewati: {$ringkas['dilewati']}.");

        return self::SUCCESS;
    }

    private function prosesTantangan(int $tantanganId, PenghitungKemajuanTantangan015 $penghitung, array &$ringkas): void
    {
        ChallengeUser015::query()
            ->with(['tantangan', 'pengguna'])
            ->where('challenge_id', $tantanganId)
            ->masihIkut()
            ->whereHas('pengguna', fn ($q) => $q->where('is_active', true))
            ->chunkById(200, function ($daftar) use ($penghitung, &$ringkas) {
                $this->prosesPotongan($daftar, $penghitung, $ringkas);
            }, 'user_id');
    }

    private function prosesPotongan(iterable $daftar, PenghitungKemajuanTantangan015 $penghitung, array &$ringkas): void
    {
        foreach ($daftar as $keikutsertaan) {
            if (! $keikutsertaan->tantangan instanceof Challenge015 || ! $keikutsertaan->pengguna) {
                $ringkas['dilewati']++;

                continue;
            }

            $ringkas['diperiksa']++;

            if ($penghitung->perbarui($keikutsertaan)) {
                $ringkas['berubah']++;
            }
        }
    }
}
