<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// KF-22 Grafik Tren Emisi (fitur pendukung, Alvin-111): emisi per hari pada 7 hari, 30 hari, atau
// periode target berjalan, beserta rata-rata harian periode sebelumnya sebagai pembanding.
// Hanya membaca activities dan emission_factors. Cara hitungnya sama dengan RingkasanLaporan022,
// jadi grafik di layar dan grafik SVG di PDF laporan selalu menunjukkan angka yang sama.
class DataTrenEmisi111
{
    public const RENTANG = ['7', '30', 'target'];

    public function __construct(private readonly RingkasanTarget022 $target) {}

    // null bila rentang "target" diminta padahal tidak ada target yang sedang berjalan.
    public function untuk(User $pengguna, string $rentang): ?array
    {
        $selesai = RingkasanTarget022::hariIni();

        if ($rentang === 'target') {
            $target = $this->target->berjalan($pengguna);
            if (! $target) {
                return null;
            }
            // Dari awal periode target sampai hari ini: hari yang belum terjadi tidak digambar sebagai nol.
            $mulai = Carbon::createFromFormat('!Y-m-d', substr((string) $target->period_start, 0, 10), $selesai->getTimezone());
        } else {
            $mulai = $selesai->copy()->subDays((int) $rentang - 1);
        }

        $hari = (int) $mulai->diffInDays($selesai) + 1;
        $sebelumMulai = $mulai->copy()->subDays($hari);

        // Satu kueri untuk periode ini dan periode sebelumnya, dikelompokkan per tanggal di basis data.
        $perTanggal = [];
        $baris = DB::table('activities as a')
            ->join('emission_factors as f', 'f.id', '=', 'a.emission_factor_id')
            ->where('a.user_id', $pengguna->id)
            ->whereBetween('a.activity_date', [$sebelumMulai->toDateString(), $selesai->toDateString().' 23:59:59'])
            ->groupBy('a.activity_date')
            ->selectRaw('a.activity_date as tanggal, SUM(a.emission) as emisi')
            ->get();
        foreach ($baris as $b) {
            $tanggal = substr((string) $b->tanggal, 0, 10);
            $perTanggal[$tanggal] = ($perTanggal[$tanggal] ?? 0) + (float) $b->emisi;
        }

        // Tanggal tanpa catatan diisi nol, bukan dilewati, supaya garisnya tidak melompat.
        $titik = [];
        for ($i = 0; $i < $hari; $i++) {
            $tanggal = $mulai->copy()->addDays($i)->toDateString();
            $titik[] = ['tanggal' => $tanggal, 'emisi' => round($perTanggal[$tanggal] ?? 0, 2)];
        }

        $sebelumnya = 0.0;
        foreach ($perTanggal as $tanggal => $emisi) {
            if ($tanggal < $mulai->toDateString()) {
                $sebelumnya += $emisi;
            }
        }

        return [
            'rentang' => $rentang === 'target' ? 'target' : (int) $rentang,
            'mulai' => $mulai->toDateString(),
            'selesai' => $selesai->toDateString(),
            'titik' => $titik,
            'pembanding' => round($sebelumnya / $hari, 2),
            'satuan' => 'kg CO2e',
        ];
    }
}
