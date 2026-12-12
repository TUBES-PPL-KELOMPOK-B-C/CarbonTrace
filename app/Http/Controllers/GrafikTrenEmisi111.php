<?php

namespace App\Http\Controllers;

use App\Services\DataTrenEmisi111;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// KF-22 Grafik Tren Emisi: GET /api/dashboard/tren?rentang=7|30|target untuk grafik garis dashboard.
class GrafikTrenEmisi111 extends Controller
{
    public function __invoke(Request $request, DataTrenEmisi111 $data): JsonResponse
    {
        $rentang = (string) $request->query('rentang', '7');

        if (! in_array($rentang, DataTrenEmisi111::RENTANG, true)) {
            return response()->json(['pesan' => 'Rentang hanya boleh 7, 30, atau target.'], 422);
        }

        $hasil = $data->untuk($request->user(), $rentang);

        if ($hasil === null) {
            return response()->json(['pesan' => 'Belum ada target yang sedang berjalan.'], 422);
        }

        return response()->json($hasil);
    }
}
