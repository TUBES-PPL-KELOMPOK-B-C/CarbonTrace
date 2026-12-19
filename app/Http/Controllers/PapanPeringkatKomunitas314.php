<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPapanPeringkatKomunitas314;
use App\Models\Badge015;
use App\Models\User314;
use App\Services\BingkaiAvatar015;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PapanPeringkatKomunitas314 extends Controller
{
    private const PER_HALAMAN = 10;

    /**
     * Menampilkan halaman utama papan peringkat komunitas.
     */
    public function index(SimpanPapanPeringkatKomunitas314 $request, BingkaiAvatar015 $bingkaiService): View
    {
        Gate::authorize('lihat-papan-peringkat');

        $periode = $request->input('periode', 'bulan') ?: 'bulan';
        $urut = $request->input('urut', 'poin') ?: 'poin';
        $halaman = (int) ($request->input('halaman', 1) ?: 1);

        $hasil = $this->ambilDataPeringkat($periode, $urut);
        $totalPeserta = count($hasil);

        // Cari posisi pengguna yang sedang login
        $currentUser = auth()->user();
        $posisiSaya = $this->temukanPosisiSaya($hasil, $currentUser, $totalPeserta);

        // Ambil 3 besar untuk podium
        $podium = array_slice($hasil, 0, 3);

        // Paginasi konsisten memakai konstanta PER_HALAMAN
        $offset = ($halaman - 1) * self::PER_HALAMAN;
        $dataTabel = array_slice($hasil, $offset, self::PER_HALAMAN);
        $totalHalaman = max(1, (int) ceil($totalPeserta / self::PER_HALAMAN));

        // Muat bingkai avatar sekaligus dalam 1 query agar tidak terjadi N+1
        $idPenggunaTampil = collect($podium)
            ->merge($dataTabel)
            ->pluck('user_id')
            ->when($currentUser, fn ($c) => $c->push($currentUser->id));
        $bingkaiPeta = $bingkaiService->untukBanyak($idPenggunaTampil);

        return view('akun-dan-administrasi-pengguna.papan-peringkat-komunitas-314.index', [
            'periode' => $periode,
            'urut' => $urut,
            'halaman' => $halaman,
            'totalHalaman' => $totalHalaman,
            'podium' => $podium,
            'dataTabel' => $dataTabel,
            'saya' => $posisiSaya,
            'totalPeserta' => $totalPeserta,
            'semuaData' => $hasil,
            'bingkaiPeta' => $bingkaiPeta,
        ]);
    }

    /**
     * Endpoint API JSON untuk papan peringkat (AJAX / pergantian tab).
     */
    public function apiData(SimpanPapanPeringkatKomunitas314 $request, BingkaiAvatar015 $bingkaiService): JsonResponse
    {
        Gate::authorize('lihat-papan-peringkat');

        $periode = $request->input('periode', 'bulan') ?: 'bulan';
        $urut = $request->input('urut', 'poin') ?: 'poin';
        $halaman = (int) ($request->input('halaman', 1) ?: 1);

        $hasil = $this->ambilDataPeringkat($periode, $urut);
        $totalPeserta = count($hasil);

        $currentUser = auth()->user();
        $posisiSaya = $this->temukanPosisiSaya($hasil, $currentUser, $totalPeserta);

        // Ambil 3 besar untuk podium & irisan tabel konsisten dengan PER_HALAMAN
        $podium = array_slice($hasil, 0, 3);
        $offset = ($halaman - 1) * self::PER_HALAMAN;
        $dataSlice = array_slice($hasil, $offset, self::PER_HALAMAN);
        $totalHalaman = max(1, (int) ceil($totalPeserta / self::PER_HALAMAN));

        // Sertakan bingkai avatar untuk podium, tabel, dan pengguna aktif dalam 1 query (anti N+1)
        $idPengguna = collect($podium)
            ->merge($dataSlice)
            ->pluck('user_id')
            ->when($currentUser, fn ($c) => $c->push($currentUser->id));
        $bingkaiPeta = $bingkaiService->untukBanyak($idPengguna);

        $dataDenganBingkai = array_map(function (array $baris) use ($bingkaiPeta) {
            $baris['bingkai'] = $this->formatBingkai($bingkaiPeta[$baris['user_id']] ?? null);

            return $baris;
        }, $dataSlice);

        $posisiSaya['bingkai'] = $currentUser
            ? $this->formatBingkai($bingkaiPeta[$currentUser->id] ?? null)
            : null;

        $podiumHtml = view('akun-dan-administrasi-pengguna.papan-peringkat-komunitas-314._podium', [
            'podium' => $podium,
            'bingkaiPeta' => $bingkaiPeta,
        ])->render();

        return response()->json([
            'periode' => $periode,
            'urut' => $urut,
            'halaman' => $halaman,
            'total_halaman' => $totalHalaman,
            'podium_html' => $podiumHtml,
            'data' => $dataDenganBingkai,
            'saya' => $posisiSaya,
            'total_peserta' => $totalPeserta,
        ]);
    }

    /**
     * Mengambil data peringkat dengan agregasi subquery terpisah (bebas Cartesian Product) dan cache 5 menit.
     * Catatan: format key cache papan_peringkat_{minggu|bulan|semua}_{poin|streak|penurunan} dijaga tetap
     * karena dipakai oleh PointLog015::lupakanPapanPeringkat().
     */
    protected function ambilDataPeringkat(string $periode, string $urut): array
    {
        $cacheKey = "papan_peringkat_{$periode}_{$urut}";

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($periode, $urut) {
            $startDate = match ($periode) {
                'minggu' => now()->subDays(7)->toDateTimeString(),
                'bulan' => now()->subDays(30)->toDateTimeString(),
                default => null,
            };

            // Subquery agregasi point_logs per user_id agar tidak terkalikan oleh jumlah tantangan
            $poinSub = DB::table('point_logs')
                ->select('user_id', DB::raw('SUM(points) as total_points'))
                ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->groupBy('user_id');

            // Subquery agregasi challenge_user per user_id, mengecualikan peserta berstatus 'mundur'
            $tantanganSub = DB::table('challenge_user')
                ->select('user_id', DB::raw('AVG(progress) as avg_progress'))
                ->where('status', '!=', 'mundur')
                ->groupBy('user_id');

            $query = DB::table('users')
                ->where('users.is_active', true)
                // Akun administrator bukan peserta, jadi tidak ikut diperingkat.
                ->whereNotIn('users.id', DB::table('model_has_roles')
                    ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->whereIn('roles.name', ['administrator', 'admin'])
                    ->select('model_has_roles.model_id'))
                ->leftJoinSub($poinSub, 'pl', fn ($join) => $join->on('pl.user_id', '=', 'users.id'))
                ->leftJoinSub($tantanganSub, 'cu', fn ($join) => $join->on('cu.user_id', '=', 'users.id'))
                ->select([
                    'users.id',
                    'users.name',
                    'users.photo',
                    'users.points as user_points',
                    'users.streak_count',
                    'users.created_at',
                    DB::raw($startDate
                        ? 'COALESCE(pl.total_points, 0) as aggregate_points'
                        : 'CASE WHEN COALESCE(pl.total_points, 0) > 0 THEN pl.total_points ELSE users.points END as aggregate_points'),
                    DB::raw('ROUND(COALESCE(cu.avg_progress, 0), 1) as aggregate_penurunan'),
                ]);

            // Pengurutan sesuai kriteria dan aturan tie-breaker
            match ($urut) {
                'streak' => $query->orderByDesc('users.streak_count')
                    ->orderByDesc('aggregate_points')
                    ->orderBy('users.created_at', 'asc')
                    ->orderBy('users.id', 'asc'),
                'penurunan' => $query->orderByDesc('aggregate_penurunan')
                    ->orderByDesc('aggregate_points')
                    ->orderByDesc('users.streak_count')
                    ->orderBy('users.created_at', 'asc')
                    ->orderBy('users.id', 'asc'),
                default => $query->orderByDesc('aggregate_points')
                    ->orderByDesc('users.streak_count')
                    ->orderBy('users.created_at', 'asc')
                    ->orderBy('users.id', 'asc'),
            };

            $records = $query->get();

            $list = [];
            $rank = 1;
            foreach ($records as $item) {
                $list[] = [
                    'peringkat' => $rank++,
                    'user_id' => (int) $item->id,
                    'nama' => $item->name,
                    'foto' => $item->photo ? (str_starts_with($item->photo, 'http') ? $item->photo : asset('storage/' . $item->photo)) : null,
                    'poin' => (int) $item->aggregate_points,
                    'streak' => (int) $item->streak_count,
                    'penurunan' => (float) $item->aggregate_penurunan,
                ];
            }

            return $list;
        });
    }

    /**
     * Memformat metadata bingkai avatar untuk respons JSON API.
     */
    protected function formatBingkai(?Badge015 $lencana): ?array
    {
        if (! $lencana) {
            return null;
        }

        return [
            'id' => (int) $lencana->id,
            'nama' => $lencana->name,
            'gaya' => $lencana->frame_style ?: 'cincin',
            'logam' => $lencana->logamTahap(),
        ];
    }

    /**
     * Menentukan posisi profil pengguna yang sedang login.
     */
    protected function temukanPosisiSaya(array $rankedList, ?User314 $currentUser, int $totalPeserta): array
    {
        if (!$currentUser) {
            return [
                'peringkat' => $totalPeserta > 0 ? $totalPeserta : 1,
                'poin' => 0,
                'streak' => 0,
                'penurunan' => 0.0,
            ];
        }

        foreach ($rankedList as $row) {
            if ($row['user_id'] === (int) $currentUser->id) {
                return [
                    'peringkat' => $row['peringkat'],
                    'poin' => $row['poin'],
                    'streak' => $row['streak'],
                    'penurunan' => $row['penurunan'],
                ];
            }
        }

        // Jika pengguna belum punya catatan poin / posisi di luar daftar
        return [
            'peringkat' => max(1, $totalPeserta),
            'poin' => (int) $currentUser->points,
            'streak' => (int) $currentUser->streak_count,
            'penurunan' => 0.0,
        ];
    }
}
