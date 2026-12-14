<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanManajemenKategoriEmisi154 extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kategoriId = $this->route('kategori')?->id ?? $this->route('category')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('categories', 'name')->ignore($kategoriId),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'base_unit' => ['required', 'string', Rule::in(['km', 'kWh', 'kg', 'liter', 'porsi'])],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['required', 'string', 'max:40'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori emisi wajib diisi.',
            'name.string' => 'Nama kategori emisi harus berupa teks.',
            'name.max' => 'Nama kategori emisi maksimal 60 karakter.',
            'name.unique' => 'Nama kategori emisi sudah digunakan. Gunakan nama lain.',
            'description.max' => 'Deskripsi kategori maksimal 500 karakter.',
            'base_unit.required' => 'Satuan baku wajib dipilih.',
            'base_unit.in' => 'Satuan baku harus salah satu dari: km, kWh, kg, liter, atau porsi.',
            'color.required' => 'Warna kategori wajib dipilih.',
            'color.regex' => 'Format warna harus berupa kode hex 6 digit (contoh: #22C55E).',
            'icon.required' => 'Ikon kategori wajib dipilih.',
            'icon.max' => 'Nama ikon maksimal 40 karakter.',
        ];
    }
}