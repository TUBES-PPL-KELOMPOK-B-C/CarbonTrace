{{-- Tombol lampu pengubah tema tampilan (Hijau Zamrud, Putih Bersih, Ungu Malam, Biru Samudra) --}}
@php
    $varianPublik = $publik ?? false;
    $daftarTema = [
        ['emerald', 'Hijau Zamrud', 'Bawaan CarbonTrace', 'linear-gradient(135deg, #0E3B2E 45%, #A3E635)'],
        ['terang', 'Putih Bersih', 'Mode terang nyaman dibaca', 'linear-gradient(135deg, #FFFFFF 52%, #059669)'],
        ['cyan', 'Cyan Neon', 'Segar futuristik bernuansa aqua', 'linear-gradient(135deg, #0A313A 45%, #22D3EE)'],
        ['merah', 'Merah Krimson', 'Tegas elegan bernuansa rubi', 'linear-gradient(135deg, #3B111E 45%, #FB7185)'],
        ['ungu', 'Ungu Malam', 'Elegan gelap keunguan', 'linear-gradient(135deg, #1E1142 45%, #E879F9)'],
        ['samudra', 'Biru Samudra', 'Tenang bernuansa laut', 'linear-gradient(135deg, #082038 45%, #38BDF8)'],
        ['senja', 'Emas Senja', 'Hangat mewah bernuansa amber', 'linear-gradient(135deg, #38250B 45%, #FCD34D)'],
    ];
@endphp
<div class="tm-wadah" data-tema-wadah>
    <button type="button"
            class="tm-tombol {{ $varianPublik ? 'tm-tombol--publik' : '' }}"
            data-tema-tombol
            aria-haspopup="menu"
            aria-expanded="false"
            title="Ubah tema warna"
            aria-label="Ubah tema warna tampilan">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M9 18h6"/>
            <path d="M10 21h4"/>
            <path d="M12 2v2"/>
            <path d="m4.9 4.9 1.4 1.4"/>
            <path d="m19.1 4.9-1.4 1.4"/>
            <path d="M12 6a5 5 0 0 0-3.2 8.8c.6.5 1.1 1.3 1.2 2.2h4c.1-.9.6-1.7 1.2-2.2A5 5 0 0 0 12 6Z"/>
        </svg>
    </button>
    <div class="tm-menu" role="menu" aria-label="Pilihan tema tampilan" data-tema-menu hidden>
        <p class="tm-menu__judul">Tema Tampilan</p>
        @foreach ($daftarTema as [$kode, $nama, $ket, $warna])
            <button type="button" class="tm-opsi" role="menuitemradio" aria-checked="false" data-tema-opsi="{{ $kode }}">
                <span class="tm-opsi__contoh" style="background: {{ $warna }}" aria-hidden="true"></span>
                <span class="tm-opsi__teks">
                    <span class="tm-opsi__nama">{{ $nama }}</span>
                    <span class="tm-opsi__ket">{{ $ket }}</span>
                </span>
                <svg class="tm-opsi__cek" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m5 12 5 5L20 7"/>
                </svg>
            </button>
        @endforeach
    </div>
</div>
