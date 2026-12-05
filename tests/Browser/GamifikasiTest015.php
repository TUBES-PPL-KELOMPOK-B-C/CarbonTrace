<?php

namespace Tests\Browser;

use App\Models\Badge015;
use App\Models\Challenge015;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SiapkanData;
use Tests\DuskTestCase;

// PBI-13 Manajemen Lencana, PBI-14 Manajemen Tantangan, PBI-15 Keikutsertaan Tantangan (Man-015).
//
// Feature test sudah memeriksa aturan dan angka. Tes browser ini memeriksa yang hanya terlihat di
// Chrome sungguhan: modal dan panel geser terbuka, batang kemajuan terisi dari API, tata letak
// pada tiga lebar layar, dan alur yang selesai hanya dengan papan ketik.
class GamifikasiTest015 extends DuskTestCase
{
    use DatabaseMigrations, SiapkanData;

    private function hariIni(): \Carbon\CarbonImmutable
    {
        return now('Asia/Jakarta')->toImmutable()->startOfDay();
    }

    private function tantangan(int $kategori, array $ubah = []): Challenge015
    {
        $hariIni = $this->hariIni();

        return Challenge015::create($ubah + [
            'category_id' => $kategori,
            'title' => 'Pekan Hemat Listrik',
            'description' => 'Kurangi pemakaian listrik selama periode tantangan.',
            'start_date' => $hariIni->subDays(3)->toDateString(),
            'end_date' => $hariIni->addDays(10)->toDateString(),
            'reduction_target' => 15,
            'reward_points' => 150,
        ]);
    }

    private function ikutkan(int $penggunaId, int $tantanganId, array $ubah = []): void
    {
        DB::table('challenge_user')->insert($ubah + [
            'user_id' => $penggunaId,
            'challenge_id' => $tantanganId,
            'status' => 'berjalan',
            'progress' => 0,
            'joined_at' => now()->subDays(3),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // --- PBI-13 -------------------------------------------------------------------------------

    public function test_admin_menambah_lencana_lewat_modal(): void
    {
        $admin = $this->buatAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)->visit('/admin/lencana')
                ->click('[data-buka-modal="modal-lencana-tambah"]')
                ->waitFor('#tambah-name')
                ->type('#tambah-name', 'Pencatat Tekun')
                ->select('#tambah-type', 'aktivitas')
                ->type('#tambah-required_value', '30')
                ->select('#tambah-icon', 'bintang')
                ->within('#modal-lencana-tambah', fn (Browser $modal) => $modal->press('Simpan'))
                ->waitForText('Lencana ditambahkan.')
                ->assertSee('Pencatat Tekun');
        });

        $this->assertSame(1, Badge015::where('name', 'Pencatat Tekun')->count());
    }

    public function test_lencana_baru_dirayakan_sekali_di_galeri(): void
    {
        $pengguna = $this->buatPengguna(['points' => 50]);
        Badge015::create(['name' => 'Seratus Langkah', 'icon' => 'jejak', 'type' => 'poin', 'required_value' => 10, 'is_active' => true]);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/lencana')
                ->waitFor('#modal-lencana-baru')
                ->assertSeeIn('#modal-lencana-baru', 'Seratus Langkah')
                ->within('#modal-lencana-baru', fn (Browser $modal) => $modal->press('Tutup'))
                ->waitUntilMissing('#modal-lencana-baru');

            // Pemuatan kedua: lencananya tetap terbuka, tetapi perayaannya tidak muncul lagi.
            $browser->visit('/lencana')
                ->waitForText('Seratus Langkah')
                ->assertMissing('#modal-lencana-baru');
        });
    }

    // --- PBI-14 -------------------------------------------------------------------------------

    public function test_admin_membuat_tantangan_lalu_masuk_tab_akan_datang(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $admin = $this->buatAdmin();
        $mulai = $this->hariIni()->addDays(3)->toDateString();
        $akhir = $this->hariIni()->addDays(12)->toDateString();

        $this->browse(function (Browser $browser) use ($admin, $faktor, $mulai, $akhir) {
            $browser->loginAs($admin)->visit('/admin/tantangan')
                ->click('[data-buka-panel="panel-tantangan-tambah"]')
                ->waitFor('#panel-tantangan-tambah [name="title"]')
                ->type('#panel-tantangan-tambah [name="title"]', 'Pekan Tanpa Motor')
                ->select('#panel-tantangan-tambah-category_id', (string) $faktor['kategoriListrik'])
                ->script("const p=document.getElementById('panel-tantangan-tambah');"
                    ."p.querySelector('[name=start_date]').value='{$mulai}';"
                    ."p.querySelector('[name=end_date]').value='{$akhir}';");

            $browser->type('#panel-tantangan-tambah [name="reduction_target"]', '20')
                ->type('#panel-tantangan-tambah [name="reward_points"]', '200')
                ->within('#panel-tantangan-tambah', fn (Browser $panel) => $panel->press('Simpan'))
                ->waitForText('Tantangan dibuat.')
                ->assertSeeIn('[data-panel-tab="akan-datang"]', 'Pekan Tanpa Motor');
        });

        $this->assertSame(1, Challenge015::where('title', 'Pekan Tanpa Motor')->count());
    }

    public function test_admin_menutup_tantangan_berpeserta_lalu_tampil_dibatalkan(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $admin = $this->buatAdmin();
        $tantangan = $this->tantangan($faktor['kategoriListrik']);
        $this->ikutkan($this->buatPengguna()->id, $tantangan->id);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)->visit('/admin/tantangan')
                ->waitForTextIn('[data-panel-tab="berjalan"]', 'Pekan Hemat Listrik')
                ->within('[data-panel-tab="berjalan"]', fn (Browser $tab) => $tab->press('Tutup'))
                ->acceptDialog()
                ->waitForText('Tantangan ditutup.')
                ->assertSeeIn('[data-panel-tab="berakhir"]', 'Pekan Hemat Listrik')
                ->assertSeeIn('[data-panel-tab="berakhir"]', 'Dibatalkan');
        });

        $this->assertNotNull($tantangan->fresh()->closed_at);
    }

    // --- PBI-15 -------------------------------------------------------------------------------

    public function test_pengguna_mengikuti_tantangan_lalu_tombolnya_menjadi_sedang_diikuti(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $tantangan = $this->tantangan($faktor['kategoriListrik']);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/tantangan')
                ->waitForText('Pekan Hemat Listrik')
                ->press('Ikuti')
                ->waitForText('Kamu mengikuti Pekan Hemat Listrik.')
                ->assertPathIs('/tantangan-saya');

            $browser->visit('/tantangan')
                ->waitForText('Pekan Hemat Listrik')
                ->assertSee('Sedang Diikuti')
                ->assertDontSee('Ikuti Lagi');
        });

        $this->assertSame('berjalan', DB::table('challenge_user')->where('challenge_id', $tantangan->id)->value('status'));
    }

    public function test_kartu_kemajuan_terisi_dari_api_dan_menampilkan_sebelum_dan_sekarang(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $tantangan = $this->tantangan($faktor['kategoriListrik']);
        $this->ikutkan($pengguna->id, $tantangan->id, [
            'progress' => 20, 'baseline_emission' => 5, 'baseline_is_fallback' => false, 'current_avg' => 4,
        ]);

        $this->browse(function (Browser $browser) use ($pengguna, $tantangan) {
            $isi = '[data-kemajuan-isi="'.$tantangan->id.'"]';

            $browser->loginAs($pengguna)->visit('/tantangan-saya')
                ->waitFor($isi)
                ->waitUntilMissing('[data-kemajuan-kerangka="'.$tantangan->id.'"]')
                ->assertAttribute($isi.' [role="progressbar"]', 'aria-valuenow', '20')
                ->assertSee('20%')
                ->assertSee('Sebelum ikut')
                ->assertSee('5 kg CO2e/hari')
                ->assertSee('4 kg CO2e/hari');

            $lebar = $browser->script("return document.querySelector('{$isi} .ct-kemajuan__batang').style.width;")[0];
            $this->assertSame('20%', $lebar);
        });
    }

    public function test_mundur_lewat_modal_konfirmasi(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $tantangan = $this->tantangan($faktor['kategoriListrik']);
        $this->ikutkan($pengguna->id, $tantangan->id);

        $this->browse(function (Browser $browser) use ($pengguna, $tantangan) {
            $modal = '#modal-mundur-'.$tantangan->id;

            $browser->loginAs($pengguna)->visit('/tantangan-saya')
                ->click('[data-buka-modal="modal-mundur-'.$tantangan->id.'"]')
                ->waitFor($modal)
                ->assertSeeIn($modal, 'Poin yang sudah kamu peroleh tidak ditarik kembali')
                ->within($modal, fn (Browser $m) => $m->press('Ya, mundur'))
                ->waitForText('Kamu mundur dari Pekan Hemat Listrik.');
        });

        $this->assertSame('mundur', DB::table('challenge_user')->where('challenge_id', $tantangan->id)->value('status'));
    }

    // --- Checklist "Sebelum Mengajukan Permintaan Gabung" --------------------------------------

    // Seluruh alur dapat diselesaikan hanya dengan papan ketik: modal mundur terbuka dengan Enter,
    // fokus pindah ke dalamnya, dan Esc menutupnya.
    public function test_modal_mundur_bisa_dipakai_dengan_papan_ketik(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $pengguna = $this->buatPengguna();
        $tantangan = $this->tantangan($faktor['kategoriListrik']);
        $this->ikutkan($pengguna->id, $tantangan->id);

        $this->browse(function (Browser $browser) use ($pengguna, $tantangan) {
            $tombol = '[data-buka-modal="modal-mundur-'.$tantangan->id.'"]';
            $modal = 'modal-mundur-'.$tantangan->id;

            $browser->loginAs($pengguna)->visit('/tantangan-saya')
                ->waitFor($tombol)
                ->keys($tombol, '{enter}')
                ->waitFor('#'.$modal);

            $this->assertTrue(
                $browser->script("return document.getElementById('{$modal}').contains(document.activeElement);")[0],
                'Fokus harus pindah ke dalam modal saat modal terbuka'
            );

            $browser->driver->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);
            $browser->waitUntilMissing('#'.$modal);

            $this->assertTrue(
                $browser->script("return document.activeElement === document.querySelector('{$tombol}');")[0],
                'Fokus harus kembali ke tombol Mundur setelah modal ditutup'
            );
        });
    }

    // Tab Berjalan / Akan Datang / Berakhir berpindah dengan tombol panah (README bagian Aksesibilitas).
    public function test_tab_admin_tantangan_berpindah_dengan_tombol_panah(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $admin = $this->buatAdmin();
        $this->tantangan($faktor['kategoriListrik']);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)->visit('/admin/tantangan')
                ->waitFor('[data-tablist] [role="tab"][aria-selected="true"]')
                ->keys('[data-tablist] [role="tab"][aria-selected="true"]', '{arrow_right}')
                ->waitFor('[data-panel-tab="akan-datang"]:not([hidden])');

            $terpilih = $browser->script("return [...document.querySelectorAll('[data-tablist] [role=tab]')].findIndex(t => t.getAttribute('aria-selected') === 'true');")[0];
            $this->assertSame(1, $terpilih, 'Panah kanan memilih tab kedua (Akan Datang)');
            $this->assertTrue($browser->script("return document.activeElement.getAttribute('role') === 'tab';")[0]);
        });
    }
}
