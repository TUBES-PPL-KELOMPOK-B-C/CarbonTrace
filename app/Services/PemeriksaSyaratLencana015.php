<?php

namespace App\Services;

use App\Models\Badge015;
use App\Models\BadgeMilestone015;
use App\Models\PointLog015;
use App\Models\User314;
use App\Notifications\LencanaTerbuka015;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// PBI-13: satu-satunya tempat yang memeriksa syarat lencana dan menulis ke badge_user.
// Dipanggil otomatis saat aktivitas tersimpan (GamifikasiServiceProvider015), saat tantangan
// selesai (PBI-15), oleh sapuan harian lencana:periksa, dan saat galeri dibuka.
class PemeriksaSyaratLencana015
{
    // Capaian dalam rentang musim, disimpan per pengguna dan rentang selama satu pemeriksaan,
    // supaya sepuluh lencana dengan musim yang sama tidak menjalankan kueri yang sama sepuluh kali.
    private array $capaianRentang = [];

    public function resetCacheRentang(): void
    {
        $this->capaianRentang = [];
    }

    private function dataLencana(): DataLencana015
    {
        return new DataLencana015($this);
    }

    private function ringkasAktivitas(int $penggunaId, ?CarbonImmutable $mulai = null, ?CarbonImmutable $akhir = null): object
    {
        return DB::table('activities')
            ->where('user_id', $penggunaId)
            ->when($mulai !== null, fn ($q) => $q->whereDate('activity_date', '>=', $mulai->toDateString()))
            ->when($akhir !== null, fn ($q) => $q->whereDate('activity_date', '<=', $akhir->toDateString()))
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(emission), 0) as emisi')
            ->first();
    }

    private function jumlahTantanganSelesai(int $penggunaId, ?CarbonImmutable $mulai = null, ?CarbonImmutable $akhir = null): float
    {
        return (float) DB::table('challenge_user')
            ->where('challenge_user.user_id', $penggunaId)
            ->where('challenge_user.status', 'selesai')
            ->when($mulai !== null && $akhir !== null, fn ($q) => $q
                ->join('challenges', 'challenges.id', '=', 'challenge_user.challenge_id')
                ->whereDate('challenges.end_date', '>=', $mulai->toDateString())
                ->whereDate('challenges.end_date', '<=', $akhir->toDateString()))
            ->count();
    }

    // Capaian pengguna untuk kelima jenis syarat, dikumpulkan dengan tiga kueri saja.
    // Hanya MEMBACA tabel milik anggota lain (users dan activities), tidak pernah mengubahnya.
    public function capaian(User314 $pengguna): array
    {
        $aktivitas = $this->ringkasAktivitas($pengguna->id);

        return [
            'poin' => (float) $pengguna->points,
            'runtutan' => (float) $pengguna->streak_count,
            'aktivitas' => (float) ($aktivitas->jumlah ?? 0),
            'emisi' => (float) ($aktivitas->emisi ?? 0),
            // Hanya status "selesai" (target tercapai) yang dihitung; gagal dan mundur tidak.
            'tantangan' => $this->jumlahTantanganSelesai($pengguna->id),
        ];
    }

    // Capaian pengguna di dalam rentang musim sebuah lencana.
    public function capaianDalamRentang(User314 $pengguna, CarbonImmutable $mulai, CarbonImmutable $selesai): array
    {
        $kunci = $pengguna->id.'|'.$mulai->toDateString().'|'.$selesai->toDateString();

        if (isset($this->capaianRentang[$kunci])) {
            return $this->capaianRentang[$kunci];
        }

        $aktivitas = $this->ringkasAktivitas($pengguna->id, $mulai, $selesai);
        $awalUtc = CarbonImmutable::parse($mulai->toDateString(), Badge015::ZONA)->utc();
        $akhirUtc = CarbonImmutable::parse($selesai->toDateString(), Badge015::ZONA)->addDay()->utc();

        return $this->capaianRentang[$kunci] = [
            'poin' => (float) DB::table('point_logs')
                ->where('user_id', $pengguna->id)
                ->where('created_at', '>=', $awalUtc)
                ->where('created_at', '<', $akhirUtc)
                ->sum('points'),
            'runtutan' => (float) $pengguna->streak_count,
            'aktivitas' => (float) ($aktivitas->jumlah ?? 0),
            'emisi' => (float) ($aktivitas->emisi ?? 0),
            'tantangan' => $this->jumlahTantanganSelesai($pengguna->id, $mulai, $selesai),
        ];
    }

    // Capaian yang berlaku untuk satu lencana: capaian sepanjang masa untuk lencana permanen,
    // capaian dalam rentang musim untuk lencana bermusim.
    public function capaianUntuk(User314 $pengguna, Badge015 $lencana, array $capaianPermanen): array
    {
        if (! $lencana->bermusim()) {
            return $capaianPermanen;
        }

        return $this->capaianDalamRentang(
            $pengguna,
            CarbonImmutable::parse($lencana->starts_at->toDateString()),
            CarbonImmutable::parse($lencana->ends_at->toDateString()),
        );
    }

    // Memeriksa seluruh lencana aktif dan memberikan yang syaratnya sudah terpenuhi.
    // Mengembalikan lencana yang BARU diraih pada pemeriksaan ini, untuk modal perayaan.
    public function periksa(User314 $pengguna): Collection
    {
        $this->capaianRentang = [];
        $capaian = $this->capaian($pengguna);
        $sudahDiraih = $this->idYangSudahDiraih($pengguna);

        // Tahap dicatat lebih dulu. Poin tahap menaikkan users.points, sehingga lencana jenis
        // "poin" bisa ikut terbuka: capaian dihitung ulang satu kali sebelum lencana diperiksa.
        // Pengulangannya berhenti di sini, karena tahap lencana jenis poin tidak memberi poin.
        if ($this->catatTahap($pengguna, $capaian, $sudahDiraih) > 0) {
            $this->capaianRentang = [];
            $capaian = $this->capaian($pengguna);
            $this->catatTahap($pengguna, $capaian, $sudahDiraih);
        }

        $layak = Badge015::aktif()
            ->whereNotIn('id', $sudahDiraih->all() ?: [0])
            ->get()
            ->filter(fn (Badge015 $lencana) => $this->memenuhi($lencana, $this->capaianUntuk($pengguna, $lencana, $capaian)))
            ->values();

        if ($layak->isEmpty()) {
            return $layak;
        }

        $sekarang = now();

        // insertOrIgnore satu per satu, bukan insert sekaligus: kalau dua permintaan memeriksa di
        // detik yang sama, baris kedua ditolak kunci unik badge_user tanpa galat — dan hanya
        // permintaan yang benar-benar menulis barisnya yang mengirim kabar ke lonceng, supaya
        // satu lencana tidak dikabarkan dua kali.
        $diberikan = $layak->filter(fn (Badge015 $lencana) => DB::table('badge_user')->insertOrIgnore([
            'user_id' => $pengguna->id,
            'badge_id' => $lencana->id,
            'earned_at' => $sekarang,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]) > 0)->values();

        $diberikan->each(fn (Badge015 $lencana) => $pengguna->notify(new LencanaTerbuka015($lencana)));

        return $diberikan;
    }

    // --- Tahapan lencana --------------------------------------------------------------------

    // Ambang tiap tahap. Rumusnya tinggal di Badge015, supaya kartu admin dan galeri memakai
    // hitungan yang sama dengan pemeriksaan ini.
    public function ambangTahap(Badge015 $lencana): array
    {
        return $lencana->ambangTahap();
    }

    // Berapa tahap yang sudah dilewati untuk satu capaian.
    public function tahapTercapai(array $ambang, float $capaian): int
    {
        return count(array_filter($ambang, fn (float $batas) => $capaian >= $batas));
    }

    // Mencatat tahap yang baru tercapai dan membayar poinnya. Mengembalikan jumlah poin yang
    // dibayarkan pada panggilan ini.
    //
    // Tahap terakhir tidak dicatat di sini: itu lencana penuh, urusan badge_user. Lencana yang
    // sudah diraih dilewati seluruhnya, termasuk yang diraih sebelum tahapan ada.
    public function catatTahap(User314 $pengguna, array $capaian, ?Collection $sudahDiraih = null): int
    {
        $sudahDiraih ??= $this->idYangSudahDiraih($pengguna);

        $lencanaTerbuka = Badge015::aktif()
            ->whereNotIn('id', $sudahDiraih->all() ?: [0])
            ->get();

        $dibayar = 0;

        // Pasangan (lencana, tahap) yang sudah tercatat diambil sekali di depan, supaya tahap
        // lama tidak membuka transaksi dan insertOrIgnore lagi di setiap pemeriksaan.
        $tercatat = DB::table('badge_milestones')
            ->where('user_id', $pengguna->id)
            ->whereIn('badge_id', $lencanaTerbuka->pluck('id')->all() ?: [0])
            ->get(['badge_id', 'tahap'])
            ->mapWithKeys(fn ($baris) => [$baris->badge_id.':'.$baris->tahap => true]);

        foreach ($lencanaTerbuka as $lencana) {
            $capaianLencana = $this->capaianUntuk($pengguna, $lencana, $capaian);

            if (! array_key_exists($lencana->type, $capaianLencana)) {
                continue;
            }

            $ambang = $this->ambangTahap($lencana);
            $sebelumAkhir = count($ambang) - 1;
            $tercapai = min($this->tahapTercapai($ambang, $capaianLencana[$lencana->type]), $sebelumAkhir);

            for ($tahap = 1; $tahap <= $tercapai; $tahap++) {
                if ($tercatat->has($lencana->id.':'.$tahap)) {
                    continue;
                }

                $dibayar += $this->tulisTahap($pengguna, $lencana, $tahap);
            }
        }

        if ($dibayar > 0) {
            PointLog015::lupakanPapanPeringkat();
        }

        return $dibayar;
    }

    // Satu baris tahap. insertOrIgnore lebih dulu, sama seperti badge_user: hanya permintaan yang
    // benar-benar menulis barisnya yang membayar poin, jadi tahap tidak pernah dibayar dua kali.
    private function tulisTahap(User314 $pengguna, Badge015 $lencana, int $tahap): int
    {
        $poin = $lencana->type === 'poin' ? 0 : BadgeMilestone015::POIN_TAHAP;
        $sekarang = now();

        return DB::transaction(function () use ($pengguna, $lencana, $tahap, $poin, $sekarang) {
            $tertulis = DB::table('badge_milestones')->insertOrIgnore([
                'user_id' => $pengguna->id,
                'badge_id' => $lencana->id,
                'tahap' => $tahap,
                'points' => $poin,
                'reached_at' => $sekarang,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]) > 0;

            if (! $tertulis || $poin <= 0) {
                return 0;
            }

            $alasan = PointLog015::alasanTahap($lencana->id, $tahap);

            // Pengaman kedua, sama seperti hadiah tantangan: baris poin dengan alasan yang sama
            // berarti tahap ini pernah dibayar (misalnya barisnya dihapus lalu dicatat ulang).
            if (PointLog015::query()->where('user_id', $pengguna->id)->where('reason', $alasan)->exists()) {
                return 0;
            }

            PointLog015::create([
                'user_id' => $pengguna->id,
                'points' => $poin,
                'reason' => $alasan,
                'created_at' => $sekarang,
            ]);

            $pengguna->increment('points', $poin);

            return $poin;
        });
    }

    public function posisiJalur(array $ambang, float $capaian): float
    {
        return $this->dataLencana()->posisiJalur($ambang, $capaian);
    }

    public function rayakanTahapBaru(User314 $pengguna): Collection
    {
        return $this->dataLencana()->rayakanTahapBaru($pengguna);
    }

    // Satu lencana memenuhi syarat bila capaian pada jenisnya sudah menyamai required_value.
    public function memenuhi(Badge015 $lencana, array $capaian): bool
    {
        if (! array_key_exists($lencana->type, $capaian)) {
            return false;
        }

        return $capaian[$lencana->type] >= (float) $lencana->required_value;
    }

    public function galeri(User314 $pengguna): Collection
    {
        return $this->dataLencana()->galeri($pengguna);
    }

    public function rayakanYangBelumDibaca(User314 $pengguna): Collection
    {
        return $this->dataLencana()->rayakanYangBelumDibaca($pengguna);
    }

    public function idYangSudahDiraih(User314 $pengguna): Collection
    {
        return DB::table('badge_user')->where('user_id', $pengguna->id)->pluck('badge_id');
    }

    public function ringkasanPengguna(Collection $daftarLencana): Collection
    {
        return $this->dataLencana()->ringkasanPengguna($daftarLencana);
    }

    public function daftarPengguna(Badge015 $lencana): array
    {
        return $this->dataLencana()->daftarPengguna($lencana);
    }

    public function sudahAdaKemajuan(Badge015 $lencana): bool
    {
        return $this->dataLencana()->sudahAdaKemajuan($lencana);
    }

    public function jumlahPeraih(Badge015 $lencana): int
    {
        return $this->dataLencana()->jumlahPeraih($lencana);
    }
}
