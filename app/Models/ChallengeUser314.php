<?php

namespace App\Models;

use App\Models\Concerns\MilikPengguna314;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChallengeUser314 extends Model
{
    use HasFactory, MilikPengguna314;

    protected $table = 'challenge_user';

    protected $fillable = ['user_id', 'challenge_id', 'status', 'progress', 'joined_at'];

    protected function casts(): array
    {
        return ['progress' => 'decimal:4', 'joined_at' => 'datetime'];
    }
}
