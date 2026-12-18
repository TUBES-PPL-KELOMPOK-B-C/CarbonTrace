<?php

namespace Tests\Browser;

use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SiapkanData;
use Tests\DuskTestCase;

// KF-23 Rincian Emisi per Kategori (Alvin-111)
class RincianKategoriTest extends DuskTestCase
{
    use DatabaseMigrations, SiapkanData;

    private function js(Browser $browser, string $kode): mixed
    {
        return $browser->script($kode)[0];
    }

    // Listrik 6 + Transportasi 2 bulan ini; Makanan 4 dua puluh hari lalu (masuk 30 hari, tidak masuk bulan ini
    // kecuali tanggal sekarang sudah lewat tanggal 20).
    private function siapkan(): array
    {
        $faktor = $this->siapkanMasterEmisi();
        $makanan = DB::table('categories')->insertGetId(['name' => 'Makanan', 'code' => 'makanan', 'icon' => 'utensils', 'is_active' => true]);
        $faktor['makanan'] = DB::table('emission_factors')->insertGetId(['category_id' => $makanan, 'name' => 'Nasi Uji', 'factor_value' => 1, 'unit' => 'porsi', 'is_active' => true]);

        $pengguna = $this->buatPengguna();
        $hariIni = now('Asia/Jakarta')->startOfDay();
        $this->catatAktivitas($pengguna, $faktor['listrik'], 6, $hariIni->toDateString());
        $this->catatAktivitas($pengguna, $faktor['motor'], 2, $hariIni->toDateString());
        $this->catatAktivitas($pengguna, $faktor['makanan'], 4, $hariIni->copy()->subDays(20)->toDateString());

        return [$pengguna, $faktor];
    }

    public function test_donat_legenda_ganti_rentang_sorotan_dan_tautan_ke_riwayat(): void
    {
        [$pengguna, $faktor] = $this->siapkan();
        $bulanIniTermasukMakanan = now('Asia/Jakarta')->day > 20;

        $this->browse(function (Browser $browser) use ($pengguna, $faktor, $bulanIniTermasukMakanan) {
            $browser->resize(1440, 900)->loginAs($pengguna)->visit('/dashboard')
                ->waitFor('.gd-potong')
                ->assertSeeIn('[data-gd-tengah]', $bulanIniTermasukMakanan ? '12,00' : '8,00')
                ->assertSeeIn('[data-gd-legenda]', 'Listrik')
                ->assertSeeIn('[data-gd-legenda]', 'Makanan')
                ->assertSeeIn('[data-gd-ringkas]', 'Listrik menyumbang');

            // Ganti rentang tanpa memuat ulang halaman: Makanan (20 hari lalu) ikut masuk 30 hari
            $browser->script('window.__belumDimuatUlang = true;');
            $browser->select('[data-gd-rentang]', '30')
                ->waitUntil("document.querySelectorAll('.gd-potong').length === 3")
                ->assertSeeIn('[data-gd-tengah]', '12,00')
                ->assertSeeIn('[data-gd-legenda]', '50,0%')
                ->assertSeeIn('[data-gd-legenda]', '33,3%')
                ->assertSeeIn('[data-gd-legenda]', '16,7%');
            $this->assertTrue($this->js($browser, 'return window.__belumDimuatUlang === true;'));
            $this->assertSame(3, $this->js($browser, "return document.querySelectorAll('[data-gd-tabel] tbody tr').length;"));

            // Kursor di atas potongan Listrik: tengah donat menyebut kategori itu, potongan lain meredup
            $browser->script("document.querySelector('.gd-potong-tautan').dispatchEvent(new PointerEvent('pointerover', {bubbles: true}));");
            $browser->assertSeeIn('[data-gd-tengah]', 'Listrik')->assertSeeIn('[data-gd-tengah]', '50,0%');
            $this->assertTrue($this->js($browser, "return document.querySelector('[data-grafik-donat]').classList.contains('gd--menyorot');"));

            // Papan ketik: Tab dari pilihan rentang sampai ke potongan pertama, dan potongan dibacakan isinya
            $browser->script("document.querySelector('[data-grafik-donat]').dispatchEvent(new PointerEvent('pointerleave'));");
            $browser->script("document.querySelector('[data-gd-rentang]').focus();");
            $browser->driver->getKeyboard()->sendKeys(WebDriverKeys::TAB);
            $this->assertSame('a', $this->js($browser, 'return document.activeElement.tagName.toLowerCase();'));
            $this->assertStringStartsWith('Listrik: 6,00 kg CO2e, 50,0 persen', $this->js($browser, "return document.activeElement.getAttribute('aria-label');"));
            $browser->assertSeeIn('[data-gd-tengah]', 'Listrik');

            // Klik baris legenda Listrik membuka Riwayat yang tersaring kategori dan rentang yang sama
            $browser->click('a.gd-legenda__butir[data-id="'.$faktor['kategoriListrik'].'"]')
                ->waitForLocation('/aktivitas')
                ->assertQueryStringHas('kategori_id', (string) $faktor['kategoriListrik'])
                ->assertQueryStringHas('tanggal_selesai', now('Asia/Jakarta')->toDateString())
                ->assertSee('Listrik PLN Uji')
                ->assertSee('6,00'); // total emisi tersaring = angka Listrik di donat
        });
    }

    public function test_tanpa_catatan_donat_abu_abu_utuh_dan_legenda_tetap_lengkap(): void
    {
        $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->resize(1440, 900)->loginAs($pengguna)->visit('/dashboard')
                ->waitFor('.gd-svg--kosong')
                ->assertSeeIn('[data-gd-tengah]', 'Belum ada data')
                ->assertSeeIn('[data-gd-legenda]', 'Listrik')
                ->assertSeeIn('[data-gd-legenda]', 'Transportasi')
                ->assertSeeIn('[data-gd-legenda]', '0,0%')
                ->assertSeeIn('[data-gd-ringkas]', 'Belum ada catatan pada rentang ini.')
                ->assertMissing('.gd-potong');
            // Lingkaran tetap tergambar, bukan hilang
            $this->assertGreaterThan(100, $this->js($browser, "return document.querySelector('.gd-jalur').getBoundingClientRect().width;"));
        });
    }

    public function test_tata_letak_donat_dan_legenda_mengikuti_lebar_layar(): void
    {
        [$pengguna] = $this->siapkan();

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna);
            $posisi = "const d=document.querySelector('[data-gd-wadah]').getBoundingClientRect(),l=document.querySelector('[data-gd-legenda]').getBoundingClientRect();"
                ."return {lebar: Math.round(d.width), kanan: d.right, bawah: d.bottom, kiriLegenda: l.left, atasLegenda: l.top, kolom: getComputedStyle(document.querySelector('[data-gd-legenda]')).gridTemplateColumns.split(' ').length, geser: document.documentElement.scrollWidth - document.documentElement.clientWidth};";

            // 1440: donat di kiri, legenda di kanan
            $browser->resize(1440, 900)->visit('/dashboard')->waitFor('.gd-potong');
            $p = $this->js($browser, $posisi);
            $this->assertSame(160, $p['lebar']);
            $this->assertLessThanOrEqual($p['kiriLegenda'], $p['kanan']);
            // Nama kategori terpanjang tidak terpotong
            $this->assertTrue($this->js($browser, "return [...document.querySelectorAll('.gd-legenda__nama')].every(e => e.scrollWidth <= e.clientWidth);"));
            $this->assertLessThanOrEqual(1, $p['geser']);
            $browser->screenshot('rincian-kategori-1440');

            // 768: legenda turun ke bawah donat
            $browser->resize(768, 1000)->visit('/dashboard')->waitFor('.gd-potong');
            $p = $this->js($browser, $posisi);
            $this->assertSame(180, $p['lebar']);
            $this->assertGreaterThanOrEqual($p['bawah'], $p['atasLegenda']);
            $this->assertSame(1, $p['kolom']);
            $this->assertLessThanOrEqual(1, $p['geser']);

            // 375: donat mengecil, legenda dua kolom
            $browser->resize(375, 812)->visit('/dashboard')->waitFor('.gd-potong');
            $p = $this->js($browser, $posisi);
            $this->assertSame(150, $p['lebar']);
            $this->assertSame(2, $p['kolom']);
            $this->assertLessThanOrEqual(1, $p['geser']);
        });
    }
}
