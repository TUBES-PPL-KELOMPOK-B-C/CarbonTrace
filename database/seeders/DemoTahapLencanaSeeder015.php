<?php

namespace Database\Seeders;

use App\Models\Badge015;
use App\Models\User314;
use App\Services\PemeriksaSyaratLencana015;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// PBI-13: data contoh untuk melihat nama tahap romawi dan animasi medali di galeri akun
// pengguna@carbontrace.id: satu lencana berhenti di tahap I, satu lagi diraih penuh sampai
// tahap IV (masuk rak "Terbuka").
//
// Tahap di galeri dihitung dari capaian sungguhan, jadi ambang kedua lencana disetel dari
// jumlah aktivitas akun itu saat seeder dijalankan (n):
//   - Demo Pencatat  : ambang n, 2n, 3n, 4n           -> tahap I (Perunggu), "Demo Pencatat I"
//   - Demo Penjelajah: ambang n/4, n/2, 3n/4, n (bulat) -> tahap IV, diraih penuh
// Kalau akun mencatat aktivitas baru, Demo Pencatat bisa naik ke tahap II; jalankan ulang
// seeder ini untuk menyetel ulang ambangnya.
//
// Sengaja tidak dipanggil DatabaseSeeder. Jalankan sendiri setelah migrate --seed:
//     php artisan db:seed --class=DemoTahapLencanaSeeder015
class DemoTahapLencanaSeeder015 extends Seeder
{
    private const EMAIL = 'pengguna@carbontrace.id';

    public function run(PemeriksaSyaratLencana015 $pemeriksa): void
    {
        $pengguna = User314::query()->where('email', self::EMAIL)->first();

        if (! $pengguna) {
            $this->command?->warn('Akun '.self::EMAIL.' belum ada. Jalankan migrate --seed dulu.');

            return;
        }

        $n = (int) $pemeriksa->capaian($pengguna)['aktivitas'];

        // Empat ambang berbeda untuk lencana penuh butuh paling sedikit 4 aktivitas.
        if ($n < 4) {
            $this->command?->warn("Akun ini baru punya {$n} aktivitas; butuh paling sedikit 4. Catat aktivitas dulu.");

            return;
        }

        $this->lencana('Demo Pencatat', 'Contoh lencana yang baru sampai tahap I.', 'buku', 'datar',
            [$n, 2 * $n, 3 * $n, 4 * $n]);

        $this->lencana('Demo Penjelajah', 'Contoh lencana yang diraih penuh sampai tahap IV.', 'bintang', 'runcing',
            [(int) ceil($n / 4), (int) ceil($n / 2), (int) ceil($n * 3 / 4), $n]);

        // Tahap dan peraih ditulis lewat pemeriksaan sungguhan, sama dengan sapuan harian.
        DB::transaction(fn () => $pemeriksa->periksa($pengguna));

        $this->command?->info("Lencana demo disetel dari {$n} aktivitas. Masuk sebagai ".self::EMAIL.' lalu buka /lencana.');
    }

    // Membuat atau menyetel ulang satu lencana demo dengan ambang tahap tertentu (logam bawaan).
    private function lencana(string $nama, string $uraian, string $ikon, string $bentuk, array $ambang): void
    {
        $tiers = array_map(fn (int $nilai, int $i) => [
            'ambang' => $nilai,
            'logam' => Badge015::LOGAM_BAWAAN[$i],
        ], $ambang, array_keys($ambang));

        Badge015::updateOrCreate(['name' => $nama], [
            'description' => $uraian,
            'icon' => $ikon,
            'shape' => $bentuk,
            'type' => 'aktivitas',
            'required_value' => end($ambang),
            'tiers' => $tiers,
            'is_active' => true,
        ]);
    }
}
