<?php

namespace App\Providers;

use App\Models\Activitie221;
use App\Models\ActivityTemplate221;
use App\Models\Categorie154;
use App\Models\EmissionFactor154;
use App\Models\Recommendation365;
use App\Models\Announcement365;
use App\Models\QuizQuestion221;
use App\Policies\ManajemenBankPertanyaanKuisPolicy221;
use App\Policies\ManajemenFaktorEmisiPolicy154;
use App\Policies\ManajemenKategoriEmisiPolicy154;
use App\Policies\PencatatanAktivitasEmisiHarianPolicy221;
use App\Policies\ManajemenRekomendasiAksiPolicy365;
use App\Policies\ManajemenPengumumanPolicy365;
use App\Policies\TemplateAktivitasRutinPolicy221;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Laravel Dusk (tes browser, branch Test_Dusk): tidak didaftarkan otomatis, karena paketnya
        // membuka rute /_dusk/login tanpa kata sandi. Rute itu hanya ada di server tes Dusk
        // (APP_ENV=dusk); di konsol cukup perintah artisan dusk-nya saja.
        if (class_exists(\Laravel\Dusk\DuskServiceProvider::class)
            && ($this->app->environment('dusk') || $this->app->runningInConsole())) {
            $this->app->register(\Laravel\Dusk\DuskServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pemetaan Policy Modul 2 (Hadi-221)
        Gate::policy(Activitie221::class, PencatatanAktivitasEmisiHarianPolicy221::class);
        Gate::policy(ActivityTemplate221::class, TemplateAktivitasRutinPolicy221::class);
        Gate::policy(QuizQuestion221::class, ManajemenBankPertanyaanKuisPolicy221::class);

        // Pemetaan Policy Modul 1 (Rosi-314)
        Gate::policy(\App\Models\User314::class, \App\Policies\ManajemenProfilPenggunaPolicy314::class);
        Gate::policy(\App\Models\UserSetting314::class, \App\Policies\PengaturanKonsumsiRumahTanggaPolicy314::class);
        Gate::define('lihat-papan-peringkat', [\App\Policies\PapanPeringkatKomunitasPolicy314::class, 'viewAny']);

        // Pemetaan Policy Modul Gamifikasi (Man-015)
        Gate::policy(\App\Models\Badge015::class, \App\Policies\ManajemenLencanaPolicy015::class);
        Gate::policy(\App\Models\Challenge015::class, \App\Policies\ManajemenTantanganPolicy015::class);
        Gate::policy(\App\Models\ChallengeUser015::class, \App\Policies\KeikutsertaanTantanganPolicy015::class);

        // Pemetaan Policy Modul Data Master Emisi (Renaya-154)
        Gate::policy(Categorie154::class, ManajemenKategoriEmisiPolicy154::class);
        Gate::policy(EmissionFactor154::class, ManajemenFaktorEmisiPolicy154::class);

        // Pemetaan Policy Modul Edukasi dan Komunitas (Tio-365)
        Gate::policy(Recommendation365::class, ManajemenRekomendasiAksiPolicy365::class);
        Gate::policy(Announcement365::class, ManajemenPengumumanPolicy365::class);
    }
}
