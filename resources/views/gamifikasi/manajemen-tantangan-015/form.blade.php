{{--
    Isian formulir tantangan, dipakai bersama panel tambah dan panel ubah.
    Dioper: $tantangan (null saat tambah), $kategori, $panelId, $tabAsal.
--}}

@php
    $jumlahPeserta = $tantangan?->jumlah_peserta ?? 0;
    $periodeTerkunci = $jumlahPeserta > 0;
@endphp

{{-- Dikirim ikut formulir supaya setelah validasi gagal, panel dan tab ini yang dibuka lagi. --}}
<input type="hidden" name="_panel" value="{{ $panelId }}">
<input type="hidden" name="_tab" value="{{ $tabAsal }}">

@if ($periodeTerkunci)
    <p class="ct-catatan" role="note">
        Tantangan ini sudah diikuti {{ $jumlahPeserta }} orang, periodenya tidak bisa diubah.
        Kemajuan tiap peserta dihitung dari rentang tanggal itu. Target dan poin hadiah masih boleh diubah.
    </p>
@endif

<x-isian
    label="Judul tantangan"
    nama="title"
    :id="$panelId.'-title'"
    :nilai="$tantangan?->title"
    placeholder="Pekan Transportasi Hijau"
    maxlength="120"
    wajib />

<div class="ct-isian-grup">
    <label for="{{ $panelId }}-category_id" class="ct-label">
        Kategori sasaran <span class="text-rose-500">*</span>
    </label>
    <select name="category_id" id="{{ $panelId }}-category_id"
            class="ct-isian @error('category_id') border-rose-500 @enderror" required>
        <option value="">Pilih kategori</option>
        @foreach ($kategori as $pilihan)
            <option value="{{ $pilihan->id }}"
                @selected((int) old('category_id', $tantangan?->category_id) === $pilihan->id)>
                {{ $pilihan->name }}
            </option>
        @endforeach
    </select>
    @error('category_id')
        <span class="ct-galat" role="alert">{{ $message }}</span>
    @enderror
</div>

<x-isian
    label="Uraian"
    nama="description"
    :id="$panelId.'-description'"
    tipe="textarea"
    rows="3"
    :nilai="$tantangan?->description"
    placeholder="Apa yang harus dilakukan peserta selama periode ini?" />

<div class="ct-tantangan__periode">
    <x-isian
        label="Mulai"
        nama="start_date"
        :id="$panelId.'-start_date'"
        tipe="date"
        :nilai="$tantangan?->start_date?->toDateString()"
        :readonly="$periodeTerkunci"
        wajib />

    <x-isian
        label="Berakhir"
        nama="end_date"
        :id="$panelId.'-end_date'"
        tipe="date"
        :nilai="$tantangan?->end_date?->toDateString()"
        :readonly="$periodeTerkunci"
        wajib />
</div>

<p class="text-xs m-0 mb-4" style="color: var(--ct-text-muted);">
    Tanggal berakhir minimal tujuh hari setelah tanggal mulai.
</p>

<x-isian
    label="Target penurunan"
    nama="reduction_target"
    :id="$panelId.'-reduction_target'"
    satuan="%"
    :nilai="$tantangan ? rtrim(rtrim(number_format((float) $tantangan->reduction_target, 2, '.', ''), '0'), '.') : null"
    placeholder="20"
    inputmode="decimal"
    wajib />

<x-isian
    label="Poin hadiah"
    nama="reward_points"
    :id="$panelId.'-reward_points'"
    tipe="number"
    min="10"
    max="1000"
    step="10"
    satuan="poin"
    :nilai="$tantangan?->reward_points"
    placeholder="200"
    wajib />
