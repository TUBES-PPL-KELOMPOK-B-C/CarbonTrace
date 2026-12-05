<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanManajemenLencana015;
use App\Models\Badge015;
use App\Services\BingkaiAvatar015;
use App\Services\PemeriksaSyaratLencana015;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// PBI-13 Manajemen Lencana (KF-14) - Modul Gamifikasi (Man-015).
class ManajemenLencana015 extends Controller
{
    public function __construct(private readonly PemeriksaSyaratLencana015 $pemeriksa) {}

    // GET /admin/lencana: tabel lencana dalam dua tab. "Berjalan" berisi lencana permanen dan
    // lencana musim yang belum selesai; "Selesai" berisi lencana yang musimnya sudah lewat.
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Badge015::class);

        $lencana = Badge015::query()
            ->orderBy('type')
            ->orderBy('required_value')
            ->get();

        [$selesai, $berjalan] = $lencana->partition(fn (Badge015 $l) => $l->statusMusim() === 'selesai');

        return view('gamifikasi.manajemen-lencana-015.index', [
            'berjalan' => $berjalan->values(),
            // Lencana yang paling baru selesai paling atas.
            'selesai' => $selesai->sortByDesc(fn (Badge015 $l) => $l->ends_at)->values(),
            'pengguna' => $this->pemeriksa->ringkasanPengguna($lencana),
            'jenis' => Badge015::JENIS,
            'tabTerbuka' => $request->query('tab') === 'selesai' ? 'selesai' : 'berjalan',
        ]);
    }

    // GET /admin/lencana/{lencana}/pengguna: siapa saja yang sudah meraih dan yang sedang menuju.
    public function pengguna(Badge015 $lencana): View
    {
        Gate::authorize('viewAny', Badge015::class);

        return view('gamifikasi.manajemen-lencana-015.pengguna', [
            'lencana' => $lencana,
        ] + $this->pemeriksa->daftarPengguna($lencana));
    }

    public function store(SimpanManajemenLencana015 $request): RedirectResponse
    {
        Gate::authorize('create', Badge015::class);

        Badge015::create($request->dataLencana() + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('lencana.index')->with('sukses', 'Lencana ditambahkan.');
    }

    public function update(SimpanManajemenLencana015 $request, Badge015 $lencana): RedirectResponse
    {
        Gate::authorize('update', $lencana);

        // Lencana yang musimnya sudah selesai dibekukan supaya hasil akhirnya tidak berubah.
        // Admin harus memperpanjang musimnya dulu (tanggal selesai hari ini atau sesudahnya).
        if ($lencana->statusMusim() === 'selesai') {
            $selesaiBaru = $request->validated('ends_at');

            if ($selesaiBaru === null || $selesaiBaru < Badge015::hariIni()->toDateString()) {
                return redirect()->route('lencana.index', ['tab' => 'selesai'])
                    ->with('galat', 'Musim lencana ini sudah selesai. Perpanjang tanggal selesainya dulu.');
            }
        }

        $data = $request->dataLencana();

        // Tahap yang sudah dicapai seseorang tercatat dengan nomornya di badge_milestones. Kalau
        // angka atau jumlah tahapnya diubah, nomor itu menunjuk ke ambang yang lain, jadi tahapnya
        // dikunci. Warna logamnya masih boleh diganti karena tidak mengubah hitungan.
        $ambangBaru = array_column($data['tiers'], 'ambang');

        if ($ambangBaru !== $lencana->ambangTahap() && $this->pemeriksa->sudahAdaKemajuan($lencana)) {
            return redirect()->route('lencana.index')
                ->withInput()
                ->withErrors(['tiers' => 'Tahap lencana ini sudah dicapai pengguna, jadi angka dan jumlah tahapnya dikunci. Warna logamnya masih bisa diganti.'])
                ->with('galat', 'Tahap lencana ini sudah dicapai pengguna, jadi angka dan jumlah tahapnya tidak bisa diubah.');
        }

        // Selama belum ada yang mencapai satu tahap pun, syarat boleh diturunkan maupun dinaikkan.
        $lencana->update($data);

        return redirect()->route('lencana.index')->with('sukses', 'Syarat lencana diperbarui.');
    }

    // PATCH /admin/lencana/{lencana}/musim: memperpanjang musim lencana dari tab Selesai. Hanya
    // tanggal selesai yang berubah; syarat dan peraihnya tetap. Lencananya kembali ke tab Berjalan.
    public function perpanjang(Request $request, Badge015 $lencana): RedirectResponse
    {
        Gate::authorize('update', $lencana);

        $data = $request->validate([
            'ends_at' => ['required', 'date', 'after_or_equal:'.Badge015::hariIni()->toDateString()],
        ], [
            'ends_at.required' => 'Tanggal selesai musim wajib diisi.',
            'ends_at.date' => 'Tanggal selesai musim belum benar.',
            'ends_at.after_or_equal' => 'Tanggal selesai baru harus hari ini atau sesudahnya.',
        ]);

        if (! $lencana->bermusim()) {
            return redirect()->route('lencana.index')->with('galat', 'Lencana ini permanen, tidak punya musim.');
        }

        $lencana->update(['ends_at' => $data['ends_at']]);

        return redirect()->route('lencana.index')->with('sukses', 'Musim lencana diperpanjang.');
    }

    // PATCH /admin/lencana/{lencana}/status: Tayang <-> Draf, tanpa menghapus. Lencana draf hilang
    // dari galeri publik tetapi tetap terlihat pada pengguna yang sudah meraihnya.
    public function status(Badge015 $lencana): RedirectResponse
    {
        Gate::authorize('update', $lencana);

        $lencana->update(['is_active' => ! $lencana->is_active]);

        return redirect()->route('lencana.index')
            ->with('sukses', $lencana->is_active ? 'Lencana ditayangkan.' : 'Lencana dijadikan draf.');
    }

    public function destroy(Badge015 $lencana): RedirectResponse
    {
        Gate::authorize('delete', $lencana);

        // Lencana yang pernah diraih tidak boleh hilang dari galeri orang yang sudah meraihnya,
        // jadi penghapusan permanen hanya untuk lencana yang belum diraih siapa pun.
        $peraih = $this->pemeriksa->jumlahPeraih($lencana);

        if ($peraih > 0) {
            return redirect()->route('lencana.index')
                ->with('galat', "Lencana ini sudah diraih {$peraih} pengguna. Jadikan draf saja.");
        }

        $lencana->delete();

        return redirect()->route('lencana.index')->with('sukses', 'Lencana dihapus.');
    }

    // POST /lencana/{lencana}/bingkai: pengguna memakai bingkai dari lencana yang sudah ia raih.
    public function pakaiBingkai(Request $request, Badge015 $lencana, BingkaiAvatar015 $bingkai): RedirectResponse
    {
        if (! $bingkai->pakai($request->user(), $lencana)) {
            return redirect()->route('lencana.galeri')
                ->with('galat', 'Bingkai ini belum bisa dipakai. Raih dulu lencananya.');
        }

        return redirect()->route('lencana.galeri')
            ->with('sukses', "Bingkai {$lencana->name} terpasang di fotomu.");
    }

    // DELETE /lencana/bingkai: melepas bingkai yang sedang dipakai.
    public function lepasBingkai(Request $request, BingkaiAvatar015 $bingkai): RedirectResponse
    {
        $bingkai->lepas($request->user());

        return redirect()->route('lencana.galeri')->with('sukses', 'Bingkai dilepas.');
    }

    // GET /lencana: galeri lencana pengguna. Pemeriksaan syarat tetap dijalankan di sini sebagai
    // jaring pengaman, lalu setiap lencana yang kabarnya belum dibaca — termasuk yang diberikan di
    // belakang layar oleh pemeriksaan otomatis — dirayakan satu kali lewat modal.
    public function galeri(Request $request): View
    {
        $pengguna = $request->user();

        DB::transaction(fn () => $this->pemeriksa->periksa($pengguna));
        $baru = $this->pemeriksa->rayakanYangBelumDibaca($pengguna);
        // Tahap yang baru tercapai (termasuk yang dicatat di belakang layar saat aktivitas disimpan)
        // dirayakan sekali di sini, lalu ditandai supaya tidak muncul lagi.
        $tahapBaru = $this->pemeriksa->rayakanTahapBaru($pengguna);

        return view('gamifikasi.manajemen-lencana-015.galeri', [
            'daftar' => $this->pemeriksa->galeri($pengguna),
            'baruDiraih' => $baru,
            'tahapBaru' => $tahapBaru,
            'bingkaiAktif' => app(BingkaiAvatar015::class)->untuk($pengguna),
        ]);
    }
}
