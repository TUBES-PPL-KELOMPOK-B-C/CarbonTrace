<?php

namespace App\Models;

use App\Models\Concerns\RelasiAktivitasEmisi221;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activitie221 extends Model
{
    use HasFactory;
    use RelasiAktivitasEmisi221;

    /**
     * Nama tabel MySQL yang dipakai bersama modul lain.
     */
    protected $table = 'activities';

    protected $casts = [
        'amount' => 'decimal:4',
        'emission' => 'decimal:4',
        'activity_date' => 'date',
    ];

    protected $fillable = [
        'user_id',
        'emission_factor_id',
        'amount',
        'emission',
        'activity_date',
        'note',
    ];

    public function perluHitungUlang(int $faktorId, float $jumlah): bool
    {
        return (int) $this->emission_factor_id !== $faktorId
            || abs((float) $this->amount - $jumlah) > 0.00001;
    }
}
