{{-- KF-27 Statistik Dampak Komunitas (fitur pendukung, Alvin-111). Dipakai halaman /komunitas dan
     bagian Angka di beranda. $statistik dari RingkasanKomunitas111::tersimpan(): null berarti cache
     masih kosong, jadi kerangka tampil dan resources/js/statistik-komunitas-111.js memanggil API.
     Angka lengkap selalu ada di markup (span .sk-baca untuk pembaca layar); hitung naik hanya
     lapisan tampilan di span aria-hidden. Tidak ada nama pengguna di komponen ini. --}}
@props(['statistik' => null, 'id' => 'sk'])

@php
    $R = \App\Services\RingkasanKomunitas111::class;

    $ada = is_array($statistik);
    $basi = $ada && ($statistik['basi'] ?? false);
    $kosong = $ada && $R::kosong($statistik);
    $format = fn (float|int $n, int $d) => number_format($n, $d, ',', '.');

    // [kunci, keterangan, desimal, satuan untuk pembaca layar, lebar kerangka, ikon]
    $butir = [
        ['total_penurunan', 'kg CO2e emisi dipangkas bersama', 1, 'kg CO2e', '6.5ch',
            '<path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14Z"/><path d="M5 19 13 11"/>'],
        ['pengguna_aktif', 'pengguna aktif dalam 30 hari', 0, 'pengguna', '3.5ch',
            '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c.8-3.6 3.2-5.5 6-5.5s5.2 1.9 6 5.5"/><path d="M16 4.6a3.2 3.2 0 0 1 0 6.2M18 14.8c1.6.7 2.6 2.4 3 5.2"/>'],
        ['tantangan_selesai', 'tantangan diselesaikan', 0, 'tantangan', '3.5ch',
            '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0Z"/><path d="M7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/>'],
        ['pohon', 'pohon setara serapan setahun', 0, 'pohon', '3.5ch',
            '<path d="M12 3 6 11h3l-4 6h14l-4-6h3Z"/><path d="M12 17v4"/>'],
    ];

    if ($ada) {
        $waktu = $basi
            ? 'Data per '.$R::waktuLalu($statistik['diperbarui']).'.'
            : 'Diperbarui '.$R::waktuLalu($statistik['diperbarui']).', dihitung ulang tiap jam.';
    }
@endphp

<div {{ $attributes->class(['sk', 'sk--memuat' => ! $ada, 'sk--basi' => $basi, 'sk--kosong' => $kosong]) }}
     data-statistik-komunitas
     data-api="{{ route('komunitas.data') }}"
     data-muat="{{ ! $ada || $basi ? '1' : '0' }}"
     data-diperbarui="{{ $ada ? $statistik['diperbarui'] : '' }}"
     aria-busy="{{ $ada ? 'false' : 'true' }}">

    <dl class="sk-kisi">
        @foreach ($butir as [$kunci, $ket, $desimal, $satuan, $lebar, $ikon])
            @php $nilai = $ada ? (float) $statistik[$kunci] : null; @endphp
            <div class="sk-butir sk-butir--{{ str_replace('_', '-', $kunci) }}">
                <dt class="sk-ket" id="{{ $id }}-{{ $kunci }}">
                    <svg class="sk-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $ikon !!}</svg>
                    <span>{{ $ket }}</span>
                </dt>
                <dd class="sk-nilai ct-angka-besar" data-sk-nilai="{{ $kunci }}" data-desimal="{{ $desimal }}" data-satuan="{{ $satuan }}" style="--sk-lebar: {{ $lebar }}">
                    <span class="sk-baca" data-sk-baca>{{ $ada ? $format($nilai, $desimal).' '.$satuan : 'Memuat' }}</span>
                    <span class="sk-tampil" aria-hidden="true" data-sk-tampil @if ($ada) data-nilai="{{ $nilai }}" @endif>{{ $ada ? $format($nilai, $desimal) : '' }}</span>
                    <span class="ct-kerangka sk-kerangka" aria-hidden="true"></span>
                </dd>
            </div>
        @endforeach
    </dl>

    <p class="sk-banding" data-sk-banding @unless ($ada) hidden @endunless>
        <svg class="sk-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3 6 11h3l-4 6h14l-4-6h3Z"/><path d="M12 17v4"/></svg>
        <span data-sk-banding-teks>{{ $ada ? $statistik['perbandingan'] : '' }}</span>
    </p>

    <p class="sk-kosong-teks" data-sk-kosong @unless ($kosong) hidden @endunless>Angka akan tumbuh seiring pengguna mencatat.</p>

    <div class="sk-galat" data-sk-galat role="alert" hidden>
        <p data-sk-galat-teks>Statistik komunitas belum bisa dimuat.</p>
        <button type="button" class="ct-tombol ct-tombol--sekunder" data-sk-coba>Coba lagi</button>
    </div>

    <p class="ct-catatan sk-catatan">
        <svg class="sk-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3 5 6v5c0 4.5 3 8.3 7 10 4-1.7 7-5.5 7-10V6Z"/><path d="m9 12 2 2 4-4"/></svg>
        <span>Data gabungan seluruh pengguna, tanpa nama siapa pun.</span>
        <span class="sk-waktu" data-sk-waktu>{{ $waktu ?? '' }}</span>
    </p>
</div>
