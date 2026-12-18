<?php

namespace Tests\Feature;

use App\Models\User314;
use App\Models\Article365;
use App\Models\ArticleCategorie365;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManajemenArtikelEdukasiTest365 extends TestCase
{
    use RefreshDatabase;

    protected User314 $admin;
    protected User314 $penggunaBiasa;
    protected ArticleCategorie365 $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate([
            'name' => 'administrator',
            'guard_name' => 'web',
        ]);

        $userRole = Role::firstOrCreate([
            'name' => 'pengguna',
            'guard_name' => 'web',
        ]);

        $this->admin = User314::factory()->create([
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);
        $this->admin->assignRole('administrator');

        $this->penggunaBiasa = User314::factory()->create([
            'role_id' => $userRole->id,
            'is_active' => true,
        ]);
        $this->penggunaBiasa->assignRole('pengguna');

        $this->kategori = ArticleCategorie365::create([
            'name' => 'Lingkungan',
            'slug' => 'lingkungan',
        ]);
    }

    private function dataArtikel(array $tambahan = []): array
    {
        return array_merge([
            'article_category_id' => $this->kategori->id,
            'title' => 'Pentingnya Menjaga Lingkungan',
            'summary' => 'Artikel mengenai pentingnya menjaga lingkungan sekitar.',
            'content' => str_repeat(
                'Menjaga lingkungan merupakan tanggung jawab bersama. ',
                5
            ),
            'status' => 'draf',
        ], $tambahan);
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
{
    $this->get('/admin/artikel')
        ->assertRedirect('/masuk');
}

    public function test_pengguna_biasa_mendapatkan_galat_403(): void
    {
        $this->actingAs($this->penggunaBiasa)
            ->get('/admin/artikel')
            ->assertForbidden();
    }

    public function test_administrator_dapat_membuka_halaman_manajemen_artikel(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/artikel')
            ->assertOk();
    }

    public function test_administrator_dapat_menambahkan_artikel(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/artikel', $this->dataArtikel())
            ->assertRedirect(route('artikel-edukasi.index'));

        $this->assertDatabaseHas('articles', [
            'title' => 'Pentingnya Menjaga Lingkungan',
            'user_id' => $this->admin->id,
            'article_category_id' => $this->kategori->id,
        ]);
    }

    public function test_administrator_dapat_memperbarui_artikel(): void
    {
        $artikel = Article365::create(array_merge(
            $this->dataArtikel(),
            [
                'user_id' => $this->admin->id,
                'slug' => 'artikel-lama',
            ]
        ));

        $this->actingAs($this->admin)
            ->put("/admin/artikel/{$artikel->id}", $this->dataArtikel([
                'title' => 'Judul Artikel Diperbarui',
            ]))
            ->assertRedirect(route('artikel-edukasi.index'));

        $this->assertDatabaseHas('articles', [
            'id' => $artikel->id,
            'title' => 'Judul Artikel Diperbarui',
        ]);
    }

    public function test_administrator_dapat_menghapus_artikel(): void
    {
        $artikel = Article365::create(array_merge(
            $this->dataArtikel(),
            [
                'user_id' => $this->admin->id,
                'slug' => 'artikel-yang-dihapus',
            ]
        ));

        $this->actingAs($this->admin)
            ->delete("/admin/artikel/{$artikel->id}")
            ->assertRedirect(route('artikel-edukasi.index'));

        $this->assertDatabaseMissing('articles', [
            'id' => $artikel->id,
        ]);
    }

    public function test_artikel_gagal_disimpan_jika_validasi_tidak_lengkap(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/artikel', [
                'title' => '',
                'summary' => '',
                'content' => '',
                'status' => 'tidak-valid',
            ])
            ->assertSessionHasErrors([
                'article_category_id',
                'title',
                'summary',
                'content',
                'status',
            ]);
    }

    public function test_administrator_dapat_mengunggah_gambar_sampul(): void
    {
        Storage::fake('public');

        $data = $this->dataArtikel([
            'cover_image' => UploadedFile::fake()->image('sampul.jpg'),
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/artikel', $data)
            ->assertRedirect(route('artikel-edukasi.index'));

        $artikel = Article365::where(
            'title',
            'Pentingnya Menjaga Lingkungan'
        )->firstOrFail();

        $this->assertNotNull($artikel->cover_image);
        Storage::disk('public')->assertExists($artikel->cover_image);
    }
}
