<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\MenormalkanSurel314;
use App\Models\User314;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanManajemenProfilPengguna314 extends FormRequest
{
    use MenormalkanSurel314;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User314::class)->ignore($this->user()->id),
            ],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'campus' => ['nullable', 'string', 'max:120'],
            'study_program' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanIdentitasDasar(), [
            'photo.image' => 'Berkas harus berupa gambar.',
            'photo.mimes' => 'Format foto harus berupa JPG atau PNG.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'campus.max' => 'Asal kampus maksimal 120 karakter.',
            'study_program.max' => 'Program studi maksimal 120 karakter.',
        ]);
    }
}
