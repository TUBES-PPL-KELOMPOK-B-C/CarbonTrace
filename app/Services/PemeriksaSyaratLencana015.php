<?php

namespace App\Services;

use App\Models\Badge015;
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

                return [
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
