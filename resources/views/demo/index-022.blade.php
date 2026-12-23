@php
    $ikon = [
        'dashboard' => '<path d="M4 13h6V4H4zM14 20h6v-9h-6zM14 4v4h6V4zM4 20h6v-4H4z"/>',
        'aktivitas' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v8M8 12h8"/>',
        'catat' => '<path d="M12 5v14M5 12h14"/>',
        'riwayat' => '<path d="M4 12a8 8 0 1 0 2.3-5.7L4 8.6"/><path d="M4 4v4.6h4.6M12 8v4l3 2"/>',
        'template' => '<path d="M4 5h16v3H4zM4 12h7v7H4zM15 12h5v7h-5z"/>',
        'target' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r=".8"/>',
        'pengingat' => '<circle cx="12" cy="13" r="7"/><path d="M12 9v4l2 2M5 4 2 7M19 4l3 3"/>',
        'laporan' => '<path d="M6 3h9l4 4v14H6zM15 3v4h4M9 12h7M9 16h7"/>',
        'tantangan' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
        'tantangan-saya' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/><path d="m13 18 2 2 4-4"/>',
        'kategori' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
        'faktor' => '<path d="M4 20h16M7 16V9M12 16V5M17 16v-4"/>',
        'konversi' => '<path d="M4 8h13l-3-3M20 16H7l3 3"/>',
        'lencana' => '<circle cx="12" cy="9" r="5"/><path d="M8.5 13.5L7 21l5-2.5L17 21l-1.5-7.5"/>',
        'peringkat' => '<path d="M8 21V11H4v10zM14 21V5h-4v16zM20 21v-7h-4v7z"/>',
        'edukasi' => '<path d="M4 5h6a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H4zM20 5h-6a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h6z"/>',
        'rekomendasi' => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.8 10.6c.7.6 1.3 1.4 1.5 2.4h4.6c.2-1 .8-1.8 1.5-2.4A6 6 0 0 0 12 3Z"/>',
        'pengumuman' => '<path d="M4 10v4h3l6 4V6L7 10zM17 9a4 4 0 0 1 0 6"/>',
        'balasan' => '<path d="M5 6h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H9l-4 3v-3H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Z"/>',
        'profil' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'rumah' => '<path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21v-7h6v7"/>',
        'kuis' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .8-1 1.5V14M12 17h.01"/>',
        'pengguna' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5.5 6.5-5.5s5.5 2 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c1.8.8 3 2.5 3.5 5.2"/>',
        'kalkulator' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M12 11h2M16 11h0M8 15h2M12 15h2M16 15h0"/>',
        'komunitas' => '<path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Z"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10Z"/>',
    ];

    $menu = [
        ['Dashboard', 'dashboard', 'dashboard', []],
        ['Aktivitas', null, 'aktivitas', [
            ['Catat Aktivitas', 'aktivitas-buat', 'catat'],
            ['Riwayat', 'aktivitas', 'riwayat'],
            ['Template Rutin', 'template', 'template'],
        ]],
        ['Target', null, 'target', [
            ['Target Emisi', 'target', 'target'],
            ['Pengingat', 'pengingat', 'pengingat'],
            ['Laporan', 'laporan', 'laporan'],
        ]],
        ['Tantangan', null, 'tantangan', [
            ['Cari Tantangan', 'tantangan', 'tantangan'],
            ['Tantangan Saya', 'tantangan-saya', 'tantangan-saya'],
        ]],
        ['Lencana', 'lencana', 'lencana', []],
        ['Papan Peringkat', 'peringkat', 'peringkat', []],
        ['Edukasi', 'edukasi', 'edukasi', []],
        ['Profil', null, 'profil', [
            ['Profil Saya', 'profil', 'profil'],
            ['Rumah Tangga', 'rumah', 'rumah'],
            ['Kuis Awal', 'kuis-awal', 'kuis'],
        ]],
        ['Publik', null, 'komunitas', [
            ['Kalkulator Publik', 'kalkulator', 'kalkulator'],
            ['Dampak Komunitas', 'komunitas', 'komunitas'],
        ]],
    ];

    $adminMenu = [
        ['Manajemen Pengguna', 'admin-pengguna', 'pengguna', []],
        ['Bank Soal Kuis', 'admin-kuis', 'kuis', []],
        ['Hasil Kuis Awal', 'admin-kuis-hasil', 'kuis', []],
        ['Kategori Emisi', 'admin-kategori', 'kategori', []],
        ['Faktor Emisi', 'admin-faktor', 'faktor', []],
        ['Konversi Satuan', 'admin-konversi', 'konversi', []],
        ['Kelola Lencana', 'admin-lencana', 'lencana', []],
        ['Kelola Tantangan', 'admin-tantangan', 'tantangan', []],
        ['Kelola Edukasi', null, 'edukasi', [
            ['Kelola Artikel', 'admin-artikel', 'edukasi'],
            ['Rekomendasi Aksi', 'admin-rekomendasi', 'rekomendasi'],
            ['Pengumuman', 'admin-pengumuman', 'pengumuman'],
            ['Moderasi Balasan', 'admin-balasan', 'balasan'],
        ]],
    ];

    $menuBawah = [
        ['Dashboard', 'dashboard', 'dashboard'],
        ['Catat', 'aktivitas-buat', 'catat'],
        ['Edukasi', 'edukasi', 'edukasi'],
        ['Target', 'target', 'target'],
        ['Profil', 'profil', 'profil'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title id="dm-doc-title">Dashboard — CarbonTrace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">

    @include('layouts._init-tema-111')
    @vite([
        'resources/css/app.css',
        'resources/js/app.js',
        'resources/css/beranda-022.css',
        'resources/css/aplikasi-111.css',
        'resources/js/aplikasi-111.js',
        'resources/css/dashboard-111.css',
        'resources/css/rekomendasi-aksi-365.css',
        'resources/css/papan-peringkat-314.css',
        'resources/css/demo-presentasi-022.css',
        'resources/js/demo-presentasi-022.js',
        'resources/css/tema-111.css',
        'resources/js/tema-111.js',
    ])
</head>
<body class="ap dm-body" data-beranda-url="{{ route('beranda') }}">
    @include('layouts._lambang-111', ['kelas' => 'ap-simbol'])
    @include('layouts._latar-111')

    <a href="#isi" class="ap-lewati">Langsung ke isi</a>

    <aside class="ap-sisi" aria-label="Navigasi samping">
        <a href="#dashboard" class="ap-merek" data-dm-nav="dashboard" title="Ke Dashboard" aria-label="CarbonTrace, ke Dashboard">
            <svg class="ap-merek__lambang" aria-hidden="true" focusable="false"><use href="#ct-lambang"/></svg>
            <span class="ap-merek__teks">CARBONTRACE</span>
        </a>

        <nav aria-label="Menu aplikasi">
            <ul class="ap-menu">
                @foreach ($menu as [$label, $halaman, $kunciIkon, $sub])
                    <li>
                        @if ($sub)
                            @php $bukaBawaan = in_array($kunciIkon, ['aktivitas', 'target'], true); @endphp
                            <details class="ap-kelompok" data-dm-kelompok="{{ $kunciIkon }}" @if ($bukaBawaan) open @endif>
                                <summary class="ap-menu__tautan" title="{{ $label }}">
                                    <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $ikon[$kunciIkon] !!}</svg>
                                    <span class="ap-menu__label">{{ $label }}</span>
                                    <svg class="ap-ikon ap-kelompok__panah" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>
                                </summary>
                                <ul class="ap-submenu">
                                    @foreach ($sub as [$subLabel, $subHalaman, $subIkon])
                                        <li>
                                            <a href="#{{ $subHalaman }}" class="ap-menu__tautan" data-dm-nav="{{ $subHalaman }}" title="{{ $subLabel }}">
                                                <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $ikon[$subIkon] !!}</svg>
                                                <span class="ap-menu__label">{{ $subLabel }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @else
                            <a href="#{{ $halaman }}" class="ap-menu__tautan" data-dm-nav="{{ $halaman }}" title="{{ $label }}">
                                <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $ikon[$kunciIkon] !!}</svg>
                                <span class="ap-menu__label">{{ $label }}</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div id="dm-admin-section">
                <p class="ap-menu__kelompok-judul">Administrator</p>
                <ul class="ap-menu">
                    @foreach ($adminMenu as [$label, $halaman, $kunciIkon, $sub])
                        <li>
                            @if ($sub)
                                <details class="ap-kelompok" data-dm-kelompok="admin-{{ $kunciIkon }}" open>
                                    <summary class="ap-menu__tautan" title="{{ $label }}">
                                        <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $ikon[$kunciIkon] !!}</svg>
                                        <span class="ap-menu__label">{{ $label }}</span>
                                        <svg class="ap-ikon ap-kelompok__panah" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>
                                    </summary>
                                    <ul class="ap-submenu">
                                        @foreach ($sub as [$subLabel, $subHalaman, $subIkon])
                                            <li>
                                                <a href="#{{ $subHalaman }}" class="ap-menu__tautan" data-dm-nav="{{ $subHalaman }}" title="{{ $subLabel }}">
                                                    <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $ikon[$subIkon] !!}</svg>
                                                    <span class="ap-menu__label">{{ $subLabel }}</span>
                                                    @if ($subHalaman === 'admin-balasan')
                                                        <span class="dm-nav-badge" id="dm-badge-balasan" hidden>0</span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @else
                                <a href="#{{ $halaman }}" class="ap-menu__tautan" data-dm-nav="{{ $halaman }}" title="{{ $label }}">
                                    <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $ikon[$kunciIkon] !!}</svg>
                                    <span class="ap-menu__label">{{ $label }}</span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>

        <div class="ap-keluar">
            <a href="{{ route('beranda') }}" class="ap-menu__tautan" title="Keluar">
                <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>
                <span class="ap-menu__label">Keluar</span>
            </a>
        </div>
    </aside>

    <div class="ap-utama">
        <header class="ap-atas">
            <h1 class="ap-atas__judul" id="dm-page-title">Dashboard</h1>
            <div class="ap-atas__aksi">
                @include('layouts._pemilih-tema-111')
                <div class="ap-notif" id="dm-notif-wrap">
                    <button type="button" class="ap-lonceng" id="dm-notif-btn" aria-expanded="false" aria-controls="dm-notif-panel" aria-label="Notifikasi">
                        <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 16V11a6 6 0 1 1 12 0v5l1.5 2h-15z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                    </button>
                    <span class="ap-lonceng__jumlah" id="dm-notif-count" hidden>0</span>
                    <div class="ap-notif__panel" id="dm-notif-panel" hidden>
                        <div class="ap-notif__kepala">
                            <p class="ap-notif__judul">Notifikasi</p>
                            <button type="button" class="ap-notif__baca-semua" id="dm-notif-read-all">Tandai semua dibaca</button>
                        </div>
                        <div id="dm-notif-list"></div>
                    </div>
                </div>

                <a href="#profil" class="ap-pengguna" data-dm-nav="profil" title="Buka profil">
                    <span class="ap-avatar" id="dm-topbar-avatar" aria-hidden="true">A</span>
                    <span class="ap-pengguna__nama" id="dm-topbar-name">Alvin</span>
                </a>

                <a href="{{ route('beranda') }}" class="ap-keluar-atas" aria-label="Keluar">
                    <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>
                </a>
            </div>
        </header>

        <main id="isi" class="ap-isi" tabindex="-1">
            <div id="dm-toast-host" class="dm-toast-host" aria-live="polite"></div>
            <div id="dm-root"></div>
        </main>
    </div>

    <div id="dm-modal-host" class="dm-modal-backdrop" hidden>
        <div class="dm-modal" role="dialog" aria-modal="true" aria-labelledby="dm-modal-title">
            <div class="dm-modal__head">
                <h2 id="dm-modal-title" class="dm-modal__title"></h2>
                <button type="button" class="dm-modal__close" id="dm-modal-close" aria-label="Tutup">&times;</button>
            </div>
            <div id="dm-modal-body" class="dm-modal__body"></div>
        </div>
    </div>

    <nav class="ap-bawah" aria-label="Menu utama">
        @foreach ($menuBawah as [$label, $halaman, $kunciIkon])
            <a href="#{{ $halaman }}" class="ap-bawah__tautan" data-dm-nav="{{ $halaman }}">
                <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $ikon[$kunciIkon] !!}</svg>
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
</body>
</html>
