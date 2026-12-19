<?php

namespace Tests\Feature;

use App\Models\Announcement365;
use App\Models\User314;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManajemenPengumumanTest365 extends TestCase
{
    use RefreshDatabase;

    protected User314 $admin;
    protected User314 $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-18 10:00:00');
        $adminRole = Role::firstOrCreate(['name' => 'administrator', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'pengguna', 'guard_name' => 'web']);
        $this->admin = User314::factory()->create(['role_id' => $adminRole->id, 'is_active' => true]);
        $this->admin->assignRole($adminRole);
        $this->user = User314::factory()->create(['role_id' => $userRole->id, 'is_active' => true]);
        $this->user->assignRole($userRole);
    }

    private function data(array $tambahan = []): array
    {
        return array_merge([
            'title' => 'Pengumuman CarbonTrace',
            'content' => 'Catat aktivitas emisi secara rutin dan ikuti tantangan keberlanjutan bersama CarbonTrace.',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ], $tambahan);
    }

    public function test_tamu_diarahkan_dan_pengguna_biasa_ditolak(): void
    {
        $this->get('/admin/pengumuman')->assertRedirect('/masuk');
        $this->actingAs($this->user)->get('/admin/pengumuman')->assertForbidden();
    }

    public function test_admin_dapat_membuka_halaman_daftar_dan_formulir_pengumuman(): void
    {
        $item = Announcement365::create(['user_id' => $this->admin->id] + $this->data());

        $this->actingAs($this->admin)
            ->get('/admin/pengumuman')
            ->assertOk()
            ->assertSee('Pengumuman CarbonTrace');

        $this->actingAs($this->admin)
            ->get('/admin/pengumuman/create')
            ->assertOk()
            ->assertSee('name="title"', false)
            ->assertSee('name="content"', false)
            ->assertSee('name="start_date"', false)
            ->assertSee('name="end_date"', false);

        $this->actingAs($this->admin)
            ->get("/admin/pengumuman/{$item->id}/edit")
            ->assertOk()
            ->assertSee('name="title"', false)
            ->assertSee('Pengumuman CarbonTrace');
    }

    public function test_admin_dapat_membuat_mengubah_dan_menghapus_pengumuman(): void
    {
        $this->actingAs($this->admin)->post('/admin/pengumuman', $this->data())->assertRedirect(route('umum.index'));
        $item = Announcement365::firstOrFail();
        $this->assertDatabaseHas('announcements', ['id' => $item->id, 'title' => 'Pengumuman CarbonTrace']);
        $this->actingAs($this->admin)->put("/admin/pengumuman/{$item->id}", $this->data(['title' => 'Judul Baru']))->assertRedirect(route('umum.index'));
        $this->assertDatabaseHas('announcements', ['id' => $item->id, 'title' => 'Judul Baru']);
        $this->actingAs($this->admin)->delete("/admin/pengumuman/{$item->id}")->assertRedirect(route('umum.index'));
        $this->assertDatabaseMissing('announcements', ['id' => $item->id]);
    }

    public function test_validasi_menolak_judul_dan_periode_tidak_valid(): void
    {
        $this->actingAs($this->admin)->post('/admin/pengumuman', $this->data(['title' => '', 'end_date' => '2026-11-30']))
            ->assertSessionHasErrors(['title', 'end_date']);
    }

    public function test_validasi_menolak_isi_kosong(): void
    {
        $this->actingAs($this->admin)->post('/admin/pengumuman', $this->data(['content' => '']))
            ->assertSessionHasErrors('content');
    }

    public function test_validasi_menolak_isi_kurang_dari_dua_puluh_karakter(): void
    {
        $this->actingAs($this->admin)->post('/admin/pengumuman', $this->data(['content' => 'Terlalu pendek']))
            ->assertSessionHasErrors('content');
    }

    public function test_scope_active_dan_api_hanya_mengembalikan_satu_pengumuman_terbaru(): void
    {
        Announcement365::create(['user_id' => $this->admin->id] + $this->data(['title' => 'Lama']));
        Announcement365::create(['user_id' => $this->admin->id] + $this->data(['title' => 'Terbaru', 'start_date' => '2026-12-10']));
        Announcement365::create(['user_id' => $this->admin->id] + $this->data(['title' => 'Masa Depan', 'start_date' => '2027-01-01', 'end_date' => '2027-01-31']));
        $this->assertCount(2, Announcement365::active()->get());
        $this->actingAs($this->user)->getJson('/api/pengumuman/aktif')->assertOk()->assertJsonPath('ada', true)->assertJsonPath('pengumuman.judul', 'Terbaru');
    }

    public function test_api_tidak_menampilkan_pengumuman_kedaluwarsa(): void
    {
        Announcement365::create(['user_id' => $this->admin->id] + $this->data(['start_date' => '2026-11-01', 'end_date' => '2026-11-30']));
        $this->actingAs($this->user)->getJson('/api/pengumuman/aktif')->assertOk()->assertJson(['ada' => false, 'pengumuman' => null]);
    }
}
