<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanManajemenFaktorEmisi154;
use App\Models\Categorie154;
use App\Models\EmissionFactor154;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ManajemenFaktorEmisiController154 extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', EmissionFactor154::class);

        $kategoriId = $request->query('kategori');
        $kataKunci = trim((string) $request->query('cari', ''));
        $statusFilter = $request->query('status', 'semua');

        $daftarKategori = Categorie154::orderBy('name')->get();

        $daftarFaktor = EmissionFactor154::with('category')
            ->withCount(['appliances', 'portionUnits'])
            ->when($kategoriId, fn ($query) => $query->where('category_id', $kategoriId))
            ->when($kataKunci !== '', fn ($query) => $query->where('name', 'like', '%' . $kataKunci . '%'))
            ->when($statusFilter === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($statusFilter === 'arsip', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return view('admin.faktor-emisi-154.index', compact(
            'daftarFaktor',
            'daftarKategori',
            'kategoriId',
            'kataKunci',
            'statusFilter'
        ));
    }

    public function store(SimpanManajemenFaktorEmisi154 $request): RedirectResponse
    {
        Gate::authorize('create', EmissionFactor154::class);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        EmissionFactor154::create($data);

        return redirect()
            ->route('faktor.index')
            ->with('sukses', 'Faktor emisi baru berhasil ditambahkan.');
    }

    public function update(SimpanManajemenFaktorEmisi154 $request, EmissionFactor154 $faktor): RedirectResponse
    {
        Gate::authorize('update', $faktor);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', $faktor->is_active);

        $faktor->update($data);

        return redirect()
            ->route('faktor.index')
            ->with('sukses', 'Faktor emisi berhasil diperbarui.');
    }

    public function arsip(EmissionFactor154 $faktor): RedirectResponse
    {
        Gate::authorize('update', $faktor);

        if (!$faktor->is_active) {
            return redirect()
                ->route('faktor.index')
                ->with('galat', 'Faktor emisi tersebut sudah berstatus arsip.');
        }

        $faktor->update(['is_active' => false]);

        return redirect()
            ->route('faktor.index')
            ->with('sukses', "Faktor emisi \"{$faktor->name}\" berhasil diarsipkan dan tidak akan muncul di pilihan aktivitas baru.");
    }

    public function aktifkan(EmissionFactor154 $faktor): RedirectResponse
    {
        Gate::authorize('update', $faktor);

        $faktor->update(['is_active' => true]);

        return redirect()
            ->route('faktor.index')
            ->with('sukses', "Faktor emisi \"{$faktor->name}\" berhasil diaktifkan kembali.");
    }

    public function data(Request $request): JsonResponse
    {
        $kategoriParam = $request->query('kategori') ?? $request->query('category_id');

        $query = EmissionFactor154::with('category:id,name,base_unit,color,icon')
            ->where('is_active', true)
            ->orderBy('name');

        if ($kategoriParam !== null && $kategoriParam !== '') {
            if (is_numeric($kategoriParam)) {
                $query->where('category_id', (int) $kategoriParam);
            } else {
                $query->whereHas('category', fn ($q) => $q->where('name', $kategoriParam));
            }
        }

        $data = $query->get()->map(fn (EmissionFactor154 $item) => [
            'id' => $item->id,
            'category_id' => $item->category_id,
            'category_name' => $item->category?->name,
            'name' => $item->name,
            'factor_value' => number_format((float) $item->factor_value, 4, '.', ''),
            'factor_value_formatted' => $item->formatNilaiIndonesia(),
            'unit' => $item->unit,
            'source_url' => $item->source_url,
            'is_active' => $item->is_active,
        ]);

        return response()->json([
            'data' => $data,
        ]);
    }
}