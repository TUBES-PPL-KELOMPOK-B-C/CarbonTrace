<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// PBI-13 Manajemen Lencana (KF-14).
class Badge015 extends Model
{
    use HasFactory;

    // Nama model berakhiran NIM, jadi tabelnya harus disebut sendiri.
    protected $table = 'badges';

    // Keempat jenis syarat yang dikenali mesin pemeriksa, beserta satuan yang dibaca pengguna.
    public const JENIS = [
        'poin' => 'poin',
        'runtutan' => 'hari berturut-turut',
        'aktivitas' => 'aktivitas tercatat',
        'emisi' => 'kg CO2e tercatat',
        // Terhubung ke PBI-15: tantangan yang periodenya selesai dengan target tercapai.
        'tantangan' => 'tantangan selesai',
    ];

    // Satuan pendek untuk kalimat ajakan tahap: "Tinggal 6 aktivitas lagi", "Tinggal 2 hari lagi".
    public const SATUAN_SINGKAT = [
        'poin' => 'poin',
        'runtutan' => 'hari',
        'aktivitas' => 'aktivitas',
        'emisi' => 'kg CO2e',
        'tantangan' => 'tantangan',
    ];

    // Status musim dihitung dari tanggal terhadap tengah malam Asia/Jakarta, tidak disimpan.
    public const MUSIM = [
        'permanen' => 'Permanen',
        'akan-datang' => 'Akan datang',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
    ];

    public const ZONA = 'Asia/Jakarta';

    // Medali rakitan: admin memilih bentuk dan warna logam, ikonnya dari kolom icon. Warna logam
    // adalah gaya per lencana, bukan tingkat kemajuan: satu lencana tidak naik dari perunggu ke emas.
    public const BENTUK = [
        'bulat' => 'Bulat',
        'perisai' => 'Perisai',
        'heksagon' => 'Heksagon',
        'bintang' => 'Bintang',
    ];

    public const LOGAM = [
        'perunggu' => 'Perunggu',
        'perak' => 'Perak',
        'emas' => 'Emas',
        'zamrud' => 'Zamrud',
        'obsidian' => 'Obsidian',
    ];

    protected $fillable = [
        'name',
        'description',
        'icon',
        'shape',
        'metal',
        'gives_frame',
        'type',
        'required_value',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'required_value' => 'decimal:4',
            'is_active' => 'boolean',
            'gives_frame' => 'boolean',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function pengguna(): BelongsToMany
    {
        return $this->belongsToMany(User314::class, 'badge_user', 'badge_id', 'user_id')
            ->withPivot('earned_at')
            ->withTimestamps();
    }

    // Lencana yang saat ini bisa diraih: dinyalakan admin DAN (permanen ATAU musimnya sedang
    // berjalan). periksa(), catatTahap(), dan sapuan lencana:periksa memakai scope ini, jadi lencana
    // musim yang belum mulai atau sudah selesai tidak pernah memberi lencana maupun tahap.
    public function scopeAktif(Builder $kueri): Builder
    {
        $hariIni = self::hariIni()->toDateString();

        return $kueri->where('is_active', true)
            ->where(fn (Builder $musim) => $musim
                ->whereNull('starts_at')
                ->orWhere(fn (Builder $berjalan) => $berjalan
                    ->whereDate('starts_at', '<=', $hariIni)
                    ->whereDate('ends_at', '>=', $hariIni)));
    }

    // Kelas CSS medali rakitan: "ct-medali--perisai ct-medali--emas". Nilai yang tidak dikenali
    // jatuh ke bawaan, supaya data lama atau salah ketik tetap tergambar.
    public function kelasMedali(): string
    {
        $bentuk = array_key_exists((string) $this->shape, self::BENTUK) ? $this->shape : 'bulat';
        $logam = array_key_exists((string) $this->metal, self::LOGAM) ? $this->metal : 'zamrud';

        return "ct-medali--{$bentuk} ct-medali--{$logam}";
    }

    // Lencana yang musimnya sudah lewat. Dipakai tab "Selesai" di halaman admin.
    public function scopeSelesai(Builder $kueri): Builder
    {
        return $kueri->whereNotNull('ends_at')->whereDate('ends_at', '<', self::hariIni()->toDateString());
    }

    public static function hariIni(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(self::ZONA)->toDateString());
    }

    public function bermusim(): bool
    {
        return $this->starts_at !== null && $this->ends_at !== null;
    }

    public function statusMusim(): string
    {
        if (! $this->bermusim()) {
            return 'permanen';
        }

        $hariIni = self::hariIni();

        return match (true) {
            $hariIni->lt($this->tanggal('starts_at')) => 'akan-datang',
            $hariIni->gt($this->tanggal('ends_at')) => 'selesai',
            default => 'berjalan',
        };
    }

    public function statusMusimTerbaca(): string
    {
        return self::MUSIM[$this->statusMusim()];
    }

    // Warna pelat sama artinya dengan pelat tantangan: hijau = berjalan, kuning = belum mulai,
    // kelabu = permanen atau sudah lewat.
    public function varianPelatMusim(): string
    {
        return match ($this->statusMusim()) {
            'berjalan' => 'aman',
            'akan-datang' => 'hampir',
            default => 'netral',
        };
    }

    // "1 Des–31 Des 2026", "28 Des 2026–3 Jan 2027", atau "Permanen".
    public function musimTerbaca(): string
    {
        if (! $this->bermusim()) {
            return 'Permanen';
        }

        $mulai = $this->tanggal('starts_at');
        $selesai = $this->tanggal('ends_at');
        $formatMulai = $mulai->year === $selesai->year ? 'j M' : 'j M Y';

        return $mulai->locale('id')->translatedFormat($formatMulai).'–'
            .$selesai->locale('id')->translatedFormat('j M Y');
    }

    // "Berakhir 31 Des, 12 hari lagi" pada kartu galeri lencana musim yang sedang berjalan.
    public function sisaMusimTerbaca(): ?string
    {
        if ($this->statusMusim() !== 'berjalan') {
            return null;
        }

        $selesai = $this->tanggal('ends_at');
        $sisa = (int) self::hariIni()->diffInDays($selesai);
        $tanggal = $selesai->locale('id')->translatedFormat('j M');

        return match ($sisa) {
            0 => "Berakhir hari ini, {$tanggal}",
            1 => "Berakhir besok, {$tanggal}",
            default => "Berakhir {$tanggal}, {$sisa} hari lagi",
        };
    }

    // Kolom tanggal dibaca ulang sebagai tanggal polos, supaya selisih hari tidak tergeser zona.
    private function tanggal(string $kolom): CarbonImmutable
    {
        return CarbonImmutable::parse($this->{$kolom}->toDateString());
    }

    // "1000 poin", "7 hari berturut-turut". Desimal bulat ditulis tanpa angka nol di belakang koma.
    public function syaratTerbaca(): string
    {
        return $this->angkaTerbaca($this->required_value).' '.(self::JENIS[$this->type] ?? $this->type);
    }

    // "840 dari 1000 poin" pada batang kemajuan lencana yang masih terkunci.
    public function kemajuanTerbaca(float $capaian): string
    {
        return $this->angkaTerbaca($capaian).' dari '.$this->syaratTerbaca();
    }

    // Ambang tiap tahap: ceil(syarat x n / 4) untuk n = 1..3, ditutup syarat itu sendiri. Angka
    // kembar dibuang, jadi syarat kecil punya lebih sedikit tahap:
    // 25 -> [7, 13, 19, 25], 7 -> [2, 4, 6, 7], 2 -> [1, 2], 1 -> [1].
    // Rumus yang sama dipakai pratinjau JavaScript di formulir admin.
    public function ambangTahap(): array
    {
        $syarat = (float) $this->required_value;

        if ($syarat <= 0) {
            return [];
        }

        $ambang = [];

        for ($n = 1; $n < BadgeMilestone015::JUMLAH_TAHAP; $n++) {
            // Pengurang kecil menahan galat pecahan, supaya 12 x 2 / 4 tetap 6, bukan 7.
            $nilai = (float) ceil($syarat * $n / BadgeMilestone015::JUMLAH_TAHAP - 1e-9);

            if ($nilai > 0 && $nilai < $syarat && ! in_array($nilai, $ambang, true)) {
                $ambang[] = $nilai;
            }
        }

        $ambang[] = $syarat;

        return $ambang;
    }

    // "7, 13, 19, lalu 25 aktivitas" untuk kartu admin dan pratinjau formulir.
    public function tahapTerbaca(): string
    {
        $angka = array_map(fn (float $nilai) => $this->angkaTerbaca($nilai), $this->ambangTahap());
        $akhir = array_pop($angka);
        $satuan = self::SATUAN_SINGKAT[$this->type] ?? $this->type;

        return ($angka ? implode(', ', $angka).', lalu ' : '').$akhir.' '.$satuan;
    }

    // "13 aktivitas", "2,5 kg CO2e": angka tahap beserta satuan pendeknya.
    public function angkaDenganSatuan(float $angka): string
    {
        return $this->angkaTerbaca($angka).' '.(self::SATUAN_SINGKAT[$this->type] ?? $this->type);
    }

    // Kalimat ajakan di bawah batang tahap. Tahap terakhir adalah lencana itu sendiri, jadi
    // kalimatnya menyebut lencananya, bukan nomor tahap.
    public function ajakanTahap(float $sisa, int $tahapBerikut, int $jumlahTahap): string
    {
        $jarak = 'Tinggal '.$this->angkaDenganSatuan(max(0.0, $sisa)).' lagi';

        return $tahapBerikut >= $jumlahTahap
            ? $jarak.' untuk meraih lencana ini'
            : $jarak.' ke tahap '.$tahapBerikut;
    }

    private function angkaTerbaca(float|string $angka): string
    {
        $angka = (float) $angka;

        return $angka == (int) $angka
            ? number_format($angka, 0, ',', '.')
            : rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');
    }
}
