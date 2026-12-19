<?php

namespace App\Models\Concerns;

use App\Models\User314;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait MilikPengguna314
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User314::class, 'user_id');
    }
}
