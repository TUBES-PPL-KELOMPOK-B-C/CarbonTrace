<?php

namespace App\Http\Requests;

use App\Models\Categorie154;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanManajemenFaktorEmisi154 extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('factor_value') && is_string($this->factor_value)) {
            $this->merge([
                'factor_value' => str_replace(',', '.', trim($this->factor_value)),
            ]);
        }
    }

    public function rules(): array
    {
        $faktorId = $this->route('faktor')?->id ?? $this->route('emission_factor')?->id;
        $categoryId = $this->input('category_id');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('emission_factors', 'name')
                    ->where(fn ($query) => $query->where('category_id', $categoryId))
                    ->ignore($faktorId),
            ],
            'factor_value' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^\d+(\.\d{1,4})?$/',
            ],
            'unit' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) use ($categoryId): void {
                    if (!$categoryId) {
                        return;
                    }

                    $kategori = Categorie154::find($categoryId);
                    if ($kategori && trim((string) $value) !== trim((string) $kategori->base_unit)) {
                        $fail("Satuan faktor emisi wajib cocok dengan satuan baku kategori ({$kategori->base_unit}).");
                    }
                },
            ],
            'source_url' => ['required', 'url', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori emisi wajib dipilih.',
            'category_id.exists' => 'Kategori emisi yang dipilih tidak valid.',
            'name.required' => 'Nama faktor emisi wajib diisi.',
            'name.string' => 'Nama faktor emisi harus berupa teks.',
            'name.max' => 'Nama faktor emisi maksimal 120 karakter.',
            'name.unique' => 'Nama faktor emisi sudah ada pada kategori ini.',
            'factor_value.required' => 'Nilai faktor emisi wajib diisi.',
            'factor_value.numeric' => 'Nilai faktor emisi harus berupa angka.',
            'factor_value.gt' => 'Nilai faktor emisi harus lebih besar dari 0.',
            'factor_value.regex' => 'Nilai faktor emisi maksimal memiliki 4 angka di belakang koma.',
            'unit.required' => 'Satuan faktor emisi wajib diisi.',
            'unit.max' => 'Satuan faktor emisi maksimal 50 karakter.',
            'source_url.required' => 'Tautan sumber referensi wajib diisi.',
            'source_url.url' => 'Format tautan sumber referensi tidak valid (contoh: https://...).',
            'source_url.max' => 'Tautan sumber referensi maksimal 255 karakter.',
        ];
    }
}