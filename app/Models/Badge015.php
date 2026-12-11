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

    // Medali rakitan: admin memilih bentuk dan ikon per lencana, lalu warna logam per tahap. Medali
    // di galeri memakai logam tahap tertinggi yang sudah dicapai, jadi lencana besar berganti
    // warna seiring kemajuan (misalnya 300 perunggu, 500 perak, 1000 emas).
    public const BENTUK = [
        'runcing' => 'Runcing',
        'datar' => 'Datar',
        'lengkung' => 'Lengkung',
        'walet' => 'Ekor walet',
        'zigzag' => 'Zigzag',
    ];

    // Medali berupa pita kain bordir; bentuk = potongan ujung bawah pitanya. Bawaan per jenis
    // syarat supaya ujungnya punya arti. Admin tetap boleh memilih ujung lain di formulir.
    public const BENTUK_JENIS = [
        'poin' => 'runcing',
        'aktivitas' => 'datar',
        'emisi' => 'lengkung',
        'tantangan' => 'walet',
        'runtutan' => 'zigzag',
    ];

    public static function bentukUntukJenis(?string $jenis): string
    {
        return self::BENTUK_JENIS[$jenis] ?? 'runcing';
    }

    public const LOGAM = [
        'perunggu' => 'Perunggu',
        'perak' => 'Perak',
        'emas' => 'Emas',
        'zamrud' => 'Zamrud',
        'obsidian' => 'Obsidian',
    ];

    // Urutan logam bawaan untuk tahap ke-1 sampai ke-5. Admin boleh menggantinya per tahap.
    public const LOGAM_BAWAAN = ['perunggu', 'perak', 'emas', 'zamrud', 'obsidian'];

    // Paling banyak lima tahap, satu per warna logam.
    public const MAKS_TAHAP = 5;

    // Template bingkai profil yang diberikan saat lencana diraih penuh. null berarti lencana tidak
    // memberi bingkai. Bergaya bingkai avatar game, berwarna logam tahap terakhir. Kunci lama
    // (cincin, gerigi, orbit, aurora) dipertahankan supaya data yang tersimpan tetap sah; yang
    // berubah hanya rupa dan labelnya.
    public const BINGKAI = [
        'cincin' => 'Mahkota',
        'daun' => 'Daun',
        'gerigi' => 'Duri',
        'orbit' => 'Kompas',
        'aurora' => 'Sayap',
        'mesir' => 'Mesir',
    ];

    // Template acara musiman: punya palet dan ornamen sendiri (misalnya Dewa Ra di kanan foto),
    // jadi hanya untuk lencana bermusim supaya tetap terasa langka.
    public const BINGKAI_MUSIMAN = ['mesir'];

    public static function bingkaiMusiman(?string $kunci): bool
    {
        return in_array($kunci, self::BINGKAI_MUSIMAN, true);
    }

    protected $fillable = [
        'name',
        'description',
        'icon',
        'shape',
        'metal',
        'frame_style',
        'type',
        'required_value',
        'tiers',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'required_value' => 'decimal:4',
            'is_active' => 'boolean',
            'tiers' => 'array',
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

    // Kelas CSS medali rakitan: "ct-medali--walet ct-medali--emas". Tanpa $tahap, logamnya dari
    // tahap terakhir (rupa lencana penuh). Dengan $tahap (1-based), logam tahap itu; 0 berarti
    // belum ada tahap, jadi logam tahap pertama. Nilai yang tidak dikenali jatuh ke bawaan.
    public function kelasMedali(?int $tahap = null): string
    {
        $bentuk = array_key_exists((string) $this->shape, self::BENTUK) ? $this->shape : self::bentukUntukJenis($this->type);

        return "ct-medali--{$bentuk} ct-medali--".$this->logamTahap($tahap);
    }

    // Logam untuk satu tahap (1-based). null = tahap terakhir, 0 = tahap pertama.
    public function logamTahap(?int $tahap = null): string
    {
        $tahapan = $this->tahapan();

        if ($tahapan === []) {
            return array_key_exists((string) $this->metal, self::LOGAM) ? $this->metal : 'zamrud';
        }

        $indeks = $tahap === null ? count($tahapan) - 1 : max(0, min($tahap, count($tahapan)) - 1);

        return $tahapan[$indeks]['logam'];
    }

    public function memberiBingkai(): bool
    {
        return array_key_exists((string) $this->frame_style, self::BINGKAI);
    }

    // "Bingkai Daun" untuk pelat tabel admin dan galeri.
    public function bingkaiTerbaca(): ?string
    {
        return $this->memberiBingkai() ? 'Bingkai '.self::BINGKAI[$this->frame_style] : null;
    }

    // Lencana bermusim yang musimnya sudah lewat. Halaman admin tidak lagi punya tab Selesai:
    // lencana seperti ini tetap di tab Tayang atau Draf dengan pelat "Musim selesai".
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

    // Tahapan lencana: [['ambang' => 300.0, 'logam' => 'perunggu'], ...], angka naik, tahap
    // terakhir = lencana penuh. Diambil dari kolom tiers yang diisi admin. Lencana tanpa tiers
    // (dibuat lewat jalur lama yang hanya mengirim required_value) dibagi otomatis.
    public function tahapan(): array
    {
        $tersimpan = is_array($this->tiers) ? $this->tiers : [];
        $tahapan = [];

        foreach ($tersimpan as $i => $baris) {
            $ambang = (float) ($baris['ambang'] ?? 0);
            $logam = (string) ($baris['logam'] ?? '');

            if ($ambang > 0) {
                $tahapan[] = [
                    'ambang' => $ambang,
                    'logam' => array_key_exists($logam, self::LOGAM) ? $logam : (self::LOGAM_BAWAAN[$i] ?? 'zamrud'),
                ];
            }
        }

        if ($tahapan !== []) {
            return $tahapan;
        }

        // Tanpa tiers, logam utama lencana (kolom metal) menjadi warna lencana penuh.
        $otomatis = self::tahapOtomatis((float) $this->required_value);

        if ($otomatis !== [] && array_key_exists((string) $this->metal, self::LOGAM)) {
            $otomatis[array_key_last($otomatis)]['logam'] = $this->metal;
        }

        return $otomatis;
    }

    // Pembagian otomatis: ceil(syarat x n / jumlah) untuk n = 1..jumlah-1, ditutup syarat itu
    // sendiri. Angka kembar dibuang, jadi syarat kecil punya lebih sedikit tahap:
    // 25 -> [7, 13, 19, 25], 7 -> [2, 4, 6, 7], 2 -> [1, 2], 1 -> [1].
    // Logamnya urutan bawaan. Tombol "Bagi otomatis" di formulir admin memakai rumus yang sama.
    public static function tahapOtomatis(float $syarat, int $jumlah = BadgeMilestone015::JUMLAH_TAHAP): array
    {
        if ($syarat <= 0) {
            return [];
        }

        $jumlah = max(1, min(self::MAKS_TAHAP, $jumlah));
        $ambang = [];

        for ($n = 1; $n < $jumlah; $n++) {
            // Pengurang kecil menahan galat pecahan, supaya 12 x 2 / 4 tetap 6, bukan 7.
            $nilai = (float) ceil($syarat * $n / $jumlah - 1e-9);

            if ($nilai > 0 && $nilai < $syarat && ! in_array($nilai, $ambang, true)) {
                $ambang[] = $nilai;
            }
        }

        $ambang[] = $syarat;

        return array_map(fn (float $nilai, int $i) => [
            'ambang' => $nilai,
            'logam' => self::LOGAM_BAWAAN[$i],
        ], $ambang, array_keys($ambang));
    }

    // Ambang tiap tahap saja: [300.0, 500.0, 1000.0].
    public function ambangTahap(): array
    {
        return array_column($this->tahapan(), 'ambang');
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

    // Angka romawi untuk nama tahap. Tahap paling banyak MAKS_TAHAP (5), jadi tabelnya cukup pendek.
    public const ROMAWI = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V'];

    // Nama tahap seperti gelar: "Pencatat Rajin I" sampai "Pencatat Rajin V". Tahap di luar
    // tabel (data lama) jatuh ke angka biasa supaya tetap terbaca. Lencana satu tahap tidak
    // diberi angka, karena "Pencatat Rajin I" tanpa II terasa janggal.
    public function namaTahap(int $tahap): string
    {
        if (count($this->ambangTahap()) <= 1) {
            return $this->name;
        }

        return $this->name.' '.(self::ROMAWI[$tahap] ?? (string) $tahap);
    }

    // Kalimat ajakan di bawah batang tahap: "Tinggal 6 aktivitas lagi ke Pencatat Rajin III".
    // Tahap terakhir adalah lencana itu sendiri, jadi kalimatnya "untuk meraih".
    public function ajakanTahap(float $sisa, int $tahapBerikut, int $jumlahTahap): string
    {
        $jarak = 'Tinggal '.$this->angkaDenganSatuan(max(0.0, $sisa)).' lagi';

        return $tahapBerikut >= $jumlahTahap
            ? $jarak.' untuk meraih '.$this->namaTahap($tahapBerikut)
            : $jarak.' ke '.$this->namaTahap($tahapBerikut);
    }

    // "1.000", "2,5": angka tanpa satuan, desimal bulat tanpa nol di belakang koma.
    public function angkaTerbaca(float|string $angka): string
    {
        $angka = (float) $angka;

        return $angka == (int) $angka
            ? number_format($angka, 0, ',', '.')
            : rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');
    }
}
