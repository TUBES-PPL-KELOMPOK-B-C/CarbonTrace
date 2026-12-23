<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmissionFactor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortionUnit extends Model
{
    use BelongsToEmissionFactor;
    use HasFactory;

    protected $table = 'portion_units';

    protected $fillable = [
        'emission_factor_id',
        'name',
        'gram_per_portion',
    ];

    protected $casts = [
        'gram_per_portion' => 'decimal:2',
    ];
}
