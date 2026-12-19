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
// Chrome sungguhan: modal terbuka, batang kemajuan terisi dari API, tata letak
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

    // Mengisi baris tahap formulir tambah dari atas: ['10', '20', '30'].
    private function isiTahap(Browser $browser, array $angka): Browser
    {
        foreach ($angka as $i => $nilai) {
            $browser->type('#tambah-tiers-'.$i.'-ambang', $nilai);
        }

        return $browser;
    }

    public function test_admin_menambah_lencana_lewat_modal(): void
    {
        $admin = $this->buatAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)->visit('/admin/lencana')
                ->click('[data-buka-modal="modal-lencana-tambah"]')
                ->waitFor('#tambah-name')
                ->type('#tambah-name', 'Pencatat Tekun')
                ->click('label[for="tambah-type-aktivitas"]')
                ->click('label[for="tambah-icon-bintang"]');
            $this->isiTahap($browser, ['10', '20', '30'])
                ->within('#modal-lencana-tambah', fn (Browser $modal) => $modal->press('Simpan'))
                ->waitForText('Lencana ditambahkan.')
                ->assertSee('Pencatat Tekun');
        });

        $this->assertSame([10.0, 20.0, 30.0], Badge015::where('name', 'Pencatat Tekun')->first()->ambangTahap());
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

    private function catatAktivitas(int $penggunaId, int $jumlah): void
    {
        $kategori = DB::table('categories')->insertGetId(['name' => 'Listrik '.uniqid(), 'is_active' => true]);
        $faktor = DB::table('emission_factors')->insertGetId([
            'category_id' => $kategori, 'name' => 'Listrik PLN', 'unit' => 'kWh',
            'factor_value' => 0.681, 'is_active' => true,
        ]);

        for ($i = 0; $i < $jumlah; $i++) {
            DB::table('activities')->insert([
                'user_id' => $penggunaId, 'emission_factor_id' => $faktor,
                'amount' => 1, 'emission' => 1, 'activity_date' => $this->hariIni()->toDateString(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function test_tahap_baru_dianimasikan_sekali_di_galeri(): void
    {
        $pengguna = $this->buatPengguna();
        Badge015::create(['name' => 'Pencatat Rajin', 'icon' => 'buku', 'type' => 'aktivitas', 'required_value' => 8, 'is_active' => true]);
        $this->catatAktivitas($pengguna->id, 4);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/lencana')
                ->waitFor('[data-tahap-baru]')
                ->assertSeeIn('[data-tahap-ringkas]', 'Kamu meraih Pencatat Rajin II (Perak).')
                ->assertSeeIn('[data-tahap-ringkas]', '+10 poin')
                ->assertPresent('.ct-jalur__titik--baru .ct-jalur__chip');

            // Animasinya benar-benar terpasang di Chrome, bukan hanya kelasnya. Chip poin sengaja
            // muncul lalu memudar, jadi yang diperiksa gayanya, bukan kelihatan-tidaknya saat ini.
            [$isi, $chip, $angin, $gesper] = $browser->script([
                "return getComputedStyle(document.querySelector('[data-tahap-baru] .ct-jalur__isi')).animationName;",
                "return getComputedStyle(document.querySelector('.ct-jalur__titik--baru .ct-jalur__chip')).animationName;",
                "return getComputedStyle(document.querySelector('.ct-medali__ayun')).animationName;",
                "return getComputedStyle(document.querySelector('.ct-medali__gesper')).animationName;",
            ]);
            $this->assertSame('ct-jalur-gambar', $isi);
            $this->assertSame('ct-chip-naik', $chip);
            // Kain medali berayun tertiup angin, termasuk yang masih terkunci; gespernya diam.
            // Di galeri, kainnya juga terbuka dari gulungan saat halaman tampil.
            $this->assertSame('ct-medali-buka, ct-medali-ayun, ct-medali-riak', $angin);
            $this->assertSame('none', $gesper);

            // Pemuatan kedua: tahapnya tetap terlihat, perayaannya tidak diulang.
            $browser->visit('/lencana')
                ->waitForText('Perak, 2 dari 4 tahap')
                ->assertMissing('[data-tahap-baru]')
                ->assertMissing('[data-tahap-ringkas]');
        });
    }

    public function test_admin_menyusun_tahap_lalu_membagi_otomatis(): void
    {
        $admin = $this->buatAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $ringkas = '#modal-lencana-tambah [data-ringkas-tahap]';
            $baris = '#modal-lencana-tambah [data-tahap-baris]';

            $browser->loginAs($admin)->visit('/admin/lencana')
                ->click('[data-buka-modal="modal-lencana-tambah"]')
                ->waitFor('#tambah-tiers-0-ambang')
                ->click('label[for="tambah-type-aktivitas"]');

            // Mulai dari satu baris: hapus dua dari tiga baris bawaan.
            $browser->click($baris.':nth-child(3) [data-hapus-tahap]')
                ->click($baris.':nth-child(2) [data-hapus-tahap]');
            $this->assertCount(1, $browser->elements($baris));
            $this->assertNotNull($browser->attribute($baris.' [data-hapus-tahap]', 'disabled'));

            // Satu baris + Bagi otomatis = empat tahap rata, rumus yang sama dengan server.
            $browser->type('#tambah-tiers-0-ambang', '25')
                ->waitForTextIn($ringkas, 'Syarat penuh 25 aktivitas tercatat.')
                ->click('[data-bagi-otomatis]');
            $this->assertSame(['7', '13', '19', '25'], array_map(
                fn ($i) => $browser->value('#tambah-tiers-'.$i.'-ambang'), range(0, 3)
            ));
            $browser->assertSeeIn($ringkas, 'Tiap tahap sebelum lencana penuh memberi 5 poin.')
                ->click('label[for="tambah-type-poin"]')
                ->waitForTextIn($ringkas, 'tidak memberi poin tambahan');

            // Angka yang tidak naik langsung disebut, sebelum disimpan.
            $browser->clear('#tambah-tiers-1-ambang')->type('#tambah-tiers-1-ambang', '5')
                ->waitForTextIn($ringkas, 'Angka tahap 2 harus lebih besar dari tahap 1.');

            // Paling banyak lima tahap: tombol tambah mati di baris kelima.
            $browser->click('[data-tambah-tahap]')
                ->waitFor('#tambah-tiers-4-ambang')
                ->assertAttribute('[data-tambah-tahap]', 'disabled', 'true');
        });
    }

    // --- PBI-14 -------------------------------------------------------------------------------

    // Isian tanggal diisi lewat skrip: format ketik <input type="date"> mengikuti bahasa Chrome
    // (mm/dd/yyyy atau dd/mm/yyyy), sedangkan nilainya selalu yyyy-mm-dd.
    private function isiTanggal(Browser $browser, string $pemilih, string $tanggal): void
    {
        $browser->script("var i = document.querySelector('{$pemilih}'); i.value = '{$tanggal}'; i.dispatchEvent(new Event('input', {bubbles: true}));");
    }

    public function test_admin_menambah_lencana_bermusim_lalu_tampil_akan_datang_di_tabel(): void
    {
        $admin = $this->buatAdmin();
        $mulai = $this->hariIni()->addDays(3);
        $selesai = $this->hariIni()->addDays(30);

        $this->browse(function (Browser $browser) use ($admin, $mulai, $selesai) {
            $browser->loginAs($admin)->visit('/admin/lencana')
                ->click('[data-buka-modal="modal-lencana-tambah"]')
                ->waitFor('#tambah-name')
                ->type('#tambah-name', 'Desember Hijau')
                ->click('label[for="tambah-type-aktivitas"]')
                ->click('label[for="tambah-icon-bumi"]')
                ->assertMissing('#tambah-starts_at')
                ->click('label[for="tambah-masa-bermusim"]')
                ->waitFor('#tambah-starts_at');
            $this->isiTahap($browser, ['5', '10', '20']);
            $this->isiTanggal($browser, '#tambah-starts_at', $mulai->toDateString());
            $this->isiTanggal($browser, '#tambah-ends_at', $selesai->toDateString());

            $browser->within('#modal-lencana-tambah', fn (Browser $modal) => $modal->press('Simpan'))
                ->waitForText('Lencana ditambahkan.')
                ->assertSeeIn('.ct-tabel-lencana', 'Desember Hijau')
                ->assertSeeIn('.ct-tabel-lencana', 'Akan datang')
                ->assertSeeIn('[role="tab"][aria-selected="true"]', 'Tayang (1)');
        });

        $this->assertSame($mulai->toDateString(), Badge015::where('name', 'Desember Hijau')->first()->starts_at->toDateString());
    }

    public function test_musim_selesai_diperpanjang_lalu_tab_draf_dibuka_dengan_panah(): void
    {
        $admin = $this->buatAdmin();
        Badge015::create([
            'name' => 'November Hemat', 'icon' => 'daun', 'type' => 'aktivitas', 'required_value' => 10, 'is_active' => true,
            'starts_at' => $this->hariIni()->subDays(30)->toDateString(),
            'ends_at' => $this->hariIni()->subDays(2)->toDateString(),
        ]);
        Badge015::create(['name' => 'Arsip Lama', 'icon' => 'buku', 'type' => 'aktivitas', 'required_value' => 5, 'is_active' => false]);
        $baru = $this->hariIni()->addDays(14)->toDateString();

        $this->browse(function (Browser $browser) use ($admin, $baru) {
            // Musim yang sudah lewat tetap di tab Tayang, ditandai pelat dan tombol Perpanjang.
            $browser->loginAs($admin)->visit('/admin/lencana')
                ->waitFor('[data-panel-tab="tayang"]:not([hidden])')
                ->assertSeeIn('[data-panel-tab="tayang"]', 'Musim selesai')
                ->within('[data-panel-tab="tayang"]', fn (Browser $tab) => $tab->press('Perpanjang musim'))
                ->waitFor('#perpanjang-'.Badge015::first()->id.'-ends_at');
            $this->isiTanggal($browser, '#perpanjang-'.Badge015::first()->id.'-ends_at', $baru);

            $browser->within('#modal-lencana-perpanjang-'.Badge015::first()->id, fn (Browser $modal) => $modal->press('Perpanjang'))
                ->waitForText('Musim lencana diperpanjang.')
                ->assertSeeIn('[data-panel-tab="tayang"]', 'Berjalan')
                ->assertDontSeeIn('[data-panel-tab="tayang"]', 'Musim selesai')
                // Panah kanan membuka tab Draf.
                ->keys('[data-tablist] [role="tab"][aria-selected="true"]', '{arrow_right}')
                ->waitFor('[data-panel-tab="draf"]:not([hidden])')
                ->assertSeeIn('[data-panel-tab="draf"]', 'Arsip Lama');
        });

        $this->assertSame($baru, Badge015::first()->ends_at->toDateString());
    }

    public function test_admin_merakit_medali_dan_pratinjaunya_ikut_berubah(): void
    {
        $admin = $this->buatAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $pratinjau = '#modal-lencana-tambah [data-pratinjau-medali] .ct-medali';

            $browser->loginAs($admin)->visit('/admin/lencana')
                ->click('[data-buka-modal="modal-lencana-tambah"]')
                ->waitFor('#tambah-name')
                // Tiga tahap bawaan: perunggu, perak, emas. Medali penuh memakai logam tahap terakhir.
                ->assertAttributeContains($pratinjau, 'class', 'ct-medali--emas')
                ->click('label[for="tambah-shape-walet"]')
                ->click('label[for="tambah-tiers-2-logam-obsidian"]')
                ->click('label[for="tambah-icon-mahkota"]')
                ->assertAttributeContains($pratinjau, 'class', 'ct-medali--walet')
                ->assertAttributeContains($pratinjau, 'class', 'ct-medali--obsidian')
                // Contoh bingkai ikut berganti ke logam tahap terakhir.
                ->assertAttributeContains('label[for="tambah-frame_style-gerigi"] .ct-bingkai', 'class', 'ct-bingkai--obsidian')
                ->click('label[for="tambah-frame_style-gerigi"]')
                ->assertAttributeContains($pratinjau, 'class', 'ct-medali--berkilau')
                ->type('#tambah-name', 'Juara Desember')
                ->click('label[for="tambah-type-aktivitas"]');
            $this->isiTahap($browser, ['10', '20', '30'])
                ->within('#modal-lencana-tambah', fn (Browser $modal) => $modal->press('Simpan'))
                ->waitForText('Lencana ditambahkan.')
                ->assertSeeIn('.ct-tabel-lencana', 'Bingkai Duri');
        });

        $lencana = Badge015::where('name', 'Juara Desember')->first();
        $this->assertSame(['walet', 'obsidian', 'mahkota', 'gerigi'], [$lencana->shape, $lencana->metal, $lencana->icon, $lencana->frame_style]);
        $this->assertSame(['perunggu', 'perak', 'obsidian'], array_column($lencana->tahapan(), 'logam'));
    }

    public function test_pengguna_memakai_lalu_melepas_bingkai_dari_galeri(): void
    {
        $pengguna = $this->buatPengguna();
        $lencana = Badge015::create(['name' => 'Juara Desember', 'icon' => 'mahkota', 'shape' => 'walet', 'metal' => 'emas',
            'frame_style' => 'aurora', 'type' => 'aktivitas', 'required_value' => 50, 'is_active' => true]);
        DB::table('badge_user')->insert(['user_id' => $pengguna->id, 'badge_id' => $lencana->id, 'earned_at' => now()]);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/lencana')
                ->waitForText('Bingkaimu')
                ->assertSee('Belum memakai bingkai')
                ->press('Pakai sebagai bingkai')
                ->waitForText('Bingkai Juara Desember terpasang di fotomu.')
                ->assertPresent('.ct-bingkaimu .ct-bingkai.ct-bingkai--emas.ct-bingkai--aurora')
                ->assertSee('Sedang dipakai')
                ->press('Lepas bingkai')
                ->waitForText('Bingkai dilepas.')
                ->assertMissing('.ct-bingkaimu .ct-bingkai');
        });
    }

    public function test_admin_membuat_tantangan_lalu_masuk_tab_akan_datang(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $admin = $this->buatAdmin();
        $mulai = $this->hariIni()->addDays(3)->toDateString();
        $akhir = $this->hariIni()->addDays(12)->toDateString();

        $this->browse(function (Browser $browser) use ($admin, $faktor, $mulai, $akhir) {
            $browser->loginAs($admin)->visit('/admin/tantangan')
                ->click('[data-buka-modal="modal-tantangan-tambah"]')
                ->waitFor('#modal-tantangan-tambah [name="title"]')
                ->type('#modal-tantangan-tambah [name="title"]', 'Pekan Tanpa Motor')
                // Kategori berupa kartu: yang diklik labelnya, seperti jenis syarat lencana.
                ->click('label[for="tantangan-tambah-kategori-'.$faktor['kategoriListrik'].'"]')
                ->assertRadioSelected('#tantangan-tambah-kategori-'.$faktor['kategoriListrik'], (string) $faktor['kategoriListrik'])
                ->script("const p=document.getElementById('modal-tantangan-tambah');"
                    ."p.querySelector('[name=start_date]').value='{$mulai}';"
                    ."p.querySelector('[name=end_date]').value='{$akhir}';");

            // Dua kolom seperti modal lencana pada layar lebar.
            $this->assertSame(2, $this->jumlahKolom($browser, '#modal-tantangan-tambah .ct-lencana-formulir'));

            $browser->type('#modal-tantangan-tambah [name="reduction_target"]', '20')
                ->type('#modal-tantangan-tambah [name="reward_points"]', '200')
                ->within('#modal-tantangan-tambah', fn (Browser $modal) => $modal->press('Simpan'))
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

    // Hapus dua langkah: nama yang salah tidak membuka tombolnya, lalu tantangan pindah ke tab Dihapus.
    public function test_admin_menghapus_tantangan_dengan_dua_langkah_lalu_masuk_riwayat(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $admin = $this->buatAdmin();
        $tantangan = $this->tantangan($faktor['kategoriListrik']);

        $this->browse(function (Browser $browser) use ($admin, $tantangan) {
            $browser->loginAs($admin)->visit('/admin/tantangan')
                ->waitForTextIn('[data-panel-tab="berjalan"]', 'Pekan Hemat Listrik')
                ->click('[data-panel-tab="berjalan"] [data-hapus-url]')
                ->waitForText('Langkah 1 dari 2')
                ->assertMissing('[data-hapus-kirim]')
                ->click('[data-hapus-lanjut]')
                ->waitForText('Langkah 2 dari 2')
                ->assertMissing('[data-hapus-lanjut]')
                ->type('#hapus-ketik-nama-015', 'Pekan Hemat')
                ->assertDisabled('[data-hapus-kirim]')
                ->keys('#hapus-ketik-nama-015', WebDriverKeys::ENTER)
                ->pause(300);
            $this->assertNull($tantangan->fresh()->deleted_at);

            $browser->type('#hapus-ketik-nama-015', 'pekan hemat listrik')
                ->assertEnabled('[data-hapus-kirim]')
                ->click('[data-hapus-kirim]')
                ->waitForText('Catatannya ada di tab Dihapus.')
                ->assertSeeIn('[data-panel-tab="dihapus"]', 'Pekan Hemat Listrik')
                ->assertSeeIn('[data-panel-tab="dihapus"]', $admin->name);
        });

        $this->assertSoftDeleted('challenges', ['id' => $tantangan->id]);
    }

    public function test_klik_kanan_membuka_menu_yang_sama_dengan_kolom_aksi(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $admin = $this->buatAdmin();
        $tantangan = $this->tantangan($faktor['kategoriListrik']);
        $this->ikutkan($this->buatPengguna()->id, $tantangan->id);
        $lencana = Badge015::create(['name' => 'Sudah Diraih', 'icon' => 'mahkota', 'type' => 'aktivitas', 'required_value' => 50, 'is_active' => true]);
        DB::table('badge_user')->insert(['user_id' => $admin->id, 'badge_id' => $lencana->id, 'earned_at' => now()]);

        $this->browse(function (Browser $browser) use ($admin, $tantangan) {
            $browser->loginAs($admin)->visit('/admin/tantangan')
                ->waitForTextIn('[data-panel-tab="berjalan"]', 'Pekan Hemat Listrik')
                ->rightClick('tr[data-menu-baris] .ct-tantangan__judul')
                ->waitFor('.ct-menu-baris');
            $this->assertSame("Lihat peserta\nUbah\nTutup", $browser->text('.ct-menu-baris'));

            $browser->keys('.ct-menu-baris__item', WebDriverKeys::ESCAPE)
                ->waitUntilMissing('.ct-menu-baris')
                ->rightClick('tr[data-menu-baris] .ct-tantangan__judul')
                ->waitFor('.ct-menu-baris')
                ->click('.ct-menu-baris__item:nth-child(2)')
                ->waitFor('#form-tantangan-ubah-'.$tantangan->id);

            // Lencana yang sudah diraih: alasannya langsung muncul, dan draf ditawarkan.
            $browser->visit('/admin/lencana')
                ->waitFor('[data-hapus-ditolak]')
                ->click('[data-hapus-ditolak]')
                ->waitForText('Sudah diraih 1 pengguna')
                ->click('[data-ditolak-draf]')
                ->waitForText('Lencana dijadikan draf.');
        });

        $this->assertFalse((bool) Badge015::first()->is_active);
    }

    // Laporan dampak: dari tab Berakhir ke halaman peserta, lalu kartunya ditumpuk di layar sempit.
    public function test_laporan_dampak_tantangan_berakhir_dari_tab_ke_halaman_peserta(): void
    {
        $faktor = $this->siapkanMasterEmisi();
        $admin = $this->buatAdmin();
        $tantangan = $this->tantangan($faktor['kategoriListrik'], [
            'title' => 'Listrik Bulan Lalu',
            'start_date' => $this->hariIni()->subDays(20)->toDateString(),
            'end_date' => $this->hariIni()->subDays(7)->toDateString(),
        ]);
        // 14 hari x (10 - 7) = 42 kg CO2e.
        $this->ikutkan($this->buatPengguna()->id, $tantangan->id, [
            'status' => 'selesai', 'progress' => 30, 'joined_at' => now()->subDays(25),
            'baseline_emission' => 10, 'baseline_is_fallback' => false, 'current_avg' => 7,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->resize(1440, 900)->loginAs($admin)->visit('/admin/tantangan?tab=berakhir')
                ->waitForTextIn('[data-panel-tab="berakhir"]', 'Listrik Bulan Lalu')
                ->assertSeeIn('[data-panel-tab="berakhir"]', '1 lulus · 42 kg CO2e terpangkas')
                ->within('[data-panel-tab="berakhir"]', fn (Browser $tab) => $tab->clickLink('1 orang'))
                ->waitForText('Hasil tantangan')
                ->assertSee('Emisi terpangkas')
                ->assertSee('Cara menghitung emisi');

            $this->assertSame(4, $this->jumlahKolom($browser, '.ct-dampak__kisi'));

            $this->aturLebarArea($browser, 375);
            $browser->refresh()->waitForText('Hasil tantangan');
            $this->assertSame(1, $this->jumlahKolom($browser, '.ct-dampak__kisi'));
            $lebih = $browser->script('return document.documentElement.scrollWidth - document.documentElement.clientWidth;')[0];
            $this->assertLessThanOrEqual(1, $lebih, 'Halaman peserta menggulung ke samping pada 375px');
        });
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

            $lebar = $browser->script("return document.querySelector('{$isi} [data-batang-kini]').style.width;")[0];
            $this->assertSame('80%', $lebar, '4 dari 5 kg: batang Sekarang digambar pada skala emisi sebelum ikut');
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

            $tombol = '[data-buka-modal="modal-mundur-'.$tantangan->id.'"]';

            // Tombol digulir ke tengah dulu: tanpa itu WebDriver hanya menggulir sampai tepi bawah
            // layar, tempat bilah navigasi bawah menutupi tombolnya dan menerima kliknya.
            $browser->loginAs($pengguna)->visit('/tantangan-saya')
                ->waitFor($tombol)
                ->script("document.querySelector('{$tombol}').scrollIntoView({block: 'center'});");

            $browser->click($tombol)
                ->waitFor($modal)
                ->assertSeeIn($modal, 'Poin yang sudah kamu peroleh tidak ditarik kembali')
                ->within($modal, fn (Browser $m) => $m->press('Ya, mundur'))
                ->waitForText('Kamu mundur dari Pekan Hemat Listrik.');
        });

        $this->assertSame('mundur', DB::table('challenge_user')->where('challenge_id', $tantangan->id)->value('status'));
    }

    // --- Checklist "Sebelum Mengajukan Permintaan Gabung" --------------------------------------

    // Dicoba pada lebar 1440px, 768px, dan 375px: tidak ada halaman yang menggulung ke samping,
    // dan jumlah kolom kisi mengikuti README (lencana 6/4/3, kartu tantangan 3/2/1).
    public function test_tampilan_responsif_di_tiga_lebar(): void
    {
        $this->seed(\Database\Seeders\ManajemenLencanaSeeder015::class);
        Badge015::create([
            'name' => 'Desember Hijau Bersama Kampus', 'icon' => 'bumi', 'type' => 'aktivitas', 'required_value' => 30, 'is_active' => true,
            'description' => 'Catat aktivitas harian selama musim Desember Hijau.',
            'starts_at' => $this->hariIni()->subDays(2)->toDateString(), 'ends_at' => $this->hariIni()->addDays(20)->toDateString(),
        ]);
        $faktor = $this->siapkanMasterEmisi();
        $admin = $this->buatAdmin();
        $pengguna = $this->buatPengguna();
        // Rak medali hanya berisi lencana yang sudah diraih, jadi beri pengguna beberapa lencana
        // supaya kolom raknya bisa dihitung.
        foreach (Badge015::limit(7)->pluck('id') as $idLencana) {
            DB::table('badge_user')->insert(['user_id' => $pengguna->id, 'badge_id' => $idLencana, 'earned_at' => now()]);
        }

        foreach (['Pekan Hemat Listrik', 'Bulan Tanpa Motor', 'Dapur Rendah Emisi'] as $judul) {
            $tantangan = $this->tantangan($faktor['kategoriListrik'], ['title' => $judul]);
            $this->ikutkan($pengguna->id, $tantangan->id, ['progress' => 10, 'baseline_emission' => 5, 'baseline_is_fallback' => false, 'current_avg' => 4.5]);
        }

        // lebar => [kolom galeri lencana, kolom kartu tantangan]
        $harapan = [1440 => [6, 3], 768 => [4, 2], 375 => [3, 1]];

        $this->browse(function (Browser $browser) use ($admin, $pengguna, $harapan) {
            foreach ($harapan as $lebar => [$kolomLencana, $kolomTantangan]) {
                $this->aturLebarArea($browser, $lebar);

                $browser->loginAs($pengguna);
                foreach (['/lencana', '/tantangan', '/tantangan-saya'] as $alamat) {
                    $this->tanpaGulirSamping($browser, $alamat, $lebar);
                }

                $browser->visit('/lencana')->waitFor('.ct-lencana-kisi');
                $this->assertSame($kolomLencana, $this->jumlahKolom($browser, '.ct-lencana-kisi'), "kolom galeri lencana pada {$lebar}px (lebar area halaman sebenarnya: {$this->lebarArea($browser)}px)");

                $browser->visit('/tantangan-saya')->waitFor('.ct-tantangan-kisi');
                $this->assertSame($kolomTantangan, $this->jumlahKolom($browser, '.ct-tantangan-kisi'), "kolom kartu tantangan pada {$lebar}px (lebar area halaman sebenarnya: {$this->lebarArea($browser)}px)");

                $browser->loginAs($admin);
                foreach (['/admin/lencana', '/admin/tantangan'] as $alamat) {
                    $this->tanpaGulirSamping($browser, $alamat, $lebar);
                }
            }
        });
    }

    private function tanpaGulirSamping(Browser $browser, string $alamat, int $lebar): void
    {
        $browser->visit($alamat)->waitFor('main');
        $lebih = $browser->script('return document.documentElement.scrollWidth - document.documentElement.clientWidth;')[0];
        $this->assertLessThanOrEqual(1, $lebih, "Halaman {$alamat} menggulung ke samping pada lebar {$lebar}px");
    }

    // resize() mengatur lebar jendela, sedangkan media query CSS membaca lebar area halaman. Di
    // Chrome tes keduanya berselisih beberapa piksel (jendela 768px, area 750px), cukup untuk
    // meleset dari titik henti min-width: 768px. Selisihnya ditambahkan ke lebar jendela.
    private function aturLebarArea(Browser $browser, int $lebar): void
    {
        $browser->resize($lebar, 900);
        $selisih = $lebar - $this->lebarArea($browser);
        if ($selisih > 0) {
            $browser->resize($lebar + $selisih, 900);
        }
    }

    private function lebarArea(Browser $browser): int
    {
        return $browser->script('return window.innerWidth;')[0];
    }

    private function jumlahKolom(Browser $browser, string $pemilih): int
    {
        return $browser->script("return getComputedStyle(document.querySelector('{$pemilih}')).gridTemplateColumns.split(' ').length;")[0];
    }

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
