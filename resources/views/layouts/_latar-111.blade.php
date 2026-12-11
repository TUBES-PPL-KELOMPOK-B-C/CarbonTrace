{{-- Latar semua halaman setelah masuk: tekstur gelombang air hijau zamrud (latar-air-111.jpg)
     yang dirender dengan shader WebGL GPU (riak & gelombang cair organik per-piksel,
     warna asli dipertahankan, tetap mulus 120fps saat gulir).
     Fallback statis langsung tampil bila WebGL tidak aktif atau prefers-reduced-motion menyala. --}}
<div class="ap-latar" aria-hidden="true" data-latar-air="{{ asset('images/latar-air-111.jpg') }}">
    <div class="ap-latar__cadangan" style="background-image: url('{{ asset('images/latar-air-111.jpg') }}')"></div>
    <canvas class="ap-latar__kanvas" data-latar-kanvas></canvas>
</div>
