{{-- PBI-13: medali rakitan. Bentuk dan logam dari lencana (Badge015::kelasMedali), ikon garis
     dari _ikon-lencana-015. Digambar dengan CSS (clip-path + gradien), tanpa SVG ber-id, jadi
     boleh muncul berkali-kali di satu halaman.
     Dipanggil: @include('gamifikasi.manajemen-lencana-015._medali-015', [
         'lencana' => $lencana, 'ukuran' => 'sedang', 'terkunci' => false, 'tahap' => null, 'kelas' => ''])
     ukuran: mikro (28px), kecil (40px, tabel), sedang (64px, galeri), besar (88px, pratinjau formulir).
     tahap: null = rupa lencana penuh (logam tahap terakhir); angka = logam tahap itu.
     tanpaIkon: true = siluet polos, misalnya di pilihan bentuk formulir admin. --}}
@php
    $ukuran = $ukuran ?? 'sedang';
    $terkunci = $terkunci ?? false;
    $kelas = $kelas ?? '';
    $tahap = $tahap ?? null;
    $tanpaIkon = $tanpaIkon ?? false;
    $berkilau = ! $terkunci && $tahap === null && ($lencana?->memberiBingkai() ?? false);
@endphp

<span @class([
        'ct-medali',
        'ct-medali--'.$ukuran,
        $lencana ? $lencana->kelasMedali($tahap) : 'ct-medali--bulat ct-medali--zamrud',
        'ct-medali--terkunci' => $terkunci,
        'ct-medali--berkilau' => $berkilau,
        $kelas,
    ])
    aria-hidden="true">
    <span class="ct-medali__logam"></span>
    <span class="ct-medali__dalam"></span>
    @unless ($tanpaIkon)
        <span class="ct-medali__ikon">
            @include('gamifikasi.manajemen-lencana-015._ikon-lencana-015', ['nama' => $lencana?->icon ?? 'bintang'])
        </span>
    @endunless
    @if ($terkunci)
        <span class="ct-lencana__gembok">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>
            </svg>
        </span>
    @endif
</span>
