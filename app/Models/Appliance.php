<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmissionFactor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appliance extends Model
{
    use BelongsToEmissionFactor;
    use HasFactory;

    protected $table = 'appliances';

    protected $fillable = [
        'emission_factor_id',
        'name',
        'wattage',
    ];

    protected $casts = [
        'wattage' => 'decimal:2',
    ];
}
