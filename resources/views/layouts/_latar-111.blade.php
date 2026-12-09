{{-- Latar semua halaman setelah masuk: ilustrasi bukit dan hutan pinus saat senja, digambar sendiri
     sebagai SVG (tanpa foto dari luar). Kartu kaca di atasnya mengaburkan latar ini sehingga tampak mengilap.
     Hanya hiasan: tersembunyi dari pembaca layar dan tidak menerima klik. --}}
<div class="ap-latar" aria-hidden="true">
    <svg class="ap-latar__gambar" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" focusable="false">
        <defs>
            <linearGradient id="dsl-langit" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#123F31"/>
                <stop offset=".45" stop-color="#0C2A21"/>
                <stop offset="1" stop-color="#06130E"/>
            </linearGradient>
            <radialGradient id="dsl-matahari" cx="1090" cy="210" r="520" gradientUnits="userSpaceOnUse">
                <stop offset="0" stop-color="#E7FBB0" stop-opacity=".55"/>
                <stop offset=".18" stop-color="#A3E635" stop-opacity=".28"/>
                <stop offset=".55" stop-color="#10B981" stop-opacity=".10"/>
                <stop offset="1" stop-color="#10B981" stop-opacity="0"/>
            </radialGradient>
            <linearGradient id="dsl-sinar" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#ECFCCB" stop-opacity=".14"/>
                <stop offset="1" stop-color="#ECFCCB" stop-opacity="0"/>
            </linearGradient>
            <linearGradient id="dsl-bukit-jauh" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#1E5A45"/>
                <stop offset="1" stop-color="#103A2D"/>
            </linearGradient>
            <linearGradient id="dsl-bukit-tengah" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#14473A"/>
                <stop offset="1" stop-color="#0A271F"/>
            </linearGradient>
            <linearGradient id="dsl-danau" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#3DDC97" stop-opacity=".1"/>
                <stop offset="1" stop-color="#0B2A21" stop-opacity="0"/>
            </linearGradient>
            <filter id="dsl-kabur" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="14"/></filter>
            <filter id="dsl-kabur-tipis"><feGaussianBlur stdDeviation="2.5"/></filter>
            <filter id="dsl-butir">
                <feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="2" stitchTiles="stitch"/>
                <feColorMatrix values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 .5 0"/>
            </filter>
            <path id="dsl-pinus" d="M0 0 L-14 30 H-6 L-20 58 H-8 L-26 92 H26 L8 58 H20 L6 30 H14 Z"/>
        </defs>

        <rect width="1440" height="900" fill="url(#dsl-langit)"/>
        <rect width="1440" height="900" fill="url(#dsl-matahari)"/>
        <circle cx="1090" cy="210" r="46" fill="#F7FEE7" opacity=".55" filter="url(#dsl-kabur)"/>

        {{-- sinar matahari menembus dari kanan atas --}}
        <g fill="url(#dsl-sinar)">
            <polygon points="1090,210 760,900 900,900"/>
            <polygon points="1090,210 1010,900 1110,900"/>
            <polygon points="1090,210 1250,900 1400,900"/>
            <polygon points="1090,210 540,900 610,900"/>
        </g>

        {{-- bukit berlapis dari jauh ke dekat --}}
        <path d="M0 520 C180 430 330 470 470 420 C640 360 760 450 920 400 C1080 350 1220 420 1440 360 V900 H0 Z" fill="url(#dsl-bukit-jauh)" opacity=".75"/>
        <path d="M0 600 C160 540 300 600 470 560 C650 515 760 590 960 545 C1140 505 1280 570 1440 530 V900 H0 Z" fill="url(#dsl-bukit-tengah)"/>
        <ellipse cx="760" cy="660" rx="520" ry="26" fill="url(#dsl-danau)"/>

        {{-- deretan pinus di punggung bukit tengah --}}
        <g fill="#0B2E24" filter="url(#dsl-kabur-tipis)">
            @foreach ([[40, 560, .9], [95, 548, 1.1], [150, 560, .8], [1180, 520, 1], [1235, 512, 1.25], [1290, 528, .9], [1345, 516, 1.1], [1400, 524, .85]] as [$x, $y, $s])
                <use href="#dsl-pinus" transform="translate({{ $x }} {{ $y - 92 * $s }}) scale({{ $s }})"/>
            @endforeach
        </g>

        <path d="M0 700 C200 650 380 700 560 670 C760 640 900 700 1100 665 C1260 640 1360 680 1440 660 V900 H0 Z" fill="#071D16"/>

        {{-- pinus dekat, gelap dan besar di kedua sisi --}}
        <g fill="#04120D">
            @foreach ([[-10, 700, 2.6], [70, 690, 3.2], [150, 705, 2.3], [1300, 690, 2.8], [1380, 680, 3.4], [1450, 700, 2.4]] as [$x, $y, $s])
                <use href="#dsl-pinus" transform="translate({{ $x }} {{ $y - 92 * $s }}) scale({{ $s }})"/>
            @endforeach
        </g>

        {{-- daun besar yang kabur di latar depan, memberi kesan kedalaman --}}
        <g filter="url(#dsl-kabur)" opacity=".55">
            <path d="M-40 900 C40 760 180 700 300 720 C250 820 120 900 -40 900 Z" fill="#10B981"/>
            <path d="M1480 120 C1380 60 1260 80 1200 150 C1300 190 1420 180 1480 120 Z" fill="#A3E635" opacity=".6"/>
        </g>

        <rect width="1440" height="900" filter="url(#dsl-butir)" opacity=".05"/>
    </svg>
</div>
