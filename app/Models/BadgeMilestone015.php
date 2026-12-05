<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// PBI-13 Manajemen Lencana - Modul Gamifikasi (Man-015): satu tahap lencana yang sudah dicapai
// seorang pengguna. Barisnya ditulis hanya oleh PemeriksaSyaratLencana015.
class BadgeMilestone015 extends Model
{
    // Nama model berakhiran NIM, jadi tabelnya harus disebut sendiri.
    protected $table = 'badge_milestones';

    // Satu lencana dipecah menjadi paling banyak empat tahap: 25%, 50%, 75%, dan 100% syarat.
    public const JUMLAH_TAHAP = 4;

    // Poin untuk tiap tahap yang tercapai. Lencana jenis "poin" tidak memberi poin tahap, karena
    // poin tahapnya akan ikut mengisi lencana itu sendiri.
    public const POIN_TAHAP = 5;

    protected $fillable = [
        'user_id',
        'badge_id',
        'tahap',
        'points',
        'reached_at',
        'celebrated_at',
    ];

    protected function casts(): array
    {
        return [
            'tahap' => 'integer',
            'points' => 'integer',
            'reached_at' => 'datetime',
            'celebrated_at' => 'datetime',
        ];
    }

    public function lencana(): BelongsTo
    {
        return $this->belongsTo(Badge015::class, 'badge_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User314::class, 'user_id');
    }

    public function scopeBelumDirayakan(Builder $kueri): Builder
    {
        return $kueri->whereNull('celebrated_at');
    }
}
