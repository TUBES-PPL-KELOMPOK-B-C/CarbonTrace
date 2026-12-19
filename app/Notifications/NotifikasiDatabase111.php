<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

// Kelas dasar notifikasi lonceng yang tersimpan di tabel notifications.
abstract class NotifikasiDatabase111 extends Notification
{
    public function via(): array
    {
        return ['database'];
    }

    public function toArray(): array
    {
        return $this->payload();
    }

    abstract protected function payload(): array;

    protected function bentukPesan(string $jenis, string $judul, string $pesan, string $tautan): array
    {
        return [
            'jenis' => $jenis,
            'judul' => $judul,
            'pesan' => $pesan,
            'tautan' => $tautan,
        ];
    }
}
