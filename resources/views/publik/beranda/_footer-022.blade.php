@php
    // Di halaman selain beranda, tautan bagian diarahkan kembali ke beranda.
    $dasar = request()->routeIs('beranda') ? '' : route('beranda');
@endphp

<footer class="lp-kaki" id="tentang">
    <div class="lp-wadah">
        <div class="lp-kaki__kisi">
            <div class="lp-kaki__merek">
                <a href="{{ $dasar }}#beranda" class="lp-merek">
                    <svg class="lp-lambang lp-lambang--kecil" aria-hidden="true" focusable="false"><use href="#ct-lambang"/></svg>
                    <span class="lp-merek__nama">CARBONTRACE</span>
                </a>
                <p class="lp-kaki__deskripsi">Platform Pelacakan dan Pemangkasan Jejak Karbon Harian</p>
            </div>

            <nav class="lp-kaki__kolom" aria-labelledby="lp-kaki-produk">
                <h2 class="lp-kaki__judul" id="lp-kaki-produk">Produk</h2>
                <ul>
                    <li><a href="{{ $dasar }}#fitur">Fitur</a></li>
                    <li><a href="{{ Route::has('kalkulator.index') ? route('kalkulator.index') : $dasar.'#pratinjau' }}">Kalkulator</a></li>
                    <li><a href="{{ $dasar }}#cara-kerja">Cara Kerja</a></li>
                    <li><a href="{{ Route::has('komunitas.index') ? route('komunitas.index') : $dasar.'#angka' }}">Dampak Komunitas</a></li>
                    <li><a href="{{ route('auth.masuk') }}">Masuk</a></li>
                </ul>
            </nav>

            <nav class="lp-kaki__kolom" aria-labelledby="lp-kaki-edukasi">
                <h2 class="lp-kaki__judul" id="lp-kaki-edukasi">Edukasi</h2>
                <ul>
                    {{-- TODO: arahkan ke halaman masing-masing setelah fiturnya selesai; sementara ke bagian halaman ini --}}
                    <li><a href="{{ $dasar }}#edukasi">Artikel</a></li>
                    <li><a href="{{ $dasar }}#edukasi">Rekomendasi Aksi</a></li>
                    <li><a href="{{ $dasar }}#fitur">Tantangan</a></li>
                </ul>
            </nav>

            <nav class="lp-kaki__kolom" aria-labelledby="lp-kaki-tentang">
                <h2 class="lp-kaki__judul" id="lp-kaki-tentang">Tentang</h2>
                <ul>
                    {{-- TODO: halaman Tim Pengembang, Sumber Data, dan Kontak belum ada --}}
                    <li><a href="#">Tim Pengembang</a></li>
                    <li><a href="#">Sumber Data</a></li>
                    <li><a href="#">Kontak</a></li>
                </ul>
            </nav>
        </div>
    </div>

    <div class="lp-kaki__bawah">
        <p>2026 CarbonTrace — Proyek Pengembangan Perangkat Lunak, Telkom University</p>
    </div>
</footer>
