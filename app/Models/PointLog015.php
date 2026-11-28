<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// PBI-15 Keikutsertaan Tantangan (KF-16) - Modul Gamifikasi (Man-015).
//
// `point_logs` adalah satu-satunya sumber angka papan peringkat PBI-20 (modul Akun), yang
// menjumlah kolom `points` dan menyaring `created_at`. Karena itu kolomnya tidak boleh berubah
// nama dan barisnya tidak pernah dihapus — poin yang sudah diberikan tidak ditarik kembali,
// termasuk saat peserta mengundurkan diri atau admin membatalkan tantangannya.
//
// Model `PointLog314` (Rosi) tetap ada sebagai jalur baca modul Akun; yang menulis poin hadiah
// tantangan adalah model ini.
class PointLog015 extends Model
{
    use HasFactory;

    protected $table = 'point_logs';

    // Tabelnya hanya punya created_at, tanpa updated_at: satu baris poin tidak pernah diubah.
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'points',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User314::class, 'user_id');
    }

    // Alasan poin hadiah ditulis dengan pola tetap "Hadiah tantangan #<id>", supaya penjadwal
    // bisa memastikan satu tantangan hanya membayar satu peserta satu kali tanpa kolom tambahan.
    public static function alasanHadiah(int $tantanganId): string
    {
        return 'Hadiah tantangan #'.$tantanganId;
    }

    public function scopeHadiahTantangan(Builder $kueri, int $tantanganId): Builder
    {
        return $kueri->where('reason', self::alasanHadiah($tantanganId));
    }
}
