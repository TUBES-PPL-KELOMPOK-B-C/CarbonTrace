@extends('layouts.aplikasi-preview-365')

@section('content')
<main class="preview-365">
    <div class="preview-365__notice"><strong>PREVIEW LOKAL</strong><span>Data di halaman ini dummy. Tidak ada data pengguna, CRUD admin, atau API pribadi yang digunakan.</span></div>
    <header class="preview-365__intro"><p class="rekomendasi-eyebrow">EDUKASI DAN KOMUNITAS</p><h1>Rekomendasi Aksi</h1><p>Contoh saran pengurangan emisi yang muncul saat emisi kategori melewati ambang periode target.</p></header>
    <section class="preview-365__dashboard" aria-labelledby="preview-dashboard-title"><div class="preview-365__section-head"><div><p class="rekomendasi-eyebrow">DASHBOARD PENGGUNA</p><h2 id="preview-dashboard-title">Rekomendasi untukmu</h2></div><span class="ct-pelat ct-pelat--aman">3 kartu maksimum</span></div><div class="preview-365__cards">
        @foreach($rekomendasi as $rekom)
            <article class="preview-365__card" data-preview-card><span class="ds-rekom__ikon" style="--rekom-warna:{{ $rekom->category->color }}">{{ substr($rekom->category->name, 0, 1) }}</span><div class="preview-365__card-body"><p class="ds-rekom__kategori">{{ $rekom->category->name }}</p><h3>{{ $rekom->title }}</h3><p>{{ $rekom->content }}</p><small>Emisi contoh 44,2 kg, melewati ambang {{ number_format($rekom->threshold, 2, ',', '.') }} kg · Hemat {{ number_format($rekom->estimated_saving, 2, ',', '.') }} kg CO2e</small></div><button class="ds-rekom__tutup" type="button" data-preview-tutup aria-label="Tutup rekomendasi tentang {{ strtolower($rekom->category->name) }}">×</button></article>
        @endforeach
    </div></section>
    <section class="preview-365__uji" aria-labelledby="preview-uji-title" data-preview-uji><p class="rekomendasi-eyebrow">SIMULASI ADMINISTRATOR</p><h2 id="preview-uji-title">Uji Pemicu</h2><p>Ubah emisi simulasi untuk melihat rekomendasi yang terpicu. Simulasi ini tidak menyimpan aktivitas.</p><form data-preview-form><label class="ct-label" for="preview-emisi">Emisi simulasi (kg CO2e)</label><input class="ct-isian" id="preview-emisi" type="number" value="44.2" min="0" step="0.1"><button class="ct-tombol ct-tombol--utama" type="submit">Uji Pemicu</button></form><div class="preview-365__hasil" data-preview-hasil aria-live="polite">Masukkan emisi lalu tekan Uji Pemicu.</div></section>
</main>
@endsection
