<?php

namespace App\Services;

use App\Models\Badge015;
use App\Models\BadgeMilestone015;
use App\Models\User314;
use App\Notifications\LencanaTerbuka015;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// PBI-13: kueri baca untuk galeri pengguna, ringkasan admin, perayaan, dan status kemajuan lencana.
class DataLencana015
{
    public function __construct(private readonly PemeriksaSyaratLencana015 $pemeriksa) {}

    // Daftar lencana untuk galeri pengguna.
    public function galeri(User314 $pengguna): Collection
    {
        $this->pemeriksa->resetCacheRentang();
        $capaian = $this->pemeriksa->capaian($pengguna);
        $tanggalRaih = DB::table('badge_user')
            ->where('user_id', $pengguna->id)
            ->pluck('earned_at', 'badge_id');

        return Badge015::query()
            ->where(fn ($kueri) => $kueri->aktif()->orWhereIn('id', $tanggalRaih->keys()))
            ->orderBy('type')
            ->orderBy('required_value')
            ->get()
            ->map(fn (Badge015 $lencana) => $this->formatBarisGaleri($pengguna, $lencana, $capaian, $tanggalRaih));
    }

    private function formatBarisGaleri(
        User314 $pengguna,
        Badge015 $lencana,
        array $capaian,
        Collection $tanggalRaih,
    ): array {
        $diraih = $tanggalRaih->has($lencana->id);
        $capaianJenis = $this->pemeriksa->capaianUntuk($pengguna, $lencana, $capaian)[$lencana->type] ?? 0.0;
        $syarat = (float) $lencana->required_value;

        $ambang = $lencana->ambangTahap();
        $jumlahTahap = count($ambang);
        $tahap = $diraih ? $jumlahTahap : min($this->pemeriksa->tahapTercapai($ambang, $capaianJenis), $jumlahTahap);
        $berikut = $tahap < $jumlahTahap ? $ambang[$tahap] : null;
        $earnedAtRaw = $diraih ? ($tanggalRaih[$lencana->id] ?? null) : null;

        return [
            'isi' => $diraih ? 100.0 : $this->posisiJalur($ambang, $capaianJenis),
            'ambang' => $ambang,
            'jumlah_tahap' => $jumlahTahap,
            'tahap' => $tahap,
            'ajakan' => $berikut === null ? null : $lencana->ajakanTahap($berikut - $capaianJenis, $tahap + 1, $jumlahTahap),
            'lencana' => $lencana,
            'diraih' => $diraih,
            'musim' => $diraih ? null : $lencana->sisaMusimTerbaca(),
            'earned_at' => $earnedAtRaw ? Carbon::parse($earnedAtRaw) : null,
            'capaian' => $capaianJenis,
            'persen' => $syarat > 0 ? min(100, (int) round($capaianJenis / $syarat * 100)) : 100,
        ];
    }

    // Posisi capaian di jalur tahap, sebagai persen panjang jalur.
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

    // Tahap yang belum dirayakan, diringkas per lencana, lalu ditandai sudah dirayakan.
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

    // Lencana yang kabarnya di lonceng belum dibaca: dirayakan sekali di galeri.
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

    // Kolom "Pengguna" di tabel admin: dua kueri berkelompok untuk seluruh tabel.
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

    // Halaman pengguna satu lencana.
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

    public function sudahAdaKemajuan(Badge015 $lencana): bool
    {
        return DB::table('badge_milestones')->where('badge_id', $lencana->id)->exists()
            || DB::table('badge_user')->where('badge_id', $lencana->id)->exists();
    }

    public function jumlahPeraih(Badge015 $lencana): int
    {
        return DB::table('badge_user')->where('badge_id', $lencana->id)->count();
    }
}
