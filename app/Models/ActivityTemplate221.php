<?php

namespace App\Models;

use App\Models\Concerns\RelasiAktivitasEmisi221;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityTemplate221 extends Model
{
    use HasFactory;
    use RelasiAktivitasEmisi221;

    /**
     * Nama tabel MySQL untuk template aktivitas berulang.
     */
    protected $table = 'activity_templates';

    protected $casts = [
        'amount' => 'decimal:4',
        'estimated_emission' => 'decimal:4',
    ];

    protected $fillable = [
        'user_id',
        'emission_factor_id',
        'name',
        'amount',
        'estimated_emission',
    ];

    public function perluSegarkanEmisi(float $emisiBaru): bool
    {
        return abs((float) $this->estimated_emission - $emisiBaru) > 0.0001;
    }

    public function jadikanPayloadAktivitas(int $userId, float $emisi, string $tanggal): array
    {
        return [
            'user_id' => $userId,
            'emission_factor_id' => $this->emission_factor_id,
            'amount' => $this->amount,
            'emission' => $emisi,
            'activity_date' => $tanggal,
            'note' => "Dicatat dari template: {$this->name}",
        ];
    }
}
