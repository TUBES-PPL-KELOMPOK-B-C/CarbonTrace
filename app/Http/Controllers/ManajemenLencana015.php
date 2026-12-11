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

    // GET /admin/lencana: tabel lencana dalam dua tab menurut statusnya. "Tayang" berisi lencana
    // yang terlihat di galeri pengguna; "Draf" berisi yang disembunyikan admin. Lencana bermusim
    // yang musimnya sudah lewat tetap di tab-nya, ditandai pelat "Musim selesai".
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Badge015::class);

        $lencana = Badge015::query()
            ->orderBy('type')
            ->orderBy('required_value')
            ->get();

        [$tayang, $draf] = $lencana->partition(fn (Badge015 $l) => $l->is_active);

        return view('gamifikasi.manajemen-lencana-015.index', [
            'tayang' => $tayang->values(),
            'draf' => $draf->values(),
            'pengguna' => $this->pemeriksa->ringkasanPengguna($lencana),
            'jenis' => Badge015::JENIS,
            'tabTerbuka' => $request->query('tab') === 'draf' ? 'draf' : 'tayang',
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

        $lencana = Badge015::create($request->dataLencana() + [
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('lencana.index', $this->tabUntuk($lencana))->with('sukses', 'Lencana ditambahkan.');
    }

    public function update(SimpanManajemenLencana015 $request, Badge015 $lencana): RedirectResponse
    {
        Gate::authorize('update', $lencana);

        // Lencana yang musimnya sudah selesai dibekukan supaya hasil akhirnya tidak berubah.
        // Admin harus memperpanjang musimnya dulu (tanggal selesai hari ini atau sesudahnya).
        if ($lencana->statusMusim() === 'selesai') {
            $selesaiBaru = $request->validated('ends_at');

            if ($selesaiBaru === null || $selesaiBaru < Badge015::hariIni()->toDateString()) {
                return redirect()->route('lencana.index', $this->tabUntuk($lencana))
                    ->with('galat', 'Musim lencana ini sudah selesai. Perpanjang tanggal selesainya dulu.');
            }
        }

        $data = $request->dataLencana();

        // Tahap yang sudah dicapai seseorang tercatat dengan nomornya di badge_milestones. Kalau
        // angka atau jumlah tahapnya diubah, nomor itu menunjuk ke ambang yang lain, jadi tahapnya
        // dikunci. Warna logamnya masih boleh diganti karena tidak mengubah hitungan.
        $ambangBaru = array_column($data['tiers'], 'ambang');
        $tahapBerubah = $ambangBaru !== $lencana->ambangTahap();
        // Jenis syarat juga dikunci: tahap yang tercatat dihitung dari jenis lama, jadi mengganti
        // jenisnya membuat tahap itu tidak lagi cocok dengan capaian pengguna.
        $jenisBerubah = isset($data['type']) && $data['type'] !== $lencana->type;
        $sudahAdaKemajuan = ($tahapBerubah || $jenisBerubah) && $this->pemeriksa->sudahAdaKemajuan($lencana);

        if ($jenisBerubah && $sudahAdaKemajuan) {
            return redirect()->route('lencana.index', $this->tabUntuk($lencana))
                ->withInput()
                ->withErrors(['type' => 'Lencana ini sudah dicapai pengguna, jadi jenis syaratnya dikunci.'])
                ->with('galat', 'Lencana ini sudah dicapai pengguna, jadi jenis syaratnya tidak bisa diganti.');
        }

        if ($tahapBerubah && $sudahAdaKemajuan) {
            return redirect()->route('lencana.index', $this->tabUntuk($lencana))
                ->withInput()
                ->withErrors(['tiers' => 'Tahap lencana ini sudah dicapai pengguna, jadi angka dan jumlah tahapnya dikunci. Warna logamnya masih bisa diganti.'])
                ->with('galat', 'Tahap lencana ini sudah dicapai pengguna, jadi angka dan jumlah tahapnya tidak bisa diubah.');
        }

        // Selama belum ada yang mencapai satu tahap pun, syarat boleh diturunkan maupun dinaikkan.
        $lencana->update($data);

        return redirect()->route('lencana.index', $this->tabUntuk($lencana))->with('sukses', 'Syarat lencana diperbarui.');
    }

    // PATCH /admin/lencana/{lencana}/musim: memperpanjang musim lencana bermusim lewat tombol
    // "Perpanjang musim" (muncul pada lencana berpelat "Musim selesai" di tab Tayang atau Draf).
    // Hanya tanggal selesai yang berubah; syarat dan peraihnya tetap, dan lencananya tetap di
    // tab yang sama.
    public function perpanjang(Request $request, Badge015 $lencana): RedirectResponse
    {
        Gate::authorize('update', $lencana);

        if (! $lencana->bermusim()) {
            return redirect()->route('lencana.index', $this->tabUntuk($lencana))->with('galat', 'Lencana ini permanen, tidak punya musim.');
        }

        // Batas bawah tanggal selesai: hari ini, atau tanggal mulai musim kalau musimnya belum
        // mulai, supaya tanggal selesai tidak pernah jatuh sebelum tanggal mulai.
        $hariIni = Badge015::hariIni()->startOfDay();
        $mulai = $lencana->starts_at->copy()->startOfDay();
        $belumMulai = $mulai->gt($hariIni);
        $batas = $belumMulai ? $mulai : $hariIni;

        $data = $request->validate([
            'ends_at' => ['required', 'date', 'after_or_equal:'.$batas->toDateString()],
        ], [
            'ends_at.required' => 'Tanggal selesai musim wajib diisi.',
            'ends_at.date' => 'Tanggal selesai musim belum benar.',
            'ends_at.after_or_equal' => $belumMulai
                ? 'Tanggal selesai baru tidak boleh sebelum tanggal mulai musim ('.$mulai->translatedFormat('j M Y').').'
                : 'Tanggal selesai baru harus hari ini atau sesudahnya.',
        ]);

        $lencana->update(['ends_at' => $data['ends_at']]);

        return redirect()->route('lencana.index', $this->tabUntuk($lencana))->with('sukses', 'Musim lencana diperpanjang.');
    }

    // PATCH /admin/lencana/{lencana}/status: Tayang <-> Draf, tanpa menghapus. Lencana draf hilang
    // dari galeri publik tetapi tetap terlihat pada pengguna yang sudah meraihnya.
    public function status(Badge015 $lencana): RedirectResponse
    {
        Gate::authorize('update', $lencana);

        $lencana->update(['is_active' => ! $lencana->is_active]);

        // Kembali ke tab asal lencana (sebelum statusnya dibalik), bukan ke tab barunya.
        return redirect()->route('lencana.index', $lencana->is_active ? ['tab' => 'draf'] : [])
            ->with('sukses', $lencana->is_active ? 'Lencana ditayangkan.' : 'Lencana dijadikan draf.');
    }

    // Parameter tab tempat lencana ini tampil: tanpa parameter untuk Tayang, ?tab=draf untuk Draf.
    private function tabUntuk(Badge015 $lencana): array
    {
        return $lencana->is_active ? [] : ['tab' => 'draf'];
    }

    public function destroy(Badge015 $lencana): RedirectResponse
    {
        Gate::authorize('delete', $lencana);

        // Lencana yang pernah diraih tidak boleh hilang dari galeri orang yang sudah meraihnya.
        // Tahap yang sudah dicapai juga dihitung: poin tahapnya tercatat di point_logs, dan
        // menghapus lencananya akan meninggalkan catatan poin tanpa lencana asal.
        $peraih = $this->pemeriksa->jumlahPeraih($lencana);

        if ($peraih > 0) {
            return redirect()->route('lencana.index', $this->tabUntuk($lencana))
                ->with('galat', "Lencana ini sudah diraih {$peraih} pengguna. Jadikan draf saja.");
        }

        if ($this->pemeriksa->sudahAdaKemajuan($lencana)) {
            return redirect()->route('lencana.index', $this->tabUntuk($lencana))
                ->with('galat', 'Sudah ada pengguna yang mencapai tahap lencana ini. Jadikan draf saja.');
        }

        $tab = $this->tabUntuk($lencana);
        $lencana->delete();

        return redirect()->route('lencana.index', $tab)->with('sukses', 'Lencana dihapus.');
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
