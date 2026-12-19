<?php

namespace Tests\Feature;

use App\Models\Categorie154;
use App\Models\EmissionFactor;
use App\Models\Role314;
use App\Models\User314;
use Database\Seeders\ManajemenKategoriEmisiSeeder154;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManajemenKategoriEmisiTest154 extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran = 'pengguna'): User314
    {
        $roleModel = Role314::firstOrCreate(
            ['name' => $peran],
            ['description' => ucfirst($peran)]
        );

        Role::findOrCreate($peran, 'web');

        $user = User314::factory()->create([
            'role_id' => $roleModel->id,
            'is_active' => true,
        ]);

        $user->assignRole($peran);

        return $user;
    }

    public function test_pengguna_biasa_ditolak_mengakses_manajemen_kategori_emisi(): void
    {
        $penggunaBiasa = $this->buatPengguna('pengguna');

        $this->actingAs($penggunaBiasa)
            ->get(route('kategori.index'))
            ->assertForbidden();

        $this->actingAs($penggunaBiasa)
            ->post(route('kategori.store'), [
                'name' => 'Energi Surya',
                'base_unit' => 'kWh',
                'color' => '#22C55E',
                'icon' => 'bolt',
            ])
            ->assertForbidden();
    }

    public function test_administrator_dapat_menambah_mengubah_dan_mengatur_status_kategori(): void
    {
        $admin = $this->buatPengguna('administrator');

        // Tambah kategori
        $this->actingAs($admin)
            ->post(route('kategori.store'), [
                'name' => 'Perjalanan Udara',
                'description' => 'Penerbangan domestik dan internasional',
                'base_unit' => 'km',
                'color' => '#3B82F6',
                'icon' => 'car',
                'is_active' => '1',
            ])
            ->assertRedirect(route('kategori.index'))
            ->assertSessionHas('sukses');

        $kategori = Categorie154::where('name', 'Perjalanan Udara')->firstOrFail();
        $this->assertEquals('km', $kategori->base_unit);
        $this->assertEquals('#3B82F6', $kategori->color);

        // Ubah kategori
        $this->actingAs($admin)
            ->put(route('kategori.update', $kategori), [
                'name' => 'Transportasi Udara',
                'description' => 'Update deskripsi',
                'base_unit' => 'km',
                'color' => '#10B981',
                'icon' => 'car',
                'is_active' => '1',
            ])
            ->assertRedirect(route('kategori.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('categories', [
            'id' => $kategori->id,
            'name' => 'Transportasi Udara',
            'color' => '#10B981',
        ]);

        // Nonaktifkan kategori
        $this->actingAs($admin)
            ->patch(route('kategori.toggle-status', $kategori))
            ->assertRedirect(route('kategori.index'));

        $this->assertFalse($kategori->fresh()->is_active);
    }

    public function test_validasi_kategori_mengembalikan_pesan_galat_bahasa_indonesia(): void
    {
        $admin = $this->buatPengguna('administrator');

        Categorie154::create([
            'name' => 'Transportasi',
            'base_unit' => 'km',
            'color' => '#3B82F6',
            'icon' => 'car',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('kategori.store'), [
                'name' => 'Transportasi',
                'base_unit' => 'meter',
                'color' => 'bukan-hex',
                'icon' => '',
            ]);

        $response->assertSessionHasErrors([
            'name' => 'Nama kategori emisi sudah digunakan. Gunakan nama lain.',
            'base_unit' => 'Satuan baku harus salah satu dari: km, kWh, kg, liter, atau porsi.',
            'color' => 'Format warna harus berupa kode hex 6 digit (contoh: #22C55E).',
            'icon' => 'Ikon kategori wajib dipilih.',
        ]);
    }

    public function test_kategori_yang_dipakai_faktor_emisi_tidak_dapat_dihapus(): void
    {
        $admin = $this->buatPengguna('administrator');

        $kategori = Categorie154::create([
            'name' => 'Listrik',
            'base_unit' => 'kWh',
            'color' => '#F59E0B',
            'icon' => 'bolt',
            'is_active' => true,
        ]);

        EmissionFactor::create([
            'category_id' => $kategori->id,
            'name' => 'Listrik PLN Jawa-Bali',
            'unit' => 'kWh',
            'factor_value' => 0.85,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('kategori.destroy', $kategori))
            ->assertRedirect(route('kategori.index'))
            ->assertSessionHas('galat');

        $this->assertDatabaseHas('categories', ['id' => $kategori->id]);
    }

    public function test_kategori_kosong_dapat_dihapus_dan_seeder_mengisi_empat_kategori_baku(): void
    {
        $admin = $this->buatPengguna('administrator');

        $kategoriKosong = Categorie154::create([
            'name' => 'Kategori Sementara',
            'base_unit' => 'kg',
            'color' => '#22C55E',
            'icon' => 'leaf',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('kategori.destroy', $kategoriKosong))
            ->assertRedirect(route('kategori.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('categories', ['id' => $kategoriKosong->id]);

        $this->seed(ManajemenKategoriEmisiSeeder154::class);

        $this->assertDatabaseHas('categories', ['name' => 'Transportasi', 'base_unit' => 'km']);
        $this->assertDatabaseHas('categories', ['name' => 'Listrik', 'base_unit' => 'kWh']);
        $this->assertDatabaseHas('categories', ['name' => 'Makanan', 'base_unit' => 'kg']);
        $this->assertDatabaseHas('categories', ['name' => 'Sampah', 'base_unit' => 'kg']);
    }

    public function test_mengubah_kategori_tanpa_kolom_is_active_tetap_mempertahankan_status_aktif_dan_view_rapi(): void
    {
        $admin = $this->buatPengguna('administrator');

        $kategori = Categorie154::create([
            'name' => 'Listrik',
            'code' => 'listrik',
            'base_unit' => 'kWh',
            'color' => '#F59E0B',
            'icon' => 'bolt',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('kategori.index'))
            ->assertOk()
            ->assertSee('Manajemen Kategori Emisi')
            ->assertSee('bukaPanelTambahKategori');

        $this->actingAs($admin)
            ->put(route('kategori.update', $kategori), [
                'name' => 'Listrik Rumah',
                'base_unit' => 'kWh',
                'color' => '#10B981',
                'icon' => 'bolt',
            ])
            ->assertRedirect(route('kategori.index'));

        $this->assertTrue((bool) $kategori->fresh()->is_active);
    }
}
