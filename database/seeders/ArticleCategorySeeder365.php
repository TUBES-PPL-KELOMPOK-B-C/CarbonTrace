<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ArticleCategorie365;

class ArticleCategorySeeder365 extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Gaya Hidup Berkelanjutan', 'slug' => 'gaya-hidup-berkelanjutan'],
            ['name' => 'Energi dan Lingkungan', 'slug' => 'energi-dan-lingkungan'],
            ['name' => 'Pengelolaan Sampah', 'slug' => 'pengelolaan-sampah'],
            ['name' => 'Transportasi Ramah Lingkungan', 'slug' => 'transportasi-ramah-lingkungan'],
            ['name' => 'Edukasi Jejak Karbon', 'slug' => 'edukasi-jejak-karbon'],
        ];

        foreach ($categories as $category) {
            ArticleCategorie365::updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name']]
            );
        }
    }
}
