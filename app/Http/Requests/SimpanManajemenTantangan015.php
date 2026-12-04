<?php

namespace App\Http\Requests;

use App\Models\Challenge015;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

// PBI-14: aturan isian formulir tantangan, dipakai saat menambah maupun mengubah.
class SimpanManajemenTantangan015 extends FormRequest
{
    // Kewenangan admin sudah dijaga middleware pada berkas rute dan Policy pada controller.
    public function authorize(): bool
    {
        return true;
    }

    // Orang Indonesia menulis 20,5 bukan 20.5.
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reduction_target'))) {
            $this->merge(['reduction_target' => str_replace(',', '.', trim($this->input('reduction_target')))]);
        }
    }

    public function rules(): array
    {
        $tantangan = $this->tantangan();

        // Tanggal mulai di masa lalu hanya dilarang saat membuat. Pada tantangan yang sudah
        // berjalan, periodenya memang sudah lewat dan formulirnya tetap harus bisa disimpan.
        $aturanMulai = ['required', 'date'];

        if (! $tantangan) {
            $aturanMulai[] = 'after_or_equal:'.Challenge015::hariIni()->toDateString();
        }

        // "Minimal tujuh hari setelah start_date" (README bagian Aturan validasi), dihitung dari
        // tanggal mulai yang dikirim, bukan dari hari ini.
        $batasAkhir = $this->batasAkhirTerawal();

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'start_date' => $aturanMulai,
            'end_date' => array_filter(['required', 'date', $batasAkhir ? 'after_or_equal:'.$batasAkhir : null]),
            'reduction_target' => ['required', 'numeric', 'gt:0', 'max:100'],
            'reward_points' => ['required', 'integer', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori sasaran wajib dipilih.',
            'category_id.exists' => 'Kategori itu tidak ada.',
            'title.required' => 'Judul tantangan wajib diisi.',
            'title.max' => 'Judul tantangan maksimal 120 karakter.',
            'description.max' => 'Uraian maksimal 1.000 karakter.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.',
            'end_date.required' => 'Tanggal berakhir wajib diisi.',
            'end_date.after_or_equal' => 'Tantangan minimal berjalan tujuh hari.',
            'reduction_target.required' => 'Target penurunan wajib diisi.',
            'reduction_target.numeric' => 'Target penurunan harus berupa angka.',
            'reduction_target.gt' => 'Target penurunan harus lebih besar dari 0.',
            'reduction_target.max' => 'Target penurunan maksimal 100%.',
            'reward_points.required' => 'Poin hadiah wajib diisi.',
            'reward_points.integer' => 'Poin hadiah harus bilangan bulat.',
            'reward_points.min' => 'Poin hadiah minimal 10.',
            'reward_points.max' => 'Poin hadiah maksimal 1.000.',
        ];
    }

    // Periode tantangan berpeserta dikunci: kemajuan tiap peserta dihitung dari rentang itu,
    // jadi menggesernya membuat angka kemajuan yang sudah tercatat kehilangan artinya.
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $tantangan = $this->tantangan();

            if (! $tantangan) {
                return;
            }

            // Sama dengan angka di formulir: peserta yang mundur tidak dihitung, karena kemajuan
            // mereka tidak lagi dihitung dan pendaftaran ulang menghitung garis dasar baru.
            $jumlahPeserta = $tantangan->peserta()->where('challenge_user.status', '!=', 'mundur')->count();

            if ($jumlahPeserta === 0) {
                return;
            }

            $mulaiBeda = $this->input('start_date') !== $tantangan->start_date->toDateString();
            $akhirBeda = $this->input('end_date') !== $tantangan->end_date->toDateString();

            if ($mulaiBeda || $akhirBeda) {
                $validator->errors()->add(
                    'start_date',
                    "Tantangan ini sudah diikuti {$jumlahPeserta} orang, periodenya tidak bisa diubah."
                );
            }
        });
    }

    private function tantangan(): ?Challenge015
    {
        $tantangan = $this->route('tantangan');

        return $tantangan instanceof Challenge015 ? $tantangan : null;
    }

    // Tanggal berakhir terawal yang masih diterima. Kembali null kalau tanggal mulai belum
    // terisi atau tidak bisa dibaca, supaya pesan yang muncul adalah pesan tanggal mulai dulu.
    private function batasAkhirTerawal(): ?string
    {
        $mulai = $this->input('start_date');

        if (! is_string($mulai) || $mulai === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($mulai)->addDays(7)->toDateString();
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
