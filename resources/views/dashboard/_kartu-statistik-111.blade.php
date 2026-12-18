{{-- Kartu statistik dashboard: label dengan ikon, angka besar, satuan, keterangan kecil (opsional),
     dan batang kemajuan (opsional, persen terpakai). $sorot = kartu utama berwarna hijau penuh.
     Diletakkan di sini, bukan di resources/views/components/, karena folder komponen bersama
     dikelola Front-End Lead; nanti tinggal diganti <x-kartu-statistik>. --}}
@php $kemajuan = $kemajuan ?? null; @endphp
<article class="ds-stat {{ ($sorot ?? false) ? 'ds-stat--sorot' : '' }}">
    <div class="ds-stat__kepala">
        <h2 class="ds-stat__label">{{ $label }}</h2>
        @isset($ikon)
            <span class="ds-stat__ikon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false">{!! $ikon !!}</svg>
            </span>
        @endisset
    </div>
    @if ($gagal ?? false)
        <p class="ds-gagal">Gagal memuat. <a href="{{ route('dashboard.index') }}">Coba lagi</a></p>
    @else
        <p class="ds-stat__angka">{{ $angka }} <span class="ds-stat__satuan">{{ $satuan }}</span></p>
        @if ($kemajuan !== null)
            @php $persen = (int) round(max(0, $kemajuan)); @endphp
            <div class="ds-stat__batang {{ $persen > 100 ? 'ds-stat__batang--lewat' : '' }}" role="progressbar"
                 aria-label="Kuota target terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min($persen, 100) }}"
                 aria-valuetext="{{ $persen }} persen terpakai">
                <span style="width: {{ min($persen, 100) }}%"></span>
            </div>
        @endif
        @isset($keterangan)
            <p class="ds-stat__ket">{{ $keterangan }}</p>
        @endisset
    @endif
</article>
