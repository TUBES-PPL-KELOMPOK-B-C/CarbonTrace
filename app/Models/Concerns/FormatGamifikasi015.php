<?php

namespace App\Models\Concerns;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

// Pembantu tanggal dan angka bersama modul Gamifikasi (PBI 13-15).
class FormatGamifikasi015
{
    public const ZONA = 'Asia/Jakarta';

    public const BULAN = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public static function hariIni(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(self::ZONA)->toDateString());
    }

    // Kolom tanggal dibaca ulang sebagai tanggal polos, supaya selisih hari tidak tergeser zona.
    public static function tanggalPolos(CarbonInterface $tanggal): CarbonImmutable
    {
        return CarbonImmutable::parse($tanggal->toDateString());
    }

    // "1.000", "2,5": angka tanpa satuan, desimal bulat tanpa nol di belakang koma.
    public static function angka(float|string $angka, int $desimal = 2): string
    {
        $nilai = (float) $angka;

        if ($nilai == (int) $nilai) {
            return number_format($nilai, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($nilai, $desimal, ',', '.'), '0'), ',');
    }

    // "12 Des 2026, 09.15" atau "11 Des, 00.30" menurut WIB.
    public static function waktuWib(CarbonInterface $waktu, bool $denganTahun = true): string
    {
        $wib = CarbonImmutable::instance($waktu)->timezone(self::ZONA);
        $tahun = $denganTahun ? ' '.$wib->year : '';

        return $wib->day.' '.self::BULAN[$wib->month].$tahun.', '.$wib->format('H.i');
    }

    // "1-14 Des 2026" kalau sebulan sama, "28 Nov - 12 Des 2026" kalau menyeberang bulan.
    public static function periode(CarbonInterface $mulai, CarbonInterface $akhir): string
    {
        $bulanAkhir = self::BULAN[$akhir->month];

        if ($mulai->year === $akhir->year && $mulai->month === $akhir->month) {
            return $mulai->day.'-'.$akhir->day.' '.$bulanAkhir.' '.$akhir->year;
        }

        $tahunMulai = $mulai->year === $akhir->year ? '' : ' '.$mulai->year;
        $awal = $mulai->day.' '.self::BULAN[$mulai->month].$tahunMulai;

        return $awal.' - '.$akhir->day.' '.$bulanAkhir.' '.$akhir->year;
    }
}
