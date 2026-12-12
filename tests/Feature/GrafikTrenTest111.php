<?php

namespace Tests\Feature;

use App\Models\SavedReport022;
use App\Models\Target022;
use App\Models\User;
use App\Services\PdfLaporan022;
use App\Services\RingkasanLaporan022;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// KF-22 Grafik Tren Emisi (Alvin-111)
class GrafikTrenTest111 extends TestCase
{
    use RefreshDatabase;

    private User $pengguna;

    private int $faktor;

    protected function setUp(): void
    {
        parent::setUp();
        // Minggu, 15 November 2026 pukul 10.00 WIB
        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00', 'Asia/Jakarta'));

        $this->pengguna = User::factory()->create();
        $kategori = DB::table('categories')->insertGetId(['name' => 'Listrik', 'is_active' => true]);
        $this->faktor = DB::table('emission_factors')->insertGetId([
            'category_id' => $kategori, 'name' => 'Listrik PLN', 'unit' => 'kWh', 'factor_value' => 0.681, 'is_active' => true,
        ]);
    }

    private function catat(string $tanggal, float $emisi, ?User $pemilik = null): void
    {
        DB::table('activities')->insert([
            'user_id' => ($pemilik ?? $this->pengguna)->id, 'emission_factor_id' => $this->faktor, 'amount' => 1,
            'emission' => $emisi, 'activity_date' => $tanggal, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function tren(string $rentang = '7')
    {
        return $this->actingAs($this->pengguna)->getJson(route('dashboard.tren', ['rentang' => $rentang]));
    }

    public function test_tamu_tidak_bisa_membaca_tren(): void
    {
        $this->getJson(route('dashboard.tren'))->assertUnauthorized();
    }

    public function test_rentang_hanya_menerima_7_30_atau_target(): void
    {
        $this->tren('14')->assertStatus(422)->assertJson(['pesan' => 'Rentang hanya boleh 7, 30, atau target.']);
        $this->tren('semua')->assertStatus(422);
        $this->tren('7')->assertOk();
    }

    public function test_hari_tanpa_catatan_tampil_sebagai_nol_bukan_terlewat(): void
    {
        // Tujuh hari dengan hanya satu hari bercatatan: enam hari lain bernilai nol.
        $this->catat('2026-11-12', 2.5);
        $this->catat('2026-11-12', 1.25);
        $this->catat('2026-11-12', 4.0, User::factory()->create()); // milik orang lain, tidak terhitung

        $titik = $this->tren('7')->assertOk()
            ->assertJson(['rentang' => 7, 'mulai' => '2026-11-09', 'selesai' => '2026-11-15', 'satuan' => 'kg CO2e'])
            ->json('titik');

        $this->assertCount(7, $titik);
        $this->assertSame(['tanggal' => '2026-11-09', 'emisi' => 0], $titik[0]);
        $this->assertSame(['tanggal' => '2026-11-12', 'emisi' => 3.75], $titik[3]);
        $this->assertSame([0, 0, 0, 3.75, 0, 0, 0], array_column($titik, 'emisi'));
    }

    public function test_rentang_30_hari_dan_pembanding_periode_sebelumnya(): void
    {
        // Periode sebelumnya untuk 7 hari: 2 sampai 8 November. Rata-ratanya 14 / 7 = 2.
        $this->catat('2026-11-02', 6);
        $this->catat('2026-11-08', 8);
        $this->catat('2026-11-01', 100); // di luar kedua periode
        $this->catat('2026-11-15', 1);

        $this->tren('7')->assertJson(['pembanding' => 2]);

        $tigaPuluh = $this->tren('30')->assertOk()->assertJson(['rentang' => 30, 'mulai' => '2026-10-17']);
        $this->assertCount(30, $tigaPuluh->json('titik'));
        // Periode sebelumnya 17 September sampai 16 Oktober kosong
        $this->assertSame(0, $tigaPuluh->json('pembanding'));
    }

    public function test_rentang_periode_target_mengikuti_target_berjalan(): void
    {
        $this->tren('target')->assertStatus(422)->assertJson(['pesan' => 'Belum ada target yang sedang berjalan.']);

        Target022::create(['user_id' => $this->pengguna->id, 'period_start' => '2026-11-01', 'period_end' => '2026-11-30', 'emission_limit' => 100]);
        $this->catat('2026-11-03', 5);

        $isi = $this->tren('target')->assertOk()
            ->assertJson(['rentang' => 'target', 'mulai' => '2026-11-01', 'selesai' => '2026-11-15']);
        // Hanya sampai hari ini: hari yang belum terjadi tidak digambar sebagai nol
        $this->assertCount(15, $isi->json('titik'));
        $this->assertSame(5, $isi->json('titik.2.emisi'));
    }

    public function test_versi_svg_untuk_pdf_menampilkan_angka_yang_sama_dengan_versi_layar(): void
    {
        $this->catat('2026-11-10', 3.333);
        $this->catat('2026-11-10', 1.111);
        $this->catat('2026-11-14', 7.5);

        $layar = $this->tren('7')->json('titik');

        $laporan = SavedReport022::create(['user_id' => $this->pengguna->id, 'title' => 'Minggu ini', 'category_scope' => '',
            'period_start' => '2026-11-09', 'period_end' => '2026-11-15']);
        $pdf = app(RingkasanLaporan022::class)->untuk($this->pengguna->id, '2026-11-09', '2026-11-15')['tren'];

        $this->assertEquals($pdf, $layar);
        $this->assertSame(app(PdfLaporan022::class)->svgTren($pdf), app(PdfLaporan022::class)->svgTren($layar));
        $this->assertStringContainsString('4,44', app(PdfLaporan022::class)->html($laporan));
    }

    public function test_dashboard_memuat_grafik_lewat_api_dengan_tombol_rentang(): void
    {
        $this->catat('2026-11-15', 2);

        // Halaman hanya membawa kerangka grafik; datanya dimuat lewat API supaya dashboard tetap
        // di bawah sepuluh kueri (KF-21).
        $this->actingAs($this->pengguna)->get(route('dashboard.index'))->assertOk()
            ->assertSee('data-grafik-tren', false)
            ->assertSee('data-api="'.route('dashboard.tren').'"', false)
            ->assertSee('data-gt-kerangka', false)
            ->assertSeeInOrder(['7 hari', '30 hari'])
            ->assertDontSee('Periode Target')
            ->assertDontSee('Gagal memuat')
            ->assertDontSee('Grafik tren harianmu sedang disiapkan.');

        Target022::create(['user_id' => $this->pengguna->id, 'period_start' => '2026-11-01', 'period_end' => '2026-11-30', 'emission_limit' => 100]);
        $this->get(route('dashboard.index'))->assertSee('Periode Target');
    }
}
