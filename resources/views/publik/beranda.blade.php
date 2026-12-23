@extends('layouts.publik-022')

@section('judul', 'CarbonTrace — Platform Pelacakan dan Pemangkasan Jejak Karbon Harian')

@section('isi')
    <a href="{{ route('demo.presentasi') }}" class="lp-titik-pintasan" aria-label="Buka pratinjau cepat CarbonTrace"></a>
    <style>
        .lp-titik-pintasan {
            position: fixed;
            top: 12px;
            right: 12px;
            z-index: 95;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #A3E635;
            box-shadow: 0 0 8px rgb(163 230 53 / .88), 0 0 18px rgb(16 185 129 / .48);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .lp-titik-pintasan:hover {
            transform: scale(1.4);
            box-shadow: 0 0 12px rgb(163 230 53 / 1), 0 0 24px rgb(16 185 129 / .8);
        }
    </style>
    <x-notifikasi />
    @include('publik.beranda._latar-022')
    @include('publik.beranda._navbar-022')

    <main>
        @include('publik.beranda._hero-022')
        @include('publik.beranda._masalah-022')
        @include('publik.beranda._cara-kerja-022')
        @include('publik.beranda._fitur-022')
        @include('publik.beranda._pratinjau-022')
        @include('publik.beranda._angka-022')
        @include('publik.beranda._edukasi-022')
        @include('publik.beranda._cta-022')
    </main>

    @include('publik.beranda._footer-022')
@endsection
