<?php

namespace Tests\Feature;

use App\Models\User314;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PapanPeringkatKomunitasTest314 extends TestCase
{
    use RefreshDatabase;

    protected User314 $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Bersihkan cache sebelum setiap pengujian
        Cache::flush();

        // Buat role dasar
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'pengguna',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->user = User314::factory()->create([
            'role_id' => $roleId,
            'is_active' => true,
            'points' => 100,
            'streak_count' => 5,
        ]);
    }

    /**
     * Tamu yang belum login diarahkan ke halaman login.
     */
    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $response = $this->get('/papan-peringkat');
        $response->assertRedirect('/masuk');
    }

    /**
     * Pengguna aktif dapat membuka halaman papan peringkat dengan status 200.
     */
    public function test_pengguna_aktif_dapat_melihat_papan_peringkat(): void
    {
        $response = $this->actingAs($this->user)->get('/papan-peringkat');

        $response->assertStatus(200);
        $response->assertSee('Papan Peringkat Komunitas');
        $response->assertSee('Mingguan');
        $response->assertSee('Bulanan');
        $response->assertSee('Sepanjang Waktu');
    }

    /**
     * Menolak ketika aturan dilanggar: Parameter periode hanya menerima: minggu, bulan, semua.
     */
    public function test_menolak_parameter_periode_tidak_valid(): void
    {
        $response = $this->actingAs($this->user)->get('/papan-peringkat?periode=tahunan');

        $response->assertSessionHasErrors(['periode']);
    }

    /**
     * Menolak ketika aturan dilanggar: Parameter urutan hanya menerima: poin, streak, penurunan.
     */
    public function test_menolak_parameter_urutan_tidak_valid(): void
    {
        $response = $this->actingAs($this->user)->get('/papan-peringkat?urut=nama');

        $response->assertSessionHasErrors(['urut']);
    }

    /**
     * Menolak ketika aturan dilanggar: Nomor halaman bilangan bulat positif.
     */
    public function test_menolak_nomor_halaman_tidak_positif(): void
    {
        $responseNegatif = $this->actingAs($this->user)->get('/papan-peringkat?halaman=0');
        $responseNegatif->assertSessionHasErrors(['halaman']);

        $responseHuruf = $this->actingAs($this->user)->get('/papan-peringkat?halaman=abc');
        $responseHuruf->assertSessionHasErrors(['halaman']);
    }

    /**
     * Memastikan: tiga pilihan periode menghasilkan urutan yang berbeda dan benar.
     */
    public function test_tiga_pilihan_periode_menghasilkan_urutan_berbeda_dan_benar(): void
    {
        Cache::flush();

        // User A: unggul di mingguan (dibuat 1 hari lalu)
        $userA = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'User Juara Mingguan',
            'is_active' => true,
            'points' => 500,
        ]);
        DB::table('point_logs')->insert([
            'user_id' => $userA->id,
            'points' => 500,
            'reason' => 'Log Mingguan',
            'created_at' => now()->subDay(),
        ]);

        // User B: unggul di bulanan (dibuat 15 hari lalu)
        $userB = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'User Juara Bulanan',
            'is_active' => true,
            'points' => 1200,
        ]);
        DB::table('point_logs')->insert([
            'user_id' => $userB->id,
            'points' => 1200,
            'reason' => 'Log Bulanan',
            'created_at' => now()->subDays(15),
        ]);

        // User C: unggul di sepanjang waktu (dibuat 50 hari lalu)
        $userC = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'User Juara Sepanjang Waktu',
            'is_active' => true,
            'points' => 3000,
        ]);
        DB::table('point_logs')->insert([
            'user_id' => $userC->id,
            'points' => 3000,
            'reason' => 'Log Lampau',
            'created_at' => now()->subDays(50),
        ]);

        // Uji Periode Mingguan: Juara 1 adalah User A
        Cache::flush();
        $resMinggu = $this->actingAs($this->user)->getJson('/api/papan-peringkat?periode=minggu&urut=poin');
        $resMinggu->assertStatus(200);
        $dataMinggu = $resMinggu->json('data');
        $this->assertEquals($userA->id, $dataMinggu[0]['user_id']);

        // Uji Periode Bulanan: Juara 1 adalah User B
        Cache::flush();
        $resBulan = $this->actingAs($this->user)->getJson('/api/papan-peringkat?periode=bulan&urut=poin');
        $resBulan->assertStatus(200);
        $dataBulan = $resBulan->json('data');
        $this->assertEquals($userB->id, $dataBulan[0]['user_id']);

        // Uji Periode Semua: Juara 1 adalah User C
        Cache::flush();
        $resSemua = $this->actingAs($this->user)->getJson('/api/papan-peringkat?periode=semua&urut=poin');
        $resSemua->assertStatus(200);
        $dataSemua = $resSemua->json('data');
        $this->assertEquals($userC->id, $dataSemua[0]['user_id']);
    }

    /**
     * Memastikan: pengguna yang belum punya poin tidak membuat halaman galat.
     */
    public function test_pengguna_belum_punya_poin_tidak_membuat_halaman_galat(): void
    {
        Cache::flush();

        $userNol = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Pengguna Baru',
            'points' => 0,
            'streak_count' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($userNol)->get('/papan-peringkat');
        $response->assertStatus(200);
        $response->assertSee('Pengguna Baru');

        // Di API, posisi saya tetap ada dan tidak null
        $apiRes = $this->actingAs($userNol)->getJson('/api/papan-peringkat');
        $apiRes->assertStatus(200);
        $this->assertEquals(0, $apiRes->json('saya.poin'));
        $this->assertGreaterThanOrEqual(1, $apiRes->json('saya.peringkat'));
    }

    /**
     * Memastikan: pengguna nonaktif tidak ikut ditampilkan di papan peringkat.
     */
    public function test_pengguna_nonaktif_dikeluarkan_dari_papan_peringkat(): void
    {
        Cache::flush();

        $userNonaktif = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Pengguna Di-Banned',
            'points' => 9999,
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/papan-peringkat?periode=semua&urut=poin');
        $response->assertStatus(200);

        $daftarId = collect($response->json('data'))->pluck('user_id')->toArray();
        $this->assertNotContains($userNonaktif->id, $daftarId);
    }

    /**
     * Memastikan: halaman tetap terbuka di bawah dua detik dengan 500 baris data uji.
     */
    public function test_halaman_terbuka_di_bawah_dua_detik_dengan_500_data(): void
    {
        Cache::flush();

        // Masukkan 500 baris point_logs dengan insert massal
        $records = [];
        for ($i = 0; $i < 500; $i++) {
            $records[] = [
                'user_id' => $this->user->id,
                'points' => rand(5, 50),
                'reason' => 'Catatan uji ke-' . $i,
                'created_at' => now()->subDays(rand(0, 25)),
            ];
        }
        DB::table('point_logs')->insert($records);

        $startTime = microtime(true);

        $response = $this->actingAs($this->user)->get('/papan-peringkat');

        $duration = microtime(true) - $startTime;

        $response->assertStatus(200);
        $this->assertLessThan(2.0, $duration, "Waktu muat {$duration}s melebihi batas 2.0 detik.");
    }

    /**
     * Regresi SCRUM-24 #1: Poin tidak boleh berlipat ganda (Cartesian Product)
     * ketika pengguna memiliki banyak baris point_logs dan ikut banyak tantangan.
     */
    public function test_poin_tidak_berlipat_ganda_saat_banyak_point_logs_dan_tantangan(): void
    {
        Cache::flush();

        $peserta = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Peserta Multi Tantangan',
            'is_active' => true,
            'points' => 30,
        ]);

        // 2 baris point_logs dengan total 30 poin (10 + 20)
        DB::table('point_logs')->insert([
            [
                'user_id' => $peserta->id,
                'points' => 10,
                'reason' => 'Catatan harian 1',
                'created_at' => now()->subDay(),
            ],
            [
                'user_id' => $peserta->id,
                'points' => 20,
                'reason' => 'Catatan harian 2',
                'created_at' => now()->subDays(2),
            ],
        ]);

        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Listrik Uji',
            'code' => 'listrik-uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3 tantangan berbeda yang diikuti peserta
        for ($i = 1; $i <= 3; $i++) {
            $challengeId = DB::table('challenges')->insertGetId([
                'category_id' => $categoryId,
                'title' => "Tantangan Uji {$i}",
                'description' => 'Deskripsi uji',
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date' => now()->addDays(10)->toDateString(),
                'reduction_target' => 20,
                'reward_points' => 50,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('challenge_user')->insert([
                'user_id' => $peserta->id,
                'challenge_id' => $challengeId,
                'status' => 'aktif',
                'progress' => 25.0000,
                'joined_at' => now()->subDays(3),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['minggu', 'bulan', 'semua'] as $periode) {
            Cache::flush();
            $res = $this->actingAs($this->user)->getJson("/api/papan-peringkat?periode={$periode}&urut=poin");
            $res->assertStatus(200);

            $barisPeserta = collect($res->json('data'))->firstWhere('user_id', $peserta->id);
            $this->assertNotNull($barisPeserta);
            $this->assertSame(30, $barisPeserta['poin'], "Total poin periode {$periode} tidak boleh berlipat ganda.");
        }
    }

    /**
     * Regresi SCRUM-24 #2: Peserta tantangan berstatus 'mundur' tidak ikut masuk
     * dalam perhitungan rata-rata penurunan emisi.
     */
    public function test_tantangan_berstatus_mundur_dikecualikan_dari_rata_rata_penurunan(): void
    {
        Cache::flush();

        $peserta = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Peserta Dengan Mundur',
            'is_active' => true,
            'points' => 100,
        ]);

        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Transportasi Uji',
            'code' => 'transportasi-uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cAktif = DB::table('challenges')->insertGetId([
            'category_id' => $categoryId,
            'title' => 'Tantangan Aktif',
            'description' => 'Aktif',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'reduction_target' => 20,
            'reward_points' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cMundur = DB::table('challenges')->insertGetId([
            'category_id' => $categoryId,
            'title' => 'Tantangan Mundur',
            'description' => 'Mundur',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'reduction_target' => 20,
            'reward_points' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('challenge_user')->insert([
            [
                'user_id' => $peserta->id,
                'challenge_id' => $cAktif,
                'status' => 'aktif',
                'progress' => 40.0000,
                'joined_at' => now()->subDays(3),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $peserta->id,
                'challenge_id' => $cMundur,
                'status' => 'mundur',
                'progress' => 100.0000,
                'joined_at' => now()->subDays(3),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $res = $this->actingAs($this->user)->getJson('/api/papan-peringkat?periode=semua&urut=penurunan');
        $res->assertStatus(200);

        $barisPeserta = collect($res->json('data'))->firstWhere('user_id', $peserta->id);
        $this->assertNotNull($barisPeserta);
        $this->assertEquals(40.0, $barisPeserta['penurunan']);
    }

    /**
     * SCRUM-24 #4: Respons JSON /api/papan-peringkat menyertakan field bingkai.
     */
    public function test_api_papan_peringkat_menyertakan_field_bingkai(): void
    {
        Cache::flush();

        $res = $this->actingAs($this->user)->getJson('/api/papan-peringkat');
        $res->assertStatus(200);
        $res->assertJsonStructure([
            'periode',
            'urut',
            'data' => [
                '*' => ['peringkat', 'user_id', 'nama', 'foto', 'poin', 'streak', 'penurunan', 'bingkai'],
            ],
            'saya' => ['peringkat', 'poin', 'streak', 'penurunan', 'bingkai'],
            'total_peserta',
        ]);
    }

    /**
     * Catatan Lanjutan SCRUM-24 #2: Ketika pengguna memiliki bingkai lencana aktif
     * (badge_user.frame_active = true), metadata bingkai tampil lengkap pada API dan Blade.
     */
    public function test_bingkai_avatar_aktif_tampil_di_api_dan_halaman_papan_peringkat(): void
    {
        Cache::flush();

        $badgeId = DB::table('badges')->insertGetId([
            'name' => 'Pejuang Hijau',
            'description' => 'Lencana dengan bingkai aktif untuk uji papan peringkat.',
            'icon' => 'daun',
            'type' => 'poin',
            'required_value' => 100,
            'is_active' => true,
            'frame_style' => 'cincin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('badge_user')->insert([
            'user_id' => $this->user->id,
            'badge_id' => $badgeId,
            'earned_at' => now(),
            'frame_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Verifikasi lewat API JSON
        $apiRes = $this->actingAs($this->user)->getJson('/api/papan-peringkat');
        $apiRes->assertStatus(200);
        $apiRes->assertJsonPath('saya.bingkai.id', $badgeId);
        $apiRes->assertJsonPath('saya.bingkai.nama', 'Pejuang Hijau');
        $apiRes->assertJsonPath('saya.bingkai.gaya', 'cincin');

        $barisSaya = collect($apiRes->json('data'))->firstWhere('user_id', $this->user->id);
        $this->assertNotNull($barisSaya);
        $this->assertSame($badgeId, $barisSaya['bingkai']['id']);

        // Verifikasi lewat Blade halaman /papan-peringkat dan /profil
        $webRes = $this->actingAs($this->user)->get('/papan-peringkat');
        $webRes->assertStatus(200);
        $webRes->assertSee('data-bingkai="' . $badgeId . '"', false);

        $profilRes = $this->actingAs($this->user)->get('/profil');
        $profilRes->assertStatus(200);
        $profilRes->assertSee('data-bingkai="' . $badgeId . '"', false);
    }

    /**
     * Memastikan kontrol paginasi tampil dan halaman 2 mengembalikan peserta berikutnya.
     */
    public function test_paginasi_papan_peringkat_menampilkan_navigasi_dan_halaman_kedua(): void
    {
        Cache::flush();

        // Buat 11 peserta tambahan (total 12 peserta aktif termasuk $this->user)
        for ($i = 1; $i <= 11; $i++) {
            User314::factory()->create([
                'role_id' => $this->user->role_id,
                'name' => "Peserta Paginasi {$i}",
                'is_active' => true,
                'points' => 1000 - ($i * 10),
            ]);
        }

        $resHal1 = $this->actingAs($this->user)->get('/papan-peringkat?periode=semua&urut=poin&halaman=1');
        $resHal1->assertStatus(200);
        $resHal1->assertSee('Halaman 1 dari 2');

        $resHal2 = $this->actingAs($this->user)->get('/papan-peringkat?periode=semua&urut=poin&halaman=2');
        $resHal2->assertStatus(200);
        $resHal2->assertSee('Halaman 2 dari 2');
    }

    /**
     * Memastikan aturan tie-breaker: poin sama diurutkan berdasarkan streak tertinggi.
     */
    public function test_urutan_tie_breaker_poin_sama_berdasarkan_streak_tertinggi(): void
    {
        Cache::flush();

        $streakRendah = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Streak Rendah',
            'is_active' => true,
            'points' => 500,
            'streak_count' => 2,
        ]);

        $streakTinggi = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Streak Tinggi',
            'is_active' => true,
            'points' => 500,
            'streak_count' => 14,
        ]);

        $res = $this->actingAs($this->user)->getJson('/api/papan-peringkat?periode=semua&urut=poin');
        $res->assertStatus(200);

        $data = collect($res->json('data'));
        $peringkatTinggi = $data->firstWhere('user_id', $streakTinggi->id)['peringkat'];
        $peringkatRendah = $data->firstWhere('user_id', $streakRendah->id)['peringkat'];

        $this->assertLessThan($peringkatRendah, $peringkatTinggi);
    }

    /**
     * Regresi paginasi 10 konsisten: 25 peserta -> SSR halaman 1 "Halaman 1 dari 3",
     * API halaman=2 mengembalikan peringkat #11-#20 dengan total_halaman = 3 dan total_peserta = 25.
     */
    public function test_api_halaman_kedua_mulai_dari_peringkat_sebelas_dan_sinkron_dengan_render_awal(): void
    {
        Cache::flush();

        // 24 peserta tambahan + $this->user = 25 peserta aktif
        for ($i = 1; $i <= 24; $i++) {
            User314::factory()->create([
                'role_id' => $this->user->role_id,
                'name' => "Peserta Urut {$i}",
                'is_active' => true,
                'points' => 2500 - ($i * 50),
            ]);
        }

        $renderAwal = $this->actingAs($this->user)->get('/papan-peringkat?periode=semua&urut=poin&halaman=1');
        $renderAwal->assertStatus(200);
        $renderAwal->assertSee('Halaman 1 dari 3');

        $apiHal2 = $this->actingAs($this->user)->getJson('/api/papan-peringkat?periode=semua&urut=poin&halaman=2');
        $apiHal2->assertStatus(200);
        $apiHal2->assertJsonPath('halaman', 2);
        $apiHal2->assertJsonPath('total_halaman', 3);
        $apiHal2->assertJsonPath('total_peserta', 25);

        $dataHal2 = $apiHal2->json('data');
        $this->assertCount(10, $dataHal2);
        $this->assertSame(11, $dataHal2[0]['peringkat']);
        $this->assertSame(20, $dataHal2[9]['peringkat']);
    }

    /**
     * Memastikan API menyertakan podium_html berisi 3 besar sesuai periode yang dipilih.
     */
    public function test_api_menyertakan_podium_tiga_besar_sesuai_periode(): void
    {
        Cache::flush();

        $juara1 = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Juara Satu Mingguan',
            'is_active' => true,
            'points' => 900,
        ]);
        $juara2 = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Juara Dua Mingguan',
            'is_active' => true,
            'points' => 700,
        ]);
        $juara3 = User314::factory()->create([
            'role_id' => $this->user->role_id,
            'name' => 'Juara Tiga Mingguan',
            'is_active' => true,
            'points' => 500,
        ]);

        DB::table('point_logs')->insert([
            ['user_id' => $juara1->id, 'points' => 900, 'reason' => 'Mingguan 1', 'created_at' => now()->subDay()],
            ['user_id' => $juara2->id, 'points' => 700, 'reason' => 'Mingguan 2', 'created_at' => now()->subDay()],
            ['user_id' => $juara3->id, 'points' => 500, 'reason' => 'Mingguan 3', 'created_at' => now()->subDay()],
        ]);

        $res = $this->actingAs($this->user)->getJson('/api/papan-peringkat?periode=minggu&urut=poin');
        $res->assertStatus(200);

        $podiumHtml = (string) $res->json('podium_html');
        $this->assertStringContainsString('wadah-podium', $podiumHtml);
        $this->assertStringContainsString('Juara Satu Mingguan', $podiumHtml);
        $this->assertStringContainsString('Juara Tiga Mingguan', $podiumHtml);
    }
}
