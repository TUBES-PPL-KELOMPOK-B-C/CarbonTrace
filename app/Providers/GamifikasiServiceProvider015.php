<?php

namespace App\Providers;

use App\Models\User314;
use App\Services\BingkaiAvatar015;
use App\Services\PemeriksaSyaratLencana015;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Throwable;

// Modul Gamifikasi (Man-015): memeriksa syarat lencana setiap kali aktivitas dicatat atau
// dikoreksi. Menyimak event bawaan Eloquent pada model Activitie221 (Hadi-221) tanpa mengubah
// kodenya — pola yang sama dengan TargetPengingatServiceProvider022.
//
// Hanya "saved", bukan "deleted": lencana yang sudah diraih tidak pernah dicabut (README PBI-13).
class GamifikasiServiceProvider015 extends ServiceProvider
{
    private const MODEL_AKTIVITAS = 'App\Models\Activitie221';

    // Bingkai avatar dibaca beberapa kali per halaman (bilah atas, profil, papan peringkat):
    // scoped = satu instans per permintaan, jadi temboloknya tidak bocor ke permintaan berikutnya.
    public function register(): void
    {
        $this->app->scoped(BingkaiAvatar015::class);
    }

    public function boot(): void
    {
        if (! class_exists(self::MODEL_AKTIVITAS)) {
            return;
        }

        Event::listen('eloquent.saved: '.self::MODEL_AKTIVITAS, function (object $aktivitas) {
            try {
                $pengguna = User314::find($aktivitas->user_id);

                if ($pengguna?->is_active) {
                    app(PemeriksaSyaratLencana015::class)->periksa($pengguna);
                }
            } catch (Throwable $e) {
                // Pemeriksaan lencana tidak boleh menggagalkan pencatatan aktivitas; yang
                // terlewat tertangkap lagi oleh lencana:periksa malam harinya.
                report($e);
            }
        });
    }
}
