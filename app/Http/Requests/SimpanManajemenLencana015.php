<?php

namespace App\Http\Requests;

use App\Models\Badge015;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// PBI-13: aturan isian formulir lencana, dipakai saat menambah maupun mengubah.
class SimpanManajemenLencana015 extends FormRequest
{
    // Kewenangan admin sudah dijaga middleware pada berkas rute dan Policy pada controller.
    public function authorize(): bool
    {
        return true;
    }

    // Orang Indonesia menulis 150,5 bukan 150.5.
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('required_value'))) {
            $this->merge(['required_value' => str_replace(',', '.', trim($this->input('required_value')))]);
        }

        // Formulir lama dan klien API yang belum mengirim medali mendapat rupa bawaan.
        $this->mergeIfMissing(['shape' => 'bulat', 'metal' => 'zamrud']);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:80',
                // Nama lencana dipakai pengguna untuk mengenalinya, jadi tidak boleh kembar.
                Rule::unique('badges', 'name')->ignore($this->route('lencana')?->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['required', 'string', 'max:40'],
            'type' => ['required', Rule::in(array_keys(Badge015::JENIS))],
            'required_value' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
            'shape' => ['required', Rule::in(array_keys(Badge015::BENTUK))],
            'metal' => ['required', Rule::in(array_keys(Badge015::LOGAM))],
            'gives_frame' => ['sometimes', 'boolean'],
            // Musim berlaku: keduanya kosong (permanen) atau keduanya diisi.
            'starts_at' => ['nullable', 'date', 'required_with:ends_at'],
            'ends_at' => ['nullable', 'date', 'required_with:starts_at', 'after_or_equal:starts_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lencana wajib diisi.',
            'name.max' => 'Nama lencana maksimal 80 karakter.',
            'name.unique' => 'Sudah ada lencana dengan nama ini.',
            'description.max' => 'Keterangan maksimal 500 karakter.',
            'icon.required' => 'Ikon lencana wajib dipilih.',
            'icon.max' => 'Ikon lencana maksimal 40 karakter.',
            'type.required' => 'Jenis syarat wajib dipilih.',
            'type.in' => 'Jenis syarat belum benar. Pilih poin, runtutan, aktivitas, emisi, atau tantangan.',
            'required_value.required' => 'Angka syarat wajib diisi.',
            'required_value.numeric' => 'Angka syarat harus berupa angka.',
            'required_value.gt' => 'Angka syarat harus lebih besar dari 0.',
            'required_value.max' => 'Angka syarat maksimal 1.000.000.',
            'shape.required' => 'Bentuk medali wajib dipilih.',
            'shape.in' => 'Bentuk medali belum benar. Pilih bulat, perisai, heksagon, atau bintang.',
            'metal.required' => 'Warna logam wajib dipilih.',
            'metal.in' => 'Warna logam belum benar. Pilih perunggu, perak, emas, zamrud, atau obsidian.',
            'gives_frame.boolean' => 'Pilihan bingkai profil belum benar.',
            'starts_at.date' => 'Tanggal mulai musim belum benar.',
            'starts_at.required_with' => 'Isi juga tanggal mulai musim, atau kosongkan keduanya untuk lencana permanen.',
            'ends_at.date' => 'Tanggal selesai musim belum benar.',
            'ends_at.required_with' => 'Isi juga tanggal selesai musim, atau kosongkan keduanya untuk lencana permanen.',
            'ends_at.after_or_equal' => 'Tanggal selesai musim tidak boleh sebelum tanggal mulainya.',
        ];
    }
}
