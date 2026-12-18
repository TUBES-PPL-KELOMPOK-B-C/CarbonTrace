<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Route;

// KF-23 Rincian Emisi per Kategori (fitur pendukung, Alvin-111): porsi emisi tiap kategori pada satu
// rentang tanggal, untuk grafik donat dashboard. Hanya membaca activities, emission_factors, dan
// categories. Angka, urutan, warna, dan pembulatan persennya diambil dari RingkasanLaporan022, jadi
// donat di layar selalu sama dengan tabel kategori di PDF laporan (PBI-12).
class DataRincianKategori111
{
    public const BATAS_HARI = 366;

    public function __construct(private readonly RingkasanLaporan022 $laporan) {}

    public function untuk(User $pengguna, string $mulai, string $selesai): array
    {
        $ringkasan = $this->laporan->untuk($pengguna->id, $mulai, $selesai);
        $info = RingkasanLaporan022::infoKategori();

        // Kategori bercatatan, urut dari emisi terbesar (persennya sudah dijamin berjumlah tepat 100)
        $segmen = array_map(fn (array $k) => [
            'kategori_id' => $k['id'],
            'nama' => $k['nama'],
            'emisi' => $k['emisi'],
            'persen' => $k['persen'],
            'warna' => $k['warna'],
        ], $ringkasan['per_kategori']);

        // Kategori aktif tanpa catatan tetap tampil dengan nol, supaya pengguna tahu kategori itu ada
        $sudah = array_column($segmen, 'kategori_id');
        foreach ($info as $id => [$nama, $warna, $aktif]) {
            if ($aktif && ! in_array($id, $sudah, true)) {
                $segmen[] = ['kategori_id' => $id, 'nama' => $nama, 'emisi' => 0.0, 'persen' => 0.0, 'warna' => $warna];
            }
        }

        // Tautan ke Riwayat (modul Hadi) yang sudah tersaring kategori dan rentang yang sama
        $adaRiwayat = Route::has('aktivitas.index');
        foreach ($segmen as &$s) {
            $s['tautan'] = $adaRiwayat && isset($info[$s['kategori_id']])
                ? route('aktivitas.index', ['kategori_id' => $s['kategori_id'], 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai])
                : null;
        }
        unset($s);

        return [
            'mulai' => $mulai,
            'selesai' => $selesai,
            'total' => $ringkasan['total'],
            'jumlah_catatan' => $ringkasan['jumlah_catatan'],
            'segmen' => $segmen,
            'satuan' => 'kg CO2e',
        ];
    }
}
