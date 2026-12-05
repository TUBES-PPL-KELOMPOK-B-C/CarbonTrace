<?php

namespace App\Models;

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

    protected $fillable = [
        'name',
        'description',
        'icon',
        'type',
        'required_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'required_value' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function pengguna(): BelongsToMany
    {
        return $this->belongsToMany(User314::class, 'badge_user', 'badge_id', 'user_id')
            ->withPivot('earned_at')
            ->withTimestamps();
    }

    public function scopeAktif(Builder $kueri): Builder
    {
        return $kueri->where('is_active', true);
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
