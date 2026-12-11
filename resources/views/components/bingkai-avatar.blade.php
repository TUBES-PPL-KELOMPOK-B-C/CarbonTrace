{{-- Milik PBI-13 Man-015 (Modul Gamifikasi): bingkai profil hadiah lencana.

     Membungkus avatar yang sudah ada tanpa mengubah isinya:
         <x-bingkai-avatar :pengguna="$pengguna" ukuran="kecil">
             ...markup avatar lama...
         </x-bingkai-avatar>

     Tanpa bingkai aktif, komponen ini hanya mengeluarkan isinya apa adanya, jadi halaman yang
     memakainya tampil identik bagi pengguna yang belum memakai bingkai.
     ukuran: kecil (bilah atas), sedang (papan peringkat), besar (profil).
     $bingkai boleh dikirim langsung (hasil BingkaiAvatar015::untukBanyak) supaya baris papan
     peringkat tidak memicu satu kueri per baris. --}}
@props([
    'pengguna' => null,
    'bingkai' => false,
    'ukuran' => 'kecil',
])

@php
    $lencanaBingkai = $bingkai !== false
        ? $bingkai
        : ($pengguna ? app(\App\Services\BingkaiAvatar015::class)->untuk($pengguna) : null);
@endphp

@if ($lencanaBingkai)
    {{-- CSS bingkai masuk ke <head> lewat @stack('aset') di layout, sekali per halaman. Isi
         papan peringkat yang dimuat ulang lewat AJAX tidak butuh ini, karena halamannya sudah
         memuat CSS yang sama di head-nya sendiri. --}}
    @pushOnce('aset')
        @vite(['resources/css/bingkai-avatar-015.css'])
    @endPushOnce
    {{-- Bingkai bergaya bingkai avatar game (_bingkai-svg-015), berwarna logam tahap terakhir.
         Template musiman (Badge015::BINGKAI_MUSIMAN) membawa palet dan ornamennya sendiri. --}}
    <span {{ $attributes->merge(['class' => 'ct-bingkai ct-bingkai--'.$ukuran
              .' ct-bingkai--'.$lencanaBingkai->logamTahap()
              .' ct-bingkai--'.($lencanaBingkai->frame_style ?: 'cincin')]) }}
          data-bingkai="{{ $lencanaBingkai->id }}"
          title="Bingkai lencana {{ $lencanaBingkai->name }}">
        {{ $slot }}
        @include('gamifikasi.manajemen-lencana-015._bingkai-svg-015', ['gaya' => $lencanaBingkai->frame_style ?: 'cincin'])
        <span class="sr-only">Memakai bingkai lencana {{ $lencanaBingkai->name }}</span>
    </span>
@else
    {{ $slot }}
@endif
