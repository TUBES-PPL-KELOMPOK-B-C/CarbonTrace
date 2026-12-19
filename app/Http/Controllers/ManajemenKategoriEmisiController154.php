<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanManajemenKategoriEmisi154;
use App\Models\Categorie154;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ManajemenKategoriEmisiController154 extends Controller
{
    private const PESAN_KATEGORI_PREFIX = 'Kategori emisi "';

    public function index(): View
    {
        Gate::authorize('viewAny', Categorie154::class);

        $categories = Categorie154::withCount('emissionFactors')
            ->orderBy('id')
            ->get();

        $daftarSatuan = ['km', 'kWh', 'kg', 'liter', 'porsi'];

        $daftarIkon = [
            'car' => 'Transportasi / Kendaraan',
            'bolt' => 'Listrik & Energi',
            'utensils' => 'Makanan & Minuman',
            'trash' => 'Sampah & Limbah',
            'factory' => 'Industri & Produksi',
            'flame' => 'Bahan Bakar & Gas',
            'droplet' => 'Air & Cairan',
            'leaf' => 'Lingkungan & Lainnya',
        ];

        return view('admin.kategori-emisi-154.index', compact('categories', 'daftarSatuan', 'daftarIkon'));
    }

    public function store(SimpanManajemenKategoriEmisi154 $request): RedirectResponse
    {
        Gate::authorize('create', Categorie154::class);

        $data = $request->validated();
        $data['code'] = Str::slug($data['name'], '_');
        $data['is_active'] = $request->boolean('is_active', true);

        Categorie154::create($data);

        return redirect()
            ->route('kategori.index')
            ->with('sukses', self::PESAN_KATEGORI_PREFIX . $data['name'] . '" berhasil ditambahkan.');
    }

    public function update(SimpanManajemenKategoriEmisi154 $request, Categorie154 $kategori): RedirectResponse
    {
        Gate::authorize('update', $kategori);

        $data = $request->validated();
        $data['code'] = Str::slug($data['name'], '_');
        $data['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : (bool) $kategori->is_active;

        $kategori->update($data);

        return redirect()
            ->route('kategori.index')
            ->with('sukses', self::PESAN_KATEGORI_PREFIX . $kategori->name . '" berhasil diperbarui.');
    }

    public function toggleStatus(Categorie154 $kategori): RedirectResponse
    {
        Gate::authorize('update', $kategori);

        $kategori->update([
            'is_active' => !$kategori->is_active,
        ]);

        $statusLabel = $kategori->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('kategori.index')
            ->with('sukses', self::PESAN_KATEGORI_PREFIX . $kategori->name . '" berhasil ' . $statusLabel . '.');
    }

    public function destroy(Categorie154 $kategori): RedirectResponse
    {
        Gate::authorize('delete', $kategori);

        $pemakaian = $kategori->hitungPemakaian();

        if (!empty($pemakaian)) {
            $rincian = implode(', ', $pemakaian);

            return redirect()
                ->route('kategori.index')
                ->with('galat', "Kategori ini dipakai {$rincian}. Nonaktifkan saja agar data lama tetap aman.");
        }

        $namaKategori = $kategori->name;
        $kategori->delete();

        return redirect()
            ->route('kategori.index')
            ->with('sukses', self::PESAN_KATEGORI_PREFIX . $namaKategori . '" berhasil dihapus.');
    }
}
