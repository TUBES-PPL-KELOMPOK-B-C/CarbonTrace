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

        $konteks = $this->siapkanDataHalaman($request, $bingkaiService);

        return view('akun-dan-administrasi-pengguna.papan-peringkat-komunitas-314.index', [
            'periode' => $konteks['periode'],
            'urut' => $konteks['urut'],
            'halaman' => $konteks['halaman'],
            'totalHalaman' => $konteks['totalHalaman'],
            'podium' => $konteks['podium'],
            'dataTabel' => $konteks['dataTabel'],
            'saya' => $konteks['saya'],
            'totalPeserta' => $konteks['totalPeserta'],
            'bingkaiPeta' => $konteks['bingkaiPeta'],
        ]);
    }

    /**
     * Endpoint API JSON untuk papan peringkat (AJAX / pergantian tab).
     */
    public function apiData(SimpanPapanPeringkatKomunitas314 $request, BingkaiAvatar015 $bingkaiService): JsonResponse
    {
        Gate::authorize('lihat-papan-peringkat');

        $konteks = $this->siapkanDataHalaman($request, $bingkaiService);
        $bingkaiPeta = $konteks['bingkaiPeta'];
        $currentUser = $konteks['currentUser'];

        $dataDenganBingkai = array_map(function (array $baris) use ($bingkaiPeta) {
            $baris['bingkai'] = $this->formatBingkai($bingkaiPeta[$baris['user_id']] ?? null);

            return $baris;
        }, $konteks['dataTabel']);

        $posisiSaya = $konteks['saya'];
        $posisiSaya['bingkai'] = $currentUser
            ? $this->formatBingkai($bingkaiPeta[$currentUser->id] ?? null)
            : null;

        $podiumHtml = view('akun-dan-administrasi-pengguna.papan-peringkat-komunitas-314._podium', [
            'podium' => $konteks['podium'],
            'bingkaiPeta' => $bingkaiPeta,
        ])->render();

        return response()->json([
            'periode' => $konteks['periode'],
            'urut' => $konteks['urut'],
            'halaman' => $konteks['halaman'],
            'total_halaman' => $konteks['totalHalaman'],
            'podium_html' => $podiumHtml,
            'data' => $dataDenganBingkai,
            'saya' => $posisiSaya,
            'total_peserta' => $konteks['totalPeserta'],
        ]);
    }

    /**
     * Menyiapkan irisan podium, tabel paginasi, posisi pengguna aktif, dan peta bingkai avatar.
     */
    private function siapkanDataHalaman(SimpanPapanPeringkatKomunitas314 $request, BingkaiAvatar015 $bingkaiService): array
    {
        $periode = $request->input('periode', 'bulan') ?: 'bulan';
        $urut = $request->input('urut', 'poin') ?: 'poin';
        $halaman = (int) ($request->input('halaman', 1) ?: 1);

        $hasil = $this->ambilDataPeringkat($periode, $urut);
        $totalPeserta = count($hasil);
        $currentUser = auth()->user();

        $podium = array_slice($hasil, 0, 3);
        $offset = ($halaman - 1) * self::PER_HALAMAN;
        $dataTabel = array_slice($hasil, $offset, self::PER_HALAMAN);
        $totalHalaman = max(1, (int) ceil($totalPeserta / self::PER_HALAMAN));

        // Muat bingkai avatar sekaligus dalam 1 query agar tidak terjadi N+1
        $idPenggunaTampil = collect($podium)
            ->merge($dataTabel)
            ->pluck('user_id')
            ->when($currentUser, fn ($c) => $c->push($currentUser->id));

        return [
            'periode' => $periode,
            'urut' => $urut,
            'halaman' => $halaman,
            'totalHalaman' => $totalHalaman,
            'podium' => $podium,
            'dataTabel' => $dataTabel,
            'saya' => $this->temukanPosisiSaya($hasil, $currentUser, $totalPeserta),
            'totalPeserta' => $totalPeserta,
            'bingkaiPeta' => $bingkaiService->untukBanyak($idPenggunaTampil),
            'currentUser' => $currentUser,
        ];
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
                    ->whereIn('roles.name', User314::PERAN_ADMIN)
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

            $this->terapkanUrutanPeringkat($query, $urut);

            return $this->susunDaftarPeringkat($query->get());
        });
    }

    private function terapkanUrutanPeringkat($query, string $urut): void
    {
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
    }

    private function susunDaftarPeringkat(iterable $records): array
    {
        $list = [];
        $rank = 1;
        foreach ($records as $item) {
            $list[] = [
                'peringkat' => $rank++,
                'user_id' => (int) $item->id,
                'nama' => $item->name,
                'foto' => $this->urlFoto($item->photo),
                'poin' => (int) $item->aggregate_points,
                'streak' => (int) $item->streak_count,
                'penurunan' => (float) $item->aggregate_penurunan,
            ];
        }

        return $list;
    }

    private function urlFoto(?string $foto): ?string
    {
        if (! $foto) {
            return null;
        }

        return str_starts_with($foto, 'http') ? $foto : asset('storage/' . $foto);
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
