@extends('layouts.aplikasi-111')

@section('judul', 'Pengguna '.$lencana->name)

@push('aset')
    @vite(['resources/css/gamifikasi-015.css'])
@endpush

@php
    $jumlahTahap = count($lencana->ambangTahap());
    $kembali = route('lencana.index', $lencana->is_active ? [] : ['tab' => 'draf']);
@endphp

@section('isi')
    <x-notifikasi />

    <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
        <div class="ct-lencana-pengguna__kepala">
            @include('gamifikasi.manajemen-lencana-015._medali-015', ['lencana' => $lencana, 'ukuran' => 'kecil'])
            <div>
                <h2 class="text-xl font-bold m-0" style="color: var(--ct-text);">{{ $lencana->name }}</h2>
                <p class="text-sm m-0 mt-1" style="color: var(--ct-text-muted);">
                    {{ $lencana->syaratTerbaca() }}{{ $lencana->memberiBingkai() ? '. Hadiah '.\Illuminate\Support\Str::lower($lencana->bingkaiTerbaca()) : '' }}.
                </p>
                @include('gamifikasi.manajemen-lencana-015._deret-tahap-015', ['lencana' => $lencana])
            </div>
        </div>

        <div class="flex items-center gap-2">
            <x-pelat :varian="$lencana->varianPelatMusim()">{{ $lencana->statusMusimTerbaca() }}</x-pelat>
            <x-tombol varian="sekunder" href="{{ $kembali }}">Kembali</x-tombol>
        </div>
    </div>

    <section aria-labelledby="judul-peraih" class="mb-8">
        <h3 id="judul-peraih" class="ct-lencana-pengguna__judul">Sudah meraih ({{ $peraih->count() }})</h3>

        @if ($peraih->isEmpty())
            <x-kosong pesan="Belum ada yang meraih"
                      subpesan="Lencana diberikan otomatis begitu syaratnya terpenuhi." />
        @else
            <x-tabel :kepala="['Pengguna', 'Diraih']">
                @foreach ($peraih as $baris)
                    <tr>
                        <td data-kolom="Pengguna">
                            <span class="ct-tantangan__judul">{{ $baris->name }}</span>
                            <span class="ct-tantangan__kategori">{{ $baris->email }}</span>
                        </td>
                        <td data-kolom="Diraih">
                            {{ $baris->earned_at
                                ? \Illuminate\Support\Carbon::parse($baris->earned_at)->timezone(\App\Models\Badge015::ZONA)->format('d/m/Y')
                                : '—' }}
                        </td>
                    </tr>
                @endforeach
            </x-tabel>
        @endif
    </section>

    <section aria-labelledby="judul-menuju">
        <h3 id="judul-menuju" class="ct-lencana-pengguna__judul">Sedang menuju ({{ $menuju->count() }})</h3>

        @if ($menuju->isEmpty())
            <x-kosong pesan="Belum ada yang sampai tahap pertama"
                      subpesan="Pengguna masuk daftar ini setelah melewati tahap pertama lencana." />
        @else
            <x-tabel :kepala="['Pengguna', 'Tahap', 'Terakhir naik']">
                @foreach ($menuju as $baris)
                    <tr>
                        <td data-kolom="Pengguna">
                            <span class="ct-tantangan__judul">{{ $baris->name }}</span>
                            <span class="ct-tantangan__kategori">{{ $baris->email }}</span>
                        </td>
                        <td data-kolom="Tahap">
                            <span class="ct-tahap-pengguna">
                                <span class="ct-opsi__logam ct-medali--{{ $lencana->logamTahap((int) $baris->tahap) }}" aria-hidden="true"></span>
                                {{ $lencana->namaTahap((int) $baris->tahap) }} · {{ \App\Models\Badge015::LOGAM[$lencana->logamTahap((int) $baris->tahap)] }}, {{ $baris->tahap }} dari {{ $jumlahTahap }} tahap
                            </span>
                        </td>
                        <td data-kolom="Terakhir naik">
                            {{ $baris->terakhir
                                ? \Illuminate\Support\Carbon::parse($baris->terakhir)->timezone(\App\Models\Badge015::ZONA)->format('d/m/Y')
                                : '—' }}
                        </td>
                    </tr>
                @endforeach
            </x-tabel>
        @endif
    </section>
@endsection
