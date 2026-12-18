<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanManajemenRekomendasiAksi365 extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:140'],
            'content' => ['required', 'string', 'min:80'],
            'estimated_saving' => ['required', 'numeric', 'gt:0'],
            'threshold' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori rekomendasi wajib dipilih.',
            'category_id.integer' => 'Kategori yang dipilih tidak valid.',
            'category_id.exists' => 'Kategori yang dipilih tidak ditemukan.',

            'title.required' => 'Judul rekomendasi wajib diisi.',
            'title.string' => 'Judul rekomendasi harus berupa teks.',
            'title.max' => 'Judul rekomendasi maksimal 140 karakter.',

            'content.required' => 'Isi rekomendasi wajib diisi.',
            'content.string' => 'Isi rekomendasi harus berupa teks.',
            'content.min' => 'Isi rekomendasi minimal 80 karakter.',

            'estimated_saving.required' => 'Estimasi penghematan wajib diisi.',
            'estimated_saving.numeric' => 'Estimasi penghematan harus berupa angka.',
            'estimated_saving.gt' => 'Estimasi penghematan harus lebih besar dari nol.',

            'threshold.required' => 'Ambang pemicu wajib diisi.',
            'threshold.numeric' => 'Ambang pemicu harus berupa angka.',
            'threshold.gt' => 'Ambang pemicu harus lebih besar dari nol.',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'kategori',
            'title' => 'judul rekomendasi',
            'content' => 'isi rekomendasi',
            'estimated_saving' => 'estimasi penghematan',
            'threshold' => 'ambang pemicu',
        ];
    }
}