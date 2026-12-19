<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKeikutsertaanTantangan015;
use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Models\PointLog015;
use App\Services\PenghitungKemajuanTantangan015;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// PBI-15 Keikutsertaan Tantangan (KF-16) - Modul Gamifikasi (Man-015).
class KeikutsertaanTantangan015 extends Controller
{
    public function __construct(private readonly PenghitungKemajuanTantangan015 $penghitung) {}

    // GET /tantangan: tantangan yang masih bisa diikuti — berjalan dan akan datang. Yang sudah
    // berakhir tidak ditampilkan di sini, karena mendaftar ke sana memang ditolak.
    public function daftar(Request $request): View
    {
        Gate::authorize('viewAny', ChallengeUser015::class);

        $pengguna = $request->user();

        $tantangan = Challenge015::query()
            ->with('kategori')
            ->withCount(['peserta as jumlah_peserta' => fn ($q) => $q->where('challenge_user.status', '!=', 'mundur')])
            ->terbuka()
            ->orderBy('start_date')
            ->get();

        // Satu kueri untuk seluruh keikutsertaan pengguna, lalu dipetakan per tantangan: tombol
        // "Ikuti" harus tahu mana yang sudah diikuti tanpa satu kueri per kartu.
        $keikutsertaan = ChallengeUser015::query()
            ->where('user_id', $pengguna->id)
            ->get()
            ->keyBy('challenge_id');

        return view('gamifikasi.keikutsertaan-tantangan-015.daftar', [
            'daftar' => $tantangan,
            'keikutsertaan' => $keikutsertaan,
        ]);
    }

    // GET /tantangan-saya: tantangan yang sedang atau pernah diikuti, dipisah menjadi tiga bagian:
    // Berjalan, Akan Datang, dan Riwayat. Satu daftar campur membuat tantangan yang sudah lewat
    // bersaing tempat dengan yang masih bisa diperjuangkan.
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ChallengeUser015::class);

        $pengguna = $request->user();
        $keikutsertaan = ChallengeUser015::query()
            ->with(['tantangan.kategori'])
            ->where('user_id', $pengguna->id)
            ->masihIkut()
            ->get();

        return view('gamifikasi.keikutsertaan-tantangan-015.index', [
            'daftar' => $keikutsertaan,
            'poinDiperoleh' => $this->poinDiperoleh($pengguna->id, $keikutsertaan),
            'baruDiikuti' => session('baru_diikuti'),
        ] + $this->urutkanBagian($keikutsertaan));
    }

    private function urutkanBagian(Collection $keikutsertaan): array
    {
        $bagian = $keikutsertaan->groupBy(fn (ChallengeUser015 $baris) => $baris->tantangan->status());

        return [
            'berjalan' => ($bagian['berjalan'] ?? collect())
                ->sortBy(fn (ChallengeUser015 $baris) => $baris->akhirTantanganTimestamp())->values(),
            'akanDatang' => ($bagian['akan-datang'] ?? collect())
                ->sortBy(fn (ChallengeUser015 $baris) => $baris->mulaiTantanganTimestamp())->values(),
            'riwayat' => ($bagian['berakhir'] ?? collect())
                ->sortByDesc(fn (ChallengeUser015 $baris) => $baris->akhirTantanganTimestamp())->values(),
        ];
    }

    private function poinDiperoleh(int $penggunaId, Collection $keikutsertaan): Collection
    {
        $alasan = $keikutsertaan->mapWithKeys(fn (ChallengeUser015 $baris) => [
            PointLog015::alasanHadiah((int) $baris->challenge_id) => (int) $baris->challenge_id,
        ]);

        return PointLog015::query()
            ->where('user_id', $penggunaId)
            ->whereIn('reason', $alasan->keys())
            ->get(['reason', 'points'])
            ->groupBy(fn (PointLog015 $log) => $alasan[$log->reason])
            ->map(fn ($log) => (int) $log->sum('points'));
    }

    // POST /tantangan/{tantangan}/ikuti: mendaftar, sekaligus mengunci garis dasar emisi lewat
    // joined_at. Aturan "sudah berakhir" dan "sudah ikut" ditegakkan di Form Request.
    public function store(SimpanKeikutsertaanTantangan015 $request, Challenge015 $tantangan): RedirectResponse
    {
        Gate::authorize('create', ChallengeUser015::class);

        $keikutsertaan = $this->simpanPendaftaran($tantangan, (int) $request->user()->id);

        // Hitung sekali di sini supaya kartunya tidak tampil 0% sampai penjadwal berjalan malam.
        $this->penghitung->perbarui($keikutsertaan);

        return redirect()->route('ikut.index')
            ->with('baru_diikuti', (int) $tantangan->id)
            ->with('sukses', 'Kamu mengikuti '.$tantangan->title.'. Catat aktivitasmu tiap hari supaya kemajuannya terbaca.');
    }

    private function simpanPendaftaran(Challenge015 $tantangan, int $penggunaId): ChallengeUser015
    {
        $nilai = [
            'status' => 'berjalan',
            'progress' => 0,
            'baseline_emission' => null,
            'baseline_is_fallback' => null,
            'current_avg' => null,
            'calculated_at' => null,
            'joined_at' => CarbonImmutable::now(),
        ];

        $lama = ChallengeUser015::query()
            ->where('challenge_id', $tantangan->id)
            ->where('user_id', $penggunaId)
            ->first();

        if ($lama) {
            $lama->simpanKolom($nilai);
        } else {
            ChallengeUser015::query()->create(
                $nilai + ['challenge_id' => $tantangan->id, 'user_id' => $penggunaId]
            );
        }

        return ChallengeUser015::query()
            ->with(['tantangan', 'pengguna'])
            ->where('challenge_id', $tantangan->id)
            ->where('user_id', $penggunaId)
            ->firstOrFail();
    }

    // DELETE /tantangan/{tantangan}/mundur: barisnya tidak dihapus, statusnya menjadi "mundur".
    // Baris tetap ada karena poin yang sudah diperoleh tercatat di point_logs dan tidak ditarik;
    // menghapus jejak keikutsertaannya akan membuat poin itu tidak punya penjelasan.
    public function destroy(Request $request, Challenge015 $tantangan): RedirectResponse
    {
        $keikutsertaan = ChallengeUser015::query()
            ->where('challenge_id', $tantangan->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        Gate::authorize('delete', $keikutsertaan);

        $keikutsertaan->simpanKolom(['status' => 'mundur']);

        return redirect()->route('ikut.index')
            ->with('sukses', 'Kamu mundur dari '.$tantangan->title.'. Poin yang sudah diperoleh tetap menjadi milikmu.');
    }

    // GET /api/tantangan-saya/progres: angka untuk batang kemajuan pada kartu.
    //
    // Yang dikirim adalah angka yang sudah tersimpan, hasil hitungan penjadwal harian — bukan
    // hitungan ulang saat ini. Satu pemuatan halaman tidak boleh memicu perhitungan seluruh
    // peserta seluruh tantangan.
    public function progres(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ChallengeUser015::class);

        $hariIni = Challenge015::hariIni();

        $data = ChallengeUser015::query()
            ->with('tantangan')
            ->where('user_id', $request->user()->id)
            ->masihIkut()
            ->get()
            ->map(function (ChallengeUser015 $baris) use ($hariIni) {
                $tantangan = $baris->tantangan;

                return [
                    'tantangan_id' => (int) $tantangan->id,
                    'judul' => $tantangan->title,
                    'status' => $baris->status,
                    'progres' => (float) $baris->progress,
                    // Null berarti penjadwal belum menghitungnya, bukan nol emisi.
                    'garis_dasar' => $baris->baseline_emission === null ? null : (float) $baris->baseline_emission,
                    'garis_dasar_pengganti' => $baris->baseline_is_fallback,
                    'rata_sekarang' => $baris->current_avg === null ? null : (float) $baris->current_avg,
                    'sisa_hari' => max(0, (int) $hariIni->diffInDays(
                        CarbonImmutable::parse($tantangan->end_date->toDateString()), false
                    )),
                    'poin_hadiah' => (int) $tantangan->reward_points,
                ];
            })
            ->values();

        return response()->json(['data' => $data]);
    }
}
