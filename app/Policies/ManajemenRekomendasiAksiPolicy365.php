<?php

namespace App\Policies;

use App\Models\Recommendation365;
use App\Models\User314;

class ManajemenRekomendasiAksiPolicy365
{
    public function viewAny(User314 $user): bool
    {
        return $this->administrator($user);
    }

    public function view(User314 $user, Recommendation365 $rekomendasi): bool
    {
        return $this->administrator($user);
    }

    public function create(User314 $user): bool
    {
        return $this->administrator($user);
    }

    public function update(User314 $user, Recommendation365 $rekomendasi): bool
    {
        return $this->administrator($user);
    }

    public function delete(User314 $user, Recommendation365 $rekomendasi): bool
    {
        return $this->administrator($user);
    }

    private function administrator(User314 $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('administrator')) {
            return true;
        }

        if (
            isset($user->role)
            && in_array(strtolower($user->role->name), ['administrator', 'admin'])
        ) {
            return true;
        }

        return (int) $user->role_id === 1;
    }
}