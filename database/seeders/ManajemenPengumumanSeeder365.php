<?php

namespace Database\Seeders;

use App\Models\Announcement365;
use App\Models\User314;
use Illuminate\Database\Seeder;

class ManajemenPengumumanSeeder365 extends Seeder
{
    public function run(): void
    {
        $admin = User314::query()
            ->where('is_active', true)
            ->get()
            ->first(fn (User314 $user) => $user->hasRole('administrator'));

        if ($admin && ! Announcement365::query()->exists()) {
            Announcement365::create([
                'user_id' => $admin->id,
                'title' => 'Selamat datang di CarbonTrace',
                'content' => 'Catat aktivitasmu secara rutin dan pantau jejak karbon untuk membangun kebiasaan yang lebih berkelanjutan.',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
            ]);
        }
    }
}
