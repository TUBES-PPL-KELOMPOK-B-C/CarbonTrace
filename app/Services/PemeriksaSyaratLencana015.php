<?php

namespace App\Services;

use App\Models\Badge015;
use App\Models\BadgeMilestone015;
use App\Models\PointLog015;
use App\Models\User314;
use App\Notifications\LencanaTerbuka015;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// PBI-13: satu-satunya tempat yang memeriksa syarat lencana dan menulis ke badge_user.
// Dipanggil otomatis saat aktivitas tersimpan (GamifikasiServiceProvider015), saat tantangan
// selesai (PBI-15), oleh sapuan harian lencana:periksa, dan saat galeri dibuka.
class PemeriksaSyaratLencana015
{
    // Capaian pengguna untuk kelima jenis syarat, dikumpulkan dengan tiga kueri saja.
    // Hanya MEMBACA tabel milik anggota lain (users dan activities), tidak pernah mengubahnya.
    public function capaian(User314 $pengguna): array
    {
        $aktivitas = DB::table('activities')
            ->where('user_id', $pengguna->id)
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(emission), 0) as emisi')
            ->first();

        return [
            'poin' => (float) $pengguna->points,
            'runtutan' => (float) $pengguna->streak_count,
            'aktivitas' => (float) ($aktivitas->jumlah ?? 0),
            'emisi' => (float) ($aktivitas->emisi ?? 0),
            // Hanya status "selesai" (target tercapai) yang dihitung; gagal dan mundur tidak.
            'tantangan' => (float) DB::table('challenge_user')
                ->where('user_id', $pengguna->id)
                ->where('status', 'selesai')
                ->count(),
        ];
    }

    // Memeriksa seluruh lencana aktif dan memberikan yang syaratnya sudah terpenuhi.
    // Mengembalikan lencana yang BARU diraih pada pemeriksaan ini, untuk modal perayaan.
    public function periksa(User314 $pengguna): Collection
    {
        $capaian = $this->capaian($pengguna);
        $sudahDiraih = $this->idYangSudahDiraih($pengguna);

        // Tahap dicatat lebih dulu. Poin tahap menaikkan users.points, sehingga lencana jenis
        // "poin" bisa ikut terbuka: capaian dihitung ulang satu kali sebelum lencana diperiksa.
        // Pengulangannya berhenti di sini, karena tahap lencana jenis poin tidak memberi poin.
        if ($this->catatTahap($pengguna, $capaian, $sudahDiraih) > 0) {
            $capaian = $this->capaian($pengguna);
            $this->catatTahap($pengguna, $capaian, $sudahDiraih);
        }

        $layak = Badge015::aktif()
            ->whereNotIn('id', $sudahDiraih->all() ?: [0])
            ->get()
            ->filter(fn (Badge015 $lencana) => $this->memenuhi($lencana, $capaian))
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
        $sekarang = now();

        foreach ($lencanaTerbuka as $lencana) {
            if (! array_key_exists($lencana->type, $capaian)) {
                continue;
            }

            $ambang = $this->ambangTahap($lencana);
            $sebelumAkhir = count($ambang) - 1;
            $tercapai = min($this->tahapTercapai($ambang, $capaian[$lencana->type]), $sebelumAkhir);
            $poin = $lencana->type === 'poin' ? 0 : BadgeMilestone015::POIN_TAHAP;

            for ($tahap = 1; $tahap <= $tercapai; $tahap++) {
                $dibayar += $this->tulisTahap($pengguna, $lencana, $tahap, $poin, $sekarang);
            }
        }

        if ($dibayar > 0) {
            PointLog015::lupakanPapanPeringkat();
        }

        return $dibayar;
    }

    // Satu baris tahap. insertOrIgnore lebih dulu, sama seperti badge_user: hanya permintaan yang
    // benar-benar menulis barisnya yang membayar poin, jadi tahap tidak pernah dibayar dua kali.
    private function tulisTahap(User314 $pengguna, Badge015 $lencana, int $tahap, int $poin, $sekarang): int
    {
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

    // Posisi capaian di jalur tahap, sebagai persen panjang jalur. Jalur dimulai dari 0 dan tiap
    // titik tahap berjarak sama; di antara dua titik, posisinya sebanding dengan capaian.
    public function posisiJalur(array $ambang, float $capaian): float
    {
        $jumlah = count($ambang);

        if ($jumlah === 0) {
            return 0.0;
        }

        $sebelumnya = 0.0;

        foreach ($ambang as $i => $batas) {
            if ($capaian < $batas) {
                $bagian = ($capaian - $sebelumnya) / max($batas - $sebelumnya, 1e-9);

                return round(($i + max(0.0, $bagian)) / $jumlah * 100, 2);
            }

            $sebelumnya = $batas;
        }

        return 100.0;
    }

    // Tahap yang belum dirayakan, diringkas per lencana (tahap tertinggi dan total poinnya), lalu
    // ditandai sudah dirayakan. Dipanggil sekali per pemuatan galeri, sama seperti
    // rayakanYangBelumDibaca() untuk lencana penuh.
    public function rayakanTahapBaru(User314 $pengguna): Collection
    {
        $baris = BadgeMilestone015::query()
            ->with('lencana')
            ->where('user_id', $pengguna->id)
            ->belumDirayakan()
            ->orderBy('badge_id')
            ->orderBy('tahap')
            ->get();

        if ($baris->isEmpty()) {
            return collect();
        }

        BadgeMilestone015::query()
            ->whereIn('id', $baris->pluck('id'))
            ->update(['celebrated_at' => now()]);

        return $baris
            ->filter(fn (BadgeMilestone015 $tahap) => $tahap->lencana !== null)
            ->groupBy('badge_id')
            ->map(fn (Collection $perLencana) => [
                'lencana' => $perLencana->first()->lencana,
                'tahap' => (int) $perLencana->max('tahap'),
                'jumlah' => $perLencana->count(),
                'poin' => (int) $perLencana->sum('points'),
            ])
            ->values();
    }

    // Satu lencana memenuhi syarat bila capaian pada jenisnya sudah menyamai required_value.
    // Jenis yang tidak dikenali tidak pernah diberikan, supaya salah ketik tidak membagi lencana.
    public function memenuhi(Badge015 $lencana, array $capaian): bool
    {
        if (! array_key_exists($lencana->type, $capaian)) {
            return false;
        }

        return $capaian[$lencana->type] >= (float) $lencana->required_value;
    }

    // Daftar lencana untuk galeri pengguna: yang sudah diraih beserta tanggalnya, dan yang masih
    // terkunci beserta syarat dan kemajuannya. Lencana nonaktif hilang dari galeri KECUALI bagi
    // pengguna yang sudah meraihnya.
    public function galeri(User314 $pengguna): Collection
    {
        $capaian = $this->capaian($pengguna);

        $tanggalRaih = DB::table('badge_user')
            ->where('user_id', $pengguna->id)
            ->pluck('earned_at', 'badge_id');

        return Badge015::query()
            ->where(fn ($kueri) => $kueri->where('is_active', true)->orWhereIn('id', $tanggalRaih->keys()))
            ->orderBy('type')
            ->orderBy('required_value')
            ->get()
            ->map(function (Badge015 $lencana) use ($capaian, $tanggalRaih) {
                $diraih = $tanggalRaih->has($lencana->id);
                $capaianJenis = $capaian[$lencana->type] ?? 0.0;
                $syarat = (float) $lencana->required_value;

                $ambang = $this->ambangTahap($lencana);
                $jumlahTahap = count($ambang);
                $tahap = $diraih ? $jumlahTahap : min($this->tahapTercapai($ambang, $capaianJenis), $jumlahTahap);
                $berikut = $tahap < $jumlahTahap ? $ambang[$tahap] : null;

                return [
                    // Posisi isian jalur, 0..100. Titik tahap berjarak sama (25, 50, 75, 100), dan
                    // isian di antara dua titik mengikuti capaian sebenarnya, jadi jalurnya jujur
                    // tentang seberapa dekat tahap berikutnya.
                    'isi' => $diraih ? 100.0 : $this->posisiJalur($ambang, $capaianJenis),
                    // Tahapan: ambang tiap tahap, berapa yang sudah dilewati, dan jarak ke berikutnya.
                    'ambang' => $ambang,
                    'jumlah_tahap' => $jumlahTahap,
                    'tahap' => $tahap,
                    'ajakan' => $berikut === null
                        ? null
                        : $lencana->ajakanTahap($berikut - $capaianJenis, $tahap + 1, $jumlahTahap),
                    'lencana' => $lencana,
                    'diraih' => $diraih,
                    'earned_at' => $diraih && $tanggalRaih[$lencana->id]
                        ? \Illuminate\Support\Carbon::parse($tanggalRaih[$lencana->id])
                        : null,
                    'capaian' => $capaianJenis,
                    // Persen dibatasi 100 supaya batang kemajuan tidak melimpah keluar kartunya.
                    'persen' => $syarat > 0 ? min(100, (int) round($capaianJenis / $syarat * 100)) : 100,
                ];
            });
    }

    // Lencana yang kabarnya di lonceng belum dibaca: dirayakan sekali di galeri, lalu kabarnya
    // ditandai terbaca. Dengan begitu lencana yang diberikan di belakang layar (saat aktivitas
    // dicatat atau oleh penjadwal) tetap mendapat modal perayaan saat galeri dibuka.
    public function rayakanYangBelumDibaca(User314 $pengguna): Collection
    {
        $kabar = $pengguna->unreadNotifications()
            ->where('type', LencanaTerbuka015::class)
            ->get();

        if ($kabar->isEmpty()) {
            return collect();
        }

        $lencana = Badge015::query()
            ->whereIn('id', $kabar->pluck('data.badge_id')->filter()->unique()->all())
            ->get();

        $kabar->markAsRead();

        return $lencana;
    }

    public function idYangSudahDiraih(User314 $pengguna): Collection
    {
        return DB::table('badge_user')->where('user_id', $pengguna->id)->pluck('badge_id');
    }

    // Berapa pengguna yang sudah meraih satu lencana. Dipakai saat admin mencoba menghapusnya.
    public function jumlahPeraih(Badge015 $lencana): int
    {
        return DB::table('badge_user')->where('badge_id', $lencana->id)->count();
    }
}
