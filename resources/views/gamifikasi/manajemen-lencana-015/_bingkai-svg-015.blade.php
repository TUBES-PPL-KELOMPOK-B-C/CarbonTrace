{{-- PBI-13: gambar bingkai profil bergaya bingkai avatar game: cincin logam berkilau dengan
     ornamen yang menyatu (mahkota, daun, duri, kompas, sayap, matahari bersayap Mesir).
     Warna logam dari variabel --g015-1/2/3 kelas .ct-bingkai--<logam> di pembungkusnya, jadi
     contoh di formulir ikut berganti warna tanpa menggambar ulang. Gradien butuh id, jadi tiap
     gambar memakai awalan id acak sendiri supaya aman muncul berkali-kali di satu halaman.
     Dipanggil oleh <x-bingkai-avatar> dan formulir lencana: ['gaya' => 'cincin']. --}}
@php
    $id = 'g015b'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6));
    $gaya = $gaya ?? 'cincin';
    $mesir = $gaya === 'mesir';
@endphp
<svg class="ct-bingkai__svg" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="{{ $id }}m" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" style="stop-color: var(--g015-1)"/>
            <stop offset=".45" style="stop-color: var(--g015-2)"/>
            <stop offset=".7" style="stop-color: var(--g015-1)"/>
            <stop offset="1" style="stop-color: var(--g015-3)"/>
        </linearGradient>
        <linearGradient id="{{ $id }}o" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" style="stop-color: var(--g015-1)"/>
            <stop offset=".55" style="stop-color: var(--g015-2)"/>
            <stop offset="1" style="stop-color: var(--g015-3)"/>
        </linearGradient>
        <linearGradient id="{{ $id }}p" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" style="stop-color: var(--g015-permata-1)"/>
            <stop offset="1" style="stop-color: var(--g015-permata-2)"/>
        </linearGradient>
    </defs>

    {{-- Ornamen di belakang cincin. --}}
    @switch ($gaya)
        @case('daun')
            <path d="M51.1 110.2A51 51 0 0 1 22.1 25.9M68.9 110.2A51 51 0 0 0 97.9 25.9" fill="none" stroke="url(#{{ $id }}o)" stroke-width="1.6"/>
            <g fill="#22C55E" stroke="#14532D" stroke-width=".8">
                <ellipse cx="44.2" cy="108.5" rx="2.8" ry="6.2" transform="rotate(233 44.2 108.5)"/><ellipse cx="33" cy="103.3" rx="2.8" ry="6.2" transform="rotate(247 33 103.3)"/><ellipse cx="23.3" cy="95.4" rx="2.8" ry="6.2" transform="rotate(261 23.3 95.4)"/><ellipse cx="15.8" cy="85.5" rx="2.8" ry="6.2" transform="rotate(275 15.8 85.5)"/><ellipse cx="11" cy="74.1" rx="2.8" ry="6.2" transform="rotate(289 11 74.1)"/><ellipse cx="9" cy="61.8" rx="2.8" ry="6.2" transform="rotate(303 9 61.8)"/><ellipse cx="10.1" cy="49.4" rx="2.8" ry="6.2" transform="rotate(317 10.1 49.4)"/><ellipse cx="14.2" cy="37.6" rx="2.8" ry="6.2" transform="rotate(331 14.2 37.6)"/><ellipse cx="20.9" cy="27.2" rx="2.8" ry="6.2" transform="rotate(345 20.9 27.2)"/>
                <ellipse cx="75.8" cy="108.5" rx="2.8" ry="6.2" transform="rotate(-53 75.8 108.5)"/><ellipse cx="87" cy="103.3" rx="2.8" ry="6.2" transform="rotate(-67 87 103.3)"/><ellipse cx="96.7" cy="95.4" rx="2.8" ry="6.2" transform="rotate(-81 96.7 95.4)"/><ellipse cx="104.2" cy="85.5" rx="2.8" ry="6.2" transform="rotate(-95 104.2 85.5)"/><ellipse cx="109" cy="74.1" rx="2.8" ry="6.2" transform="rotate(-109 109 74.1)"/><ellipse cx="111" cy="61.8" rx="2.8" ry="6.2" transform="rotate(-123 111 61.8)"/><ellipse cx="109.9" cy="49.4" rx="2.8" ry="6.2" transform="rotate(-137 109.9 49.4)"/><ellipse cx="105.8" cy="37.6" rx="2.8" ry="6.2" transform="rotate(-151 105.8 37.6)"/><ellipse cx="99.1" cy="27.2" rx="2.8" ry="6.2" transform="rotate(-165 99.1 27.2)"/>
            </g>
            @break
        @case('gerigi')
            <path d="M54.3 13.8L60 1L65.7 13.8ZM74.8 15.9L80.1 11.5L80.7 18.4ZM88.6 23.4L101.7 18.3L96.6 31.4ZM101.6 39.3L108.5 39.9L104.1 45.2ZM106.2 54.3L119 60L106.2 65.7ZM104.1 74.8L108.5 80.1L101.6 80.7ZM96.6 88.6L101.7 101.7L88.6 96.6ZM80.7 101.6L80.1 108.5L74.8 104.1ZM65.7 106.2L60 119L54.3 106.2ZM45.2 104.1L39.9 108.5L39.3 101.6ZM31.4 96.6L18.3 101.7L23.4 88.6ZM18.4 80.7L11.5 80.1L15.9 74.8ZM13.8 65.7L1 60L13.8 54.3ZM15.9 45.2L11.5 39.9L18.4 39.3ZM23.4 31.4L18.3 18.3L31.4 23.4ZM39.3 18.4L39.9 11.5L45.2 15.9Z"
                  fill="url(#{{ $id }}o)" stroke="var(--g015-3)" stroke-width=".8" stroke-linejoin="round"/>
            @break
        @case('orbit')
            <path d="M60 1L51.7 12.7L60 18L68.3 12.7ZM119 60L107.3 51.7L102 60L107.3 68.3ZM60 119L68.3 107.3L60 102L51.7 107.3ZM1 60L12.7 68.3L18 60L12.7 51.7Z"
                  fill="url(#{{ $id }}o)" stroke="var(--g015-3)" stroke-width=".8" stroke-linejoin="round"/>
            @break
        @case('aurora')
            <g fill="url(#{{ $id }}o)" stroke="var(--g015-3)" stroke-width=".8" stroke-linejoin="round">
                <path d="M55 99C42 105 27 103 13 92c8 2 15 2 21 0-9-2-16-6-21-13 9 4 17 5 24 4-5-2-9-6-11-11 9 7 19 11 30 17z"/>
                <path d="M65 99c13 6 28 4 42-7-8 2-15 2-21 0 9-2 16-6 21-13-9 4-17 5-24 4 5-2 9-6 11-11-9 7-19 11-30 17z"/>
            </g>
            @break
        @case('mesir')
            {{-- Sayap matahari: helai lapis dan emas melebar di atas cincin. --}}
            <g stroke="#0B1B4D" stroke-width=".8" stroke-linejoin="round">
                <path d="M53 16C42 7 25 5 4 11c9 1 15 3 20 6-6 0-11 1-15 3 9 1 17 3 24 7-4 0-7 1-10 3 10 1 19 1 30-4z" fill="#1E3A8A"/>
                <path d="M67 16c11-9 28-11 49-5-9 1-15 3-20 6 6 0 11 1 15 3-9 1-17 3-24 7 4 0 7 1 10 3-10 1-19 1-30-4z" fill="#1E3A8A"/>
            </g>
            <path d="M8 12c14-3 28-2 41 4M13 20c12-1 24 0 35 3M112 12c-14-3-28-2-41 4M107 20c-12-1-24 0-35 3" fill="none" stroke="#E2B23A" stroke-width="1.4"/>
            @break
    @endswitch

    {{-- Cincin logam: pita utama, kilap tepi luar, bayangan tepi dalam. --}}
    <circle cx="60" cy="60" r="44" fill="none" stroke="url(#{{ $id }}m)" stroke-width="7.5"/>
    @if ($mesir)
        {{-- Tatahan lapis di tengah pita emas. --}}
        <circle cx="60" cy="60" r="44" fill="none" stroke="#1E3A8A" stroke-width="3.2" stroke-dasharray="7 4.5"/>
    @endif
    <circle cx="60" cy="60" r="47.8" fill="none" stroke="rgba(255,255,255,.45)" stroke-width=".8"/>
    <circle cx="60" cy="60" r="40.2" fill="none" stroke="rgba(0,0,0,.55)" stroke-width="1"/>

    {{-- Ornamen di depan cincin. --}}
    @switch ($gaya)
        @case('cincin')
            <path d="M47 21L44.5 7.5L52.5 13L60 3L67.5 13L75.5 7.5L73 21Z" fill="url(#{{ $id }}o)" stroke="var(--g015-3)" stroke-width=".9" stroke-linejoin="round"/>
            <g fill="var(--g015-1)" stroke="var(--g015-3)" stroke-width=".6"><circle cx="44.5" cy="7.5" r="2"/><circle cx="60" cy="3" r="2"/><circle cx="75.5" cy="7.5" r="2"/></g>
            <circle cx="60" cy="15" r="2.8" fill="url(#{{ $id }}p)" stroke="var(--g015-3)" stroke-width=".6"/>
            <path d="M60 99L66 106L60 115L54 106Z" fill="url(#{{ $id }}p)" stroke="var(--g015-3)" stroke-width=".9" stroke-linejoin="round"/>
            @break
        @case('orbit')
            <path d="M60 6L56.5 10.6L60 14L63.5 10.6ZM114 60L109.4 56.5L106 60L109.4 63.5ZM60 114L63.5 109.4L60 106L56.5 109.4ZM6 60L10.6 63.5L14 60L10.6 56.5Z" fill="url(#{{ $id }}p)"/>
            @break
        @case('aurora')
            <path d="M60 94L69 103L60 116L51 103Z" fill="url(#{{ $id }}p)" stroke="var(--g015-3)" stroke-width=".9" stroke-linejoin="round"/>
            <path d="M60 97L64 103L60 109" fill="none" stroke="rgba(255,255,255,.55)" stroke-width=".9"/>
            @break
        @case('daun')
            <circle cx="60" cy="107" r="4" fill="url(#{{ $id }}p)" stroke="var(--g015-3)" stroke-width=".8"/>
            @break
        @case('mesir')
            {{-- Cakram matahari Ra dengan ular uraeus, lalu ankh di bawah. --}}
            <circle cx="60" cy="12" r="8" fill="#F59E0B" stroke="#7C2D12" stroke-width="1"/>
            <path d="M55.5 20c-2-1.5-2.4-4.4-.6-6.2M64.5 20c2-1.5 2.4-4.4.6-6.2" fill="none" stroke="#DC2626" stroke-width="1.6" stroke-linecap="round"/>
            <path d="M60 99.5c-2.6 0-4 1.8-4 3.8s1.6 3.4 4 4.6c2.4-1.2 4-2.6 4-4.6s-1.4-3.8-4-3.8zM55 108.5h10M60 108v10" fill="none" stroke="#7C2D12" stroke-width="4" stroke-linecap="round"/>
            <path d="M60 99.5c-2.6 0-4 1.8-4 3.8s1.6 3.4 4 4.6c2.4-1.2 4-2.6 4-4.6s-1.4-3.8-4-3.8zM55 108.5h10M60 108v10" fill="none" stroke="#FBBF24" stroke-width="2.2" stroke-linecap="round"/>
            @break
    @endswitch
</svg>
