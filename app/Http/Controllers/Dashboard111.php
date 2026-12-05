<?php

namespace App\Http\Controllers;

use App\Services\RingkasanDashboard111;
use Illuminate\Http\Request;
use Illuminate\View\View;

// KF-21 Dashboard Jejak Karbon: hanya menampilkan, tidak mengelola data sendiri.
class Dashboard111 extends Controller
{
    public function index(Request $request, RingkasanDashboard111 $ringkasan): View
    {
        $isi = $ringkasan->untuk($request->user());

        return view('dashboard.index-111', [
            'pengguna' => $request->user(),
            'ringkasan' => $isi,
            // KF-22: grafik tren memuat datanya sendiri lewat /api/dashboard/tren setelah halaman tampil,
            // jadi halaman ini tetap di bawah sepuluh kueri. Tombol "Periode Target" hanya muncul bila
            // ada target berjalan, diambil dari ringkasan yang sudah dihitung (tanpa kueri tambahan).
            'adaTarget' => is_array($isi['target'] ?? null) && ! isset($isi['target']['gagal']),
        ]);
    }
}
