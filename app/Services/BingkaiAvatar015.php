<?php

namespace App\Services;

use App\Models\Badge015;
use App\Models\User314;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// PBI-13 Manajemen Lencana - Modul Gamifikasi (Man-015): bingkai profil sebagai hadiah lencana.
//
// Bingkai yang sedang dipakai tersimpan sebagai badge_user.frame_active. Bingkai itu hanya sah
// selama lencananya masih punya template bingkai (frame_style): kalau admin mengganti ke "Tanpa
// bingkai", bingkai berhenti tampil tanpa barisnya dihapus. Template dan warnanya dibaca dari
// lencana, jadi ganti template oleh admin langsung terlihat pada semua pemakainya.
//
// Didaftarkan scoped di GamifikasiServiceProvider015, jadi tembolok di bawah hidup satu permintaan
// saja: bilah atas, profil, dan papan peringkat di halaman yang sama tidak mengulang kueri.
class BingkaiAvatar015
{
    private array $tembolok = [];

    // Lencana yang bingkainya sedang dipakai pengguna, atau null.
    public function untuk(User314 $pengguna): ?Badge015
    {
        if (! array_key_exists($pengguna->id, $this->tembolok)) {
            $this->tembolok += $this->untukBanyak(collect([$pengguna->id]));
        }

        return $this->tembolok[$pengguna->id] ?? null;
    }

    // Bingkai untuk banyak pengguna sekaligus (baris papan peringkat), dengan satu kueri.
    // Mengembalikan [user_id => Badge015|null] untuk setiap id yang diminta.
    public function untukBanyak(Collection $idPengguna): array
    {
        $id = $idPengguna->filter()->unique()->values();

        if ($id->isEmpty()) {
            return [];
        }

        $baris = Badge015::query()
            ->join('badge_user', 'badge_user.badge_id', '=', 'badges.id')
            ->whereIn('badge_user.user_id', $id->all())
            ->where('badge_user.frame_active', true)
            ->whereIn('badges.frame_style', array_keys(Badge015::BINGKAI))
            ->get(['badges.*', 'badge_user.user_id as pemakai_id'])
            ->keyBy('pemakai_id');

        $hasil = $id->mapWithKeys(fn ($penggunaId) => [$penggunaId => $baris->get($penggunaId)])->all();
        $this->tembolok = $hasil + $this->tembolok;

        return $hasil;
    }

    // Memakai bingkai dari satu lencana. Ditolak (false) kalau lencananya belum diraih atau tidak
    // memberi bingkai. Bingkai lain dimatikan lebih dulu di transaksi yang sama, jadi paling
    // banyak satu bingkai aktif per pengguna.
    public function pakai(User314 $pengguna, Badge015 $lencana): bool
    {
        if (! $lencana->memberiBingkai()) {
            return false;
        }

        $dipakai = DB::transaction(function () use ($pengguna, $lencana) {
            $baris = DB::table('badge_user')
                ->where('user_id', $pengguna->id)
                ->where('badge_id', $lencana->id);

            if (! $baris->exists()) {
                return false;
            }

            DB::table('badge_user')->where('user_id', $pengguna->id)->update(['frame_active' => false]);
            $baris->update(['frame_active' => true, 'updated_at' => now()]);

            return true;
        });

        unset($this->tembolok[$pengguna->id]);

        return $dipakai;
    }

    public function lepas(User314 $pengguna): void
    {
        DB::table('badge_user')
            ->where('user_id', $pengguna->id)
            ->where('frame_active', true)
            ->update(['frame_active' => false, 'updated_at' => now()]);

        unset($this->tembolok[$pengguna->id]);
    }
}
