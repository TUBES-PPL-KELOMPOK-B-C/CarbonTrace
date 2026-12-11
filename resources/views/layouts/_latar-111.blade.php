{{-- Latar semua halaman setelah masuk: tekstur gelombang air hijau zamrud (latar-air-111.jpg)
     dengan 3 lapis arus seamless looping (arus utama, arus balas berlawanan, & riak berputar)
     berbasis transform GPU-only sehingga lincah, mengalir tanpa putus, dan tetap mulus 120fps.
     Hanya hiasan: tersembunyi dari pembaca layar, tidak menerima klik, dan berhenti otomatis
     bila pengguna mengaktifkan prefers-reduced-motion. --}}
<div class="ap-latar" aria-hidden="true" style="--ap-air-img: url('{{ asset('images/latar-air-111.jpg') }}')">
    <div class="ap-latar__arus ap-latar__arus--utama">
        <span class="ap-latar__ubin"></span>
        <span class="ap-latar__ubin ap-latar__ubin--cermin"></span>
        <span class="ap-latar__ubin"></span>
    </div>
    <div class="ap-latar__arus ap-latar__arus--balas">
        <span class="ap-latar__ubin ap-latar__ubin--balik"></span>
        <span class="ap-latar__ubin ap-latar__ubin--cermin-balik"></span>
        <span class="ap-latar__ubin ap-latar__ubin--balik"></span>
    </div>
    <div class="ap-latar__riak"></div>
</div>
