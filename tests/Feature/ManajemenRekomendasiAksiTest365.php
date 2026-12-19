<?php

namespace Tests\Feature;

use App\Models\User314;
use App\Models\Category;
use App\Models\Recommendation365;
use App\Models\Target022;
use App\Models\Activitie221;
use App\Models\EmissionFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManajemenRekomendasiAksiTest365 extends TestCase
{
    use RefreshDatabase;

    protected User314 $admin;
    protected User314 $user;
    protected Category $category;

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
        $this->admin->assignRole($adminRole);

        $this->user = User314::factory()->create([
            'role_id' => $userRole->id,
            'is_active' => true,
        ]);
        $this->user->assignRole($userRole);

        $this->category = Category::create([
            'name' => 'Transportasi',
            'code' => 'TRANSPORT',
            'icon' => 'car',
            'is_active' => true,
        ]);
    }

    private function buatRekomendasi(
        Category $category,
        string $judul = 'Gunakan transportasi umum',
        float $hemat = 20,
        float $ambang = 10
    ): Recommendation365 {
        return Recommendation365::create([
            'category_id' => $category->id,
            'title' => $judul,
            'content' => str_repeat(
                'Rekomendasi untuk mengurangi emisi karbon. ',
                3
            ),
            'estimated_saving' => $hemat,
            'threshold' => $ambang,
        ]);
    }

    private function buatTargetAktif(): Target022
    {
        return Target022::create([
            'user_id' => $this->user->id,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'emission_limit' => 100,
        ]);
    }

    private function buatAktivitas(
        Category $category,
        float $emisi
    ): void {
        $factor = EmissionFactor::create([
            'category_id' => $category->id,
            'name' => 'Faktor emisi pengujian',
            'factor_value' => 1,
            'unit' => 'kg',
            'is_active' => true,
        ]);

        Activitie221::create([
            'user_id' => $this->user->id,
            'emission_factor_id' => $factor->id,
            'amount' => $emisi,
            'emission' => $emisi,
            'activity_date' => now()->toDateString(),
            'note' => 'Aktivitas pengujian',
        ]);
    }

    public function test_admin_dapat_membuka_halaman_rekomendasi(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/rekomendasi')
            ->assertOk()
            ->assertSee('Uji Pemicu')
            ->assertSee('Simulasikan emisi kategori');
    }

    public function test_alias_url_rekomendasi_aksi_menampilkan_halaman_admin(): void
    {
        $this->buatRekomendasi($this->category);

        $this->actingAs($this->admin)
            ->get('/admin/rekomendasi-aksi')
            ->assertOk()
            ->assertSee('Manajemen Rekomendasi Aksi')
            ->assertSee('Status');
    }

    public function test_pengguna_biasa_tidak_dapat_membuka_halaman_admin(): void
    {
        $this->actingAs($this->user)
            ->get('/admin/rekomendasi')
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/admin/rekomendasi')
            ->assertRedirect('/masuk');
    }

    public function test_admin_dapat_menyimpan_rekomendasi_dengan_data_valid(): void
    {
        $data = [
            'category_id' => $this->category->id,
            'title' => 'Gunakan transportasi umum',
            'content' => str_repeat(
                'Gunakan transportasi umum untuk mengurangi emisi karbon. ',
                2
            ),
            'estimated_saving' => 25,
            'threshold' => 10,
        ];

        $this->actingAs($this->admin)
            ->post('/admin/rekomendasi', $data)
            ->assertRedirect(route('rekom.index'));

        $this->assertDatabaseHas('recommendations', [
            'title' => $data['title'],
            'category_id' => $this->category->id,
        ]);
    }

    public function test_rekomendasi_gagal_disimpan_jika_judul_kosong(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/rekomendasi', [
                'category_id' => $this->category->id,
                'title' => '',
                'content' => str_repeat(
                    'Isi rekomendasi yang cukup panjang. ',
                    3
                ),
                'estimated_saving' => 20,
                'threshold' => 10,
            ])
            ->assertSessionHasErrors('title');
    }

    public function test_rekomendasi_gagal_disimpan_jika_isi_kurang_dari_80_karakter(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/rekomendasi', [
                'category_id' => $this->category->id,
                'title' => 'Judul rekomendasi',
                'content' => 'Isi terlalu pendek',
                'estimated_saving' => 20,
                'threshold' => 10,
            ])
            ->assertSessionHasErrors('content');
    }

    public function test_rekomendasi_gagal_disimpan_jika_nilai_ambang_tidak_valid(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/rekomendasi', [
                'category_id' => $this->category->id,
                'title' => 'Judul rekomendasi',
                'content' => str_repeat(
                    'Isi rekomendasi yang cukup panjang. ',
                    3
                ),
                'estimated_saving' => 20,
                'threshold' => 0,
            ])
            ->assertSessionHasErrors('threshold');
    }

    public function test_rekomendasi_gagal_disimpan_jika_penghematan_tidak_valid(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/rekomendasi', [
                'category_id' => $this->category->id,
                'title' => 'Judul rekomendasi',
                'content' => str_repeat(
                    'Isi rekomendasi yang cukup panjang. ',
                    3
                ),
                'estimated_saving' => 0,
                'threshold' => 10,
            ])
            ->assertSessionHasErrors('estimated_saving');
    }

    public function test_rekomendasi_gagal_disimpan_jika_kategori_tidak_ada(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/rekomendasi', [
                'category_id' => 999999,
                'title' => 'Judul rekomendasi',
                'content' => str_repeat(
                    'Isi rekomendasi yang cukup panjang. ',
                    3
                ),
                'estimated_saving' => 20,
                'threshold' => 10,
            ])
            ->assertSessionHasErrors('category_id');
    }

    public function test_rekomendasi_muncul_jika_emisi_melebihi_ambang(): void
    {
        $this->buatTargetAktif();
        $this->buatRekomendasi($this->category);
        $this->buatAktivitas($this->category, 15);

        $this->actingAs($this->user)
            ->getJson('/api/rekomendasi/saya')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_rekomendasi_tidak_muncul_jika_emisi_tidak_melebihi_ambang(): void
    {
        $this->buatTargetAktif();
        $this->buatRekomendasi($this->category);
        $this->buatAktivitas($this->category, 10);

        $this->actingAs($this->user)
            ->getJson('/api/rekomendasi/saya')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_rekomendasi_tidak_muncul_jika_tidak_ada_target_aktif(): void
    {
        $this->buatRekomendasi($this->category);
        $this->buatAktivitas($this->category, 15);

        $this->actingAs($this->user)
            ->getJson('/api/rekomendasi/saya')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_rekomendasi_maksimal_tiga_dan_diurutkan_berdasarkan_penghematan(): void
    {
        $this->buatTargetAktif();

        $kategori = [$this->category];

        for ($i = 2; $i <= 4; $i++) {
            $kategori[] = Category::create([
                'name' => 'Kategori ' . $i,
                'code' => 'KAT' . $i,
                'icon' => 'leaf',
                'is_active' => true,
            ]);
        }

        foreach ($kategori as $index => $category) {
            $this->buatRekomendasi(
                $category,
                'Rekomendasi ' . ($index + 1),
                ($index + 1) * 10,
                5
            );

            $this->buatAktivitas($category, 15);
        }

        $response = $this->actingAs($this->user)
            ->getJson('/api/rekomendasi/saya')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $hemat = collect($response->json('data'))
            ->pluck('perkiraan_hemat')
            ->map(fn ($value) => (float) $value)
            ->all();

        $this->assertSame([40.0, 30.0, 20.0], $hemat);
    }

    public function test_rekomendasi_yang_ditutup_tidak_muncul_selama_tujuh_hari(): void
    {
        $this->buatTargetAktif();

        $rekomendasi = $this->buatRekomendasi($this->category);
        $this->buatAktivitas($this->category, 15);

        $this->actingAs($this->user)
            ->postJson('/api/rekomendasi/' . $rekomendasi->id . '/tutup')
            ->assertOk();

        $this->actingAs($this->user)
            ->getJson('/api/rekomendasi/saya')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_dapat_menguji_pemicu_tanpa_menyimpan_aktivitas(): void
    {
        // Buat rekomendasi agar controller menghasilkan data pemicu.
        $this->buatRekomendasi($this->category);

        $jumlahAktivitasSebelum = \DB::table('activities')->count();

        $this->actingAs($this->admin)
            ->postJson('/admin/rekomendasi/uji-pemicu', [
                'category_id' => $this->category->id,
                'emission' => 15,
            ])
            ->assertOk()
            ->assertJsonPath('data.0.terpicu', true);

        // Pastikan pengujian pemicu tidak menyimpan aktivitas baru.
        $this->assertSame(
            $jumlahAktivitasSebelum,
            \DB::table('activities')->count()
        );
    }
}
