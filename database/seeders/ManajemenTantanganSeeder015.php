<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Challenge015;
use App\Models\User314;
use Illuminate\Database\Seeder;

// PBI-14: tantangan awal supaya ketiga tab /admin/tantangan terisi contoh nyata — berjalan,
// akan datang, dan berakhir — tanpa perlu mengarang tanggal manual tiap kali basis data disegarkan.
class ManajemenTantanganSeeder015 extends Seeder
{
    public function run(): void
    {
        // Tanggalnya relatif terhadap hari ini di Asia/Jakarta, bukan tanggal tetap, supaya
        // tab tidak pernah basi walau basis data diseed berbulan-bulan kemudian.
        $hariIni = Challenge015::hariIni();

        $tantangan = [
            // [judul, uraian, kategori, mulai (hari), akhir (hari), target %, poin, jumlah peserta]
            ['Pekan Transportasi Hijau', 'Tinggalkan kendaraan pribadi minimal lima hari dalam periode ini.',
                'Transportasi', -3, 10, 15, 200, 3],
            ['Dapur Rendah Emisi', 'Ganti menu daging merah dengan menu nabati selama periode berjalan.',
                'Makanan', 5, 19, 12.5, 150, 0],
            ['Puasa Plastik Sebulan', 'Catat setiap hari tanpa kemasan plastik sekali pakai.',
                'Sampah & Limbah', 12, 41, 25, 500, 0],
            ['Hemat Listrik Awal Semester', 'Turunkan pemakaian listrik rumah dibanding bulan sebelumnya.',
                'Listrik & Energi', -40, -11, 10, 300, 2],
            ['Kurangi Sampah Organik', 'Pisahkan sampah organik dan catat beratnya tiap hari.',
                'Sampah & Limbah', -25, -4, 8, 100, 0],
        ];

        // Pengguna contoh milik seeder papan peringkat (Rosi-314) dipakai ulang sebagai peserta,
        // supaya kolom jumlah peserta dan larangan ubah periode bisa dilihat apa adanya.
        $pesertaTersedia = User314::query()
            ->whereIn('email', [
                'rani.paramitha@carbontrace.id',
                'dimas.arya@carbontrace.id',
                'siti.nurhaliza@carbontrace.id',
                'budi.santoso@carbontrace.id',
            ])
            ->orderBy('id')
            ->get();

        foreach ($tantangan as [$judul, $uraian, $namaKategori, $mulai, $akhir, $target, $poin, $jumlahPeserta]) {
            $baris = Challenge015::firstOrCreate(
                ['title' => $judul],
                [
                    'category_id' => $this->kategori($namaKategori),
                    'description' => $uraian,
                    'start_date' => $hariIni->addDays($mulai)->toDateString(),
                    'end_date' => $hariIni->addDays($akhir)->toDateString(),
                    'reduction_target' => $target,
                    'reward_points' => $poin,
                ]
            );

            if ($jumlahPeserta === 0 || $pesertaTersedia->isEmpty()) {
                continue;
            }

            foreach ($pesertaTersedia->take($jumlahPeserta) as $urutan => $peserta) {
                $baris->peserta()->syncWithoutDetaching([
                    $peserta->id => [
                        'status' => $baris->status() === 'berakhir' ? 'selesai' : 'berjalan',
                        // Kemajuan dibuat berbeda-beda supaya urutan pada daftar peserta terlihat.
                        'progress' => round($target * (0.4 + $urutan * 0.25), 4),
                        'joined_at' => $baris->start_date->copy()->addDay(),
                    ],
                ]);
            }
        }
    }

    // Kategori dicari menurut nama dari MasterDataEmisiStubSeeder. Seeder ini berjalan paling
    // akhir, tetapi kategorinya tetap dibuat kalau belum ada supaya seeder bisa dijalankan sendiri.
    private function kategori(string $nama): int
    {
        return Category::firstOrCreate(
            ['name' => $nama],
            ['code' => \Illuminate\Support\Str::slug($nama), 'is_active' => true]
        )->id;
    }
}
