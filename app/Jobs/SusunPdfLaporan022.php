<?php

namespace App\Jobs;

use App\Models\SavedReport022;
use App\Notifications\LaporanTersusun022;
use App\Services\PdfLaporan022;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

// PBI-12: menyusun PDF laporan berentang panjang di antrean (php artisan queue:work), supaya
// permintaan web tidak kehabisan waktu. Kemajuannya disimpan di cache dan dibaca halaman laporan
// lewat GET /api/laporan/{laporan}/pdf/{token}. Setelah selesai, pemilik dikabari lewat lonceng.
class SusunPdfLaporan022 implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public readonly int $laporanId, public readonly string $token) {}

    public static function kunci(string $token): string
    {
        return "laporan-pdf:{$token}";
    }

    public static function berkas(string $token): string
    {
        return "laporan-pdf/{$token}.pdf";
    }

    public static function catat(string $token, array $isi): void
    {
        Cache::put(self::kunci($token), $isi + (Cache::get(self::kunci($token)) ?? []), now()->addDay());
    }

    public function handle(PdfLaporan022 $pdf): void
    {
        $laporan = SavedReport022::find($this->laporanId);
        if (! $laporan) {
            self::catat($this->token, ['status' => 'gagal', 'pesan' => 'Laporan sudah dihapus.']);

            return;
        }

        self::catat($this->token, ['status' => 'menyusun', 'persen' => 15]);
        $isi = $pdf->susun($laporan, fn (int $persen) => self::catat($this->token, ['persen' => $persen]));

        $this->bersihkanBerkasLama();
        Storage::disk('local')->put(self::berkas($this->token), $isi);
        self::catat($this->token, ['status' => 'selesai', 'persen' => 100]);

        $laporan->user?->notify(new LaporanTersusun022($laporan, $this->token));
    }

    public function failed(?Throwable $e): void
    {
        self::catat($this->token, ['status' => 'gagal', 'pesan' => 'Laporan gagal disusun. Coba lagi atau persempit rentangnya.']);
    }

    // Berkas PDF hanya disimpan sementara: yang lebih tua dari sehari dihapus.
    private function bersihkanBerkasLama(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files('laporan-pdf') as $berkas) {
            if ($disk->lastModified($berkas) < now()->subDay()->getTimestamp()) {
                $disk->delete($berkas);
            }
        }
    }
}
