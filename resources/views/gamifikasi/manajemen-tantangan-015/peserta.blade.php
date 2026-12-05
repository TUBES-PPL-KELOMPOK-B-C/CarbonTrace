@extends('layouts.aplikasi-111')

@section('judul', 'Peserta '.$tantangan->title)

@push('aset')
    @vite(['resources/css/gamifikasi-015.css'])
@endpush

@section('isi')
    <x-notifikasi />

    <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
        <div>
            <h2 class="text-xl font-bold m-0" style="color: var(--ct-text);">{{ $tantangan->title }}</h2>
            <p class="text-sm m-0 mt-1" style="color: var(--ct-text-muted);">
                {{ $tantangan->kategori->name ?? 'Kategori kosong' }} ·
                {{ $tantangan->periodeTerbaca() }} ·
                {{ $tantangan->garisWaktuTerbaca() }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <x-pelat :varian="$tantangan->varianPelat()">{{ $tantangan->statusTerbaca() }}</x-pelat>
            <x-tombol varian="sekunder" href="{{ route('tantangan.index', ['tab' => $tantangan->status()]) }}">
                Kembali
            </x-tombol>
        </div>
    </div>

    @if ($daftar->isEmpty())
        <x-kosong pesan="Belum ada peserta"
                  subpesan="Keikutsertaan dicatat saat pengguna menekan ikut pada halaman tantangan." />
    @else
        <x-tabel :kepala="['Peserta', 'Bergabung', 'Kemajuan', 'Status']">
            @foreach ($daftar as $peserta)
                <tr>
                    <td data-kolom="Peserta">
                        <span class="ct-tantangan__judul">{{ $peserta->name }}</span>
                        <span class="ct-tantangan__kategori">{{ $peserta->email }}</span>
                    </td>
                    <td data-kolom="Bergabung">
                        {{-- Pivot tabel challenge_user tidak punya casts, jadi tanggalnya masih berupa teks. --}}
                        {{ $peserta->pivot->joined_at
                            ? \Illuminate\Support\Carbon::parse($peserta->pivot->joined_at)
                                ->timezone(\App\Models\Challenge015::ZONA)->format('d/m/Y')
                            : '—' }}
                    </td>
                    <td data-kolom="Kemajuan" class="angka">
                        {{ rtrim(rtrim(number_format((float) $peserta->pivot->progress, 2, ',', '.'), '0'), ',') }}%
                    </td>
                    <td data-kolom="Status">
                        <x-pelat :varian="match ($peserta->pivot->status) {
                            'selesai' => 'aman',
                            'berjalan', 'aktif' => 'hampir',
                            'gagal' => 'terlampaui',
                            default => 'netral',
                        }">
                            {{ \Illuminate\Support\Str::ucfirst($peserta->pivot->status) }}
                        </x-pelat>
                    </td>
                </tr>
            @endforeach
        </x-tabel>
    @endif
@endsection
