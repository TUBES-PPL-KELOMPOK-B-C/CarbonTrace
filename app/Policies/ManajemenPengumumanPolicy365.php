<?php

namespace App\Policies;

use App\Models\Announcement365;
use App\Models\User314;

class ManajemenPengumumanPolicy365
{
    public function viewAny(User314 $user): bool { return $this->admin($user); }
    public function create(User314 $user): bool { return $this->admin($user); }
    public function update(User314 $user, Announcement365 $announcement): bool { return $this->admin($user); }
    public function delete(User314 $user, Announcement365 $announcement): bool { return $this->admin($user); }

    private function admin(User314 $user): bool
    {
        return (bool) $user->is_active && method_exists($user, 'hasRole')
            ? $user->hasRole(['administrator', 'admin'])
            : (bool) $user->is_active && in_array(strtolower($user->role?->name ?? ''), ['administrator', 'admin'], true);
    }
}
