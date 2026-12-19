<?php

namespace App\Models\Concerns;

use App\Models\EmissionFactor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait RelasiAktivitasEmisi221
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function emissionFactor(): BelongsTo
    {
        return $this->belongsTo(EmissionFactor::class, 'emission_factor_id');
    }

    public function scopeMilikPengguna(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
