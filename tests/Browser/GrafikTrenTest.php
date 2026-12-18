<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SiapkanData;
use Tests\DuskTestCase;

// KF-22 Grafik Tren Emisi (Alvin-111)
class GrafikTrenTest extends DuskTestCase
{
    use DatabaseMigrations, SiapkanData;

    private function jumlah(Browser $browser, string $selektor): int
    {
        return $browser->script("return document.querySelectorAll('{$selektor}').length;")[0];
    }

    public function test_ganti_rentang_tanpa_memuat_ulang_halaman_dan_kotak_informasi_muncul(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $hariIni = now('Asia/Jakarta');
        $this->catatAktivitas($pengguna, $faktor['listrik'], 12, $hariIni->toDateString());
        $this->catatAktivitas($pengguna, $faktor['motor'], 3, $hariIni->copy()->subDays(3)->toDateString());

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->resize(1440, 900)->loginAs($pengguna)->visit('/dashboard')
                ->waitFor('.gt-garis')
                ->assertSeeIn('[data-gt-ringkas]', 'Total 15,00 kg CO2e');
            $this->assertSame(7, $this->jumlah($browser, '.gt-titik circle'));
            // Hari tanpa catatan tetap digambar (nol), jadi tabel pembaca layar juga berisi 7 baris
            $this->assertSame(7, $this->jumlah($browser, '[data-gt-tabel] tbody tr'));

            // Penanda di window hilang bila halaman dimuat ulang
            $browser->script('window.__belumDimuatUlang = true;');
            $browser->press('30 hari')
                ->waitUntil("document.querySelectorAll('.gt-titik circle').length === 30")
                ->assertSeeIn('#gt-judul', 'Tren emisi 30 hari')
                ->assertAttribute('[data-rentang="30"]', 'aria-pressed', 'true');
            $this->assertTrue($browser->script('return window.__belumDimuatUlang === true;')[0]);

            // Kotak informasi: tanggal dan angka emisi titik terakhir (hari ini)
            $browser->script("const s=document.querySelector('[data-gt-svg]'),k=s.getBoundingClientRect();"
                ."s.dispatchEvent(new PointerEvent('pointermove',{clientX:k.right-14,clientY:k.top+k.height/2,bubbles:true}));");
            $browser->waitFor('[data-gt-tip]:not([hidden])')
                ->assertSeeIn('[data-gt-tip]', '12,00 kg CO2e');
        });
    }

    public function test_rentang_tanpa_catatan_menampilkan_garis_datar_dan_teks_kosong(): void
    {
        $pengguna = $this->buatPengguna();

        $this->browse(function (Browser $browser) use ($pengguna) {
            // Garis yang datar setinggi nol piksel dianggap "tak terlihat" oleh WebDriver, jadi yang
            // ditunggu keberadaannya, bukan visibilitasnya.
            $browser->loginAs($pengguna)->visit('/dashboard')
                ->waitUntil("document.querySelector('.gt-garis') !== null")
                ->waitForText('Belum ada data untuk rentang ini.');
            $garis = $browser->script("return [...new Set(document.querySelector('.gt-garis').getAttribute('points').split(' ').map(p => p.split(',')[1]))].length;")[0];
            $this->assertSame(1, $garis, 'garis nol harus datar');
        });
    }

    public function test_tinggi_grafik_dan_label_tanggal_mengikuti_lebar_layar(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $this->catatAktivitas($pengguna, $faktor['listrik'], 5, now('Asia/Jakarta')->toDateString());

        // lebar => [tinggi grafik, jumlah label tanggal untuk 7 hari]
        $harapan = [1440 => [280, 7], 768 => [240, 4], 375 => [200, 2]];

        $this->browse(function (Browser $browser) use ($pengguna, $harapan) {
            $browser->loginAs($pengguna);
            foreach ($harapan as $lebar => [$tinggi, $label]) {
                $browser->resize($lebar, 900)->visit('/dashboard')->waitFor('.gt-garis');
                $this->assertSame($tinggi, $browser->script("return document.querySelector('[data-gt-wadah]').offsetHeight;")[0], "tinggi pada {$lebar}px");
                $this->assertSame($label, $this->jumlah($browser, '.gt-sumbu text'), "label tanggal pada {$lebar}px");
                $lebih = $browser->script('return document.documentElement.scrollWidth - document.documentElement.clientWidth;')[0];
                $this->assertLessThanOrEqual(1, $lebih, "dashboard menggulung ke samping pada {$lebar}px");
            }
            $browser->resize(1440, 900)->visit('/dashboard')->waitFor('.gt-garis')->screenshot('grafik-tren-1440');
        });
    }
}
