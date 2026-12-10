<?php

namespace App\Policies;

use App\Models\Categorie154;
use App\Models\User314;

class ManajemenKategoriEmisiPolicy154
{
    private function adalahAdministrator(User314 $user): bool
    {
        return $user->adalahAdministrator();
    }

    public function viewAny(User314 $user): bool
    {
        return $this->adalahAdministrator($user);
    }

    public function view(User314 $user, Categorie154 $kategori): bool
    {
        return $this->adalahAdministrator($user);
    }

    public function create(User314 $user): bool
    {
        return $this->adalahAdministrator($user);
    }

    public function update(User314 $user, Categorie154 $kategori): bool
    {
        return $this->adalahAdministrator($user);
    }

    public function delete(User314 $user, Categorie154 $kategori): bool
    {
        return $this->adalahAdministrator($user);
    }
}