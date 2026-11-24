<?php

namespace App\Policies;

use App\Models\Challenge015;
use App\Models\User314;

// PBI-14: tantangan hanya boleh dikelola administrator. Daftar tantangan bagi pengguna biasa
// adalah PBI-15 (keikutsertaan), jadi tidak diatur di sini.
class ManajemenTantanganPolicy015
{
    public function viewAny(User314 $user): bool
    {
        return $this->administrator($user);
    }

    public function create(User314 $user): bool
    {
        return $this->administrator($user);
    }

    public function update(User314 $user, Challenge015 $tantangan): bool
    {
        return $this->administrator($user);
    }

    public function delete(User314 $user, Challenge015 $tantangan): bool
    {
        return $this->administrator($user);
    }

    // Pemeriksaan peran mengikuti PastikanAdministrator314: peran spatie dulu, lalu kolom
    // role_id, supaya hasilnya sama walau salah satu jalur belum terisi.
    private function administrator(User314 $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasRole('administrator')) {
            return true;
        }

        return (int) $user->role_id === 1;
    }
}
