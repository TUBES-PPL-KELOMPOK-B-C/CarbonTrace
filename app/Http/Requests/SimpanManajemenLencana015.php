<?php

namespace App\Http\Requests;

use App\Models\Badge015;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// PBI-13: aturan isian formulir lencana, dipakai saat menambah maupun mengubah.
//
// Formulir mengirim daftar tahap (tiers[n][ambang], tiers[n][logam]). Syarat penuh lencana adalah
// angka tahap terakhir, jadi required_value tidak diisi admin lagi. Klien lama yang hanya
// mengirim required_value (dan metal) tetap diterima: tahapnya dibagi otomatis.
class SimpanManajemenLencana015 extends FormRequest
{
    // Kewenangan admin sudah dijaga middleware pada berkas rute dan Policy pada controller.
    public function authorize(): bool
    {
        return true;
    }

    // true kalau permintaan datang tanpa daftar tahap (jalur lama).
    private function jalurLama(): bool
    {
        return ! $this->has('tiers');
    }

    protected function prepareForValidation(): void
    {
        $gabung = [];
        $requiredValue = $this->input('required_value');

        if (is_string($requiredValue)) {
            $gabung['required_value'] = $this->normalisasiDesimal($requiredValue);
        }

        $tiers = $this->normalisasiTahap($this->input('tiers'));

        if ($tiers !== null) {
            $gabung['tiers'] = $tiers;
        }

        if ($this->input('masa') === 'permanen') {
            $gabung['starts_at'] = null;
            $gabung['ends_at'] = null;
        }

        // Klien lama mengirim centang gives_frame; artinya sama dengan template "cincin".
        if (! $this->has('frame_style') && $this->boolean('gives_frame')) {
            $gabung['frame_style'] = 'cincin';
        }

        $this->merge($gabung);
        $this->mergeIfMissing(['shape' => Badge015::bentukUntukJenis($this->input('type'))]);
    }

    private function normalisasiDesimal(mixed $nilai): mixed
    {
        return is_string($nilai) ? str_replace(',', '.', trim($nilai)) : $nilai;
    }

    private function normalisasiTahap(mixed $tiers): ?array
    {
        if (! is_array($tiers)) {
            return null;
        }

        return array_values(array_map(fn (array $baris) => [
            'ambang' => $this->normalisasiDesimal($baris['ambang'] ?? null),
            'logam' => $baris['logam'] ?? null,
        ], array_filter($tiers, 'is_array')));
    }

    public function rules(): array
    {
        $aturan = [
            'name' => [
                'required', 'string', 'max:80',
                // Nama lencana dipakai pengguna untuk mengenalinya, jadi tidak boleh kembar.
                Rule::unique('badges', 'name')->ignore($this->route('lencana')?->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['required', 'string', 'max:40'],
            'type' => ['required', Rule::in(array_keys(Badge015::JENIS))],
            'is_active' => ['sometimes', 'boolean'],
            'shape' => ['required', Rule::in(array_keys(Badge015::BENTUK))],
            'frame_style' => ['nullable', Rule::in(array_keys(Badge015::BINGKAI))],
            // Musim berlaku: Permanen (tanpa tanggal) atau Bermusim (dua tanggal wajib).
            'masa' => ['sometimes', Rule::in(['permanen', 'bermusim'])],
            'starts_at' => ['nullable', 'date', 'required_with:ends_at', 'required_if:masa,bermusim'],
            'ends_at' => ['nullable', 'date', 'required_with:starts_at', 'required_if:masa,bermusim', 'after_or_equal:starts_at'],
        ];

        if ($this->jalurLama()) {
            return $aturan + [
                'required_value' => ['required', 'numeric', 'gt:0', 'max:1000000'],
                'metal' => ['sometimes', Rule::in(array_keys(Badge015::LOGAM))],
            ];
        }

        return $aturan + [
            'tiers' => ['required', 'array', 'min:1', 'max:'.Badge015::MAKS_TAHAP],
            'tiers.*.ambang' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'tiers.*.logam' => ['required', Rule::in(array_keys(Badge015::LOGAM))],
        ];
    }

    // Angka tahap harus naik: tahap berikutnya lebih besar dari sebelumnya.
    public function after(): array
    {
        return [function (Validator $validator) {
            // Template acara musiman hanya untuk lencana yang punya musim.
            if (Badge015::bingkaiMusiman($this->input('frame_style')) && ! $this->filled('starts_at')
                && ! $validator->errors()->has('frame_style')) {
                $validator->errors()->add('frame_style', 'Bingkai Mesir hanya untuk lencana bermusim. Pilih Bermusim di Masa berlaku, atau pilih bingkai lain.');
            }
        }, function (Validator $validator) {
            if ($this->jalurLama() || $validator->errors()->hasAny(['tiers', 'tiers.*'])) {
                return;
            }

            $sebelumnya = 0.0;

            foreach ($this->input('tiers', []) as $i => $baris) {
                $ambang = (float) $baris['ambang'];

                if ($ambang <= $sebelumnya) {
                    $validator->errors()->add(
                        "tiers.{$i}.ambang",
                        'Angka tahap '.($i + 1).' harus lebih besar dari tahap '.$i.'.'
                    );
                }

                $sebelumnya = $ambang;
            }
        }];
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
            'tiers.required' => 'Isi minimal satu tahap.',
            'tiers.min' => 'Isi minimal satu tahap.',
            'tiers.max' => 'Paling banyak '.Badge015::MAKS_TAHAP.' tahap.',
            'tiers.*.ambang.required' => 'Angka tahap :position wajib diisi.',
            'tiers.*.ambang.numeric' => 'Angka tahap :position harus berupa angka.',
            'tiers.*.ambang.gt' => 'Angka tahap :position harus lebih besar dari 0.',
            'tiers.*.ambang.max' => 'Angka tahap :position maksimal 1.000.000.',
            'tiers.*.logam.required' => 'Pilih warna logam tahap :position.',
            'tiers.*.logam.in' => 'Warna logam tahap :position belum benar.',
            'shape.required' => 'Bentuk medali wajib dipilih.',
            'shape.in' => 'Bentuk medali belum benar. Pilih runcing, datar, lengkung, ekor walet, atau zigzag.',
            'metal.in' => 'Warna logam belum benar. Pilih perunggu, perak, emas, zamrud, atau obsidian.',
            'frame_style.in' => 'Template bingkai belum benar. Pilih tanpa bingkai, mahkota, daun, duri, kompas, sayap, atau mesir.',
            'masa.in' => 'Pilih Permanen atau Bermusim.',
            'starts_at.date' => 'Tanggal mulai musim belum benar.',
            'starts_at.required_with' => 'Isi juga tanggal mulai musim, atau pilih Permanen.',
            'starts_at.required_if' => 'Lencana bermusim butuh tanggal mulai.',
            'ends_at.date' => 'Tanggal selesai musim belum benar.',
            'ends_at.required_with' => 'Isi juga tanggal selesai musim, atau pilih Permanen.',
            'ends_at.required_if' => 'Lencana bermusim butuh tanggal selesai.',
            'ends_at.after_or_equal' => 'Tanggal selesai musim tidak boleh sebelum tanggal mulainya.',
        ];
    }

    // Data yang disimpan ke tabel badges: tahap dirapikan menjadi angka, syarat penuh dan logam
    // utama diambil dari tahap terakhir.
    public function dataLencana(): array
    {
        $data = collect($this->validated())->except(['masa', 'tiers', 'metal', 'required_value'])->all();

        if ($this->jalurLama()) {
            $tahapan = Badge015::tahapOtomatis((float) $this->validated('required_value'));
            $logamAkhir = $this->validated('metal');

            if ($logamAkhir !== null && $tahapan !== []) {
                $tahapan[array_key_last($tahapan)]['logam'] = $logamAkhir;
            }
        } else {
            $tahapan = array_map(fn ($baris) => [
                'ambang' => (float) $baris['ambang'],
                'logam' => $baris['logam'],
            ], $this->validated('tiers'));
        }

        $akhir = end($tahapan);

        return $data + [
            'tiers' => $tahapan,
            'required_value' => $akhir['ambang'],
            'metal' => $akhir['logam'],
            'frame_style' => $this->validated('frame_style'),
        ];
    }
}
