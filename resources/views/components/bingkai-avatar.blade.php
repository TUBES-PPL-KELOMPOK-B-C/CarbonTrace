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
    @once
        @vite(['resources/css/bingkai-avatar-015.css'])
    @endonce
    <span {{ $attributes->merge(['class' => 'ct-bingkai ct-bingkai--'.$ukuran.' ct-bingkai--'.($lencanaBingkai->metal ?: 'zamrud')]) }}
          data-bingkai="{{ $lencanaBingkai->id }}"
          title="Bingkai lencana {{ $lencanaBingkai->name }}">
        {{ $slot }}
        <span class="ct-bingkai__lencana {{ $lencanaBingkai->kelasMedali() }}" aria-hidden="true">
            @include('gamifikasi.manajemen-lencana-015._ikon-lencana-015', ['nama' => $lencanaBingkai->icon])
        </span>
        <span class="sr-only">Memakai bingkai lencana {{ $lencanaBingkai->name }}</span>
    </span>
@else
    {{ $slot }}
@endif
