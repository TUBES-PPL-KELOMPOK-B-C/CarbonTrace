<?php

namespace Database\Seeders;

use App\Models\Categorie154;
use Illuminate\Database\Seeder;

class ManajemenKategoriEmisiSeeder154 extends Seeder
{
    public function run(): void
    {
        $kategoriBaku = [
            [
                'name' => 'Transportasi',
                'code' => 'transportasi',
                'description' => 'Emisi dari perjalanan darat, udara, dan penggunaan bahan bakar kendaraan.',
                'base_unit' => 'km',
                'color' => '#3B82F6',
                'icon' => 'car',
                'is_active' => true,
            ],
            [
                'name' => 'Listrik',
                'code' => 'listrik',
                'description' => 'Emisi dari konsumsi daya listrik peralatan rumah tangga dan bangunan.',
                'base_unit' => 'kWh',
                'color' => '#F59E0B',
                'icon' => 'bolt',
                'is_active' => true,
            ],
            [
                'name' => 'Makanan',
                'code' => 'makanan',
                'description' => 'Emisi dari konsumsi bahan pangan dan hidangan harian.',
                'base_unit' => 'kg',
                'color' => '#22C55E',
                'icon' => 'utensils',
                'is_active' => true,
            ],
            [
                'name' => 'Sampah',
                'code' => 'sampah',
                'description' => 'Emisi dari timbulan limbah rumah tangga organik maupun anorganik.',
                'base_unit' => 'kg',
                'color' => '#EF4444',
                'icon' => 'trash',
                'is_active' => true,
            ],
        ];

        foreach ($kategoriBaku as $kategori) {
            Categorie154::updateOrCreate(
                ['name' => $kategori['name']],
                $kategori
            );
        }
    }
}