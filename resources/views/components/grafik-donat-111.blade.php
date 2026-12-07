{{-- KF-23 Rincian Emisi per Kategori (fitur pendukung, Alvin-111). Donat dan legenda digambar oleh
     resources/js/grafik-donat-111.js dari GET /api/dashboard/kategori, saat halaman dibuka dan setiap
     rentang diganti. $rentang: [kunci => [label, mulai, selesai]] dari Dashboard111; yang pertama
     terpilih. Tabel tersembunyi membawa angka yang sama untuk pembaca layar. --}}
@props(['rentang' => []])

<article class="ds-kartu gd" data-grafik-donat data-api="{{ route('dashboard.kategori') }}" aria-labelledby="gd-judul">
    <div class="gd-kepala">
        <h2 class="ds-kartu__judul" id="gd-judul">Rincian per kategori</h2>
        <label class="gd-pilih">
            <span class="ct-tabel-tersembunyi">Rentang rincian kategori</span>
            <select data-gd-rentang>
                @foreach ($rentang as $kunci => [$label, $mulai, $selesai])
                    <option value="{{ $kunci }}" data-mulai="{{ $mulai }}" data-selesai="{{ $selesai }}">{{ $label }}</option>
                @endforeach
            </select>
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m7 10 5 5 5-5"/></svg>
        </label>
    </div>

    <p class="gd-ringkas" data-gd-ringkas aria-live="polite"></p>

    <div class="gd-isi" data-gd-isi aria-busy="true">
        <div class="ct-grafik-donat gd-donat" data-gd-wadah>
            {{-- tabindex -1: yang dicapai Tab adalah tiap potongan (tautan), bukan donat secara utuh --}}
            <svg class="gd-svg" data-gd-svg viewBox="0 0 200 200" role="group" aria-labelledby="gd-judul" tabindex="-1"></svg>
            <div class="gd-tengah" data-gd-tengah aria-hidden="true">
                <strong data-gd-tengah-angka></strong>
                <span data-gd-tengah-label></span>
            </div>
            {{-- Memuat: kerangka berbentuk lingkaran, ukurannya sama dengan donat asli --}}
            <svg class="gd-kerangka" data-gd-kerangka viewBox="0 0 200 200" aria-hidden="true" focusable="false">
                <circle cx="100" cy="100" r="80"/>
            </svg>
        </div>

        <ul class="ct-legenda gd-legenda" data-gd-legenda>
            @for ($i = 0; $i < 4; $i++)
                <li class="gd-legenda__kerangka" aria-hidden="true"><i></i><span></span></li>
            @endfor
        </ul>

        <div class="gd-galat" data-gd-galat hidden role="alert">
            <p data-gd-galat-teks></p>
            <button type="button" class="ct-tombol ct-tombol--sekunder" data-gd-coba>Coba lagi</button>
        </div>
    </div>

    <table class="ct-tabel-tersembunyi" data-gd-tabel>
        <caption>Emisi per kategori, dalam kg CO2e</caption>
        <thead><tr><th scope="col">Kategori</th><th scope="col">Emisi (kg CO2e)</th><th scope="col">Porsi</th></tr></thead>
        <tbody></tbody>
    </table>
</article>
