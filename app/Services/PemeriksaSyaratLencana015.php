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

    // Capaian pengguna di dalam rentang musim sebuah lencana. Tanpa ini, lencana event langsung
    // diraih pengguna lama begitu musimnya dibuka, karena riwayat mereka sudah panjang.
    //  - aktivitas, emisi: activities.activity_date di dalam rentang.
    //  - tantangan: tantangan selesai yang tanggal akhirnya di dalam rentang (challenge_user
    //    tidak mencatat kapan selesai; tantangan dinilai selesai pada end_date-nya).
    //  - poin: jumlah point_logs yang dicatat di dalam rentang, dalam tengah malam Asia/Jakarta.
    //    Tahap lencana jenis poin tidak memberi poin, jadi lencana ini tidak mengisi dirinya sendiri.
    //  - runtutan: tetap runtutan saat ini, karena runtutan memang sudah bersifat "sekarang".
    public function capaianDalamRentang(User314 $pengguna, CarbonImmutable $mulai, CarbonImmutable $selesai): array
    {
        $kunci = $pengguna->id.'|'.$mulai->toDateString().'|'.$selesai->toDateString();

        if (isset($this->capaianRentang[$kunci])) {
            return $this->capaianRentang[$kunci];
        }

        $aktivitas = DB::table('activities')
            ->where('user_id', $pengguna->id)
            ->whereDate('activity_date', '>=', $mulai->toDateString())
            ->whereDate('activity_date', '<=', $selesai->toDateString())
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(emission), 0) as emisi')
            ->first();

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
            'tantangan' => (float) DB::table('challenge_user')
                ->join('challenges', 'challenges.id', '=', 'challenge_user.challenge_id')
                ->where('challenge_user.user_id', $pengguna->id)
                ->where('challenge_user.status', 'selesai')
                ->whereDate('challenges.end_date', '>=', $mulai->toDateString())
                ->whereDate('challenges.end_date', '<=', $selesai->toDateString())
                ->count(),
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
        $sekarang = now();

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
            $poin = $lencana->type === 'poin' ? 0 : BadgeMilestone015::POIN_TAHAP;

            for ($tahap = 1; $tahap <= $tercapai; $tahap++) {
                if ($tercatat->has($lencana->id.':'.$tahap)) {
                    continue;
                }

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
    // terkunci beserta syarat dan kemajuannya. Lencana nonaktif, yang musimnya belum mulai, dan
    // yang musimnya sudah selesai hilang dari galeri KECUALI bagi pengguna yang sudah meraihnya.
    public function galeri(User314 $pengguna): Collection
    {
        $this->capaianRentang = [];
        $capaian = $this->capaian($pengguna);

        $tanggalRaih = DB::table('badge_user')
            ->where('user_id', $pengguna->id)
            ->pluck('earned_at', 'badge_id');

        return Badge015::query()
            ->where(fn ($kueri) => $kueri->aktif()->orWhereIn('id', $tanggalRaih->keys()))
            ->orderBy('type')
            ->orderBy('required_value')
            ->get()
            ->map(function (Badge015 $lencana) use ($pengguna, $capaian, $tanggalRaih) {
                $diraih = $tanggalRaih->has($lencana->id);
                $capaianJenis = $this->capaianUntuk($pengguna, $lencana, $capaian)[$lencana->type] ?? 0.0;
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
                    // "Berakhir 31 Des, 12 hari lagi" untuk lencana musim yang belum diraih.
                    'musim' => $diraih ? null : $lencana->sisaMusimTerbaca(),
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

    // Kolom "Pengguna" di tabel admin: per lencana, berapa yang sudah meraih dan berapa yang sedang
    // menuju (punya minimal satu tahap tetapi belum meraih). Dua kueri berkelompok untuk seluruh
    // tabel, bukan dua kueri per baris.
    public function ringkasanPengguna(Collection $daftarLencana): Collection
    {
        $id = $daftarLencana->pluck('id')->all();

        if ($id === []) {
            return collect();
        }

        $meraih = DB::table('badge_user')
            ->whereIn('badge_id', $id)
            ->groupBy('badge_id')
            ->selectRaw('badge_id, COUNT(*) as jumlah')
            ->pluck('jumlah', 'badge_id');

        $menuju = DB::table('badge_milestones as tahap')
            ->whereIn('tahap.badge_id', $id)
            ->whereNotExists(fn ($kueri) => $kueri->selectRaw('1')
                ->from('badge_user')
                ->whereColumn('badge_user.badge_id', 'tahap.badge_id')
                ->whereColumn('badge_user.user_id', 'tahap.user_id'))
            ->groupBy('tahap.badge_id')
            ->selectRaw('tahap.badge_id, COUNT(DISTINCT tahap.user_id) as jumlah')
            ->pluck('jumlah', 'badge_id');

        return collect($id)->mapWithKeys(fn (int $lencanaId) => [$lencanaId => [
            'meraih' => (int) ($meraih[$lencanaId] ?? 0),
            'menuju' => (int) ($menuju[$lencanaId] ?? 0),
        ]]);
    }

    // Halaman pengguna satu lencana: yang sudah meraih (terbaru dulu) dan yang sedang menuju
    // beserta tahap tertingginya (tahap tertinggi dulu).
    public function daftarPengguna(Badge015 $lencana): array
    {
        $peraih = DB::table('badge_user')
            ->join('users', 'users.id', '=', 'badge_user.user_id')
            ->where('badge_user.badge_id', $lencana->id)
            ->orderByDesc('badge_user.earned_at')
            ->get(['users.id', 'users.name', 'users.email', 'badge_user.earned_at']);

        $menuju = DB::table('badge_milestones')
            ->join('users', 'users.id', '=', 'badge_milestones.user_id')
            ->where('badge_milestones.badge_id', $lencana->id)
            ->whereNotIn('badge_milestones.user_id', $peraih->pluck('id')->all() ?: [0])
            ->groupBy('users.id', 'users.name', 'users.email')
            ->selectRaw('users.id, users.name, users.email, MAX(badge_milestones.tahap) as tahap, MAX(badge_milestones.reached_at) as terakhir')
            ->orderByDesc('tahap')
            ->orderByDesc('terakhir')
            ->get();

        return ['peraih' => $peraih, 'menuju' => $menuju];
    }

    // Apakah sudah ada pengguna yang mencapai minimal satu tahap atau meraih lencana ini. Dipakai
    // untuk mengunci angka tahap saat admin mengubah lencana.
    public function sudahAdaKemajuan(Badge015 $lencana): bool
    {
        return DB::table('badge_milestones')->where('badge_id', $lencana->id)->exists()
            || DB::table('badge_user')->where('badge_id', $lencana->id)->exists();
    }

    // Berapa pengguna yang sudah meraih satu lencana. Dipakai saat admin mencoba menghapusnya.
    public function jumlahPeraih(Badge015 $lencana): int
    {
        return DB::table('badge_user')->where('badge_id', $lencana->id)->count();
    }
}
