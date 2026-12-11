<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Models\User314;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// PBI-14 Manajemen Tantangan (KF-15) - Modul Gamifikasi (Man-015).
class ManajemenTantanganTest015 extends TestCase
{
    use RefreshDatabase;

    private User314 $admin;

    private User314 $pengguna;

    private Category $kategori;

    protected function setUp(): void
    {
        parent::setUp();
        // 23 November 2026, pukul 09.00 WIB. Seluruh tanggal di kelas ini dihitung dari sini.
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00', 'Asia/Jakarta'));

        $peranAdmin = Role::firstOrCreate(['name' => 'administrator', 'guard_name' => 'web']);
        $peranPengguna = Role::firstOrCreate(['name' => 'pengguna', 'guard_name' => 'web']);

        $this->admin = User314::factory()->create(['role_id' => $peranAdmin->id]);
        $this->admin->assignRole('administrator');

        $this->pengguna = User314::factory()->create(['role_id' => $peranPengguna->id]);
        $this->pengguna->assignRole('pengguna');

        $this->kategori = Category::create(['name' => 'Listrik & Energi', 'code' => 'listrik', 'is_active' => true]);
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + [
            'category_id' => $this->kategori->id,
            'title' => 'Pekan Transportasi Hijau',
            'description' => 'Tinggalkan kendaraan pribadi minimal lima hari.',
            'start_date' => '2026-11-25',
            'end_date' => '2026-12-09',
            'reduction_target' => '15',
            'reward_points' => '200',
        ];
    }

    private function tantangan(array $ubah = []): Challenge015
    {
        return Challenge015::create($ubah + [
            'category_id' => $this->kategori->id,
            'title' => 'Hemat Listrik Rumah',
            'description' => 'Turunkan pemakaian listrik rumah.',
            'start_date' => '2026-11-21',
            'end_date' => '2026-12-04',
            'reduction_target' => 20,
            'reward_points' => 500,
        ]);
    }

    private function denganPeserta(Challenge015 $tantangan, int $jumlah = 1): Challenge015
    {
        foreach (range(1, $jumlah) as $urutan) {
            $tantangan->peserta()->attach(User314::factory()->create()->id, [
                'status' => 'aktif',
                'progress' => $urutan,
                'joined_at' => Carbon::parse('2026-11-22 08:00', 'Asia/Jakarta'),
            ]);
        }

        return $tantangan;
    }

    // --- Akses -------------------------------------------------------------------------------

    public function test_tamu_dipantulkan_ke_halaman_masuk(): void
    {
        $this->get(route('tantangan.index'))->assertRedirect(route('auth.masuk'));
    }

    public function test_pengguna_biasa_tidak_boleh_membuka_pengelolaan_tantangan(): void
    {
        $this->actingAs($this->pengguna)->get(route('tantangan.index'))->assertForbidden();
    }

    public function test_administrator_melihat_tantangan_terpilah_ke_tiga_tab(): void
    {
        $berjalan = $this->tantangan(['title' => 'Sedang Berjalan']);
        $akanDatang = $this->tantangan([
            'title' => 'Akan Datang', 'start_date' => '2026-12-01', 'end_date' => '2026-12-15',
        ]);
        $berakhir = $this->tantangan([
            'title' => 'Sudah Berakhir', 'start_date' => '2026-10-01', 'end_date' => '2026-10-20',
        ]);

        $jawaban = $this->actingAs($this->admin)->get(route('tantangan.index'));

        $jawaban->assertOk()->assertSee('Sedang Berjalan')->assertSee('Akan Datang')->assertSee('Sudah Berakhir');

        $tab = $jawaban->viewData('tab');
        $this->assertTrue($tab['berjalan']->contains($berjalan));
        $this->assertTrue($tab['akan-datang']->contains($akanDatang));
        $this->assertTrue($tab['berakhir']->contains($berakhir));
    }

    // --- Pengujian wajib: aturan validasi ----------------------------------------------------

    public function test_menolak_ketika_title_tidak_diisi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian(['title' => '']))
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_menolak_ketika_start_date_tidak_diisi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian(['start_date' => '']))
            ->assertSessionHasErrors('start_date');

        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_menolak_ketika_end_date_tidak_diisi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian(['end_date' => '']))
            ->assertSessionHasErrors('end_date');

        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_menolak_ketika_reduction_target_tidak_diisi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian(['reduction_target' => '']))
            ->assertSessionHasErrors('reduction_target');

        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_menolak_ketika_reward_points_tidak_diisi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian(['reward_points' => '']))
            ->assertSessionHasErrors('reward_points');

        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_menolak_periode_kurang_dari_tujuh_hari(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian([
                'start_date' => '2026-11-25', 'end_date' => '2026-11-28',
            ]))
            ->assertSessionHasErrors(['end_date' => 'Tantangan minimal berjalan tujuh hari.']);

        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_menolak_tanggal_mulai_di_masa_lalu_saat_dibuat(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian(['start_date' => '2026-11-22']))
            ->assertSessionHasErrors('start_date');
    }

    public function test_menolak_poin_hadiah_di_luar_rentang_sepuluh_sampai_seribu(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian(['reward_points' => '9']))
            ->assertSessionHasErrors('reward_points');

        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian(['reward_points' => '1001']))
            ->assertSessionHasErrors('reward_points');
    }

    public function test_administrator_dapat_membuat_tantangan_yang_sah(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian())
            ->assertRedirect(route('tantangan.index', ['tab' => 'akan-datang']))
            ->assertSessionHas('sukses');

        // Kolom tanggal dibandingkan lewat model, bukan baris mentah: Eloquent menyimpan kolom
        // DATE lengkap dengan jam 00:00:00, jadi mencocokkan teksnya langsung ke basis data rapuh.
        $tersimpan = Challenge015::firstWhere('title', 'Pekan Transportasi Hijau');
        $this->assertSame('2026-11-25', $tersimpan->start_date->toDateString());
        $this->assertSame('2026-12-09', $tersimpan->end_date->toDateString());
        $this->assertSame(200, $tersimpan->reward_points);
    }

    // --- Pengujian wajib: periode tantangan berpeserta ---------------------------------------

    public function test_tantangan_dengan_peserta_tidak_dapat_diubah_periodenya(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan(), 3);

        $this->actingAs($this->admin)
            ->put(route('tantangan.update', $tantangan), $this->isian([
                'title' => $tantangan->title,
                'start_date' => '2026-11-26',
                'end_date' => '2026-12-20',
            ]))
            ->assertSessionHasErrors(['start_date' => 'Tantangan ini sudah diikuti 3 orang, periodenya tidak bisa diubah.']);

        $tetap = $tantangan->fresh();
        $this->assertSame('2026-11-21', $tetap->start_date->toDateString());
        $this->assertSame('2026-12-04', $tetap->end_date->toDateString());
    }

    public function test_target_dan_poin_tantangan_berpeserta_masih_boleh_diubah(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan());

        $this->actingAs($this->admin)
            ->put(route('tantangan.update', $tantangan), $this->isian([
                'title' => 'Hemat Listrik Rumah',
                'start_date' => '2026-11-21',
                'end_date' => '2026-12-04',
                'reduction_target' => '25',
                'reward_points' => '650',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('challenges', ['id' => $tantangan->id, 'reward_points' => 650]);
    }

    public function test_tantangan_tanpa_peserta_boleh_berganti_periode(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-12-01', 'end_date' => '2026-12-15']);

        $this->actingAs($this->admin)
            ->put(route('tantangan.update', $tantangan), $this->isian([
                'title' => $tantangan->title,
                'start_date' => '2026-12-05',
                'end_date' => '2026-12-20',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-05', $tantangan->fresh()->start_date->toDateString());
    }

    // --- Pengujian wajib: status berganti sendiri --------------------------------------------

    public function test_status_berganti_sendiri_saat_tanggal_terlewat(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-11-25', 'end_date' => '2026-12-09']);

        $this->assertSame('akan-datang', $tantangan->status());

        // Hari pertama periode: langsung berjalan, tanpa ada kolom yang diubah.
        Carbon::setTestNow(Carbon::parse('2026-11-25 07:00', 'Asia/Jakarta'));
        $this->assertSame('berjalan', $tantangan->fresh()->status());
        $this->assertSame('Hari ke-1 dari 15', $tantangan->fresh()->garisWaktuTerbaca());

        // Hari terakhir masih berjalan, bukan berakhir.
        Carbon::setTestNow(Carbon::parse('2026-12-09 21:00', 'Asia/Jakarta'));
        $this->assertSame('berjalan', $tantangan->fresh()->status());

        Carbon::setTestNow(Carbon::parse('2026-12-10 00:30', 'Asia/Jakarta'));
        $this->assertSame('berakhir', $tantangan->fresh()->status());
    }

    public function test_peralihan_status_memakai_tengah_malam_asia_jakarta(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-11-21', 'end_date' => '2026-12-04']);

        // 4 Des 23.30 WIB = 4 Des 16.30 UTC. Kalau peralihannya memakai UTC, tantangan ini
        // sudah dianggap berakhir padahal di Jakarta hari terakhirnya belum lewat.
        Carbon::setTestNow(Carbon::parse('2026-12-04 23:30', 'Asia/Jakarta'));
        $this->assertSame('berjalan', $tantangan->fresh()->status());

        // 5 Des 00.30 WIB = 4 Des 17.30 UTC. Di Jakarta sudah tanggal 5, jadi sudah berakhir.
        Carbon::setTestNow(Carbon::parse('2026-12-05 00:30', 'Asia/Jakarta'));
        $this->assertSame('berakhir', $tantangan->fresh()->status());
    }

    public function test_tantangan_yang_mulai_hari_ini_langsung_berstatus_berjalan(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tantangan.store'), $this->isian([
                'start_date' => '2026-11-23', 'end_date' => '2026-12-07',
            ]))
            ->assertRedirect(route('tantangan.index', ['tab' => 'berjalan']));

        $this->assertSame('berjalan', Challenge015::firstWhere('title', 'Pekan Transportasi Hijau')->status());
    }

    // --- Pengujian wajib: poin hadiah hanya sekali per peserta -------------------------------

    // Penyaluran poinnya sendiri dibangun di PBI-15. Yang dijamin PBI-14 adalah jalan masuknya:
    // satu peserta hanya boleh punya satu baris pada challenge_user, ditegakkan kunci utama
    // gabungan di basis data, sehingga satu tantangan tidak bisa membayar orang yang sama dua kali.
    public function test_poin_hadiah_tersalurkan_hanya_satu_kali_per_peserta(): void
    {
        $tantangan = $this->tantangan();
        $peserta = User314::factory()->create();

        $baris = [
            'challenge_id' => $tantangan->id,
            'user_id' => $peserta->id,
            'status' => 'selesai',
            'progress' => 20,
            'joined_at' => Carbon::parse('2026-11-22 08:00', 'Asia/Jakarta'),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('challenge_user')->insert($baris);

        $this->expectException(QueryException::class);

        try {
            DB::table('challenge_user')->insert($baris);
        } finally {
            $this->assertSame(1, DB::table('challenge_user')
                ->where('challenge_id', $tantangan->id)
                ->where('user_id', $peserta->id)
                ->count());
        }
    }

    // --- Pembatalan dan penutupan ------------------------------------------------------------

    public function test_tantangan_tanpa_peserta_dihapus_dan_tercatat_siapa_yang_menghapus(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->admin)
            ->delete(route('tantangan.destroy', $tantangan))
            ->assertRedirect(route('tantangan.index', ['tab' => 'dihapus']))
            ->assertSessionHas('sukses');

        $this->assertSoftDeleted('challenges', ['id' => $tantangan->id, 'deleted_by' => $this->admin->id]);
    }

    public function test_tab_dihapus_menampilkan_riwayat_dengan_waktu_wib_dan_nama_admin(): void
    {
        $tantangan = $this->tantangan(['title' => 'Salah Buat']);
        $this->actingAs($this->admin)->delete(route('tantangan.destroy', $tantangan));

        $this->actingAs($this->admin)->get(route('tantangan.index', ['tab' => 'dihapus']))
            ->assertOk()
            ->assertSee('Dihapus (1)')
            ->assertSee('Berjalan (0)')
            ->assertSeeInOrder(['Salah Buat', '23 Nov 2026, 09.00 WIB', $this->admin->name])
            // Riwayat hanya dibaca: tidak ada tombol yang menunjuk ke tantangan ini lagi.
            ->assertDontSee(route('tantangan.destroy', $tantangan), false);
    }

    public function test_tantangan_yang_dihapus_hilang_dari_pengguna_dan_tidak_bisa_diikuti(): void
    {
        $tantangan = $this->tantangan(['title' => 'Salah Buat']);
        $this->actingAs($this->admin)->delete(route('tantangan.destroy', $tantangan));

        $this->actingAs($this->pengguna)->get(route('ikut.daftar'))->assertOk()->assertDontSee('Salah Buat');
        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan))->assertNotFound();
        $this->assertSame(0, DB::table('challenge_user')->count());
    }

    public function test_tombol_tutup_dan_hapus_dibedakan_menurut_jejak_peserta(): void
    {
        $diikuti = $this->denganPeserta($this->tantangan(['title' => 'Sudah Diikuti']));
        $kosong = $this->tantangan(['title' => 'Belum Diikuti']);

        $this->actingAs($this->admin)->get(route('tantangan.index'))->assertOk()
            ->assertSee('data-hapus-url="'.route('tantangan.destroy', $kosong).'"', false)
            ->assertDontSee('data-hapus-url="'.route('tantangan.destroy', $diikuti).'"', false)
            ->assertSee('data-menu-aksi="Tutup"', false)
            ->assertDontSee('Batalkan dan hapus');
    }

    public function test_tantangan_berpeserta_hanya_ditutup_bukan_dihapus(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan(), 2);

        $this->actingAs($this->admin)
            ->delete(route('tantangan.destroy', $tantangan))
            ->assertRedirect(route('tantangan.index', ['tab' => 'berakhir']));

        // Barisnya tetap ada, pesertanya tetap tercatat, dan end_date tidak diubah: penutupan
        // dicatat di closed_at supaya riwayat periodenya tetap utuh.
        $this->assertSame('2026-12-04', $tantangan->fresh()->end_date->toDateString());
        $this->assertNotNull($tantangan->fresh()->closed_at);
        $this->assertSame(2, $tantangan->fresh()->peserta()->count());
        $this->assertSame('berakhir', $tantangan->fresh()->status());
    }

    public function test_daftar_peserta_dapat_dibuka_administrator(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan(), 2);
        $nama = $tantangan->peserta()->first()->name;

        $this->actingAs($this->admin)
            ->get(route('tantangan.peserta', $tantangan))
            ->assertOk()
            ->assertSee($nama);

        $this->actingAs($this->pengguna)
            ->get(route('tantangan.peserta', $tantangan))
            ->assertForbidden();
    }

    // --- Perbaikan tinjauan PM ---------------------------------------------------------------

    public function test_menghapus_kategori_tidak_menghapus_tantangannya(): void
    {
        $tantangan = $this->tantangan();

        DB::table('categories')->where('id', $this->kategori->id)->delete();

        $this->assertNotNull($tantangan->fresh());
        $this->assertNull($tantangan->fresh()->category_id);

        $this->actingAs($this->admin)->get(route('tantangan.index'))
            ->assertOk()
            ->assertSee('Kategori dihapus')
            ->assertDontSee('Kategori kosong');
    }

    public function test_menutup_tantangan_yang_mulai_hari_ini_langsung_berakhir_dan_tidak_bisa_diikuti(): void
    {
        // Hari ini 23 Nov: dulu end_date dipangkas ke start_date (23 Nov) dan statusnya tetap berjalan.
        $tantangan = $this->denganPeserta($this->tantangan(['start_date' => '2026-11-23', 'end_date' => '2026-12-06']));

        $this->actingAs($this->admin)->delete(route('tantangan.destroy', $tantangan));

        $tantangan->refresh();
        $this->assertSame('berakhir', $tantangan->status());
        $this->assertSame('Dibatalkan', $tantangan->statusTerbaca());
        $this->assertSame('2026-12-06', $tantangan->end_date->toDateString());
        $this->assertSame(0, Challenge015::berjalan()->count());
        $this->assertSame(1, Challenge015::berakhir()->count());

        $this->actingAs($this->pengguna)->get(route('ikut.daftar'))->assertDontSee($tantangan->title);
        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan))->assertSessionHasErrors();
    }

    public function test_menutup_tantangan_akan_datang_langsung_berakhir(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan(['start_date' => '2026-12-01', 'end_date' => '2026-12-14']));

        $this->actingAs($this->admin)->delete(route('tantangan.destroy', $tantangan));

        $this->assertSame('berakhir', $tantangan->fresh()->status());
        $this->assertSame(0, Challenge015::akanDatang()->count());
    }

    public function test_peserta_tantangan_yang_ditutup_tidak_dinilai_dan_tidak_dibayar(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan());
        $sebelum = ChallengeUser015::query()->where('challenge_id', $tantangan->id)->first();

        $this->actingAs($this->admin)->delete(route('tantangan.destroy', $tantangan));

        // Lewati tanggal berakhir aslinya: tantangan biasa akan dinilai di titik ini.
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:00', 'Asia/Jakarta'));
        $this->artisan('tantangan:hitung-kemajuan')->assertSuccessful();

        $sesudah = ChallengeUser015::query()->where('challenge_id', $tantangan->id)->first();
        $this->assertSame($sebelum->status, $sesudah->status);
        $this->assertSame((float) $sebelum->progress, (float) $sesudah->progress);
        $this->assertSame(0, DB::table('point_logs')->count());
    }

    public function test_tantangan_berakhir_tidak_bisa_diubah_dan_tombolnya_disembunyikan(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-11-01', 'end_date' => '2026-11-14']);

        $this->actingAs($this->admin)
            ->put(route('tantangan.update', $tantangan), $this->isian([
                'start_date' => '2026-11-01', 'end_date' => '2026-11-14', 'reward_points' => '900',
            ]))
            ->assertRedirect(route('tantangan.index', ['tab' => 'berakhir']));

        $this->assertSame(500, $tantangan->fresh()->reward_points);

        $this->actingAs($this->admin)->get(route('tantangan.index', ['tab' => 'berakhir']))
            ->assertOk()
            ->assertDontSee('modal-tantangan-ubah-'.$tantangan->id.'"', false)
            ->assertDontSee(route('tantangan.destroy', $tantangan), false);
    }

    public function test_jumlah_peserta_tidak_menghitung_yang_mundur(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan(), 3);
        DB::table('challenge_user')->where('challenge_id', $tantangan->id)->limit(1)
            ->update(['status' => 'mundur']);
        $mundur = DB::table('challenge_user')->where('challenge_id', $tantangan->id)->where('status', 'mundur')->count();
        $this->assertSame(1, $mundur);

        $this->actingAs($this->admin)->get(route('tantangan.index'))
            ->assertSee('2 orang')
            ->assertDontSee('3 orang');

        $this->actingAs($this->pengguna)->get(route('ikut.daftar'))
            ->assertSee('2 orang');
    }

    public function test_tantangan_yang_pesertanya_semua_mundur_tetap_ditutup_bukan_dihapus(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan());
        DB::table('challenge_user')->where('challenge_id', $tantangan->id)->update(['status' => 'mundur']);

        $this->actingAs($this->admin)->delete(route('tantangan.destroy', $tantangan));

        $this->assertNotNull($tantangan->fresh());
        $this->assertNotNull($tantangan->fresh()->closed_at);
    }

    public function test_warna_pelat_status_peserta_mengikuti_status_pbi_15(): void
    {
        $tantangan = $this->tantangan();
        foreach (['selesai' => 'ct-pelat--aman', 'gagal' => 'ct-pelat--terlampaui', 'mundur' => 'ct-pelat--netral'] as $status => $kelas) {
            $tantangan->peserta()->attach(User314::factory()->create()->id, ['status' => $status, 'progress' => 0]);
        }

        $html = $this->actingAs($this->admin)->get(route('tantangan.peserta', $tantangan))->assertOk()->getContent();

        foreach (['ct-pelat--aman', 'ct-pelat--terlampaui', 'ct-pelat--netral'] as $kelas) {
            $this->assertStringContainsString($kelas, $html);
        }
    }

    // Formulir tambah dan formulir ubah tiap tantangan dirender di halaman yang sama. Kalau isiannya
    // memakai id yang sama, label "Judul tantangan" di panel ubah menunjuk ke isian panel tambah,
    // dan pembaca layar membacakan kolom yang salah (README, aturan aksesibilitas 1).
    public function test_halaman_kelola_tantangan_tidak_punya_id_kembar(): void
    {
        $this->tantangan(['title' => 'Sedang Berjalan']);
        $this->tantangan(['title' => 'Akan Datang', 'start_date' => '2026-12-01', 'end_date' => '2026-12-15']);

        $html = $this->actingAs($this->admin)->get(route('tantangan.index'))->assertOk()->getContent();

        preg_match_all('/\sid="([^"]+)"/', $html, $cocok);
        $kembar = array_keys(array_filter(array_count_values($cocok[1]), fn ($jumlah) => $jumlah > 1));

        $this->assertSame([], $kembar, 'id kembar: '.implode(', ', $kembar));
    }

    // --- Laporan dampak tantangan berakhir ----------------------------------------------------

    // Satu baris challenge_user persis seperti yang ditulis penjadwal PBI-15.
    private function barisPeserta(Challenge015 $tantangan, array $kolom): void
    {
        DB::table('challenge_user')->insert($kolom + [
            'challenge_id' => $tantangan->id,
            'user_id' => User314::factory()->create()->id,
            'status' => 'gagal',
            'progress' => 0,
            'baseline_emission' => null,
            'baseline_is_fallback' => null,
            'current_avg' => null,
            'joined_at' => Carbon::parse('2026-10-30 08:00', 'Asia/Jakarta'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // Tantangan 1-14 Nov 2026 (14 hari, sudah berakhir per 23 Nov) dengan lima peserta:
    //  A lulus : (10 - 7) x 14 hari            = +42 kg
    //  B gagal : (5 - 6) x 7 hari (masuk 8 Nov) =  -7 kg -> total bersih 35 kg
    //  C mundur, D garis dasar pengganti, E tidak mencatat: tidak ikut dijumlah ke kg.
    private function tantanganBerakhirDenganHasil(): Challenge015
    {
        $tantangan = $this->tantangan(['title' => 'Listrik November', 'start_date' => '2026-11-01', 'end_date' => '2026-11-14']);

        $this->barisPeserta($tantangan, ['status' => 'selesai', 'progress' => 30, 'baseline_emission' => 10, 'baseline_is_fallback' => false, 'current_avg' => 7]);
        $this->barisPeserta($tantangan, ['baseline_emission' => 5, 'baseline_is_fallback' => false, 'current_avg' => 6,
            'joined_at' => Carbon::parse('2026-11-08 06:00', 'Asia/Jakarta')]);
        $this->barisPeserta($tantangan, ['status' => 'mundur', 'baseline_emission' => 9, 'baseline_is_fallback' => false, 'current_avg' => 1]);
        $this->barisPeserta($tantangan, ['baseline_emission' => 8, 'baseline_is_fallback' => true, 'current_avg' => 2]);
        $this->barisPeserta($tantangan, ['baseline_emission' => 4, 'baseline_is_fallback' => false, 'current_avg' => null]);

        $pemenang = DB::table('challenge_user')->where('challenge_id', $tantangan->id)->where('status', 'selesai')->value('user_id');
        DB::table('point_logs')->insert(['user_id' => $pemenang, 'points' => 500, 'reason' => 'Hadiah tantangan #'.$tantangan->id, 'created_at' => now()]);
        // Poin tantangan lain tidak boleh ikut terjumlah.
        DB::table('point_logs')->insert(['user_id' => $pemenang, 'points' => 99, 'reason' => 'Hadiah tantangan #999', 'created_at' => now()]);

        return $tantangan;
    }

    public function test_dampak_dihitung_bersih_dan_memisahkan_peserta_tanpa_pembanding(): void
    {
        $dampak = app(\App\Services\DampakTantangan015::class)->untuk($this->tantanganBerakhirDenganHasil());

        $this->assertTrue($dampak['dinilai']);
        $this->assertSame(4, $dampak['peserta']);
        $this->assertSame(1, $dampak['mundur']);
        $this->assertSame(1, $dampak['lulus']);
        $this->assertSame(3, $dampak['gagal']);
        $this->assertEquals(25, $dampak['persen_lulus']);
        $this->assertSame(35.0, $dampak['kg_bersih']);
        $this->assertSame(2, $dampak['kg_terhitung']);
        $this->assertSame(1, $dampak['tanpa_pembanding']);
        $this->assertSame(1, $dampak['tanpa_catatan']);
        $this->assertSame(500, $dampak['poin_dibayar']);
    }

    public function test_tantangan_yang_belum_berakhir_tidak_punya_laporan_dampak(): void
    {
        $berjalan = $this->denganPeserta($this->tantangan());

        $this->assertNull(app(\App\Services\DampakTantangan015::class)->untuk($berjalan));
        $this->actingAs($this->admin)->get(route('tantangan.peserta', $berjalan))
            ->assertOk()->assertDontSee('Hasil tantangan');
    }

    public function test_tantangan_yang_ditutup_admin_dilaporkan_tidak_dinilai(): void
    {
        $tantangan = $this->denganPeserta($this->tantangan());
        $tantangan->forceFill(['closed_at' => now()])->save();

        $dampak = app(\App\Services\DampakTantangan015::class)->untuk($tantangan->fresh());
        $this->assertFalse($dampak['dinilai']);

        $this->actingAs($this->admin)->get(route('tantangan.peserta', $tantangan))
            ->assertOk()->assertSee('dibatalkan admin, jadi pesertanya tidak dinilai');
        $this->actingAs($this->admin)->get(route('tantangan.index', ['tab' => 'berakhir']))
            ->assertOk()->assertSee('Tidak dinilai');
    }

    public function test_halaman_peserta_dan_tab_berakhir_menampilkan_dampak_beserta_aturannya(): void
    {
        $tantangan = $this->tantanganBerakhirDenganHasil();

        $this->actingAs($this->admin)->get(route('tantangan.peserta', $tantangan))
            ->assertOk()
            ->assertSee('Hasil tantangan')
            ->assertSee('1 dari 4')
            ->assertSee('Emisi terpangkas')
            ->assertSee('Cara menghitung emisi')
            ->assertSee('1 peserta belum punya catatan sebelum ikut sebagai pembanding; 1 peserta tidak mencatat kegiatan selama tantangan.');

        $this->actingAs($this->admin)->get(route('tantangan.index', ['tab' => 'berakhir']))
            ->assertOk()
            ->assertSeeText('1 lulus · 35 kg CO2e terpangkas');
    }

    public function test_total_emisi_yang_naik_ditulis_bertambah_bukan_terpangkas(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-11-01', 'end_date' => '2026-11-14']);
        $this->barisPeserta($tantangan, ['baseline_emission' => 2, 'baseline_is_fallback' => false, 'current_avg' => 2.5]);

        $dampak = app(\App\Services\DampakTantangan015::class)->untuk($tantangan);

        $this->assertSame(-7.0, $dampak['kg_bersih']);
        $this->assertSame('7 kg CO2e bertambah', \App\Services\DampakTantangan015::kgTerbaca($dampak['kg_bersih']));
        $this->actingAs($this->admin)->get(route('tantangan.peserta', $tantangan))
            ->assertOk()->assertSee('Emisi bertambah');
    }

    // --- Formulir disamakan dengan formulir lencana -------------------------------------------

    public function test_formulir_tantangan_memakai_modal_dua_kolom_dan_kartu_kategori_seperti_lencana(): void
    {
        $this->tantangan();

        $this->actingAs($this->admin)->get(route('tantangan.index'))
            ->assertOk()
            ->assertSee('id="modal-tantangan-tambah"', false)
            ->assertSee('ct-lencana-formulir ct-tantangan-formulir', false)
            ->assertSee('id="tantangan-tambah-kategori-'.$this->kategori->id.'"', false)
            ->assertSee('Pengguna harus ikut dulu; hasilnya lulus atau gagal di akhir periode.')
            ->assertDontSee('ct-panel-geser', false);
    }

    public function test_galat_validasi_membuka_lagi_modal_yang_dikirim_dan_isiannya_tidak_bocor(): void
    {
        $lain = $this->tantangan(['title' => 'Tantangan Lain', 'start_date' => '2026-12-01', 'end_date' => '2026-12-15']);

        $this->actingAs($this->admin)
            ->from(route('tantangan.index'))
            ->post(route('tantangan.store'), $this->isian(['title' => '', '_modal' => 'modal-tantangan-tambah', '_tab' => 'berjalan']))
            ->assertRedirect(route('tantangan.index'));

        $html = $this->actingAs($this->admin)->get(route('tantangan.index'))->assertOk()->getContent();

        $this->assertStringContainsString('var modalGalat = "modal-tantangan-tambah"', $html);
        // Kategori kiriman tercentang di modal tambah saja; modal ubah tetap memakai nilai tersimpan.
        $this->assertMatchesRegularExpression('/id="tantangan-tambah-kategori-'.$this->kategori->id.'"\s+required\s+checked/', $html);
        $this->assertStringContainsString('id="tantangan-ubah-'.$lain->id.'-kategori-'.$this->kategori->id.'"', $html);
    }
}
