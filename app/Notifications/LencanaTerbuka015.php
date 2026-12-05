<?php

namespace App\Notifications;

use App\Models\Badge015;
use Illuminate\Notifications\Notification;

// PBI-13: kabar di lonceng saat lencana terbuka. Bentuk datanya sama dengan PengisianTersimpan111
// (judul, pesan, tautan) supaya lonceng Alvin-111 menampilkannya tanpa diubah; badge_id dipakai
// galeri /lencana untuk merayakan lencana yang kabarnya belum dibaca.
class LencanaTerbuka015 extends Notification
{
    public const JENIS = 'lencana';

    public function __construct(public readonly Badge015 $lencana) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'jenis' => self::JENIS,
            'judul' => 'Lencana Baru',
            'pesan' => 'Kamu meraih lencana '.$this->lencana->name.'.',
            'tautan' => '/lencana',
            'badge_id' => (int) $this->lencana->id,
        ];
    }
}
