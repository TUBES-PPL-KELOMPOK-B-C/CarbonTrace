{{-- PBI-14: isian formulir tantangan, dipakai modal tambah maupun modal ubah.
     Susunannya sengaja disamakan dengan formulir lencana (PBI-13): modal lebar dua kolom, kolom
     kiri isi dan aturan, kolom kanan periode dan hadiah, pilihan berupa kartu. Admin yang sudah
     mengenal formulir lencana tidak perlu belajar formulir baru.
     Dioper: $tantangan (null saat tambah), $kategori, $modalId, $tabAsal. --}}
@php
    $tantangan = $tantangan ?? null;
    $awalan = $tantangan ? 'tantangan-ubah-'.$tantangan->id.'-' : 'tantangan-tambah-';

    $jumlahPeserta = $tantangan?->jumlah_peserta ?? 0;
    $periodeTerkunci = $jumlahPeserta > 0;

    // Isian lama (old) hanya dipakai di modal yang tadi dikirim, supaya modal lain tidak ikut terisi.
    $dariKiriman = old('_modal') === $modalId;
    $lama = fn (string $kunci, $bawaan) => $dariKiriman ? old($kunci, $bawaan) : $bawaan;

    $kategoriDipilih = (int) $lama('category_id', $tantangan?->category_id);
@endphp

{{-- Dikirim ikut formulir supaya setelah validasi gagal, modal dan tab ini yang dibuka lagi. --}}
<input type="hidden" name="_modal" value="{{ $modalId }}">
<input type="hidden" name="_tab" value="{{ $tabAsal }}">

<div class="ct-lencana-formulir ct-tantangan-formulir">
<div class="ct-lencana-formulir__kolom space-y-4">
    <x-isian label="Judul tantangan" nama="title" :id="$awalan.'title'" wajib
             :nilai="$tantangan?->title" placeholder="Pekan Transportasi Hijau" maxlength="120" />

    <x-isian label="Uraian" nama="description" tipe="textarea" :id="$awalan.'description'"
             :nilai="$tantangan?->description" rows="2"
             placeholder="Apa yang harus dilakukan peserta selama periode ini?" />

    {{-- Kategori sasaran: kartu radio seperti "Jenis syarat" lencana, semua pilihan langsung terlihat. --}}
    <fieldset class="ct-pilihan" id="{{ $awalan }}category_id"
              @error('category_id') aria-invalid="true" @enderror>
        <legend class="ct-label">Kategori sasaran <span class="text-rose-500">*</span></legend>
        <div class="ct-opsi-baris ct-opsi-baris--kategori">
            @foreach ($kategori as $pilihan)
                <label class="ct-opsi" for="{{ $awalan }}kategori-{{ $pilihan->id }}">
                    <input type="radio" name="category_id" value="{{ $pilihan->id }}"
                           id="{{ $awalan }}kategori-{{ $pilihan->id }}" required
                           @checked($kategoriDipilih === $pilihan->id)>
                    <span class="ct-opsi__kartu">
                        <span class="ct-opsi__label">{{ $pilihan->name }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <p class="ct-pilihan__satuan">Hanya catatan dari kategori ini yang dihitung untuk kemajuan peserta.</p>
        @error('category_id')
            <span class="ct-galat" role="alert">{{ $message }}</span>
        @enderror
    </fieldset>

    <x-isian label="Target penurunan" nama="reduction_target" :id="$awalan.'reduction_target'"
             satuan="%" inputmode="decimal" placeholder="20" wajib
             :nilai="$tantangan ? rtrim(rtrim(number_format((float) $tantangan->reduction_target, 2, '.', ''), '0'), '.') : null" />
</div>

<div class="ct-lencana-formulir__kolom space-y-4">
    {{-- Periode: dibungkus seperti "Masa berlaku" lencana, dengan kalimat pembeda supaya tidak
         tertukar dengan lencana bermusim. --}}
    <fieldset class="ct-pilihan ct-musim-isian">
        <legend class="ct-label">Periode <span class="text-rose-500">*</span></legend>
        <p class="ct-musim-isian__petunjuk">
            Pengguna harus ikut dulu; hasilnya lulus atau gagal di akhir periode.
            Periode minimal tujuh hari.
        </p>

        @if ($periodeTerkunci)
            <p class="ct-catatan" role="note">
                Tantangan ini sudah diikuti {{ $jumlahPeserta }} orang, periodenya tidak bisa diubah.
                Kemajuan tiap peserta dihitung dari rentang tanggal itu. Target dan poin hadiah masih boleh diubah.
            </p>
        @endif

        <div class="ct-musim-isian__baris">
            <x-isian label="Mulai" nama="start_date" tipe="date" :id="$awalan.'start_date'"
                     :nilai="$tantangan?->start_date?->toDateString()" :readonly="$periodeTerkunci" wajib />
            <x-isian label="Berakhir" nama="end_date" tipe="date" :id="$awalan.'end_date'"
                     :nilai="$tantangan?->end_date?->toDateString()" :readonly="$periodeTerkunci" wajib />
        </div>
    </fieldset>

    <x-isian label="Poin hadiah" nama="reward_points" :id="$awalan.'reward_points'"
             tipe="number" min="10" max="1000" step="10" satuan="poin" placeholder="200" wajib
             :nilai="$tantangan?->reward_points" />
    <p class="ct-pilihan__satuan">Dibayar sekali kepada tiap peserta yang lulus, 10 sampai 1.000 poin.</p>
</div>
</div>
