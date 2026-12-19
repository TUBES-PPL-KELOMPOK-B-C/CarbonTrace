<?php

namespace App\Http\Requests;

use App\Models\EmissionFactor;
use Illuminate\Foundation\Http\FormRequest;

abstract class SimpanAktivitasEmisiBase221 extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function aturanFaktorDanJumlah(): array
    {
        return [
            'emission_factor_id' => [
                'required',
                'exists:emission_factors,id',
                function ($attribute, $value, $fail) {
                    $factor = EmissionFactor::find($value);
                    if ($factor && ! $factor->is_active) {
                        $fail('Faktor emisi ini sudah diarsipkan, pilih yang lain.');
                    }
                },
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ];
    }

    protected function pesanFaktorDanJumlah(): array
    {
        return [
            'emission_factor_id.required' => 'Faktor emisi wajib dipilih.',
            'emission_factor_id.exists' => 'Faktor emisi yang dipilih tidak valid.',
            'amount.required' => 'Jumlah aktivitas wajib diisi.',
            'amount.numeric' => 'Jumlah harus berupa angka.',
            'amount.gt' => 'Jumlah harus lebih besar dari nol.',
            'amount.max' => 'Jumlah maksimal adalah 100.000.',
        ];
    }
}
