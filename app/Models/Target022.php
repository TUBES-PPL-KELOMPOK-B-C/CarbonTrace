<?php

namespace App\Models;

use App\Models\Concerns\MilikPengguna022;
use App\Policies\ManajemenTargetEmisiBulananPolicy022;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;

// PBI-10: batas emisi satu pengguna untuk satu periode. Tanggal disimpan sebagai teks Y-m-d
// (sesuai skema README), sehingga perbandingan antartanggal cukup memakai perbandingan teks.
#[UsePolicy(ManajemenTargetEmisiBulananPolicy022::class)]
class Target022 extends Model
{
    use MilikPengguna022;

    protected $table = 'targets';

    protected $fillable = ['user_id', 'period_start', 'period_end', 'emission_limit'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'emission_limit' => 'decimal:4',
        ];
    }

    public function mencakupTanggal(string $tanggal): bool
    {
        return $tanggal >= $this->period_start && $tanggal <= $this->period_end;
    }

    public function akanDatangPada(string $hariIni): bool
    {
        return $this->period_start > $hariIni;
    }

    public function sudahBerakhirPada(string $hariIni): bool
    {
        return $this->period_end < $hariIni;
    }
}
