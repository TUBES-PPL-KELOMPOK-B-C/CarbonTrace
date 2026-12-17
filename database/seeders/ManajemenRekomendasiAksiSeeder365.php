<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Recommendation365;
use Illuminate\Database\Seeder;

class ManajemenRekomendasiAksiSeeder365 extends Seeder
{
    public function run(): void
    {
        $kategoriAktif = Category::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($kategoriAktif->isEmpty()) {
            $this->command?->warn(
                'Seeder rekomendasi dilewati karena belum ada kategori aktif.'
            );

            return;
        }

        foreach ($kategoriAktif as $kategori) {
            Recommendation365::updateOrCreate(
                [
                    'category_id' => $kategori->id,
                    'title' => 'Tinjau aktivitas pada kategori ' . $kategori->name,
                ],
                [
                    'content' => 'Periksa aktivitas yang menghasilkan emisi pada kategori '
                        . $kategori->name
                        . '. Kurangi penggunaan yang tidak diperlukan dan pilih alternatif '
                        . 'yang lebih hemat emisi agar dampak lingkungan dapat dikurangi.',
                    'estimated_saving' => 8.4000,
                    'threshold' => 35.0000,
                ]
            );
        }

        $this->command?->info(
            'Contoh rekomendasi aksi berhasil disiapkan.'
        );
    }
}