<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

trait MenormalkanSurel314
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => Str::lower(trim($this->input('email'))),
            ]);
        }
    }

    /**
     * Pesan validasi dasar identitas akun dalam bahasa Indonesia.
     */
    protected function pesanIdentitasDasar(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Surel wajib diisi.',
            'email.lowercase' => 'Surel harus ditulis dengan huruf kecil.',
            'email.email' => 'Format surel tidak valid.',
            'email.unique' => 'Surel ini sudah dipakai akun lain.',
        ];
    }
}
