<?php

namespace App\Services;

use App\Models\ChallengeUser015;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

// KF-27 Statistik Dampak Komunitas (fitur pendukung, Alvin-111). Empat angka gabungan seluruh
// pengguna untuk halaman /komunitas dan bagian Angka di beranda. Hanya membaca activities, users,
// challenge_user, dan point_logs; tidak punya tabel sendiri dan tidak pernah memuat nama siapa pun.
//
// Arti tiap angka:
// - total_penurunan: kg CO2e yang berhasil dipangkas peserta tantangan. Per peserta dihitung
//   (garis dasar harian - rata-rata harian selama tantangan) x jumlah hari yang sudah berjalan,
//   memakai PenghitungKemajuanTantangan015 (PBI-15) supaya sama dengan kemajuan di kartu tantangan.
//   Yang emisinya justru naik dihitung nol, bukan negatif. Peserta yang garis dasarnya cuma
//   pengganti (belum punya riwayat sendiri) dan peserta yang belum mencatat selama tantangan tidak
//   ikut, karena penurunannya belum benar-benar diketahui.
// - pengguna_aktif: akun aktif yang mencatat aktivitas atau mendapat poin dalam 30 hari terakhir.
// - tantangan_selesai: keikutsertaan tantangan berstatus selesai (lulus target).
// - pohon: total_penurunan dibagi serapan satu pohon dewasa setahun.
// Akun nonaktif tidak ikut di angka mana pun.
class RingkasanKomunitas111
{
    public const ZONA = 'Asia/Jakarta';

    public const KUNCI = 'komunitas_statistik_111';

    // Salinan terakhir tanpa kedaluwarsa, untuk keadaan galat ("Data per 2 jam lalu.")
    public const KUNCI_TERAKHIR = 'komunitas_statistik_111_terakhir';

    public const UMUR_DETIK = 3600;

    public const HARI_AKTIF = 30;

    // Satu pohon dewasa menyerap sekitar 21,77 kg CO2 setahun (European Environment Agency,
    // dikutip juga oleh Arbor Day Foundation); dibulatkan supaya mudah dibayangkan.
    public const KG_PER_POHON = 22.0;

    public function __construct(private readonly PenghitungKemajuanTantangan015 $penghitung) {}

    // Untuk API: hitung ulang jika cache satu jam sudah habis. Jika penghitungan gagal, kembalikan
    // salinan terakhir yang ditandai basi; jika salinan pun belum ada, galatnya diteruskan.
    public function ambil(): array
    {
        try {
            return Cache::remember(self::KUNCI, self::UMUR_DETIK, function () {
                $data = $this->hitung();
                Cache::forever(self::KUNCI_TERAKHIR, $data);

                return $data;
            }) + ['basi' => false];
        } catch (Throwable $galat) {
            report($galat);
            $terakhir = $this->bacaCache(self::KUNCI_TERAKHIR);

            if ($terakhir === null) {
                throw $galat;
            }

            return $terakhir + ['basi' => true];
        }
    }

    // Untuk halaman: hanya membaca cache tanpa menghitung, supaya halaman tetap cepat terbuka.
    // null berarti belum ada angka sama sekali; layar menampilkan kerangka lalu memanggil API.
    public function tersimpan(): ?array
    {
        $segar = $this->bacaCache(self::KUNCI);
        if ($segar !== null) {
            return $segar + ['basi' => false];
        }

        $terakhir = $this->bacaCache(self::KUNCI_TERAKHIR);

        return $terakhir === null ? null : $terakhir + ['basi' => true];
    }

    public function lupakan(): void
    {
        Cache::forget(self::KUNCI);
    }

    public function hitung(): array
    {
        $hariIni = CarbonImmutable::now(self::ZONA)->startOfDay();
        $total = $this->totalPenurunan($hariIni);

        return [
            'total_penurunan' => round($total, 2),
            'pengguna_aktif' => $this->penggunaAktif($hariIni),
            'tantangan_selesai' => $this->tantanganSelesai(),
            'pohon' => self::pohon($total),
            'perbandingan' => self::kalimatPohon($total),
            'satuan' => 'kg CO2e',
            'diperbarui' => CarbonImmutable::now(self::ZONA)->toIso8601String(),
        ];
    }

    public static function pohon(float $kg): int
    {
        return (int) round(max(0.0, $kg) / self::KG_PER_POHON);
    }

    public static function kalimatPohon(float $kg): string
    {
        $pohon = self::pohon($kg);
        $jumlah = $kg > 0 && $pohon === 0 ? 'kurang dari 1' : number_format($pohon, 0, ',', '.');

        return 'Setara dengan '.$jumlah.' pohon menyerap karbon selama setahun.';
    }

    // "Data per 2 jam lalu." untuk keadaan basi; dipakai juga oleh JS dengan rumus yang sama.
    public static function waktuLalu(string $iso, ?CarbonImmutable $sekarang = null): string
    {
        $sekarang ??= CarbonImmutable::now(self::ZONA);
        $menit = max(0, (int) floor(($sekarang->getTimestamp() - CarbonImmutable::parse($iso)->getTimestamp()) / 60));

        return match (true) {
            $menit < 1 => 'baru saja',
            $menit < 60 => $menit.' menit lalu',
            $menit < 60 * 24 => intdiv($menit, 60).' jam lalu',
            default => intdiv($menit, 60 * 24).' hari lalu',
        };
    }

    public static function kosong(array $data): bool
    {
        return (float) $data['total_penurunan'] === 0.0
            && (int) $data['pengguna_aktif'] === 0
            && (int) $data['tantangan_selesai'] === 0;
    }

    private function idAkunAktif()
    {
        return DB::table('users')->select('id')->where('is_active', true);
    }

    private function penggunaAktif(CarbonImmutable $hariIni): int
    {
        $mulai = $hariIni->subDays(self::HARI_AKTIF - 1);

        $pencatat = DB::table('activities')
            ->whereIn('user_id', $this->idAkunAktif())
            ->whereDate('activity_date', '>=', $mulai->toDateString())
            ->whereDate('activity_date', '<=', $hariIni->toDateString())
            ->distinct()
            ->pluck('user_id');

        // point_logs.created_at disimpan dalam UTC (zona aplikasi), jadi batasnya diubah ke UTC dulu
        $peraihPoin = Schema::hasTable('point_logs')
            ? DB::table('point_logs')
                ->whereIn('user_id', $this->idAkunAktif())
                ->where('created_at', '>=', $mulai->utc()->toDateTimeString())
                ->distinct()
                ->pluck('user_id')
            : collect();

        return $pencatat->merge($peraihPoin)->map(fn ($id) => (int) $id)->unique()->count();
    }

    private function tantanganSelesai(): int
    {
        if (! Schema::hasTable('challenge_user')) {
            return 0;
        }

        return DB::table('challenge_user')
            ->where('status', 'selesai')
            ->whereIn('user_id', $this->idAkunAktif())
            ->count();
    }

    private function totalPenurunan(CarbonImmutable $hariIni): float
    {
        if (! Schema::hasTable('challenge_user')) {
            return 0.0;
        }

        // Yang mundur tidak dihitung; tantangan yang belum dimulai belum punya hari berjalan
        $keikutsertaan = ChallengeUser015::query()
            ->masihIkut()
            ->whereIn('user_id', $this->idAkunAktif())
            ->whereHas('tantangan', fn ($q) => $q->whereDate('start_date', '<=', $hariIni->toDateString()))
            ->with('tantangan')
            ->get();

        $total = 0.0;
        foreach ($keikutsertaan as $ikut) {
            $hasil = $this->penghitung->hitung($ikut);

            if ($hasil['garis_dasar_pengganti'] || $hasil['rata_sekarang'] === null) {
                continue;
            }

            $total += max(0.0, $hasil['garis_dasar'] - $hasil['rata_sekarang']) * $hasil['hari_berjalan'];
        }

        return $total;
    }

    // Cache yang rusak atau tidak bisa dibaca dianggap kosong, bukan membuat halaman gagal
    private function bacaCache(string $kunci): ?array
    {
        try {
            $nilai = Cache::get($kunci);
        } catch (Throwable $galat) {
            report($galat);

            return null;
        }

        return is_array($nilai) ? $nilai : null;
    }
}
