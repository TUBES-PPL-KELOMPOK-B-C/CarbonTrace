<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanManajemenRekomendasiAksi365;
use App\Models\Activitie221;
use App\Models\Category;
use App\Models\Recommendation365;
use App\Models\Target022;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ManajemenRekomendasiAksi365 extends Controller
{
    public function preview(): View
    {
        $rekomendasi = collect([
            (object) ['id' => 1, 'category' => (object) ['name' => 'Listrik', 'color' => '#38BDF8'], 'title' => 'Atur penggunaan pendingin ruangan', 'content' => 'Kurangi penggunaan pendingin ruangan selama dua jam setiap malam dan gunakan pengaturan suhu yang lebih hemat.', 'threshold' => 35, 'estimated_saving' => 8.4],
            (object) ['id' => 2, 'category' => (object) ['name' => 'Transportasi', 'color' => '#A3E635'], 'title' => 'Pilih perjalanan rendah emisi', 'content' => 'Gunakan transportasi umum atau berbagi kendaraan untuk perjalanan rutin yang memungkinkan.', 'threshold' => 20, 'estimated_saving' => 6.75],
            (object) ['id' => 3, 'category' => (object) ['name' => 'Makanan', 'color' => '#F59E0B'], 'title' => 'Kurangi makanan terbuang', 'content' => 'Rencanakan porsi dan simpan makanan dengan baik agar tidak ada bahan makanan yang terbuang.', 'threshold' => 15, 'estimated_saving' => 4.2],
        ]);

        return view('edukasi-dan-komunitas.manajemen-rekomendasi-aksi-365.preview', compact('rekomendasi'));
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Recommendation365::class);

        $rekomendasiPerKategori = Recommendation365::with('category')
            ->orderBy('category_id')
            ->orderBy('title')
            ->get()
            ->groupBy(fn ($item) => $item->category?->name ?? 'Kategori tidak tersedia');

        $categories = Category::query()->orderBy('name')->get();

        return view(
            'edukasi-dan-komunitas.manajemen-rekomendasi-aksi-365.index',
            compact('rekomendasiPerKategori', 'categories')
        );
    }

    public function create(): View
    {
        Gate::authorize('create', Recommendation365::class);

        $rekom = new Recommendation365();
        $categories = Category::orderBy('name')->get();

        return view(
            'edukasi-dan-komunitas.manajemen-rekomendasi-aksi-365.form',
            compact('rekom', 'categories')
        );
    }

    public function store(
        SimpanManajemenRekomendasiAksi365 $request
    ): RedirectResponse {
        Gate::authorize('create', Recommendation365::class);

        Recommendation365::create($request->validated());

        return redirect()
            ->route('rekom.index')
            ->with('success', 'Rekomendasi aksi berhasil ditambahkan.');
    }

    public function edit(Recommendation365 $rekom): View
    {
        Gate::authorize('update', $rekom);

        $categories = Category::orderBy('name')->get();

        return view(
            'edukasi-dan-komunitas.manajemen-rekomendasi-aksi-365.form',
            compact('rekom', 'categories')
        );
    }

    public function update(
        SimpanManajemenRekomendasiAksi365 $request,
        Recommendation365 $rekom
    ): RedirectResponse {
        Gate::authorize('update', $rekom);

        $rekom->update($request->validated());

        return redirect()
            ->route('rekom.index')
            ->with('success', 'Rekomendasi aksi berhasil diperbarui.');
    }

    public function destroy(Recommendation365 $rekom): RedirectResponse
    {
        Gate::authorize('delete', $rekom);

        $rekom->delete();

        return redirect()
            ->route('rekom.index')
            ->with('success', 'Rekomendasi aksi berhasil dihapus.');
    }

    public function saya(Request $request): JsonResponse
    {
        $hariIni = now()->toDateString();

        $target = Target022::query()
            ->where('user_id', $request->user()->id)
            ->where('period_start', '<=', $hariIni)
            ->where('period_end', '>=', $hariIni)
            ->orderByDesc('period_start')
            ->first();

        if (! $target) {
            return response()->json(['data' => []]);
        }

        $totalEmisi = Activitie221::query()
            ->join(
                'emission_factors',
                'activities.emission_factor_id',
                '=',
                'emission_factors.id'
            )
            ->where('activities.user_id', $request->user()->id)
            ->whereBetween('activities.activity_date', [
                $target->period_start,
                $target->period_end,
            ])
            ->selectRaw(
                'emission_factors.category_id, SUM(activities.emission) AS total_emisi'
            )
            ->groupBy('emission_factors.category_id')
            ->pluck('total_emisi', 'emission_factors.category_id');

        $rekomendasi = Recommendation365::with('category')
            ->whereIn('category_id', $totalEmisi->keys())
            ->orderByDesc('estimated_saving')
            ->get()
            ->filter(function ($item) use ($totalEmisi, $request) {
                $emisi = (float) ($totalEmisi[$item->category_id] ?? 0);

                return $emisi > (float) $item->threshold
                    && ! Cache::has(
                        $this->kunciPenutupan($request->user()->id, $item->id)
                    );
            })
            ->take(3)
            ->map(function ($item) use ($totalEmisi) {
                $emisi = (float) $totalEmisi[$item->category_id];

                return [
                    'id' => $item->id,
                    'judul' => $item->title,
                    'isi' => $item->content,
                    'kategori' => [
                        'nama' => $item->category?->name,
                        'warna' => $item->category?->color ?? '#22C55E',
                    ],
                    'perkiraan_hemat' => (float) $item->estimated_saving,
                    'pemicu' => 'Emisimu pada kategori ini sebesar '
                        . number_format($emisi, 2, ',', '.')
                        . ' kg, melewati ambang '
                        . number_format((float) $item->threshold, 2, ',', '.')
                        . ' kg.',
                ];
            })
            ->values();

        return response()->json(['data' => $rekomendasi]);
    }

    public function tutup(
        Request $request,
        Recommendation365 $rekom
    ): JsonResponse {
        Cache::put(
            $this->kunciPenutupan($request->user()->id, $rekom->id),
            true,
            now()->addDays(7)
        );

        return response()->json([
            'pesan' => 'Rekomendasi berhasil disembunyikan selama tujuh hari.',
        ]);
    }

    public function ujiPemicu(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Recommendation365::class);

        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'emission' => ['required', 'numeric', 'min:0'],
        ], [
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'emission.required' => 'Nilai emisi wajib diisi.',
            'emission.numeric' => 'Nilai emisi harus berupa angka.',
            'emission.min' => 'Nilai emisi tidak boleh negatif.',
        ]);

        $hasil = Recommendation365::with('category')
            ->where('category_id', $data['category_id'])
            ->orderByDesc('estimated_saving')
            ->get()
            ->map(function ($item) use ($data) {
                return [
                    'judul' => $item->title,
                    'ambang' => (float) $item->threshold,
                    'emisi_uji' => (float) $data['emission'],
                    'terpicu' => (float) $data['emission'] > (float) $item->threshold,
                ];
            });

        return response()->json([
            'pesan' => 'Pratinjau pemicu selesai. Tidak ada aktivitas yang disimpan.',
            'data' => $hasil,
        ]);
    }

    private function kunciPenutupan(int $userId, int $rekomendasiId): string
    {
        return "rekomendasi_365_tutup_{$userId}_{$rekomendasiId}";
    }
}
