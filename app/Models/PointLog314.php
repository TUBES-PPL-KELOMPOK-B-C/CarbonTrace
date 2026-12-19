<?php

namespace App\Models;

use App\Models\Concerns\MilikPengguna314;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PointLog314 extends Model
{
    use HasFactory, MilikPengguna314;

    protected $table = 'point_logs';

    public $timestamps = false;

    protected $fillable = ['user_id', 'points', 'reason', 'created_at'];

    protected function casts(): array
    {
        return ['points' => 'integer', 'created_at' => 'datetime'];
    }
}
