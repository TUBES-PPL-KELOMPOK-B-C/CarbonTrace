<?php

namespace App\Models\Concerns;

use App\Models\Badge015;

// PBI-13: metode tampilan/pemformatan lencana yang dipisah dari Badge015 agar kelas model ringkas.
trait TampilanLencana015
{
    // Kelas CSS medali rakitan: "ct-medali--walet ct-medali--emas".
    public function kelasMedali(?int $tahap = null): string
    {
        $bentuk = array_key_exists((string) $this->shape, Badge015::BENTUK)
            ? $this->shape
            : Badge015::bentukUntukJenis($this->type);

        return "ct-medali--{$bentuk} ct-medali--".$this->logamTahap($tahap);
    }

    // Logam untuk satu tahap (1-based). null = tahap terakhir, 0 = tahap pertama.
    public function logamTahap(?int $tahap = null): string
    {
        $tahapan = $this->tahapan();

        if ($tahapan === []) {
            return array_key_exists((string) $this->metal, Badge015::LOGAM) ? $this->metal : 'zamrud';
        }

        $indeks = $tahap === null ? count($tahapan) - 1 : max(0, min($tahap, count($tahapan)) - 1);

        return $tahapan[$indeks]['logam'];
    }

    // "Bingkai Daun" untuk pelat tabel admin dan galeri.
    public function bingkaiTerbaca(): ?string
    {
        return $this->memberiBingkai() ? 'Bingkai '.Badge015::BINGKAI[$this->frame_style] : null;
    }

    public function statusMusimTerbaca(): string
    {
        return Badge015::MUSIM[$this->statusMusim()];
    }

    // Warna pelat sama artinya dengan pelat tantangan: hijau = berjalan, kuning = belum mulai,
    // kelabu = permanen atau sudah lewat.
    public function varianPelatMusim(): string
    {
        return match ($this->statusMusim()) {
            'berjalan' => 'aman',
            'akan-datang' => 'hampir',
            default => 'netral',
        };
    }

    // "1 Des–31 Des 2026", "28 Des 2026–3 Jan 2027", atau "Permanen".
    public function musimTerbaca(): string
    {
        if (! $this->bermusim()) {
            return 'Permanen';
        }

        $mulai = $this->tanggal('starts_at');
        $selesai = $this->tanggal('ends_at');
        $formatMulai = $mulai->year === $selesai->year ? 'j M' : 'j M Y';

        return $mulai->locale('id')->translatedFormat($formatMulai).'–'
            .$selesai->locale('id')->translatedFormat('j M Y');
    }

    // "Berakhir 31 Des, 12 hari lagi" pada kartu galeri lencana musim yang sedang berjalan.
    public function sisaMusimTerbaca(): ?string
    {
        if ($this->statusMusim() !== 'berjalan') {
            return null;
        }

        $selesai = $this->tanggal('ends_at');
        $sisa = (int) Badge015::hariIni()->diffInDays($selesai);
        $tanggal = $selesai->locale('id')->translatedFormat('j M');

        return match ($sisa) {
            0 => "Berakhir hari ini, {$tanggal}",
            1 => "Berakhir besok, {$tanggal}",
            default => "Berakhir {$tanggal}, {$sisa} hari lagi",
        };
    }

    // "1000 poin", "7 hari berturut-turut". Desimal bulat ditulis tanpa angka nol di belakang koma.
    public function syaratTerbaca(): string
    {
        return $this->angkaTerbaca($this->required_value).' '.(Badge015::JENIS[$this->type] ?? $this->type);
    }

    // "840 dari 1000 poin" pada batang kemajuan lencana yang masih terkunci.
    public function kemajuanTerbaca(float $capaian): string
    {
        return $this->angkaTerbaca($capaian).' dari '.$this->syaratTerbaca();
    }

    // "7, 13, 19, lalu 25 aktivitas" untuk kartu admin dan pratinjau formulir.
    public function tahapTerbaca(): string
    {
        $angka = array_map(fn (float $nilai) => $this->angkaTerbaca($nilai), $this->ambangTahap());
        $akhir = array_pop($angka);
        $satuan = Badge015::SATUAN_SINGKAT[$this->type] ?? $this->type;

        return ($angka ? implode(', ', $angka).', lalu ' : '').$akhir.' '.$satuan;
    }

    // "13 aktivitas", "2,5 kg CO2e": angka tahap beserta satuan pendeknya.
    public function angkaDenganSatuan(float $angka): string
    {
        return $this->angkaTerbaca($angka).' '.(Badge015::SATUAN_SINGKAT[$this->type] ?? $this->type);
    }

    // Nama tahap seperti gelar: "Pencatat Rajin I" sampai "Pencatat Rajin V".
    public function namaTahap(int $tahap): string
    {
        if (count($this->ambangTahap()) <= 1) {
            return $this->name;
        }

        return $this->name.' '.(Badge015::ROMAWI[$tahap] ?? (string) $tahap);
    }

    // Kalimat ajakan di bawah batang tahap: "Tinggal 6 aktivitas lagi ke Pencatat Rajin III".
    public function ajakanTahap(float $sisa, int $tahapBerikut, int $jumlahTahap): string
    {
        $jarak = 'Tinggal '.$this->angkaDenganSatuan(max(0.0, $sisa)).' lagi';

        return $tahapBerikut >= $jumlahTahap
            ? $jarak.' untuk meraih '.$this->namaTahap($tahapBerikut)
            : $jarak.' ke '.$this->namaTahap($tahapBerikut);
    }

    // "1.000", "2,5": angka tanpa satuan, desimal bulat tanpa nol di belakang koma.
    public function angkaTerbaca(float|string $angka): string
    {
        return FormatGamifikasi015::angka($angka);
    }
}
