<?php

namespace App\Notifications;

use App\Models\SavedReport022;
// PBI-12: kabar di lonceng setelah PDF laporan berentang panjang selesai disusun di antrean.
class LaporanTersusun022 extends NotifikasiDatabase111
{
    public function __construct(public readonly SavedReport022 $laporan, public readonly string $token) {}

    protected function payload(): array
    {
        return $this->bentukPesan(
            'pengisian',
            'Laporan',
            "PDF \"{$this->laporan->title}\" selesai disusun dan siap diunduh.",
            route('laporan.unduh', ['laporan' => $this->laporan, 'token' => $this->token], absolute: false),
        );
    }
}
