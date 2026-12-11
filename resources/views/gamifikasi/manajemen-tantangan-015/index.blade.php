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
    // Keadaan galat: setelah validasi gagal, modal yang tadi dikirim dibuka lagi supaya pesan
    // galatnya terlihat, bukan tersembunyi di balik modal yang sudah tertutup.
    $modalGalat = $errors->any() ? old('_modal') : null;

    // Tab yang terbuka ikut tab modal yang galat, supaya baris yang sedang diubah tetap terlihat.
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
            <x-tombol varian="utama" data-buka-modal="modal-tantangan-tambah">Buat Tantangan</x-tombol>
        </div>

        @if ($semua->isEmpty() && $tab['dihapus']->isEmpty())
            <x-kosong pesan="Belum ada tantangan"
                      subpesan="Buat tantangan pertama untuk mendorong satu perubahan kebiasaan dalam periode tertentu.">
                <x-slot:aksi>
                    <x-tombol varian="utama" data-buka-modal="modal-tantangan-tambah">Buat Tantangan</x-tombol>
                </x-slot:aksi>
            </x-kosong>
        @else
            <x-tab
                :item="collect($daftarTab)->map(fn ($label, $id) => [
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
                        <p class="ct-petunjuk-menu">Klik kanan pada baris juga membuka aksi yang sama dengan kolom Aksi.</p>
                        <x-tabel :kepala="$kepalaTabel" class="ct-tabel-tantangan">
                            @foreach ($tab[$id] as $tantangan)
                                <tr data-menu-baris="{{ $tantangan->title }}">
                                    <td data-kolom="Tantangan">
                                        <span class="ct-tantangan__judul">{{ $tantangan->title }}</span>
                                        <span class="ct-tantangan__kategori">
                                            {{-- Kategori yang dihapus menyisakan tantangan tanpa kategori, bukan baris hilang. --}}
                                            {{ $tantangan->kategoriTerbaca(untukAdmin: true) }}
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
                                            <a href="{{ route('tantangan.peserta', $tantangan) }}" class="ct-tantangan__peserta"
                                               data-menu-aksi="Lihat peserta">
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
                                            <x-tombol varian="sekunder" data-menu-aksi="Ubah"
                                                      data-buka-modal="modal-tantangan-ubah-{{ $tantangan->id }}">
                                                Ubah
                                            </x-tombol>

                                            {{-- Pernah diikuti: hanya ditutup. Belum pernah: dihapus, dengan dua langkah. --}}
                                            @if ($tantangan->jumlah_baris > 0)
                                                <form method="POST" action="{{ route('tantangan.destroy', $tantangan) }}"
                                                      data-konfirmasi="Tutup tantangan {{ $tantangan->title }}? Peserta tetap menyimpan poin yang sudah diperoleh.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-tombol varian="sekunder" tipe="submit" class="ct-aksi-tutup" data-menu-aksi="Tutup"
                                                              title="Sudah pernah diikuti, jadi hanya ditutup, tidak dihapus">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                                        Tutup
                                                    </x-tombol>
                                                </form>
                                            @else
                                                <x-tombol varian="bahaya" data-menu-aksi="Hapus"
                                                          :data-hapus-url="route('tantangan.destroy', $tantangan)"
                                                          :data-hapus-nama="$tantangan->title"
                                                          data-hapus-akibat="Tantangan ini hilang dari daftar pengguna dan tidak bisa dikembalikan dari halaman ini. Catatannya tetap ada di tab Dihapus."
                                                          title="Belum pernah diikuti, jadi bisa dihapus">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg>
                                                    Hapus
                                                </x-tombol>
                                            @endif
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </x-tabel>
                    @endif
                </div>
            @endforeach

            {{-- Riwayat: hanya dibaca, tanpa kolom Aksi. --}}
            <div data-panel-tab="dihapus" role="tabpanel" aria-label="Dihapus"
                 @unless ($tabTerbuka === 'dihapus') hidden @endunless>
                @if ($tab['dihapus']->isEmpty())
                    <x-kosong pesan="Belum ada tantangan yang dihapus"
                              subpesan="Tantangan yang dihapus tercatat di sini beserta waktu dan admin yang menghapusnya." />
                @else
                    <x-tabel :kepala="['Tantangan', 'Periode', 'Target', 'Poin', 'Dihapus pada', 'Dihapus oleh']" class="ct-tabel-tantangan">
                        @foreach ($tab['dihapus'] as $tantangan)
                            <tr>
                                <td data-kolom="Tantangan">
                                    <span class="ct-tantangan__judul">{{ $tantangan->title }}</span>
                                    <span class="ct-tantangan__kategori">{{ $tantangan->kategoriTerbaca(untukAdmin: true) }}</span>
                                </td>
                                <td data-kolom="Periode">{{ $tantangan->periodeTerbaca() }}</td>
                                <td data-kolom="Target" class="angka">{{ $tantangan->targetTerbaca() }}</td>
                                <td data-kolom="Poin" class="angka">{{ number_format($tantangan->reward_points, 0, ',', '.') }}</td>
                                <td data-kolom="Dihapus pada">{{ $tantangan->dihapusTerbaca() }} WIB</td>
                                <td data-kolom="Dihapus oleh">{{ $tantangan->penghapus?->name ?? 'Tidak diketahui' }}</td>
                            </tr>
                        @endforeach
                    </x-tabel>
                @endif
            </div>
        @endif
    </div>

    {{-- Modal tambah: wadah dan susunannya sama dengan modal lencana (PBI-13). --}}
    <x-modal id="modal-tantangan-tambah" judul="Buat tantangan">
        <form method="POST" action="{{ route('tantangan.store') }}" id="form-tantangan-tambah">
            @csrf
            @include('gamifikasi.manajemen-tantangan-015.form', [
                'tantangan' => null,
                'kategori' => $kategori,
                'modalId' => 'modal-tantangan-tambah',
                'tabAsal' => $tabTerbuka,
            ])
        </form>
        <x-slot:tombol>
            <x-tombol varian="hantu" data-tutup-modal="modal-tantangan-tambah">Batal</x-tombol>
            <x-tombol varian="utama" tipe="submit" form="form-tantangan-tambah">Simpan</x-tombol>
        </x-slot:tombol>
    </x-modal>

    {{-- Modal ubah, satu per tantangan yang belum berakhir; yang berakhir tidak punya tombol Ubah. --}}
    @foreach ($semua->reject(fn ($t) => $t->status() === 'berakhir') as $tantangan)
        <x-modal id="modal-tantangan-ubah-{{ $tantangan->id }}" judul="Ubah {{ $tantangan->title }}">
            <form method="POST" action="{{ route('tantangan.update', $tantangan) }}"
                  id="form-tantangan-ubah-{{ $tantangan->id }}">
                @csrf
                @method('PUT')
                @include('gamifikasi.manajemen-tantangan-015.form', [
                    'tantangan' => $tantangan,
                    'kategori' => $kategori,
                    'modalId' => 'modal-tantangan-ubah-'.$tantangan->id,
                    'tabAsal' => $tantangan->status(),
                ])
            </form>
            <x-slot:tombol>
                <x-tombol varian="hantu" data-tutup-modal="modal-tantangan-ubah-{{ $tantangan->id }}">Batal</x-tombol>
                <x-tombol varian="utama" tipe="submit" form="form-tantangan-ubah-{{ $tantangan->id }}">Simpan</x-tombol>
            </x-slot:tombol>
        </x-modal>
    @endforeach

    @include('gamifikasi._aksi-admin-015')

    <script>
        (function () {
            // Kerangka muat diganti isi sesungguhnya begitu halaman selesai diurai.
            var kerangka = document.querySelector('[data-kerangka]');
            var isi = document.querySelector('[data-isi]');
            if (kerangka && isi) {
                kerangka.remove();
                isi.hidden = false;
            }

            var urutanTab = @json(array_keys($daftarTab));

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

            // Buka-tutup modal sama persis dengan halaman Kelola Lencana.
            function buka(id) {
                var m = document.getElementById(id);
                if (!m) { return; }
                m.classList.remove('hidden');
                m.removeAttribute('hidden');
                m.style.display = 'flex';
                var pertama = m.querySelector('input:not([type="hidden"]), select, textarea, button');
                if (pertama) { pertama.focus(); }
            }

            function tutup(id) {
                var m = document.getElementById(id);
                if (!m) { return; }
                m.classList.add('hidden');
                m.style.display = 'none';
            }

            document.querySelectorAll('[data-buka-modal]').forEach(function (tombol) {
                tombol.addEventListener('click', function () { buka(tombol.dataset.bukaModal); });
            });

            document.querySelectorAll('[data-tutup-modal]').forEach(function (tombol) {
                tombol.addEventListener('click', function (e) {
                    e.preventDefault();
                    tutup(tombol.dataset.tutupModal);
                });
            });

            // Esc menutup modal yang sedang terbuka, supaya alurnya bisa diselesaikan dengan papan ketik.
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') { return; }
                document.querySelectorAll('.ct-latar-belakang:not(.hidden)').forEach(function (m) {
                    tutup(m.id);
                });
            });

            document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    if (!window.confirm(form.dataset.konfirmasi)) { e.preventDefault(); }
                });
            });

            var modalGalat = @json($modalGalat);
            if (modalGalat) { buka(modalGalat); }
        })();
    </script>
@endsection
