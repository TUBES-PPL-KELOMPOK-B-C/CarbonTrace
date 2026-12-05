<?php

namespace App\Policies;

use App\Models\ChallengeUser015;
use App\Models\User314;

// PBI-15: keikutsertaan itu milik pribadi. Pengelolaan tantangannya sendiri ada di PBI-14 dan
// dijaga ManajemenTantanganPolicy015; di sini yang dijaga cuma satu hal — orang hanya boleh
// menyentuh baris keikutsertaannya sendiri, termasuk admin.
class KeikutsertaanTantanganPolicy015
{
    public function viewAny(User314 $user): bool
    {
        return (bool) $user->is_active;
    }

    public function create(User314 $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User314 $user, ChallengeUser015 $keikutsertaan): bool
    {
        return $this->pemilik($user, $keikutsertaan);
    }

    // Mengundurkan diri: hanya pemilik barisnya. Poin yang sudah diperoleh tidak ditarik,
    // jadi tindakan ini tidak merugikan siapa pun selain yang bersangkutan.
    public function delete(User314 $user, ChallengeUser015 $keikutsertaan): bool
    {
        return $this->pemilik($user, $keikutsertaan);
    }

    private function pemilik(User314 $user, ChallengeUser015 $keikutsertaan): bool
    {
        return $user->is_active && (int) $keikutsertaan->user_id === (int) $user->id;
    }
}
