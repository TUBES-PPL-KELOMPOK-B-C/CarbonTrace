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

    {{-- Laporan dampak: hanya untuk tantangan yang sudah berakhir. --}}
    @if ($dampak)
        <section class="ct-dampak" aria-labelledby="judul-dampak">
            <h3 id="judul-dampak" class="ct-dampak__judul">Hasil tantangan</h3>

            @if (! $dampak['dinilai'])
                <p class="ct-catatan">
                    Tantangan ini dibatalkan admin, jadi pesertanya tidak dinilai lulus atau gagal.
                    {{ number_format($dampak['poin_dibayar'], 0, ',', '.') }} poin yang sudah diterima peserta sebelum dibatalkan tetap menjadi milik mereka.
                </p>
            @else
                <div class="ct-dampak__kisi">
                    <x-kartu-statistik label="Peserta lulus"
                        :angka="$dampak['lulus'].' dari '.($dampak['lulus'] + $dampak['gagal'])"
                        :satuan="$dampak['persen_lulus'] !== null ? '('.$dampak['persen_lulus'].'%)' : ''" />
                    <x-kartu-statistik :label="$dampak['kg_bersih'] < 0 ? 'Emisi bertambah' : 'Emisi terpangkas'"
                        :angka="$dampak['kg_terhitung'] > 0
                            ? rtrim(rtrim(number_format(abs($dampak['kg_bersih']), 1, ',', '.'), '0'), ',')
                            : '—'"
                        satuan="kg CO2e" />
                    <x-kartu-statistik label="Poin hadiah dibayar"
                        :angka="number_format($dampak['poin_dibayar'], 0, ',', '.')" satuan="poin" />
                    <x-kartu-statistik label="Mengundurkan diri" :angka="(string) $dampak['mundur']" satuan="orang" />
                </div>

                <p class="ct-catatan">
                    Cara menghitung emisi: untuk tiap peserta, rata-rata emisi hariannya sebelum ikut
                    dikurangi rata-rata hariannya selama tantangan, lalu dikali jumlah hari ia ikut.
                    Hasil semua peserta dijumlahkan, termasuk yang emisinya justru naik.
                    @php
                        $belumDihitung = array_filter([
                            $dampak['tanpa_pembanding'] > 0
                                ? $dampak['tanpa_pembanding'].' peserta belum punya catatan sebelum ikut sebagai pembanding'
                                : null,
                            $dampak['tanpa_catatan'] > 0
                                ? $dampak['tanpa_catatan'].' peserta tidak mencatat kegiatan selama tantangan'
                                : null,
                        ]);
                    @endphp
                    @if ($belumDihitung)
                        <br>Belum ikut dihitung: {{ implode('; ', $belumDihitung) }}.
                    @endif
                </p>
            @endif
        </section>
    @endif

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
