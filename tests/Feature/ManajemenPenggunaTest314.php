<?php

namespace Tests\Feature;

use App\Models\User314;
use Database\Seeders\RoleSeeder314;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManajemenPenggunaTest314 extends TestCase
{
    use RefreshDatabase;

    protected User314 $admin;
    protected User314 $penggunaBiasa;
    protected int $adminRoleId;
    protected int $userRoleId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $adminRole = Role::firstOrCreate(['name' => 'administrator', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'pengguna', 'guard_name' => 'web']);

        $this->adminRoleId = $adminRole->id;
        $this->userRoleId = $userRole->id;

        $this->admin = User314::factory()->create([
            'role_id' => $this->adminRoleId,
            'is_active' => true,
        ]);
        $this->admin->assignRole('administrator');

        $this->penggunaBiasa = User314::factory()->create([
            'role_id' => $this->userRoleId,
            'is_active' => true,
        ]);
        $this->penggunaBiasa->assignRole('pengguna');
    }

    /**
     * Kriteria Selesai 1: Pengguna biasa menerima galat 403 saat membuka rute admin.
     */
    public function test_pengguna_biasa_menerima_galat_403_saat_membuka_rute_admin(): void
    {
        $response = $this->actingAs($this->penggunaBiasa)->get('/admin/pengguna');

        $response->assertStatus(403);
    }

    /**
     * Administrator dapat membuka rute admin pengguna.
     */
    public function test_administrator_dapat_mengakses_panel_manajemen_pengguna(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/pengguna');

        $response->assertStatus(200);
        $response->assertSee('Manajemen Pengguna');
    }

    /**
     * Kriteria Selesai 2: Administrator terakhir tidak dapat dinonaktifkan.
     */
    public function test_administrator_terakhir_tidak_dapat_dinonaktifkan(): void
    {
        // $this->admin adalah satu-satunya administrator aktif
        $this->assertEquals(1, User314::where('role_id', $this->adminRoleId)->where('is_active', true)->count());

        // Buat admin kedua untuk melakukan request
        $admin2 = User314::factory()->create([
            'role_id' => $this->adminRoleId,
            'is_active' => true,
        ]);
        $admin2->assignRole('administrator');

        // Nonaktifkan admin pertama
        $this->actingAs($admin2)->patch("/admin/pengguna/{$this->admin->id}/status");
        $this->assertFalse((bool) $this->admin->fresh()->is_active);

        // Sekarang hanya ada 1 admin aktif yaitu admin2. Coba nonaktifkan admin2 (terakhir) oleh dirinya sendiri atau coba nonaktifkan admin terakhir
        $response = $this->actingAs($admin2)->patch("/admin/pengguna/{$admin2->id}/status");
        $response->assertSessionHasErrors('status');
        $this->assertTrue((bool) $admin2->fresh()->is_active);
    }

    /**
     * Kriteria Selesai 3: Seeder menghasilkan dua peran dan satu akun administrator.
     */
    public function test_seeder_menghasilkan_dua_peran_dan_satu_akun_administrator(): void
    {
        $this->seed(RoleSeeder314::class);

        $this->assertDatabaseHas('roles', ['name' => 'administrator']);
        $this->assertDatabaseHas('roles', ['name' => 'pengguna']);
        $this->assertDatabaseHas('users', ['email' => 'admin@carbontrace.id']);
    }

    /**
     * Kriteria Selesai 4: Perubahan peran langsung berlaku tanpa perlu masuk ulang.
     */
    public function test_perubahan_peran_langsung_berlaku_tanpa_masuk_ulang(): void
    {
        $targetUser = User314::factory()->create([
            'role_id' => $this->userRoleId,
            'is_active' => true,
        ]);
        $targetUser->assignRole('pengguna');

        // Sebelum diubah, targetUser mendapat 403
        $this->actingAs($targetUser)->get('/admin/pengguna')->assertStatus(403);

        // Administrator mengubah peran targetUser menjadi administrator
        $response = $this->actingAs($this->admin)->patch("/admin/pengguna/{$targetUser->id}/peran", [
            'role_id' => $this->adminRoleId,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertEquals($this->adminRoleId, $targetUser->fresh()->role_id);

        // Setelah diubah, targetUser langsung dapat mengakses rute admin tanpa perlu login ulang
        $this->actingAs($targetUser->fresh())->get('/admin/pengguna')->assertStatus(200);
    }

    /**
     * Administrator tidak boleh menurunkan perannya sendiri.
     */
    public function test_administrator_tidak_boleh_menurunkan_perannya_sendiri(): void
    {
        $response = $this->actingAs($this->admin)->patch("/admin/pengguna/{$this->admin->id}/peran", [
            'role_id' => $this->userRoleId,
        ]);

        $response->assertSessionHasErrors('peran');
        $this->assertEquals($this->adminRoleId, $this->admin->fresh()->role_id);
    }

    /**
     * Administrator dapat menambah pengguna baru dari panel.
     */
    public function test_administrator_dapat_menambah_pengguna_baru(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/pengguna', [
            'name' => 'Pengguna Baru Dari Admin',
            'email' => 'baru@carbontrace.id',
            'password' => 'Password123!',
            'role_id' => $this->userRoleId,
        ]);

        $response->assertRedirect('/admin/pengguna');
        $response->assertSessionHas('sukses');
        $this->assertDatabaseHas('users', [
            'email' => 'baru@carbontrace.id',
            'name' => 'Pengguna Baru Dari Admin',
        ]);
    }

    /**
     * Pencarian berdasarkan nama atau surel menampilkan hasil yang cocok.
     */
    public function test_pencarian_pengguna_menurut_nama_dan_surel(): void
    {
        User314::factory()->create([
            'role_id' => $this->userRoleId,
            'name' => 'Siti Khadijah',
            'email' => 'siti.khadijah@carbontrace.id',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/pengguna?cari=Khadijah');
        $response->assertStatus(200);
        $response->assertSee('Siti Khadijah');
        $response->assertDontSee($this->penggunaBiasa->email);
    }

    /**
     * Kasus batas KF-04: pencarian mengandung tanda kutip tidak menimbulkan galat SQL.
     */
    public function test_pencarian_dengan_tanda_kutip_tidak_menimbulkan_galat(): void
    {
        $response = $this->actingAs($this->admin)->get("/admin/pengguna?cari=O'Brien\"--");
        $response->assertStatus(200);
        $response->assertSee('Tidak Ada Pengguna Ditemukan');
    }

    /**
     * Penyaringan pengguna menurut peran dan status aktif/nonaktif bekerja akurat.
     */
    public function test_penyaringan_menurut_peran_dan_status_aktif(): void
    {
        $nonaktif = User314::factory()->create([
            'role_id' => $this->userRoleId,
            'name' => 'Akun Diblokir Uji',
            'is_active' => false,
        ]);

        // Filter status nonaktif
        $resNonaktif = $this->actingAs($this->admin)->get('/admin/pengguna?status=0');
        $resNonaktif->assertStatus(200);
        $resNonaktif->assertSee('Akun Diblokir Uji');
        $resNonaktif->assertDontSee($this->penggunaBiasa->name);

        // Filter peran administrator
        $resAdmin = $this->actingAs($this->admin)->get('/admin/pengguna?peran=' . $this->adminRoleId);
        $resAdmin->assertStatus(200);
        $resAdmin->assertSee($this->admin->email);
        $resAdmin->assertDontSee($nonaktif->email);
    }

    /**
     * Menolak penambahan akun jika surel sudah digunakan akun lain.
     */
    public function test_menolak_tambah_akun_dengan_surel_duplikat(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/pengguna', [
            'name' => 'Duplikat Email',
            'email' => $this->penggunaBiasa->email,
            'password' => 'Password123!',
            'role_id' => $this->userRoleId,
        ]);

        $response->assertSessionHasErrors('email');
    }

    /**
     * Serah terima peran administrator ke akun nonaktif harus ditolak agar sistem tidak kehilangan admin aktif.
     */
    public function test_serah_terima_administrator_ke_akun_nonaktif_ditolak(): void
    {
        $akunNonaktif = User314::factory()->create([
            'role_id' => $this->userRoleId,
            'is_active' => false,
        ]);
        $akunNonaktif->assignRole('pengguna');

        $response = $this->actingAs($this->admin)->patch("/admin/pengguna/{$akunNonaktif->id}/peran", [
            'role_id' => $this->adminRoleId,
        ]);

        $response->assertSessionHasErrors('peran');
        $this->assertEquals($this->adminRoleId, $this->admin->fresh()->role_id);
        $this->assertEquals($this->userRoleId, $akunNonaktif->fresh()->role_id);
    }

    /**
     * Pencarian karakter wildcard '%' di-escape sehingga tidak menampilkan semua pengguna.
     */
    public function test_pencarian_persen_tidak_menampilkan_semua_pengguna(): void
    {
        User314::factory()->create([
            'role_id' => $this->userRoleId,
            'name' => 'Diskon 50% Hemat',
            'email' => 'diskon@carbontrace.id',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/pengguna?cari=%25');
        $response->assertStatus(200);
        $response->assertSee('Diskon 50% Hemat');
        $response->assertDontSee($this->penggunaBiasa->email);
    }

    /**
     * Admin menambah akun dengan surel huruf besar dinormalkan dan disimpan huruf kecil.
     */
    public function test_admin_menambah_akun_dengan_surel_huruf_besar_disimpan_huruf_kecil(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/pengguna', [
            'name' => 'Pengguna Huruf Besar',
            'email' => '  Budi.Besar@CarbonTrace.ID  ',
            'password' => 'Password123!',
            'role_id' => $this->userRoleId,
        ]);

        $response->assertRedirect('/admin/pengguna');
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'email' => 'budi.besar@carbontrace.id',
            'name' => 'Pengguna Huruf Besar',
        ]);
    }
}
