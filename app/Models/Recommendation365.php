<?php

namespace App\Models;

use App\Policies\ManajemenRekomendasiAksiPolicy365;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UsePolicy(ManajemenRekomendasiAksiPolicy365::class)]
class Recommendation365 extends Model
{
    protected $table = 'recommendations';

    protected $fillable = [
        'category_id',
        'title',
        'content',
        'estimated_saving',
        'threshold',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'estimated_saving' => 'decimal:4',
        'threshold' => 'decimal:4',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}