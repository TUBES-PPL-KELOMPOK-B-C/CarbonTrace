@extends('layouts.aplikasi-111')

@section('judul', 'Dashboard')

@push('aset')
    @vite(['resources/css/dashboard-111.css', 'resources/js/grafik-tren-111.js'])
@endpush

@use('App\Services\PerhitunganEmisi111')

@php
    $kg = fn (float $n) => PerhitunganEmisi111::angka($n, 2, true);
    $gagal = fn ($bagian) => is_array($bagian) && isset($bagian['gagal']);

    // Tujuan tombol "Catat Aktivitas" dan "Tetapkan Target": aktif begitu halaman pemiliknya ada.
    $ruteCatat = Route::has('aktivitas.create') ? route('aktivitas.create') : null;
    $ruteTarget = Route::has('target.index') ? route('target.index') : null;

    ['emisi' => $emisi, 'target' => $target, 'poin' => $poin, 'terbaru' => $terbaru, 'pengumuman' => $pengumuman] = $ringkasan;

    // Nama depan untuk salam; nama dengan spasi di depan tidak membuat salamnya kosong
    $namaSapa = (string) \Illuminate\Support\Str::of($pengguna->name)->trim()->before(' ');

    // Salam mengikuti jam di Jakarta
    $sekarang = now('Asia/Jakarta');
    $salam = match (true) {
        $sekarang->hour >= 4 && $sekarang->hour < 11 => 'Selamat pagi',
        $sekarang->hour >= 11 && $sekarang->hour < 15 => 'Selamat siang',
        $sekarang->hour >= 15 && $sekarang->hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };

    // Ikon kartu statistik (garis 24x24, gaya sama dengan ikon sidebar)
    $ikonKartu = [
        'hari' => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4"/>',
        'bulan' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'target' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r=".8"/>',
        'poin' => '<path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14Z"/><path d="m5 19 8-8"/>',
    ];
@endphp

@section('isi')
<div class="ds">
    {{-- Pesan dari halaman lain yang mengalihkan ke sini (mis. serah terima admin, kuis awal dilewati) --}}
    <x-notifikasi />


    <header class="ds-kepala">
        <p class="ds-kepala__tanggal">{{ $sekarang->locale('id')->translatedFormat('l, j F Y') }}</p>
        <h2 class="ds-kepala__judul">{{ $salam }}, {{ $namaSapa }}</h2>
        <p class="ds-kepala__teks">Ini ringkasan jejak karbonmu. Pantau emisi hari ini, jaga targetmu, dan lihat perkembangannya.</p>
    </header>

    {{-- Pengumuman terbaru yang sedang berlaku (PBI-18) --}}
    @if (is_object($pengumuman))
        <aside class="ds-umum" aria-label="Pengumuman">
            <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 10v4h3l6 4V6L7 10zM17 9a4 4 0 0 1 0 6"/></svg>
            <div>
                <p class="ds-umum__judul">{{ $pengumuman->title }}</p>
                @if ($pengumuman->content)
                    <p class="ds-umum__isi">{{ \Illuminate\Support\Str::limit(strip_tags($pengumuman->content), 160) }}</p>
                @endif
            </div>
        </aside>
    @endif

    {{-- KF-25: ajakan mengisi kuis awal selama garis dasar belum ada (bukan untuk administrator) --}}
    @if (! $gagal($emisi) && ($emisi['garisDasar'] ?? null) === null && ($emisi['soalKuis'] ?? 0) > 0
        && Route::has('kuis-awal.mulai') && ! auth()->user()->hasAnyRole(['administrator', 'admin']))
        <section class="ds-kuis" aria-labelledby="ds-kuis-judul">
            <div>
                <h2 class="ds-kuis__judul" id="ds-kuis-judul">Isi kuis awal untuk mengetahui garis dasar emisimu</h2>
                <p class="ds-kuis__teks">{{ $emisi['soalKuis'] }} pertanyaan singkat. Hasilnya jadi angka pembanding untuk catatan harianmu.</p>
            </div>
            <a href="{{ route('kuis-awal.mulai') }}" class="ct-tombol ct-tombol--utama">Mulai Kuis</a>
        </section>
    @endif

    {{-- Baris 1: empat kartu statistik --}}
    <section class="ds-statistik" aria-label="Ringkasan angka">
        @include('dashboard._kartu-statistik-111', [
            'label' => 'Emisi hari ini',
            'ikon' => $ikonKartu['hari'],
            'sorot' => true,
            'gagal' => $gagal($emisi),
            'angka' => $kg($emisi['hariIni'] ?? 0),
            'satuan' => 'kg CO2e',
            'keterangan' => isset($emisi['garisDasar']) ? 'Garis dasar kuis awal '.$kg($emisi['garisDasar']).' kg per hari' : null,
        ])
        @include('dashboard._kartu-statistik-111', [
            'label' => 'Emisi bulan ini',
            'ikon' => $ikonKartu['bulan'],
            'gagal' => $gagal($emisi),
            'angka' => $kg($emisi['bulanIni'] ?? 0),
            'satuan' => 'kg CO2e',
        ])

        @if ($gagal($target) || $target)
            @include('dashboard._kartu-statistik-111', [
                'label' => 'Sisa kuota target',
                'ikon' => $ikonKartu['target'],
                'gagal' => $gagal($target),
                'angka' => $kg(abs($target['sisa'] ?? 0)),
                'satuan' => 'kg CO2e',
                // Persen kuota yang sudah terpakai, untuk batang kemajuan
                'kemajuan' => ($target['batas'] ?? 0) > 0 ? (($target['batas'] - $target['sisa']) / $target['batas']) * 100 : null,
                'keterangan' => ($target['sisa'] ?? 0) < 0
                    ? 'Terlampaui dari batas '.$kg($target['batas'] ?? 0).' kg'
                    : 'Tersisa dari batas '.$kg($target['batas'] ?? 0).' kg',
            ])
        @else
            {{-- Tanpa target berjalan: tombol, bukan angka nol yang membingungkan --}}
            <article class="ds-stat ds-stat--ajak">
                <div class="ds-stat__kepala">
                    <h2 class="ds-stat__label">Sisa kuota target</h2>
                    <span class="ds-stat__ikon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false">{!! $ikonKartu['target'] !!}</svg></span>
                </div>
                <p class="ds-stat__ket">Belum ada target untuk periode ini.</p>
                @if ($ruteTarget)
                    <a href="{{ $ruteTarget }}" class="ct-tombol ct-tombol--sekunder ds-stat__tombol">Tetapkan Target</a>
                @else
                    <span class="ct-tombol ct-tombol--sekunder ds-stat__tombol" aria-disabled="true">Tetapkan Target</span>
                @endif
            </article>
        @endif

        @include('dashboard._kartu-statistik-111', [
            'label' => 'EcoPoint',
            'ikon' => $ikonKartu['poin'],
            'gagal' => $gagal($poin),
            'angka' => number_format(is_int($poin) ? $poin : 0, 0, ',', '.'),
            'satuan' => 'poin',
        ])
    </section>

    {{-- Pengguna hari pertama: ajakan besar, bukan grafik kosong tanpa penjelasan --}}
    @unless ($ringkasan['adaCatatan'])
        <section class="ds-ajak" aria-labelledby="ds-ajak-judul">
            <svg class="ds-ajak__gambar" viewBox="0 0 160 64" aria-hidden="true" focusable="false">
                <polyline points="4,52 34,40 58,46 86,24 112,32 156,10"/>
                <circle cx="156" cy="10" r="4"/>
            </svg>
            <h2 class="ds-ajak__judul" id="ds-ajak-judul">Catat aktivitas pertamamu untuk melihat angkanya.</h2>
            <p class="ds-ajak__teks">Setiap perjalanan, pemakaian listrik, makanan, dan sampah yang kamu catat akan dihitung emisinya secara otomatis.</p>
            @if ($ruteCatat)
                <a href="{{ $ruteCatat }}" class="ct-tombol ct-tombol--utama">Catat Aktivitas</a>
            @else
                <span class="ct-tombol ct-tombol--utama" aria-disabled="true" title="Halaman pencatatan segera hadir">Catat Aktivitas</span>
            @endif
        </section>
    @endunless

    {{-- Baris 2: grafik tren (KF-22) dan rincian kategori (KF-23) --}}
    <section class="ds-grafik" aria-label="Grafik">
        <x-grafik-tren-111 :ada-target="$adaTarget" />

        {{-- TODO: ganti isi kartu ini dengan grafik donat KF-23 setelah dibuat --}}
        <article class="ds-kartu">
            <h2 class="ds-kartu__judul">Rincian per kategori</h2>
            <div class="ds-kosong">
                <svg class="ds-kosong__gambar" viewBox="0 0 160 64" aria-hidden="true" focusable="false">
                    <polyline points="4,52 34,40 58,46 86,24 112,32 156,10"/>
                </svg>
                <p>
                    {{ $ringkasan['adaCatatan']
                        ? 'Grafik porsi tiap kategori sedang disiapkan.'
                        : 'Grafik porsi tiap kategori muncul setelah kamu mencatat aktivitas.' }}
                </p>
            </div>
        </article>
    </section>

    {{-- Baris 3: lima aktivitas terbaru --}}
    <section class="ds-kartu ds-terbaru" aria-labelledby="ds-terbaru-judul">
        <div class="ds-kartu__kepala">
            <h2 class="ds-kartu__judul" id="ds-terbaru-judul">Aktivitas terbaru</h2>
            @if (Route::has('aktivitas.index'))
                <a href="{{ route('aktivitas.index') }}" class="ds-tautan">Lihat semua</a>
            @endif
        </div>

        @if ($gagal($terbaru))
            <p class="ds-gagal">Gagal memuat. <a href="{{ route('dashboard.index') }}">Coba lagi</a></p>
        @elseif ($terbaru->isEmpty())
            <div class="ds-kosong">
                <p>Belum ada aktivitas. Catatanmu yang terbaru akan tampil di sini.</p>
            </div>
        @else
            <ul class="ds-daftar">
                @foreach ($terbaru as $a)
                    <li class="ds-daftar__butir">
                        <span class="ds-daftar__ikon" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($a->kategori ?? $a->nama ?? 'A', 0, 1)) }}</span>
                        <div class="ds-daftar__teks">
                            <p class="ds-daftar__nama">{{ $a->nama ?? 'Aktivitas' }}</p>
                            <p class="ds-daftar__ket">
                                {{ \Illuminate\Support\Carbon::parse($a->activity_date)->locale('id')->translatedFormat('j M Y') }}
                                @isset($a->kategori) · {{ $a->kategori }} @endisset
                                · {{ PerhitunganEmisi111::angka($a->amount) }} {{ $a->satuan ?? '' }}
                            </p>
                        </div>
                        <p class="ds-daftar__emisi">{{ $kg((float) $a->emission) }} <span>kg CO2e</span></p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Tombol pintas pencatatan (PBI-04) --}}
    @if ($ruteCatat)
        <a href="{{ $ruteCatat }}" class="ds-tambah" aria-label="Catat aktivitas">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
        </a>
    @else
        <span class="ds-tambah" aria-disabled="true" role="img" aria-label="Catat aktivitas (segera hadir)" title="Halaman pencatatan segera hadir">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
        </span>
    @endif
</div>
@endsection
