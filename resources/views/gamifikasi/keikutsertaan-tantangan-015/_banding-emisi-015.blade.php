{{-- Ciri kartu PBI-15: emisi harian sebelum ikut dan sekarang digambar pada skala yang sama, dengan
     garis target di batang "Sekarang". Batang lama berskala 0-100% penurunan, sehingga peserta yang
     sudah mencapai target 10% tetap melihat batang yang nyaris kosong.

     Variabel: $ikut (ChallengeUser015), $tantangan (Challenge015). Hanya dipanggil kalau garis
     dasarnya sudah dihitung penjadwal. --}}
@php
    $dasar = (float) $ikut->baseline_emission;
    $kini = $ikut->current_avg === null ? null : (float) $ikut->current_avg;
    $target = (float) $tantangan->reduction_target;
    $persen = (float) $ikut->progress;
    // Emisi yang naik melewati kebiasaan lama ikut memperpanjang skala, bukan terpotong di ujung.
    $skala = max($dasar, $kini ?? 0, 0.0001);
    $naik = $kini !== null && $kini > $dasar;
    $tercapai = $kini !== null && $persen >= $target;
    $batasTarget = $dasar * (1 - $target / 100);

    $hasil = match (true) {
        $kini === null => null,
        $naik && $dasar > 0 => 'Naik '.rtrim(rtrim(number_format(($kini - $dasar) / $dasar * 100, 1, ',', '.'), '0'), ',').'%',
        $naik => 'Naik',
        $persen <= 0 => 'Belum turun',
        default => 'Turun '.$ikut->kemajuanTerbaca(),
    };
@endphp

<div class="ct-banding">
    <div class="ct-banding__baris">
        <span class="ct-banding__label">Sebelum ikut{{ $ikut->baseline_is_fallback ? ' (rata-rata pengguna lain)' : '' }}</span>
        <span class="ct-banding__angka">{{ \App\Models\ChallengeUser015::emisiTerbaca($dasar) }}/hari</span>
        <span class="ct-banding__jalur" aria-hidden="true">
            <span class="ct-banding__isi" style="width: {{ round($dasar / $skala * 100, 2) }}%"></span>
        </span>
    </div>

    <div class="ct-banding__baris">
        <span class="ct-banding__label">Sekarang</span>
        <span class="ct-banding__angka">
            {{ $kini === null ? 'Belum ada catatan' : \App\Models\ChallengeUser015::emisiTerbaca($kini).'/hari' }}
        </span>
        <span class="ct-banding__jalur"
              role="progressbar"
              aria-valuenow="{{ round($persen, 1) }}"
              aria-valuemin="0"
              aria-valuemax="100"
              aria-valuetext="{{ $hasil ?? 'Belum ada catatan' }}, target turun {{ $tantangan->targetTerbaca() }}"
              aria-label="Penurunan emisi {{ $tantangan->title }}">
            @if ($kini !== null)
                <span @class(['ct-banding__isi', 'ct-banding__isi--kini', 'ct-banding__isi--naik' => $naik])
                      data-batang-kini style="width: {{ round($kini / $skala * 100, 2) }}%"></span>
            @endif
            <span class="ct-banding__target" style="left: {{ round($batasTarget / $skala * 100, 2) }}%"></span>
        </span>
    </div>

    <p class="ct-banding__hasil">
        @if ($hasil)
            <strong @class(['ct-banding__tercapai' => $tercapai])>{{ $hasil }}</strong>, target turun {{ $tantangan->targetTerbaca() }}
        @else
            Target turun {{ $tantangan->targetTerbaca() }}
        @endif
    </p>
</div>
