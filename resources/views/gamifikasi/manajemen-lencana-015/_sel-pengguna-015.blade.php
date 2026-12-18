{{-- Sel "Pengguna" tabel admin lencana: berapa yang sudah meraih dan berapa yang sedang menuju
     (sudah melewati minimal satu tahap). Angkanya menaut ke halaman daftar nama.
     Dipanggil: @include('gamifikasi.manajemen-lencana-015._sel-pengguna-015', [
         'lencana' => $lencana, 'ringkas' => ['meraih' => 3, 'menuju' => 5]]) --}}
@if ($ringkas['meraih'] + $ringkas['menuju'] === 0)
    <span class="ct-tantangan__kategori">Belum ada</span>
@else
    <a href="{{ route('lencana.pengguna', $lencana) }}" class="ct-sel-pengguna"
       aria-label="Lihat pengguna {{ $lencana->name }}: {{ $ringkas['meraih'] }} meraih, {{ $ringkas['menuju'] }} menuju">
        <span class="ct-sel-pengguna__angka"><strong>{{ number_format($ringkas['meraih'], 0, ',', '.') }}</strong> meraih</span>
        <span class="ct-sel-pengguna__angka ct-sel-pengguna__angka--menuju"><strong>{{ number_format($ringkas['menuju'], 0, ',', '.') }}</strong> menuju</span>
    </a>
@endif
