<?php

namespace App\Models;

use App\Models\Concerns\HasEmissionFactorRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmissionFactor154 extends Model
{
    use HasEmissionFactorRelations;
    use HasFactory;

    protected $table = 'emission_factors';

    protected $fillable = [
        'category_id',
        'name',
        'factor_value',
        'unit',
        'source_url',
        'is_active',
    ];

    protected $casts = [
        'factor_value' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Categorie154::class, 'category_id');
    }

    public function formatNilaiIndonesia(): string
    {
        return number_format((float) $this->factor_value, 4, ',', '.');
    }

    public function keArrayApi(): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category_name' => $this->category?->name,
            'name' => $this->name,
            'factor_value' => number_format((float) $this->factor_value, 4, '.', ''),
            'factor_value_formatted' => $this->formatNilaiIndonesia(),
            'unit' => $this->unit,
            'source_url' => $this->source_url,
            'is_active' => $this->is_active,
        ];
    }
}
