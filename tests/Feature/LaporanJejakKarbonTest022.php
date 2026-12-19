<?php

namespace Tests\Feature;

use App\Jobs\SusunPdfLaporan022;
use App\Models\SavedReport022;
use App\Notifications\LaporanTersusun022;
use App\Services\PdfLaporan022;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanJejakKarbonTest022 extends TestCase
{
    use RefreshDatabase;

    private User $pengguna;

    /** @var array<string, array{kategori: int, faktor: int}> */
    private array $data = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00', 'Asia/Jakarta'));
        $this->pengguna = User::factory()->create();

        foreach (['Transportasi', 'Listrik', 'Makanan'] as $nama) {
            $kategori = DB::table('categories')->insertGetId(['name' => $nama, 'is_active' => true]);
            $faktor = DB::table('emission_factors')->insertGetId(['category_id' => $kategori, 'name' => $nama, 'unit' => 'kg', 'factor_value' => 1, 'is_active' => true]);
            $this->data[$nama] = ['kategori' => $kategori, 'faktor' => $faktor];
        }
    }

    private function catat(string $kategori, string $tanggal, float $emisi, ?User $pemilik = null): int
    {
        return DB::table('activities')->insertGetId([
            'user_id' => ($pemilik ?? $this->pengguna)->id, 'emission_factor_id' => $this->data[$kategori]['faktor'],
            'amount' => 1, 'emission' => $emisi, 'activity_date' => $tanggal,
        ]);
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + ['title' => 'Laporan November', 'period_start' => '2026-11-01', 'period_end' => '2026-11-25'];
    }

    private function laporan(array $ubah = []): SavedReport022
    {
        return SavedReport022::create($ubah + $this->isian() + ['user_id' => $this->pengguna->id, 'category_scope' => '']);
    }

    public function test_tamu_dipantulkan_dan_keadaan_kosong_tampil(): void
    {
        $this->get(route('laporan.index'))->assertRedirect(route('auth.masuk'));
        $this->actingAs($this->pengguna)->get(route('laporan.index'))
            ->assertSee('Belum ada laporan tersimpan. Susun laporan pertamamu untuk melihat rekap emisi dalam satu halaman.');
    }

    public function test_menolak_ketika_title_kosong_atau_terlalu_panjang(): void
    {
        $this->actingAs($this->pengguna)->post(route('laporan.store'), $this->isian(['title' => '']))
            ->assertSessionHasErrors(['title' => 'Judul laporan wajib diisi.']);
        $this->post(route('laporan.store'), $this->isian(['title' => str_repeat('a', 121)]))
            ->assertSessionHasErrors(['title' => 'Judul laporan maksimal 120 karakter.']);
    }

    public function test_menolak_ketika_periode_kosong_rusak_atau_terbalik(): void
    {
        $this->actingAs($this->pengguna)->post(route('laporan.store'), ['title' => 'A'])
            ->assertSessionHasErrors(['period_start' => 'Tanggal mulai wajib diisi.', 'period_end' => 'Tanggal selesai wajib diisi.']);
        $this->post(route('laporan.store'), $this->isian(['period_start' => 'bukan-tanggal']))->assertSessionHasErrors('period_start');
        $this->post(route('laporan.store'), $this->isian(['period_start' => '2026-11-20', 'period_end' => '2026-11-10']))
            ->assertSessionHasErrors(['period_end' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);
    }

    public function test_menolak_period_end_melewati_hari_ini_dan_rentang_lebih_dari_366_hari(): void
    {
        $this->actingAs($this->pengguna)->post(route('laporan.store'), $this->isian(['period_end' => '2026-11-26']))
            ->assertSessionHasErrors(['period_end' => 'Tanggal selesai tidak boleh melewati hari ini.']);

        // 2025-11-25 s.d. 2026-11-25 tepat 366 hari: masih boleh; satu hari lebih panjang ditolak
        $this->post(route('laporan.store'), $this->isian(['period_start' => '2025-11-25']))->assertSessionHasNoErrors();
        $this->post(route('laporan.store'), $this->isian(['period_start' => '2025-11-24']))
            ->assertSessionHasErrors(['period_end' => 'Rentang laporan maksimal satu tahun.']);
    }

    public function test_menolak_kategori_yang_tidak_ada(): void
    {
        $this->actingAs($this->pengguna)->post(route('laporan.store'), $this->isian(['kategori' => [9999]]))
            ->assertSessionHasErrors(['kategori.0' => 'Kategori yang dipilih tidak tersedia.']);
    }

    public function test_membuat_mengubah_dan_menghapus_laporan_tanpa_menghapus_aktivitas(): void
    {
        $this->catat('Listrik', '2026-11-05', 10);
        $listrik = $this->data['Listrik']['kategori'];

        $this->actingAs($this->pengguna)->post(route('laporan.store'), $this->isian(['kategori' => [$listrik]]));
        $laporan = SavedReport022::sole();
        $this->assertSame((string) $listrik, $laporan->category_scope);

        $this->put(route('laporan.update', $laporan), $this->isian(['title' => 'Judul baru', 'kategori' => array_column($this->data, 'kategori')]))
            ->assertSessionHas('sukses', 'Laporan diperbarui.');
        $this->assertSame(['Judul baru', ''], [$laporan->fresh()->title, $laporan->fresh()->category_scope]);

        $this->delete(route('laporan.destroy', $laporan))->assertRedirect(route('laporan.index'));
        $this->assertModelMissing($laporan);
        $this->assertDatabaseCount('activities', 1);
    }

    public function test_pratinjau_menghitung_tanpa_menyimpan(): void
    {
        $this->catat('Transportasi', '2026-11-01', 60);
        $this->catat('Listrik', '2026-11-10', 30);
        $this->catat('Makanan', '2026-11-10', 10);
        $this->catat('Listrik', '2026-10-31', 99);                              // di luar rentang
        $this->catat('Listrik', '2026-11-10', 500, User::factory()->create());  // milik orang lain

        $this->actingAs($this->pengguna)
            ->postJson(route('laporan.pratinjau'), ['period_start' => '2026-11-01', 'period_end' => '2026-11-10'])
            ->assertOk()
            ->assertJsonPath('total', 100)
            ->assertJsonPath('rata_harian', 10)
            ->assertJsonPath('per_kategori.0.nama', 'Transportasi')
            ->assertJsonPath('per_kategori.0.persen', 60)
            ->assertJsonCount(10, 'tren')
            ->assertJsonPath('tren.9', ['tanggal' => '2026-11-10', 'emisi' => 40]);

        $this->postJson(route('laporan.pratinjau'), ['period_start' => '2026-11-01', 'period_end' => '2026-11-10', 'kategori' => [$this->data['Listrik']['kategori']]])
            ->assertJsonPath('total', 30)->assertJsonCount(1, 'per_kategori');

        $this->assertDatabaseCount('saved_reports', 0);
    }

    public function test_jumlah_persentase_tepat_seratus(): void
    {
        foreach (array_keys($this->data) as $nama) {
            $this->catat($nama, '2026-11-10', 1);
        }

        $persen = $this->actingAs($this->pengguna)
            ->postJson(route('laporan.pratinjau'), ['period_start' => '2026-11-01', 'period_end' => '2026-11-25'])
            ->json('per_kategori.*.persen');

        $this->assertEqualsWithDelta(100, array_sum($persen), 0.0001);
    }

    public function test_mengoreksi_satu_aktivitas_membuat_angka_laporan_ikut_berubah(): void
    {
        $id = $this->catat('Listrik', '2026-11-25', 10);
        $laporan = $this->laporan();

        $this->actingAs($this->pengguna)->get(route('laporan.show', $laporan))->assertSee('10,00');
        DB::table('activities')->where('id', $id)->update(['emission' => 25.5]);
        $this->get(route('laporan.show', $laporan))->assertSee('25,50')->assertDontSee('10,00');
    }

    public function test_rentang_tanpa_catatan_dan_kategori_yang_dihapus_tetap_bisa_dibuka(): void
    {
        $this->actingAs($this->pengguna)->get(route('laporan.show', $this->laporan()))
            ->assertOk()->assertSee('Tidak ada catatan pada rentang ini.');

        $hilang = $this->data['Makanan']['kategori'];
        $laporan = $this->laporan(['category_scope' => (string) $hilang]);
        DB::table('emission_factors')->where('category_id', $hilang)->delete();
        DB::table('categories')->where('id', $hilang)->delete();

        $this->get(route('laporan.show', $laporan))->assertOk()->assertSee('Kategori dihapus');
    }

    public function test_rentang_satu_tahun_tetap_cepat(): void
    {
        for ($i = 0; $i < 366; $i++) {
            $this->catat('Listrik', Carbon::parse('2025-11-25')->addDays($i)->toDateString(), 1);
        }
        $laporan = $this->laporan(['period_start' => '2025-11-25']);

        $mulai = microtime(true);
        $this->actingAs($this->pengguna)->get(route('laporan.show', $laporan))->assertOk()->assertSee('366,00');
        $this->assertLessThan(3, microtime(true) - $mulai);
    }

    public function test_laporan_pengguna_lain_tidak_dapat_dibuka_diubah_atau_dihapus(): void
    {
        $laporan = $this->laporan();

        $this->actingAs(User::factory()->create())->get(route('laporan.show', $laporan))->assertForbidden();
        $this->put(route('laporan.update', $laporan), $this->isian())->assertForbidden();
        $this->put(route('laporan.update', $laporan), [])->assertForbidden()->assertSessionHasNoErrors();
        $this->delete(route('laporan.destroy', $laporan))->assertForbidden();
        $this->get(route('laporan.index'))->assertDontSee('Laporan November');
    }

    // ---- Unduh PDF ----

    public function test_pdf_terunduh_berisi_tabel_ringkasan_dan_grafik(): void
    {
        $this->catat('Transportasi', '2026-11-03', 12.5);
        $this->catat('Listrik', '2026-11-10', 7.5);
        $laporan = $this->laporan(['title' => 'Rekap November']);

        $jawaban = $this->actingAs($this->pengguna)->get(route('laporan.unduh', $laporan))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="rekap-november.pdf"');
        $this->assertStringStartsWith('%PDF', $jawaban->getContent());

        // Isi PDF: tabel ringkasan dan grafik SVG yang digambar di server (bukan JavaScript)
        $html = app(PdfLaporan022::class)->html($laporan);
        $this->assertStringContainsString('20,00', $html);
        $this->assertStringContainsString('<th class="angka">Porsi</th>', $html);
        preg_match_all('#data:image/svg\+xml;base64,([A-Za-z0-9+/=]+)#', $html, $gambar);
        $this->assertCount(2, $gambar[1]);
        $this->assertStringContainsString('<polyline', base64_decode($gambar[1][0]));
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_pdf_rentang_tanpa_catatan_tetap_terbentuk_dengan_penjelas(): void
    {
        $laporan = $this->laporan();

        $this->actingAs($this->pengguna)->get(route('laporan.unduh', $laporan))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Tidak ada catatan pada rentang ini.', app(PdfLaporan022::class)->html($laporan));
    }

    public function test_mengoreksi_aktivitas_ikut_mengubah_isi_pdf(): void
    {
        $id = $this->catat('Listrik', '2026-11-25', 10);
        $laporan = $this->laporan();
        $this->assertStringContainsString('10,00', app(PdfLaporan022::class)->html($laporan));

        DB::table('activities')->where('id', $id)->update(['emission' => 33.25]);
        $html = app(PdfLaporan022::class)->html($laporan);
        $this->assertStringContainsString('33,25', $html);
        $this->assertStringNotContainsString('10,00', $html);
    }

    public function test_rentang_pendek_langsung_siap_tanpa_antrean(): void
    {
        Queue::fake();
        $laporan = $this->laporan();

        $this->actingAs($this->pengguna)->postJson(route('laporan.pdf.mulai', $laporan))->assertOk()
            ->assertJson(['status' => 'selesai', 'url' => route('laporan.unduh', $laporan)]);
        Queue::assertNothingPushed();
    }

    public function test_rentang_satu_tahun_disusun_di_antrean_tanpa_kehabisan_waktu(): void
    {
        Storage::fake('local');
        Queue::fake();
        for ($i = 0; $i < 366; $i++) {
            $this->catat('Listrik', Carbon::parse('2025-11-25')->addDays($i)->toDateString(), 1);
        }
        $laporan = $this->laporan(['title' => 'Setahun', 'period_start' => '2025-11-25']);

        $mulai = $this->actingAs($this->pengguna)->postJson(route('laporan.pdf.mulai', $laporan))
            ->assertStatus(202)->assertJsonPath('status', 'menunggu');
        $this->getJson($mulai->json('status_url'))->assertJsonPath('status', 'menunggu')->assertJsonMissingPath('url');

        $token = Str::afterLast($mulai->json('status_url'), '/');
        Queue::assertPushed(SusunPdfLaporan022::class, fn ($job) => $job->token === $token && $job->laporanId === $laporan->id);

        // Pekerja antrean menyusun PDF setahun penuh
        $waktu = microtime(true);
        (new SusunPdfLaporan022($laporan->id, $token))->handle(app(PdfLaporan022::class));
        $this->assertLessThan(30, microtime(true) - $waktu);

        $status = $this->getJson($mulai->json('status_url'))->assertJson(['status' => 'selesai', 'persen' => 100]);
        $this->get($status->json('url'))->assertOk()->assertDownload('setahun.pdf');

        // Pemilik dikabari lewat lonceng, tautannya menuju berkas yang sama
        $kabar = $this->pengguna->notifications()->sole();
        $this->assertSame(LaporanTersusun022::class, $kabar->type);
        $this->assertStringContainsString("token={$token}", $kabar->data['tautan']);
    }

    public function test_tanpa_javascript_rentang_panjang_masuk_antrean_dengan_pesan(): void
    {
        Queue::fake();
        $laporan = $this->laporan(['period_start' => '2026-01-01']);

        $this->actingAs($this->pengguna)->get(route('laporan.unduh', $laporan))
            ->assertRedirect(route('laporan.show', $laporan))
            ->assertSessionHas('info', 'Laporan sedang disusun. Kami kabari lewat notifikasi setelah PDF siap diunduh.');
        Queue::assertPushed(SusunPdfLaporan022::class);
    }

    public function test_penyusunan_gagal_memberi_pesan_dan_berkas_kedaluwarsa_ditolak(): void
    {
        Queue::fake();
        $laporan = $this->laporan(['period_start' => '2026-01-01']);
        $mulai = $this->actingAs($this->pengguna)->postJson(route('laporan.pdf.mulai', $laporan));
        $token = Str::afterLast($mulai->json('status_url'), '/');

        (new SusunPdfLaporan022($laporan->id, $token))->failed(new \RuntimeException('dompdf gagal'));
        $this->getJson($mulai->json('status_url'))
            ->assertJson(['status' => 'gagal', 'pesan' => 'Laporan gagal disusun. Coba lagi atau persempit rentangnya.']);

        $this->get(route('laporan.unduh', ['laporan' => $laporan, 'token' => $token]))
            ->assertRedirect(route('laporan.show', $laporan))
            ->assertSessionHas('galat', 'Berkas PDF sudah kedaluwarsa. Silakan unduh ulang.');
    }

    public function test_laporan_pengguna_lain_tidak_dapat_diunduh_lewat_url_langsung(): void
    {
        Queue::fake();
        $laporan = $this->laporan(['period_start' => '2026-01-01']);
        $token = Str::afterLast($this->actingAs($this->pengguna)->postJson(route('laporan.pdf.mulai', $laporan))->json('status_url'), '/');

        $lain = User::factory()->create();
        $this->actingAs($lain)->get(route('laporan.unduh', $laporan))->assertForbidden();
        $this->get(route('laporan.unduh', ['laporan' => $laporan, 'token' => $token]))->assertForbidden();
        $this->postJson(route('laporan.pdf.mulai', $laporan))->assertForbidden();
        $this->getJson(route('laporan.pdf.status', ['laporan' => $laporan, 'token' => $token]))->assertForbidden();

        // Token milik laporan lain tidak bisa dipakai di laporan sendiri
        $milikLain = SavedReport022::create($this->isian() + ['user_id' => $lain->id, 'category_scope' => '']);
        $this->getJson(route('laporan.pdf.status', ['laporan' => $milikLain, 'token' => $token]))->assertNotFound();
    }

    public function test_halaman_laporan_menampilkan_tombol_unduh_dan_perkiraan_halaman(): void
    {
        $laporan = $this->laporan();

        $this->actingAs($this->pengguna)->get(route('laporan.show', $laporan))
            ->assertSee('Unduh PDF')
            ->assertSee('PDF sekitar 1 halaman')
            ->assertSee('<progress class="lj-kemajuan"', false)
            ->assertSee('value="0" max="100"', false)
            ->assertDontSee('disusun di latar belakang');
    }

    public function test_api_tertutup_untuk_tamu_dan_pratinjau_dibatasi(): void
    {
        $laporan = $this->laporan();
        $this->postJson(route('laporan.pratinjau'), [])->assertUnauthorized();
        $this->postJson(route('laporan.pdf.mulai', $laporan))->assertUnauthorized();
        $this->getJson(route('laporan.pdf.status', ['laporan' => $laporan, 'token' => 'apa-saja']))->assertUnauthorized();
        $this->getJson(route('target.berjalan'))->assertUnauthorized();

        // Pratinjau menghitung ulang seluruh rentang, jadi dibatasi 60 kali per menit per pengguna.
        $this->actingAs($this->pengguna);
        $isian = ['period_start' => '2026-11-01', 'period_end' => '2026-11-10'];
        for ($i = 0; $i < 60; $i++) {
            $this->postJson(route('laporan.pratinjau'), $isian)->assertOk();
        }
        $this->postJson(route('laporan.pratinjau'), $isian)->assertTooManyRequests();
    }
}
