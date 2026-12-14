<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanManajemenTantangan015;
use App\Models\Category;
use App\Models\Challenge015;
use App\Services\DampakTantangan015;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// PBI-14 Manajemen Tantangan (KF-15) - Modul Gamifikasi (Man-015).
class ManajemenTantangan015 extends Controller
{
    // GET /admin/tantangan: satu kueri, lalu dipilah jadi tiga tab menurut tanggal. Status
    // tidak disimpan sebagai kolom, jadi pemilahan memakai Challenge015::status().
    public function index(Request $request, DampakTantangan015 $dampak): View
    {
        Gate::authorize('viewAny', Challenge015::class);

        $semua = Challenge015::query()
            ->with('kategori')
            // Dua hitungan: jumlah_peserta untuk tampilan (tanpa yang mundur), jumlah_baris untuk
            // menentukan Tutup atau Hapus — baris peserta yang mundur pun tetap jejak yang dijaga.
            ->withCount([
                'peserta as jumlah_peserta' => fn ($q) => $q->where('challenge_user.status', '!=', 'mundur'),
                'peserta as jumlah_baris',
            ])
            ->orderBy('start_date')
            ->get();

        $kelompok = $semua->groupBy(fn (Challenge015 $tantangan) => $tantangan->status());

        // Riwayat: tantangan yang dihapus admin, yang terbaru di atas.
        $dihapus = Challenge015::onlyTrashed()->with(['kategori', 'penghapus'])->latest('deleted_at')->get();
        $daftarTab = Challenge015::STATUS + ['dihapus' => 'Dihapus'];

        return view('gamifikasi.manajemen-tantangan-015.index', [
            'daftarTab' => $daftarTab,
            'semua' => $semua,
            // Laporan dampak hanya untuk tantangan berakhir; dikunci id tantangan.
            'dampak' => $dampak->untukBanyak($semua),
            'tab' => [
                'berjalan' => $kelompok->get('berjalan', collect()),
                // Yang paling dekat mulainya di atas; yang paling baru berakhir di atas.
                'akan-datang' => $kelompok->get('akan-datang', collect()),
                'berakhir' => $kelompok->get('berakhir', collect())->sortByDesc('end_date')->values(),
                'dihapus' => $dihapus,
            ],
            'tabAktif' => array_key_exists((string) $request->query('tab'), $daftarTab)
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

        // Tantangan berakhir (termasuk yang ditutup) sudah dinilai atau dibekukan; mengubah target
        // atau hadiahnya sekarang membuat hasil yang sudah tercatat tidak lagi sesuai aturannya.
        if ($tantangan->status() === 'berakhir') {
            return redirect()->route('tantangan.index', ['tab' => 'berakhir'])
                ->with('info', 'Tantangan yang sudah berakhir tidak bisa diubah.');
        }

        // Larangan menggeser periode tantangan berpeserta ditegakkan di SimpanManajemenTantangan015,
        // supaya pesannya muncul di formulir bersama isian yang salah, bukan sebagai notifikasi lepas.
        $tantangan->update($request->validated());

        return redirect()->route('tantangan.index', ['tab' => $tantangan->status()])
            ->with('sukses', 'Tantangan diperbarui.');
    }

    // DELETE /admin/tantangan/{tantangan}: tantangan tanpa peserta dihapus (barisnya
    // tetap tersimpan untuk tab Dihapus, lihat SoftDeletes di Challenge015); yang sudah
    // berpeserta (termasuk yang pernah ikut lalu mundur) hanya ditutup lewat closed_at. end_date
    // tidak diubah supaya riwayat periodenya tetap utuh, dan poin yang sudah diperoleh peserta
    // tidak hilang hanya karena tantangannya dibatalkan.
    public function destroy(Request $request, Challenge015 $tantangan): RedirectResponse
    {
        Gate::authorize('delete', $tantangan);

        $jumlahPeserta = $tantangan->peserta()->count();

        if ($jumlahPeserta === 0) {
            DB::transaction(function () use ($tantangan, $request) {
                $tantangan->forceFill(['deleted_by' => $request->user()->id])->save();
                $tantangan->delete();
            });

            return redirect()->route('tantangan.index', ['tab' => 'dihapus'])
                ->with('sukses', 'Tantangan dihapus. Catatannya ada di tab Dihapus.');
        }

        if ($tantangan->status() === 'berakhir') {
            return redirect()->route('tantangan.index', ['tab' => 'berakhir'])
                ->with('info', 'Tantangan ini sudah berakhir.');
        }

        // closed_at langsung membuat status() "berakhir", kapan pun tanggal mulainya — termasuk
        // tantangan yang mulai hari ini atau belum mulai, yang dulu lolos dari penutupan.
        $tantangan->forceFill(['closed_at' => now()])->save();

        return redirect()->route('tantangan.index', ['tab' => 'berakhir'])
            ->with('sukses', "Tantangan ditutup. {$jumlahPeserta} peserta tetap menyimpan poin yang sudah diperoleh.");
    }

    // GET /admin/tantangan/{tantangan}/peserta: layar tujuan kolom jumlah peserta.
    public function peserta(Challenge015 $tantangan, DampakTantangan015 $dampak): View
    {
        Gate::authorize('viewAny', Challenge015::class);

        $tantangan->load('kategori');

        return view('gamifikasi.manajemen-tantangan-015.peserta', [
            'tantangan' => $tantangan,
            'dampak' => $dampak->untuk($tantangan),
            'daftar' => $tantangan->peserta()->orderByDesc('challenge_user.progress')->get(),
        ]);
    }
}
