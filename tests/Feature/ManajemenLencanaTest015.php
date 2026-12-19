<?php

namespace Tests\Feature;

use App\Models\Activitie221;
use App\Models\Badge015;
use App\Models\BadgeMilestone015;
use App\Models\Category;
use App\Models\Challenge015;
use App\Notifications\LencanaTerbuka015;
use App\Services\PenghitungKemajuanTantangan015;
use App\Models\User314;
use App\Services\PemeriksaSyaratLencana015;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// PBI-13 Manajemen Lencana (KF-14) - Modul Gamifikasi (Man-015).
class ManajemenLencanaTest015 extends TestCase
{
    use RefreshDatabase;

    private User314 $admin;

    private User314 $pengguna;

    protected function setUp(): void
    {
        parent::setUp();
        // 23 November 2026, pukul 09.00 WIB
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00', 'Asia/Jakarta'));

        $peranAdmin = Role::firstOrCreate(['name' => 'administrator', 'guard_name' => 'web']);
        $peranPengguna = Role::firstOrCreate(['name' => 'pengguna', 'guard_name' => 'web']);

        $this->admin = User314::factory()->create(['role_id' => $peranAdmin->id]);
        $this->admin->assignRole('administrator');

        $this->pengguna = User314::factory()->create(['role_id' => $peranPengguna->id]);
        $this->pengguna->assignRole('pengguna');
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + [
            'name' => 'Pengumpul Poin',
            'description' => 'Kumpulkan 500 poin.',
            'icon' => 'piala',
            'type' => 'poin',
            'required_value' => '500',
            'is_active' => '1',
        ];
    }

    private function lencana(array $ubah = []): Badge015
    {
        return Badge015::create($ubah + [
            'name' => 'Langkah Pertama',
            'description' => 'Kumpulkan 50 poin pertamamu.',
            'icon' => 'bintang',
            'type' => 'poin',
            'required_value' => 50,
            'is_active' => true,
        ]);
    }

    // --- Akses -------------------------------------------------------------------------------

    public function test_tamu_dipantulkan_ke_halaman_masuk(): void
    {
        $this->get(route('lencana.index'))->assertRedirect(route('auth.masuk'));
        $this->get(route('lencana.galeri'))->assertRedirect(route('auth.masuk'));
    }

    public function test_pengguna_biasa_tidak_boleh_membuka_pengelolaan_lencana(): void
    {
        $this->actingAs($this->pengguna)->get(route('lencana.index'))->assertForbidden();
    }

    public function test_administrator_dapat_membuka_pengelolaan_lencana(): void
    {
        $this->lencana();

        $this->actingAs($this->admin)->get(route('lencana.index'))
            ->assertOk()
            ->assertSee('Langkah Pertama');
    }

    // --- Menolak ketika aturan dilanggar -----------------------------------------------------

    public function test_menolak_ketika_name_kosong(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => '']))
            ->assertSessionHasErrors(['name' => 'Nama lencana wajib diisi.']);

        $this->assertDatabaseCount('badges', 0);
    }

    public function test_menolak_ketika_type_kosong(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['type' => '']))
            ->assertSessionHasErrors(['type' => 'Jenis syarat wajib dipilih.']);

        $this->assertDatabaseCount('badges', 0);
    }

    public function test_menolak_ketika_required_value_kosong(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['required_value' => '']))
            ->assertSessionHasErrors(['required_value' => 'Angka syarat wajib diisi.']);

        $this->assertDatabaseCount('badges', 0);
    }

    public function test_menolak_ketika_icon_kosong(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['icon' => '']))
            ->assertSessionHasErrors(['icon' => 'Ikon lencana wajib dipilih.']);

        $this->assertDatabaseCount('badges', 0);
    }

    public function test_menolak_jenis_syarat_yang_tidak_dikenali(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['type' => 'poinn']))
            ->assertSessionHasErrors('type');

        $this->assertDatabaseCount('badges', 0);
    }

    // --- CRUD --------------------------------------------------------------------------------

    public function test_menambah_lencana_baru(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['required_value' => '500,5']))
            ->assertRedirect(route('lencana.index'))
            ->assertSessionHas('sukses', 'Lencana ditambahkan.');

        $this->assertDatabaseHas('badges', [
            'name' => 'Pengumpul Poin',
            'type' => 'poin',
            'required_value' => 500.5,
            'is_active' => true,
        ]);
    }

    public function test_mengubah_syarat_lencana(): void
    {
        $lencana = $this->lencana();

        $this->actingAs($this->admin)
            ->put(route('lencana.update', $lencana), $this->isian([
                'name' => 'Langkah Pertama',
                'required_value' => '75',
            ]))
            ->assertRedirect(route('lencana.index'))
            ->assertSessionHas('sukses', 'Syarat lencana diperbarui.');

        $this->assertDatabaseHas('badges', ['id' => $lencana->id, 'required_value' => 75]);
    }

    public function test_menonaktifkan_dan_mengaktifkan_lencana(): void
    {
        $lencana = $this->lencana();

        $this->actingAs($this->admin)->patch(route('lencana.status', $lencana))
            ->assertSessionHas('sukses', 'Lencana dijadikan draf.');
        $this->assertDatabaseHas('badges', ['id' => $lencana->id, 'is_active' => false]);

        $this->actingAs($this->admin)->patch(route('lencana.status', $lencana))
            ->assertSessionHas('sukses', 'Lencana ditayangkan.');
        $this->assertDatabaseHas('badges', ['id' => $lencana->id, 'is_active' => true]);
    }

    public function test_lencana_yang_belum_diraih_dapat_dihapus(): void
    {
        $lencana = $this->lencana();

        $this->actingAs($this->admin)->delete(route('lencana.destroy', $lencana))
            ->assertSessionHas('sukses', 'Lencana dihapus.');

        $this->assertDatabaseMissing('badges', ['id' => $lencana->id]);
    }

    // --- Kriteria selesai --------------------------------------------------------------------

    public function test_memastikan_lencana_yang_pernah_diraih_tidak_dapat_dihapus_permanen(): void
    {
        $lencana = $this->lencana();
        $this->pengguna->update(['points' => 50]);
        app(PemeriksaSyaratLencana015::class)->periksa($this->pengguna);

        $this->assertDatabaseCount('badge_user', 1);

        $this->actingAs($this->admin)->delete(route('lencana.destroy', $lencana))
            ->assertSessionHas('galat', 'Lencana ini sudah diraih 1 pengguna. Jadikan draf saja.');

        $this->assertDatabaseHas('badges', ['id' => $lencana->id]);
    }

    public function test_memastikan_lencana_otomatis_diberikan_ketika_syaratnya_terpenuhi(): void
    {
        $lencana = $this->lencana(['required_value' => 50]);
        $this->pengguna->update(['points' => 50]);

        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))->assertOk();

        $this->assertDatabaseHas('badge_user', [
            'user_id' => $this->pengguna->id,
            'badge_id' => $lencana->id,
        ]);
    }

    public function test_memastikan_tidak_muncul_baris_ganda_pada_badge_user(): void
    {
        $this->lencana(['required_value' => 50]);
        $this->pengguna->update(['points' => 50]);

        $pemeriksa = app(PemeriksaSyaratLencana015::class);

        // Pemeriksaan dijalankan tiga kali, seperti pengguna membuka galerinya berulang kali.
        $pemeriksa->periksa($this->pengguna);
        $pemeriksa->periksa($this->pengguna->fresh());
        $pemeriksa->periksa($this->pengguna->fresh());

        $this->assertDatabaseCount('badge_user', 1);
    }

    public function test_kunci_unik_menolak_baris_ganda_meski_ditulis_langsung(): void
    {
        $lencana = $this->lencana();
        $baris = [
            'user_id' => $this->pengguna->id,
            'badge_id' => $lencana->id,
            'earned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('badge_user')->insert($baris);
        // insertOrIgnore, bukan insert: baris kedua ditolak kunci unik tanpa melemparkan galat.
        DB::table('badge_user')->insertOrIgnore($baris);

        $this->assertDatabaseCount('badge_user', 1);
    }

    // --- Kasus batas -------------------------------------------------------------------------

    public function test_syarat_diturunkan_membuat_lencana_langsung_diraih(): void
    {
        $lencana = $this->lencana(['required_value' => 1000]);
        $this->pengguna->update(['points' => 100]);

        $pemeriksa = app(PemeriksaSyaratLencana015::class);
        $pemeriksa->periksa($this->pengguna);
        $this->assertDatabaseCount('badge_user', 0);

        $lencana->update(['required_value' => 50]);
        $pemeriksa->periksa($this->pengguna->fresh());

        $this->assertDatabaseHas('badge_user', [
            'user_id' => $this->pengguna->id,
            'badge_id' => $lencana->id,
        ]);
    }

    public function test_syarat_dinaikkan_tidak_mencabut_lencana_yang_sudah_diraih(): void
    {
        $lencana = $this->lencana(['required_value' => 50]);
        $this->pengguna->update(['points' => 50]);

        $pemeriksa = app(PemeriksaSyaratLencana015::class);
        $pemeriksa->periksa($this->pengguna);
        $this->assertDatabaseCount('badge_user', 1);

        $lencana->update(['required_value' => 5000]);
        $pemeriksa->periksa($this->pengguna->fresh());

        $this->assertDatabaseCount('badge_user', 1);
    }

    public function test_lencana_nonaktif_tidak_diberikan_tetapi_tetap_terlihat_oleh_peraihnya(): void
    {
        $lencana = $this->lencana(['required_value' => 50]);
        $this->pengguna->update(['points' => 50]);

        $pemeriksa = app(PemeriksaSyaratLencana015::class);
        $pemeriksa->periksa($this->pengguna);

        // Pengguna lain yang syaratnya juga terpenuhi tidak lagi mendapat lencana nonaktif.
        $lencana->update(['is_active' => false]);
        $orangLain = User314::factory()->create(['points' => 500]);
        $pemeriksa->periksa($orangLain);

        $this->assertDatabaseCount('badge_user', 1);

        // Tetapi yang sudah meraihnya masih melihatnya di galerinya.
        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))
            ->assertOk()
            ->assertSee('Langkah Pertama');

        // Sementara bagi yang belum, lencana itu hilang dari galeri.
        $this->actingAs($orangLain)->get(route('lencana.galeri'))
            ->assertOk()
            ->assertDontSee('Langkah Pertama');
    }

    public function test_galeri_pengguna_baru_menampilkan_seluruh_lencana_dalam_keadaan_terkunci(): void
    {
        $this->lencana(['name' => 'Langkah Pertama', 'required_value' => 50]);
        $this->lencana(['name' => 'Tujuh Hari Lurus', 'type' => 'runtutan', 'required_value' => 7, 'icon' => 'api']);

        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))
            ->assertOk()
            ->assertSee('Langkah Pertama')
            ->assertSee('Tujuh Hari Lurus')
            ->assertSee('Terkunci, belum ada tahap')
            ->assertSee('0 dari 50 poin')
            ->assertSee('Tinggal 13 poin lagi ke Langkah Pertama I');

        $this->assertDatabaseCount('badge_user', 0);
    }

    public function test_galeri_menampilkan_jalur_tahap_dan_perayaannya_hanya_sekali(): void
    {
        $this->lencana(['name' => 'Pencatat Rajin', 'type' => 'aktivitas', 'required_value' => 8, 'icon' => 'buku']);
        $this->catatAktivitas(4);

        $pertama = $this->actingAs($this->pengguna)->get(route('lencana.galeri'))->assertOk();
        $pertama->assertSee('Perak, 2 dari 4 tahap')
            ->assertSee('<h3 class="ct-lencana__nama">Pencatat Rajin II</h3>', false)
            ->assertSee('data-tahap-baru', false)
            ->assertSee('ct-jalur__titik--baru', false)
            ->assertSee('Kamu meraih Pencatat Rajin II (Perak).')
            ->assertSee('<strong>+10 poin</strong> masuk ke akunmu.', false);

        // Muat ulang: tahapnya tetap terlihat, perayaannya tidak diulang.
        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))->assertOk()
            ->assertSee('Perak, 2 dari 4 tahap')
            ->assertDontSee('data-tahap-baru', false)
            ->assertDontSee('ct-jalur__titik--baru', false);
    }

    public function test_kartu_admin_dan_formulir_menampilkan_pembagian_tahap(): void
    {
        $this->lencana(['name' => 'Pencatat Rajin', 'type' => 'aktivitas', 'required_value' => 25, 'icon' => 'buku']);

        $this->actingAs($this->admin)->get(route('lencana.index'))->assertOk()
            // Tabel: deretan tahap beserta warnanya, dibacakan lewat aria-label.
            ->assertSee('Tahap: Perunggu 7 aktivitas, Perak 13 aktivitas, Emas 19 aktivitas, Zamrud 25 aktivitas')
            // Formulir ubah: empat baris tahap terisi, ringkasannya menyebut syarat penuh.
            ->assertSee('name="tiers[3][ambang]"', false)
            ->assertSee('Syarat penuh 25 aktivitas tercatat.');
    }

    public function test_kemajuan_dihitung_dari_aktivitas_dan_emisi_yang_tercatat(): void
    {
        $this->lencana(['name' => 'Pencatat Rajin', 'type' => 'aktivitas', 'required_value' => 4, 'icon' => 'buku']);

        $kategori = DB::table('categories')->insertGetId(['name' => 'Listrik', 'is_active' => true]);
        $faktor = DB::table('emission_factors')->insertGetId([
            'category_id' => $kategori, 'name' => 'Listrik PLN', 'unit' => 'kWh',
            'factor_value' => 0.681, 'is_active' => true,
        ]);

        foreach ([1, 2] as $hari) {
            DB::table('activities')->insert([
                'user_id' => $this->pengguna->id, 'emission_factor_id' => $faktor,
                'amount' => 1, 'emission' => 12.5, 'activity_date' => "2026-11-0{$hari}",
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $capaian = app(PemeriksaSyaratLencana015::class)->capaian($this->pengguna);

        $this->assertSame(2.0, $capaian['aktivitas']);
        $this->assertSame(25.0, $capaian['emisi']);

        // Dua dari empat aktivitas: setengah jalan, jadi batang kemajuannya 50 persen.
        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))
            ->assertOk()
            ->assertSee('2 dari 4 aktivitas tercatat');
    }

    public function test_nama_lencana_tidak_boleh_kembar(): void
    {
        $this->lencana();

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => 'Langkah Pertama']))
            ->assertSessionHasErrors(['name' => 'Sudah ada lencana dengan nama ini.']);

        $this->assertDatabaseCount('badges', 1);
    }

    // --- Perbaikan tinjauan PM ---------------------------------------------------------------

    public function test_menolak_nama_lebih_dari_delapan_puluh_karakter(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => str_repeat('a', 81)]))
            ->assertSessionHasErrors(['name' => 'Nama lencana maksimal 80 karakter.']);

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => str_repeat('a', 80)]))
            ->assertSessionHasNoErrors();
    }

    // Tantangan 1-14 Nov yang sudah lewat, beserta keikutsertaan pengguna dengan status tertentu.
    private function tantanganDiikuti(string $status, int $poin = 0): Challenge015
    {
        $kategori = Category::firstOrCreate(['code' => 'transportasi'], ['name' => 'Transportasi', 'is_active' => true]);

        $tantangan = Challenge015::create([
            'category_id' => $kategori->id, 'title' => 'Tantangan '.uniqid(), 'start_date' => '2026-11-01',
            'end_date' => '2026-11-14', 'reduction_target' => 10, 'reward_points' => $poin,
        ]);

        DB::table('challenge_user')->insert([
            'challenge_id' => $tantangan->id, 'user_id' => $this->pengguna->id, 'status' => $status,
            'progress' => 0, 'joined_at' => Carbon::parse('2026-11-01 07:00', 'Asia/Jakarta'),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $tantangan;
    }

    public function test_jenis_tantangan_hanya_menghitung_tantangan_yang_selesai(): void
    {
        $this->tantanganDiikuti('selesai');
        $this->tantanganDiikuti('gagal');
        $this->tantanganDiikuti('mundur');

        $capaian = app(PemeriksaSyaratLencana015::class)->capaian($this->pengguna);
        $this->assertSame(1.0, $capaian['tantangan']);

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => 'Penantang', 'type' => 'tantangan', 'required_value' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertCount(1, app(PemeriksaSyaratLencana015::class)->periksa($this->pengguna));
    }

    public function test_lencana_diberikan_otomatis_saat_tantangan_selesai_tanpa_membuka_galeri(): void
    {
        $lencana = $this->lencana(['name' => 'Penantang Pertama', 'type' => 'tantangan', 'required_value' => 1]);

        // Hadiah 0 poin: lencana tantangan tetap harus terbuka walau tidak ada poin yang dibayar.
        $tantangan = $this->tantanganDiikuti('berjalan');
        $kategoriId = $tantangan->category_id;
        $faktor = (int) DB::table('emission_factors')->insertGetId([
            'category_id' => $kategoriId, 'name' => 'Motor', 'unit' => 'km', 'factor_value' => 0.1,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        // 5 kg/hari sebelum, 2 kg/hari selama = turun 60%, melewati target 10%.
        foreach (range(1, 14) as $i) {
            foreach ([[Carbon::parse('2026-11-01')->subDays($i), 5], [Carbon::parse('2026-11-01')->addDays($i - 1), 2]] as [$tgl, $emisi]) {
                DB::table('activities')->insert([
                    'user_id' => $this->pengguna->id, 'emission_factor_id' => $faktor, 'amount' => 1,
                    'emission' => $emisi, 'activity_date' => $tgl->toDateString(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        $this->artisan('tantangan:hitung-kemajuan')->assertSuccessful();

        $this->assertTrue(DB::table('badge_user')->where('user_id', $this->pengguna->id)->where('badge_id', $lencana->id)->exists());
    }

    public function test_lencana_diberikan_otomatis_saat_aktivitas_dicatat(): void
    {
        $lencana = $this->lencana(['name' => 'Pencatat Pertama', 'type' => 'aktivitas', 'required_value' => 1]);

        $kategori = Category::create(['name' => 'Listrik', 'code' => 'listrik', 'is_active' => true]);
        $faktor = (int) DB::table('emission_factors')->insertGetId([
            'category_id' => $kategori->id, 'name' => 'PLN', 'unit' => 'kWh', 'factor_value' => 0.8,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Lewat model Eloquent milik modul Pencatatan, sama seperti controller PBI-04 menyimpannya.
        Activitie221::create([
            'user_id' => $this->pengguna->id, 'emission_factor_id' => $faktor, 'amount' => 2,
            'emission' => 1.6, 'activity_date' => '2026-11-23',
        ]);

        $this->assertTrue(DB::table('badge_user')->where('user_id', $this->pengguna->id)->where('badge_id', $lencana->id)->exists());
    }

    public function test_lencana_baru_dikabarkan_di_lonceng_sekali_dan_dirayakan_sekali_di_galeri(): void
    {
        $this->pengguna->forceFill(['points' => 100])->save();
        $this->lencana();

        $pemeriksa = app(PemeriksaSyaratLencana015::class);
        $pemeriksa->periksa($this->pengguna);
        $pemeriksa->periksa($this->pengguna); // pemeriksaan kedua tidak boleh mengabari ulang

        $kabar = $this->pengguna->notifications()->where('type', LencanaTerbuka015::class)->get();
        $this->assertCount(1, $kabar);
        $this->assertSame('Lencana Baru', $kabar->first()->data['judul']);

        // Diberikan di belakang layar, tetapi modal perayaan tetap muncul saat galeri dibuka.
        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))
            ->assertOk()
            ->assertSee('Lencana baru terbuka');

        // Kunjungan berikutnya: kabar sudah terbaca, modal tidak muncul lagi.
        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))
            ->assertOk()
            ->assertDontSee('Lencana baru terbuka');
    }

    public function test_sapuan_harian_memberi_lencana_runtutan_yang_berubah_dari_modul_lain(): void
    {
        $lencana = $this->lencana(['name' => 'Tujuh Hari Lurus', 'type' => 'runtutan', 'required_value' => 7]);
        $this->pengguna->forceFill(['streak_count' => 7])->save();

        $this->artisan('lencana:periksa')
            ->expectsOutputToContain('diberikan: 1')
            ->assertSuccessful();

        $this->assertTrue(DB::table('badge_user')->where('user_id', $this->pengguna->id)->where('badge_id', $lencana->id)->exists());
    }

    // --- Tahapan lencana ---------------------------------------------------------------------

    private function pemeriksa(): PemeriksaSyaratLencana015
    {
        return app(PemeriksaSyaratLencana015::class);
    }

    // Catatan aktivitas langsung ke tabel, tanpa lewat model Pencatatan, supaya listener
    // eloquent.saved tidak ikut memeriksa: yang diuji di sini adalah periksa() itu sendiri.
    // --- Musim berlaku ---------------------------------------------------------------------
    // Hari ini di tes: Senin 23 November 2026, 09.00 WIB.

    private function lencanaMusim(string $mulai, string $selesai, array $ubah = []): Badge015
    {
        return $this->lencana($ubah + [
            'name' => 'Desember Hijau',
            'type' => 'aktivitas',
            'required_value' => 4,
            'icon' => 'daun',
            'starts_at' => $mulai,
            'ends_at' => $selesai,
        ]);
    }

    public function test_menolak_musim_yang_hanya_diisi_sebelah_atau_terbalik(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['starts_at' => '2026-12-01']))
            ->assertSessionHasErrors(['ends_at' => 'Isi juga tanggal selesai musim, atau pilih Permanen.']);

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['starts_at' => '2026-12-10', 'ends_at' => '2026-12-01']))
            ->assertSessionHasErrors(['ends_at' => 'Tanggal selesai musim tidak boleh sebelum tanggal mulainya.']);

        $this->assertDatabaseCount('badges', 0);
    }

    public function test_admin_menyimpan_lencana_bermusim_dan_permanen(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => 'Desember Hijau', 'starts_at' => '2026-12-01', 'ends_at' => '2026-12-31']))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => 'Selamanya']))
            ->assertSessionHasNoErrors();

        $musim = Badge015::where('name', 'Desember Hijau')->first();
        $this->assertSame('2026-12-01', $musim->starts_at->toDateString());
        $this->assertSame('1 Des–31 Des 2026', $musim->musimTerbaca());
        $this->assertSame('Permanen', Badge015::where('name', 'Selamanya')->first()->musimTerbaca());
    }

    public function test_status_musim_dihitung_dari_tanggal_hari_ini(): void
    {
        $this->assertSame('permanen', $this->lencana()->statusMusim());
        $this->assertSame('akan-datang', $this->lencanaMusim('2026-12-01', '2026-12-31', ['name' => 'A'])->statusMusim());
        $this->assertSame('berjalan', $this->lencanaMusim('2026-11-23', '2026-11-23', ['name' => 'B'])->statusMusim());
        $this->assertSame('selesai', $this->lencanaMusim('2026-11-01', '2026-11-22', ['name' => 'C'])->statusMusim());

        $this->assertSame('28 Des 2026–3 Jan 2027',
            $this->lencanaMusim('2026-12-28', '2027-01-03', ['name' => 'D'])->musimTerbaca());
        $this->assertSame('Berakhir 30 Nov, 7 hari lagi',
            $this->lencanaMusim('2026-11-20', '2026-11-30', ['name' => 'E'])->sisaMusimTerbaca());
    }

    public function test_musim_yang_belum_mulai_atau_sudah_selesai_tidak_memberi_lencana_maupun_tahap(): void
    {
        $this->lencanaMusim('2026-12-01', '2026-12-31', ['name' => 'Belum Mulai']);
        $this->lencanaMusim('2026-11-01', '2026-11-22', ['name' => 'Sudah Lewat']);
        $this->catatAktivitas(8, '2026-11-20');
        $this->catatAktivitas(8, '2026-11-23');

        app(PemeriksaSyaratLencana015::class)->periksa($this->pengguna);

        $this->assertDatabaseCount('badge_user', 0);
        $this->assertDatabaseCount('badge_milestones', 0);
        $this->assertSame(0, $this->poinPengguna());
    }

    public function test_capaian_lencana_musim_hanya_menghitung_aktivitas_di_dalam_musimnya(): void
    {
        // Pengguna lama dengan 10 aktivitas sebelum musim: lencana event tidak langsung terbuka.
        $musim = $this->lencanaMusim('2026-11-21', '2026-11-30');
        $this->catatAktivitas(10, '2026-11-15');
        $this->catatAktivitas(2, '2026-11-22');

        app(PemeriksaSyaratLencana015::class)->periksa($this->pengguna);

        $this->assertDatabaseCount('badge_user', 0);
        // Dua aktivitas di dalam musim: tahap 1 (1) dan tahap 2 (2) dari ambang 1, 2, 3, 4.
        $this->assertSame(2, BadgeMilestone015::where('badge_id', $musim->id)->count());

        $this->catatAktivitas(2, '2026-11-23');
        app(PemeriksaSyaratLencana015::class)->periksa($this->pengguna);

        $this->assertDatabaseHas('badge_user', ['user_id' => $this->pengguna->id, 'badge_id' => $musim->id]);
    }

    public function test_lencana_poin_bermusim_hanya_menghitung_poin_yang_masuk_selama_musim(): void
    {
        $this->pengguna->update(['points' => 500]);
        DB::table('point_logs')->insert([
            ['user_id' => $this->pengguna->id, 'points' => 400, 'reason' => 'Lama', 'created_at' => Carbon::parse('2026-11-10 10:00', 'Asia/Jakarta')->utc()],
            // 00.30 WIB tanggal 21 = 17.30 UTC tanggal 20: tetap terhitung di dalam musim.
            ['user_id' => $this->pengguna->id, 'points' => 60, 'reason' => 'Baru', 'created_at' => Carbon::parse('2026-11-21 00:30', 'Asia/Jakarta')->utc()],
        ]);
        $musim = $this->lencanaMusim('2026-11-21', '2026-11-30', ['type' => 'poin', 'required_value' => 100]);

        $capaian = app(PemeriksaSyaratLencana015::class)->capaianUntuk(
            $this->pengguna, $musim, app(PemeriksaSyaratLencana015::class)->capaian($this->pengguna));

        $this->assertSame(60.0, $capaian['poin']);
        app(PemeriksaSyaratLencana015::class)->periksa($this->pengguna);
        $this->assertDatabaseCount('badge_user', 0);
    }

    public function test_galeri_menyembunyikan_musim_yang_belum_mulai_dan_menampilkan_sisa_musim(): void
    {
        $this->lencanaMusim('2026-12-01', '2026-12-31', ['name' => 'Belum Mulai']);
        $this->lencanaMusim('2026-11-20', '2026-11-30', ['name' => 'Sedang Jalan']);

        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))->assertOk()
            ->assertDontSee('Belum Mulai')
            ->assertSee('Sedang Jalan')
            ->assertViewHas('daftar', fn ($daftar) => $daftar->firstWhere('lencana.name', 'Sedang Jalan')['musim']
                === 'Berakhir 30 Nov, 7 hari lagi');
    }

    public function test_ringkasan_pengguna_menghitung_peraih_dan_yang_sedang_menuju(): void
    {
        $lencana = $this->lencana(['type' => 'aktivitas', 'required_value' => 8, 'name' => 'Pencatat']);
        $kosong = $this->lencana(['name' => 'Belum Ada']);
        $lain = User314::factory()->create(['role_id' => $this->pengguna->role_id]);
        $ketiga = User314::factory()->create(['role_id' => $this->pengguna->role_id]);

        // Peraih: punya baris tahap dan badge_user; tidak boleh terhitung dua kali sebagai "menuju".
        DB::table('badge_user')->insert(['user_id' => $this->pengguna->id, 'badge_id' => $lencana->id, 'earned_at' => now()]);
        foreach ([[$this->pengguna->id, 1], [$this->pengguna->id, 2], [$lain->id, 1], [$lain->id, 2], [$ketiga->id, 1]] as [$id, $tahap]) {
            DB::table('badge_milestones')->insert(['user_id' => $id, 'badge_id' => $lencana->id, 'tahap' => $tahap, 'points' => 5, 'reached_at' => now()]);
        }

        $ringkasan = app(PemeriksaSyaratLencana015::class)->ringkasanPengguna(Badge015::all());

        $this->assertSame(['meraih' => 1, 'menuju' => 2], $ringkasan[$lencana->id]);
        $this->assertSame(['meraih' => 0, 'menuju' => 0], $ringkasan[$kosong->id]);
    }

    public function test_halaman_pengguna_lencana_menampilkan_peraih_dan_yang_sedang_menuju(): void
    {
        $lencana = $this->lencana(['type' => 'aktivitas', 'required_value' => 8, 'name' => 'Pencatat']);
        $lain = User314::factory()->create(['role_id' => $this->pengguna->role_id, 'name' => 'Rani Menuju']);
        $this->pengguna->update(['name' => 'Budi Peraih']);
        DB::table('badge_user')->insert(['user_id' => $this->pengguna->id, 'badge_id' => $lencana->id, 'earned_at' => now()]);
        DB::table('badge_milestones')->insert(['user_id' => $lain->id, 'badge_id' => $lencana->id, 'tahap' => 3, 'points' => 5, 'reached_at' => now()]);

        $this->actingAs($this->pengguna)->get(route('lencana.pengguna', $lencana))->assertForbidden();

        $this->actingAs($this->admin)->get(route('lencana.pengguna', $lencana))->assertOk()
            ->assertViewHas('peraih', fn ($peraih) => $peraih->pluck('name')->all() === ['Budi Peraih'])
            ->assertViewHas('menuju', fn ($menuju) => $menuju->pluck('name')->all() === ['Rani Menuju']
                && (int) $menuju->first()->tahap === 3);
    }

    public function test_lencana_musim_selesai_dibekukan_sampai_musimnya_diperpanjang(): void
    {
        $lencana = $this->lencanaMusim('2026-11-01', '2026-11-22', ['name' => 'Sudah Lewat']);

        // Mengubah syarat tanpa memperpanjang musim ditolak.
        $this->actingAs($this->admin)
            ->put(route('lencana.update', $lencana), $this->isian([
                'name' => 'Sudah Lewat', 'required_value' => '1', 'starts_at' => '2026-11-01', 'ends_at' => '2026-11-22',
            ]))
            ->assertRedirect(route('lencana.index'))
            ->assertSessionHas('galat');
        $this->assertSame(4.0, (float) $lencana->fresh()->required_value);

        // Perpanjangan ke tanggal lampau ditolak, ke tanggal mendatang diterima.
        $this->actingAs($this->admin)
            ->patch(route('lencana.perpanjang', $lencana), ['ends_at' => '2026-11-22'])
            ->assertSessionHasErrors(['ends_at' => 'Tanggal selesai baru harus hari ini atau sesudahnya.']);
        $this->actingAs($this->admin)
            ->patch(route('lencana.perpanjang', $lencana), ['ends_at' => '2026-12-07'])
            ->assertRedirect(route('lencana.index'));

        $this->assertSame('berjalan', $lencana->fresh()->statusMusim());
        $this->assertSame(4.0, (float) $lencana->fresh()->required_value);
    }

    public function test_pengelolaan_memisahkan_lencana_tayang_dan_draf(): void
    {
        $this->lencana(['name' => 'Permanen Satu']);
        $this->lencanaMusim('2026-12-01', '2026-12-31', ['name' => 'Akan Datang']);
        // Musim yang sudah lewat tetap di tab statusnya, tidak punya tab sendiri.
        $this->lencanaMusim('2026-11-01', '2026-11-22', ['name' => 'Lewat Baru']);
        $this->lencana(['name' => 'Masih Draf', 'is_active' => false]);

        $this->actingAs($this->admin)->get(route('lencana.index', ['tab' => 'draf']))->assertOk()
            ->assertViewHas('tabTerbuka', 'draf')
            ->assertViewHas('tayang', fn ($daftar) => $daftar->pluck('name')->sort()->values()->all() === ['Akan Datang', 'Lewat Baru', 'Permanen Satu'])
            ->assertViewHas('draf', fn ($daftar) => $daftar->pluck('name')->all() === ['Masih Draf']);

        // Membalik status kembali ke tab asal lencananya.
        $draf = Badge015::where('name', 'Masih Draf')->first();
        $this->actingAs($this->admin)->patch(route('lencana.status', $draf))
            ->assertRedirect(route('lencana.index', ['tab' => 'draf']));
    }

    public function test_tabel_pengelolaan_menampilkan_kolom_musim_pengguna_dan_saklar(): void
    {
        $lencana = $this->lencanaMusim('2026-11-20', '2026-11-30', ['name' => 'Sedang Jalan']);
        $this->lencana(['name' => 'Selamanya', 'is_active' => false]);
        DB::table('badge_user')->insert(['user_id' => $this->pengguna->id, 'badge_id' => $lencana->id, 'earned_at' => now()]);

        $this->actingAs($this->admin)->get(route('lencana.index'))->assertOk()
            ->assertSeeInOrder(['Lencana', 'Syarat dan tahap', 'Musim', 'Pengguna', 'Status', 'Aksi'])
            ->assertSee('Tayang (1)')
            ->assertSee('Draf (1)')
            ->assertSee('20 Nov–30 Nov 2026')
            ->assertSee('Permanen')
            ->assertSee(route('lencana.pengguna', $lencana), false)
            ->assertSee('<strong>1</strong> meraih', false)
            ->assertSee('role="switch"', false)
            ->assertSee('aria-checked="false"', false)
            ->assertSee('Jadikan draf Sedang Jalan');
    }

    public function test_lencana_musim_selesai_hanya_menawarkan_perpanjang_musim(): void
    {
        $lencana = $this->lencanaMusim('2026-11-01', '2026-11-22', ['name' => 'Sudah Lewat']);

        $this->actingAs($this->admin)->get(route('lencana.index'))->assertOk()
            ->assertSee('Tayang (1)')
            ->assertSee('Musim selesai')
            ->assertSee('Perpanjang musim')
            ->assertSee(route('lencana.perpanjang', $lencana), false)
            // Modal ubah syarat tidak dibuat untuk lencana yang dibekukan.
            ->assertDontSee('modal-lencana-ubah-'.$lencana->id, false);
    }

    public function test_halaman_pengelolaan_lencana_tidak_punya_id_kembar(): void
    {
        $this->lencana(['name' => 'Satu']);
        $this->lencana(['name' => 'Dua', 'type' => 'aktivitas']);
        $this->lencanaMusim('2026-11-01', '2026-11-22', ['name' => 'Tiga']);

        $html = $this->actingAs($this->admin)->get(route('lencana.index'))->assertOk()->getContent();
        preg_match_all('/\sid="([^"]+)"/', $html, $cocok);
        $kembar = array_keys(array_filter(array_count_values($cocok[1]), fn (int $n) => $n > 1));

        $this->assertSame([], $kembar);
    }

    public function test_galeri_menyebut_tenggat_lencana_bermusim(): void
    {
        $this->lencanaMusim('2026-11-20', '2026-11-30', ['name' => 'Sedang Jalan']);

        $this->actingAs($this->pengguna)->get(route('lencana.galeri'))->assertOk()
            ->assertSee('Berakhir 30 Nov, 7 hari lagi');
    }

    // --- Medali rakitan dan bingkai profil ---------------------------------------------------

    private function raih(Badge015 $lencana, ?User314 $pengguna = null): void
    {
        DB::table('badge_user')->insert([
            'user_id' => ($pengguna ?? $this->pengguna)->id, 'badge_id' => $lencana->id, 'earned_at' => now(),
        ]);
    }

    private function bingkaiAktif(?User314 $pengguna = null): array
    {
        return DB::table('badge_user')->where('user_id', ($pengguna ?? $this->pengguna)->id)
            ->where('frame_active', true)->pluck('badge_id')->all();
    }

    public function test_menolak_bentuk_dan_logam_di_luar_daftar(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['shape' => 'segitiga', 'metal' => 'plastik']))
            ->assertSessionHasErrors([
                'shape' => 'Bentuk medali belum benar. Pilih runcing, datar, lengkung, ekor walet, atau zigzag.',
                'metal' => 'Warna logam belum benar. Pilih perunggu, perak, emas, zamrud, atau obsidian.',
            ]);

        $this->assertDatabaseCount('badges', 0);
    }

    public function test_admin_merakit_medali_dan_menandai_pemberi_bingkai(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['shape' => 'walet', 'metal' => 'emas', 'frame_style' => 'daun']))
            ->assertSessionHasNoErrors();
        // Tanpa medali di isian: rupa bawaan, sama dengan tampilan sebelum fitur ini.
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => 'Polos']))
            ->assertSessionHasNoErrors();

        $rakitan = Badge015::where('name', 'Pengumpul Poin')->first();
        $this->assertSame('ct-medali--walet ct-medali--emas', $rakitan->kelasMedali());
        $this->assertSame('daun', $rakitan->frame_style);

        $polos = Badge015::where('name', 'Polos')->first();
        $this->assertSame('ct-medali--runcing ct-medali--zamrud', $polos->kelasMedali());
        $this->assertNull($polos->frame_style);
    }

    public function test_bentuk_bawaan_mengikuti_jenis_syarat_dan_zigzag_diterima(): void
    {
        // Tanpa bentuk di isian: bentuk bawaan jenisnya, bukan selalu bulat.
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => 'Runtut', 'type' => 'runtutan', 'required_value' => '7']))
            ->assertSessionHasNoErrors();
        $this->assertSame('zigzag', Badge015::where('name', 'Runtut')->value('shape'));

        // Admin tetap boleh memilih bentuk lain, termasuk zigzag untuk jenis apa pun.
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => 'Zigzag Poin', 'shape' => 'zigzag']))
            ->assertSessionHasNoErrors();
        $this->assertSame('ct-medali--zigzag ct-medali--zamrud', Badge015::where('name', 'Zigzag Poin')->first()->kelasMedali());

        // Formulir tambah langsung memilih bentuk jenis bawaannya (poin = runcing).
        $this->actingAs($this->admin)->get(route('lencana.index'))->assertOk()
            ->assertSee('value="zigzag"', false)
            ->assertSee('Ekor walet</span>', false);
    }

    public function test_bingkai_hanya_bisa_dipakai_dari_lencana_yang_diraih_dan_memberi_bingkai(): void
    {
        $belumDiraih = $this->lencana(['name' => 'Belum', 'frame_style' => 'cincin']);
        $tanpaBingkai = $this->lencana(['name' => 'Polos']);
        $this->raih($tanpaBingkai);

        foreach ([$belumDiraih, $tanpaBingkai] as $lencana) {
            $this->actingAs($this->pengguna)->post(route('lencana.bingkai.pakai', $lencana))
                ->assertRedirect(route('lencana.galeri'))
                ->assertSessionHas('galat');
        }

        $this->assertSame([], $this->bingkaiAktif());
    }

    public function test_hanya_satu_bingkai_aktif_dan_bisa_dilepas(): void
    {
        $emas = $this->lencana(['name' => 'Emas', 'frame_style' => 'cincin', 'metal' => 'emas']);
        $perak = $this->lencana(['name' => 'Perak', 'frame_style' => 'cincin', 'metal' => 'perak']);
        $this->raih($emas);
        $this->raih($perak);

        $this->actingAs($this->pengguna)->post(route('lencana.bingkai.pakai', $emas))
            ->assertSessionHas('sukses', 'Bingkai Emas terpasang di fotomu.');
        $this->actingAs($this->pengguna)->post(route('lencana.bingkai.pakai', $perak));
        $this->assertSame([$perak->id], $this->bingkaiAktif());

        $this->actingAs($this->pengguna)->delete(route('lencana.bingkai.lepas'))
            ->assertSessionHas('sukses', 'Bingkai dilepas.');
        $this->assertSame([], $this->bingkaiAktif());
    }

    public function test_bingkai_berhenti_tampil_saat_admin_mencabut_tanda_bingkai(): void
    {
        $lencana = $this->lencana(['frame_style' => 'cincin', 'metal' => 'emas']);
        $this->raih($lencana);
        $this->actingAs($this->pengguna)->post(route('lencana.bingkai.pakai', $lencana));

        $this->assertSame($lencana->id, app(\App\Services\BingkaiAvatar015::class)->untuk($this->pengguna)?->id);

        $lencana->update(['frame_style' => null]);
        $this->app->forgetScopedInstances();

        $this->assertNull(app(\App\Services\BingkaiAvatar015::class)->untuk($this->pengguna));
        // Barisnya tidak dihapus: kalau tandanya dinyalakan lagi, bingkainya kembali.
        $this->assertSame([$lencana->id], $this->bingkaiAktif());
    }

    public function test_komponen_bingkai_meneruskan_avatar_apa_adanya_tanpa_bingkai(): void
    {
        $polos = (string) $this->blade('<x-bingkai-avatar :pengguna="$p"><span class="ap-avatar">M</span></x-bingkai-avatar>',
            ['p' => $this->pengguna]);
        $this->assertSame('<span class="ap-avatar">M</span>', trim($polos));

        $lencana = $this->lencana(['name' => 'Juara Musim', 'frame_style' => 'cincin', 'metal' => 'emas', 'shape' => 'walet']);
        $this->raih($lencana);
        app(\App\Services\BingkaiAvatar015::class)->pakai($this->pengguna, $lencana);

        $this->blade('<x-bingkai-avatar :pengguna="$p" ukuran="besar"><span class="ap-avatar">M</span></x-bingkai-avatar>',
            ['p' => $this->pengguna])
            ->assertSee('ct-bingkai ct-bingkai--besar ct-bingkai--emas ct-bingkai--cincin', false)
            // Pita mini di pojok foto sudah dihapus; nama lencananya tetap dibacakan.
            ->assertDontSee('ct-medali', false)
            ->assertSee('ct-bingkai__svg', false)
            ->assertSee('<span class="ap-avatar">M</span>', false)
            ->assertSee('Memakai bingkai lencana Juara Musim');
    }

    public function test_bingkai_mesir_hanya_untuk_lencana_bermusim_dan_membawa_matahari_bersayap(): void
    {
        // Permanen + Mesir ditolak dengan pesan yang menyebut jalan keluarnya.
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian(['name' => 'Festival Ra', 'frame_style' => 'mesir', 'masa' => 'permanen']))
            ->assertSessionHasErrors(['frame_style' => 'Bingkai Mesir hanya untuk lencana bermusim. Pilih Bermusim di Masa berlaku, atau pilih bingkai lain.']);

        // Bermusim + Mesir diterima.
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isian([
                'name' => 'Festival Ra', 'frame_style' => 'mesir', 'masa' => 'bermusim',
                'starts_at' => '2026-11-20', 'ends_at' => '2026-11-30',
            ]))
            ->assertSessionHasNoErrors();

        $lencana = Badge015::where('name', 'Festival Ra')->firstOrFail();
        $this->raih($lencana);
        app(\App\Services\BingkaiAvatar015::class)->pakai($this->pengguna, $lencana);

        // Matahari bersayap (lambang Ra) ikut tampil di bingkai foto.
        $this->blade('<x-bingkai-avatar :pengguna="$p"><span class="ap-avatar">M</span></x-bingkai-avatar>', ['p' => $this->pengguna])
            ->assertSee('ct-bingkai--mesir', false)
            ->assertSee('ct-bingkai__svg', false)
            ->assertSee('#F59E0B', false);
    }

    public function test_bingkai_banyak_pengguna_dibaca_dengan_satu_kueri(): void
    {
        $lencana = $this->lencana(['frame_style' => 'cincin']);
        $lain = User314::factory()->create(['role_id' => $this->pengguna->role_id]);
        $tanpa = User314::factory()->create(['role_id' => $this->pengguna->role_id]);
        foreach ([$this->pengguna, $lain] as $pengguna) {
            $this->raih($lencana, $pengguna);
            app(\App\Services\BingkaiAvatar015::class)->pakai($pengguna, $lencana);
        }
        $this->app->forgetScopedInstances();

        DB::enableQueryLog();
        $hasil = app(\App\Services\BingkaiAvatar015::class)->untukBanyak(collect([$this->pengguna->id, $lain->id, $tanpa->id]));
        $this->assertCount(1, DB::getQueryLog());

        $this->assertSame($lencana->id, $hasil[$this->pengguna->id]->id);
        $this->assertSame($lencana->id, $hasil[$lain->id]->id);
        $this->assertNull($hasil[$tanpa->id]);

        // Hasilnya ikut ditembolok untuk untuk() di permintaan yang sama.
        app(\App\Services\BingkaiAvatar015::class)->untuk($lain);
        $this->assertCount(1, DB::getQueryLog());
    }

    private function catatAktivitas(int $jumlah, string $tanggal = '2026-11-20'): void
    {
        $kategori = DB::table('categories')->insertGetId(['name' => 'Listrik '.uniqid(), 'is_active' => true]);
        $faktor = DB::table('emission_factors')->insertGetId([
            'category_id' => $kategori, 'name' => 'Listrik PLN', 'unit' => 'kWh',
            'factor_value' => 0.681, 'is_active' => true,
        ]);

        for ($i = 0; $i < $jumlah; $i++) {
            DB::table('activities')->insert([
                'user_id' => $this->pengguna->id, 'emission_factor_id' => $faktor,
                'amount' => 1, 'emission' => 1, 'activity_date' => $tanggal,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function poinPengguna(): int
    {
        return (int) DB::table('users')->where('id', $this->pengguna->id)->value('points');
    }

    public function test_ambang_tahap_dibulatkan_ke_angka_bersih(): void
    {
        $ambang = fn ($syarat, $jenis = 'aktivitas') => $this->pemeriksa()->ambangTahap(
            new Badge015(['type' => $jenis, 'required_value' => $syarat])
        );

        $this->assertSame([7.0, 13.0, 19.0, 25.0], $ambang(25));
        $this->assertSame([2.0, 4.0, 6.0, 7.0], $ambang(7, 'runtutan'));
        $this->assertSame([3.0, 6.0, 9.0, 12.0], $ambang(12));
        // Syarat kecil tidak bisa dipecah empat: angka kembar dibuang.
        $this->assertSame([1.0, 2.0], $ambang(2, 'tantangan'));
        $this->assertSame([1.0], $ambang(1, 'tantangan'));
        $this->assertSame([1.0, 2.0, 2.5], $ambang('2.5', 'emisi'));
    }

    public function test_kunci_unik_menolak_tahap_ganda(): void
    {
        $lencana = $this->lencana(['type' => 'aktivitas', 'required_value' => 8]);
        $baris = ['user_id' => $this->pengguna->id, 'badge_id' => $lencana->id, 'tahap' => 1, 'points' => 5];

        DB::table('badge_milestones')->insert($baris);

        $this->expectException(QueryException::class);
        DB::table('badge_milestones')->insert($baris);
    }

    public function test_tahap_dibayar_lima_poin_tepat_sekali(): void
    {
        $lencana = $this->lencana(['name' => 'Delapan Catatan', 'type' => 'aktivitas', 'required_value' => 8]);
        $this->catatAktivitas(4); // ambang 2 . 4 . 6 . 8: tahap 1 dan 2 terlewati

        $this->pemeriksa()->periksa($this->pengguna);
        $this->pemeriksa()->periksa($this->pengguna->fresh());

        $this->assertSame([1, 2], BadgeMilestone015::where('badge_id', $lencana->id)->orderBy('tahap')->pluck('tahap')->all());
        $this->assertSame(2, DB::table('point_logs')->where('user_id', $this->pengguna->id)->where('reason', 'like', 'Tahap lencana #'.$lencana->id.' %')->count());
        $this->assertSame(10, $this->poinPengguna());
    }

    public function test_tahap_terakhir_adalah_lencana_penuh_bukan_baris_tahap(): void
    {
        $lencana = $this->lencana(['name' => 'Empat Catatan', 'type' => 'aktivitas', 'required_value' => 4]);
        $this->catatAktivitas(4); // ambang 1 . 2 . 3 . 4: seluruhnya terlewati

        $baru = $this->pemeriksa()->periksa($this->pengguna);

        $this->assertTrue($baru->contains('id', $lencana->id));
        $this->assertSame([1, 2, 3], BadgeMilestone015::where('badge_id', $lencana->id)->orderBy('tahap')->pluck('tahap')->all());
        $this->assertSame(15, $this->poinPengguna());
    }

    public function test_lencana_jenis_poin_tidak_memberi_poin_tahap(): void
    {
        DB::table('users')->where('id', $this->pengguna->id)->update(['points' => 60]);
        $lencana = $this->lencana(['name' => 'Seratus Poin', 'type' => 'poin', 'required_value' => 100]);

        $this->pemeriksa()->periksa($this->pengguna->fresh());

        // Tahap tetap tercatat (untuk animasi), tetapi tanpa poin: kalau memberi poin, poin
        // tahapnya ikut mengisi lencana itu sendiri.
        $this->assertSame([0, 0], BadgeMilestone015::where('badge_id', $lencana->id)->orderBy('tahap')->pluck('points')->all());
        $this->assertSame(0, DB::table('point_logs')->where('user_id', $this->pengguna->id)->count());
        $this->assertSame(60, $this->poinPengguna());
    }

    public function test_lencana_yang_sudah_diraih_tidak_mendapat_tahap(): void
    {
        $lencana = $this->lencana(['type' => 'aktivitas', 'required_value' => 4]);
        DB::table('badge_user')->insert(['user_id' => $this->pengguna->id, 'badge_id' => $lencana->id, 'earned_at' => now()]);
        $this->catatAktivitas(3);

        $this->pemeriksa()->periksa($this->pengguna);

        $this->assertSame(0, BadgeMilestone015::count());
        $this->assertSame(0, $this->poinPengguna());
    }

    public function test_runtutan_yang_putus_tidak_membayar_tahap_ulang(): void
    {
        $lencana = $this->lencana(['name' => 'Delapan Hari', 'type' => 'runtutan', 'required_value' => 8]);
        $ubahRuntutan = fn (int $hari) => DB::table('users')->where('id', $this->pengguna->id)->update(['streak_count' => $hari]);

        $ubahRuntutan(5);
        $this->pemeriksa()->periksa($this->pengguna->fresh());

        $ubahRuntutan(0); // runtutan putus
        $this->pemeriksa()->periksa($this->pengguna->fresh());

        $ubahRuntutan(5); // menyusul lagi ke titik yang sama
        $this->pemeriksa()->periksa($this->pengguna->fresh());

        $this->assertSame(2, BadgeMilestone015::where('badge_id', $lencana->id)->count());
        $this->assertSame(10, $this->poinPengguna());
    }

    public function test_poin_tahap_dapat_membuka_lencana_poin_pada_pemeriksaan_yang_sama(): void
    {
        DB::table('users')->where('id', $this->pengguna->id)->update(['points' => 45]);
        $langkahPertama = $this->lencana(); // jenis poin, syarat 50
        $this->lencana(['name' => 'Delapan Catatan', 'type' => 'aktivitas', 'required_value' => 8]);
        $this->catatAktivitas(4); // dua tahap: +10 poin, jadi 55

        $baru = $this->pemeriksa()->periksa($this->pengguna->fresh());

        $this->assertTrue($baru->contains('id', $langkahPertama->id));
        $this->assertSame(55, $this->poinPengguna());
    }

    public function test_menurunkan_syarat_mencatat_tahap_yang_terlewati_sekali(): void
    {
        $lencana = $this->lencana(['name' => 'Dua Puluh Catatan', 'type' => 'aktivitas', 'required_value' => 20]);
        $this->catatAktivitas(6); // ambang 5 . 10 . 15 . 20: tahap 1

        $this->pemeriksa()->periksa($this->pengguna);
        $this->assertSame(5, $this->poinPengguna());

        $lencana->update(['required_value' => 8]); // ambang baru 2 . 4 . 6 . 8: tahap 1-3
        $this->pemeriksa()->periksa($this->pengguna->fresh());
        $this->pemeriksa()->periksa($this->pengguna->fresh());

        $this->assertSame([1, 2, 3], BadgeMilestone015::where('badge_id', $lencana->id)->orderBy('tahap')->pluck('tahap')->all());
        $this->assertSame(15, $this->poinPengguna());
    }

    public function test_poin_tahap_membersihkan_cache_papan_peringkat(): void
    {
        Cache::put('papan_peringkat_minggu_poin', ['lama'], 300);
        Cache::put('papan_peringkat_semua_streak', ['lama'], 300);
        $this->lencana(['type' => 'aktivitas', 'required_value' => 8]);
        $this->catatAktivitas(2);

        $this->pemeriksa()->periksa($this->pengguna);

        $this->assertFalse(Cache::has('papan_peringkat_minggu_poin'));
        $this->assertFalse(Cache::has('papan_peringkat_semua_streak'));
    }

    public function test_galeri_mengirim_data_tahap_dan_merayakan_tahap_baru_sekali(): void
    {
        $lencana = $this->lencana(['name' => 'Delapan Catatan', 'type' => 'aktivitas', 'required_value' => 8]);
        $this->catatAktivitas(5); // ambang 2 . 4 . 6 . 8: tahap 2, kurang 1 ke tahap 3

        $jawaban = $this->actingAs($this->pengguna)->get(route('lencana.galeri'))->assertOk();

        $baris = $jawaban->viewData('daftar')->firstWhere('lencana.id', $lencana->id);
        $this->assertSame([2.0, 4.0, 6.0, 8.0], $baris['ambang']);
        $this->assertSame(2, $baris['tahap']);
        $this->assertSame(4, $baris['jumlah_tahap']);
        $this->assertSame('Tinggal 1 aktivitas lagi ke Delapan Catatan III', $baris['ajakan']);

        $rayakan = $jawaban->viewData('tahapBaru');
        $this->assertCount(1, $rayakan);
        $this->assertSame(2, $rayakan->first()['tahap']);
        $this->assertSame(2, $rayakan->first()['jumlah']);
        $this->assertSame(10, $rayakan->first()['poin']);
        $this->assertSame(0, BadgeMilestone015::belumDirayakan()->count());

        // Pemuatan kedua: tahapnya tetap, perayaannya tidak muncul lagi.
        $lagi = $this->actingAs($this->pengguna)->get(route('lencana.galeri'))->assertOk();
        $this->assertCount(0, $lagi->viewData('tahapBaru'));
    }

    public function test_ajakan_tahap_terakhir_menyebut_lencananya(): void
    {
        $lencana = $this->lencana(['name' => 'Delapan Catatan', 'type' => 'aktivitas', 'required_value' => 8]);
        $this->catatAktivitas(7);

        $baris = $this->actingAs($this->pengguna)->get(route('lencana.galeri'))
            ->viewData('daftar')->firstWhere('lencana.id', $lencana->id);

        $this->assertSame(3, $baris['tahap']);
        $this->assertSame('Tinggal 1 aktivitas lagi untuk meraih Delapan Catatan IV', $baris['ajakan']);
    }

    public function test_nama_tahap_memakai_angka_romawi_kecuali_lencana_satu_tahap(): void
    {
        $bertahap = $this->lencana(['name' => 'Pencatat Rajin', 'type' => 'aktivitas', 'required_value' => 25]);
        $tunggal = $this->lencana(['name' => 'Sekali Catat', 'type' => 'aktivitas', 'required_value' => 1]);

        $this->assertSame('Pencatat Rajin I', $bertahap->namaTahap(1));
        $this->assertSame('Pencatat Rajin IV', $bertahap->namaTahap(4));
        $this->assertSame('Pencatat Rajin V', $bertahap->namaTahap(5));
        $this->assertSame('Sekali Catat', $tunggal->namaTahap(1));
    }

    public function test_tiap_medali_mendapat_angin_acak_sendiri_dan_gesper_di_luar_ayunan(): void
    {
        $this->lencana(['name' => 'Pencatat Rajin', 'type' => 'aktivitas', 'required_value' => 25]);
        $this->lencana(['name' => 'Langkah Pertama', 'required_value' => 50]);

        $html = $this->actingAs($this->pengguna)->get(route('lencana.galeri'))->assertOk()->getContent();

        preg_match_all('/class="ct-medali__ayun" style="([^"]+)"/', $html, $cocok);
        $this->assertGreaterThanOrEqual(2, count($cocok[1]));
        $this->assertStringContainsString('--g015-angin-durasi', $cocok[1][0]);
        $this->assertNotSame($cocok[1][0], $cocok[1][1]);

        // Gesper ditulis sesudah pembungkus ayunan, bukan di dalamnya, jadi tidak ikut bergerak.
        $this->assertMatchesRegularExpression('/<\/span>\s*<span class="ct-medali__gesper">/', $html);

        // Medali galeri terbuka dari gulungan, masing-masing dengan jeda sendiri.
        $this->assertStringContainsString('ct-medali--gulung', $html);
        $this->assertStringContainsString('--g015-buka-tunda', $html);
    }

    // --- Tahap buatan admin, warna per tahap, masa, dan template bingkai ---------------------

    private function isianTahap(array $tahap, array $ubah = []): array
    {
        $isian = $this->isian($ubah);
        unset($isian['required_value']);

        return $isian + ['tiers' => $tahap, 'masa' => 'permanen', 'frame_style' => ''];
    }

    public function test_admin_menyimpan_tahap_dengan_logam_masing_masing(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isianTahap([
                ['ambang' => '300', 'logam' => 'perunggu'],
                ['ambang' => '500', 'logam' => 'perak'],
                ['ambang' => '1000,5', 'logam' => 'emas'],
            ]))
            ->assertSessionHasNoErrors();

        $lencana = Badge015::first();
        $this->assertSame([300.0, 500.0, 1000.5], $lencana->ambangTahap());
        // Syarat penuh dan logam utama diambil dari tahap terakhir.
        $this->assertSame('1000.5000', $lencana->required_value);
        $this->assertSame('emas', $lencana->metal);
        // Medali di galeri mengikuti tahap tertinggi yang dicapai; 0 = belum ada tahap.
        $this->assertSame('ct-medali--runcing ct-medali--perunggu', $lencana->kelasMedali(0));
        $this->assertSame('ct-medali--runcing ct-medali--perak', $lencana->kelasMedali(2));
        $this->assertSame('ct-medali--runcing ct-medali--emas', $lencana->kelasMedali());
    }

    public function test_angka_tahap_harus_naik_dan_paling_banyak_lima(): void
    {
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isianTahap([
                ['ambang' => '500', 'logam' => 'perunggu'],
                ['ambang' => '300', 'logam' => 'perak'],
            ]))
            ->assertSessionHasErrors(['tiers.1.ambang' => 'Angka tahap 2 harus lebih besar dari tahap 1.']);

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isianTahap([['ambang' => '', 'logam' => 'kayu']]))
            ->assertSessionHasErrors([
                'tiers.0.ambang' => 'Angka tahap 1 wajib diisi.',
                'tiers.0.logam' => 'Warna logam tahap 1 belum benar.',
            ]);

        $enam = array_map(fn ($n) => ['ambang' => (string) ($n * 10), 'logam' => 'emas'], range(1, 6));
        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isianTahap($enam))
            ->assertSessionHasErrors(['tiers' => 'Paling banyak 5 tahap.']);

        $this->assertDatabaseCount('badges', 0);
    }

    public function test_pilihan_permanen_membuang_tanggal_dan_bermusim_mewajibkannya(): void
    {
        $tahap = [['ambang' => '10', 'logam' => 'emas']];

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), $this->isianTahap($tahap, [
                'name' => 'Selamanya', 'starts_at' => '2026-12-01', 'ends_at' => '2026-12-31',
            ]))
            ->assertSessionHasNoErrors();
        $this->assertFalse(Badge015::where('name', 'Selamanya')->first()->bermusim());

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), ['masa' => 'bermusim', 'name' => 'Musim Kosong'] + $this->isianTahap($tahap))
            ->assertSessionHasErrors([
                'starts_at' => 'Lencana bermusim butuh tanggal mulai.',
                'ends_at' => 'Lencana bermusim butuh tanggal selesai.',
            ]);
    }

    public function test_template_bingkai_disimpan_dan_yang_asing_ditolak(): void
    {
        $tahap = [['ambang' => '10', 'logam' => 'obsidian']];

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), ['frame_style' => 'pelangi'] + $this->isianTahap($tahap))
            ->assertSessionHasErrors(['frame_style']);

        $this->actingAs($this->admin)
            ->post(route('lencana.store'), ['frame_style' => 'orbit'] + $this->isianTahap($tahap))
            ->assertSessionHasNoErrors();

        $lencana = Badge015::first();
        $this->assertTrue($lencana->memberiBingkai());
        $this->assertSame('Bingkai Kompas', $lencana->bingkaiTerbaca());

        $this->raih($lencana);
        app(\App\Services\BingkaiAvatar015::class)->pakai($this->pengguna, $lencana);
        $this->blade('<x-bingkai-avatar :pengguna="$p"><span>M</span></x-bingkai-avatar>', ['p' => $this->pengguna])
            ->assertSee('ct-bingkai--obsidian ct-bingkai--orbit', false);
    }

    public function test_angka_tahap_dikunci_setelah_ada_yang_mencapai_tahap_tetapi_logam_boleh_diganti(): void
    {
        $this->actingAs($this->admin)->post(route('lencana.store'), $this->isianTahap([
            ['ambang' => '10', 'logam' => 'perunggu'],
            ['ambang' => '20', 'logam' => 'perak'],
        ]));
        $lencana = Badge015::first();
        DB::table('badge_milestones')->insert([
            'user_id' => $this->pengguna->id, 'badge_id' => $lencana->id, 'tahap' => 1, 'points' => 5, 'reached_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->put(route('lencana.update', $lencana), $this->isianTahap([
                ['ambang' => '10', 'logam' => 'perunggu'],
                ['ambang' => '30', 'logam' => 'perak'],
            ]))
            ->assertSessionHasErrors(['tiers']);
        $this->assertSame([10.0, 20.0], $lencana->fresh()->ambangTahap());

        $this->actingAs($this->admin)
            ->put(route('lencana.update', $lencana), $this->isianTahap([
                ['ambang' => '10', 'logam' => 'zamrud'],
                ['ambang' => '20', 'logam' => 'obsidian'],
            ]))
            ->assertSessionHasNoErrors();
        $this->assertSame('obsidian', $lencana->fresh()->logamTahap());
        $this->assertSame('zamrud', $lencana->fresh()->logamTahap(1));
    }

    // --- Perbaikan hasil tinjauan PM (PR #32) -------------------------------------------------

    private function tahapTercatat(Badge015 $lencana, int $tahap = 1): void
    {
        DB::table('badge_milestones')->insert([
            'user_id' => $this->pengguna->id, 'badge_id' => $lencana->id, 'tahap' => $tahap, 'points' => 5, 'reached_at' => now(),
        ]);
    }

    public function test_lencana_yang_tahapnya_sudah_dicapai_tidak_dapat_dihapus_permanen(): void
    {
        $lencana = $this->lencana(['name' => 'Baru Tahap Satu']);
        $this->tahapTercatat($lencana);

        $this->actingAs($this->admin)->delete(route('lencana.destroy', $lencana))
            ->assertSessionHas('galat', 'Sudah ada pengguna yang mencapai tahap lencana ini. Jadikan draf saja.');

        $this->assertDatabaseHas('badges', ['id' => $lencana->id]);
        $this->assertDatabaseCount('badge_milestones', 1);
    }

    public function test_tombol_hapus_menyebut_pengguna_yang_sudah_mencapai_tahap(): void
    {
        $lencana = $this->lencana(['name' => 'Baru Tahap Satu']);
        $this->tahapTercatat($lencana);

        $this->actingAs($this->admin)->get(route('lencana.index'))->assertOk()
            ->assertSee('1 pengguna sudah mencapai tahapnya, jadikan draf saja')
            ->assertDontSee('data-hapus-url="'.route('lencana.destroy', $lencana).'"', false);
    }

    public function test_lencana_yang_belum_dicapai_memakai_hapus_dua_langkah(): void
    {
        $lencana = $this->lencana(['name' => 'Belum Dicapai']);

        $this->actingAs($this->admin)->get(route('lencana.index'))->assertOk()
            ->assertSee('data-hapus-url="'.route('lencana.destroy', $lencana).'"', false)
            ->assertSee('data-hapus-nama="Belum Dicapai"', false);
    }

    public function test_perpanjang_musim_akan_datang_tidak_boleh_sebelum_tanggal_mulai(): void
    {
        $lencana = $this->lencanaMusim('2026-12-01', '2026-12-31', ['name' => 'Akan Datang']);

        // 25 Nov sudah lewat hari ini (23 Nov) tetapi masih sebelum musimnya mulai (1 Des).
        $this->actingAs($this->admin)
            ->patch(route('lencana.perpanjang', $lencana), ['ends_at' => '2026-11-25'])
            ->assertSessionHasErrors('ends_at');
        $this->assertSame('2026-12-31', $lencana->fresh()->ends_at->toDateString());

        $this->actingAs($this->admin)
            ->patch(route('lencana.perpanjang', $lencana), ['ends_at' => '2026-12-01'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses', 'Musim lencana diperpanjang.');
        $this->assertSame('2026-12-01', $lencana->fresh()->ends_at->toDateString());
    }

    public function test_perpanjang_lencana_permanen_ditolak_sebelum_validasi_tanggal(): void
    {
        $lencana = $this->lencana(['name' => 'Selamanya']);

        $this->actingAs($this->admin)
            ->patch(route('lencana.perpanjang', $lencana), [])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('galat', 'Lencana ini permanen, tidak punya musim.');
    }

    public function test_jenis_syarat_dikunci_setelah_ada_yang_mencapai_tahap(): void
    {
        $tahap = [['ambang' => '10', 'logam' => 'perunggu'], ['ambang' => '20', 'logam' => 'perak']];
        $this->actingAs($this->admin)->post(route('lencana.store'), $this->isianTahap($tahap));
        $lencana = Badge015::first();

        // Sebelum ada kemajuan, jenis syarat masih boleh diganti.
        $this->actingAs($this->admin)
            ->put(route('lencana.update', $lencana), $this->isianTahap($tahap, ['type' => 'aktivitas']))
            ->assertSessionHasNoErrors();
        $this->assertSame('aktivitas', $lencana->fresh()->type);

        $this->tahapTercatat($lencana);

        $this->actingAs($this->admin)
            ->put(route('lencana.update', $lencana), $this->isianTahap($tahap, ['type' => 'poin']))
            ->assertSessionHasErrors(['type']);
        $this->assertSame('aktivitas', $lencana->fresh()->type);
    }

    public function test_menu_kelola_lencana_tetap_aktif_di_halaman_pengguna_lencana(): void
    {
        $lencana = $this->lencana();

        $html = $this->actingAs($this->admin)->get(route('lencana.pengguna', $lencana))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/title="Kelola Lencana"\s+aria-current="page"/', $html);
    }

    public function test_pemeriksaan_ulang_tidak_menulis_ulang_tahap_yang_sudah_tercatat(): void
    {
        $tahap = [['ambang' => '1', 'logam' => 'perunggu'], ['ambang' => '2', 'logam' => 'perak'], ['ambang' => '9', 'logam' => 'emas']];
        $this->actingAs($this->admin)->post(route('lencana.store'), $this->isianTahap($tahap, ['type' => 'aktivitas']));
        $lencana = Badge015::first();
        $pemeriksa = app(PemeriksaSyaratLencana015::class);

        $this->assertSame(10, $pemeriksa->catatTahap($this->pengguna, ['aktivitas' => 2]));
        $this->assertSame(0, $pemeriksa->catatTahap($this->pengguna, ['aktivitas' => 2]));

        $this->assertDatabaseCount('badge_milestones', 2);
        $this->assertSame(1, DB::table('point_logs')->where('reason', 'like', 'Tahap lencana #'.$lencana->id.' ke-1')->count());
    }
}
