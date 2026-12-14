<?php

namespace App\Policies;

use App\Models\EmissionFactor154;
use App\Models\User314;

class ManajemenFaktorEmisiPolicy154
{
    private function adalahAdministrator(User314 $user): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('administrator')) {
            return true;
        }

        return strtolower((string) ($user->role?->name ?? '')) === 'administrator';
    }

    public function viewAny(User314 $user): bool
    {
        return $this->adalahAdministrator($user);
    }

    public function view(User314 $user, EmissionFactor154 $faktor): bool
    {
        return $this->adalahAdministrator($user);
    }

    public function create(User314 $user): bool
    {
        return $this->adalahAdministrator($user);
    }

    public function update(User314 $user, EmissionFactor154 $faktor): bool
    {
        return $this->adalahAdministrator($user);
    }

    public function delete(User314 $user, EmissionFactor154 $faktor): bool
    {
        return $this->adalahAdministrator($user);
    }
}