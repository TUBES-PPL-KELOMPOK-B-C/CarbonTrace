<?php

namespace Tests\Feature;

use App\Models\Activitie221;
use App\Models\Categorie154;
use App\Models\EmissionFactor154;
use App\Models\Role314;
use App\Models\User314;
use Database\Seeders\ManajemenFaktorEmisiSeeder154;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManajemenFaktorEmisiTest154 extends TestCase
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

    private function buatKategoriListrik(): Categorie154
    {
        return Categorie154::create([
            'name' => 'Listrik Rumah Tangga',
            'description' => 'Konsumsi energi listrik',
            'base_unit' => 'kWh',
            'color' => '#F59E0B',
            'icon' => 'zap',
            'is_active' => true,
        ]);
    }

    public function test_pengguna_biasa_ditolak_mengakses_manajemen_faktor_emisi(): void
    {
        $penggunaBiasa = $this->buatPengguna('pengguna');
        $kategori = $this->buatKategoriListrik();
        $faktor = EmissionFactor154::create([
            'category_id' => $kategori->id,
            'name' => 'Listrik PLN',
            'factor_value' => '0.6810',
            'unit' => 'kWh',
            'source_url' => 'https://gatrik.esdm.go.id',
            'is_active' => true,
        ]);

        $this->actingAs($penggunaBiasa)
            ->get(route('faktor.index'))
            ->assertStatus(403);

        $this->actingAs($penggunaBiasa)
            ->post(route('faktor.store'), [
                'category_id' => $kategori->id,
                'name' => 'Faktor Ilegal',
                'factor_value' => '0.5000',
                'unit' => 'kWh',
                'source_url' => 'https://example.com',
            ])
            ->assertStatus(403);

        $this->actingAs($penggunaBiasa)
            ->patch(route('faktor.arsip', $faktor))
            ->assertStatus(403);
    }

    public function test_validasi_bisnis_faktor_emisi_berjalan_sesuai_aturan(): void
    {
        $admin = $this->buatPengguna('administrator');
        $kategori = $this->buatKategoriListrik();

        EmissionFactor154::create([
            'category_id' => $kategori->id,
            'name' => 'Listrik PLN Utama',
            'factor_value' => '0.6810',
            'unit' => 'kWh',
            'source_url' => 'https://gatrik.esdm.go.id',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('faktor.store'), [
                'category_id' => $kategori->id,
                'name' => 'Listrik PLN Utama',
                'factor_value' => '0',
                'unit' => 'km',
                'source_url' => '',
            ])
            ->assertSessionHasErrors(['name', 'factor_value', 'unit', 'source_url']);

        $this->actingAs($admin)
            ->post(route('faktor.store'), [
                'category_id' => $kategori->id,
                'name' => 'Listrik Panel Surya',
                'factor_value' => '0.123456',
                'unit' => 'kWh',
                'source_url' => 'https://gatrik.esdm.go.id',
            ])
            ->assertSessionHasErrors(['factor_value']);

        $this->actingAs($admin)
            ->post(route('faktor.store'), [
                'category_id' => $kategori->id,
                'name' => 'Listrik Panel Surya',
                'factor_value' => '0.0450',
                'unit' => 'kWh',
                'source_url' => 'https://gatrik.esdm.go.id',
                'is_active' => '1',
            ])
            ->assertRedirect(route('faktor.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('emission_factors', [
            'category_id' => $kategori->id,
            'name' => 'Listrik Panel Surya',
            'factor_value' => '0.0450',
        ]);
    }

    public function test_seeder_memuat_listrik_pln_0_6810_utuh(): void
    {
        $this->seed(ManajemenFaktorEmisiSeeder154::class);

        $pln = EmissionFactor154::where('name', 'Listrik Jaringan PLN Indonesia')->first();

        $this->assertNotNull($pln);
        $this->assertEquals('0.6810', number_format((float) $pln->factor_value, 4, '.', ''));
        $this->assertEquals('0,6810', $pln->formatNilaiIndonesia());
        $this->assertNotEmpty($pln->source_url);
    }

    public function test_arsip_menonaktifkan_faktor_tanpa_hapus_permanen_dan_aktivitas_lama_tidak_berubah(): void
    {
        $admin = $this->buatPengguna('administrator');
        $pengguna = $this->buatPengguna('pengguna');
        $kategori = $this->buatKategoriListrik();

        $faktor = EmissionFactor154::create([
            'category_id' => $kategori->id,
            'name' => 'Listrik PLN',
            'factor_value' => '0.6810',
            'unit' => 'kWh',
            'source_url' => 'https://gatrik.esdm.go.id',
            'is_active' => true,
        ]);

        $aktivitasLama = Activitie221::create([
            'user_id' => $pengguna->id,
            'emission_factor_id' => $faktor->id,
            'amount' => '100.0000',
            'emission' => '68.1000',
            'activity_date' => '2026-12-01',
            'note' => 'Pemakaian listrik bulanan',
        ]);

        $this->actingAs($admin)
            ->put(route('faktor.update', $faktor), [
                'category_id' => $kategori->id,
                'name' => 'Listrik PLN',
                'factor_value' => '0.8000',
                'unit' => 'kWh',
                'source_url' => 'https://gatrik.esdm.go.id',
                'is_active' => '1',
            ])
            ->assertRedirect(route('faktor.index'))
            ->assertSessionHas('sukses');

        $aktivitasLama->refresh();
        $this->assertEquals('68.1000', number_format((float) $aktivitasLama->emission, 4, '.', ''));

        $this->actingAs($admin)
            ->patch(route('faktor.arsip', $faktor))
            ->assertRedirect(route('faktor.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('emission_factors', [
            'id' => $faktor->id,
            'is_active' => false,
        ]);
    }

    public function test_endpoint_api_faktor_emisi_mengembalikan_faktor_aktif_sesuai_kategori(): void
    {
        $pengguna = $this->buatPengguna('pengguna');
        $kategoriListrik = $this->buatKategoriListrik();
        $kategoriTransport = Categorie154::create([
            'name' => 'Transportasi',
            'base_unit' => 'km',
            'color' => '#3B82F6',
            'icon' => 'car',
            'is_active' => true,
        ]);

        EmissionFactor154::create([
            'category_id' => $kategoriListrik->id,
            'name' => 'Listrik PLN Aktif',
            'factor_value' => '0.6810',
            'unit' => 'kWh',
            'source_url' => 'https://gatrik.esdm.go.id',
            'is_active' => true,
        ]);

        EmissionFactor154::create([
            'category_id' => $kategoriListrik->id,
            'name' => 'Listrik Lama Arsip',
            'factor_value' => '0.7900',
            'unit' => 'kWh',
            'source_url' => 'https://gatrik.esdm.go.id',
            'is_active' => false,
        ]);

        EmissionFactor154::create([
            'category_id' => $kategoriTransport->id,
            'name' => 'Motor Bensin',
            'factor_value' => '0.0720',
            'unit' => 'km',
            'source_url' => 'https://www.ipcc-nggip.iges.or.jp',
            'is_active' => true,
        ]);

        $response = $this->actingAs($pengguna)
            ->getJson(route('faktor.data', ['kategori' => $kategoriListrik->id]));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Listrik PLN Aktif',
                'factor_value' => '0.6810',
            ])
            ->assertJsonMissing([
                'name' => 'Listrik Lama Arsip',
            ])
            ->assertJsonMissing([
                'name' => 'Motor Bensin',
            ]);
    }
}