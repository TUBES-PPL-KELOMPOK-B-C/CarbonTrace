<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder314::class,
            ArticleCategorySeeder365::class,
            ManajemenProfilPenggunaSeeder314::class,
            PengaturanKonsumsiRumahTanggaSeeder314::class,
            PapanPeringkatKomunitasSeeder314::class,
            MasterDataEmisiStubSeeder::class,
            ManajemenKategoriEmisiSeeder154::class,
            ManajemenFaktorEmisiSeeder154::class,
            ManajemenRekomendasiAksiSeeder365::class,
            ManajemenPengumumanSeeder365::class,
            AcuanKonversiSatuanSeeder154::class, // data dummy PBI-09
            PencatatanAktivitasEmisiHarianSeeder221::class,
            TemplateAktivitasRutinSeeder221::class,
            ManajemenBankPertanyaanKuisSeeder221::class,
            // Modul Target dan Pengingat (Alvin-022)
            ManajemenTargetEmisiBulananSeeder022::class,
            PengingatPencatatanHarianSeeder022::class,
            // Modul Gamifikasi (Man-015)
            ManajemenLencanaSeeder015::class,
            ManajemenTantanganSeeder015::class,
            KeikutsertaanTantanganSeeder015::class,
            // Modul Target dan Pengingat (Alvin-022)
            LaporanJejakKarbonSeeder022::class,
        ]);
    }
}
