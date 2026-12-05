@extends('layouts.aplikasi-111')

@section('judul', 'Kelola Lencana')

@push('aset')
    @vite(['resources/css/gamifikasi-015.css'])
    {{-- Tanpa JavaScript, kerangka muat tidak pernah diganti, jadi langsung tampilkan isinya. --}}
    <noscript>
        <style>
            [data-kerangka] { display: none !important; }
            [data-isi][hidden] { display: block !important; }
        </style>
    </noscript>
@endpush

@php
    // Keadaan galat: setelah validasi gagal, modal yang tadi dikirim dibuka lagi supaya pesan
    // galatnya terlihat, bukan tersembunyi di balik modal yang sudah tertutup.
    $modalGalat = $errors->any() ? old('_modal') : null;
    $semua = $berjalan->concat($selesai);
    $tabLencana = ['berjalan' => 'Berjalan', 'selesai' => 'Selesai'];
@endphp

@section('isi')
    <x-notifikasi />

    {{-- Keadaan memuat: baris kerangka tabel, terlihat sampai halaman selesai diurai. --}}
    <div data-kerangka aria-hidden="true">
        <x-kerangka jenis="tabel" :jumlah="5" />
    </div>

    <div data-isi hidden>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="text-sm m-0" style="color: var(--ct-text-muted); max-width: 60ch;">
                Lencana diberikan otomatis begitu syaratnya terpenuhi, dipecah menjadi tahap kecil yang
                masing-masing memberi {{ \App\Models\BadgeMilestone015::POIN_TAHAP }} poin. Lencana bermusim
                hanya bisa diraih selama musimnya berjalan, dan kemajuannya dihitung dari aktivitas di
                dalam musim itu saja.
            </p>
            <x-tombol varian="utama" data-buka-modal="modal-lencana-tambah">Tambah Lencana</x-tombol>
        </div>

        @if ($semua->isEmpty())
            <x-kosong pesan="Belum ada lencana"
                      subpesan="Tambah lencana pertama, lalu lencana itu langsung tampil di galeri semua pengguna.">
                <x-slot:aksi>
                    <x-tombol varian="utama" data-buka-modal="modal-lencana-tambah">Tambah Lencana</x-tombol>
                </x-slot:aksi>
            </x-kosong>
        @else
            <x-tab
                :item="collect($tabLencana)->map(fn ($label, $id) => [
                    'id' => $id,
                    'label' => $label.' ('.($id === 'selesai' ? $selesai : $berjalan)->count().')',
                ])->values()->all()"
                :aktif="$tabTerbuka"
                data-tablist
                class="mb-4"
            />

            {{-- Tab Berjalan: lencana permanen dan lencana musim yang belum selesai. --}}
            <div data-panel-tab="berjalan" role="tabpanel" aria-label="Berjalan"
                 @unless ($tabTerbuka === 'berjalan') hidden @endunless>
                @if ($berjalan->isEmpty())
                    <x-kosong pesan="Semua lencana sudah selesai musimnya"
                              subpesan="Tambah lencana baru, atau perpanjang musim lencana di tab Selesai." />
                @else
                    <x-tabel :kepala="['Lencana', 'Syarat', 'Musim', 'Pengguna', 'Aktif', 'Aksi']" class="ct-tabel-lencana">
                        @foreach ($berjalan as $lencana)
                            @php $ringkas = $pengguna[$lencana->id] ?? ['meraih' => 0, 'menuju' => 0]; @endphp
                            <tr @class(['ct-tabel-lencana__baris--nonaktif' => ! $lencana->is_active])>
                                <td data-kolom="Lencana">
                                    <div class="ct-tabel-lencana__nama">
                                        @include('gamifikasi.manajemen-lencana-015._medali-015', ['lencana' => $lencana, 'ukuran' => 'kecil'])
                                        <span>
                                            <span class="ct-tantangan__judul">
                                                {{ $lencana->name }}
                                                @if ($lencana->gives_frame)
                                                    <x-pelat varian="hampir" class="ct-pelat-bingkai">Bingkai</x-pelat>
                                                @endif
                                            </span>
                                            @if ($lencana->description)
                                                <span class="ct-tantangan__kategori">{{ $lencana->description }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td data-kolom="Syarat">
                                    <span class="ct-tabel-lencana__syarat">{{ $lencana->syaratTerbaca() }}</span>
                                    <span class="ct-tantangan__kategori">Tahap {{ $lencana->tahapTerbaca() }}</span>
                                </td>
                                <td data-kolom="Musim">
                                    <x-pelat :varian="$lencana->varianPelatMusim()">{{ $lencana->statusMusimTerbaca() }}</x-pelat>
                                    @if ($lencana->bermusim())
                                        <span class="ct-tantangan__kategori">{{ $lencana->musimTerbaca() }}</span>
                                    @endif
                                </td>
                                <td data-kolom="Pengguna">
                                    @include('gamifikasi.manajemen-lencana-015._sel-pengguna-015', ['lencana' => $lencana, 'ringkas' => $ringkas])
                                </td>
                                <td data-kolom="Aktif">
                                    {{-- Saklar: satu tombol kirim, keadaannya dibacakan lewat aria-checked. --}}
                                    <form method="POST" action="{{ route('lencana.status', $lencana) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" role="switch" class="ct-saklar"
                                                aria-checked="{{ $lencana->is_active ? 'true' : 'false' }}"
                                                aria-label="{{ $lencana->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $lencana->name }}">
                                            <span class="ct-saklar__jalur" aria-hidden="true"><span class="ct-saklar__kenop"></span></span>
                                            <span class="ct-saklar__teks">{{ $lencana->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </button>
                                    </form>
                                </td>
                                <td data-kolom="Aksi">
                                    <div class="ct-tantangan__aksi">
                                        <x-tombol varian="sekunder" data-buka-modal="modal-lencana-ubah-{{ $lencana->id }}">
                                            Ubah
                                        </x-tombol>

                                        {{-- Lencana yang sudah diraih tidak bisa dihapus permanen. Tombolnya tetap
                                             ada supaya admin melihat alasannya, bukan hilang tanpa penjelasan. --}}
                                        <form method="POST" action="{{ route('lencana.destroy', $lencana) }}"
                                              data-konfirmasi="Hapus lencana {{ $lencana->name }} secara permanen?">
                                            @csrf
                                            @method('DELETE')
                                            <x-tombol varian="bahaya" tipe="submit"
                                                      title="{{ $ringkas['meraih'] > 0
                                                          ? 'Sudah diraih '.$ringkas['meraih'].' pengguna, nonaktifkan saja'
                                                          : 'Hapus lencana ini' }}">
                                                Hapus
                                            </x-tombol>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-tabel>
                @endif
            </div>

            {{-- Tab Selesai: lencana yang musimnya sudah lewat, dibekukan bersama hasil akhirnya. --}}
            <div data-panel-tab="selesai" role="tabpanel" aria-label="Selesai"
                 @unless ($tabTerbuka === 'selesai') hidden @endunless>
                @if ($selesai->isEmpty())
                    <x-kosong pesan="Belum ada musim yang selesai"
                              subpesan="Lencana bermusim pindah ke sini sehari setelah tanggal selesainya." />
                @else
                    <p class="text-sm m-0 mb-3" style="color: var(--ct-text-muted); max-width: 60ch;">
                        Syarat lencana di sini dibekukan supaya hasil akhirnya tidak berubah. Perpanjang
                        musimnya untuk membukanya lagi.
                    </p>
                    <x-tabel :kepala="['Lencana', 'Musim', 'Hasil akhir', 'Aksi']" class="ct-tabel-lencana ct-tabel-lencana--selesai">
                        @foreach ($selesai as $lencana)
                            @php $ringkas = $pengguna[$lencana->id] ?? ['meraih' => 0, 'menuju' => 0]; @endphp
                            <tr>
                                <td data-kolom="Lencana">
                                    <div class="ct-tabel-lencana__nama">
                                        @include('gamifikasi.manajemen-lencana-015._medali-015', ['lencana' => $lencana, 'ukuran' => 'kecil'])
                                        <span>
                                            <span class="ct-tantangan__judul">{{ $lencana->name }}</span>
                                            <span class="ct-tantangan__kategori">{{ $lencana->syaratTerbaca() }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td data-kolom="Musim">
                                    <x-pelat varian="netral">Selesai</x-pelat>
                                    <span class="ct-tantangan__kategori">{{ $lencana->musimTerbaca() }}</span>
                                </td>
                                <td data-kolom="Hasil akhir">
                                    @include('gamifikasi.manajemen-lencana-015._sel-pengguna-015', ['lencana' => $lencana, 'ringkas' => $ringkas])
                                </td>
                                <td data-kolom="Aksi">
                                    <x-tombol varian="sekunder" data-buka-modal="modal-lencana-perpanjang-{{ $lencana->id }}">
                                        Perpanjang musim
                                    </x-tombol>
                                </td>
                            </tr>
                        @endforeach
                    </x-tabel>
                @endif
            </div>
        @endif
    </div>

    {{-- Modal tambah --}}
    <x-modal id="modal-lencana-tambah" judul="Tambah lencana">
        <form method="POST" action="{{ route('lencana.store') }}" id="form-lencana-tambah">
            @csrf
            @include('gamifikasi.manajemen-lencana-015.form', [
                'lencana' => null,
                'jenis' => $jenis,
                'modalId' => 'modal-lencana-tambah',
            ])
        </form>
        <x-slot:tombol>
            <x-tombol varian="hantu" data-tutup-modal="modal-lencana-tambah">Batal</x-tombol>
            <x-tombol varian="utama" tipe="submit" form="form-lencana-tambah">Simpan</x-tombol>
        </x-slot:tombol>
    </x-modal>

    {{-- Modal ubah, satu per lencana yang masih berjalan --}}
    @foreach ($berjalan as $lencana)
        <x-modal id="modal-lencana-ubah-{{ $lencana->id }}" judul="Ubah {{ $lencana->name }}">
            <form method="POST" action="{{ route('lencana.update', $lencana) }}"
                  id="form-lencana-ubah-{{ $lencana->id }}">
                @csrf
                @method('PUT')
                @include('gamifikasi.manajemen-lencana-015.form', [
                    'lencana' => $lencana,
                    'jenis' => $jenis,
                    'modalId' => 'modal-lencana-ubah-'.$lencana->id,
                ])
            </form>
            <x-slot:tombol>
                <x-tombol varian="hantu" data-tutup-modal="modal-lencana-ubah-{{ $lencana->id }}">Batal</x-tombol>
                <x-tombol varian="utama" tipe="submit" form="form-lencana-ubah-{{ $lencana->id }}">Simpan</x-tombol>
            </x-slot:tombol>
        </x-modal>
    @endforeach

    {{-- Modal perpanjang musim, satu per lencana yang sudah selesai. Hanya tanggal selesainya. --}}
    @foreach ($selesai as $lencana)
        @php $idPerpanjang = 'modal-lencana-perpanjang-'.$lencana->id; @endphp
        <x-modal :id="$idPerpanjang" judul="Perpanjang {{ $lencana->name }}">
            <form method="POST" action="{{ route('lencana.perpanjang', $lencana) }}" id="form-{{ $idPerpanjang }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_modal" value="{{ $idPerpanjang }}">
                <p class="text-sm m-0 mb-4" style="color: var(--ct-text-muted);">
                    Musim sebelumnya {{ $lencana->musimTerbaca() }}. Peraih dan tahap yang sudah tercatat tetap
                    dihitung; pengguna bisa melanjutkan kemajuannya sampai tanggal selesai yang baru.
                </p>
                <x-isian label="Selesai musim" nama="ends_at" tipe="date" :id="'perpanjang-'.$lencana->id.'-ends_at'" wajib
                         :nilai="old('_modal') === $idPerpanjang ? old('ends_at') : \App\Models\Badge015::hariIni()->addDays(7)->toDateString()"
                         min="{{ \App\Models\Badge015::hariIni()->toDateString() }}" />
            </form>
            <x-slot:tombol>
                <x-tombol varian="hantu" data-tutup-modal="{{ $idPerpanjang }}">Batal</x-tombol>
                <x-tombol varian="utama" tipe="submit" form="form-{{ $idPerpanjang }}">Perpanjang</x-tombol>
            </x-slot:tombol>
        </x-modal>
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

            var urutanTab = @json(array_keys($tabLencana));

            // Komponen tab memanggil pilihTab() lewat onclick, jadi fungsinya harus global.
            window.pilihTab = function (id) {
                document.querySelectorAll('[data-panel-tab]').forEach(function (panel) {
                    panel.hidden = panel.dataset.panelTab !== id;
                });

                document.querySelectorAll('[data-tablist] [role="tab"]').forEach(function (t, i) {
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

            function buka(id) {
                var m = document.getElementById(id);
                if (!m) { return; }
                m.classList.remove('hidden');
                m.style.display = 'flex';
                var pertama = m.querySelector('input, select, textarea, button');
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
                tombol.addEventListener('click', function () { tutup(tombol.dataset.tutupModal); });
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

            // Pratinjau tahap di formulir tambah dan ubah. Rumusnya sama dengan
            // Badge015::ambangTahap(): ceil(syarat x n / 4) untuk n = 1..3, angka kembar dibuang,
            // ditutup syarat itu sendiri.
            var satuan = @json(\App\Models\Badge015::SATUAN_SINGKAT);
            var poinTahap = {{ \App\Models\BadgeMilestone015::POIN_TAHAP }};
            var angka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

            function ambangTahap(syarat) {
                var hasil = [];
                for (var n = 1; n < 4; n++) {
                    var nilai = Math.ceil(syarat * n / 4 - 1e-9);
                    if (nilai > 0 && nilai < syarat && hasil.indexOf(nilai) === -1) { hasil.push(nilai); }
                }
                hasil.push(syarat);
                return hasil;
            }

            // Jenis syarat berupa kelompok radio: nilainya diambil dari pil yang terpilih, dan kalimat
            // satuan di bawahnya ikut diperbarui.
            function jenisTerpilih(kelompok) {
                var pilih = kelompok.querySelector('input[type="radio"]:checked');
                return pilih ? pilih.value : '';
            }

            document.querySelectorAll('[data-pilihan-jenis]').forEach(function (kelompok) {
                var teks = kelompok.querySelector('[data-satuan-jenis]');
                kelompok.addEventListener('change', function () {
                    var pilih = kelompok.querySelector('input[type="radio"]:checked');
                    if (teks && pilih) { teks.textContent = 'Diukur dalam ' + pilih.dataset.satuan + '.'; }
                });
            });

            document.querySelectorAll('[data-pratinjau-tahap]').forEach(function (teks) {
                var kelompok = document.querySelector(teks.dataset.jenis);
                var syarat = document.querySelector(teks.dataset.syarat);
                if (!kelompok || !syarat) { return; }
                var jenis = { get value() { return jenisTerpilih(kelompok); } };

                function perbarui() {
                    var nilai = parseFloat(String(syarat.value).replace(',', '.'));
                    if (!(nilai > 0)) {
                        teks.textContent = 'Isi angka syarat untuk melihat pembagian tahapnya.';
                        return;
                    }
                    var daftar = ambangTahap(nilai).map(function (n) { return angka.format(n); });
                    var akhir = daftar.pop();
                    var kalimat = 'Dibagi menjadi tahap ' + (daftar.length ? daftar.join(', ') + ', lalu ' : '')
                        + akhir + ' ' + (satuan[jenis.value] || jenis.value) + '.';
                    if (daftar.length) {
                        kalimat += jenis.value === 'poin'
                            ? ' Tahap lencana poin tidak memberi poin tambahan.'
                            : ' Tiap tahap sebelum lencana memberi ' + poinTahap + ' poin.';
                    }
                    teks.textContent = kalimat;
                }

                kelompok.addEventListener('change', perbarui);
                syarat.addEventListener('input', perbarui);
                perbarui();
            });

            // Pratinjau medali: bentuk, logam, dan ikon yang dipilih langsung tergambar.
            document.querySelectorAll('form[id^="form-lencana-"]').forEach(function (form) {
                var pratinjau = form.querySelector('[data-pratinjau-medali] .ct-medali');
                if (!pratinjau) { return; }
                var ikonMedali = pratinjau.querySelector('.ct-medali__ikon');

                function pilihan(nama) {
                    var pilih = form.querySelector('input[name="' + nama + '"]:checked');
                    return pilih ? pilih.value : '';
                }

                function gambar() {
                    pratinjau.className = pratinjau.className
                        .replace(/ct-medali--(bulat|perisai|heksagon|bintang|perunggu|perak|emas|zamrud|obsidian)/g, '')
                        .replace(/\s+/g, ' ').trim()
                        + ' ct-medali--' + (pilihan('shape') || 'bulat') + ' ct-medali--' + (pilihan('metal') || 'zamrud');
                    pratinjau.classList.toggle('ct-medali--berkilau', !!form.querySelector('input[name="gives_frame"][type="checkbox"]:checked'));
                    var ikon = form.querySelector('input[name="icon"]:checked');
                    var sumber = ikon ? form.querySelector('label[for="' + ikon.id + '"] svg') : null;
                    if (sumber && ikonMedali) { ikonMedali.innerHTML = sumber.outerHTML; }
                }

                form.addEventListener('change', gambar);
                gambar();
            });

            var modalGalat = @json($modalGalat);
            if (modalGalat) { buka(modalGalat); }
        })();
    </script>
@endsection
