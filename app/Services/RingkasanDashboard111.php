<?php

namespace App\Services;

use App\Models\User;
use App\Services\RingkasanTarget022;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

// KF-21 Dashboard: seluruh angka dashboard dihitung di sini, bukan di Blade.
// Hanya MEMBACA tabel milik modul lain (activities, targets, point_logs, emission_factors,
// categories, announcements). Tabel yang belum ada dianggap kosong, sehingga pengguna hari
// pertama tetap melihat halaman utuh dengan angka nol. Satu bagian yang gagal hanya membuat
// bagian itu bernilai null (ditampilkan "Gagal memuat"), bagian lain tetap tampil.
class RingkasanDashboard111
{
    // "Hari ini" mengikuti tanggal di Indonesia, karena tanggal aktivitas diisi pengguna sesuai
    // tanggal setempat. Zona waktu aplikasi (config/app.php) masih UTC, sehingga pukul 00.00-07.00
    // WIB tanpa ini akan terbaca sebagai hari kemarin.
    private const ZONA_WAKTU = 'Asia/Jakarta';

    /** @var array<string, true> */
    private array $tabel = [];

    public function untuk(User $pengguna, ?Carbon $hariIni = null): array
    {
        $hariIni ??= Carbon::now(self::ZONA_WAKTU)->startOfDay();
        // Satu kueri untuk mengetahui tabel mana yang sudah ada, bukan satu kueri per tabel.
        // Hanya tabel di database aplikasi ini; tanpa nama skema, MySQL ikut mendaftar tabel dari
        // database lain di server yang sama (mis. proyek lain di Laragon).
        $this->tabel = array_fill_keys(Schema::getTableListing(Schema::getCurrentSchemaListing(), schemaQualified: false), true);

        $emisi = $this->bagian(fn () => $this->emisi($pengguna, $hariIni));

        return [
            'emisi' => $emisi,
            'target' => $this->bagian(fn () => $this->target($pengguna)),
            'poin' => $this->bagian(fn () => $this->poin($pengguna)),
            'terbaru' => $this->bagian(fn () => $this->aktivitasTerbaru($pengguna)),
            'pengumuman' => $this->bagian(fn () => $this->pengumuman($hariIni)),
            'adaCatatan' => ($emisi['jumlahCatatan'] ?? 0) > 0,
        ];
    }

    // Emisi hari ini dan bulan ini dalam satu kueri.
    private function emisi(User $pengguna, Carbon $hariIni): array
    {
        if (! $this->ada('activities')) {
            return ['hariIni' => 0.0, 'bulanIni' => 0.0, 'jumlahCatatan' => 0, 'garisDasar' => null, 'soalKuis' => 0];
        }

        $adaKuis = $this->ada('onboarding_results') && $this->ada('quiz_questions');
        $baris = $this->muatRingkasanEmisi((int) $pengguna->id, $adaKuis, $this->batasTanggalEmisi($hariIni));

        return $this->susunRingkasanEmisi((array) $baris, $adaKuis);
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function batasTanggalEmisi(Carbon $hariIni): array
    {
        return [
            $hariIni->toDateString(),
            $hariIni->copy()->startOfMonth()->toDateString(),
            $hariIni->copy()->endOfMonth()->toDateString(),
        ];
    }

    /** @param array{0: string, 1: string, 2: string} $batas */
    private function muatRingkasanEmisi(int $penggunaId, bool $adaKuis, array $batas): ?object
    {
        $kueri = DB::table('activities')->where('user_id', $penggunaId);

        // KF-25: garis dasar kuis awal ikut dihitung di kueri yang sama lewat subkueri.
        if ($adaKuis) {
            $kueri->selectRaw('(SELECT SUM(o.score) FROM onboarding_results o JOIN quiz_questions q ON q.id = o.quiz_question_id AND q.is_active = ? WHERE o.user_id = ?) as garis_dasar', [true, $penggunaId])
                ->selectRaw('(SELECT COUNT(*) FROM quiz_questions WHERE is_active = ?) as soal_kuis', [true]);
        }

        return $kueri
            ->selectRaw('COUNT(*) as jumlah')
            ->selectRaw('COALESCE(SUM(CASE WHEN activity_date = ? THEN emission ELSE 0 END), 0) as hari_ini', [$batas[0]])
            ->selectRaw('COALESCE(SUM(CASE WHEN activity_date BETWEEN ? AND ? THEN emission ELSE 0 END), 0) as bulan_ini', [$batas[1], $batas[2]])
            ->first();
    }

    private function susunRingkasanEmisi(array $data, bool $adaKuis): array
    {
        $garisDasar = $data['garis_dasar'] ?? null;

        return [
            'hariIni' => (float) ($data['hari_ini'] ?? 0),
            'bulanIni' => (float) ($data['bulan_ini'] ?? 0),
            'jumlahCatatan' => (int) ($data['jumlah'] ?? 0),
            'garisDasar' => $adaKuis && $garisDasar !== null ? round((float) $garisDasar, 2) : null,
            'soalKuis' => $adaKuis ? (int) ($data['soal_kuis'] ?? 0) : 0,
        ];
    }

    // Sisa kuota target yang sedang berjalan. Tanpa target berjalan: null, supaya kartunya
    // menampilkan tombol "Tetapkan Target", bukan angka nol yang membingungkan.
    private function target(User $pengguna): ?array
    {
        if (! $this->ada('targets')) {
            return null;
        }

        // Rumusnya milik PBI-10 (RingkasanTarget022), supaya angka di dashboard selalu sama dengan
        // angka di halaman target.
        $ringkasan = app(RingkasanTarget022::class)->denganTabelAktivitas($this->ada('activities'));
        $target = $ringkasan->berjalan($pengguna);

        // mulai/selesai: dipakai tombol "Periode Target" pada grafik donat (KF-23) tanpa kueri tambahan
        return $target ? $ringkasan->ringkas($target) + [
            'mulai' => substr((string) $target->period_start, 0, 10),
            'selesai' => substr((string) $target->period_end, 0, 10),
        ] : null;
    }

    // EcoPoint: kolom users.points bila sudah ada (modul Gamifikasi yang mengisinya),
    // kalau belum, jumlah dari point_logs, kalau belum juga, nol.
    private function poin(User $pengguna): int
    {
        $poinUser = (int) $pengguna->getAttribute('points');
        if ($poinUser > 0) {
            return $poinUser;
        }

        return $this->ada('point_logs')
            ? (int) DB::table('point_logs')->where('user_id', $pengguna->id)->sum('points')
            : 0;
    }

    private function aktivitasTerbaru(User $pengguna): Collection
    {
        if (! $this->ada('activities')) {
            return collect();
        }

        $kueri = DB::table('activities as a')
            ->where('a.user_id', $pengguna->id)
            ->orderByDesc('a.activity_date')
            ->orderByDesc('a.id')
            ->limit(5)
            ->select('a.id', 'a.amount', 'a.emission', 'a.activity_date', 'a.note');

        // Nama aktivitas dan kategorinya diambil sekalian lewat join, bukan satu kueri per baris.
        if ($this->ada('emission_factors')) {
            $kueri->leftJoin('emission_factors as f', 'f.id', '=', 'a.emission_factor_id')
                ->addSelect('f.name as nama', 'f.unit as satuan');

            if ($this->ada('categories')) {
                $kueri->leftJoin('categories as k', 'k.id', '=', 'f.category_id')->addSelect('k.name as kategori');
            }
        }

        return $kueri->get();
    }

    private function pengumuman(Carbon $hariIni): ?object
    {
        if (! $this->ada('announcements')) {
            return null;
        }

        $tanggal = $hariIni->toDateString();

        return DB::table('announcements')
            ->where('start_date', '<=', $tanggal)
            ->where('end_date', '>=', $tanggal)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first(['title', 'content']);
    }

    private function ada(string $tabel): bool
    {
        return isset($this->tabel[$tabel]);
    }

    // Galat satu bagian dicatat di log dan hanya membuat bagian itu null.
    private function bagian(callable $hitung): mixed
    {
        try {
            return $hitung();
        } catch (Throwable $e) {
            Log::warning('Dashboard: satu bagian gagal dimuat', ['galat' => $e->getMessage()]);

            return ['gagal' => true];
        }
    }
}
