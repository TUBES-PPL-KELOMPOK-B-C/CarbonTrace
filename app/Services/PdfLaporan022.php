<?php

namespace App\Services;

use App\Models\SavedReport022;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

// PBI-12: berkas PDF laporan. Angkanya dari RingkasanLaporan022 (sama dengan tampilan di layar),
// tidak disimpan, jadi koreksi catatan ikut tercermin. dompdf tidak menjalankan JavaScript, sehingga
// grafik digambar sebagai SVG di server lalu disisipkan sebagai gambar data URI.
class PdfLaporan022
{
    // Rentang lebih panjang dari ini disusun lewat antrean supaya permintaan web tidak kehabisan waktu.
    public const BATAS_HARI_LANGSUNG = 92;

    private const HIJAU = '#10B981';

    public function __construct(private readonly RingkasanLaporan022 $ringkasan) {}

    public function perluAntrean(SavedReport022 $laporan): bool
    {
        return $this->jumlahHari($laporan) > self::BATAS_HARI_LANGSUNG;
    }

    public function jumlahHari(SavedReport022 $laporan): int
    {
        return (int) Carbon::parse($laporan->period_start)->diffInDays(Carbon::parse($laporan->period_end)) + 1;
    }

    public function namaBerkas(SavedReport022 $laporan): string
    {
        return (Str::slug($laporan->title) ?: 'laporan').'.pdf';
    }

    // $kemajuan(int persen) dipanggil di setiap tahap, dipakai oleh penyusunan lewat antrean.
    public function susun(SavedReport022 $laporan, ?callable $kemajuan = null): string
    {
        $kemajuan ??= fn (int $persen) => null;

        $angka = $this->ringkasan->untuk($laporan->user_id, $laporan->period_start, $laporan->period_end, $laporan->kategoriIds());
        $kemajuan(40);

        $html = $this->html($laporan, $angka);
        $kemajuan(60);

        // Subset huruf: hanya karakter yang dipakai yang disematkan, berkas jauh lebih kecil.
        $pdf = Pdf::loadHTML($html)->setPaper('a4')->setOption('isFontSubsettingEnabled', true)->output();
        $kemajuan(90);

        return $pdf;
    }

    public function html(SavedReport022 $laporan, ?array $angka = null): string
    {
        $angka ??= $this->ringkasan->untuk($laporan->user_id, $laporan->period_start, $laporan->period_end, $laporan->kategoriIds());

        return view('target-pengingat-dan-laporan.laporan-jejak-karbon-022.pdf', [
            'laporan' => $laporan,
            'pemilik' => $laporan->user()->value('name'),
            'angka' => $angka,
            'grafikTren' => $this->dataUri($this->svgTren($angka['tren'])),
            'grafikKategori' => $angka['per_kategori'] ? $this->dataUri($this->svgKategori($angka['per_kategori'])) : null,
            'dicetak' => now('Asia/Jakarta'),
        ])->render();
    }

    // Garis tren harian dengan area di bawahnya dan garis bantu. Teks sumbu ditulis di HTML, bukan di
    // SVG, karena huruf di dalam SVG tidak selalu terbaca oleh dompdf.
    public function svgTren(array $tren, int $lebar = 680, int $tinggi = 180): string
    {
        $puncak = max(array_column($tren, 'emisi') ?: [0]) ?: 1;
        $n = count($tren);
        $titik = [];
        foreach ($tren as $i => $t) {
            $x = $n > 1 ? $i / ($n - 1) * $lebar : $lebar / 2;
            $y = $tinggi - 10 - $t['emisi'] / $puncak * ($tinggi - 20);
            $titik[] = round($x, 1).','.round($y, 1);
        }

        $bantu = '';
        foreach ([0.25, 0.5, 0.75] as $p) {
            $y = round(10 + ($tinggi - 20) * $p, 1);
            $bantu .= "<line x1=\"0\" y1=\"{$y}\" x2=\"{$lebar}\" y2=\"{$y}\" stroke=\"#E5E7EB\" stroke-width=\"1\"/>";
        }
        $dasar = $tinggi - 10;
        $area = '0,'.$dasar.' '.implode(' ', $titik).' '.$lebar.','.$dasar;
        $garis = implode(' ', $titik);

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$lebar}\" height=\"{$tinggi}\" viewBox=\"0 0 {$lebar} {$tinggi}\">"
            .$bantu
            ."<line x1=\"0\" y1=\"{$dasar}\" x2=\"{$lebar}\" y2=\"{$dasar}\" stroke=\"#9CA3AF\" stroke-width=\"1\"/>"
            ."<polygon points=\"{$area}\" fill=\"".self::HIJAU."\" fill-opacity=\"0.15\"/>"
            ."<polyline points=\"{$garis}\" fill=\"none\" stroke=\"".self::HIJAU."\" stroke-width=\"2\" stroke-linejoin=\"round\"/>"
            .'</svg>';
    }

    // Batang mendatar per kategori, panjangnya sebanding dengan porsi emisi.
    public function svgKategori(array $perKategori, int $lebar = 680): string
    {
        $tinggiBaris = 26;
        $tinggi = count($perKategori) * $tinggiBaris;
        $batang = '';
        foreach (array_values($perKategori) as $i => $k) {
            $y = $i * $tinggiBaris + 5;
            $panjang = max(2, round($k['persen'] / 100 * $lebar, 1));
            $batang .= "<rect x=\"0\" y=\"{$y}\" width=\"{$lebar}\" height=\"16\" rx=\"3\" fill=\"#F3F4F6\"/>"
                ."<rect x=\"0\" y=\"{$y}\" width=\"{$panjang}\" height=\"16\" rx=\"3\" fill=\"{$k['warna']}\"/>";
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$lebar}\" height=\"{$tinggi}\" viewBox=\"0 0 {$lebar} {$tinggi}\">{$batang}</svg>";
    }

    private function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
