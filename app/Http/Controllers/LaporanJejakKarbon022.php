<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanLaporanJejakKarbon022;
use App\Jobs\SusunPdfLaporan022;
use App\Models\SavedReport022;
use App\Services\PdfLaporan022;
use App\Services\RingkasanLaporan022;
use App\Services\RingkasanTarget022;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\View\View;

// PBI-12 Laporan Jejak Karbon (KF-13).
// Unduh PDF: rentang sampai PdfLaporan022::BATAS_HARI_LANGSUNG hari disusun langsung; yang lebih panjang
// disusun di antrean (SusunPdfLaporan022), kemajuannya dipantau halaman lewat API status.
class LaporanJejakKarbon022 extends Controller
{
    private const VIEW = 'target-pengingat-dan-laporan.laporan-jejak-karbon-022.';

    public function __construct(
        private readonly RingkasanLaporan022 $ringkasan,
        private readonly PdfLaporan022 $pdf,
    ) {}

    public function index(Request $request): View
    {
        return view(self::VIEW.'index', [
            'laporan' => SavedReport022::where('user_id', $request->user()->id)->latest('id')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view(self::VIEW.'susun', $this->bahanFormulir($request));
    }

    public function store(SimpanLaporanJejakKarbon022 $request): RedirectResponse
    {
        $laporan = SavedReport022::create($request->kolom() + ['user_id' => $request->user()->id]);

        return redirect()->route('laporan.show', $laporan)->with('sukses', 'Laporan tersimpan.');
    }

    public function show(Request $request, SavedReport022 $laporan): View
    {
        Gate::authorize('view', $laporan);

        return view(self::VIEW.'show', $this->bahanFormulir($request) + [
            'laporan' => $laporan,
            'angka' => $this->ringkasan->untuk($laporan->user_id, $laporan->period_start, $laporan->period_end, $laporan->kategoriIds()),
            'lewatAntrean' => $this->pdf->perluAntrean($laporan),
        ]);
    }

    // GET /laporan/{laporan}/unduh
    // - ?token=...: berkas hasil antrean (dari tombol unduh atau tautan di lonceng);
    // - rentang pendek: PDF disusun langsung dan diunduh;
    // - rentang panjang tanpa JavaScript: masuk antrean, pengguna dikabari lewat lonceng.
    public function unduh(Request $request, SavedReport022 $laporan): Response
    {
        Gate::authorize('view', $laporan);

        if ($token = $request->query('token')) {
            return $this->unduhHasilAntrean($request, $laporan, (string) $token);
        }

        if ($this->pdf->perluAntrean($laporan)) {
            $this->antrekan($request, $laporan);

            return redirect()->route('laporan.show', $laporan)
                ->with('info', 'Laporan sedang disusun. Kami kabari lewat notifikasi setelah PDF siap diunduh.');
        }

        return response($this->pdf->susun($laporan), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->pdf->namaBerkas($laporan).'"',
        ]);
    }

    private function unduhHasilAntrean(Request $request, SavedReport022 $laporan, string $token): Response
    {
        $status = $this->statusMilik($request, $laporan, $token);
        if (($status['status'] ?? null) !== 'selesai' || ! Storage::disk('local')->exists(SusunPdfLaporan022::berkas($token))) {
            return redirect()->route('laporan.show', $laporan)->with('galat', 'Berkas PDF sudah kedaluwarsa. Silakan unduh ulang.');
        }

        return Storage::disk('local')->download(SusunPdfLaporan022::berkas($token), $this->pdf->namaBerkas($laporan));
    }

    // POST /api/laporan/{laporan}/pdf: dipanggil tombol "Unduh PDF".
    public function mulaiPdf(Request $request, SavedReport022 $laporan): JsonResponse
    {
        Gate::authorize('view', $laporan);

        if (! $this->pdf->perluAntrean($laporan)) {
            return response()->json(['status' => 'selesai', 'persen' => 100, 'url' => route('laporan.unduh', $laporan)]);
        }

        $token = $this->antrekan($request, $laporan);

        return response()->json($this->jawabanStatus($laporan, $token, Cache::get(SusunPdfLaporan022::kunci($token))), 202);
    }

    // GET /api/laporan/{laporan}/pdf/{token}: kemajuan penyusunan di antrean.
    public function statusPdf(Request $request, SavedReport022 $laporan, string $token): JsonResponse
    {
        Gate::authorize('view', $laporan);

        return response()->json($this->jawabanStatus($laporan, $token, $this->statusMilik($request, $laporan, $token)));
    }

    private function antrekan(Request $request, SavedReport022 $laporan): string
    {
        $token = (string) Str::uuid();
        SusunPdfLaporan022::catat($token, [
            'status' => 'menunggu', 'persen' => 5, 'laporan_id' => $laporan->id, 'user_id' => $request->user()->id,
        ]);
        SusunPdfLaporan022::dispatch($laporan->id, $token);

        return $token;
    }

    // Status hanya bisa dibaca pemilik laporan yang memulai penyusunannya.
    private function statusMilik(Request $request, SavedReport022 $laporan, string $token): array
    {
        $status = Str::isUuid($token) ? Cache::get(SusunPdfLaporan022::kunci($token)) : null;
        abort_unless($status && ($status['laporan_id'] ?? null) === $laporan->id && ($status['user_id'] ?? null) === $request->user()->id, 404);

        return $status;
    }

    private function jawabanStatus(SavedReport022 $laporan, string $token, ?array $status): array
    {
        $status ??= ['status' => 'menunggu', 'persen' => 5];

        return array_filter([
            'status' => $status['status'],
            'persen' => (int) ($status['persen'] ?? 0),
            'pesan' => $status['pesan'] ?? null,
            'status_url' => route('laporan.pdf.status', ['laporan' => $laporan, 'token' => $token]),
            'url' => $status['status'] === 'selesai' ? route('laporan.unduh', ['laporan' => $laporan, 'token' => $token]) : null,
        ], fn ($nilai) => $nilai !== null);
    }

    public function update(SimpanLaporanJejakKarbon022 $request, SavedReport022 $laporan): RedirectResponse
    {
        Gate::authorize('update', $laporan);
        $laporan->update($request->kolom());

        return redirect()->route('laporan.show', $laporan)->with('sukses', 'Laporan diperbarui.');
    }

    public function destroy(SavedReport022 $laporan): RedirectResponse
    {
        Gate::authorize('delete', $laporan);
        $laporan->delete();

        return redirect()->route('laporan.index')->with('sukses', 'Laporan dihapus.');
    }

    // POST /api/laporan/pratinjau: angka ringkas tanpa menyimpan baris saved_reports.
    public function pratinjau(SimpanLaporanJejakKarbon022 $request): JsonResponse
    {
        return response()->json($this->ringkasan->untuk(
            $request->user()->id,
            $request->validated('period_start'),
            $request->validated('period_end'),
            $request->kategoriIds(),
        ));
    }

    // Kategori dan pintasan rentang tanggal; seluruh pintasan berakhir paling lambat hari ini.
    private function bahanFormulir(Request $request): array
    {
        $hariIni = RingkasanTarget022::hariIni();
        $sampai = $hariIni->toDateString();
        $pintasan = [
            '7 hari' => [$hariIni->copy()->subDays(6)->toDateString(), $sampai],
            '30 hari' => [$hariIni->copy()->subDays(29)->toDateString(), $sampai],
            'Bulan ini' => [$hariIni->copy()->startOfMonth()->toDateString(), $sampai],
        ];

        if ($target = app(RingkasanTarget022::class)->berjalan($request->user())) {
            $pintasan['Periode target'] = [$target->period_start, min($target->period_end, $sampai)];
        }

        return ['kategori' => RingkasanLaporan022::kategori(), 'pintasan' => $pintasan, 'hariIni' => $sampai];
    }
}
