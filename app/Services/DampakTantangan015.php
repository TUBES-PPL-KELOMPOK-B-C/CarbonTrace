<?php

namespace App\Services;

use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Models\PointLog015;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

// PBI-14 Manajemen Tantangan - laporan dampak per tantangan (Man-015).
//
// Menjawab pertanyaan admin setelah tantangan berakhir: berhasil atau tidak? Semua angka dibaca
// dari baris yang sudah ditulis penjadwal PBI-15 (challenge_user) dan dari point_logs, tanpa
// menghitung ulang dari tabel activities dan tanpa tabel baru.
//
// Aturan hitung (juga ditampilkan di halaman peserta, supaya angkanya bisa ditelusuri):
//  - Dinilai      = peserta berstatus selesai (lulus) atau gagal. Yang mundur tidak dinilai.
//  - Persen lulus = lulus / dinilai.
//  - kg CO2e      = (garis dasar harian - rata-rata harian selama tantangan) x jumlah hari
//                   peserta ikut (tanggal masuk s.d. tanggal berakhir), dijumlah BERSIH: peserta
//                   yang emisinya naik mengurangi total.
//  - Tidak ikut dijumlah ke kg: peserta dengan garis dasar pengganti (belum punya riwayat
//    sebelum mendaftar) dan peserta yang tidak mencatat selama tantangan. Keduanya dihitung
//    terpisah supaya admin tahu berapa orang yang angkanya belum bisa dipakai.
//  - Poin dibayar = jumlah baris point_logs "Hadiah tantangan #<id>".
//  - Tantangan yang ditutup admin tidak dinilai sama sekali (pesertanya dibekukan oleh PBI-15).
class DampakTantangan015
{
    public function __construct(private readonly PenghitungKemajuanTantangan015 $penghitung) {}

    public function untuk(Challenge015 $tantangan): ?array
    {
        return $this->untukBanyak(collect([$tantangan]))->get($tantangan->id);
    }

    // Untuk tabel admin: seluruh tantangan berakhir dalam dua kueri, bukan dua kueri per baris.
    // Hasilnya dikunci id tantangan; tantangan yang belum berakhir tidak punya laporan.
    public function untukBanyak(Collection $daftar): Collection
    {
        $berakhir = $daftar->filter(fn (Challenge015 $t) => $t->status() === 'berakhir')->keyBy('id');

        if ($berakhir->isEmpty()) {
            return collect();
        }

        $baris = ChallengeUser015::query()
            ->whereIn('challenge_id', $berakhir->keys())
            ->get()
            ->groupBy('challenge_id');

        $poin = PointLog015::query()
            ->whereIn('reason', $berakhir->keys()->map(fn ($id) => PointLog015::alasanHadiah((int) $id)))
            ->selectRaw('reason, SUM(points) as total')
            ->groupBy('reason')
            ->pluck('total', 'reason');

        return $berakhir->map(fn (Challenge015 $tantangan) => $this->ringkas(
            $tantangan,
            $baris->get($tantangan->id, collect()),
            (int) ($poin[PointLog015::alasanHadiah($tantangan->id)] ?? 0),
        ));
    }

    private function ringkas(Challenge015 $tantangan, Collection $peserta, int $poinDibayar): array
    {
        $ikut = $peserta->reject(fn (ChallengeUser015 $p) => $p->mundur());

        if ($tantangan->ditutup()) {
            return [
                'dinilai' => false,
                'peserta' => $ikut->count(),
                'mundur' => $peserta->count() - $ikut->count(),
                'poin_dibayar' => $poinDibayar,
            ];
        }

        $lulus = $ikut->where('status', 'selesai')->count();
        $gagal = $ikut->where('status', 'gagal')->count();

        $kg = 0.0;
        $terhitung = 0;
        $tanpaPembanding = 0;
        $tanpaCatatan = 0;

        foreach ($ikut as $p) {
            if ($p->baseline_emission === null) {
                // Belum pernah dihitung penjadwal: tidak ada angka yang bisa dipakai.
                $tanpaCatatan++;

                continue;
            }

            if ($p->baseline_is_fallback) {
                $tanpaPembanding++;

                continue;
            }

            if ($p->current_avg === null) {
                $tanpaCatatan++;

                continue;
            }

            $p->setRelation('tantangan', $tantangan);
            $masuk = $this->penghitung->tanggalMasuk($p, $tantangan);
            $akhir = CarbonImmutable::parse($tantangan->end_date->toDateString());
            $hari = max(1, (int) $masuk->diffInDays($akhir) + 1);

            $kg += ((float) $p->baseline_emission - (float) $p->current_avg) * $hari;
            $terhitung++;
        }

        $dinilai = $lulus + $gagal;

        return [
            'dinilai' => true,
            'peserta' => $ikut->count(),
            'mundur' => $peserta->count() - $ikut->count(),
            'lulus' => $lulus,
            'gagal' => $gagal,
            'persen_lulus' => $dinilai > 0 ? round($lulus / $dinilai * 100) : null,
            'kg_bersih' => round($kg, 1),
            'kg_terhitung' => $terhitung,
            'tanpa_pembanding' => $tanpaPembanding,
            'tanpa_catatan' => $tanpaCatatan,
            'poin_dibayar' => $poinDibayar,
        ];
    }

    // "42,5 kg CO2e terpangkas" atau "3,2 kg CO2e bertambah" kalau totalnya naik.
    public static function kgTerbaca(float $kg): string
    {
        $angka = rtrim(rtrim(number_format(abs($kg), 1, ',', '.'), '0'), ',');

        return $angka.' kg CO2e '.($kg < 0 ? 'bertambah' : 'terpangkas');
    }
}
