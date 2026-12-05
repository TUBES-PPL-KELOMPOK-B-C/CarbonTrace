<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Categorie154 extends Model
{
    use HasFactory;

    protected $table = 'categories';

    protected $fillable = [
        'name',
        'code',
        'description',
        'base_unit',
        'color',
        'icon',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function emissionFactors()
    {
        return $this->hasMany(EmissionFactor::class, 'category_id');
    }

    public function appliances()
    {
        return $this->hasManyThrough(
            Appliance::class,
            EmissionFactor::class,
            'category_id',
            'emission_factor_id'
        );
    }

    public function portionUnits()
    {
        return $this->hasManyThrough(
            PortionUnit::class,
            EmissionFactor::class,
            'category_id',
            'emission_factor_id'
        );
    }

    public function challenges()
    {
        return $this->hasMany(Challenge015::class, 'category_id');
    }

    public function hitungPemakaian(): array
    {
        $pemakaian = [];

        $faktorCount = $this->emissionFactors()->count();
        if ($faktorCount > 0) {
            $pemakaian[] = "{$faktorCount} faktor emisi";
        }

        if (Schema::hasTable('appliances')) {
            $perangkatCount = Schema::hasColumn('appliances', 'category_id')
                ? \Illuminate\Support\Facades\DB::table('appliances')->where('category_id', $this->id)->count()
                : $this->appliances()->count();
            if ($perangkatCount > 0) {
                $pemakaian[] = "{$perangkatCount} perangkat listrik";
            }
        }

        if (Schema::hasTable('portion_units')) {
            $porsiCount = Schema::hasColumn('portion_units', 'category_id')
                ? \Illuminate\Support\Facades\DB::table('portion_units')->where('category_id', $this->id)->count()
                : $this->portionUnits()->count();
            if ($porsiCount > 0) {
                $pemakaian[] = "{$porsiCount} acuan porsi";
            }
        }

        if (Schema::hasTable('challenges') && Schema::hasColumn('challenges', 'category_id')) {
            $tantanganCount = \Illuminate\Support\Facades\DB::table('challenges')->where('category_id', $this->id)->count();
            if ($tantanganCount > 0) {
                $pemakaian[] = "{$tantanganCount} tantangan";
            }
        }

        if (Schema::hasTable('recommendations') && Schema::hasColumn('recommendations', 'category_id')) {
            $rekomendasiCount = \Illuminate\Support\Facades\DB::table('recommendations')->where('category_id', $this->id)->count();
            if ($rekomendasiCount > 0) {
                $pemakaian[] = "{$rekomendasiCount} rekomendasi aksi";
            }
        }

        return $pemakaian;
    }
}