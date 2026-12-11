{{-- Satu kartu di Tantangan Saya. Dipakai ketiga bagian halaman (Berjalan, Akan Datang, Riwayat);
     isinya menyesuaikan bagian, karena yang dibutuhkan pengguna di tiap bagian berbeda:
     Berjalan butuh dorongan mencatat, Akan Datang butuh hitung mundur, Riwayat butuh hasil.

     Variabel: $ikut (ChallengeUser015), $poinDiperoleh (int|null, khusus Riwayat), $baru (bool). --}}
@php
    $tantangan = $ikut->tantangan;
    $persen = (float) $ikut->progress;
    $target = (float) $tantangan->reduction_target;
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
@endphp

<li @if ($baru) data-baru-diikuti @endif>
    <x-kartu class="ct-tantangan-kartu {{ $baru ? 'ct-tantangan-kartu--baru' : '' }}">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="ct-kartu__judul mb-1">{{ $tantangan->title }}</h3>
                <p class="ct-tantangan__kategori m-0">{{ $tantangan->kategori->name ?? 'Kategori kosong' }}</p>
            </div>
            @if ($akanDatang || $tantangan->ditutup())
                <x-pelat :varian="$tantangan->varianPelat()">{{ $tantangan->statusTerbaca() }}</x-pelat>
            @else
                <x-pelat :varian="match ($ikut->status) {
                    'selesai' => 'aman',
                    'gagal' => 'terlampaui',
                    default => 'hampir',
                }">
                    {{ \Illuminate\Support\Str::ucfirst($ikut->status === 'berjalan' ? 'Berjalan' : $ikut->status) }}
                </x-pelat>
            @endif
        </div>

        @if ($baru)
            <p class="ct-tantangan-kartu__baru-label">Baru kamu ikuti</p>
        @endif

        {{-- Tantangan yang belum mulai tidak punya kemajuan: batang 0% di sana hanya menambah
             kesan "belum berhasil" untuk sesuatu yang memang belum dimulai. --}}
        @unless ($akanDatang)
            {{-- Keadaan memuat: kerangka berdenyut, bukan batang nol. Batang nol akan
                 terbaca sebagai "belum ada kemajuan", padahal angkanya belum tiba. --}}
            <div class="mt-4" data-kemajuan-kerangka="{{ $tantangan->id }}" aria-hidden="true">
                <div class="ct-kerangka h-2 w-full"></div>
                <div class="ct-kerangka h-3 w-1/2 mt-2"></div>
            </div>

            <div class="mt-4" data-kemajuan-isi="{{ $tantangan->id }}" hidden>
                <div class="ct-kemajuan"
                     role="progressbar"
                     aria-valuenow="{{ round($persen, 1) }}"
                     aria-valuemin="0"
                     aria-valuemax="100"
                     aria-label="Kemajuan {{ $tantangan->title }}">
                    <span class="ct-kemajuan__batang" style="width: {{ min(100, max(0, $persen)) }}%"></span>
                </div>

                {{-- Padanan teks batang kemajuan, wajib ada (README bagian Aksesibilitas). --}}
                <p class="ct-kemajuan__teks">
                    <strong>{{ $ikut->kemajuanTerbaca() }}</strong> turun dari kebiasaanmu
                    sebelum ikut, target {{ $tantangan->targetTerbaca() }}.
                </p>
            </div>
        @endunless

        <dl class="ct-tantangan-rincian">
            {{-- Angka tersimpan hasil penjadwal. Null berarti belum dihitung, bukan
                 nol emisi, jadi barisnya tidak ditampilkan sama sekali. --}}
            @if ($ikut->baseline_emission !== null && ! $akanDatang)
                <div>
                    <dt>Sebelum ikut</dt>
                    <dd>
                        {{ \App\Models\ChallengeUser015::emisiTerbaca($ikut->baseline_emission) }}/hari
                        @if ($ikut->baseline_is_fallback)
                            <span class="ct-catatan block">Perkiraan dari rata-rata pengguna lain, karena kamu belum punya catatan sebelum ikut.</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Sekarang</dt>
                    <dd>
                        {{ $ikut->current_avg === null
                            ? 'Belum ada catatan'
                            : \App\Models\ChallengeUser015::emisiTerbaca($ikut->current_avg).'/hari' }}
                    </dd>
                </div>
            @endif
            <div>
                <dt>Periode</dt>
                <dd>{{ $tantangan->periodeTerbaca() }}</dd>
            </div>
            @if ($riwayat)
                {{-- Riwayat menampilkan poin yang benar-benar diterima, bukan janji hadiahnya. --}}
                <div>
                    <dt>Poin diperoleh</dt>
                    <dd>{{ $poinDiperoleh ? number_format($poinDiperoleh, 0, ',', '.') : 'Tidak ada' }}</dd>
                </div>
            @else
                <div>
                    <dt>Poin hadiah</dt>
                    <dd>{{ number_format($tantangan->reward_points, 0, ',', '.') }}</dd>
                </div>
            @endif
        </dl>

        @if ($berjalan)
            <p class="ct-sisa-waktu @if ($sisaHari < 3) ct-sisa-waktu--mendesak @endif">
                {{ $sisaHari === 0 ? 'Hari terakhir' : 'Sisa '.$sisaHari.' hari' }}
            </p>

            {{-- Kapan angka di kartu ini terakhir dihitung. Tanpa ini, angka yang belum bergerak
                 sehari setelah mencatat terbaca sebagai "catatanku tidak dihitung". --}}
            <p class="ct-catatan" data-waktu-hitung>
                @if ($dihitung)
                    Terakhir dihitung {{ $dihitung }}. Catatan hari ini masuk ke perhitungan malam nanti.
                @else
                    Belum dihitung. Angka pertamamu muncul setelah perhitungan malam nanti.
                @endif
            </p>

            @if ($persen < $target)
                <p class="ct-catatan">
                    @if ($ikut->current_avg === null)
                        Belum ada aktivitas yang tercatat selama tantangan. Tanpa catatan,
                        penurunanmu tidak bisa dibuktikan dan kemajuan tetap nol.
                    @else
                        Belum sampai target. Terus catat aktivitasmu supaya penurunannya terbaca.
                    @endif
                </p>
            @endif
        @elseif ($akanDatang)
            <p class="ct-sisa-waktu">
                {{ $tantangan->sisaHariMulai() === 1 ? 'Mulai besok' : 'Mulai dalam '.$tantangan->sisaHariMulai().' hari' }}
            </p>
        @elseif ($tantangan->ditutup())
            <p class="ct-sisa-waktu">
                Dibatalkan admin. Kemajuan berhenti di {{ $ikut->kemajuanTerbaca() }} dan tidak dinilai;
                poin yang sudah kamu peroleh tetap milikmu.
            </p>
        @elseif ($ikut->status === 'selesai')
            <p class="ct-sisa-waktu">Selesai, target tercapai. Poin hadiah sudah masuk.</p>
        @else
            <p class="ct-sisa-waktu">Periode berakhir, kemajuan berhenti di {{ $ikut->kemajuanTerbaca() }}.</p>
        @endif

        @if ($berjalan || $bolehMundur)
            <div class="ct-tantangan-kartu__aksi">
                {{-- Aksi utama kartu yang sedang berjalan: kemajuan hanya bergerak dari catatan. --}}
                @if ($berjalan)
                    <x-tombol varian="utama" href="{{ route('aktivitas.create') }}" data-ajak-catat>Catat Aktivitas</x-tombol>
                @endif
                @if ($bolehMundur)
                    <x-tombol varian="hantu" data-buka-modal="modal-mundur-{{ $tantangan->id }}">
                        Mundur
                    </x-tombol>
                @endif
            </div>
        @endif
    </x-kartu>
</li>
