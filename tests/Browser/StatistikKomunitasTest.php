<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SiapkanData;
use Tests\DuskTestCase;

// KF-27 Statistik Dampak Komunitas (Alvin-111). Server Dusk memakai cache "array", jadi tiap
// halaman mulai dari kerangka lalu mengambil angka dari API, sama seperti saat cache masih dingin.
class StatistikKomunitasTest extends DuskTestCase
{
    use DatabaseMigrations, SiapkanData;

    private function js(Browser $browser, string $kode): mixed
    {
        return $browser->script($kode)[0];
    }

    private function cdp(Browser $browser, string $perintah, array $parameter = []): void
    {
        $browser->driver->executeCustomCommand('/session/:sessionId/goog/cdp/execute', 'POST', ['cmd' => $perintah, 'params' => (object) $parameter]);
    }

    // Satu peserta tantangan yang berjalan 8 hari: garis dasar 10/hari, sekarang 6/hari -> 32 kg.
    // Ditambah satu pengguna lain yang mencatat -> 2 pengguna aktif. Satu tantangan lama selesai.
    private function siapkan(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $hariIni = now('Asia/Jakarta')->startOfDay();
        $mulai = $hariIni->copy()->subDays(7);

        $a = $this->buatPengguna(['name' => 'Peserta Rahasia']);
        $b = $this->buatPengguna(['name' => 'Pencatat Rahasia']);

        $kategori = DB::table('emission_factors')->where('id', $faktor['motor'])->value('category_id');
        $tantangan = DB::table('challenges')->insertGetId([
            'category_id' => $kategori, 'title' => 'Uji', 'description' => 'Uji', 'reduction_target' => 10, 'reward_points' => 10,
            'start_date' => $mulai->toDateString(), 'end_date' => $mulai->copy()->addDays(13)->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $lama = DB::table('challenges')->insertGetId([
            'category_id' => $kategori, 'title' => 'Uji Lama', 'description' => 'Uji', 'reduction_target' => 10, 'reward_points' => 10,
            'start_date' => $hariIni->copy()->subDays(80)->toDateString(), 'end_date' => $hariIni->copy()->subDays(70)->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('challenge_user')->insert([
            ['user_id' => $a->id, 'challenge_id' => $tantangan, 'status' => 'berjalan', 'progress' => 0, 'joined_at' => $mulai->copy()->setTime(8, 0)->utc(), 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $b->id, 'challenge_id' => $lama, 'status' => 'selesai', 'progress' => 20, 'joined_at' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->catatAktivitas($a, $faktor['motor'], 140, $mulai->copy()->subDays(5)->toDateString());
        $this->catatAktivitas($a, $faktor['motor'], 48, $mulai->copy()->addDay()->toDateString());
        $this->catatAktivitas($b, $faktor['motor'], 3, $hariIni->toDateString());
    }

    // Merekam setiap angka yang pernah tampil di kartu kg, untuk memeriksa hitung naik
    private const REKAM = "window.__rekam = []; new MutationObserver(() => window.__rekam.push(document.querySelector('[data-sk-nilai=total_penurunan] [data-sk-tampil]').textContent))"
        .".observe(document.querySelector('[data-sk-nilai=total_penurunan] [data-sk-tampil]'), {childList: true, characterData: true, subtree: true});";

    public function test_halaman_memuat_angka_menghitung_naik_dan_tanpa_nama(): void
    {
        $this->siapkan();

        $this->browse(function (Browser $browser) {
            $browser->resize(1440, 900)->visit('/komunitas')
                ->waitUntil("!document.querySelector('[data-statistik-komunitas]').classList.contains('sk--memuat')")
                ->waitUntil("!document.querySelector('[data-statistik-komunitas]').classList.contains('sk--menghitung')")
                ->assertSeeIn('[data-sk-nilai=total_penurunan]', '32,0')
                ->assertSeeIn('[data-sk-nilai=pengguna_aktif]', '2')
                ->assertSeeIn('[data-sk-nilai=tantangan_selesai]', '1')
                ->assertSeeIn('[data-sk-nilai=pohon]', '1')
                ->assertSeeIn('[data-sk-banding]', 'Setara dengan 1 pohon menyerap karbon selama setahun.')
                ->assertSeeIn('.sk-catatan', 'Data gabungan seluruh pengguna, tanpa nama siapa pun.')
                ->assertSeeIn('[data-sk-waktu]', 'Diperbarui baru saja')
                ->assertMissing('[data-sk-kosong]:not([hidden])')
                ->assertDontSee('Peserta Rahasia')
                ->assertDontSee('Pencatat Rahasia');

            // Pembaca layar langsung mendapat angka akhir lengkap dengan satuannya
            $this->assertSame('32,0 kg CO2e', $this->js($browser, "return document.querySelector('[data-sk-nilai=total_penurunan] [data-sk-baca]').textContent;"));
            $this->assertSame('false', $this->js($browser, "return document.querySelector('[data-statistik-komunitas]').getAttribute('aria-busy');"));
            $browser->screenshot('statistik-komunitas-1440');

            // Di beranda bagiannya ada di bawah lipatan: angka baru menghitung naik saat digulir ke sana
            $browser->visit('/')
                ->waitUntil("!document.querySelector('[data-statistik-komunitas]').classList.contains('sk--memuat')");
            $browser->script(self::REKAM);
            $browser->script("document.querySelector('[data-statistik-komunitas]').scrollIntoView({block: 'center'});");
            $browser->waitUntil('window.__rekam.length > 3')
                ->waitUntil("!document.querySelector('[data-statistik-komunitas]').classList.contains('sk--menghitung')")
                ->assertSeeIn('[data-sk-nilai=total_penurunan]', '32,0');
            $rekam = $this->js($browser, 'return window.__rekam;');
            $this->assertLessThan(32, (float) str_replace(['.', ','], ['', '.'], $rekam[0]));
            $this->assertSame('32,0', end($rekam));
            $browser->screenshot('statistik-komunitas-beranda');
        });
    }

    public function test_kurangi_gerak_angka_langsung_tampil_tanpa_hitung_naik(): void
    {
        $this->siapkan();

        $this->browse(function (Browser $browser) {
            $browser->resize(1440, 900);
            $this->cdp($browser, 'Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]);

            $browser->visit('/')
                ->waitUntil("!document.querySelector('[data-statistik-komunitas]').classList.contains('sk--memuat')");
            $browser->script(self::REKAM);
            $browser->script("document.querySelector('[data-statistik-komunitas]').scrollIntoView({block: 'center'});");
            $browser->pause(600)->assertSeeIn('[data-sk-nilai=total_penurunan]', '32,0');

            $this->assertSame([], $this->js($browser, 'return window.__rekam;'));
            $this->cdp($browser, 'Emulation.setEmulatedMedia', ['features' => []]);
        });
    }

    public function test_galat_tanpa_angka_menampilkan_coba_lagi_lalu_berhasil(): void
    {
        $this->siapkan();

        $this->browse(function (Browser $browser) {
            $browser->resize(1440, 900);
            $this->cdp($browser, 'Network.enable');
            $this->cdp($browser, 'Network.setBlockedURLs', ['urls' => ['*api/komunitas/statistik*']]);

            $browser->visit('/komunitas')
                ->waitFor('[data-sk-galat]:not([hidden])')
                ->assertSeeIn('[data-sk-galat]', 'Statistik komunitas belum bisa dimuat.')
                ->assertPresent('.sk--memuat .sk-kerangka');

            $this->cdp($browser, 'Network.setBlockedURLs', ['urls' => []]);
            $browser->press('Coba lagi')
                ->waitUntil("!document.querySelector('[data-statistik-komunitas]').classList.contains('sk--memuat')")
                ->assertMissing('[data-sk-galat]:not([hidden])')
                ->waitForTextIn('[data-sk-nilai=total_penurunan]', '32,0');
        });
    }

    public function test_basis_data_kosong_menampilkan_nol_dan_ajakan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->resize(1440, 900)->visit('/komunitas')
                ->waitFor('[data-sk-kosong]:not([hidden])')
                ->assertSeeIn('[data-sk-kosong]', 'Angka akan tumbuh seiring pengguna mencatat.')
                ->assertSeeIn('[data-sk-nilai=total_penurunan]', '0,0')
                ->assertSeeIn('[data-sk-nilai=pengguna_aktif]', '0')
                ->assertSeeIn('[data-sk-banding]', 'Setara dengan 0 pohon menyerap karbon selama setahun.');
        });
    }

    public function test_tata_letak_empat_kolom_lalu_dua_kali_dua(): void
    {
        $this->siapkan();

        $this->browse(function (Browser $browser) {
            $ukur = "const b=[...document.querySelectorAll('.sk-butir')].map(e=>e.getBoundingClientRect());"
                ."return {kiri: new Set(b.map(r=>Math.round(r.left))).size, atas: new Set(b.map(r=>Math.round(r.top))).size,"
                ."huruf: parseFloat(getComputedStyle(document.querySelector('.sk-nilai')).fontSize),"
                ."geser: document.documentElement.scrollWidth - document.documentElement.clientWidth,"
                ."terpotong: [...document.querySelectorAll('.sk-nilai')].some(e=>e.scrollWidth>e.clientWidth+1)};";
            $siap = "!document.querySelector('[data-statistik-komunitas]').classList.contains('sk--memuat')";

            $browser->resize(1440, 900)->visit('/komunitas')->waitUntil($siap);
            $u = $this->js($browser, $ukur);
            $this->assertSame([4, 1], [$u['kiri'], $u['atas']]);
            $this->assertLessThanOrEqual(1, $u['geser']);

            $browser->resize(768, 1000)->visit('/komunitas')->waitUntil($siap);
            $u = $this->js($browser, $ukur);
            $this->assertSame([2, 2], [$u['kiri'], $u['atas']]);
            $this->assertLessThanOrEqual(1, $u['geser']);
            $hurufTablet = $u['huruf'];

            $browser->resize(375, 812)->visit('/komunitas')->waitUntil($siap);
            $u = $this->js($browser, $ukur);
            $this->assertSame([2, 2], [$u['kiri'], $u['atas']]);
            $this->assertLessThan($hurufTablet, $u['huruf']);
            $this->assertFalse($u['terpotong']);
            $this->assertLessThanOrEqual(1, $u['geser']);
            $browser->screenshot('statistik-komunitas-375');
        });
    }
}
