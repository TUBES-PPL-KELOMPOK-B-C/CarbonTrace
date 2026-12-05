<?php

namespace App\Notifications;

use App\Models\SavedReport022;
use Illuminate\Notifications\Notification;

// PBI-12: kabar di lonceng setelah PDF laporan berentang panjang selesai disusun di antrean.
class LaporanTersusun022 extends Notification
{
    public function __construct(public readonly SavedReport022 $laporan, public readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'jenis' => 'pengisian',
            'judul' => 'Laporan',
            'pesan' => "PDF \"{$this->laporan->title}\" selesai disusun dan siap diunduh.",
            'tautan' => route('laporan.unduh', ['laporan' => $this->laporan, 'token' => $this->token], absolute: false),
        ];
    }
}
