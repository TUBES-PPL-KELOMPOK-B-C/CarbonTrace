<?php

namespace Database\Seeders;

use App\Models\Badge015;
use App\Models\Category;
use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use App\Models\User314;
use App\Services\BingkaiAvatar015;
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
        $this->contohBingkai($peserta->first(), 'Pencatat Teladan');
        $this->contohBingkai($peserta->get(1), 'Festival Matahari Ra', true);
    }

    // Contoh bingkai terpasang: rani memakai Cincin dari Pencatat Teladan (bingkai biasa), dimas
    // memakai Mesir dari Festival Matahari Ra (bingkai musiman), supaya keduanya terlihat di galeri
    // dan papan peringkat. Tidak menimpa pilihan yang sudah ada. $berikan: lencana musiman demo
    // diberikan langsung, karena syarat 60 aktivitasnya sengaja tidak terpenuhi data contoh.
    private function contohBingkai(?User314 $orang, string $namaLencana, bool $berikan = false): void
    {
        $lencana = Badge015::where('name', $namaLencana)->first();

        if (! $orang || ! $lencana || DB::table('badge_user')->where('user_id', $orang->id)->where('frame_active', true)->exists()) {
            return;
        }

        if ($berikan) {
            DB::table('badge_user')->insertOrIgnore([
                'user_id' => $orang->id, 'badge_id' => $lencana->id, 'earned_at' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        app(BingkaiAvatar015::class)->pakai($orang, $lencana);
    }

    private function tantangan(PenghitungKemajuanTantangan015 $penghitung, $peserta, ?User314 $admin): void
    {
        $hariIni = Challenge015::hariIni();
        $this->catatanListrik($peserta);

        $daftar = [
            // [judul, kategori, uraian, mulai (hari), akhir (hari), target %, poin, jumlah peserta, akhir cerita]
            ['Pekan Cabut Colokan', 'Listrik', 'Cabut colokan alat yang tidak dipakai sebelum tidur.', -6, 8, 10, 200, 4, null],
            ['Seminggu Tanpa Lift', 'Listrik', 'Pakai tangga untuk naik sampai tiga lantai.', -2, 9, 5, 100, 0, null],
            ['Januari Hemat Energi', 'Listrik', 'Awali tahun dengan pemakaian listrik yang lebih rendah.', 20, 50, 15, 400, 2, null],
            ['Bawa Tumbler ke Kampus', 'Sampah & Limbah', 'Ganti botol sekali pakai dengan tumbler.', 7, 21, 8, 150, 0, null],
            ['Kantin Tanpa Styrofoam', 'Sampah & Limbah', 'Bawa wadah makan sendiri ke kantin.', -10, 12, 12, 250, 3, 'ditutup'],
            ['Tantangan Salah Periode', 'Listrik', 'Dibuat dengan tanggal yang keliru.', 3, 17, 10, 100, 0, 'dihapus'],
            ['Tantangan Ganda', 'Listrik', 'Sama dengan tantangan yang sudah ada.', 5, 19, 20, 300, 0, 'dihapus'],
        ];

        foreach ($daftar as [$judul, $namaKategori, $uraian, $mulai, $akhir, $target, $poin, $jumlah, $akhirCerita]) {
            if (Challenge015::withTrashed()->where('title', $judul)->exists()) {
                continue;
            }

            $baris = Challenge015::create([
                'category_id' => Category::where('name', $namaKategori)->value('id'),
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

    // Catatan listrik harian peserta Pekan Cabut Colokan (target 10%), dengan hasil berbeda-beda
    // supaya kartu Tantangan Saya memperlihatkan: lewat target, pas, belum sampai, dan naik.
    private const CATATAN = 'Contoh catatan listrik (seeder kondisi)';

    private function catatanListrik($peserta): void
    {
        $faktor = DB::table('emission_factors')
            ->where('category_id', Category::where('name', 'Listrik')->value('id'))->orderBy('id')->first();

        if (! $faktor || DB::table('activities')->where('note', self::CATATAN)->exists()) {
            return;
        }

        $mulai = Challenge015::hariIni()->subDays(6);

        foreach ($peserta->values() as $urutan => $orang) {
            $turun = [0.18, 0.10, 0.04, -0.08][$urutan] ?? 0;

            for ($hari = $mulai->subDays(15); ! $hari->greaterThan(Challenge015::hariIni()); $hari = $hari->addDay()) {
                $kwh = $hari->lessThan($mulai) ? 5.0 : 5.0 * (1 - $turun);
                DB::table('activities')->insert([
                    'user_id' => $orang->id,
                    'emission_factor_id' => $faktor->id,
                    'amount' => $kwh,
                    'emission' => round($kwh * (float) $faktor->factor_value, 4),
                    'activity_date' => $hari->toDateString(),
                    'note' => self::CATATAN,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Basis data yang sudah berisi tantangannya: kemajuan peserta dihitung ulang dari catatan baru.
        ChallengeUser015::query()->with(['tantangan', 'pengguna'])
            ->whereHas('tantangan', fn ($kueri) => $kueri->where('title', 'Pekan Cabut Colokan'))->get()
            ->each(fn (ChallengeUser015 $ikut) => app(PenghitungKemajuanTantangan015::class)->perbarui($ikut));
    }

    private function lencana(PemeriksaSyaratLencana015 $pemeriksa, $peserta): void
    {
        $hariIni = Badge015::hariIni();
        $bulanIni = [$hariIni->startOfMonth()->toDateString(), $hariIni->endOfMonth()->toDateString()];
        $bulanLalu = [$hariIni->subMonthNoOverflow()->startOfMonth()->toDateString(), $hariIni->subMonthNoOverflow()->endOfMonth()->toDateString()];
        $bulanDepan = [$hariIni->addMonthNoOverflow()->startOfMonth()->toDateString(), $hariIni->addMonthNoOverflow()->endOfMonth()->toDateString()];

        $daftar = [
            // [nama, uraian, ikon, bentuk, bingkai, jenis, syarat, musim]
            ['Pencatat Teladan', 'Catat 100 aktivitas.', 'buku', 'datar', 'cincin', 'aktivitas', 100, null],
            ['Legenda Tantangan', 'Selesaikan 20 tantangan dengan target tercapai.', 'mahkota', 'walet', 'aurora', 'tantangan', 20, null],
            ['Hijau Bulan Ini', 'Catat 200 aktivitas selama bulan ini.', 'bumi', 'lengkung', 'daun', 'aktivitas', 200, $bulanIni],
            ['Hijau Bulan Lalu', 'Catat 20 aktivitas selama bulan lalu.', 'kalender', 'datar', null, 'aktivitas', 20, $bulanLalu],
            ['Hijau Bulan Depan', 'Catat 20 aktivitas selama bulan depan.', 'api', 'datar', 'orbit', 'aktivitas', 20, $bulanDepan],
            ['Edisi Percobaan', 'Lencana uji coba yang sudah ditarik.', 'roket', 'datar', null, 'aktivitas', 40, null],
            // Contoh acara musiman: bingkai Mesir dengan ornamen Dewa Ra, hanya selama bulan ini.
            ['Festival Matahari Ra', 'Catat 60 aktivitas selama festival bulan ini.', 'api', 'runcing', 'mesir', 'aktivitas', 60, $bulanIni],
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
