{{-- Lambang CarbonTrace, dipakai ulang lewat <use href="#ct-lambang"> di layouts/aplikasi-111 dan
     layouts/publik-022. Bentuknya ikon aplikasi: kotak bersudut bulat bergradasi lime ke hijau
     dengan kilau di atas; di dalamnya huruf C (Carbon) yang ujungnya tumbuh daun, diikuti tiga
     titik jejak (Trace). Warnanya tetap, tidak mengikuti currentColor. --}}
<svg class="{{ $kelas }}" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="ct-lambang-latar" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#BEF264"/>
            <stop offset=".45" stop-color="#34D399"/>
            <stop offset="1" stop-color="#0E9F6E"/>
        </linearGradient>
        <linearGradient id="ct-lambang-kilau" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#fff" stop-opacity=".45"/>
            <stop offset=".5" stop-color="#fff" stop-opacity="0"/>
        </linearGradient>
    </defs>
    <symbol id="ct-lambang" viewBox="0 0 64 64">
        <rect x="2" y="2" width="60" height="60" rx="18" fill="url(#ct-lambang-latar)" stroke="none"/>
        <rect x="2" y="2" width="60" height="60" rx="18" fill="url(#ct-lambang-kilau)" stroke="none"/>
        <rect x="2.75" y="2.75" width="58.5" height="58.5" rx="17.25" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="1.5"/>
        <g fill="#052E1F" stroke="none">
            {{-- huruf C --}}
            <path d="M39.96 25.64A13 13 0 1 0 39.96 42.36" fill="none" stroke="#052E1F" stroke-width="6" stroke-linecap="round"/>
            {{-- daun yang tumbuh dari ujung atas C --}}
            <path d="M38.5 26.5C38 18.5 43 13.5 51.5 12c1 8-4 13.5-13 14.5Z"/>
            <path d="M40.5 24.5 47.5 16.5" fill="none" stroke="#34D399" stroke-width="1.6" stroke-linecap="round"/>
            {{-- jejak --}}
            <circle cx="45.6" cy="46.6" r="2.7"/>
            <circle cx="51.4" cy="49.2" r="2.1"/>
            <circle cx="56" cy="50.6" r="1.5"/>
        </g>
    </symbol>
</svg>
