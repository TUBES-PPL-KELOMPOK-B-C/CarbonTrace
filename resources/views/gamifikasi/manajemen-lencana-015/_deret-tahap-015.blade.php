{{-- PBI-13: deretan tahap lencana, satu cip per tahap berisi warna logam dan angkanya:
     (perunggu) 300 · (perak) 500 · (emas) 1.000 poin. Dipakai tabel admin dan halaman pengguna.
     $sampai (opsional): tahap yang sudah dicapai; tahap sesudahnya diredupkan.
     Dipanggil: @include('gamifikasi.manajemen-lencana-015._deret-tahap-015', ['lencana' => $lencana]) --}}
@php
    $tahapan = $lencana->tahapan();
    $sampai = $sampai ?? null;
@endphp

<ol class="ct-deret-tahap" role="list"
    aria-label="Tahap: {{ collect($tahapan)->map(fn ($t) => \App\Models\Badge015::LOGAM[$t['logam']].' '.$lencana->angkaDenganSatuan($t['ambang']))->implode(', ') }}">
    @foreach ($tahapan as $i => $tahap)
        <li @class(['ct-deret-tahap__cip', 'ct-deret-tahap__cip--belum' => $sampai !== null && $i >= $sampai])
            title="Tahap {{ $i + 1 }}: {{ \App\Models\Badge015::LOGAM[$tahap['logam']] }}" aria-hidden="true">
            <span class="ct-opsi__logam ct-medali--{{ $tahap['logam'] }}"></span>
            {{ $loop->last ? $lencana->angkaDenganSatuan($tahap['ambang']) : $lencana->angkaTerbaca($tahap['ambang']) }}
        </li>
    @endforeach
</ol>
