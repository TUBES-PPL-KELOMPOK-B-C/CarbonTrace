<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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

        $perangkatCount = $this->hitungDenganRelasi('appliances', fn () => $this->appliances()->count());
        if ($perangkatCount > 0) {
            $pemakaian[] = "{$perangkatCount} perangkat listrik";
        }

        $porsiCount = $this->hitungDenganRelasi('portion_units', fn () => $this->portionUnits()->count());
        if ($porsiCount > 0) {
            $pemakaian[] = "{$porsiCount} acuan porsi";
        }

        $tantanganCount = $this->hitungBerdasarkanKolomKategori('challenges');
        if ($tantanganCount > 0) {
            $pemakaian[] = "{$tantanganCount} tantangan";
        }

        $rekomendasiCount = $this->hitungBerdasarkanKolomKategori('recommendations');
        if ($rekomendasiCount > 0) {
            $pemakaian[] = "{$rekomendasiCount} rekomendasi aksi";
        }

        return $pemakaian;
    }

    private function hitungDenganRelasi(string $tabel, callable $fallback): int
    {
        if (!Schema::hasTable($tabel)) {
            return 0;
        }

        if (Schema::hasColumn($tabel, 'category_id')) {
            return DB::table($tabel)->where('category_id', $this->id)->count();
        }

        return (int) $fallback();
    }

    private function hitungBerdasarkanKolomKategori(string $tabel): int
    {
        if (!Schema::hasTable($tabel) || !Schema::hasColumn($tabel, 'category_id')) {
            return 0;
        }

        return DB::table($tabel)->where('category_id', $this->id)->count();
    }
}
