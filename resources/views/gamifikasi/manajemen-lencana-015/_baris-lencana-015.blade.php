{{-- PBI-13: satu baris lencana yang belum diraih penuh di galeri pengguna: medali, nama dan
     tahapnya, jalur tahap, lalu langkah berikutnya. Dipakai bagian "Hampir terbuka" dan
     "Terkunci" di galeri.blade.php.
     Dipanggil: @include('gamifikasi.manajemen-lencana-015._baris-lencana-015', ['baris' => $baris, 'utama' => false])
     utama: baris langkah berikutnya, satu-satunya yang memakai warna aksen. --}}
@php
    $lencana = $baris['lencana'];
    $utama = $utama ?? false;
    $baru = $tahapBaruPer->get($lencana->id);
    $jumlahTahap = $baris['jumlah_tahap'];
    // Posisi titik tahap di jalur: berjarak sama, titik terakhir di ujung.
    $posisiTitik = fn (int $i) => $jumlahTahap > 0 ? ($i + 1) / $jumlahTahap * 100 : 100;
    // Untuk animasi: jalur mulai tergambar dari titik tahap sebelum tahap baru.
    $isiAwal = $baru ? max(0, $baru['tahap'] - $baru['jumlah']) / max(1, $jumlahTahap) * 100 : null;
    $kemajuanTeks = $lencana->kemajuanTerbaca($baris['capaian']);
    $logamSekarang = \App\Models\Badge015::LOGAM[$lencana->logamTahap($baris['tahap'])];
    $catatan = array_filter([
        $baris['musim'] ?? null,
        $lencana->memberiBingkai() ? 'Hadiah: '.\Illuminate\Support\Str::lower($lencana->bingkaiTerbaca()) : null,
    ]);
@endphp

<li @class([
        'ct-lencana-baris',
        'ct-lencana-baris--utama' => $utama,
        'ct-lencana--tahap-baru' => $baru,
    ])
    @if ($baru) data-tahap-baru="{{ $baru['tahap'] }}" @endif>
    @include('gamifikasi.manajemen-lencana-015._medali-015', [
        'lencana' => $lencana, 'ukuran' => 'sedang', 'kelas' => 'ct-medali--gulung',
        'terkunci' => $baris['tahap'] === 0,
        'tahap' => max(1, $baris['tahap']),
    ])

    <div class="ct-lencana-baris__isi">
        <div class="ct-lencana-baris__kepala">
            {{-- Nama mengikuti tahap tertinggi yang dicapai: "Pencatat Rajin II". --}}
            <h3 class="ct-lencana__nama">{{ $baris['tahap'] > 0 ? $lencana->namaTahap($baris['tahap']) : $lencana->name }}</h3>
            {{-- Status disebut dalam teks, bukan hanya lewat warna abu-abu. --}}
            <p class="ct-lencana__status">
                @if ($jumlahTahap <= 1)
                    Terkunci
                @elseif ($baris['tahap'] === 0)
                    Terkunci, belum ada tahap
                @else
                    {{ $logamSekarang }}, {{ $baris['tahap'] }} dari {{ $jumlahTahap }} tahap
                @endif
            </p>
        </div>

        {{-- Jalur tahap: garis dari titik awal menuju medali, satu titik per tahap. --}}
        <div class="ct-jalur" role="img"
             aria-label="Tahap {{ $baris['tahap'] }} dari {{ $jumlahTahap }}: {{ $kemajuanTeks }}"
             style="--isi: {{ $baris['isi'] }}%; @if ($isiAwal !== null) --isi-awal: {{ $isiAwal }}%; @endif">
            <span class="ct-jalur__garis" aria-hidden="true">
                <span class="ct-jalur__isi"></span>
            </span>
            @foreach ($baris['ambang'] as $i => $batas)
                @php
                    $akhir = $i === $jumlahTahap - 1;
                    $titikBaru = $baru && $i === $baru['tahap'] - 1;
                @endphp
                <span @class([
                        'ct-jalur__titik',
                        'ct-medali--'.$lencana->logamTahap($i + 1),
                        'ct-jalur__titik--lewat' => $i < $baris['tahap'],
                        'ct-jalur__titik--akhir' => $akhir,
                        'ct-jalur__titik--baru' => $titikBaru,
                    ])
                      style="left: {{ $posisiTitik($i) }}%"
                      title="{{ $lencana->namaTahap($i + 1) }}{{ $akhir ? ', lencana penuh' : '' }} ({{ \App\Models\Badge015::LOGAM[$lencana->logamTahap($i + 1)] }}): {{ $lencana->angkaDenganSatuan($batas) }}"
                      aria-hidden="true">
                    @if ($titikBaru && $baru['poin'] > 0)
                        <span class="ct-jalur__chip">+{{ $baru['poin'] }} poin</span>
                    @endif
                </span>
            @endforeach
        </div>

        @if ($baris['ajakan'])
            <p class="ct-lencana__ajakan">{{ $baris['ajakan'] }}</p>
        @endif

        {{-- Tenggat musim dan hadiah bingkai: satu baris tenang, dipisah titik tengah. --}}
        @if ($catatan)
            <p class="ct-lencana-baris__catatan">{{ implode(' · ', $catatan) }}</p>
        @endif
    </div>
</li>
