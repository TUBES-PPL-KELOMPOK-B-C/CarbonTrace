{{-- Satu kartu di Tantangan Saya. Dipakai ketiga bagian halaman (Berjalan, Akan Datang, Riwayat);
     isinya menyesuaikan bagian, karena yang dibutuhkan pengguna di tiap bagian berbeda:
     Berjalan butuh dorongan mencatat, Akan Datang butuh hitung mundur, Riwayat butuh hasil.

     Variabel: $ikut (ChallengeUser015), $poinDiperoleh (int|null, khusus Riwayat), $baru (bool). --}}
@php
    $tantangan = $ikut->tantangan;
    $statusTantangan = $tantangan->status();
    $berjalan = $statusTantangan === 'berjalan';
    $akanDatang = $statusTantangan === 'akan-datang';
    $riwayat = ! $berjalan && ! $akanDatang;
    // Mundur boleh selama periodenya belum lewat, termasuk sebelum hari H —
    // orang yang salah klik tidak harus menunggu tantangannya mulai.
    $bolehMundur = $berjalan || $akanDatang;
    $sisaHari = (int) \App\Models\Challenge015::hariIni()->diffInDays(
        \Carbon\CarbonImmutable::parse($tantangan->end_date->toDateString()), false);
    $dihitung = $ikut->dihitungTerbaca();
    // Null berarti belum dihitung penjadwal, bukan nol emisi. Garis dasar 0 juga tidak digambar:
    // tidak ada yang bisa diturunkan dari nol, jadi batangnya hanya akan tampil kosong.
    $terhitung = $ikut->baseline_emission !== null && (float) $ikut->baseline_emission > 0;
@endphp

<li @if ($baru) data-baru-diikuti @endif>
    <x-kartu class="ct-tantangan-kartu {{ $baru ? 'ct-tantangan-kartu--baru' : '' }}">
        <div class="ct-tantangan-kartu__kepala">
            <h3 class="ct-tantangan-kartu__judul">{{ $tantangan->title }}</h3>
            {{-- Yang berjalan dan akan datang menyebut waktunya; statusnya sudah disebut judul bagian. --}}
            @if ($berjalan)
                <span @class(['ct-sisa-waktu', 'ct-sisa-waktu--mendesak' => $sisaHari < 3])>
                    {{ $sisaHari === 0 ? 'Hari terakhir' : 'Sisa '.$sisaHari.' hari' }}
                </span>
            @elseif ($akanDatang)
                <span class="ct-sisa-waktu">{{ $tantangan->mulaiTerbaca() }}</span>
            @else
                <x-pelat :varian="$tantangan->ditutup() ? 'netral' : ($ikut->status === 'selesai' ? 'aman' : 'terlampaui')">
                    {{ $tantangan->ditutup() ? $tantangan->statusTerbaca() : \Illuminate\Support\Str::ucfirst($ikut->status) }}
                </x-pelat>
            @endif
        </div>
        <p class="ct-tantangan-kartu__meta">{{ $tantangan->kategoriTerbaca() }} · {{ $tantangan->periodeTerbaca() }}</p>

        @if ($baru)
            <p class="ct-tantangan-kartu__baru-label">Baru kamu ikuti</p>
        @endif

        {{-- Tantangan yang belum mulai tidak punya kemajuan untuk dibandingkan. --}}
        @if (! $akanDatang && $terhitung)
            {{-- Keadaan memuat: kerangka berdenyut, bukan batang kosong yang terbaca sebagai nol. --}}
            <div class="ct-banding" data-kemajuan-kerangka="{{ $tantangan->id }}" aria-hidden="true">
                <div class="ct-kerangka h-8 w-full"></div>
                <div class="ct-kerangka h-8 w-full"></div>
            </div>
            <div data-kemajuan-isi="{{ $tantangan->id }}" hidden>
                @include('gamifikasi.keikutsertaan-tantangan-015._banding-emisi-015')
            </div>
        @endif

        <p class="ct-tantangan-kartu__poin">
            @if ($riwayat)
                {{-- Riwayat menampilkan poin yang benar-benar diterima, bukan janji hadiahnya. --}}
                Poin diperoleh <strong>{{ $poinDiperoleh ? number_format($poinDiperoleh, 0, ',', '.') : 'Tidak ada' }}</strong>
            @else
                Hadiah <strong>{{ number_format($tantangan->reward_points, 0, ',', '.') }} poin</strong>
                @if ($akanDatang)
                    · target turun {{ $tantangan->targetTerbaca() }}
                @endif
            @endif
        </p>

        {{-- Paling banyak satu catatan per kartu: yang paling perlu diketahui saat itu. --}}
        @if ($berjalan)
            <p class="ct-tantangan-kartu__catatan" data-waktu-hitung>
                @if (! $dihitung)
                    Belum dihitung. Angka pertamamu muncul setelah perhitungan malam nanti.
                @else
                    @if ($ikut->current_avg === null)
                        Belum ada aktivitas yang tercatat selama tantangan.
                    @endif
                    Terakhir dihitung {{ $dihitung }}
                @endif
            </p>
        @elseif ($riwayat && $tantangan->ditutup())
            <p class="ct-tantangan-kartu__catatan">
                Dibatalkan admin dan tidak dinilai. Poin yang sudah kamu peroleh tetap milikmu.
            </p>
        @endif

        @if ($berjalan || $bolehMundur)
            <div class="ct-tantangan-kartu__aksi">
                {{-- Aksi utama kartu yang sedang berjalan: kemajuan hanya bergerak dari catatan. --}}
                @if ($berjalan)
                    <x-tombol varian="sekunder" href="{{ route('aktivitas.create') }}" data-ajak-catat>Catat Aktivitas</x-tombol>
                @endif
                @if ($bolehMundur)
                    <x-tombol varian="hantu" class="ct-tombol-mundur" data-buka-modal="modal-mundur-{{ $tantangan->id }}">
                        Mundur
                    </x-tombol>
                @endif
            </div>
        @endif
    </x-kartu>
</li>
