<?php

namespace Tests\Feature;

use App\Models\Challenge015;
use App\Models\User;
use App\Services\RingkasanKomunitas111;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// KF-27 Statistik Dampak Komunitas (Alvin-111)
class StatistikKomunitasTest111 extends TestCase
{
    use RefreshDatabase;

    private int $faktorId;

    private int $kategoriId;

    /** @var array<string, User> */
    private array $orang = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Senin, 23 November 2026 pukul 09.00 WIB
        Carbon::setTestNow(Carbon::parse('2026-11-23 09:00', 'Asia/Jakarta'));

        $this->kategoriId = DB::table('categories')->insertGetId(['name' => 'Transportasi', 'is_active' => true]);
        $this->faktorId = DB::table('emission_factors')->insertGetId([
            'category_id' => $this->kategoriId, 'name' => 'Motor Bensin', 'unit' => 'km', 'factor_value' => 1, 'is_active' => true,
        ]);
    }

    private function orang(string $kunci, bool $aktif = true): User
    {
        return $this->orang[$kunci] = User::factory()->create([
            'name' => "Warga Rahasia {$kunci}",
            'email' => "rahasia.{$kunci}@contoh.test",
            'is_active' => $aktif,
        ]);
    }

    private function catat(User $pengguna, string $tanggal, float $emisi): void
    {
        DB::table('activities')->insert([
            'user_id' => $pengguna->id, 'emission_factor_id' => $this->faktorId, 'amount' => 1,
            'emission' => $emisi, 'activity_date' => $tanggal, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function tantangan(string $mulai, string $akhir): Challenge015
    {
        return Challenge015::create([
            'category_id' => $this->kategoriId, 'title' => 'Tantangan '.$mulai, 'description' => 'Uji',
            'start_date' => $mulai, 'end_date' => $akhir, 'reduction_target' => 15, 'reward_points' => 100,
        ]);
    }

    private function ikut(Challenge015 $tantangan, User $pengguna, string $status = 'berjalan'): void
    {
        DB::table('challenge_user')->insert([
            'user_id' => $pengguna->id, 'challenge_id' => $tantangan->id, 'status' => $status, 'progress' => 0,
            'joined_at' => Carbon::parse($tantangan->start_date->toDateString().' 08:00', 'Asia/Jakarta'),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function poin(User $pengguna, Carbon $kapan): void
    {
        DB::table('point_logs')->insert(['user_id' => $pengguna->id, 'points' => 10, 'reason' => 'Uji', 'created_at' => $kapan]);
    }

    // Tantangan 16-29 November (14 hari). Garis dasar = rata-rata harian 2-15 November,
    // hari berjalan sampai hari ini = 16-23 November = 8 hari.
    //   A: dasar 140/14 = 10/hari, sekarang 48/8 = 6/hari  -> (10 - 6) x 8 = 32 kg
    //   B: dasar  70/14 =  5/hari, sekarang 56/8 = 7/hari  -> naik, dihitung 0
    //   C: nonaktif, dasar 20/hari, sekarang 1/hari         -> tidak ikut (152 kg kalau ikut)
    //   D: tanpa riwayat (garis dasar pengganti)            -> tidak ikut
    //   E: mundur                                           -> tidak ikut
    //   F: dasar 7/hari, belum mencatat selama tantangan    -> tidak ikut
    // Pengguna aktif 30 hari (24 Okt - 23 Nov): A, B, D, F mencatat; G hanya dapat poin -> 5.
    // H mencatat 40 hari lalu, C dan I nonaktif -> tidak dihitung.
    // Tantangan selesai: A selesai, B gagal, C (nonaktif) selesai -> 1.
    private function siapkanDataUji(): void
    {
        foreach (['A', 'B', 'D', 'E', 'F', 'G', 'H'] as $k) {
            $this->orang($k);
        }
        $this->orang('C', false);
        $this->orang('I', false);
        ['A' => $a, 'B' => $b, 'C' => $c, 'D' => $d, 'E' => $e, 'F' => $f, 'G' => $g, 'H' => $h, 'I' => $i] = $this->orang;

        $berjalan = $this->tantangan('2026-11-16', '2026-11-29');
        foreach ([$a, $b, $c, $d, $f] as $p) {
            $this->ikut($berjalan, $p);
        }
        $this->ikut($berjalan, $e, 'mundur');

        $this->catat($a, '2026-11-10', 140);
        $this->catat($a, '2026-11-20', 48);
        $this->catat($b, '2026-11-10', 70);
        $this->catat($b, '2026-11-20', 56);
        $this->catat($c, '2026-11-10', 280);
        $this->catat($c, '2026-11-20', 8);
        $this->catat($d, '2026-11-20', 8);
        $this->catat($e, '2026-10-20', 300); // di luar 30 hari
        $this->catat($f, '2026-11-10', 98);
        $this->catat($h, '2026-10-14', 50);

        $this->poin($g, now()->subDays(5));
        $this->poin($i, now()->subDays(2));

        // Tantangan yang sudah berakhir: menyumbang hitungan "selesai", bukan penurunan
        // (A dan B tidak punya catatan sebelum 1 November, jadi garis dasarnya pengganti)
        $lalu = $this->tantangan('2026-11-01', '2026-11-14');
        $this->ikut($lalu, $a, 'selesai');
        $this->ikut($lalu, $b, 'gagal');
        $this->ikut($lalu, $c, 'selesai');

        // Tantangan yang belum dimulai belum punya hari berjalan
        $this->ikut($this->tantangan('2026-12-01', '2026-12-14'), $a);
    }

    public function test_angka_cocok_dengan_penjumlahan_manual(): void
    {
        $this->siapkanDataUji();

        $json = $this->getJson(route('komunitas.data'))->assertOk()->json();

        $this->assertEqualsWithDelta(32.0, $json['total_penurunan'], 0.001);
        $this->assertSame(5, $json['pengguna_aktif']);
        $this->assertSame(1, $json['tantangan_selesai']);
        $this->assertSame(1, $json['pohon']); // 32 / 22 = 1,45 -> 1
        $this->assertSame('Setara dengan 1 pohon menyerap karbon selama setahun.', $json['perbandingan']);
        $this->assertSame('kg CO2e', $json['satuan']);
        $this->assertFalse($json['basi']);
        $this->assertFalse($json['kosong']);
        $this->assertSame('2026-11-23T09:00:00+07:00', $json['diperbarui']);
        $this->assertSame('baru saja', $json['waktu_lalu']);
    }

    public function test_data_pengguna_nonaktif_tidak_ikut_dijumlahkan(): void
    {
        $this->siapkanDataUji();
        $layanan = app(RingkasanKomunitas111::class);
        $sebelum = $layanan->hitung();

        // C diaktifkan: penurunannya (20 - 1) x 8 = 152 kg, catatannya, dan tantangan selesainya ikut
        $this->orang['C']->forceFill(['is_active' => true])->save();
        $sesudah = $layanan->hitung();

        $this->assertEqualsWithDelta(32.0, $sebelum['total_penurunan'], 0.001);
        $this->assertEqualsWithDelta(184.0, $sesudah['total_penurunan'], 0.001);
        $this->assertSame($sebelum['pengguna_aktif'] + 1, $sesudah['pengguna_aktif']);
        $this->assertSame(2, $sesudah['tantangan_selesai']);
        $this->assertSame(8, $sesudah['pohon']); // 184 / 22 = 8,36
    }

    public function test_basis_data_kosong_semua_nol_dan_halaman_tetap_utuh(): void
    {
        // Cache masih dingin: halaman langsung terbuka dengan kerangka, angka diambil JS dari API
        $this->get(route('komunitas.index'))
            ->assertOk()
            ->assertSee('Jejak yang dipangkas bersama')
            ->assertSee('sk--memuat', false)
            ->assertSee('data-muat="1"', false)
            ->assertSee(route('komunitas.data'), false)
            ->assertSee('Data gabungan seluruh pengguna, tanpa nama siapa pun.');

        $json = $this->getJson(route('komunitas.data'))->assertOk()->json();
        $this->assertSame(0, $json['total_penurunan']);
        $this->assertSame(0, $json['pengguna_aktif']);
        $this->assertSame(0, $json['tantangan_selesai']);
        $this->assertSame(0, $json['pohon']);
        $this->assertSame('Setara dengan 0 pohon menyerap karbon selama setahun.', $json['perbandingan']);
        $this->assertTrue($json['kosong']);

        // Setelah cache terisi: nol ditulis apa adanya, bukan disembunyikan
        $this->get(route('komunitas.index'))
            ->assertOk()
            ->assertSee('0,0 kg CO2e')
            ->assertSee('0 pengguna')
            ->assertSee('0 tantangan')
            ->assertSee('0 pohon')
            ->assertSee('Angka akan tumbuh seiring pengguna mencatat.')
            ->assertSee('data-muat="0"', false)
            ->assertDontSee('sk--memuat', false);
    }

    public function test_tabel_tantangan_belum_ada_tetap_nol(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::drop('challenge_user');
        Schema::drop('point_logs');
        Schema::enableForeignKeyConstraints();
        $this->catat($this->orang('A'), '2026-11-20', 5);

        $json = $this->getJson(route('komunitas.data'))->assertOk()->json();
        $this->assertSame(0, $json['total_penurunan']);
        $this->assertSame(1, $json['pengguna_aktif']);
        $this->assertSame(0, $json['tantangan_selesai']);
    }

    public function test_tidak_ada_nama_atau_email_pengguna_yang_bocor(): void
    {
        $this->siapkanDataUji();
        $this->getJson(route('komunitas.data'))->assertOk(); // isi cache supaya halaman menulis angka

        $halaman = [
            $this->get(route('komunitas.index'))->assertOk()->assertSee('32,0 kg CO2e'),
            $this->get(route('beranda'))->assertOk()->assertSee('32,0 kg CO2e'),
            $this->getJson(route('komunitas.data'))->assertOk(),
        ];

        foreach ($halaman as $tanggapan) {
            foreach ($this->orang as $pengguna) {
                $tanggapan->assertDontSee($pengguna->name)->assertDontSee($pengguna->email)->assertDontSee('Warga Rahasia');
            }
        }

        // API hanya membawa angka gabungan
        $this->assertSame(
            ['basi', 'diperbarui', 'kosong', 'pengguna_aktif', 'perbandingan', 'pohon', 'satuan', 'tantangan_selesai', 'total_penurunan', 'waktu_lalu'],
            collect($this->getJson(route('komunitas.data'))->json())->keys()->sort()->values()->all()
        );
    }

    public function test_hasil_disimpan_di_cache_satu_jam(): void
    {
        $this->siapkanDataUji();
        $this->getJson(route('komunitas.data'))->assertJsonPath('pengguna_aktif', 5);

        // Pengguna baru mencatat: angka belum berubah selama cache masih berlaku
        $this->catat($this->orang('J'), '2026-11-23', 3);
        $this->travel(59)->minutes();
        $this->getJson(route('komunitas.data'))
            ->assertJsonPath('pengguna_aktif', 5)
            ->assertJsonPath('diperbarui', '2026-11-23T09:00:00+07:00')
            ->assertJsonPath('waktu_lalu', '59 menit lalu');

        // Lewat satu jam: dihitung ulang
        $this->travel(2)->minutes();
        $this->getJson(route('komunitas.data'))
            ->assertJsonPath('pengguna_aktif', 6)
            ->assertJsonPath('diperbarui', '2026-11-23T10:01:00+07:00')
            ->assertJsonPath('basi', false);
    }

    public function test_galat_menampilkan_angka_terakhir_dengan_catatan_waktu(): void
    {
        $this->siapkanDataUji();
        $this->getJson(route('komunitas.data'))->assertOk();

        // Dua jam kemudian cache satu jam sudah habis dan penghitungan gagal (tabel tidak terbaca)
        $this->travel(2)->hours();
        Schema::rename('activities', 'activities_rusak');

        $this->getJson(route('komunitas.data'))
            ->assertOk()
            ->assertJsonPath('basi', true)
            ->assertJsonPath('pengguna_aktif', 5)
            ->assertJsonPath('waktu_lalu', '2 jam lalu');

        // Halaman tetap menulis angka terakhir, ditandai kapan datanya, lalu JS mencoba memuat ulang
        $this->get(route('komunitas.index'))
            ->assertOk()
            ->assertSee('32,0 kg CO2e')
            ->assertSee('Data per 2 jam lalu.')
            ->assertSee('sk--basi', false)
            ->assertSee('data-muat="1"', false);
    }

    public function test_galat_tanpa_salinan_terakhir_mengembalikan_pesan(): void
    {
        Schema::rename('activities', 'activities_rusak');

        $this->getJson(route('komunitas.data'))
            ->assertStatus(503)
            ->assertExactJson(['pesan' => 'Statistik komunitas belum bisa dimuat. Coba lagi sebentar lagi.']);

        // Halaman tidak ikut gagal: kerangka tampil dan tombol Coba lagi sudah disiapkan
        $this->get(route('komunitas.index'))->assertOk()->assertSee('sk--memuat', false)->assertSee('Coba lagi');
    }

    public function test_beranda_memakai_empat_angka_yang_sama(): void
    {
        $this->siapkanDataUji();
        $this->getJson(route('komunitas.data'))->assertOk();

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSeeInOrder(['DAMPAK KOMUNITAS', '32,0 kg CO2e', '5 pengguna', '1 tantangan', '1 pohon'])
            ->assertSee('Setara dengan 1 pohon menyerap karbon selama setahun.')
            ->assertSee(route('komunitas.index'), false);
    }

    public function test_navbar_publik_punya_tautan_komunitas_yang_ditandai_di_halamannya(): void
    {
        $isi = $this->get(route('komunitas.index'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('komunitas.index'), '#').'"\s+aria-current="page"\s*>Komunitas</a>#', $isi);
        $this->get(route('beranda'))->assertSee('>Komunitas</a>', false);
    }

    public function test_kalimat_pohon_dan_waktu_lalu(): void
    {
        $this->assertSame('Setara dengan 0 pohon menyerap karbon selama setahun.', RingkasanKomunitas111::kalimatPohon(0));
        $this->assertSame('Setara dengan kurang dari 1 pohon menyerap karbon selama setahun.', RingkasanKomunitas111::kalimatPohon(10));
        $this->assertSame('Setara dengan 1.240 pohon menyerap karbon selama setahun.', RingkasanKomunitas111::kalimatPohon(27280));

        $kini = CarbonImmutable::parse('2026-11-23 09:00', 'Asia/Jakarta');
        $this->assertSame('baru saja', RingkasanKomunitas111::waktuLalu('2026-11-23T08:59:30+07:00', $kini));
        $this->assertSame('12 menit lalu', RingkasanKomunitas111::waktuLalu('2026-11-23T08:48:00+07:00', $kini));
        $this->assertSame('2 jam lalu', RingkasanKomunitas111::waktuLalu('2026-11-23T06:30:00+07:00', $kini));
        $this->assertSame('3 hari lalu', RingkasanKomunitas111::waktuLalu('2026-11-20T09:00:00+07:00', $kini));
    }
}
