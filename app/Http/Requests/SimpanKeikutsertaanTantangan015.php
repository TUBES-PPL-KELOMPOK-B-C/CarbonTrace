<?php

namespace App\Http\Requests;

use App\Models\Challenge015;
use App\Models\ChallengeUser015;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// PBI-15: aturan pendaftaran keikutsertaan.
//
// Pendaftaran tidak punya isian apa pun — yang dikirim cuma "saya mau ikut tantangan ini".
// Yang divalidasi karena itu bukan bentuk data, melainkan keadaan: tantangannya masih terbuka,
// dan orang ini belum terdaftar di dalamnya. Dua pemeriksaan itu ditaruh di sini, bukan di
// controller, supaya pesannya kembali sebagai galat formulir seperti modul lain.
//
// Kolom `status` dan `progress` ikut divalidasi untuk jalur pembaruan (penjadwal harian atau
// perbaikan manual), supaya angka di luar 0-100 atau status asing tidak pernah masuk tabel.
class SimpanKeikutsertaanTantangan015 extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(ChallengeUser015::STATUS)],
            'progress' => ['sometimes', 'numeric', 'between:0,100'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Status keikutsertaan hanya boleh berjalan, selesai, gagal, atau mundur.',
            'progress.numeric' => 'Kemajuan harus berupa angka.',
            'progress.between' => 'Kemajuan hanya boleh 0 sampai 100.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $tantangan = $this->route('tantangan');

            if (! $tantangan instanceof Challenge015) {
                return;
            }

            // Tantangan yang periodenya sudah lewat tidak bisa diikuti: kemajuan dihitung dari
            // emisi selama periode itu, dan periode yang sudah habis tidak menyisakan hari.
            if ($tantangan->status() === 'berakhir') {
                $validator->errors()->add('tantangan', 'Tantangan ini sudah ditutup.');

                return;
            }

            $keikutsertaan = ChallengeUser015::query()
                ->where('challenge_id', $tantangan->id)
                ->where('user_id', $this->user()->id)
                ->first();

            // Pernah mundur lalu ingin ikut lagi: diperbolehkan. Garis dasarnya dihitung ulang
            // dari saat pendaftaran kedua, karena `joined_at` ikut diperbarui.
            if ($keikutsertaan && ! $keikutsertaan->mundur()) {
                $validator->errors()->add('tantangan', 'Kamu sudah mengikuti tantangan ini.');
            }
        });
    }
}
