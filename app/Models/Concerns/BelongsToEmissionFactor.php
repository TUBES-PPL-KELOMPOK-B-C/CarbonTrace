<?php

namespace App\Models\Concerns;

use App\Models\EmissionFactor;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToEmissionFactor
{
    public function emissionFactor(): BelongsTo
    {
        return $this->belongsTo(EmissionFactor::class, 'emission_factor_id');
    }
}
