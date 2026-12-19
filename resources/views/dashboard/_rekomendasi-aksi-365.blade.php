<section class="ds-rekom" data-rekomendasi-aksi data-api="{{ url('/api/rekomendasi/saya') }}" aria-labelledby="ds-rekom-judul" aria-busy="true">
    <div class="ds-kartu__kepala">
        <div>
            <h2 class="ds-kartu__judul" id="ds-rekom-judul">Rekomendasi aksi</h2>
            <p class="ds-rekom__pengantar">Langkah sederhana yang bisa kamu lakukan untuk menurunkan emisi.</p>
        </div>
    </div>

    <div class="ds-rekom__memuat" data-rekom-memuat aria-hidden="false">
        <span class="ds-rekom__kerangka"></span><span class="ds-rekom__kerangka"></span><span class="ds-rekom__kerangka"></span>
    </div>
    <div class="ds-rekom__daftar" data-rekom-daftar hidden></div>
    <div class="ds-rekom__kosong" data-rekom-kosong hidden>
        <p>Belum ada rekomendasi untukmu. Pertahankan kebiasaan baikmu.</p>
    </div>
    <div class="ds-rekom__galat" data-rekom-galat hidden>
        <p>Rekomendasi gagal dimuat.</p><button class="ct-tombol ct-tombol--sekunder" type="button" data-rekom-coba>Coba lagi</button>
    </div>
</section>
