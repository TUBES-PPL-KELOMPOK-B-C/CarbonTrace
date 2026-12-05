<?php

namespace App\Console\Commands;

use App\Models\User314;
use App\Services\PemeriksaSyaratLencana015;
use Illuminate\Console\Command;

// PBI-13: sapuan harian seluruh pengguna aktif. Pemeriksaan otomatis lain hanya terpicu saat
// aktivitas dicatat atau tantangan selesai, sedangkan runtutan (users.streak_count) dan poin bisa
// berubah dari modul lain tanpa memicu apa pun. Sapuan ini menangkap sisanya, termasuk pengguna
// lama yang syaratnya sudah terpenuhi sebelum pemeriksaan otomatis ada.
class PeriksaLencana015 extends Command
{
    protected $signature = 'lencana:periksa';

    protected $description = 'Periksa syarat lencana seluruh pengguna aktif dan berikan yang sudah layak (PBI-13)';

    public function handle(PemeriksaSyaratLencana015 $pemeriksa): int
    {
        $diperiksa = 0;
        $diberikan = 0;

        User314::query()
            ->where('is_active', true)
            ->chunkById(200, function ($daftar) use ($pemeriksa, &$diperiksa, &$diberikan) {
                foreach ($daftar as $pengguna) {
                    $diperiksa++;
                    $diberikan += $pemeriksa->periksa($pengguna)->count();
                }
            });

        $this->info("Lencana diperiksa: {$diperiksa} pengguna, diberikan: {$diberikan}.");

        return self::SUCCESS;
    }
}
