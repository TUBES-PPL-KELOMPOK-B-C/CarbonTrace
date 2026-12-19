<?php

namespace App\Http\Requests;

class SimpanPencatatanAktivitasEmisiHarian221 extends SimpanAktivitasEmisiBase221
{
    public function rules(): array
    {
        return $this->aturanFaktorDanJumlah() + [
            'activity_date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return $this->pesanFaktorDanJumlah() + [
            'activity_date.required' => 'Tanggal aktivitas wajib diisi.',
            'activity_date.date' => 'Format tanggal tidak sah.',
            'activity_date.before_or_equal' => 'Tanggal aktivitas tidak boleh melewati hari ini.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}
