@extends('layouts.aplikasi-111')

@section('judul', 'Manajemen Rekomendasi Aksi')

@section('content')
@push('aset')
    @vite(['resources/css/rekomendasi-aksi-365.css'])
@endpush
@php($sedangEdit = $rekom->exists)
<main class="rekomendasi-admin rekomendasi-form">
    <p class="rekomendasi-eyebrow">EDUKASI DAN KOMUNITAS</p>
    <h1>{{ $sedangEdit ? 'Edit Rekomendasi Aksi' : 'Tambah Rekomendasi Aksi' }}</h1>
    <p class="rekomendasi-muted">Tulis saran yang akan muncul ketika emisi kategori melewati ambang dalam satu periode target.</p>
    <form class="ct-kartu rekomendasi-form__kartu" action="{{ $sedangEdit ? route('rekom.update', $rekom) : route('rekom.store') }}" method="POST">
        @csrf @if($sedangEdit) @method('PUT') @endif
        <div class="rekomendasi-form__grid">
            <div class="ct-isian-grup"><label class="ct-label" for="category_id">Kategori <span aria-hidden="true">*</span></label><select class="ct-isian" id="category_id" name="category_id" required aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $rekom->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select>@error('category_id')<span class="ct-galat" role="alert">{{ $message }}</span>@enderror</div>
            <x-isian label="Judul Rekomendasi" nama="title" :nilai="$rekom->title" :galat="$errors->first('title')" maxlength="140" wajib />
            <x-isian label="Isi Rekomendasi" nama="content" tipe="textarea" :nilai="$rekom->content" :galat="$errors->first('content')" minlength="80" rows="6" wajib />
            <x-isian label="Ambang Pemicu" nama="threshold" tipe="number" satuan="kg CO2e" :nilai="$rekom->threshold" :galat="$errors->first('threshold')" min="0.0001" step="0.0001" wajib />
            <p class="rekomendasi-bantuan">Muncul kalau emisi kategori ini melewati angka ini dalam satu periode target.</p>
            <x-isian label="Estimasi Penghematan" nama="estimated_saving" tipe="number" satuan="kg CO2e" :nilai="$rekom->estimated_saving" :galat="$errors->first('estimated_saving')" min="0.0001" step="0.0001" wajib />
        </div>
        <div class="rekomendasi-form__aksi"><x-tombol tipe="submit">{{ $sedangEdit ? 'Simpan Perubahan' : 'Simpan Rekomendasi' }}</x-tombol><x-tombol varian="sekunder" href="{{ route('rekom.index') }}">Kembali</x-tombol></div>
    </form>
</main>
@endsection
