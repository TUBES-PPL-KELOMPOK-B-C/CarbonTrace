<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class SimpanTemplateAktivitasRutin221 extends SimpanAktivitasEmisiBase221
{
    public function rules(): array
    {
        $templateId = $this->route('template')?->id ?? $this->route('template');

        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('activity_templates', 'name')
                    ->where(fn ($query) => $query->where('user_id', auth()->id()))
                    ->ignore($templateId),
            ],
        ] + $this->aturanFaktorDanJumlah();
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama template wajib diisi.',
            'name.max' => 'Nama template maksimal 80 karakter.',
            'name.unique' => 'Kamu sudah punya template dengan nama ini.',
        ] + $this->pesanFaktorDanJumlah();
    }
}
