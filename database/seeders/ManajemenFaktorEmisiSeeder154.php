<?php

namespace Database\Seeders;

use App\Models\Categorie154;
use App\Models\EmissionFactor154;
use Illuminate\Database\Seeder;

class ManajemenFaktorEmisiSeeder154 extends Seeder
{
    public function run(): void
    {
        $this->call(ManajemenKategoriEmisiSeeder154::class);

        $kategoriListrik = Categorie154::where('base_unit', 'kWh')->first()
            ?? Categorie154::firstOrCreate(
                ['name' => 'Listrik & Energi Rumah Tangga'],
                ['base_unit' => 'kWh', 'color' => '#F59E0B', 'icon' => 'zap', 'is_active' => true]
            );

        $kategoriTransportasi = Categorie154::where('base_unit', 'km')->first()
            ?? Categorie154::firstOrCreate(
                ['name' => 'Transportasi'],
                ['base_unit' => 'km', 'color' => '#3B82F6', 'icon' => 'car', 'is_active' => true]
            );

        $kategoriMakanan = Categorie154::where('base_unit', 'porsi')->first()
            ?? Categorie154::firstOrCreate(
                ['name' => 'Konsumsi Makanan'],
                ['base_unit' => 'porsi', 'color' => '#22C55E', 'icon' => 'utensils', 'is_active' => true]
            );

        $kategoriLimbah = Categorie154::where('base_unit', 'kg')->first()
            ?? Categorie154::firstOrCreate(
                ['name' => 'Pengelolaan Sampah'],
                ['base_unit' => 'kg', 'color' => '#A855F7', 'icon' => 'trash', 'is_active' => true]
            );

        $daftarFaktorBaku = [
            [
                'category_id' => $kategoriListrik->id,
                'name' => 'Listrik Jaringan PLN Indonesia',
                'factor_value' => '0.6810',
                'unit' => $kategoriListrik->base_unit,
                'source_url' => 'https://gatrik.esdm.go.id/assets/uploads/download_index/files/faktor-emisi-grk-sistem-ketenagalistrikan.pdf',
                'is_active' => true,
            ],
            [
                'category_id' => $kategoriTransportasi->id,
                'name' => 'Sepeda Motor Bensin',
                'factor_value' => '0.0720',
                'unit' => $kategoriTransportasi->base_unit,
                'source_url' => 'https://www.ipcc-nggip.iges.or.jp/public/2006gl/',
                'is_active' => true,
            ],
            [
                'category_id' => $kategoriTransportasi->id,
                'name' => 'Mobil Penumpang Bensin',
                'factor_value' => '0.1920',
                'unit' => $kategoriTransportasi->base_unit,
                'source_url' => 'https://www.ipcc-nggip.iges.or.jp/public/2006gl/',
                'is_active' => true,
            ],
            [
                'category_id' => $kategoriMakanan->id,
                'name' => 'Makanan Berbasis Daging Merah',
                'factor_value' => '3.3000',
                'unit' => $kategoriMakanan->base_unit,
                'source_url' => 'https://ourworldindata.org/environmental-impacts-of-food',
                'is_active' => true,
            ],
            [
                'category_id' => $kategoriLimbah->id,
                'name' => 'Sampah Domestik Campuran TPA',
                'factor_value' => '0.5800',
                'unit' => $kategoriLimbah->base_unit,
                'source_url' => 'https://www.ipcc-nggip.iges.or.jp/public/2019rf/',
                'is_active' => true,
            ],
        ];

        foreach ($daftarFaktorBaku as $item) {
            EmissionFactor154::updateOrCreate(
                [
                    'category_id' => $item['category_id'],
                    'name' => $item['name'],
                ],
                $item
            );
        }
    }
}