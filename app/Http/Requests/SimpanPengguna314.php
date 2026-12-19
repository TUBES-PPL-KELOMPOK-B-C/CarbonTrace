<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\MenormalkanSurel314;
use Illuminate\Foundation\Http\FormRequest;

class SimpanPengguna314 extends FormRequest
{
    use MenormalkanSurel314;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'campus' => ['nullable', 'string', 'max:120'],
            'study_program' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * Pesan validasi dalam bahasa Indonesia.
     */
    public function messages(): array
    {
        return array_merge($this->pesanIdentitasDasar(), [
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'role_id.required' => 'Peran akun wajib dipilih.',
            'role_id.exists' => 'Peran yang dipilih tidak valid.',
        ]);
    }
}
