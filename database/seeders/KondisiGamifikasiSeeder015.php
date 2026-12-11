<?php

namespace Database\Seeders;

use App\Models\Badge015;
use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Models\User314;
use App\Services\PemeriksaSyaratLencana015;
use App\Services\PenghitungKemajuanTantangan015;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// PBI-13 dan PBI-14: data contoh yang memperlihatkan setiap kondisi kolom Aksi di Kelola Tantangan
// dan Kelola Lencana, untuk demo dan tangkapan layar.
//
// Sengaja tidak dipanggil DatabaseSeeder. Jalankan sendiri setelah migrate --seed:
//     php artisan db:seed --class=KondisiGamifikasiSeeder015
// Aman diulang: baris yang judul atau namanya sudah ada (termasuk yang dihapus) dilewati.
class KondisiGamifikasiSeeder015 extends Seeder
{
    private const PESERTA = [
        'rani.paramitha@carbontrace.id',
        'dimas.arya@carbontrace.id',
        'siti.nurhaliza@carbontrace.id',
        'budi.santoso@carbontrace.id',
    ];

    public function run(PenghitungKemajuanTantangan015 $penghitung, PemeriksaSyaratLencana015 $pemeriksa): void
    {
        $peserta = User314::query()->whereIn('email', self::PESERTA)->orderBy('id')->get();
        $admin = User314::query()->where('email', 'admin@carbontrace.id')->first();

        $this->tantangan($penghitung, $peserta, $admin);
        $this->lencana($pemeriksa, $peserta);
    }

    private function tantangan(PenghitungKemajuanTantangan015 $penghitung, $peserta, ?User314 $admin): void
    {
        $hariIni = Challenge015::hariIni();
        // Kategori yang dipakai catatan aktivitas contoh, supaya kemajuan peserta bisa dihitung.
        $kategori = DB::table('emission_factors')->orderBy('id')->value('category_id');

        $daftar = [
            // [judul, uraian, mulai (hari), akhir (hari), target %, poin, jumlah peserta, akhir cerita]
            ['Pekan Cabut Colokan', 'Cabut colokan alat yang tidak dipakai sebelum tidur.', -6, 8, 10, 200, 4, null],
            ['Seminggu Tanpa Lift', 'Pakai tangga untuk naik sampai tiga lantai.', -2, 9, 5, 100, 0, null],
            ['Januari Hemat Energi', 'Awali tahun dengan pemakaian listrik yang lebih rendah.', 20, 50, 15, 400, 2, null],
            ['Bawa Tumbler ke Kampus', 'Ganti botol sekali pakai dengan tumbler.', 7, 21, 8, 150, 0, null],
            ['Kantin Tanpa Styrofoam', 'Bawa wadah makan sendiri ke kantin.', -10, 12, 12, 250, 3, 'ditutup'],
            ['Tantangan Salah Periode', 'Dibuat dengan tanggal yang keliru.', 3, 17, 10, 100, 0, 'dihapus'],
            ['Tantangan Ganda', 'Sama dengan tantangan yang sudah ada.', 5, 19, 20, 300, 0, 'dihapus'],
        ];

        foreach ($daftar as [$judul, $uraian, $mulai, $akhir, $target, $poin, $jumlah, $akhirCerita]) {
            if (Challenge015::withTrashed()->where('title', $judul)->exists()) {
                continue;
            }

            $baris = Challenge015::create([
                'category_id' => $kategori,
                'title' => $judul,
                'description' => $uraian,
                'start_date' => $hariIni->addDays($mulai)->toDateString(),
                'end_date' => $hariIni->addDays($akhir)->toDateString(),
                'reduction_target' => $target,
                'reward_points' => $poin,
            ]);

            foreach ($peserta->take($jumlah) as $orang) {
                ChallengeUser015::query()->create([
                    'user_id' => $orang->id,
                    'challenge_id' => $baris->id,
                    'status' => 'berjalan',
                    'progress' => 0,
                    // Yang belum mulai didaftari hari ini, yang sudah berjalan sejak hari pertamanya.
                    'joined_at' => $hariIni->addDays(min($mulai, 0)),
                ]);
            }

            // Kemajuan dihitung service penjadwal, bukan dikarang di sini.
            ChallengeUser015::query()->with(['tantangan', 'pengguna'])->where('challenge_id', $baris->id)->get()
                ->each(fn (ChallengeUser015 $ikut) => $penghitung->perbarui($ikut));

            if ($akhirCerita === 'ditutup') {
                $baris->forceFill(['closed_at' => now()])->save();
            } elseif ($akhirCerita === 'dihapus') {
                $baris->forceFill(['deleted_by' => $admin?->id])->save();
                $baris->delete();
            }
        }
    }

    private function lencana(PemeriksaSyaratLencana015 $pemeriksa, $peserta): void
    {
        $hariIni = Badge015::hariIni();
        $bulanIni = [$hariIni->startOfMonth()->toDateString(), $hariIni->endOfMonth()->toDateString()];
        $bulanLalu = [$hariIni->subMonthNoOverflow()->startOfMonth()->toDateString(), $hariIni->subMonthNoOverflow()->endOfMonth()->toDateString()];
        $bulanDepan = [$hariIni->addMonthNoOverflow()->startOfMonth()->toDateString(), $hariIni->addMonthNoOverflow()->endOfMonth()->toDateString()];

        $daftar = [
            // [nama, uraian, ikon, bentuk, bingkai, jenis, syarat, musim]
            ['Pencatat Teladan', 'Catat 100 aktivitas.', 'buku', 'perisai', 'cincin', 'aktivitas', 100, null],
            ['Legenda Tantangan', 'Selesaikan 20 tantangan dengan target tercapai.', 'mahkota', 'bintang', 'aurora', 'tantangan', 20, null],
            ['Hijau Bulan Ini', 'Catat 200 aktivitas selama bulan ini.', 'bumi', 'heksagon', 'daun', 'aktivitas', 200, $bulanIni],
            ['Hijau Bulan Lalu', 'Catat 20 aktivitas selama bulan lalu.', 'kalender', 'bulat', null, 'aktivitas', 20, $bulanLalu],
            ['Hijau Bulan Depan', 'Catat 20 aktivitas selama bulan depan.', 'api', 'bulat', 'orbit', 'aktivitas', 20, $bulanDepan],
            ['Edisi Percobaan', 'Lencana uji coba yang sudah ditarik.', 'roket', 'bulat', null, 'aktivitas', 40, null],
        ];

        foreach ($daftar as [$nama, $uraian, $ikon, $bentuk, $bingkai, $jenis, $syarat, $musim]) {
            Badge015::firstOrCreate(['name' => $nama], [
                'description' => $uraian,
                'icon' => $ikon,
                'shape' => $bentuk,
                'frame_style' => $bingkai,
                'type' => $jenis,
                'required_value' => $syarat,
                'is_active' => true,
                'starts_at' => $musim[0] ?? null,
                'ends_at' => $musim[1] ?? null,
            ]);
        }

        // Peraih dan tahapnya hasil pemeriksaan sungguhan, sama dengan sapuan harian lencana:periksa.
        $peserta->each(fn (User314 $orang) => DB::transaction(fn () => $pemeriksa->periksa($orang)));

        // Draf yang sudah pernah diraih: tombol Hapus-nya terkunci walau tidak lagi tayang.
        Badge015::where('name', 'Edisi Percobaan')->update(['is_active' => false]);
    }
}
