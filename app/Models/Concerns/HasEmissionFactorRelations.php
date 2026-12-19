<?php

namespace App\Models\Concerns;

use App\Models\Appliance;
use App\Models\PortionUnit;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasEmissionFactorRelations
{
    public function appliances(): HasMany
    {
        return $this->hasMany(Appliance::class, 'emission_factor_id');
    }

    public function portionUnits(): HasMany
    {
        return $this->hasMany(PortionUnit::class, 'emission_factor_id');
    }
}
