{{-- PBI-13: satu baris tahap di formulir lencana: nomor, angka, satuan, lima pilihan logam, dan
     tombol hapus. $nomor berbasis 0 (atau "__N__" di <template>, diganti JavaScript); yang
     dibacakan dan ditampilkan nomor berbasis 1. $terkunci membuat angkanya hanya-baca.
     Dipanggil dari form.blade.php. --}}
@php
    $tampil = is_int($nomor) ? $nomor + 1 : '__M__';
    $id = $awalan.'tiers-'.$nomor;
@endphp

<li class="ct-tahap__baris" data-tahap-baris>
    <span class="ct-tahap__nomor" aria-hidden="true" data-tahap-nomor>{{ $tampil }}</span>

    <div class="ct-tahap__angka">
        <label class="sr-only" for="{{ $id }}-ambang" data-tahap-label>Angka tahap {{ $tampil }}</label>
        <input type="text" inputmode="decimal" class="ct-isian @if ($galatAmbang) border-rose-500 @endif"
               name="tiers[{{ $nomor }}][ambang]" id="{{ $id }}-ambang" value="{{ $ambang }}"
               @if ($contoh !== '') placeholder="{{ $contoh }}" @endif
               aria-invalid="{{ $galatAmbang ? 'true' : 'false' }}"
               @if ($galatAmbang) aria-describedby="{{ $id }}-galat" @endif
               @if ($terkunci) readonly @endif
               required data-tahap-ambang>
        <span class="ct-tahap__satuan" data-tahap-satuan aria-hidden="true">{{ $satuan }}</span>
    </div>

    <div class="ct-tahap__logam" role="radiogroup" aria-label="Warna logam tahap {{ $tampil }}" data-tahap-logam>
        @foreach (\App\Models\Badge015::LOGAM as $kunci => $label)
            <label class="ct-tahap__warna" for="{{ $id }}-logam-{{ $kunci }}" title="{{ $label }}">
                <input type="radio" name="tiers[{{ $nomor }}][logam]" value="{{ $kunci }}"
                       id="{{ $id }}-logam-{{ $kunci }}" aria-label="{{ $label }}" @checked($logam === $kunci)>
                <span class="ct-opsi__logam ct-medali--{{ $kunci }}" aria-hidden="true"></span>
            </label>
        @endforeach
    </div>

    @unless ($terkunci)
        <button type="button" class="ct-tahap__hapus" data-hapus-tahap aria-label="Hapus tahap {{ $tampil }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    @endunless

    @if ($galatAmbang || $galatLogam)
        <span class="ct-galat ct-tahap__galat" id="{{ $id }}-galat" role="alert">{{ $galatAmbang ?: $galatLogam }}</span>
    @endif
</li>
