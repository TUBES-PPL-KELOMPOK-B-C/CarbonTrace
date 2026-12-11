<?php

namespace Tests\Feature;

use App\Models\Badge015;
use App\Models\Challenge015;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KondisiGamifikasiSeeder015;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Data demo kolom Aksi (PBI-13 dan PBI-14) - Modul Gamifikasi (Man-015).
class KondisiGamifikasiSeederTest015 extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_memuat_setiap_kondisi_dan_aman_diulang(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(KondisiGamifikasiSeeder015::class);

        $jejak = fn (string $judul) => Challenge015::where('title', $judul)->withCount('peserta')->firstOrFail();

        $this->assertSame(['berjalan', 4], [$jejak('Pekan Cabut Colokan')->status(), $jejak('Pekan Cabut Colokan')->peserta_count]);
        $this->assertSame(['berjalan', 0], [$jejak('Seminggu Tanpa Lift')->status(), $jejak('Seminggu Tanpa Lift')->peserta_count]);
        $this->assertSame(['akan-datang', 2], [$jejak('Januari Hemat Energi')->status(), $jejak('Januari Hemat Energi')->peserta_count]);
        $this->assertSame(['akan-datang', 0], [$jejak('Bawa Tumbler ke Kampus')->status(), $jejak('Bawa Tumbler ke Kampus')->peserta_count]);
        $this->assertTrue($jejak('Kantin Tanpa Styrofoam')->ditutup());
        $this->assertSame(2, Challenge015::onlyTrashed()->whereNotNull('deleted_by')->count());

        $peraih = fn (string $nama) => DB::table('badge_user')->where('badge_id', Badge015::where('name', $nama)->value('id'))->count();
        $this->assertGreaterThan(0, $peraih('Pencatat Teladan'));
        $this->assertGreaterThan(0, $peraih('Edisi Percobaan'));
        $this->assertSame(0, $peraih('Legenda Tantangan'));
        $this->assertFalse((bool) Badge015::where('name', 'Edisi Percobaan')->value('is_active'));

        // Dua contoh bingkai terpasang: Cincin biasa (Pencatat Teladan) dan Mesir musiman (Festival Matahari Ra).
        $this->assertEqualsCanonicalizing(
            Badge015::whereIn('name', ['Pencatat Teladan', 'Festival Matahari Ra'])->pluck('id')->all(),
            DB::table('badge_user')->where('frame_active', true)->pluck('badge_id')->all());
        $this->assertSame('mesir', Badge015::where('name', 'Festival Matahari Ra')->value('frame_style'));

        // Kategorinya sesuai isinya, dan peserta memperlihatkan hasil yang berbeda-beda.
        $this->assertSame('Listrik', $jejak('Pekan Cabut Colokan')->kategori->name);
        $this->assertSame('Sampah & Limbah', $jejak('Bawa Tumbler ke Kampus')->kategori->name);
        $this->assertSame([18.0, 10.0, 4.0, 0.0], DB::table('challenge_user')->where('challenge_id', $jejak('Pekan Cabut Colokan')->id)
            ->orderBy('user_id')->pluck('progress')->map(fn ($nilai) => round((float) $nilai, 1))->all());

        $hitung = fn () => array_map(fn ($tabel) => DB::table($tabel)->count(), ['challenges', 'challenge_user', 'badges', 'badge_user', 'badge_milestones', 'point_logs', 'activities']);
        $sebelum = $hitung();
        $this->seed(KondisiGamifikasiSeeder015::class);
        $this->assertSame($sebelum, $hitung());
    }
}
