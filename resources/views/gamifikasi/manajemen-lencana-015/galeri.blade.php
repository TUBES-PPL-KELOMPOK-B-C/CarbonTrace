@extends('layouts.aplikasi-111')

@section('judul', 'Lencana')

@push('aset')
    @vite(['resources/css/gamifikasi-015.css'])
    {{-- Tanpa JavaScript, kerangka muat tidak pernah diganti, jadi langsung tampilkan isinya. --}}
    <noscript>
        <style>
            [data-kerangka] { display: none !important; }
            [data-isi][hidden] { display: block !important; }
        </style>
    </noscript>
@endpush

@section('isi')
    <x-notifikasi />

    {{-- Keadaan memuat: dua belas kartu kerangka, terlihat sampai halaman selesai diurai. --}}
    <div data-kerangka aria-hidden="true">
        <x-kerangka jenis="kartu" :jumlah="12" />
    </div>

    <div data-isi hidden>

        @if ($daftar->isEmpty())
            {{-- Keadaan kosong sesungguhnya: admin belum membuat satu lencana pun. Galeri pengguna
                 baru TIDAK kosong, karena seluruh lencana aktif tampil dalam keadaan terkunci. --}}
            <x-kosong pesan="Belum ada lencana"
                      subpesan="Administrator belum membuat lencana. Galerimu akan terisi begitu ada." />
        @else
            @php
                $diraih = $daftar->where('diraih', true)->count();
                // Tahap yang baru tercapai sejak galeri terakhir dibuka, per lencana.
                $tahapBaruPer = $tahapBaru->keyBy(fn ($baris) => $baris['lencana']->id);
                $poinTahapBaru = $tahapBaru->sum('poin');
                $jumlahTahapBaru = $tahapBaru->sum('jumlah');
            @endphp

            {{-- Kartu "Bingkaimu": hanya kalau ada lencana yang memberi bingkai. --}}
            @if ($daftar->contains(fn ($baris) => $baris['lencana']->memberiBingkai()))
                @php $saya = auth()->user(); @endphp
                <section class="ct-bingkaimu" aria-labelledby="judul-bingkaimu">
                    <x-bingkai-avatar :pengguna="$saya" :bingkai="$bingkaiAktif" ukuran="besar">
                        @if ($saya->photo)
                            <img class="ct-bingkaimu__foto" src="{{ asset('storage/'.$saya->photo) }}" alt="">
                        @else
                            <span class="ct-bingkaimu__foto">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($saya->name, 0, 1)) }}</span>
                        @endif
                    </x-bingkai-avatar>
                    <div>
                        <h2 id="judul-bingkaimu" class="ct-bingkaimu__judul">Bingkaimu</h2>
                        <p class="ct-bingkaimu__teks">
                            @if ($bingkaiAktif)
                                Memakai bingkai {{ $bingkaiAktif->name }}. Bingkai ini ikut tampil di fotomu.
                            @else
                                Belum memakai bingkai. Raih penuh lencana bertanda "Hadiah: bingkai" untuk memasangnya di fotomu.
                            @endif
                        </p>
                    </div>
                </section>
            @endif

            @php
                $terbuka = $daftar->where('diraih', true)
                    ->sortByDesc(fn ($baris) => $baris['earned_at']?->timestamp ?? 0)->values();
                // Yang sudah bergerak diurutkan dari yang paling dekat terbuka; yang belum bergerak
                // sama sekali dikumpulkan di bawah supaya tidak menenggelamkan yang hampir selesai.
                $dituju = $daftar->where('diraih', false)->filter(fn ($baris) => $baris['isi'] > 0)
                    ->sortByDesc('isi')->values();
                $belum = $daftar->where('diraih', false)->filter(fn ($baris) => $baris['isi'] <= 0)->values();
            @endphp

            <p class="ct-galeri__ringkas">
                Terbuka <strong>{{ $diraih }}</strong> dari {{ $daftar->count() }} lencana.
                Tiap tahap yang kamu lewati memberi {{ \App\Models\BadgeMilestone015::POIN_TAHAP }} poin.
            </p>

            {{-- Ringkasan tahap baru: teks yang menetap (bukan notifikasi yang hilang), supaya tetap
                 terbaca saat animasi dimatikan dan diumumkan pembaca layar lewat role="status". --}}
            @if ($tahapBaru->isNotEmpty())
                <p class="ct-tahap-ringkas" role="status" data-tahap-ringkas>
                    @if ($tahapBaru->count() === 1)
                        @php $satu = $tahapBaru->first(); @endphp
                        Kamu meraih {{ $satu['lencana']->namaTahap($satu['tahap']) }} ({{ \App\Models\Badge015::LOGAM[$satu['lencana']->logamTahap($satu['tahap'])] }}).
                    @else
                        {{ $jumlahTahapBaru }} tahap baru tercapai di {{ $tahapBaru->count() }} lencana.
                    @endif
                    @if ($poinTahapBaru > 0)
                        <strong>+{{ number_format($poinTahapBaru, 0, ',', '.') }} poin</strong> masuk ke akunmu.
                    @endif
                </p>
            @endif

            {{-- 1. Hampir terbuka: satu baris per lencana, jalur tahap di tengah. Baris teratas
                 adalah langkah berikutnya, jadi hanya baris itu yang memakai warna aksen. --}}
            @if ($dituju->isNotEmpty())
                <section class="ct-galeri__bagian" aria-labelledby="judul-dituju">
                    <h2 id="judul-dituju" class="ct-galeri__judul">Hampir terbuka</h2>
                    <ul class="ct-lencana-daftar" role="list">
                        @foreach ($dituju as $baris)
                            @include('gamifikasi.manajemen-lencana-015._baris-lencana-015', ['utama' => $loop->first])
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- 2. Rak medali: yang sudah diraih penuh berjajar di atas garis rak, terbaru dulu.
                 Jalur tahapnya tidak diulang karena semuanya sudah penuh. --}}
            <section class="ct-galeri__bagian" aria-labelledby="judul-rak">
                <h2 id="judul-rak" class="ct-galeri__judul">
                    Sudah terbuka <span class="ct-galeri__jumlah">{{ $terbuka->count() }}</span>
                </h2>
                @if ($terbuka->isEmpty())
                    <p class="ct-galeri__kosong">Rakmu masih kosong. Medali pertama muncul di sini begitu satu lencana penuh.</p>
                @else
                    <ul class="ct-lencana-kisi ct-rak" role="list">
                        @foreach ($terbuka as $baris)
                            @php $lencana = $baris['lencana']; @endphp
                            <li class="ct-rak__medali">
                                @include('gamifikasi.manajemen-lencana-015._medali-015', [
                                    'lencana' => $lencana, 'ukuran' => 'besar', 'kelas' => 'ct-medali--gulung',
                                ])
                                <h3 class="ct-rak__nama">{{ $lencana->namaTahap(count($lencana->ambangTahap())) }}</h3>
                                @if ($baris['earned_at'])
                                    <p class="ct-rak__tanggal">
                                        <span class="sr-only">Terbuka</span>
                                        <time datetime="{{ $baris['earned_at']->toDateString() }}">{{ $baris['earned_at']->locale('id')->translatedFormat('j M Y') }}</time>
                                    </p>
                                @endif

                                {{-- Bingkai profil dari lencana yang sudah penuh. --}}
                                @if ($lencana->memberiBingkai())
                                    @if ($bingkaiAktif?->id === $lencana->id)
                                        <form method="POST" action="{{ route('lencana.bingkai.lepas') }}" class="ct-lencana__bingkai">
                                            @csrf
                                            @method('DELETE')
                                            <span class="ct-rak__dipakai">Sedang dipakai</span>
                                            <button type="submit" class="ct-tautan-kecil">Lepas bingkai</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('lencana.bingkai.pakai', $lencana) }}" class="ct-lencana__bingkai">
                                            @csrf
                                            <button type="submit" class="ct-tautan-kecil">Pakai sebagai bingkai</button>
                                        </form>
                                    @endif
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- 3. Belum dimulai: tetap tampil beserta syaratnya, tetapi tenang. --}}
            @if ($belum->isNotEmpty())
                <section class="ct-galeri__bagian" aria-labelledby="judul-belum">
                    <h2 id="judul-belum" class="ct-galeri__judul">
                        Terkunci <span class="ct-galeri__jumlah">{{ $belum->count() }}</span>
                    </h2>
                    <ul class="ct-lencana-daftar ct-lencana-daftar--tenang" role="list">
                        @foreach ($belum as $baris)
                            @include('gamifikasi.manajemen-lencana-015._baris-lencana-015', ['utama' => false])
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </div>

    {{-- Keadaan berhasil: perayaan muncul sekali untuk lencana yang baru diraih. Karena baris
         badge_user hanya ditulis satu kali, pemuatan berikutnya tidak lagi memunculkannya. --}}
    @if ($baruDiraih->isNotEmpty())
        <x-modal id="modal-lencana-baru" judul="Lencana baru terbuka">
            <p class="text-sm mb-3">Syaratnya sudah kamu penuhi. Selamat.</p>
            <ul role="list" class="space-y-2">
                @foreach ($baruDiraih as $lencana)
                    <li class="flex items-center gap-3">
                        @include('gamifikasi.manajemen-lencana-015._medali-015', [
                            'lencana' => $lencana, 'ukuran' => 'sedang', 'kelas' => 'ct-medali--muncul',
                        ])
                        <span class="flex-1">
                            <strong class="block text-sm">{{ $lencana->name }}</strong>
                            <span class="text-xs" style="color: var(--ct-text-muted);">{{ $lencana->syaratTerbaca() }}</span>
                            @if ($lencana->memberiBingkai())
                                <span class="block text-xs mt-1" style="color: var(--ct-accent);">{{ $lencana->bingkaiTerbaca() }} terbuka untuk fotomu.</span>
                            @endif
                        </span>
                        @if ($lencana->memberiBingkai())
                            <form method="POST" action="{{ route('lencana.bingkai.pakai', $lencana) }}">
                                @csrf
                                <x-tombol varian="sekunder" tipe="submit">Pakai sekarang</x-tombol>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            <x-slot:tombol>
                <x-tombol varian="utama"
                          onclick="const m = document.getElementById('modal-lencana-baru'); m.classList.add('hidden'); m.style.display = 'none';">
                    Tutup
                </x-tombol>
            </x-slot:tombol>
        </x-modal>
    @endif

    <script>
        // Kerangka muat diganti isi sesungguhnya begitu penanda halaman selesai diurai.
        (function () {
            var kerangka = document.querySelector('[data-kerangka]');
            var isi = document.querySelector('[data-isi]');
            if (kerangka && isi) {
                kerangka.remove();
                isi.hidden = false;
            }

            var modal = document.getElementById('modal-lencana-baru');
            if (!modal) {
                return;
            }

            modal.classList.remove('hidden');
            modal.style.display = 'flex';
            var tombolTutup = modal.querySelector('[onclick*="modal-lencana-baru"]') || modal.querySelector('button');
            if (tombolTutup) {
                tombolTutup.focus();
            }

            // Konfeti hanya untuk yang tidak memilih kurangi gerak.
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            // Warna Midnight Emerald: zamrud, lime, dan emas medali, bukan pelangi.
            var warna = ['#10B981', '#A3E635', '#34D399', '#E7C25A'];
            var wadah = document.createElement('div');
            wadah.className = 'ct-konfeti';
            wadah.setAttribute('aria-hidden', 'true');
            for (var i = 0; i < 40; i++) {
                var keping = document.createElement('span');
                keping.style.left = Math.random() * 100 + '%';
                keping.style.background = warna[i % warna.length];
                keping.style.animationDelay = (Math.random() * 0.8).toFixed(2) + 's';
                wadah.appendChild(keping);
            }
            document.body.appendChild(wadah);
            setTimeout(function () { wadah.remove(); }, 3600);
        })();
    </script>
@endsection
