<?php

namespace App\Models;

use App\Models\Concerns\FormatGamifikasi015;
use App\Models\Concerns\TampilanLencana015;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// PBI-13 Manajemen Lencana (KF-14).
class Badge015 extends Model
{
    use HasFactory, TampilanLencana015;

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

    public function memberiBingkai(): bool
    {
        return array_key_exists((string) $this->frame_style, self::BINGKAI);
    }

    // Lencana bermusim yang musimnya sudah lewat. Halaman admin tidak lagi punya tab Selesai:
    // lencana seperti ini tetap di tab Tayang atau Draf dengan pelat "Musim selesai".
    public function scopeSelesai(Builder $kueri): Builder
    {
        return $kueri->whereNotNull('ends_at')->whereDate('ends_at', '<', self::hariIni()->toDateString());
    }

    public static function hariIni(): CarbonImmutable
    {
        return FormatGamifikasi015::hariIni();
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

    // Kolom tanggal dibaca ulang sebagai tanggal polos, supaya selisih hari tidak tergeser zona.
    protected function tanggal(string $kolom): CarbonImmutable
    {
        return FormatGamifikasi015::tanggalPolos($this->{$kolom});
    }

    // Tahapan lencana: [['ambang' => 300.0, 'logam' => 'perunggu'], ...], angka naik, tahap
    // terakhir = lencana penuh.
    public function tahapan(): array
    {
        $tahapan = $this->parseTahapTersimpan(is_array($this->tiers) ? $this->tiers : []);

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

    private function parseTahapTersimpan(array $tersimpan): array
    {
        $tahapan = [];

        foreach ($tersimpan as $i => $baris) {
            $ambang = (float) ($baris['ambang'] ?? 0);

            if ($ambang <= 0) {
                continue;
            }

            $logam = (string) ($baris['logam'] ?? '');
            $tahapan[] = [
                'ambang' => $ambang,
                'logam' => array_key_exists($logam, self::LOGAM) ? $logam : (self::LOGAM_BAWAAN[$i] ?? 'zamrud'),
            ];
        }

        return $tahapan;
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

    // Angka romawi untuk nama tahap. Tahap paling banyak MAKS_TAHAP (5), jadi tabelnya cukup pendek.
    public const ROMAWI = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V'];
}
