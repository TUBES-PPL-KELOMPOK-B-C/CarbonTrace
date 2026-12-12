<?php

namespace App\Http\Controllers;

use App\Services\RingkasanKomunitas111;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Throwable;

// KF-27 Statistik Dampak Komunitas (fitur pendukung, Alvin-111). Publik, tanpa masukan pengguna.
class StatistikKomunitas111 extends Controller
{
    public function __construct(private readonly RingkasanKomunitas111 $ringkasan) {}

    // Halaman hanya membaca cache. Kalau belum ada angka, kerangka tampil dan JS memanggil API.
    public function index(): View
    {
        return view('komunitas.index-111', ['statistik' => $this->ringkasan->tersimpan()]);
    }

    public function data(): JsonResponse
    {
        try {
            $data = $this->ringkasan->ambil();
        } catch (Throwable) {
            return response()->json(['pesan' => 'Statistik komunitas belum bisa dimuat. Coba lagi sebentar lagi.'], 503);
        }

        return response()->json($data + [
            'kosong' => RingkasanKomunitas111::kosong($data),
            'waktu_lalu' => RingkasanKomunitas111::waktuLalu($data['diperbarui']),
        ]);
    }
}
