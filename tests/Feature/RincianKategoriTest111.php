<?php

namespace Tests\Feature;

use App\Models\SavedReport022;
use App\Models\Target022;
use App\Models\User;
use App\Services\PdfLaporan022;
use App\Services\RingkasanLaporan022;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// KF-23 Rincian Emisi per Kategori (Alvin-111)
class RincianKategoriTest111 extends TestCase
{
    use RefreshDatabase;

    private User $pengguna;

    /** @var array<string, int> nama kategori => id faktor emisinya */
    private array $faktor = [];

    /** @var array<string, int> nama kategori => id kategori */
    private array $kategori = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Minggu, 15 November 2026 pukul 10.00 WIB
        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00', 'Asia/Jakarta'));

        $this->pengguna = User::factory()->create();
        foreach (['Transportasi' => true, 'Listrik' => true, 'Makanan' => true, 'Sampah' => true, 'Lama' => false] as $nama => $aktif) {
            $this->kategori[$nama] = DB::table('categories')->insertGetId(['name' => $nama, 'is_active' => $aktif]);
            $this->faktor[$nama] = DB::table('emission_factors')->insertGetId([
                'category_id' => $this->kategori[$nama], 'name' => "Faktor {$nama}", 'unit' => 'unit', 'factor_value' => 1, 'is_active' => true,
            ]);
        }
    }

    private function catat(string $kategori, string $tanggal, float $emisi, ?User $pemilik = null): void
    {
        DB::table('activities')->insert([
            'user_id' => ($pemilik ?? $this->pengguna)->id, 'emission_factor_id' => $this->faktor[$kategori], 'amount' => 1,
            'emission' => $emisi, 'activity_date' => $tanggal, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function rincian(string $mulai = '2026-11-01', string $selesai = '2026-11-15')
    {
        return $this->actingAs($this->pengguna)->getJson(route('dashboard.kategori', ['mulai' => $mulai, 'selesai' => $selesai]));
    }

    /** @return array<string, array> segmen per nama kategori */
    private function perNama($tanggapan): array
    {
        return collect($tanggapan->json('segmen'))->keyBy('nama')->all();
    }

    public function test_tamu_tidak_bisa_membaca_rincian(): void
    {
        $this->getJson(route('dashboard.kategori', ['mulai' => '2026-11-01', 'selesai' => '2026-11-15']))->assertUnauthorized();
    }

    public function test_rentang_tanggal_wajib_valid_dan_paling_panjang_366_hari(): void
    {
        $this->actingAs($this->pengguna);
        $this->getJson(route('dashboard.kategori'))->assertStatus(422)->assertJson(['pesan' => 'Tanggal mulai dan selesai wajib diisi.']);
        $this->getJson(route('dashboard.kategori', ['mulai' => '2026-11-01']))->assertStatus(422);

        foreach (['15-11-2026', '2026-13-01', '2026-02-30', 'kemarin'] as $salah) {
            $this->rincian($salah, '2026-11-15')->assertStatus(422)->assertJson(['pesan' => 'Tanggal harus berformat TTTT-BB-HH, misalnya 2026-12-01.']);
        }

        $this->rincian('2026-11-15', '2026-11-01')->assertStatus(422)->assertJson(['pesan' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);
        // 2025-11-15 sampai 2026-11-15 = 366 hari (batas), sehari lebih awal = 367 hari
        $this->rincian('2025-11-15', '2026-11-15')->assertOk();
        $this->rincian('2025-11-14', '2026-11-15')->assertStatus(422)->assertJson(['pesan' => 'Rentang tanggal paling panjang 366 hari.']);
        $this->rincian('2026-11-15', '2026-11-15')->assertOk();
    }

    public function test_urut_dari_terbesar_hanya_milik_sendiri_dan_kategori_kosong_tetap_ada(): void
    {
        $this->catat('Listrik', '2026-11-03', 10);
        $this->catat('Listrik', '2026-11-15', 5);       // hari terakhir rentang ikut terhitung
        $this->catat('Transportasi', '2026-11-04', 30);
        $this->catat('Transportasi', '2026-11-16', 99); // sehari sesudah rentang
        $this->catat('Makanan', '2026-11-05', 50, User::factory()->create()); // milik orang lain

        $tanggapan = $this->rincian()->assertOk()
            ->assertJson(['mulai' => '2026-11-01', 'selesai' => '2026-11-15', 'total' => 45, 'jumlah_catatan' => 3, 'satuan' => 'kg CO2e']);

        // Bercatatan dulu dari yang terbesar, lalu kategori aktif tanpa catatan bernilai nol.
        // "Lama" tidak aktif dan tidak bercatatan, jadi tidak ditampilkan.
        $this->assertSame(['Transportasi', 'Listrik', 'Makanan', 'Sampah'], array_column($tanggapan->json('segmen'), 'nama'));
        $segmen = $this->perNama($tanggapan);
        $this->assertSame(30, $segmen['Transportasi']['emisi']);
        $this->assertSame(66.7, $segmen['Transportasi']['persen']);
        $this->assertSame(33.3, $segmen['Listrik']['persen']);
        $this->assertSame(0, $segmen['Makanan']['emisi']);
        $this->assertSame(0, $segmen['Sampah']['persen']);
        $this->assertSame($this->kategori['Transportasi'], $segmen['Transportasi']['kategori_id']);
    }

    public function test_kategori_tidak_aktif_yang_bercatatan_tetap_dihitung(): void
    {
        $this->catat('Lama', '2026-11-02', 4);
        $this->catat('Listrik', '2026-11-02', 4);

        $segmen = $this->perNama($this->rincian());
        $this->assertSame(50, $segmen['Lama']['persen']);
        $this->assertSame(50, $segmen['Listrik']['persen']);
    }

    public function test_jumlah_seluruh_persentase_tepat_100(): void
    {
        // Tiga bagian sama besar: 33,3 + 33,3 + 33,3 = 99,9; sisanya diberikan supaya jumlahnya 100
        $this->catat('Transportasi', '2026-11-02', 1);
        $this->catat('Listrik', '2026-11-02', 1);
        $this->catat('Makanan', '2026-11-02', 1);

        $persen = array_column($this->rincian()->json('segmen'), 'persen');
        $this->assertSame(100.0, round(array_sum($persen), 1));
        $this->assertEqualsCanonicalizing([33.4, 33.3, 33.3, 0], $persen);

        // Pecahan tidak rata
        $this->catat('Sampah', '2026-11-03', 0.37);
        $this->catat('Listrik', '2026-11-04', 2.91);
        $this->assertSame(100.0, round(array_sum(array_column($this->rincian()->json('segmen'), 'persen')), 1));
    }

    public function test_seluruh_emisi_dari_satu_kategori_menjadi_lingkaran_penuh(): void
    {
        $this->catat('Sampah', '2026-11-10', 7.5);

        $segmen = $this->rincian()->json('segmen');
        $this->assertSame(['nama' => 'Sampah', 'persen' => 100], ['nama' => $segmen[0]['nama'], 'persen' => $segmen[0]['persen']]);
        $this->assertCount(4, $segmen); // tiga kategori lain tetap di legenda dengan nol
    }

    public function test_total_nol_tetap_menampilkan_semua_kategori_aktif(): void
    {
        $tanggapan = $this->rincian()->assertOk()->assertJson(['total' => 0, 'jumlah_catatan' => 0]);
        $this->assertSame(['Transportasi', 'Listrik', 'Makanan', 'Sampah'], array_column($tanggapan->json('segmen'), 'nama'));
        $this->assertSame([0, 0, 0, 0], array_column($tanggapan->json('segmen'), 'persen'));
    }

    public function test_warna_donat_berubah_jika_admin_mengubah_warna_kategori(): void
    {
        $this->catat('Listrik', '2026-11-02', 4);

        if (! Schema::hasColumn('categories', 'color')) {
            // Sebelum kolom color dari modul Renaya ada: palet tetap menurut urutan id
            $this->assertSame('#38BDF8', $this->perNama($this->rincian())['Listrik']['warna']);
            Schema::table('categories', fn (Blueprint $t) => $t->string('color', 7)->default('#22C55E'));
        }

        // Kolom color dari skema Renaya (README-Renaya-154: categories.color, heksadesimal enam digit)
        DB::table('categories')->where('id', $this->kategori['Sampah'])->update(['color' => '#22C55E']);
        DB::table('categories')->where('id', $this->kategori['Listrik'])->update(['color' => '#F59E0B']);
        $this->assertSame('#F59E0B', $this->perNama($this->rincian())['Listrik']['warna']);

        // Admin mengubah warnanya lagi: donat langsung mengikuti, tanpa ada yang disimpan di sisi KF-23
        DB::table('categories')->where('id', $this->kategori['Listrik'])->update(['color' => '#A78BFA']);
        $segmen = $this->perNama($this->rincian());
        $this->assertSame('#A78BFA', $segmen['Listrik']['warna']);
        $this->assertSame('#22C55E', $segmen['Sampah']['warna']);
    }

    public function test_setiap_kategori_bertautan_ke_riwayat_yang_tersaring(): void
    {
        $this->catat('Listrik', '2026-11-02', 4);

        $tautan = $this->perNama($this->rincian('2026-11-01', '2026-11-15'))['Listrik']['tautan'];
        $this->assertSame(route('aktivitas.index', [
            'kategori_id' => $this->kategori['Listrik'], 'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-15',
        ]), $tautan);

        // Riwayat yang dibuka lewat tautan itu menampilkan total yang sama
        $this->actingAs($this->pengguna)->get($tautan)->assertOk()->assertSee('4,0');
    }

    public function test_angka_dan_warna_sama_dengan_tabel_kategori_di_pdf_laporan(): void
    {
        // 12,5 + 3,25 + 1,25 = 17 kg: 73,5% + 19,1% + 7,4% (sisa pembulatan ke pecahan terbesar)
        $this->catat('Transportasi', '2026-11-02', 12.5);
        $this->catat('Listrik', '2026-11-03', 3.25);
        $this->catat('Makanan', '2026-11-04', 1.25);

        $layar = array_values(array_filter($this->rincian()->json('segmen'), fn ($s) => $s['emisi'] > 0));
        $pdf = app(RingkasanLaporan022::class)->untuk($this->pengguna->id, '2026-11-01', '2026-11-15')['per_kategori'];

        $this->assertEquals(
            array_map(fn ($k) => [$k['id'], $k['nama'], $k['emisi'], $k['persen'], $k['warna']], $pdf),
            array_map(fn ($s) => [$s['kategori_id'], $s['nama'], $s['emisi'], $s['persen'], $s['warna']], $layar),
        );

        $laporan = SavedReport022::create(['user_id' => $this->pengguna->id, 'title' => 'November', 'category_scope' => '',
            'period_start' => '2026-11-01', 'period_end' => '2026-11-15']);
        $html = app(PdfLaporan022::class)->html($laporan);
        $this->assertStringContainsString('12,50', $html);
        $this->assertStringContainsString('73,5', $html);
        $this->assertSame([73.5, 19.1, 7.4], array_column($layar, 'persen'));
    }

    public function test_dashboard_menyiapkan_pilihan_rentang_dan_bulan_ini_sama_dengan_kartu_emisi_bulan_ini(): void
    {
        $this->catat('Listrik', '2026-11-02', 4);
        $this->catat('Transportasi', '2026-11-15', 6);
        $this->catat('Transportasi', '2026-10-31', 50); // bulan lalu

        $this->actingAs($this->pengguna)->get(route('dashboard.index'))->assertOk()
            ->assertSee('data-grafik-donat', false)
            ->assertSee('data-api="'.route('dashboard.kategori').'"', false)
            ->assertSee('value="bulan" data-mulai="2026-11-01" data-selesai="2026-11-15"', false)
            ->assertSee('value="7" data-mulai="2026-11-09" data-selesai="2026-11-15"', false)
            ->assertSee('value="30" data-mulai="2026-10-17" data-selesai="2026-11-15"', false)
            ->assertSeeInOrder(['Bulan ini', '7 hari', '30 hari'])
            ->assertDontSee('Periode Target</option>', false)
            ->assertDontSee('Grafik porsi tiap kategori sedang disiapkan.')
            // kartu "Emisi bulan ini"
            ->assertSeeInOrder(['Emisi bulan ini', '10,00']);

        $this->rincian('2026-11-01', '2026-11-15')->assertJson(['total' => 10]);

        // Dengan target berjalan: pilihan "Periode Target" dari awal periode sampai hari ini
        Target022::create(['user_id' => $this->pengguna->id, 'period_start' => '2026-11-05', 'period_end' => '2026-12-04', 'emission_limit' => 100]);
        $this->get(route('dashboard.index'))->assertSee('value="target" data-mulai="2026-11-05" data-selesai="2026-11-15"', false);
    }
}
