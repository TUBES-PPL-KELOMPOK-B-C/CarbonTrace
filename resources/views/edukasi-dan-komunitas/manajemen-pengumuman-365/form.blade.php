@extends('layouts.aplikasi-111')

@section('judul', $pengumuman->exists ? 'Edit Pengumuman' : 'Tambah Pengumuman')

@section('content')
@push('aset')
    @vite('resources/css/pengumuman-365.css')
@endpush
<main class="umum-admin ct-halaman umum-form"><p class="rekomendasi-eyebrow">EDUKASI DAN KOMUNITAS</p><h1>{{ $pengumuman->exists ? 'Edit Pengumuman' : 'Tambah Pengumuman' }}</h1><p class="ct-teks-muted">Pratinjau akan mengikuti banner yang dilihat pengguna.</p>
<form class="ct-kartu umum-form__kartu" method="POST" action="{{ $pengumuman->exists ? route('umum.update', $pengumuman) : route('umum.store') }}">@csrf @if($pengumuman->exists) @method('PUT') @endif
<div class="umum-form__grid"><x-isian label="Judul Pengumuman" nama="title" :nilai="$pengumuman->title" :galat="$errors->first('title')" maxlength="140" wajib /><x-isian label="Isi Pengumuman" nama="content" tipe="textarea" :nilai="$pengumuman->content" :galat="$errors->first('content')" rows="5" wajib /><x-isian label="Tanggal Mulai" nama="start_date" tipe="date" :nilai="optional($pengumuman->start_date)->format('Y-m-d')" :galat="$errors->first('start_date')" wajib /><x-isian label="Tanggal Berakhir" nama="end_date" tipe="date" :nilai="optional($pengumuman->end_date)->format('Y-m-d')" :galat="$errors->first('end_date')" wajib /></div>
<div class="umum-pratinjau" aria-live="polite"><p class="rekomendasi-eyebrow">PRATINJAU BANNER</p><strong data-pratinjau-judul>{{ old('title', $pengumuman->title) ?: 'Judul pengumuman' }}</strong><p data-pratinjau-isi>{{ old('content', $pengumuman->content) ?: 'Isi pengumuman akan tampil di sini.' }}</p></div><div class="umum-form__aksi"><button class="ct-tombol ct-tombol--utama" type="submit">Simpan Pengumuman</button><a class="ct-tombol ct-tombol--sekunder" href="{{ route('umum.index') }}">Batal</a></div></form></main>
@push('scripts')<script>document.addEventListener('DOMContentLoaded',()=>{const title=document.querySelector('[name=title]');const content=document.querySelector('[name=content]');const previewTitle=document.querySelector('[data-pratinjau-judul]');const previewContent=document.querySelector('[data-pratinjau-isi]');title?.addEventListener('input',e=>previewTitle.textContent=e.target.value||'Judul pengumuman');content?.addEventListener('input',e=>previewContent.textContent=e.target.value||'Isi pengumuman akan tampil di sini.');});</script>@endpush
@endsection
