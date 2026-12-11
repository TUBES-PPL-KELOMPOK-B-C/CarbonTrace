<?php

namespace App\Services;

use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Models\PointLog015;
use App\Models\User314;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

// PBI-15: inti perhitungan kemajuan tantangan.
//
// Kemajuan peserta bukan angka yang ia isi sendiri, melainkan perbandingan: seberapa turun
// emisi hariannya selama tantangan dibanding kebiasaannya sebelum mendaftar. Karena itu tiap
// peserta butuh dua angka — garis dasar (sebelum) dan rata-rata sekarang (selama) — dan
// keduanya dihitung dari tabel `activities` milik modul Pencatatan, yang hanya dibaca.
//
// Perhitungan ulang dijalankan penjadwal harian (HitungKemajuanTantangan015), bukan pada setiap
// pemuatan halaman, sebab satu pemuatan halaman bisa menyentuh seluruh peserta seluruh tantangan.
class PenghitungKemajuanTantangan015
{
    public function __construct(private readonly PemeriksaSyaratLencana015 $pemeriksaLencana) {}

    public const ZONA = Challenge015::ZONA;

    // Hasil perhitungan satu peserta, dipakai controller, API progres, dan penjadwal.
    public function hitung(ChallengeUser015 $keikutsertaan): array
    {
        $tantangan = $keikutsertaan->tantangan;
        $penggunaId = (int) $keikutsertaan->user_id;

        $mulaiIkut = $this->tanggalMasuk($keikutsertaan, $tantangan);
        $hariBerjalan = $this->rentangBerjalan($tantangan, $mulaiIkut);

        // Hanya aktivitas sekategori dengan tantangan yang dihitung: tantangan Transportasi
        // tidak boleh naik-turun karena catatan Makanan atau Listrik.
        $kategoriId = $tantangan->category_id ? (int) $tantangan->category_id : null;

        $garisDasar = $this->garisDasar($penggunaId, $mulaiIkut, $tantangan->totalHari(), $kategoriId);
        $jumlahCatatan = $this->jumlahCatatan($penggunaId, $hariBerjalan['mulai'], $hariBerjalan['akhir'], $kategoriId);

        // Nol catatan bukan berarti nol emisi. Tanpa cabang ini, peserta yang tidak mencatat
        // apa pun akan terbaca turun 100% — justru kebalikan dari yang sebenarnya diketahui.
        $rataSekarang = $jumlahCatatan === 0
            ? null
            : $this->totalEmisi($penggunaId, $hariBerjalan['mulai'], $hariBerjalan['akhir'], $kategoriId) / $hariBerjalan['hari'];

        return [
            'garis_dasar' => round($garisDasar['nilai'], 4),
            'garis_dasar_pengganti' => $garisDasar['pengganti'],
            'rata_sekarang' => $rataSekarang === null ? null : round($rataSekarang, 4),
            'ada_catatan' => $jumlahCatatan > 0,
            'hari_berjalan' => $hariBerjalan['hari'],
            'progress' => $this->persenPenurunan($garisDasar['nilai'], $rataSekarang),
        ];
    }

    // Garis dasar: rata-rata emisi harian pada periode sepanjang tantangan, tepat sebelum
    // pengguna mendaftar. Panjangnya disamakan supaya pembandingnya setara — membandingkan
    // 14 hari tantangan dengan seluruh riwayat setahun akan selalu terlihat seperti penurunan.
    public function garisDasar(int $penggunaId, CarbonImmutable $mulaiIkut, int $panjangHari, ?int $kategoriId = null): array
    {
        $panjangHari = max(1, $panjangHari);
        $akhir = $mulaiIkut->subDay();
        $mulai = $akhir->subDays($panjangHari - 1);

        $jumlahCatatan = $this->jumlahCatatan($penggunaId, $mulai, $akhir, $kategoriId);

        if ($jumlahCatatan > 0) {
            return [
                'nilai' => $this->totalEmisi($penggunaId, $mulai, $akhir, $kategoriId) / $panjangHari,
                'pengganti' => false,
            ];
        }

        // Pengguna baru tanpa riwayat: garis dasarnya tidak ada. Dipakai rata-rata harian
        // seluruh pengguna sebagai pengganti, dan ditandai supaya layar bisa memberi catatan
        // bahwa angkanya perkiraan, bukan kebiasaan orang itu sendiri.
        return [
            'nilai' => $this->rataHarianSeluruhPengguna($panjangHari, $kategoriId),
            'pengganti' => true,
        ];
    }

    // progress = persentase penurunan terhadap garis dasar, dijepit 0..100.
    public function persenPenurunan(float $garisDasar, ?float $rataSekarang): float
    {
        if ($rataSekarang === null || $garisDasar <= 0.0) {
            return 0.0;
        }

        $penurunan = ($garisDasar - $rataSekarang) / $garisDasar * 100;

        return round(max(0.0, min(100.0, $penurunan)), 4);
    }

    // Menyimpan kemajuan dan status satu peserta. Mengembalikan true kalau barisnya berubah.
    public function perbarui(ChallengeUser015 $keikutsertaan): bool
    {
        // Yang mundur tidak dihitung; tantangan yang ditutup admin dibekukan tanpa penilaian.
        if ($keikutsertaan->mundur() || $keikutsertaan->tantangan?->ditutup()) {
            return false;
        }

        $tantangan = $keikutsertaan->tantangan;

        // Hasil akhir periode bersifat final. Tanpa pemeriksaan ini, penjadwal malam berikutnya
        // menilai ulang dari catatan terbaru: peserta yang sudah lulus dan dibayar bisa berbalik
        // menjadi gagal, atau catatan susulan mengangkat yang gagal menjadi lulus. Yang lulus
        // tetap dicoba dibayar, karena bayarHadiah aman diulang dan menutup pembayaran yang
        // sempat gagal di malam penilaian.
        if (in_array($keikutsertaan->status, ['selesai', 'gagal'], true)) {
            if ($keikutsertaan->status === 'selesai' && $this->bayarHadiah($keikutsertaan->pengguna, $tantangan)) {
                $this->pemeriksaLencana->periksa($keikutsertaan->pengguna);
            }

            return false;
        }

        $hasil = $this->hitung($keikutsertaan);

        // Status mengikuti tanggal tantangan, bukan dipilih manual: selama periodenya belum
        // lewat peserta masih "berjalan", dan penilaian lulus-gagal baru punya arti di akhir.
        $status = $tantangan->status() === 'berakhir'
            ? ($hasil['progress'] >= (float) $tantangan->reduction_target ? 'selesai' : 'gagal')
            : 'berjalan';

        // Garis dasar dan rata-rata sekarang ikut disimpan, supaya API progres dan kartu cukup
        // membaca baris ini tanpa menghitung ulang dari tabel activities.
        $nilai = [
            'progress' => $hasil['progress'],
            'status' => $status,
            'baseline_emission' => $hasil['garis_dasar'],
            'baseline_is_fallback' => $hasil['garis_dasar_pengganti'],
            'current_avg' => $hasil['rata_sekarang'],
        ];

        $berubah = (float) $keikutsertaan->progress !== (float) $hasil['progress']
            || $keikutsertaan->status !== $status
            || $this->angkaBerbeda($keikutsertaan->baseline_emission, $hasil['garis_dasar'])
            || $keikutsertaan->baseline_is_fallback !== $hasil['garis_dasar_pengganti']
            || $this->angkaBerbeda($keikutsertaan->current_avg, $hasil['rata_sekarang']);

        // Waktu hitung selalu ditulis, juga saat angkanya tetap: kartu menampilkan "Terakhir
        // dihitung", dan angka yang tidak berubah tetap hasil hitungan malam itu. Nilai kembalian
        // tetap $berubah, karena perintah penjadwal menghitung baris yang angkanya berubah.
        $keikutsertaan->simpanKolom($nilai + ['calculated_at' => CarbonImmutable::now()]);

        if ($status === 'selesai') {
            $dibayar = $this->bayarHadiah($keikutsertaan->pengguna, $tantangan);

            // Lencana jenis "tantangan" dan "poin" bisa terbuka di sini. Diperiksa juga saat
            // hadiahnya 0 poin, karena tantangan selesai tetap terhitung untuk lencana tantangan.
            if ($berubah || $dibayar) {
                $this->pemeriksaLencana->periksa($keikutsertaan->pengguna);
            }
        }

        return $berubah;
    }

    // Membandingkan angka tersimpan (string desimal atau null) dengan hasil hitungan.
    private function angkaBerbeda(mixed $tersimpan, ?float $baru): bool
    {
        if ($tersimpan === null || $baru === null) {
            return $tersimpan !== $baru;
        }

        return (float) $tersimpan !== (float) $baru;
    }

    // Poin hadiah ditulis ke point_logs — sumber angka papan peringkat PBI-20 — dan ikut
    // menaikkan users.points, karena lencana jenis "poin" membaca kolom itu.
    //
    // Pemeriksaan baris point_logs dilakukan di dalam transaksi sebelum menulis: tantangan yang
    // selesai tepat saat penjadwal berjalan bisa diperiksa dua kali, dan peserta tidak boleh
    // dibayar dua kali untuk tantangan yang sama.
    public function bayarHadiah(User314 $pengguna, Challenge015 $tantangan): bool
    {
        $poin = (int) $tantangan->reward_points;

        if ($poin <= 0) {
            return false;
        }

        $dibayar = DB::transaction(function () use ($pengguna, $tantangan, $poin) {
            $sudahDibayar = PointLog015::query()
                ->where('user_id', $pengguna->id)
                ->hadiahTantangan($tantangan->id)
                ->lockForUpdate()
                ->exists();

            if ($sudahDibayar) {
                return false;
            }

            PointLog015::create([
                'user_id' => $pengguna->id,
                'points' => $poin,
                'reason' => PointLog015::alasanHadiah($tantangan->id),
                'created_at' => CarbonImmutable::now(),
            ]);

            $pengguna->increment('points', $poin);

            return true;
        });

        // Papan peringkat menyimpan hasilnya 5 menit; dibersihkan supaya poin baru langsung
        // terlihat, bukan menunggu cache kedaluwarsa.
        if ($dibayar) {
            $this->lupakanPapanPeringkat();
        }

        return $dibayar;
    }

    // Membersihkan seluruh variasi cache papan peringkat PBI-20. Logikanya tinggal di PointLog015,
    // karena poin tahap lencana (PBI-13) juga perlu membersihkannya.
    public function lupakanPapanPeringkat(): void
    {
        PointLog015::lupakanPapanPeringkat();
    }

    // Tanggal pengguna masuk tantangan, sebagai tanggal polos. Peserta yang mendaftar sebelum
    // tantangan dimulai tetap dihitung dari tanggal mulai tantangan.
    public function tanggalMasuk(ChallengeUser015 $keikutsertaan, Challenge015 $tantangan): CarbonImmutable
    {
        $daftar = $keikutsertaan->joined_at
            ? CarbonImmutable::parse($keikutsertaan->joined_at->timezone(self::ZONA)->toDateString())
            : CarbonImmutable::parse($tantangan->start_date->toDateString());

        $mulaiTantangan = CarbonImmutable::parse($tantangan->start_date->toDateString());

        return $daftar->greaterThan($mulaiTantangan) ? $daftar : $mulaiTantangan;
    }

    // Rentang hari yang sudah benar-benar berjalan: dari pengguna masuk sampai hari ini atau
    // tanggal berakhir, mana yang lebih awal. Hari yang belum terjadi tidak ikut membagi.
    private function rentangBerjalan(Challenge015 $tantangan, CarbonImmutable $mulaiIkut): array
    {
        $hariIni = Challenge015::hariIni();
        $akhirTantangan = CarbonImmutable::parse($tantangan->end_date->toDateString());

        $akhir = $hariIni->lessThan($akhirTantangan) ? $hariIni : $akhirTantangan;

        if ($akhir->lessThan($mulaiIkut)) {
            $akhir = $mulaiIkut;
        }

        return [
            'mulai' => $mulaiIkut,
            'akhir' => $akhir,
            'hari' => max(1, (int) $mulaiIkut->diffInDays($akhir) + 1),
        ];
    }

    // Kueri dasar catatan aktivitas dalam rentang tanggal, disaring ke satu kategori kalau ada.
    // Kategori tidak tersimpan di `activities`, melainkan di faktor emisinya, jadi perlu join.
    private function aktivitas(?int $penggunaId, CarbonImmutable $mulai, CarbonImmutable $akhir, ?int $kategoriId): Builder
    {
        return DB::table('activities')
            ->when($penggunaId !== null, fn ($q) => $q->where('activities.user_id', $penggunaId))
            ->when($kategoriId, fn ($q, $kategori) => $q
                ->join('emission_factors', 'emission_factors.id', '=', 'activities.emission_factor_id')
                ->where('emission_factors.category_id', $kategori))
            ->whereDate('activities.activity_date', '>=', $mulai->toDateString())
            ->whereDate('activities.activity_date', '<=', $akhir->toDateString());
    }

    private function totalEmisi(int $penggunaId, CarbonImmutable $mulai, CarbonImmutable $akhir, ?int $kategoriId = null): float
    {
        return (float) $this->aktivitas($penggunaId, $mulai, $akhir, $kategoriId)->sum('activities.emission');
    }

    private function jumlahCatatan(int $penggunaId, CarbonImmutable $mulai, CarbonImmutable $akhir, ?int $kategoriId = null): int
    {
        return (int) $this->aktivitas($penggunaId, $mulai, $akhir, $kategoriId)->count();
    }

    // Pengganti garis dasar: emisi tercatat pada periode yang sama dibagi jumlah pengguna yang
    // pernah mencatat di kategori itu, lalu dibagi panjang periode. Kalau belum ada catatan sama
    // sekali, hasilnya 0 dan kemajuan ikut 0 — lebih jujur daripada mengarang angka pembanding.
    private function rataHarianSeluruhPengguna(int $panjangHari, ?int $kategoriId = null): float
    {
        $hariIni = Challenge015::hariIni();
        $semuaWaktu = CarbonImmutable::parse('1970-01-01');

        $pencatat = (int) $this->aktivitas(null, $semuaWaktu, $hariIni, $kategoriId)
            ->distinct()
            ->count('activities.user_id');

        if ($pencatat === 0) {
            return 0.0;
        }

        $mulai = $hariIni->subDays(max(1, $panjangHari) - 1);

        $total = (float) $this->aktivitas(null, $mulai, $hariIni, $kategoriId)->sum('activities.emission');

        return $total / $pencatat / max(1, $panjangHari);
    }
}
