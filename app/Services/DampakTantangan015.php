<?php

namespace App\Services;

use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Models\Concerns\FormatGamifikasi015;
use App\Models\PointLog015;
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
        $dinilai = $lulus + $gagal;
        $emisi = $this->hitungEmisiBersih($tantangan, $ikut);

        return [
            'dinilai' => true,
            'peserta' => $ikut->count(),
            'mundur' => $peserta->count() - $ikut->count(),
            'lulus' => $lulus,
            'gagal' => $gagal,
            'persen_lulus' => $dinilai > 0 ? round($lulus / $dinilai * 100) : null,
            'kg_bersih' => round($emisi['kg'], 1),
            'kg_terhitung' => $emisi['terhitung'],
            'tanpa_pembanding' => $emisi['tanpa_pembanding'],
            'tanpa_catatan' => $emisi['tanpa_catatan'],
            'poin_dibayar' => $poinDibayar,
        ];
    }

    private function hitungEmisiBersih(Challenge015 $tantangan, Collection $ikut): array
    {
        $hasil = ['kg' => 0.0, 'terhitung' => 0, 'tanpa_pembanding' => 0, 'tanpa_catatan' => 0];
        $akhir = FormatGamifikasi015::tanggalPolos($tantangan->end_date);

        foreach ($ikut as $peserta) {
            $kategori = $this->kategoriEmisiPeserta($peserta);

            if ($kategori !== 'terhitung') {
                $hasil[$kategori]++;

                continue;
            }

            $peserta->setRelation('tantangan', $tantangan);
            $masuk = $this->penghitung->tanggalMasuk($peserta, $tantangan);
            $hari = max(1, (int) $masuk->diffInDays($akhir) + 1);

            $hasil['kg'] += ((float) $peserta->baseline_emission - (float) $peserta->current_avg) * $hari;
            $hasil['terhitung']++;
        }

        return $hasil;
    }

    private function kategoriEmisiPeserta(ChallengeUser015 $peserta): string
    {
        if ($peserta->baseline_emission === null || $peserta->current_avg === null) {
            return 'tanpa_catatan';
        }

        return $peserta->baseline_is_fallback ? 'tanpa_pembanding' : 'terhitung';
    }

    // "42,5 kg CO2e terpangkas" atau "3,2 kg CO2e bertambah" kalau totalnya naik.
    public static function kgTerbaca(float $kg): string
    {
        return FormatGamifikasi015::angka(abs($kg), 1).' kg CO2e '.($kg < 0 ? 'bertambah' : 'terpangkas');
    }
}
