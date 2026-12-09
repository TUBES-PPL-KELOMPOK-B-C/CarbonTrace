<?php

namespace App\Http\Controllers;

use App\Services\RingkasanDashboard111;
use App\Services\RingkasanTarget022;
use Illuminate\Http\Request;
use Illuminate\View\View;

// KF-21 Dashboard Jejak Karbon: hanya menampilkan, tidak mengelola data sendiri.
class Dashboard111 extends Controller
{
    public function index(Request $request, RingkasanDashboard111 $ringkasan): View
    {
        $isi = $ringkasan->untuk($request->user());
        $adaTarget = is_array($isi['target'] ?? null) && ! isset($isi['target']['gagal']);

        return view('dashboard.index-111', [
            'pengguna' => $request->user(),
            'ringkasan' => $isi,
            // KF-22: grafik tren memuat datanya sendiri lewat /api/dashboard/tren setelah halaman tampil,
            // jadi halaman ini tetap di bawah sepuluh kueri. Tombol "Periode Target" hanya muncul bila
            // ada target berjalan, diambil dari ringkasan yang sudah dihitung (tanpa kueri tambahan).
            'adaTarget' => $adaTarget,
            // KF-23: pilihan rentang grafik donat, dihitung di sini (tanpa kueri), datanya dimuat lewat API
            'rentangKategori' => $this->rentangKategori($adaTarget ? $isi['target'] : null),
        ]);
    }

    // [kunci => [label, mulai, selesai]]. "Bulan ini" yang pertama, supaya totalnya sama dengan kartu
    // "Emisi bulan ini" di atasnya.
    private function rentangKategori(?array $target): array
    {
        $hariIni = RingkasanTarget022::hariIni();
        $rentang = [
            'bulan' => ['Bulan ini', $hariIni->copy()->startOfMonth()->toDateString(), $hariIni->toDateString()],
            '7' => ['7 hari', $hariIni->copy()->subDays(6)->toDateString(), $hariIni->toDateString()],
            '30' => ['30 hari', $hariIni->copy()->subDays(29)->toDateString(), $hariIni->toDateString()],
        ];

        if ($target && isset($target['mulai'], $target['selesai'])) {
            // Sampai hari ini saja: hari yang belum terjadi belum punya catatan
            $rentang['target'] = ['Periode Target', $target['mulai'], min($target['selesai'], $hariIni->toDateString())];
        }

        return $rentang;
    }
}
