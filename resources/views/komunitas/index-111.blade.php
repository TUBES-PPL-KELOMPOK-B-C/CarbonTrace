{{-- KF-27 Statistik Dampak Komunitas (fitur pendukung, Alvin-111). Halaman publik, hanya angka gabungan. --}}
@extends('layouts.publik-022')

@section('judul', 'Dampak Komunitas — CarbonTrace')
@section('deskripsi', 'Angka gabungan emisi yang dipangkas bersama oleh pengguna CarbonTrace, tanpa nama siapa pun.')
@section('kelas-body', 'lp-kal-halaman')

@push('aset')
    @vite(['resources/css/komunitas-111.css', 'resources/js/statistik-komunitas-111.js'])
@endpush

@section('isi')
    @include('publik.beranda._latar-022')
    @include('publik.beranda._navbar-022')

    <main class="lp-bagian km">
        <div class="km__wadah">
            <header class="lp-kepala lp-kepala--tengah km__kepala">
                <p class="lp-label">DAMPAK KOMUNITAS</p>
                <h1 class="lp-judul-bagian">Jejak yang dipangkas bersama</h1>
                <p class="km__sub">Satu catatan memang kecil. Dijumlahkan dari seluruh pengguna, hasilnya mulai terasa.</p>
            </header>

            <section aria-labelledby="km-angka-judul">
                <h2 class="sk-baca" id="km-angka-judul">Angka gabungan komunitas</h2>
                <x-statistik-komunitas-111 :statistik="$statistik" id="km" />
            </section>

            <section class="km-cara" aria-labelledby="km-cara-judul">
                <h2 class="km-cara__judul" id="km-cara-judul">Dari mana angka ini?</h2>
                <ul class="km-cara__kisi">
                    <li class="km-cara__butir">
                        <h3>Emisi dipangkas</h3>
                        <p>Selisih emisi harian peserta tantangan dibanding kebiasaannya sebelum ikut, dikali hari yang sudah berjalan. Yang emisinya naik dihitung nol.</p>
                    </li>
                    <li class="km-cara__butir">
                        <h3>Pengguna aktif</h3>
                        <p>Akun aktif yang mencatat aktivitas atau mendapat poin dalam 30 hari terakhir. Akun nonaktif tidak ikut dihitung.</p>
                    </li>
                    <li class="km-cara__butir">
                        <h3>Tantangan selesai</h3>
                        <p>Jumlah keikutsertaan tantangan yang berakhir dengan target penurunan tercapai.</p>
                    </li>
                    <li class="km-cara__butir">
                        <h3>Setara pohon</h3>
                        <p>Emisi yang dipangkas dibagi {{ number_format(\App\Services\RingkasanKomunitas111::KG_PER_POHON, 0, ',', '.') }} kg, kira-kira serapan satu pohon dewasa selama setahun.</p>
                    </li>
                </ul>
            </section>

            <section class="km-ajak" aria-labelledby="km-ajak-judul">
                <div>
                    <h2 id="km-ajak-judul">Ikut menambah angkanya</h2>
                    <p>Catat aktivitas harianmu dan ikuti tantangan untuk memangkas emisi.</p>
                </div>
                @auth
                    <a href="{{ route('dashboard.index') }}" class="ct-tombol ct-tombol--utama">Buka Dashboard</a>
                @else
                    <a href="{{ route('auth.daftar') }}" class="ct-tombol ct-tombol--utama">Daftar Gratis</a>
                @endauth
            </section>
        </div>
    </main>

    @include('publik.beranda._footer-022')
@endsection
