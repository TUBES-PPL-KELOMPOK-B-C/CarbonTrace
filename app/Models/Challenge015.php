<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// PBI-14 Manajemen Tantangan (KF-15).
class Challenge015 extends Model
{
    // SoftDeletes: tantangan yang dihapus admin hilang dari semua halaman, tetapi barisnya tetap ada
    // untuk tab Dihapus di Kelola Tantangan.
    use HasFactory, SoftDeletes;

    // Nama model berakhiran NIM, jadi tabelnya harus disebut sendiri.
    protected $table = 'challenges';

    // Peralihan status dihitung terhadap tengah malam Asia/Jakarta, bukan UTC. Tanpa ini
    // tantangan yang berakhir hari ini masih terhitung berjalan sampai pukul 07.00 WIB.
    public const ZONA = 'Asia/Jakarta';

    // Status tidak pernah disimpan sebagai kolom; tiga nilai ini hasil hitungan tanggal.
    public const STATUS = [
        'berjalan' => 'Berjalan',
        'akan-datang' => 'Akan Datang',
        'berakhir' => 'Berakhir',
    ];

    public const BULAN = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    protected $fillable = [
        'category_id',
        'title',
        'description',
        'start_date',
        'end_date',
        'reduction_target',
        'reward_points',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reduction_target' => 'decimal:4',
            'reward_points' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    // Tanggal hari ini menurut Jakarta, tetapi dikembalikan sebagai tanggal polos tanpa zona.
    // `start_date` dan `end_date` kolom DATE: isinya tanggal tanpa jam, dan Eloquent membacanya
    // memakai zona aplikasi (UTC). Kalau tanggal polos itu dibandingkan dengan waktu ber-zona,
    // tantangan yang mulai hari ini masih terbaca "akan datang" sampai pukul 07.00 WIB.
    public static function hariIni(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(self::ZONA)->toDateString());
    }

    // Kolom tanggal dibaca ulang sebagai tanggal polos, supaya selisih hari tidak tergeser zona.
    private function tanggal(string $kolom): CarbonImmutable
    {
        return CarbonImmutable::parse($this->{$kolom}->toDateString());
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // Admin yang menghapus tantangan ini, untuk tab Dihapus.
    public function penghapus(): BelongsTo
    {
        return $this->belongsTo(User314::class, 'deleted_by');
    }

    // "12 Des 2026, 09.15" menurut WIB.
    public function dihapusTerbaca(): string
    {
        $waktu = $this->deleted_at->copy()->timezone(self::ZONA);

        return $waktu->day.' '.self::BULAN[$waktu->month].' '.$waktu->year.', '.$waktu->format('H.i');
    }

    // Peserta dicatat PBI-15; di sini hanya dibaca untuk jumlah peserta dan larangan ubah periode.
    public function peserta(): BelongsToMany
    {
        return $this->belongsToMany(User314::class, 'challenge_user', 'challenge_id', 'user_id')
            ->withPivot('status', 'progress', 'joined_at')
            ->withTimestamps();
    }

    // Penyaringan memakai whereDate: kolomnya DATE, tetapi Eloquent menuliskannya lengkap
    // dengan jam 00:00:00, jadi perbandingan teks biasa tidak pernah sama untuk hari yang sama.
    public function scopeBerjalan(Builder $kueri): Builder
    {
        $hariIni = self::hariIni()->toDateString();

        return $kueri->whereNull('closed_at')
            ->whereDate('start_date', '<=', $hariIni)->whereDate('end_date', '>=', $hariIni);
    }

    public function scopeAkanDatang(Builder $kueri): Builder
    {
        return $kueri->whereNull('closed_at')->whereDate('start_date', '>', self::hariIni()->toDateString());
    }

    // Berakhir = periodenya lewat ATAU ditutup admin, kapan pun tanggal mulainya.
    public function scopeBerakhir(Builder $kueri): Builder
    {
        return $kueri->where(fn (Builder $q) => $q
            ->whereNotNull('closed_at')
            ->orWhereDate('end_date', '<', self::hariIni()->toDateString()));
    }

    // Masih bisa diikuti: belum ditutup dan periodenya belum lewat.
    public function scopeTerbuka(Builder $kueri): Builder
    {
        return $kueri->whereNull('closed_at')->whereDate('end_date', '>=', self::hariIni()->toDateString());
    }

    // Ditutup admin lewat tombol Tutup. Bagi alur lain tantangan ini sudah "berakhir", tetapi
    // pesertanya tidak dinilai: kemajuan dibekukan, tidak ada lulus-gagal, tidak ada hadiah.
    public function ditutup(): bool
    {
        return $this->closed_at !== null;
    }

    public function status(): string
    {
        if ($this->ditutup()) {
            return 'berakhir';
        }

        $hariIni = self::hariIni();

        if ($this->tanggal('start_date')->greaterThan($hariIni)) {
            return 'akan-datang';
        }

        return $this->tanggal('end_date')->lessThan($hariIni) ? 'berakhir' : 'berjalan';
    }

    public function statusTerbaca(): string
    {
        return $this->ditutup() ? 'Dibatalkan' : self::STATUS[$this->status()];
    }

    // Pelat status memakai warna yang sama artinya dengan modul lain: hijau = sedang jalan,
    // kuning = belum mulai, kelabu = sudah lewat.
    public function varianPelat(): string
    {
        return match ($this->status()) {
            'berjalan' => 'aman',
            'akan-datang' => 'hampir',
            default => 'netral',
        };
    }

    // Periode dihitung inklusif: 1-14 Des = 14 hari, bukan 13.
    public function totalHari(): int
    {
        return (int) $this->tanggal('start_date')->diffInDays($this->tanggal('end_date')) + 1;
    }

    // Hari ke berapa hari ini di dalam periode, dijepit di 1..totalHari supaya tantangan yang
    // belum mulai atau sudah lewat tidak menghasilkan angka di luar batas garis waktu.
    public function hariKe(): int
    {
        $lewat = (int) $this->tanggal('start_date')->diffInDays(self::hariIni(), false) + 1;

        return max(1, min($lewat, $this->totalHari()));
    }

    // Teks pendamping garis waktu, wajib ada demi pembaca layar (README bagian Aksesibilitas).
    public function garisWaktuTerbaca(): string
    {
        if ($this->ditutup()) {
            return 'Dibatalkan admin';
        }

        return match ($this->status()) {
            'akan-datang' => $this->mulaiTerbaca(),
            'berakhir' => 'Selesai, '.$this->totalHari().' hari',
            default => 'Hari ke-'.$this->hariKe().' dari '.$this->totalHari(),
        };
    }

    // "Mulai besok" atau "Mulai dalam 8 hari". Satu sumber untuk semua halaman, supaya hitung
    // mundur yang sama tidak terbaca berbeda di Cari Tantangan dan Tantangan Saya.
    public function mulaiTerbaca(): string
    {
        $hari = $this->sisaHariMulai();

        return $hari <= 1 ? 'Mulai besok' : 'Mulai dalam '.$hari.' hari';
    }

    // Nama kategori untuk kartu dan tabel. Kategori yang dihapus (PBI-07) membuat category_id
    // kosong, dan kemajuan lalu dihitung dari semua aktivitas. Pengguna diberi tahu akibatnya
    // ("Semua kategori"); admin diberi tahu sebabnya ("Kategori dihapus").
    public function kategoriTerbaca(bool $untukAdmin = false): string
    {
        if ($this->kategori) {
            return $this->kategori->name;
        }

        return $untukAdmin ? 'Kategori dihapus' : 'Semua kategori';
    }

    public function sisaHariMulai(): int
    {
        return (int) self::hariIni()->diffInDays($this->tanggal('start_date'), false);
    }

    public function persenBerjalan(): float
    {
        return match ($this->status()) {
            'akan-datang' => 0.0,
            'berakhir' => 100.0,
            default => round($this->hariKe() / max(1, $this->totalHari()) * 100, 1),
        };
    }

    // "1-14 Des 2026" kalau sebulan sama, "28 Nov - 12 Des 2026" kalau menyeberang bulan.
    public function periodeTerbaca(): string
    {
        $mulai = $this->start_date;
        $akhir = $this->end_date;

        if ($mulai->year === $akhir->year && $mulai->month === $akhir->month) {
            return $mulai->day.'-'.$akhir->day.' '.self::BULAN[$akhir->month].' '.$akhir->year;
        }

        $awal = $mulai->day.' '.self::BULAN[$mulai->month].($mulai->year === $akhir->year ? '' : ' '.$mulai->year);

        return $awal.' - '.$akhir->day.' '.self::BULAN[$akhir->month].' '.$akhir->year;
    }

    public function targetTerbaca(): string
    {
        $angka = (float) $this->reduction_target;

        $teks = $angka == (int) $angka
            ? number_format($angka, 0, ',', '.')
            : rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');

        return $teks.'%';
    }
}
