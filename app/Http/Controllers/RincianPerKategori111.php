<?php

namespace App\Http\Controllers;

use App\Services\DataRincianKategori111;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// KF-23 Rincian Emisi per Kategori: GET /api/dashboard/kategori?mulai=Y-m-d&selesai=Y-m-d untuk
// grafik donat dashboard. Rentang wajib dan paling panjang 366 hari.
class RincianPerKategori111 extends Controller
{
    public function __invoke(Request $request, DataRincianKategori111 $data): JsonResponse
    {
        $mulai = $this->tanggal($request->query('mulai'));
        $selesai = $this->tanggal($request->query('selesai'));

        $pesan = match (true) {
            ! $request->filled('mulai') || ! $request->filled('selesai') => 'Tanggal mulai dan selesai wajib diisi.',
            ! $mulai || ! $selesai => 'Tanggal harus berformat TTTT-BB-HH, misalnya 2026-12-01.',
            $selesai->lt($mulai) => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            $mulai->diffInDays($selesai) + 1 > DataRincianKategori111::BATAS_HARI => 'Rentang tanggal paling panjang 366 hari.',
            default => null,
        };

        if ($pesan) {
            return response()->json(['pesan' => $pesan], 422);
        }

        return response()->json($data->untuk($request->user(), $mulai->toDateString(), $selesai->toDateString()));
    }

    // Hanya Y-m-d yang benar-benar ada di kalender (2026-02-30 ditolak, bukan digeser ke Maret)
    private function tanggal(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }
        $hasil = Carbon::createFromFormat('!Y-m-d', $nilai);

        return $hasil && $hasil->format('Y-m-d') === $nilai ? $hasil : null;
    }
}
