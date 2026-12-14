<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Models\PointLog015;
use App\Models\User314;
use App\Services\PenghitungKemajuanTantangan015;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

// PBI-15 Keikutsertaan Tantangan (KF-16) - Modul Gamifikasi (Man-015).
class KeikutsertaanTantanganTest015 extends TestCase
{
    use RefreshDatabase;

    private User314 $pengguna;

    private Category $kategori;

    private int $faktorId;

    protected function setUp(): void
    {
        parent::setUp();
        // 23 November 2026, pukul 09.00 WIB.
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00', 'Asia/Jakarta'));

        Role::firstOrCreate(['name' => 'administrator', 'guard_name' => 'web']);
        $peranPengguna = Role::firstOrCreate(['name' => 'pengguna', 'guard_name' => 'web']);

        $this->pengguna = User314::factory()->create(['role_id' => $peranPengguna->id, 'points' => 0]);
        $this->pengguna->assignRole('pengguna');

        $this->kategori = Category::create(['name' => 'Transportasi', 'code' => 'transportasi', 'is_active' => true]);

        // Faktor emisi milik modul Data Master; di sini hanya dibutuhkan sebagai kunci asing
        // supaya catatan aktivitas bisa ditulis.
        $this->faktorId = (int) DB::table('emission_factors')->insertGetId([
            'category_id' => $this->kategori->id,
            'name' => 'Motor Bensin',
            'unit' => 'km',
            'factor_value' => 0.1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function tantangan(array $ubah = []): Challenge015
    {
        return Challenge015::create($ubah + [
            'category_id' => $this->kategori->id,
            'title' => 'Seminggu Tanpa Motor',
            'description' => 'Tinggalkan motor selama periode tantangan.',
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-30',
            'reduction_target' => 15,
            'reward_points' => 150,
        ]);
    }

    private function catat(string $tanggal, float $emisi, ?User314 $pengguna = null): void
    {
        DB::table('activities')->insert([
            'user_id' => ($pengguna ?? $this->pengguna)->id,
            'emission_factor_id' => $this->faktorId,
            'amount' => 1,
            'emission' => $emisi,
            'activity_date' => $tanggal,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function keikutsertaan(Challenge015 $tantangan, ?User314 $pengguna = null): ChallengeUser015
    {
        return ChallengeUser015::query()
            ->with(['tantangan', 'pengguna'])
            ->where('challenge_id', $tantangan->id)
            ->where('user_id', ($pengguna ?? $this->pengguna)->id)
            ->firstOrFail();
    }

    // --- Akses dan alur dasar ----------------------------------------------------------------

    public function test_tamu_dipantulkan_ke_halaman_masuk(): void
    {
        $this->get(route('ikut.daftar'))->assertRedirect(route('auth.masuk'));
        $this->get(route('ikut.index'))->assertRedirect(route('auth.masuk'));
    }

    public function test_pengguna_dapat_mengikuti_tantangan_yang_terbuka(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->pengguna)
            ->post(route('ikut.store', $tantangan))
            ->assertRedirect(route('ikut.index'))
            ->assertSessionHas('sukses');

        $keikutsertaan = $this->keikutsertaan($tantangan);
        $this->assertSame('berjalan', $keikutsertaan->status);
        // joined_at mengunci garis dasar, jadi harus benar-benar terisi.
        $this->assertNotNull($keikutsertaan->joined_at);
    }

    // --- Pengujian wajib: aturan validasi ----------------------------------------------------

    public function test_satu_pengguna_hanya_boleh_mendaftar_satu_kali_per_tantangan(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $this->actingAs($this->pengguna)
            ->post(route('ikut.store', $tantangan))
            ->assertSessionHasErrors(['tantangan' => 'Kamu sudah mengikuti tantangan ini.']);

        $this->assertDatabaseCount('challenge_user', 1);
    }

    public function test_pendaftaran_ditolak_jika_tantangan_sudah_berakhir(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-10-01', 'end_date' => '2026-10-20']);

        $this->actingAs($this->pengguna)
            ->post(route('ikut.store', $tantangan))
            ->assertSessionHasErrors(['tantangan' => 'Tantangan ini sudah ditutup.']);

        $this->assertDatabaseCount('challenge_user', 0);
    }

    public function test_status_hanya_menerima_nilai_yang_dikenal(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->pengguna)
            ->post(route('ikut.store', $tantangan), ['status' => 'mangkir'])
            ->assertSessionHasErrors('status');

        // Keempat nilai README tetap diterima.
        foreach (ChallengeUser015::STATUS as $status) {
            $this->actingAs($this->pengguna)
                ->post(route('ikut.store', $tantangan), ['status' => $status])
                ->assertSessionDoesntHaveErrors('status');
        }
    }

    public function test_progress_hanya_menerima_nol_sampai_seratus(): void
    {
        $tantangan = $this->tantangan();

        foreach (['-1', '100.01', 'banyak'] as $nilai) {
            $this->actingAs($this->pengguna)
                ->post(route('ikut.store', $tantangan), ['progress' => $nilai])
                ->assertSessionHasErrors('progress');
        }

        $this->actingAs($this->pengguna)
            ->post(route('ikut.store', $tantangan), ['progress' => '62.5'])
            ->assertSessionDoesntHaveErrors('progress');
    }

    public function test_pendaftaran_ganda_ditolak_lewat_kunci_unik_di_basis_data(): void
    {
        $tantangan = $this->tantangan();

        $baris = [
            'challenge_id' => $tantangan->id,
            'user_id' => $this->pengguna->id,
            'status' => 'berjalan',
            'progress' => 0,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('challenge_user')->insert($baris);

        // Kunci utama gabungan (user_id + challenge_id) yang menolak, bukan pemeriksaan di PHP:
        // jalur apa pun yang melewati validasi tetap tidak bisa membuat baris kedua.
        $this->expectException(QueryException::class);

        try {
            DB::table('challenge_user')->insert($baris);
        } finally {
            $this->assertDatabaseCount('challenge_user', 1);
        }
    }

    // --- Pengujian wajib: perhitungan kemajuan -----------------------------------------------

    public function test_kemajuan_terhitung_benar_untuk_penurunan_dua_puluh_persen(): void
    {
        // Tantangan 15 hari: 16-30 Nov. Pengguna mendaftar pada hari pertama.
        $tantangan = $this->tantangan();

        // Garis dasar: 15 hari sebelum mendaftar, 5 kg/hari.
        for ($i = 1; $i <= 15; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->subDays($i)->toDateString(), 5);
        }

        // Selama tantangan sampai hari ini (16-23 Nov, 8 hari): 4 kg/hari = turun 20%.
        for ($i = 0; $i <= 7; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->addDays($i)->toDateString(), 4);
        }

        // Garis dasar diukur dari periode sebelum ia mendaftar, jadi tanggal pendaftarannya
        // menentukan jendela pembanding: di sini ia ikut pada hari pertama tantangan.
        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00', 'Asia/Jakarta'));
        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00', 'Asia/Jakarta'));

        $keikutsertaan = $this->keikutsertaan($tantangan);
        $penghitung = app(PenghitungKemajuanTantangan015::class);
        $penghitung->perbarui($keikutsertaan);
        $rincian = $penghitung->hitung($keikutsertaan);

        $this->assertSame(5.0, (float) $rincian['garis_dasar']);
        $this->assertSame(4.0, (float) $rincian['rata_sekarang']);
        $this->assertSame(20.0, (float) $rincian['progress']);
        $this->assertSame(20.0, (float) $this->keikutsertaan($tantangan)->progress);
    }

    public function test_tanpa_catatan_kemajuan_nol_bukan_seratus(): void
    {
        $tantangan = $this->tantangan();

        // Punya kebiasaan sebelumnya, tetapi tidak mencatat apa pun selama tantangan.
        for ($i = 1; $i <= 15; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->subDays($i)->toDateString(), 6);
        }

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $rincian = app(PenghitungKemajuanTantangan015::class)->hitung($this->keikutsertaan($tantangan));

        $this->assertFalse($rincian['ada_catatan']);
        $this->assertSame(0.0, (float) $rincian['progress']);
    }

    public function test_pengguna_tanpa_riwayat_memakai_garis_dasar_pengganti(): void
    {
        $tantangan = $this->tantangan();

        // Riwayat milik orang lain: dipakai sebagai rata-rata pengganti.
        $orangLain = User314::factory()->create();
        for ($i = 1; $i <= 10; $i++) {
            $this->catat(Carbon::parse('2026-11-23')->subDays($i)->toDateString(), 8, $orangLain);
        }

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $rincian = app(PenghitungKemajuanTantangan015::class)->hitung($this->keikutsertaan($tantangan));

        $this->assertTrue($rincian['garis_dasar_pengganti']);
        $this->assertGreaterThan(0.0, (float) $rincian['garis_dasar']);
    }

    // --- Pengujian wajib: poin hadiah --------------------------------------------------------

    public function test_poin_hadiah_muncul_di_point_logs_tepat_satu_kali(): void
    {
        // Tantangan yang periodenya sudah lewat, dan pesertanya melewati target.
        $tantangan = $this->tantangan(['start_date' => '2026-11-01', 'end_date' => '2026-11-14']);

        for ($i = 1; $i <= 14; $i++) {
            $this->catat(Carbon::parse('2026-11-01')->subDays($i)->toDateString(), 5);
        }
        for ($i = 0; $i <= 13; $i++) {
            $this->catat(Carbon::parse('2026-11-01')->addDays($i)->toDateString(), 2.5);
        }

        DB::table('challenge_user')->insert([
            'challenge_id' => $tantangan->id,
            'user_id' => $this->pengguna->id,
            'status' => 'berjalan',
            'progress' => 0,
            'joined_at' => Carbon::parse('2026-11-01 07:00', 'Asia/Jakarta'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Penjadwal dijalankan dua kali: tantangan yang selesai tepat saat perhitungan berjalan
        // bisa terperiksa berulang, dan peserta tidak boleh dibayar dua kali.
        $this->artisan('tantangan:hitung-kemajuan')->assertSuccessful();
        $this->artisan('tantangan:hitung-kemajuan')->assertSuccessful();

        $this->assertSame('selesai', $this->keikutsertaan($tantangan)->status);
        $this->assertSame(1, PointLog015::query()
            ->where('user_id', $this->pengguna->id)
            ->hadiahTantangan($tantangan->id)
            ->count());
        $this->assertSame(150, (int) $this->pengguna->fresh()->points);
    }

    public function test_peserta_yang_tidak_mencapai_target_dinilai_gagal_tanpa_poin(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-11-01', 'end_date' => '2026-11-14']);

        for ($i = 1; $i <= 14; $i++) {
            $this->catat(Carbon::parse('2026-11-01')->subDays($i)->toDateString(), 5);
        }
        // Turun 4% saja, target 15%.
        for ($i = 0; $i <= 13; $i++) {
            $this->catat(Carbon::parse('2026-11-01')->addDays($i)->toDateString(), 4.8);
        }

        DB::table('challenge_user')->insert([
            'challenge_id' => $tantangan->id,
            'user_id' => $this->pengguna->id,
            'status' => 'berjalan',
            'progress' => 0,
            'joined_at' => Carbon::parse('2026-11-01 07:00', 'Asia/Jakarta'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('tantangan:hitung-kemajuan')->assertSuccessful();

        $this->assertSame('gagal', $this->keikutsertaan($tantangan)->status);
        $this->assertSame(0, PointLog015::query()->where('user_id', $this->pengguna->id)->count());
    }

    public function test_hasil_yang_sudah_dinilai_tidak_dibalik_saat_penjadwal_jalan_lagi(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-11-01', 'end_date' => '2026-11-14']);
        $lain = User314::factory()->create(['is_active' => true]);

        // Keduanya sudah dinilai oleh penjadwal malam sebelumnya. Tanpa catatan apa pun,
        // perhitungan ulang akan menilai yang lulus menjadi gagal; catatan susulan sebaliknya
        // bisa mengangkat yang gagal menjadi lulus. Hasil akhir periode tidak boleh berubah.
        foreach ([[$this->pengguna, 'selesai', 40], [$lain, 'gagal', 4]] as [$orang, $status, $progress]) {
            DB::table('challenge_user')->insert([
                'challenge_id' => $tantangan->id,
                'user_id' => $orang->id,
                'status' => $status,
                'progress' => $progress,
                'joined_at' => Carbon::parse('2026-11-01 07:00', 'Asia/Jakarta'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        for ($i = 0; $i <= 13; $i++) {
            $this->catat(Carbon::parse('2026-11-01')->addDays($i)->toDateString(), 0.1, $lain);
        }

        $this->artisan('tantangan:hitung-kemajuan')
            ->expectsOutputToContain('berubah: 0')
            ->assertSuccessful();

        $lulus = $this->keikutsertaan($tantangan);
        $this->assertSame('selesai', $lulus->status);
        $this->assertEquals(40, (float) $lulus->progress);
        $this->assertSame('gagal', $this->keikutsertaan($tantangan, $lain)->status);

        // Yang lulus tapi hadiahnya belum tercatat tetap dibayar, tepat satu kali.
        $this->assertSame(1, PointLog015::query()
            ->where('user_id', $this->pengguna->id)
            ->hadiahTantangan($tantangan->id)
            ->count());
        $this->assertSame(0, PointLog015::query()->where('user_id', $lain->id)->count());
    }

    // --- Pengujian wajib: papan peringkat membaca angka ini ----------------------------------

    public function test_papan_peringkat_membaca_poin_ini_tanpa_perubahan_di_modul_akun(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-11-01', 'end_date' => '2026-11-14']);

        // Poin hadiah ditulis lewat jalur modul Gamifikasi.
        app(PenghitungKemajuanTantangan015::class)->bayarHadiah($this->pengguna, $tantangan);

        // Papan peringkat memakai cache lima menit; dikosongkan dulu supaya yang diuji kuerinya.
        Cache::flush();

        $jawaban = $this->actingAs($this->pengguna)->get(route('peringkat.index'));

        $jawaban->assertOk()->assertSee($this->pengguna->name);

        // Angka yang dibaca modul Akun diambil langsung dari point_logs, tanpa kolom tambahan
        // maupun perubahan apa pun di kuerinya.
        $jumlah = (int) DB::table('point_logs')->where('user_id', $this->pengguna->id)->sum('points');
        $this->assertSame(150, $jumlah);
        $jawaban->assertSee((string) $jumlah);
    }

    // --- Mundur dan pendaftaran ulang --------------------------------------------------------

    public function test_mengundurkan_diri_tidak_menarik_poin_dan_tidak_menghapus_barisnya(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));
        app(PenghitungKemajuanTantangan015::class)->bayarHadiah($this->pengguna, $tantangan);

        $this->actingAs($this->pengguna)
            ->delete(route('ikut.destroy', $tantangan))
            ->assertRedirect(route('ikut.index'))
            ->assertSessionHas('sukses');

        $this->assertSame('mundur', $this->keikutsertaan($tantangan)->status);
        $this->assertDatabaseCount('challenge_user', 1);
        $this->assertSame(1, PointLog015::query()->hadiahTantangan($tantangan->id)->count());
    }

    public function test_boleh_mendaftar_lagi_setelah_mundur_dan_garis_dasarnya_dihitung_ulang(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));
        $pertama = $this->keikutsertaan($tantangan)->joined_at;

        $this->actingAs($this->pengguna)->delete(route('ikut.destroy', $tantangan));

        Carbon::setTestNow(Carbon::parse('2026-11-25 09:00', 'Asia/Jakarta'));

        $this->actingAs($this->pengguna)
            ->post(route('ikut.store', $tantangan))
            ->assertSessionDoesntHaveErrors();

        $kedua = $this->keikutsertaan($tantangan);

        $this->assertSame('berjalan', $kedua->status);
        $this->assertTrue($kedua->joined_at->greaterThan($pertama));
        $this->assertDatabaseCount('challenge_user', 1);
    }

    public function test_tidak_boleh_memundurkan_keikutsertaan_orang_lain(): void
    {
        $tantangan = $this->tantangan();
        $orangLain = User314::factory()->create();

        $this->actingAs($orangLain)->post(route('ikut.store', $tantangan));

        $this->actingAs($this->pengguna)
            ->delete(route('ikut.destroy', $tantangan))
            ->assertNotFound();

        $this->assertSame('berjalan', $this->keikutsertaan($tantangan, $orangLain)->status);
    }

    // --- Layar dan API -----------------------------------------------------------------------

    public function test_halaman_tantangan_saya_kosong_saat_belum_ikut_apa_pun(): void
    {
        $this->actingAs($this->pengguna)
            ->get(route('ikut.index'))
            ->assertOk()
            ->assertSee('Kamu belum mengikuti tantangan');
    }

    public function test_daftar_tantangan_menandai_yang_sedang_diikuti(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->pengguna)->get(route('ikut.daftar'))->assertOk()->assertSee('Ikuti');

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $this->actingAs($this->pengguna)
            ->get(route('ikut.daftar'))
            ->assertOk()
            ->assertSee('Sedang Diikuti');
    }

    public function test_api_progres_mengirim_bentuk_yang_dipakai_batang_kemajuan(): void
    {
        $tantangan = $this->tantangan();

        for ($i = 1; $i <= 15; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->subDays($i)->toDateString(), 5);
        }
        for ($i = 0; $i <= 7; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->addDays($i)->toDateString(), 4);
        }

        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00', 'Asia/Jakarta'));
        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00', 'Asia/Jakarta'));

        app(PenghitungKemajuanTantangan015::class)->perbarui($this->keikutsertaan($tantangan));

        $this->actingAs($this->pengguna)
            ->getJson(route('ikut.progres'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['tantangan_id', 'judul', 'status', 'progres', 'garis_dasar', 'rata_sekarang', 'sisa_hari', 'poin_hadiah']],
            ])
            ->assertJsonPath('data.0.progres', fn ($nilai) => (float) $nilai === 20.0)
            ->assertJsonPath('data.0.sisa_hari', 7)
            ->assertJsonPath('data.0.poin_hadiah', 150);
    }

    public function test_peserta_yang_mundur_tidak_ikut_dihitung_penjadwal(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));
        $this->actingAs($this->pengguna)->delete(route('ikut.destroy', $tantangan));

        $this->artisan('tantangan:hitung-kemajuan')
            ->expectsOutputToContain('Kemajuan diperiksa: 0 peserta')
            ->assertSuccessful();

        $this->assertSame('mundur', $this->keikutsertaan($tantangan)->status);
    }

    // --- Perbaikan tinjauan PM ---------------------------------------------------------------

    public function test_penjadwal_tidak_melewatkan_peserta_saat_satu_tantangan_lebih_dari_dua_ratus(): void
    {
        // Dua tantangan: yang pertama 250 peserta, jadi batas cicilan 200 baris jatuh di
        // tengahnya. Dengan chunkById(..., 'challenge_id') 50 peserta sisanya terlewat.
        $ramai = $this->tantangan();
        $sepi = $this->tantangan(['title' => 'Tantangan Sepi']);

        $pengguna = User314::factory()->count(250)->create(['is_active' => true]);

        $baris = $pengguna->map(fn (User314 $u) => [
            'challenge_id' => $ramai->id,
            'user_id' => $u->id,
            // Status warisan "aktif" ditulis ulang jadi "berjalan" begitu barisnya diperiksa,
            // jadi sisa "aktif" setelah penjadwal jalan berarti ada peserta yang terlewat.
            'status' => 'aktif',
            'progress' => 0,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();
        $baris[] = ['challenge_id' => $sepi->id, 'user_id' => $this->pengguna->id, 'status' => 'aktif',
            'progress' => 0, 'joined_at' => now(), 'created_at' => now(), 'updated_at' => now()];

        foreach (array_chunk($baris, 100) as $potongan) {
            DB::table('challenge_user')->insert($potongan);
        }

        $this->artisan('tantangan:hitung-kemajuan')
            ->expectsOutputToContain('Kemajuan diperiksa: 251 peserta')
            ->assertSuccessful();

        $this->assertSame(0, DB::table('challenge_user')->where('status', 'aktif')->count());
    }

    public function test_kemajuan_hanya_membaca_aktivitas_sekategori_dengan_tantangan(): void
    {
        $tantangan = $this->tantangan(); // kategori Transportasi

        $listrik = Category::create(['name' => 'Listrik', 'code' => 'listrik', 'is_active' => true]);
        $faktorListrik = (int) DB::table('emission_factors')->insertGetId([
            'category_id' => $listrik->id, 'name' => 'PLN', 'unit' => 'kWh', 'factor_value' => 0.8,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Transportasi: 5 kg/hari sebelum, 4 kg/hari selama = turun 20%.
        for ($i = 1; $i <= 15; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->subDays($i)->toDateString(), 5);
        }
        for ($i = 0; $i <= 7; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->addDays($i)->toDateString(), 4);
            // Listrik melonjak selama tantangan; tidak boleh menyeret kemajuan Transportasi.
            DB::table('activities')->insert([
                'user_id' => $this->pengguna->id, 'emission_factor_id' => $faktorListrik, 'amount' => 1,
                'emission' => 50, 'activity_date' => Carbon::parse('2026-11-16')->addDays($i)->toDateString(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00', 'Asia/Jakarta'));
        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00', 'Asia/Jakarta'));

        $rincian = app(PenghitungKemajuanTantangan015::class)->hitung($this->keikutsertaan($tantangan));

        $this->assertSame(5.0, (float) $rincian['garis_dasar']);
        $this->assertSame(4.0, (float) $rincian['rata_sekarang']);
        $this->assertSame(20.0, (float) $rincian['progress']);
    }

    public function test_kartu_tantangan_akan_datang_menampilkan_hitung_mundur_dan_tombol_mundur(): void
    {
        // Hari ini 23 Nov; tantangan mulai 1 Des = 8 hari lagi.
        $tantangan = $this->tantangan(['start_date' => '2026-12-01', 'end_date' => '2026-12-14']);

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSee('Mulai dalam 8 hari')
            ->assertSee('Akan Datang')
            ->assertSee('modal-mundur-'.$tantangan->id)
            ->assertDontSee('Periode berakhir');

        $this->actingAs($this->pengguna)->delete(route('ikut.destroy', $tantangan))->assertRedirect();
        $this->assertSame('mundur', $this->keikutsertaan($tantangan)->status);
    }

    // --- Integrasi lintas modul ---------------------------------------------------------------

    public function test_lonceng_notifikasi_memberi_judul_tantangan_bukan_judul_umum(): void
    {
        $tantangan = $this->tantangan();

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $notifikasi = $this->pengguna->fresh()->notifications()->latest()->first();

        $this->assertNotNull($notifikasi);
        $this->assertSame('Tantangan', $notifikasi->data['judul']);
    }

    public function test_sidebar_menampilkan_submenu_cari_tantangan_dan_tantangan_saya(): void
    {
        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSee('data-kelompok="tantangan"', false)
            ->assertSee('Cari Tantangan')
            ->assertSee('Tantangan Saya')
            ->assertSee(route('ikut.index'), false);
    }

    public function test_bayar_hadiah_membersihkan_cache_papan_peringkat(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-11-01', 'end_date' => '2026-11-14']);

        Cache::put('papan_peringkat_bulan_poin', ['basi'], now()->addMinutes(5));
        Cache::put('papan_peringkat_semua_penurunan', ['basi'], now()->addMinutes(5));

        $dibayar = app(PenghitungKemajuanTantangan015::class)->bayarHadiah($this->pengguna, $tantangan);

        $this->assertTrue($dibayar);
        $this->assertFalse(Cache::has('papan_peringkat_bulan_poin'));
        $this->assertFalse(Cache::has('papan_peringkat_semua_penurunan'));
    }

    // --- Tinjauan PM PBI-15 poin 4: garis dasar dan rata-rata disimpan ------------------------

    // Membuat peserta dengan garis dasar 5 kg/hari dan rata-rata 4 kg/hari, lalu menghitungnya.
    private function pesertaTerhitung(Challenge015 $tantangan): ChallengeUser015
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->subDays($i)->toDateString(), 5);
        }
        for ($i = 0; $i <= 7; $i++) {
            $this->catat(Carbon::parse('2026-11-16')->addDays($i)->toDateString(), 4);
        }

        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00', 'Asia/Jakarta'));
        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00', 'Asia/Jakarta'));

        app(PenghitungKemajuanTantangan015::class)->perbarui($this->keikutsertaan($tantangan));

        return $this->keikutsertaan($tantangan);
    }

    public function test_perbarui_menyimpan_garis_dasar_dan_rata_sekarang(): void
    {
        $baris = $this->pesertaTerhitung($this->tantangan());

        $this->assertSame(5.0, (float) $baris->baseline_emission);
        $this->assertFalse($baris->baseline_is_fallback);
        $this->assertSame(4.0, (float) $baris->current_avg);
    }

    public function test_garis_dasar_pengganti_tersimpan_sebagai_tanda(): void
    {
        $tantangan = $this->tantangan();

        $orangLain = User314::factory()->create();
        for ($i = 1; $i <= 10; $i++) {
            $this->catat(Carbon::parse('2026-11-23')->subDays($i)->toDateString(), 8, $orangLain);
        }

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $baris = $this->keikutsertaan($tantangan);

        $this->assertTrue($baris->baseline_is_fallback);
        $this->assertGreaterThan(0.0, (float) $baris->baseline_emission);
        // Belum mencatat apa pun selama tantangan: null, bukan nol emisi.
        $this->assertNull($baris->current_avg);
    }

    public function test_api_progres_membaca_angka_tersimpan_tanpa_menghitung_ulang(): void
    {
        $tantangan = $this->tantangan();
        $this->pesertaTerhitung($tantangan);

        // Catatan baru sesudah penjadwal berjalan: kalau API menghitung ulang, angkanya berubah.
        $this->catat('2026-11-23', 40);

        $this->actingAs($this->pengguna)
            ->getJson(route('ikut.progres'))
            ->assertOk()
            ->assertJsonPath('data.0.garis_dasar', fn ($nilai) => (float) $nilai === 5.0)
            ->assertJsonPath('data.0.rata_sekarang', fn ($nilai) => (float) $nilai === 4.0)
            ->assertJsonPath('data.0.garis_dasar_pengganti', false)
            ->assertJsonPath('data.0.progres', fn ($nilai) => (float) $nilai === 20.0);
    }

    public function test_api_progres_mengirim_null_untuk_baris_yang_belum_dihitung(): void
    {
        $tantangan = $this->tantangan();

        // Baris lama sebelum migrasi: ketiga kolom masih kosong.
        ChallengeUser015::query()->create([
            'user_id' => $this->pengguna->id,
            'challenge_id' => $tantangan->id,
            'status' => 'berjalan',
            'progress' => 0,
            'joined_at' => now(),
        ]);

        $this->actingAs($this->pengguna)
            ->getJson(route('ikut.progres'))
            ->assertOk()
            ->assertJsonPath('data.0.garis_dasar', null)
            ->assertJsonPath('data.0.garis_dasar_pengganti', null)
            ->assertJsonPath('data.0.rata_sekarang', null);

        $this->actingAs($this->pengguna)
            ->get(route('ikut.index'))
            ->assertOk()
            ->assertDontSee('Sebelum ikut');
    }

    public function test_kartu_menampilkan_garis_dasar_dan_rata_sekarang(): void
    {
        $this->pesertaTerhitung($this->tantangan());

        $this->actingAs($this->pengguna)
            ->get(route('ikut.index'))
            ->assertOk()
            ->assertSeeInOrder(['Sebelum ikut', '5 kg CO2e/hari', 'Sekarang', '4 kg CO2e/hari'])
            ->assertDontSee('Perkiraan dari rata-rata pengguna lain');
    }

    public function test_kartu_menyebut_emisi_yang_naik_dan_target_yang_tercapai(): void
    {
        $angka = ['baseline_emission' => 5, 'baseline_is_fallback' => false, 'calculated_at' => now()];
        $this->ikutLangsung($this->tantangan(['title' => 'Emisi Naik', 'end_date' => '2026-12-01']), $angka + ['current_avg' => 6]);
        $this->ikutLangsung($this->tantangan(['title' => 'Emisi Turun', 'end_date' => '2026-12-05', 'reduction_target' => 20]), $angka + ['current_avg' => 4, 'progress' => 20]);

        $this->actingAs($this->pengguna)->get(route('ikut.index'))->assertOk()
            ->assertSeeInOrder(['Emisi Naik', 'ct-banding__isi--naik', 'Naik 20%', 'Emisi Turun', 'ct-banding__tercapai', 'Turun 20%', 'target turun 20%'], false);
    }

    public function test_mendaftar_ulang_menghitung_ulang_garis_dasar_dari_tanggal_baru(): void
    {
        $tantangan = $this->tantangan();
        $this->pesertaTerhitung($tantangan);

        $this->actingAs($this->pengguna)->delete(route('ikut.destroy', $tantangan));

        // Daftar ulang 23 Nov: jendela pembandingnya kini 8-22 Nov (rata-rata 4,47 kg/hari),
        // bukan lagi 1-15 Nov (5 kg/hari).
        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $baris = $this->keikutsertaan($tantangan);

        $this->assertNotSame(5.0, (float) $baris->baseline_emission);
        $this->assertSame('berjalan', $baris->status);
    }

    // --- Tantangan Saya dipisah per bagian dan kartu mengajak mencatat (11 Des 2026) ----------

    private function ikutLangsung(Challenge015 $tantangan, array $ubah = []): void
    {
        ChallengeUser015::query()->create($ubah + [
            'user_id' => $this->pengguna->id,
            'challenge_id' => $tantangan->id,
            'status' => 'berjalan',
            'progress' => 0,
            'joined_at' => now(),
        ]);
    }

    public function test_tantangan_saya_dipisah_berjalan_akan_datang_dan_riwayat(): void
    {
        $this->ikutLangsung($this->tantangan(['title' => 'Tantangan Lampau', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10']), ['status' => 'gagal']);
        $this->ikutLangsung($this->tantangan(['title' => 'Tantangan Nanti', 'start_date' => '2026-12-01', 'end_date' => '2026-12-14']));
        $this->ikutLangsung($this->tantangan(['title' => 'Tantangan Kini']));

        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'id="bagian-berjalan"', 'Tantangan Kini',
                'id="bagian-akan-datang"', 'Tantangan Nanti',
                'id="bagian-riwayat"', 'Tantangan Lampau',
            ], false);
    }

    public function test_bagian_berjalan_tetap_tampil_dengan_ajakan_saat_kosong(): void
    {
        $this->ikutLangsung($this->tantangan(['start_date' => '2026-11-01', 'end_date' => '2026-11-10']), ['status' => 'gagal']);

        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSee('Tidak ada tantangan yang sedang berjalan.')
            ->assertSee('id="bagian-riwayat"', false)
            ->assertDontSee('id="bagian-akan-datang"', false);
    }

    public function test_riwayat_menampilkan_poin_yang_benar_benar_diterima(): void
    {
        $lulus = $this->tantangan(['title' => 'Tantangan Lulus', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10']);
        $gagal = $this->tantangan(['title' => 'Tantangan Gagal', 'start_date' => '2026-11-01', 'end_date' => '2026-11-05']);
        $this->ikutLangsung($lulus, ['status' => 'selesai', 'progress' => 30]);
        $this->ikutLangsung($gagal, ['status' => 'gagal', 'progress' => 5]);
        PointLog015::create([
            'user_id' => $this->pengguna->id,
            'points' => 150,
            'reason' => PointLog015::alasanHadiah($lulus->id),
            'created_at' => now(),
        ]);

        // Riwayat diurutkan dari yang paling baru berakhir.
        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSeeInOrder(['Tantangan Lulus', 'Poin diperoleh', '150', 'Tantangan Gagal', 'Poin diperoleh', 'Tidak ada']);
    }

    public function test_kartu_berjalan_mengajak_mencatat_dan_menyebut_waktu_hitung(): void
    {
        $tantangan = $this->tantangan();

        // Mendaftar langsung menghitung sekali, jadi waktunya tercatat pukul 09.00 WIB.
        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSee('data-ajak-catat', false)
            ->assertSee(route('aktivitas.create'), false)
            ->assertSee('Terakhir dihitung 23 Nov, 09.00')
            ->assertSee('Belum ada aktivitas yang tercatat selama tantangan.');
    }

    public function test_kartu_yang_belum_dihitung_tidak_mengaku_sudah_dihitung(): void
    {
        $this->ikutLangsung($this->tantangan());

        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSee('Belum dihitung. Angka pertamamu muncul setelah perhitungan malam nanti.')
            ->assertDontSee('Terakhir dihitung');
    }

    public function test_tantangan_akan_datang_tidak_menampilkan_batang_kemajuan(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-12-01', 'end_date' => '2026-12-14']);
        $this->ikutLangsung($tantangan);

        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertDontSee('data-kemajuan-isi="'.$tantangan->id.'"', false)
            ->assertDontSee('data-ajak-catat', false);
    }

    public function test_perbarui_mencatat_waktu_hitung_walau_angkanya_tetap(): void
    {
        $tantangan = $this->tantangan();
        $this->pesertaTerhitung($tantangan);
        $penghitung = app(PenghitungKemajuanTantangan015::class);

        // Satu jam kemudian, tanpa catatan baru: angkanya sama, tetapi waktu hitungnya maju.
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00', 'Asia/Jakarta'));
        $this->assertFalse($penghitung->perbarui($this->keikutsertaan($tantangan)));

        $this->assertSame(
            '2026-11-23 10:00',
            $this->keikutsertaan($tantangan)->calculated_at->timezone('Asia/Jakarta')->format('Y-m-d H:i')
        );
    }

    public function test_mendaftar_ulang_mengosongkan_waktu_hitung_lama(): void
    {
        $tantangan = $this->tantangan(['start_date' => '2026-12-01', 'end_date' => '2026-12-14']);
        $this->ikutLangsung($tantangan, ['status' => 'mundur', 'calculated_at' => now()->subDay()]);

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan));

        // Tantangan yang belum mulai tetap dihitung saat mendaftar; yang penting waktu lamanya
        // tidak terbawa: kalau ada, nilainya waktu pendaftaran kedua.
        $waktu = $this->keikutsertaan($tantangan)->calculated_at;
        $this->assertTrue($waktu === null || $waktu->equalTo(now()));
    }

    public function test_kartu_yang_baru_diikuti_disorot_dan_diberi_label(): void
    {
        $tantangan = $this->tantangan();
        $lain = $this->tantangan(['title' => 'Tantangan Lain']);
        $this->ikutLangsung($lain);

        $this->actingAs($this->pengguna)->post(route('ikut.store', $tantangan))
            ->assertSessionHas('baru_diikuti', $tantangan->id);

        $this->actingAs($this->pengguna)->withSession(['baru_diikuti' => $tantangan->id])
            ->get(route('ikut.index'))
            ->assertOk()
            ->assertSeeInOrder(['data-baru-diikuti', 'ct-tantangan-kartu--baru', 'Baru kamu ikuti', 'Seminggu Tanpa Motor'], false);

        // Tanpa penanda di sesi, tidak ada kartu yang disorot.
        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertDontSee('Baru kamu ikuti');
    }

    // --- Teks antarmuka seragam (11 Des 2026) -------------------------------------------------

    public function test_tantangan_yang_mulai_besok_terbaca_sama_di_kedua_halaman(): void
    {
        // Hari ini 23 Nov; tantangan mulai 24 Nov.
        $tantangan = $this->tantangan(['start_date' => '2026-11-24', 'end_date' => '2026-12-07']);

        $this->actingAs($this->pengguna)->get(route('ikut.daftar'))
            ->assertOk()
            ->assertSee('Mulai besok')
            ->assertDontSee('Mulai dalam 1 hari');

        $this->ikutLangsung($tantangan);

        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSee('Mulai besok')
            ->assertDontSee('Mulai dalam 1 hari');
    }

    public function test_tantangan_tanpa_kategori_terbaca_semua_kategori_bagi_pengguna(): void
    {
        $tantangan = $this->tantangan();
        $this->ikutLangsung($tantangan);
        DB::table('categories')->where('id', $this->kategori->id)->delete();

        // Tanpa kategori, kemajuan dihitung dari semua aktivitas, jadi itulah yang dikatakan kartu.
        $this->actingAs($this->pengguna)->get(route('ikut.index'))
            ->assertOk()
            ->assertSee('Semua kategori')
            ->assertDontSee('Kategori kosong')
            ->assertDontSee('Kategori dihapus');
    }
}
