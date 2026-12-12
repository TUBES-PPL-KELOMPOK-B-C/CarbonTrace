{{-- Bagian Angka beranda memakai empat angka KF-27 Statistik Dampak Komunitas (Alvin-111).
     Hanya membaca cache; jika masih kosong, kerangka tampil dan JS mengambil angkanya dari API. --}}
@push('aset')
    @vite(['resources/css/komunitas-111.css', 'resources/js/statistik-komunitas-111.js'])
@endpush

<section class="lp-bagian lp-bagian--angka" id="angka" aria-labelledby="lp-angka-judul">
    <div class="lp-wadah" data-muncul>
        <header class="lp-kepala lp-kepala--tengah">
            <p class="lp-label">DAMPAK KOMUNITAS</p>
            <h2 class="lp-judul-bagian" id="lp-angka-judul">Jejak yang dipangkas bersama</h2>
        </header>

        <x-statistik-komunitas-111 :statistik="app(\App\Services\RingkasanKomunitas111::class)->tersimpan()" id="lp-angka" />

        <div class="lp-angka-komunitas__kaki">
            <a href="{{ route('komunitas.index') }}" class="lp-angka-komunitas__tautan">
                Lihat statistik komunitas
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>
    </div>
</section>
