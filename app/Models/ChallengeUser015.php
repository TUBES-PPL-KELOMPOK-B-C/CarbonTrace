<?php

namespace App\Models;

use App\Models\Concerns\FormatGamifikasi015;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

// PBI-15 Keikutsertaan Tantangan (KF-16) - Modul Gamifikasi (Man-015).
//
// Tabel `challenge_user` sudah punya model lain, `ChallengeUser314` (Rosi), yang dipakai modul
// Akun untuk membaca kolom `progress` di papan peringkat. Model itu tidak disentuh maupun
// diganti: ia tetap jalur baca milik modul Akun. Yang menulis baris keikutsertaan — mendaftar,
// mengundurkan diri, memperbarui kemajuan dan status — adalah model ini.
class ChallengeUser015 extends Pivot
{
    use HasFactory;

    protected $table = 'challenge_user';

    // Kunci utamanya gabungan (user_id + challenge_id), bukan kolom id tunggal.
    public $incrementing = false;

    // Empat status yang dikenali README. "mundur" tetap disimpan, tidak dihapus, supaya
    // pendaftaran ulang bisa membedakan orang yang pernah ikut dari yang belum pernah.
    public const STATUS = ['berjalan', 'selesai', 'gagal', 'mundur'];

    // Baris yang lebih dulu ada memakai "aktif" (seeder papan peringkat Rosi-314 dan seeder
    // tantangan PBI-14), yaitu sebelum keempat status README dipakai. Nilai itu diperlakukan
    // sama dengan "berjalan" supaya peserta lama tidak luput dari perhitungan harian; begitu
    // kemajuannya dihitung ulang, statusnya ikut tertulis dengan nilai baku.
    public const STATUS_WARISAN = ['aktif'];

    protected $fillable = [
        'user_id',
        'challenge_id',
        'status',
        'progress',
        'baseline_emission',
        'baseline_is_fallback',
        'current_avg',
        'calculated_at',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'progress' => 'decimal:4',
            'baseline_emission' => 'decimal:4',
            'baseline_is_fallback' => 'boolean',
            'current_avg' => 'decimal:4',
            'calculated_at' => 'datetime',
            'joined_at' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User314::class, 'user_id');
    }

    public function tantangan(): BelongsTo
    {
        return $this->belongsTo(Challenge015::class, 'challenge_id');
    }

    // Peserta yang masih dihitung kemajuannya: yang mundur tidak ikut dihitung ulang penjadwal.
    public function scopeMasihIkut(Builder $kueri): Builder
    {
        return $kueri->whereIn('status', array_merge(['berjalan', 'selesai', 'gagal'], self::STATUS_WARISAN));
    }

    public function scopeBerjalan(Builder $kueri): Builder
    {
        return $kueri->whereIn('status', array_merge(['berjalan'], self::STATUS_WARISAN));
    }

    // Menyimpan sebagian kolom. Barisnya dialamatkan dengan kedua kunci sekaligus, sebab
    // tabel ini tidak punya kolom id: save() bawaan Eloquent tidak tahu baris mana yang
    // dimaksud, jadi perubahannya diam-diam tidak pernah tertulis.
    public function simpanKolom(array $nilai): bool
    {
        $tersimpan = (bool) static::query()
            ->where('challenge_id', $this->challenge_id)
            ->where('user_id', $this->user_id)
            ->update($nilai + ['updated_at' => now()]);

        if ($tersimpan) {
            $this->forceFill($nilai)->syncOriginal();
        }

        return $tersimpan;
    }

    public function mundur(): bool
    {
        return $this->status === 'mundur';
    }

    public function akhirTantanganTimestamp(): int
    {
        return $this->tantangan->end_date->getTimestamp();
    }

    public function mulaiTantanganTimestamp(): int
    {
        return $this->tantangan->start_date->getTimestamp();
    }

    // "5,2 kg CO2e" — angka emisi harian untuk kartu; null kalau belum dihitung penjadwal.
    public static function emisiTerbaca(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        return FormatGamifikasi015::angka($nilai).' kg CO2e';
    }

    // "Terakhir dihitung 11 Des, 00.30" untuk kartu; null kalau belum pernah dihitung sejak
    // mendaftar. Jam ditulis dengan titik, mengikuti penulisan waktu bahasa Indonesia.
    public function dihitungTerbaca(): ?string
    {
        if ($this->calculated_at === null) {
            return null;
        }

        return FormatGamifikasi015::waktuWib($this->calculated_at, false);
    }

    // "62,5%" — dipakai batang kemajuan dan padanan teksnya.
    public function kemajuanTerbaca(): string
    {
        return FormatGamifikasi015::angka($this->progress).'%';
    }
}
