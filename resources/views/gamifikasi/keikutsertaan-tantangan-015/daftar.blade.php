@extends('layouts.aplikasi-111')

@section('judul', 'Tantangan')

@push('aset')
    @vite(['resources/css/gamifikasi-015.css'])
@endpush

@section('isi')
    <x-notifikasi />

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <p class="text-sm m-0" style="color: var(--ct-text-muted); max-width: 56ch;">
            Ikut tantangan, lalu catat aktivitasmu seperti biasa. Kemajuanmu dihitung dari penurunan
            emisi harian dibanding kebiasaanmu sebelum ikut — bukan dari angka yang kamu isi sendiri.
        </p>
        <x-tombol varian="sekunder" href="{{ route('ikut.index') }}">Tantangan Saya</x-tombol>
    </div>

    @if ($daftar->isEmpty())
        <x-kosong pesan="Belum ada tantangan yang bisa diikuti"
                  subpesan="Tantangan dibuat oleh pengelola. Begitu ada yang dibuka, kartunya muncul di sini." />
    @else
        <ul class="ct-tantangan-kisi" role="list">
            @foreach ($daftar as $tantangan)
                @php
                    $ikut = $keikutsertaan->get($tantangan->id);
                    $sedangDiikuti = $ikut && ! $ikut->mundur();
                    $sisaHari = $tantangan->status() === 'berjalan'
                        ? (int) \App\Models\Challenge015::hariIni()->diffInDays(
                            \Carbon\CarbonImmutable::parse($tantangan->end_date->toDateString()), false)
                        : null;
                @endphp

                <li>
                    <x-kartu class="ct-tantangan-kartu">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="ct-kartu__judul mb-1">{{ $tantangan->title }}</h3>
                                <p class="ct-tantangan__kategori m-0">{{ $tantangan->kategori->name ?? 'Kategori kosong' }}</p>
                            </div>
                            <x-pelat :varian="$tantangan->varianPelat()">{{ $tantangan->statusTerbaca() }}</x-pelat>
                        </div>

                        @if ($tantangan->description)
                            <p class="text-sm mt-3 mb-0" style="color: var(--ct-text-muted);">{{ $tantangan->description }}</p>
                        @endif

                        <dl class="ct-tantangan-rincian">
                            <div>
                                <dt>Periode</dt>
                                <dd>{{ $tantangan->periodeTerbaca() }}</dd>
                            </div>
                            <div>
                                <dt>Target turun</dt>
                                <dd>{{ $tantangan->targetTerbaca() }}</dd>
                            </div>
                            <div>
                                <dt>Poin hadiah</dt>
                                <dd>{{ number_format($tantangan->reward_points, 0, ',', '.') }}</dd>
                            </div>
                            <div>
                                <dt>Peserta</dt>
                                <dd>{{ $tantangan->jumlah_peserta }} orang</dd>
                            </div>
                        </dl>

                        {{-- Sisa waktu tidak hanya ditandai warna: tulisannya ikut berubah, supaya
                             terbaca juga oleh yang tidak membedakan warna. --}}
                        @if ($sisaHari !== null)
                            <p class="ct-sisa-waktu @if ($sisaHari < 3) ct-sisa-waktu--mendesak @endif">
                                {{ $sisaHari === 0 ? 'Hari terakhir' : 'Sisa '.$sisaHari.' hari' }}
                            </p>
                        @else
                            <p class="ct-sisa-waktu">Mulai dalam {{ $tantangan->sisaHariMulai() }} hari</p>
                        @endif

                        <div class="ct-tantangan-kartu__aksi" aria-live="polite">
                            @if ($sedangDiikuti)
                                <x-tombol varian="sekunder" href="{{ route('ikut.index') }}">Sedang Diikuti</x-tombol>
                            @else
                                <form method="POST" action="{{ route('ikut.store', $tantangan) }}">
                                    @csrf
                                    <x-tombol varian="utama" tipe="submit" class="ct-tombol-penuh">
                                        {{ $ikut ? 'Ikuti Lagi' : 'Ikuti' }}
                                    </x-tombol>
                                </form>
                            @endif
                        </div>

                        {{-- Galat pendaftaran dikembalikan sebagai galat bernama "tantangan". --}}
                        @error('tantangan')
                            <p class="ct-galat mt-2" role="alert">{{ $message }}</p>
                        @enderror
                    </x-kartu>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
