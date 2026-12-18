<?php

namespace App\Policies;

use App\Models\Recommendation365;
use App\Models\User314;

class ManajemenRekomendasiAksiPolicy365
{
    /**
     * Menentukan apakah pengguna boleh melihat daftar rekomendasi.
     */
    public function viewAny(User314 $user): bool
    {
        return $this->isAdministrator($user);
    }

    /**
     * Menentukan apakah pengguna boleh melihat detail rekomendasi.
     */
    public function view(User314 $user, Recommendation365 $rekomendasi): bool
    {
        return $this->isAdministrator($user);
    }

    /**
     * Menentukan apakah pengguna boleh membuat rekomendasi.
     */
    public function create(User314 $user): bool
    {
        return $this->isAdministrator($user);
    }

    /**
     * Menentukan apakah pengguna boleh memperbarui rekomendasi.
     */
    public function update(User314 $user, Recommendation365 $rekomendasi): bool
    {
        return $this->isAdministrator($user);
    }

    /**
     * Menentukan apakah pengguna boleh menghapus rekomendasi.
     */
    public function delete(User314 $user, Recommendation365 $rekomendasi): bool
    {
        return $this->isAdministrator($user);
    }

    /**
     * Memeriksa hak akses administrator berdasarkan nama role.
     */
    private function isAdministrator(User314 $user): bool
    {
        // Pengguna yang tidak aktif tidak diizinkan.
        if (! $user->is_active) {
            return false;
        }

        // Periksa role menggunakan Spatie Permission.
        if (
            method_exists($user, 'hasRole')
            && $user->hasRole(['administrator', 'admin'])
        ) {
            return true;
        }

        // Periksa relasi role pada pengguna.
        $roleName = strtolower($user->role?->name ?? '');

        return in_array($roleName, ['administrator', 'admin'], true);
    }
}
