<?php

namespace Tests\Browser;

use App\Models\SavedReport022;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Facebook\WebDriver\WebDriverKeys;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SiapkanData;
use Tests\DuskTestCase;

// PBI-10 Target Emisi, PBI-11 Pengingat, PBI-12 Laporan (Alvin-022)
class TargetDanLaporanTest extends DuskTestCase
{
    use DatabaseMigrations, SiapkanData;

    public function test_tetapkan_target_lewat_panel_lalu_cincin_kemajuan_tampil(): void
    {
        $pengguna = $this->buatPengguna();

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/target-emisi')
                ->press('Tetapkan Target')
                ->waitFor('#panel-target-baru-batas')
                ->click('#panel-target-baru-batas') // panel tidak boleh tertutup saat isian diklik
                ->type('#panel-target-baru-batas', '150')
                ->within('#panel-target-baru', fn (Browser $panel) => $panel->press('Tetapkan Target'))
                ->waitForText('Target ditetapkan.')
                // Sisa kuota dimuat lewat /api/target/berjalan setelah halaman tampil
                ->waitUntilMissingText('Memuat sisa kuota', 10)
                ->assertSee('150');
        });

        $this->assertSame(1, DB::table('targets')->where('user_id', $pengguna->id)->count());
    }

    public function test_pengingat_bisa_dimatikan_lewat_saklar(): void
    {
        $pengguna = $this->buatPengguna();
        DB::table('reminders')->insert(['user_id' => $pengguna->id, 'remind_time' => '20:00:00', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/pengingat')
                ->assertSee('20.00')
                ->click('label.ct-saklar')
                ->pause(800);
        });

        $this->assertFalse((bool) DB::table('reminders')->where('user_id', $pengguna->id)->value('is_active'));
    }

    public function test_susun_laporan_dengan_pratinjau_lalu_simpan(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $hariIni = now('Asia/Jakarta');
        $this->catatAktivitas($pengguna, $faktor['listrik'], 30, $hariIni->toDateString());
        $this->catatAktivitas($pengguna, $faktor['motor'], 10, $hariIni->toDateString());

        $this->browse(function (Browser $browser) use ($pengguna, $hariIni) {
            $browser->loginAs($pengguna)->visit('/laporan/susun')
                ->type('#laporan-judul', 'Laporan Dusk')
                ->script("const m=document.querySelector('#laporan-mulai'),s=document.querySelector('#laporan-selesai');"
                    ."m.value='{$hariIni->copy()->startOfMonth()->toDateString()}';s.value='{$hariIni->toDateString()}';"
                    ."m.dispatchEvent(new Event('change',{bubbles:true}));s.dispatchEvent(new Event('change',{bubbles:true}));");

            $browser->waitForTextIn('[data-total]', '40')
                ->press('Simpan Laporan')
                ->waitForText('Laporan Dusk')
                ->assertSee('Rincian per kategori')
                ->assertSee('Listrik');
        });

        $this->assertSame(1, SavedReport022::where('user_id', $pengguna->id)->count());
    }

    public function test_tombol_unduh_pdf_memberi_kabar_terunduh(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $hariIni = now('Asia/Jakarta');
        $this->catatAktivitas($pengguna, $faktor['listrik'], 12, $hariIni->toDateString());
        $laporan = SavedReport022::create([
            'user_id' => $pengguna->id, 'title' => 'Laporan Unduh', 'category_scope' => '',
            'period_start' => $hariIni->copy()->subDays(6)->toDateString(), 'period_end' => $hariIni->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($pengguna, $laporan) {
            $browser->loginAs($pengguna)->visit('/laporan/'.$laporan->id)
                ->assertSee('PDF sekitar 2 halaman')
                ->click('[data-unduh-pdf]')
                ->waitForText('Laporan Laporan Unduh terunduh.')
                // Halaman tidak berpindah: PDF datang sebagai lampiran unduhan
                ->assertPathIs('/laporan/'.$laporan->id)
                ->assertSeeIn('[data-unduh-teks]', 'Unduh PDF');
        });
    }

    // Checklist "Sebelum Mengajukan Permintaan Gabung": dicoba pada lebar 1440px, 768px, dan 375px.
    public function test_tampilan_responsif_di_tiga_lebar(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $hariIni = now('Asia/Jakarta');
        $this->catatAktivitas($pengguna, $faktor['listrik'], 20, $hariIni->toDateString());
        DB::table('targets')->insert(['user_id' => $pengguna->id, 'emission_limit' => 100, 'created_at' => now(), 'updated_at' => now(),
            'period_start' => $hariIni->copy()->startOfMonth()->toDateString(), 'period_end' => $hariIni->copy()->endOfMonth()->toDateString()]);
        foreach (['07:00:00', '12:00:00', '20:00:00'] as $jam) {
            DB::table('reminders')->insert(['user_id' => $pengguna->id, 'remind_time' => $jam, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $laporan = SavedReport022::create(['user_id' => $pengguna->id, 'title' => 'Laporan Responsif', 'category_scope' => '',
            'period_start' => $hariIni->copy()->subDays(6)->toDateString(), 'period_end' => $hariIni->toDateString()]);

        // lebar => [ukuran cincin, kolom kartu pengingat, pratinjau laporan di samping formulir?]
        $harapan = [1440 => [240, 3, true], 768 => [180, 2, false], 375 => [140, 1, false]];

        $this->browse(function (Browser $browser) use ($pengguna, $laporan, $harapan) {
            $browser->loginAs($pengguna);

            foreach ($harapan as $lebar => [$cincin, $kolom, $berdampingan]) {
                $browser->resize($lebar, 900);

                foreach (['/target-emisi', '/pengingat', '/laporan', '/laporan/susun', '/laporan/'.$laporan->id] as $alamat) {
                    $browser->visit($alamat)->waitFor('main');
                    $lebih = $browser->script('return document.documentElement.scrollWidth - document.documentElement.clientWidth;')[0];
                    $this->assertLessThanOrEqual(1, $lebih, "Halaman {$alamat} menggulung ke samping pada lebar {$lebar}px");
                }

                // offsetWidth: ukuran tata letak, tidak terpengaruh putaran cincin kerangka saat memuat
                $browser->visit('/target-emisi')->waitFor('.tg-berjalan .ct-cincin');
                $this->assertSame($cincin, $browser->script("return document.querySelector('.tg-berjalan .ct-cincin').offsetWidth;")[0], "cincin pada {$lebar}px");

                $browser->visit('/pengingat')->waitFor('[data-kisi-pengingat]');
                $this->assertSame($kolom, $browser->script("return getComputedStyle(document.querySelector('[data-kisi-pengingat]')).gridTemplateColumns.split(' ').length;")[0], "kolom pengingat pada {$lebar}px");

                $browser->visit('/laporan/susun')->waitFor('.lj-susun');
                $this->assertSame($berdampingan, $browser->script("return getComputedStyle(document.querySelector('.lj-susun')).gridTemplateColumns.split(' ').length === 2;")[0], "tata letak susun laporan pada {$lebar}px");

                // Pada layar kecil pun PDF tetap bisa diunduh
                $browser->visit('/laporan/'.$laporan->id)->assertVisible('[data-unduh-pdf]');
            }

            $browser->resize(1440, 900);
        });
    }

    // Tekan Tab sampai elemen yang dicari mendapat fokus (gagal bila tidak tercapai).
    private function tabSampai(Browser $browser, string $selektor, int $maks = 80): void
    {
        for ($i = 0; $i < $maks; $i++) {
            if ($browser->script('return document.activeElement && document.activeElement.matches('.json_encode($selektor).');')[0]) {
                return;
            }
            $browser->driver->getKeyboard()->sendKeys(WebDriverKeys::TAB);
        }
        $this->fail("{$selektor} tidak bisa dicapai dengan tombol Tab");
    }

    private function ketik(Browser $browser, string|array ...$tombol): void
    {
        $browser->driver->getKeyboard()->sendKeys($tombol);
    }

    // Checklist "Sebelum Mengajukan Permintaan Gabung": seluruh alur dapat diselesaikan hanya dengan papan ketik.
    public function test_seluruh_alur_bisa_diselesaikan_dengan_papan_ketik(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $this->catatAktivitas($pengguna, $faktor['listrik'], 15, now('Asia/Jakarta')->toDateString());

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna);

            // PBI-10: tetapkan target. Panel terbuka dengan fokus di isian pertama, Tab berputar di dalam panel.
            $browser->visit('/target-emisi')->waitFor('main');
            $this->tabSampai($browser, '[data-buka-panel="panel-target-baru"]');
            $this->ketik($browser, WebDriverKeys::ENTER);
            $browser->waitFor('#panel-target-baru-batas');
            $this->tabSampai($browser, '#panel-target-baru-batas', 20);
            $this->ketik($browser, '150', WebDriverKeys::ENTER);
            $browser->waitForText('Target ditetapkan.');

            // PBI-11: tambah pengingat lewat kolom ketik (alternatif roda jam), lalu matikan dengan Spasi.
            $browser->visit('/pengingat')->waitFor('main');
            $this->tabSampai($browser, '[data-buka-panel="panel-pengingat-baru"]');
            $this->ketik($browser, WebDriverKeys::ENTER);
            $browser->waitFor('#panel-pengingat-baru-jam');
            $this->tabSampai($browser, '#panel-pengingat-baru-jam', 20);
            $this->ketik($browser, [WebDriverKeys::CONTROL, 'a'], '07:30', WebDriverKeys::ENTER);
            $browser->waitForText('Pengingat disetel pukul 07.30.');
            $id = DB::table('reminders')->where('user_id', $pengguna->id)->value('id');
            $this->tabSampai($browser, "#pg-saklar-{$id}");
            $this->ketik($browser, WebDriverKeys::SPACE);
            $browser->waitUntil("!document.querySelector('#pg-saklar-{$id}').checked")->pause(800);

            // PBI-12: susun laporan (rentang bawaan), simpan dengan Enter, lalu unduh PDF.
            $browser->visit('/laporan/susun')->waitFor('main');
            $this->tabSampai($browser, '#laporan-judul');
            $this->ketik($browser, 'Laporan Papan Ketik', WebDriverKeys::ENTER);
            $browser->waitForText('Rincian per kategori');
            $this->tabSampai($browser, '[data-unduh-pdf]');
            $this->ketik($browser, WebDriverKeys::ENTER);
            $browser->waitForText('Laporan Laporan Papan Ketik terunduh.');
        });

        $this->assertSame(1, DB::table('targets')->where('user_id', $pengguna->id)->count());
        $this->assertFalse((bool) DB::table('reminders')->where('user_id', $pengguna->id)->value('is_active'));
        $this->assertSame(1, SavedReport022::where('user_id', $pengguna->id)->where('title', 'Laporan Papan Ketik')->count());
    }
}
