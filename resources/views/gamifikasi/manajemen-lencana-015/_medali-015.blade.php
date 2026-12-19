{{-- PBI-13: medali rakitan berupa pita kain bordir. Ujung bawah pita dari kolom shape
     (Badge015::BENTUK), warna kain dari logam tahap, ikon garis dari _ikon-lencana-015 yang
     digambar seperti bordiran benang. Digambar dengan CSS (clip-path + gradien) dan SVG tanpa id,
     jadi boleh muncul berkali-kali di satu halaman.
     Dipanggil: @include('gamifikasi.manajemen-lencana-015._medali-015', [
         'lencana' => $lencana, 'ukuran' => 'sedang', 'terkunci' => false, 'tahap' => null, 'kelas' => ''])
     ukuran (lebar pita; tingginya 1,625 kali): mikro (18px), kecil (28px, tabel admin),
     sedang (48px, baris galeri dan pengumuman lencana baru), besar (64px, rak galeri dan
     pratinjau formulir).
     tahap: null = rupa lencana penuh (logam tahap terakhir); angka = logam tahap itu.
     tanpaIkon: true = pita polos, misalnya di pilihan bentuk formulir admin. --}}
@php
    $ukuran = $ukuran ?? 'sedang';
    $terkunci = $terkunci ?? false;
    $kelas = $kelas ?? '';
    $tahap = $tahap ?? null;
    $tanpaIkon = $tanpaIkon ?? false;
    $berkilau = ! $terkunci && $tahap === null && ($lencana?->memberiBingkai() ?? false);
    // Angin acak per medali: lama ayunan, lama riak kain, titik mulai keduanya, besar sudut, dan
    // arah awal diundi tiap kali medali digambar, jadi medali yang bersebelahan tidak pernah
    // bergoyang serempak. Ayunan dan riak sengaja berbeda lamanya supaya gabungannya tidak
    // berulang dengan pola yang sama.
    $angin = sprintf(
        '--g015-angin-durasi: %.2fs; --g015-angin-tunda: -%.2fs; --g015-angin-riak: %.2fs; '
            .'--g015-angin-riak-tunda: -%.2fs; --g015-angin-sudut: %.2fdeg; --g015-angin-arah: %d',
        mt_rand(220, 340) / 100,
        mt_rand(0, 340) / 100,
        mt_rand(150, 260) / 100,
        mt_rand(0, 260) / 100,
        mt_rand(120, 260) / 100,
        mt_rand(0, 1) ? 1 : -1,
    );
    // Jeda acak animasi gulungan (kelas ct-medali--gulung), supaya medali tidak terbuka serempak.
    $tundaBuka = sprintf('--g015-buka-tunda: %.2fs', mt_rand(10, 55) / 100);
@endphp

<span @class([
        'ct-medali',
        'ct-medali--'.$ukuran,
        $lencana ? $lencana->kelasMedali($tahap) : 'ct-medali--runcing ct-medali--zamrud',
        'ct-medali--terkunci' => $terkunci,
        'ct-medali--berkilau' => $berkilau,
        $kelas,
    ])
    style="{{ $tundaBuka }}"
    aria-hidden="true">
    {{-- Bagian kain (kain, jahitan, ikon bordir) berayun tertiup angin dari bawah gesper;
         gesper dan gembok di luar pembungkus ini, jadi tetap diam. --}}
    <span class="ct-medali__ayun" style="{{ $angin }}">
        <span class="ct-medali__kain"></span>
        {{-- Jahitan tepi: satu jalur per bentuk ujung; CSS hanya menampilkan jalur bentuk yang
             sedang dipakai, sehingga pratinjau formulir cukup mengganti kelas bentuknya. --}}
        <svg class="ct-medali__jahit" viewBox="0 0 64 104" preserveAspectRatio="none" focusable="false" aria-hidden="true">
            <path data-ujung="runcing" d="M5.5 9H58.5V78L32 97L5.5 78Z"/>
            <path data-ujung="datar" d="M5.5 9H58.5V98H5.5Z"/>
            <path data-ujung="lengkung" d="M5.5 9H58.5V80A26.5 18 0 0 1 5.5 80Z"/>
            <path data-ujung="walet" d="M5.5 9H58.5V95L32 79L5.5 95Z"/>
            <path data-ujung="zigzag" d="M5.5 9H58.5V96L48 85L32 97L16 85L5.5 96Z"/>
        </svg>
        @unless ($tanpaIkon)
            <span class="ct-medali__ikon">
                @include('gamifikasi.manajemen-lencana-015._ikon-lencana-015', ['nama' => $lencana?->icon ?? 'bintang'])
            </span>
        @endunless
    </span>
    <span class="ct-medali__gesper"></span>
    @if ($terkunci)
        <span class="ct-lencana__gembok">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>
            </svg>
        </span>
    @endif
</span>
