{{-- KF-22 Grafik Tren Emisi (fitur pendukung, Alvin-111). Garis digambar sebagai SVG oleh
     resources/js/grafik-tren-111.js dari GET /api/dashboard/tren, saat halaman dibuka dan setiap
     rentang diganti. Tabel tersembunyi membawa angka yang sama untuk pembaca layar. --}}
@props(['adaTarget' => false])

<article class="ds-kartu gt" data-grafik-tren data-api="{{ route('dashboard.tren') }}" aria-labelledby="gt-judul">
    <div class="gt-kepala">
        <h2 class="ds-kartu__judul" id="gt-judul">Tren emisi <span data-gt-judul>7 hari</span></h2>
        <fieldset class="gt-rentang">
            <legend class="ct-tabel-tersembunyi">Pilih rentang grafik</legend>
            <button type="button" class="gt-rentang__tombol" data-rentang="7" aria-pressed="true">7 hari</button>
            <button type="button" class="gt-rentang__tombol" data-rentang="30" aria-pressed="false">30 hari</button>
            @if ($adaTarget)
                <button type="button" class="gt-rentang__tombol" data-rentang="target" aria-pressed="false">Periode Target</button>
            @endif
        </fieldset>
    </div>

    <p class="gt-ringkas" data-gt-ringkas aria-live="polite"></p>

    <div class="ct-grafik-garis gt-wadah" data-gt-wadah aria-busy="false">
        <svg class="gt-svg" data-gt-svg role="img" aria-label="Grafik garis emisi harian; angkanya ada di tabel sesudah grafik" tabindex="0"></svg>

        {{-- Memuat: kerangka berbentuk grafik, ukurannya sama dengan grafik asli --}}
        <div class="gt-kerangka" data-gt-kerangka aria-hidden="true">
            <svg viewBox="0 0 400 120" preserveAspectRatio="none">
                <line x1="0" y1="30" x2="400" y2="30"/><line x1="0" y1="65" x2="400" y2="65"/><line x1="0" y1="100" x2="400" y2="100"/>
                <polyline points="8,92 70,74 130,82 200,46 265,60 330,34 392,44"/>
            </svg>
        </div>

        <p class="gt-kosong" data-gt-kosong hidden>Belum ada data untuk rentang ini.</p>

        <div class="gt-galat" data-gt-galat hidden role="alert">
            <p data-gt-galat-teks></p>
            <button type="button" class="ct-tombol ct-tombol--sekunder" data-gt-coba>Coba lagi</button>
        </div>

        <div class="gt-tip" data-gt-tip hidden></div>
    </div>

    <div class="gt-legenda" aria-hidden="true">
        <span><i></i>Emisi harian</span>
        <span><i class="gt-putus"></i>Rata-rata harian periode sebelumnya</span>
    </div>

    <table class="ct-tabel-tersembunyi" data-gt-tabel>
        <caption>Emisi per hari, dalam kg CO2e</caption>
        <thead><tr><th scope="col">Tanggal</th><th scope="col">Emisi (kg CO2e)</th></tr></thead>
        <tbody></tbody>
    </table>
</article>
