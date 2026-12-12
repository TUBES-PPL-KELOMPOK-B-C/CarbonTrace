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
        <p class="text-sm mb-4" style="color: var(--ct-text-muted);">
            Lencana terbuka begitu syaratnya terpenuhi. Yang masih terkunci tetap ditampilkan beserta syaratnya.
        </p>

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

            <p class="text-sm mb-4" style="color: var(--ct-text-muted);">
                Terbuka <strong style="color: var(--ct-text);">{{ $diraih }}</strong> dari {{ $daftar->count() }} lencana.
                Tiap lencana dibagi beberapa tahap. Setiap tahap yang kamu lewati memberi
                {{ \App\Models\BadgeMilestone015::POIN_TAHAP }} poin dan mengganti warna medalinya.
            </p>

            {{-- Ringkasan tahap baru: teks yang menetap (bukan notifikasi yang hilang), supaya tetap
                 terbaca saat animasi dimatikan dan diumumkan pembaca layar lewat role="status". --}}
            @if ($tahapBaru->isNotEmpty())
                <p class="ct-tahap-ringkas" role="status" data-tahap-ringkas>
                    @if ($tahapBaru->count() === 1)
                        @php $satu = $tahapBaru->first(); @endphp
                        {{ $satu['lencana']->name }} naik ke {{ \App\Models\Badge015::LOGAM[$satu['lencana']->logamTahap($satu['tahap'])] }} (tahap {{ $satu['tahap'] }}).
                    @else
                        {{ $jumlahTahapBaru }} tahap baru tercapai di {{ $tahapBaru->count() }} lencana.
                    @endif
                    @if ($poinTahapBaru > 0)
                        <strong>+{{ number_format($poinTahapBaru, 0, ',', '.') }} poin</strong> masuk ke akunmu.
                    @endif
                </p>
            @endif

            <ul class="ct-lencana-kisi" role="list">
                @foreach ($daftar as $baris)
                    @php
                        $lencana = $baris['lencana'];
                        $baru = $baris['diraih'] ? null : $tahapBaruPer->get($lencana->id);
                        $jumlahTahap = $baris['jumlah_tahap'];
                        // Posisi titik tahap di jalur: berjarak sama, titik terakhir di ujung.
                        $posisiTitik = fn (int $i) => $jumlahTahap > 0 ? ($i + 1) / $jumlahTahap * 100 : 100;
                        // Untuk animasi: jalur mulai tergambar dari titik tahap sebelum tahap baru.
                        $isiAwal = $baru ? max(0, $baru['tahap'] - $baru['jumlah']) / max(1, $jumlahTahap) * 100 : null;
                        $kemajuanTeks = $lencana->kemajuanTerbaca($baris['capaian']);
                        // Warna medali mengikuti tahap tertinggi yang dicapai. Abu-abu hanya kalau
                        // belum ada tahap sama sekali.
                        $tahapMedali = $baris['diraih'] ? null : max(1, $baris['tahap']);
                        $logamSekarang = \App\Models\Badge015::LOGAM[$lencana->logamTahap($baris['diraih'] ? null : $baris['tahap'])];
                    @endphp
                    <li class="ct-lencana @unless ($baris['diraih']) ct-lencana--terkunci @endunless @if ($baru) ct-lencana--tahap-baru @endif"
                        @if ($baru) data-tahap-baru="{{ $baru['tahap'] }}" @endif>
                        @include('gamifikasi.manajemen-lencana-015._medali-015', [
                            'lencana' => $lencana, 'ukuran' => 'sedang',
                            'terkunci' => ! $baris['diraih'] && $baris['tahap'] === 0,
                            'tahap' => $tahapMedali,
                        ])

                        <h3 class="ct-lencana__nama">{{ $lencana->name }}</h3>

                        {{-- Status disebut dalam teks, bukan hanya lewat warna abu-abu. --}}
                        @if ($baris['diraih'])
                            <p class="ct-lencana__tanggal">
                                Terbuka
                                @if ($baris['earned_at'])
                                    {{ $baris['earned_at']->locale('id')->translatedFormat('j M Y') }}
                                @endif
                            </p>
                        @elseif ($jumlahTahap <= 1)
                            <p class="ct-lencana__status">Terkunci</p>
                        @elseif ($baris['tahap'] === 0)
                            <p class="ct-lencana__status">Terkunci, belum ada tahap</p>
                        @else
                            <p class="ct-lencana__status">{{ $logamSekarang }}, tahap {{ $baris['tahap'] }} dari {{ $jumlahTahap }}</p>
                        @endif

                        {{-- Jalur tahap: garis dari titik awal menuju medali, satu titik per tahap. --}}
                        <div class="ct-jalur" role="img"
                             aria-label="{{ $baris['diraih'] ? 'Seluruh tahap selesai' : 'Tahap '.$baris['tahap'].' dari '.$jumlahTahap }}: {{ $kemajuanTeks }}"
                             style="--isi: {{ $baris['isi'] }}%; @if ($isiAwal !== null) --isi-awal: {{ $isiAwal }}%; @endif">
                            <span class="ct-jalur__garis" aria-hidden="true">
                                <span class="ct-jalur__isi"></span>
                            </span>
                            @foreach ($baris['ambang'] as $i => $batas)
                                @php
                                    $lewat = $i < $baris['tahap'];
                                    $akhir = $i === $jumlahTahap - 1;
                                    $titikBaru = $baru && $i === $baru['tahap'] - 1;
                                @endphp
                                <span @class([
                                        'ct-jalur__titik',
                                        'ct-medali--'.$lencana->logamTahap($i + 1),
                                        'ct-jalur__titik--lewat' => $lewat,
                                        'ct-jalur__titik--akhir' => $akhir,
                                        'ct-jalur__titik--baru' => $titikBaru,
                                    ])
                                      style="left: {{ $posisiTitik($i) }}%"
                                      title="{{ $akhir ? 'Lencana penuh' : 'Tahap '.($i + 1) }} ({{ \App\Models\Badge015::LOGAM[$lencana->logamTahap($i + 1)] }}): {{ $lencana->angkaDenganSatuan($batas) }}"
                                      aria-hidden="true">
                                    @if ($titikBaru && $baru['poin'] > 0)
                                        <span class="ct-jalur__chip">+{{ $baru['poin'] }} poin</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>

                        @if (! $baris['diraih'] && $baris['ajakan'])
                            <p class="ct-lencana__ajakan">{{ $baris['ajakan'] }}</p>
                        @endif

                        {{-- Lencana bermusim: tenggatnya disebut supaya pengguna tahu kapan kesempatannya habis. --}}
                        @if ($baris['musim'] ?? null)
                            <p class="ct-lencana__musim">{{ $baris['musim'] }}</p>
                        @endif

                        {{-- Bingkai profil: yang terkunci menyebut hadiahnya, yang sudah diraih bisa dipakai. --}}
                        @if ($lencana->memberiBingkai())
                            @if (! $baris['diraih'])
                                <p class="ct-lencana__hadiah">Hadiah: {{ \Illuminate\Support\Str::lower($lencana->bingkaiTerbaca()) }}</p>
                            @elseif ($bingkaiAktif?->id === $lencana->id)
                                <form method="POST" action="{{ route('lencana.bingkai.lepas') }}" class="ct-lencana__bingkai">
                                    @csrf
                                    @method('DELETE')
                                    <span class="ct-lencana__hadiah">Sedang dipakai</span>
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
                            'lencana' => $lencana, 'ukuran' => 'kecil', 'kelas' => 'ct-medali--muncul',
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

            var warna = ['#34d399', '#60a5fa', '#fbbf24', '#f472b6'];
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
