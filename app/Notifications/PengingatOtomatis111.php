<?php

namespace App\Notifications;

use Illuminate\Support\Facades\Route;

// Lonceng notifikasi: pengingat otomatis bila pengguna belum mencatat aktivitas selama 24 jam.
// Dikirim oleh perintah notifikasi:pengingat-otomatis (routes/console.php), paling sering sekali per 24 jam.
class PengingatOtomatis111 extends NotifikasiDatabase111
{
    protected function payload(): array
    {
        return $this->bentukPesan(
            'pengingat',
            'Pengingat harian',
            'Sudah 24 jam sejak catatan terakhirmu. Yuk catat aktivitas hari ini supaya tren emisimu tetap lengkap.',
            Route::has('aktivitas.create') ? route('aktivitas.create', absolute: false) : route('dashboard.index', absolute: false),
        );
    }
}
