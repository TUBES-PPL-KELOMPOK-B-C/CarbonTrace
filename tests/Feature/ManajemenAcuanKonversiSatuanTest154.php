<?php

namespace Tests\Feature;

use App\Models\Appliance;
use App\Models\Categorie154;
use App\Models\EmissionFactor;
use App\Models\PortionUnit;
use App\Models\Role314;
use App\Models\User314;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManajemenAcuanKonversiSatuanTest154 extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran = 'pengguna'): User314
    {
        Role314::firstOrCreate(
            ['name' => 'administrator'],
            ['description' => 'Administrator']
        );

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

    private function buatFaktorEmisi(string $namaKategori = 'Makanan', string $unit = 'kg'): EmissionFactor
    {
        $kategori = Categorie154::create([
            'name' => $namaKategori,
            'code' => strtolower($namaKategori),
            'base_unit' => $unit,
            'color' => '#22C55E',
            'icon' => 'leaf',
            'is_active' => true,
        ]);

        return EmissionFactor::create([
            'category_id' => $kategori->id,
            'name' => 'Faktor Uji ' . $namaKategori,
            'code' => 'faktor-uji-' . strtolower($namaKategori),
            'factor_value' => 1.5,
            'unit' => $unit,
            'is_active' => true,
        ]);
    }

    public function test_pengguna_biasa_ditolak_mengakses_konversi_satuan(): void
    {
        $user = $this->buatPengguna('pengguna');

        $this->actingAs($user)
            ->get(route('konversi-satuan.index'))
            ->assertForbidden();
    }

    public function test_admin_dapat_menambah_mengubah_dan_menghapus_porsi_makanan(): void
    {
        $admin = $this->buatPengguna('admin');
        $faktor = $this->buatFaktorEmisi('Makanan', 'kg');

        $this->actingAs($admin)
            ->post(route('portion-units.store'), [
                'emission_factor_id' => $faktor->id,
                'name' => 'Porsi Nasi',
                'gram_per_portion' => 150,
            ])
            ->assertRedirect(route('conversion-units.index'));

        $porsi = PortionUnit::where('name', 'Porsi Nasi')->firstOrFail();
        $this->assertEquals(150.00, (float) $porsi->gram_per_portion);

        $this->actingAs($admin)
            ->put(route('portion-units.update', $porsi), [
                'emission_factor_id' => $faktor->id,
                'name' => 'Porsi Nasi Besar',
                'gram_per_portion' => 200,
            ])
            ->assertRedirect(route('conversion-units.index'));

        $this->assertDatabaseHas('portion_units', [
            'id' => $porsi->id,
            'name' => 'Porsi Nasi Besar',
            'gram_per_portion' => 200,
        ]);

        $this->actingAs($admin)
            ->delete(route('portion-units.destroy', $porsi))
            ->assertRedirect(route('conversion-units.index'));

        $this->assertDatabaseMissing('portion_units', ['id' => $porsi->id]);
    }

    public function test_admin_dapat_menambah_mengubah_dan_menghapus_perangkat_listrik(): void
    {
        $admin = $this->buatPengguna('admin');
        $faktor = $this->buatFaktorEmisi('Listrik', 'kWh');

        $this->actingAs($admin)
            ->post(route('appliances.store'), [
                'emission_factor_id' => $faktor->id,
                'name' => 'AC 1 PK',
                'wattage' => 840,
            ])
            ->assertRedirect(route('conversion-units.index'));

        $perangkat = Appliance::where('name', 'AC 1 PK')->firstOrFail();
        $this->assertEquals(840.00, (float) $perangkat->wattage);

        $this->actingAs($admin)
            ->put(route('appliances.update', $perangkat), [
                'emission_factor_id' => $faktor->id,
                'name' => 'AC Inverter 1 PK',
                'wattage' => 650,
            ])
            ->assertRedirect(route('conversion-units.index'));

        $this->assertDatabaseHas('appliances', [
            'id' => $perangkat->id,
            'name' => 'AC Inverter 1 PK',
            'wattage' => 650,
        ]);

        $this->actingAs($admin)
            ->delete(route('appliances.destroy', $perangkat))
            ->assertRedirect(route('conversion-units.index'));

        $this->assertDatabaseMissing('appliances', ['id' => $perangkat->id]);
    }

    public function test_validasi_menolak_nilai_konversi_tidak_valid(): void
    {
        $admin = $this->buatPengguna('admin');
        $faktor = $this->buatFaktorEmisi('Makanan', 'kg');

        $this->actingAs($admin)
            ->post(route('portion-units.store'), [
                'emission_factor_id' => $faktor->id,
                'name' => 'Porsi Salah',
                'gram_per_portion' => 0,
            ])
            ->assertSessionHasErrors('gram_per_portion');

        $this->actingAs($admin)
            ->post(route('appliances.store'), [
                'emission_factor_id' => $faktor->id,
                'name' => 'Perangkat Salah',
                'wattage' => -10,
            ])
            ->assertSessionHasErrors('wattage');
    }
}