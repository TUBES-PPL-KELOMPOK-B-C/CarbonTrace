@extends('layouts.aplikasi-111')

@section('judul', 'Kelola Tantangan')

@push('aset')
    @vite(['resources/css/gamifikasi-015.css'])
    {{-- Tanpa JavaScript, kerangka muat tidak pernah diganti, jadi langsung tampilkan isinya. --}}
    <noscript>
        <style>
            [data-kerangka] { display: none !important; }
            [data-isi][hidden] { display: block !important; }
            [data-panel][hidden] { display: block !important; }
        </style>
    </noscript>
@endpush

@php
    // Keadaan galat: setelah validasi gagal, panel yang tadi dikirim dibuka lagi supaya pesan
    // galatnya terlihat, bukan tersembunyi di balik panel yang sudah tertutup.
    $panelGalat = $errors->any() ? old('_panel') : null;

    // Tab yang terbuka ikut tab panel yang galat, supaya baris yang sedang diubah tetap terlihat.
    $tabTerbuka = $errors->any() ? (old('_tab') ?: $tabAktif) : $tabAktif;

    $kepalaTabel = ['Tantangan', 'Periode', 'Garis Waktu', 'Target', 'Poin', 'Peserta', 'Aksi'];
@endphp

@section('isi')
    <x-notifikasi />

    {{-- Keadaan memuat: kerangka tabel lima baris, terlihat sampai halaman selesai diurai. --}}
    <div data-kerangka aria-hidden="true">
        <x-kerangka jenis="tabel" :jumlah="5" />
    </div>

    <div data-isi hidden>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm m-0" style="color: var(--ct-text-muted); max-width: 56ch;">
                Status tantangan tidak diatur manual — berjalan, akan datang, dan berakhir dihitung
                dari periodenya terhadap tanggal hari ini di zona Asia/Jakarta.
            </p>
            <x-tombol varian="utama" data-buka-panel="panel-tantangan-tambah">Buat Tantangan</x-tombol>
        </div>

        @if ($semua->isEmpty())
            <x-kosong pesan="Belum ada tantangan"
                      subpesan="Buat tantangan pertama untuk mendorong satu perubahan kebiasaan dalam periode tertentu.">
                <x-slot:aksi>
                    <x-tombol varian="utama" data-buka-panel="panel-tantangan-tambah">Buat Tantangan</x-tombol>
                </x-slot:aksi>
            </x-kosong>
        @else
            <x-tab
                :item="collect(\App\Models\Challenge015::STATUS)->map(fn ($label, $id) => [
                    'id' => $id,
                    'label' => $label.' ('.$tab[$id]->count().')',
                ])->values()->all()"
                :aktif="$tabTerbuka"
                data-tablist
                class="mb-4"
            />

            @foreach (\App\Models\Challenge015::STATUS as $id => $label)
                <div data-panel-tab="{{ $id }}" role="tabpanel" aria-label="{{ $label }}"
                     @unless ($id === $tabTerbuka) hidden @endunless>
                    @if ($tab[$id]->isEmpty())
                        <x-kosong
                            pesan="Belum ada tantangan {{ \Illuminate\Support\Str::lower($label) }}"
                            subpesan="{{ $id === 'berjalan'
                                ? 'Tantangan muncul di sini begitu tanggal mulainya tiba.'
                                : ($id === 'akan-datang'
                                    ? 'Buat tantangan dengan tanggal mulai di kemudian hari untuk mengisi tab ini.'
                                    : 'Tantangan pindah ke sini sehari setelah tanggal berakhirnya.') }}" />
                    @else
                        <x-tabel :kepala="$kepalaTabel" class="ct-tabel-tantangan">
                            @foreach ($tab[$id] as $tantangan)
                                <tr>
                                    <td data-kolom="Tantangan">
                                        <span class="ct-tantangan__judul">{{ $tantangan->title }}</span>
                                        <span class="ct-tantangan__kategori">
                                            {{-- Kategori yang dihapus menyisakan tantangan tanpa kategori, bukan baris hilang. --}}
                                            {{ $tantangan->kategori->name ?? 'Kategori kosong' }}
                                        </span>
                                        <x-pelat :varian="$tantangan->varianPelat()" class="ct-tantangan__pelat">
                                            {{ $tantangan->statusTerbaca() }}
                                        </x-pelat>
                                    </td>

                                    <td data-kolom="Periode">{{ $tantangan->periodeTerbaca() }}</td>

                                    {{-- Garis waktu disembunyikan di layar 768px ke bawah; teksnya yang tetap dibaca. --}}
                                    <td data-kolom="Garis Waktu" class="ct-kolom-garis-waktu">
                                        <span class="ct-garis-waktu" role="presentation">
                                            <span class="ct-garis-waktu__isi" style="width: {{ $tantangan->persenBerjalan() }}%"></span>
                                        </span>
                                        <span class="ct-garis-waktu__teks">{{ $tantangan->garisWaktuTerbaca() }}</span>
                                    </td>

                                    <td data-kolom="Target" class="angka">{{ $tantangan->targetTerbaca() }}</td>
                                    <td data-kolom="Poin" class="angka">{{ number_format($tantangan->reward_points, 0, ',', '.') }}</td>

                                    <td data-kolom="Peserta" class="angka">
                                        @if ($tantangan->jumlah_peserta > 0)
                                            <a href="{{ route('tantangan.peserta', $tantangan) }}" class="ct-tantangan__peserta">
                                                {{ $tantangan->jumlah_peserta }} orang
                                            </a>
                                            {{-- Ringkasan dampak, hanya di tab Berakhir. Rinciannya di halaman peserta. --}}
                                            @if ($ringkas = $dampak->get($tantangan->id))
                                                <span class="ct-dampak-ringkas">
                                                    @if (! $ringkas['dinilai'])
                                                        Tidak dinilai
                                                    @else
                                                        {{ $ringkas['lulus'] }} lulus
                                                        @if ($ringkas['kg_terhitung'] > 0)
                                                            · {{ \App\Services\DampakTantangan015::kgTerbaca($ringkas['kg_bersih']) }}
                                                        @endif
                                                    @endif
                                                </span>
                                            @endif
                                        @else
                                            <span style="color: var(--ct-text-muted);">Belum ada</span>
                                        @endif
                                    </td>

                                    <td data-kolom="Aksi">
                                        {{-- Tantangan berakhir (termasuk yang ditutup) tidak bisa diubah maupun ditutup lagi. --}}
                                        @if ($tantangan->status() === 'berakhir')
                                            <span style="color: var(--ct-text-muted);">—</span>
                                        @else
                                        <div class="ct-tantangan__aksi">
                                            <x-tombol varian="sekunder" data-buka-panel="panel-tantangan-ubah-{{ $tantangan->id }}">
                                                Ubah
                                            </x-tombol>

                                            <form method="POST" action="{{ route('tantangan.destroy', $tantangan) }}"
                                                  data-konfirmasi="{{ $tantangan->jumlah_baris > 0
                                                      ? 'Tutup tantangan '.$tantangan->title.'? Peserta tetap menyimpan poin yang sudah diperoleh.'
                                                      : 'Batalkan dan hapus tantangan '.$tantangan->title.'?' }}">
                                                @csrf
                                                @method('DELETE')
                                                <x-tombol varian="bahaya" tipe="submit"
                                                          title="{{ $tantangan->jumlah_baris > 0
                                                              ? 'Sudah pernah diikuti — hanya ditutup, tidak dihapus'
                                                              : 'Batalkan tantangan ini' }}">
                                                    {{ $tantangan->jumlah_baris > 0 ? 'Tutup' : 'Batalkan' }}
                                                </x-tombol>
                                            </form>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </x-tabel>
                    @endif
                </div>
            @endforeach
        @endif
    </div>

    {{-- Panel geser tambah --}}
    <x-panel-geser id="panel-tantangan-tambah" judul="Buat tantangan">
        <form method="POST" action="{{ route('tantangan.store') }}" id="form-tantangan-tambah">
            @csrf
            @include('gamifikasi.manajemen-tantangan-015.form', [
                'tantangan' => null,
                'kategori' => $kategori,
                'panelId' => 'panel-tantangan-tambah',
                'tabAsal' => $tabTerbuka,
            ])
            <div class="flex justify-end gap-2 mt-5">
                <x-tombol varian="hantu" data-tutup-panel="panel-tantangan-tambah">Batal</x-tombol>
                <x-tombol varian="utama" tipe="submit">Simpan</x-tombol>
            </div>
        </form>
    </x-panel-geser>

    {{-- Panel geser ubah, satu per tantangan --}}
    {{-- Panel ubah hanya untuk tantangan yang belum berakhir; yang berakhir tidak punya tombol Ubah. --}}
    @foreach ($semua->reject(fn ($t) => $t->status() === 'berakhir') as $tantangan)
        <x-panel-geser id="panel-tantangan-ubah-{{ $tantangan->id }}" judul="Ubah tantangan">
            <form method="POST" action="{{ route('tantangan.update', $tantangan) }}"
                  id="form-tantangan-ubah-{{ $tantangan->id }}">
                @csrf
                @method('PUT')
                @include('gamifikasi.manajemen-tantangan-015.form', [
                    'tantangan' => $tantangan,
                    'kategori' => $kategori,
                    'panelId' => 'panel-tantangan-ubah-'.$tantangan->id,
                    'tabAsal' => $tantangan->status(),
                ])
                <div class="flex justify-end gap-2 mt-5">
                    <x-tombol varian="hantu" data-tutup-panel="panel-tantangan-ubah-{{ $tantangan->id }}">Batal</x-tombol>
                    <x-tombol varian="utama" tipe="submit">Simpan</x-tombol>
                </div>
            </form>
        </x-panel-geser>
    @endforeach

    <script>
        (function () {
            // Kerangka muat diganti isi sesungguhnya begitu halaman selesai diurai.
            var kerangka = document.querySelector('[data-kerangka]');
            var isi = document.querySelector('[data-isi]');
            if (kerangka && isi) {
                kerangka.remove();
                isi.hidden = false;
            }

            var urutanTab = @json(array_keys(\App\Models\Challenge015::STATUS));

            // Komponen tab memanggil pilihTab() lewat onclick, jadi fungsinya harus global.
            window.pilihTab = function (id) {
                document.querySelectorAll('[data-panel-tab]').forEach(function (panel) {
                    panel.hidden = panel.dataset.panelTab !== id;
                });

                var tombol = document.querySelectorAll('[data-tablist] [role="tab"]');
                tombol.forEach(function (t, i) {
                    var aktif = urutanTab[i] === id;
                    t.setAttribute('aria-selected', aktif ? 'true' : 'false');
                    t.tabIndex = aktif ? 0 : -1;
                    t.classList.toggle('border-emerald-500', aktif);
                    t.classList.toggle('text-white', aktif);
                    t.classList.toggle('border-transparent', !aktif);
                    t.classList.toggle('text-neutral-400', !aktif);
                });
            };

            // Tab berpindah dengan tombol panah (README bagian Aksesibilitas).
            var daftarTab = document.querySelectorAll('[data-tablist] [role="tab"]');
            daftarTab.forEach(function (tombol, i) {
                tombol.tabIndex = tombol.getAttribute('aria-selected') === 'true' ? 0 : -1;
                tombol.addEventListener('keydown', function (e) {
                    var arah = e.key === 'ArrowRight' ? 1 : (e.key === 'ArrowLeft' ? -1 : 0);
                    if (!arah) { return; }
                    e.preventDefault();
                    var tujuan = (i + arah + daftarTab.length) % daftarTab.length;
                    daftarTab[tujuan].focus();
                    window.pilihTab(urutanTab[tujuan]);
                });
            });

            function bukaPanel(id) {
                var latar = document.getElementById(id + '-backdrop');
                var panel = document.getElementById(id);
                if (!latar || !panel) { return; }
                latar.classList.remove('hidden');
                // Satu kedipan supaya transisi geser benar-benar terlihat, bukan langsung muncul.
                requestAnimationFrame(function () {
                    panel.classList.remove('translate-x-full');
                    var pertama = panel.querySelector('input, select, textarea');
                    if (pertama) { pertama.focus(); }
                });
            }

            function tutupPanel(id) {
                var latar = document.getElementById(id + '-backdrop');
                var panel = document.getElementById(id);
                if (!latar || !panel) { return; }
                panel.classList.add('translate-x-full');
                setTimeout(function () { latar.classList.add('hidden'); }, 200);
            }

            document.querySelectorAll('[data-buka-panel]').forEach(function (tombol) {
                tombol.addEventListener('click', function () { bukaPanel(tombol.dataset.bukaPanel); });
            });

            document.querySelectorAll('[data-tutup-panel]').forEach(function (tombol) {
                tombol.addEventListener('click', function (e) {
                    e.preventDefault();
                    tutupPanel(tombol.dataset.tutupPanel);
                });
            });

            // Esc menutup panel yang sedang terbuka, supaya alurnya bisa diselesaikan dengan papan ketik.
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') { return; }
                document.querySelectorAll('.ct-latar-belakang:not(.hidden)').forEach(function (latar) {
                    tutupPanel(latar.id.replace(/-backdrop$/, ''));
                });
            });

            document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    if (!window.confirm(form.dataset.konfirmasi)) { e.preventDefault(); }
                });
            });

            var panelGalat = @json($panelGalat);
            if (panelGalat) { bukaPanel(panelGalat); }
        })();
    </script>
@endsection
