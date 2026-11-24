<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanManajemenTantangan015;
use App\Models\Category;
use App\Models\Challenge015;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// PBI-14 Manajemen Tantangan (KF-15) - Modul Gamifikasi (Man-015).
class ManajemenTantangan015 extends Controller
{
    // GET /admin/tantangan: satu kueri, lalu dipilah jadi tiga tab menurut tanggal. Status
    // tidak disimpan sebagai kolom, jadi pemilahan memakai Challenge015::status().
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Challenge015::class);

        $semua = Challenge015::query()
            ->with('kategori')
            ->withCount('peserta as jumlah_peserta')
            ->orderBy('start_date')
            ->get();

        $kelompok = $semua->groupBy(fn (Challenge015 $tantangan) => $tantangan->status());

        return view('gamifikasi.manajemen-tantangan-015.index', [
            'semua' => $semua,
            'tab' => [
                'berjalan' => $kelompok->get('berjalan', collect()),
                // Yang paling dekat mulainya di atas; yang paling baru berakhir di atas.
                'akan-datang' => $kelompok->get('akan-datang', collect()),
                'berakhir' => $kelompok->get('berakhir', collect())->sortByDesc('end_date')->values(),
            ],
            'tabAktif' => array_key_exists((string) $request->query('tab'), Challenge015::STATUS)
                ? (string) $request->query('tab')
                : 'berjalan',
            'kategori' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(SimpanManajemenTantangan015 $request): RedirectResponse
    {
        Gate::authorize('create', Challenge015::class);

        $tantangan = Challenge015::create($request->validated());

        // Tantangan yang tanggal mulainya hari ini langsung berstatus berjalan, jadi tab yang
        // dibuka setelah menyimpan adalah tab tempat barisnya benar-benar muncul.
        return redirect()->route('tantangan.index', ['tab' => $tantangan->status()])
            ->with('sukses', 'Tantangan dibuat.');
    }

    public function update(SimpanManajemenTantangan015 $request, Challenge015 $tantangan): RedirectResponse
    {
        Gate::authorize('update', $tantangan);

        // Larangan menggeser periode tantangan berpeserta ditegakkan di SimpanManajemenTantangan015,
        // supaya pesannya muncul di formulir bersama isian yang salah, bukan sebagai notifikasi lepas.
        $tantangan->update($request->validated());

        return redirect()->route('tantangan.index', ['tab' => $tantangan->status()])
            ->with('sukses', 'Tantangan diperbarui.');
    }

    // DELETE /admin/tantangan/{tantangan}: tantangan tanpa peserta dihapus permanen; yang sudah
    // berpeserta hanya ditutup dengan memangkas tanggal berakhir ke hari ini. Tabel challenges
    // tidak punya kolom status (ERD disepakati tim), dan poin yang sudah diperoleh peserta tidak
    // boleh hilang hanya karena tantangannya dibatalkan.
    public function destroy(Challenge015 $tantangan): RedirectResponse
    {
        Gate::authorize('delete', $tantangan);

        $jumlahPeserta = $tantangan->peserta()->count();

        if ($jumlahPeserta === 0) {
            $tantangan->delete();

            return redirect()->route('tantangan.index')->with('sukses', 'Tantangan dibatalkan dan dihapus.');
        }

        if ($tantangan->status() === 'berakhir') {
            return redirect()->route('tantangan.index', ['tab' => 'berakhir'])
                ->with('info', 'Tantangan ini sudah berakhir.');
        }

        // Ditutup berarti langsung pindah ke tab Berakhir, jadi tanggal berakhirnya kemarin,
        // bukan hari ini — tantangan yang berakhir hari ini masih terhitung berjalan.
        $kemarin = Challenge015::hariIni()->subDay();

        $tantangan->update([
            // Tantangan yang belum mulai ditutup pada tanggal mulainya sendiri, karena tanggal
            // berakhir tidak boleh mendahului tanggal mulai. Begitu juga tantangan yang baru
            // mulai hari ini: periode terpendek yang mungkin adalah satu hari.
            'end_date' => $tantangan->start_date->startOfDay()->greaterThan($kemarin)
                ? $tantangan->start_date->toDateString()
                : $kemarin->toDateString(),
        ]);

        return redirect()->route('tantangan.index', ['tab' => $tantangan->status()])
            ->with('sukses', "Tantangan ditutup. {$jumlahPeserta} peserta tetap menyimpan poin yang sudah diperoleh.");
    }

    // GET /admin/tantangan/{tantangan}/peserta: layar tujuan kolom jumlah peserta.
    public function peserta(Challenge015 $tantangan): View
    {
        Gate::authorize('viewAny', Challenge015::class);

        $tantangan->load('kategori');

        return view('gamifikasi.manajemen-tantangan-015.peserta', [
            'tantangan' => $tantangan,
            'daftar' => $tantangan->peserta()->orderByDesc('challenge_user.progress')->get(),
        ]);
    }
}
