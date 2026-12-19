<?php

namespace App\Models\Concerns;

use App\Models\Challenge015;

// PBI-14: metode tampilan/pemformatan tantangan yang dipisah dari Challenge015 agar kelas model ringkas.
trait TampilanTantangan015
{
    // "12 Des 2026, 09.15" menurut WIB.
    public function dihapusTerbaca(): string
    {
        return FormatGamifikasi015::waktuWib($this->deleted_at, true);
    }

    public function statusTerbaca(): string
    {
        return $this->ditutup() ? 'Dibatalkan' : Challenge015::STATUS[$this->status()];
    }

    // Pelat status memakai warna yang sama artinya dengan modul lain.
    public function varianPelat(): string
    {
        return match ($this->status()) {
            'berjalan' => 'aman',
            'akan-datang' => 'hampir',
            default => 'netral',
        };
    }

    // Teks pendamping garis waktu, wajib ada demi pembaca layar.
    public function garisWaktuTerbaca(): string
    {
        if ($this->ditutup()) {
            return 'Dibatalkan admin';
        }

        return match ($this->status()) {
            'akan-datang' => $this->mulaiTerbaca(),
            'berakhir' => 'Selesai, '.$this->totalHari().' hari',
            default => 'Hari ke-'.$this->hariKe().' dari '.$this->totalHari(),
        };
    }

    // "Mulai besok" atau "Mulai dalam 8 hari".
    public function mulaiTerbaca(): string
    {
        $hari = $this->sisaHariMulai();

        return $hari <= 1 ? 'Mulai besok' : 'Mulai dalam '.$hari.' hari';
    }

    // Nama kategori untuk kartu dan tabel.
    public function kategoriTerbaca(bool $untukAdmin = false): string
    {
        if ($this->kategori) {
            return $this->kategori->name;
        }

        return $untukAdmin ? 'Kategori dihapus' : 'Semua kategori';
    }

    // "1-14 Des 2026" kalau sebulan sama, "28 Nov - 12 Des 2026" kalau menyeberang bulan.
    public function periodeTerbaca(): string
    {
        return FormatGamifikasi015::periode($this->start_date, $this->end_date);
    }

    public function targetTerbaca(): string
    {
        return FormatGamifikasi015::angka($this->reduction_target).'%';
    }
}
