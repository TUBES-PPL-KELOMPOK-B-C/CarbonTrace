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
                        <div class="ct-tantangan-kartu__kepala">
                            <h3 class="ct-tantangan-kartu__judul">{{ $tantangan->title }}</h3>
                            {{-- Waktunya sekaligus menyebut statusnya: "Sisa" sudah berjalan, "Mulai" belum.
                                 Mendesak tidak hanya ditandai warna, tulisannya ikut berubah. --}}
                            @if ($sisaHari !== null)
                                <span @class(['ct-sisa-waktu', 'ct-sisa-waktu--mendesak' => $sisaHari < 3])>
                                    {{ $sisaHari === 0 ? 'Hari terakhir' : 'Sisa '.$sisaHari.' hari' }}
                                </span>
                            @else
                                <span class="ct-sisa-waktu">{{ $tantangan->mulaiTerbaca() }}</span>
                            @endif
                        </div>
                        <p class="ct-tantangan-kartu__meta">{{ $tantangan->kategoriTerbaca() }} · {{ $tantangan->periodeTerbaca() }}</p>

                        @if ($tantangan->description)
                            <p class="ct-tantangan-kartu__uraian">{{ $tantangan->description }}</p>
                        @endif

                        {{-- Dua angka yang menentukan keputusan ikut: seberapa berat dan apa hadiahnya. --}}
                        <dl class="ct-tantangan-taruhan">
                            <div>
                                <dt>Target turun</dt>
                                <dd>{{ $tantangan->targetTerbaca() }}</dd>
                            </div>
                            <div>
                                <dt>Poin hadiah</dt>
                                <dd>{{ number_format($tantangan->reward_points, 0, ',', '.') }}</dd>
                            </div>
                        </dl>

                        <p class="ct-tantangan-kartu__catatan">
                            {{ $tantangan->jumlah_peserta > 0 ? $tantangan->jumlah_peserta.' orang ikut' : 'Belum ada peserta' }}
                        </p>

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
