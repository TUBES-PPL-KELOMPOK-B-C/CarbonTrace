<?php

namespace App\Services;

use App\Models\Category;
use App\Models\EmissionFactor;
use App\Models\User;
use App\Models\UserSetting;
use InvalidArgumentException;

class EmissionCalculatorService221
{
    /**
     * Hitung emisi berdasarkan faktor emisi, jumlah, dan pengguna.
     * Logika:
     * - emisi = amount x factor_value
     * - Untuk kategori listrik, hasilnya dibagi household_size dari user_settings (PBI-02)
     * - Hasil dibulatkan ke 4 angka desimal untuk penyimpanan, dan 2 desimal untuk pratinjau
     *
     * @param int|EmissionFactor $factor
     * @param float $amount
     * @param int|User|null $user
     * @return array
     */
    public function calculate($factor, float $amount, $user = null): array
    {
        $faktor = $this->muatDanValidasiFaktor($factor, $amount);
        $nilaiFaktor = (float) $faktor->factor_value;
        $pembagi = $this->apakahKategoriListrik($faktor) ? $this->ukuranRumahTangga($user) : 1;
        $totalEmisi = ($amount * $nilaiFaktor) / $pembagi;

        return [
            'emisi' => round($totalEmisi, 2),
            'emisi_persis' => round($totalEmisi, 4),
            'satuan' => 'kg CO2e',
            'rincian' => $this->buatRincian($faktor, $amount, $nilaiFaktor, $pembagi),
            'faktor' => $this->ringkasFaktor($faktor, $nilaiFaktor),
        ];
    }

    /**
     * Data pendukung kategori dan faktor emisi aktif untuk formulir aktivitas & template.
     */
    public function daftarPilihanAktif(): array
    {
        return [
            'kategoriList' => Category::where('is_active', true)
                ->with(['emissionFactors' => fn ($q) => $q->where('is_active', true)])
                ->get(),
            'faktorEmisiList' => EmissionFactor::where('is_active', true)
                ->with('category')
                ->get(),
        ];
    }

    private function muatDanValidasiFaktor($factor, float $amount): EmissionFactor
    {
        if (is_numeric($factor)) {
            $factor = EmissionFactor::with('category')->findOrFail($factor);
        }

        if (! $factor->is_active) {
            throw new InvalidArgumentException('Faktor emisi ini sudah diarsipkan, pilih yang lain.');
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('Jumlah harus lebih besar dari nol.');
        }

        if ($amount > 100000) {
            throw new InvalidArgumentException('Jumlah maksimal adalah 100.000.');
        }

        return $factor;
    }

    private function apakahKategoriListrik(EmissionFactor $factor): bool
    {
        $categoryName = strtolower($factor->category->name ?? '');
        $categoryCode = strtolower($factor->category->code ?? '');

        return str_contains($categoryName, 'listrik')
            || str_contains($categoryCode, 'listrik')
            || str_contains(strtolower($factor->unit), 'kwh');
    }

    private function ukuranRumahTangga($user): int
    {
        $userId = $user instanceof User ? $user->id : $user;
        if (! $userId) {
            return 1;
        }

        $setting = UserSetting::where('user_id', $userId)->first();

        return $setting && $setting->household_size > 0 ? (int) $setting->household_size : 1;
    }

    private function buatRincian(EmissionFactor $factor, float $amount, float $factorValue, int $pembagi): string
    {
        $jumlahFormatted = str_replace('.', ',', (string) round($amount, 2));
        $nilaiFaktorFormatted = str_replace('.', ',', (string) $factorValue);
        $rincian = "{$jumlahFormatted} {$factor->unit} x {$nilaiFaktorFormatted} kg CO2e/{$factor->unit}";

        return $pembagi > 1 ? "{$rincian} : {$pembagi} orang" : $rincian;
    }

    private function ringkasFaktor(EmissionFactor $factor, float $factorValue): array
    {
        return [
            'nama' => $factor->name,
            'nilai' => $factorValue,
            'sumber' => $factor->source_url ?? 'Katalog Emisi Nasional / IPCC',
        ];
    }
}
