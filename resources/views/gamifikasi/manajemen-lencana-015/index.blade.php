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
                    <x-tabel :kepala="['Lencana', 'Syarat dan tahap', 'Musim', 'Pengguna', 'Status', 'Aksi']" class="ct-tabel-lencana">
                        @foreach ($berjalan as $lencana)
                            @php $ringkas = $pengguna[$lencana->id] ?? ['meraih' => 0, 'menuju' => 0]; @endphp
                            <tr @class(['ct-tabel-lencana__baris--nonaktif' => ! $lencana->is_active])>
                                <td data-kolom="Lencana">
                                    <div class="ct-tabel-lencana__nama">
                                        @include('gamifikasi.manajemen-lencana-015._medali-015', ['lencana' => $lencana, 'ukuran' => 'kecil'])
                                        <span>
                                            <span class="ct-tantangan__judul">
                                                {{ $lencana->name }}
                                                @if ($lencana->memberiBingkai())
                                                    <x-pelat varian="hampir" class="ct-pelat-bingkai">{{ $lencana->bingkaiTerbaca() }}</x-pelat>
                                                @endif
                                            </span>
                                            @if ($lencana->description)
                                                <span class="ct-tantangan__kategori">{{ $lencana->description }}</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td data-kolom="Syarat dan tahap">
                                    <span class="ct-tabel-lencana__syarat">{{ $lencana->syaratTerbaca() }}</span>
                                    @include('gamifikasi.manajemen-lencana-015._deret-tahap-015', ['lencana' => $lencana])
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
                                <td data-kolom="Status">
                                    {{-- Saklar: satu tombol kirim, keadaannya dibacakan lewat aria-checked. --}}
                                    <form method="POST" action="{{ route('lencana.status', $lencana) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" role="switch" class="ct-saklar"
                                                aria-checked="{{ $lencana->is_active ? 'true' : 'false' }}"
                                                aria-label="{{ $lencana->is_active ? 'Jadikan draf' : 'Tayangkan' }} {{ $lencana->name }}">
                                            <span class="ct-saklar__jalur" aria-hidden="true"><span class="ct-saklar__kenop"></span></span>
                                            <span class="ct-saklar__teks">{{ $lencana->is_active ? 'Tayang' : 'Draf' }}</span>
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
                                                          ? 'Sudah diraih '.$ringkas['meraih'].' pengguna, jadikan draf saja'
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
                    // Sudah ada yang mencapai tahap atau meraihnya: angka tahap dikunci.
                    'tahapTerkunci' => array_sum($pengguna[$lencana->id] ?? []) > 0,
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

            // --- Formulir tambah dan ubah --------------------------------------------------------
            // Rumus "Bagi otomatis" sama dengan Badge015::tahapOtomatis(): ceil(syarat x n / jumlah)
            // untuk n = 1..jumlah-1, angka kembar dibuang, ditutup syarat itu sendiri.
            var satuan = @json(\App\Models\Badge015::SATUAN_SINGKAT);
            var satuanPanjang = @json(\App\Models\Badge015::JENIS);
            var logamBawaan = @json(\App\Models\Badge015::LOGAM_BAWAAN);
            var jumlahBawaan = {{ \App\Models\BadgeMilestone015::JUMLAH_TAHAP }};
            var angka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

            function bacaAngka(nilai) {
                var n = parseFloat(String(nilai).trim().replace(',', '.'));
                return n > 0 ? n : null;
            }

            function tulisAngka(n) {
                return String(Math.round(n * 100) / 100).replace('.', ',');
            }

            function tahapOtomatis(syarat, jumlah) {
                var hasil = [];
                for (var n = 1; n < jumlah; n++) {
                    var nilai = Math.ceil(syarat * n / jumlah - 1e-9);
                    if (nilai > 0 && nilai < syarat && hasil.indexOf(nilai) === -1) { hasil.push(nilai); }
                }
                hasil.push(syarat);
                return hasil;
            }

            document.querySelectorAll('form[id^="form-lencana-"]').forEach(function (form) {
                var bagianTahap = form.querySelector('[data-tahap]');
                if (!bagianTahap) { return; }

                var daftar = bagianTahap.querySelector('[data-tahap-daftar]');
                var templat = bagianTahap.querySelector('[data-tahap-templat]');
                var tombolTambah = bagianTahap.querySelector('[data-tambah-tahap]');
                var tombolBagi = bagianTahap.querySelector('[data-bagi-otomatis]');
                var ringkas = bagianTahap.querySelector('[data-ringkas-tahap]');
                var awalan = bagianTahap.dataset.awalan;
                var maks = parseInt(bagianTahap.dataset.maks, 10);
                var terkunci = bagianTahap.hasAttribute('data-terkunci');
                var poinTahap = parseInt(ringkas.dataset.poinTahap, 10);

                var pratinjau = form.querySelector('[data-pratinjau-medali] .ct-medali');
                var deretTahap = form.querySelector('[data-pratinjau-tahap-medali]');
                var tanggalMusim = form.querySelector('[data-masa-tanggal]');

                function pilihan(nama) {
                    var pilih = form.querySelector('input[name="' + nama + '"]:checked');
                    return pilih ? pilih.value : '';
                }

                function baris() { return Array.prototype.slice.call(daftar.querySelectorAll('[data-tahap-baris]')); }

                function logamBaris(el) {
                    var pilih = el.querySelector('[data-tahap-logam] input:checked');
                    return pilih ? pilih.value : 'emas';
                }

                // Nama, id, dan label tiap baris disusun ulang setelah baris ditambah atau dihapus,
                // supaya server menerima tiers[0..n] berurutan dan label tetap cocok dengan isiannya.
                function nomori() {
                    var semua = baris();
                    semua.forEach(function (el, i) {
                        var id = awalan + 'tiers-' + i;
                        el.querySelector('[data-tahap-nomor]').textContent = i + 1;
                        var isian = el.querySelector('[data-tahap-ambang]');
                        isian.name = 'tiers[' + i + '][ambang]';
                        isian.id = id + '-ambang';
                        var label = el.querySelector('[data-tahap-label]');
                        label.htmlFor = isian.id;
                        label.textContent = 'Angka tahap ' + (i + 1);
                        el.querySelector('[data-tahap-logam]').setAttribute('aria-label', 'Warna logam tahap ' + (i + 1));
                        el.querySelectorAll('[data-tahap-logam] input').forEach(function (r) {
                            r.name = 'tiers[' + i + '][logam]';
                            r.id = id + '-logam-' + r.value;
                            r.closest('label').htmlFor = r.id;
                        });
                        var hapus = el.querySelector('[data-hapus-tahap]');
                        if (hapus) {
                            hapus.setAttribute('aria-label', 'Hapus tahap ' + (i + 1));
                            hapus.disabled = semua.length <= 1;
                        }
                    });
                    if (tombolTambah) { tombolTambah.disabled = semua.length >= maks; }
                }

                function tambahBaris(logam) {
                    var i = baris().length;
                    var html = templat.innerHTML.replace(/__N__/g, i).replace(/__M__/g, i + 1);
                    var wadah = document.createElement('div');
                    wadah.innerHTML = html.trim();
                    var el = wadah.firstElementChild;
                    var pilih = el.querySelector('[data-tahap-logam] input[value="' + (logam || logamBawaan[i] || 'emas') + '"]');
                    if (pilih) { pilih.checked = true; }
                    el.querySelector('[data-tahap-satuan]').textContent = satuan[pilihan('type')] || '';
                    daftar.appendChild(el);
                    return el;
                }

                function perbarui() {
                    var jenis = pilihan('type');
                    var semua = baris();
                    var nilai = semua.map(function (el) { return bacaAngka(el.querySelector('[data-tahap-ambang]').value); });
                    var logam = semua.map(logamBaris);
                    var akhir = nilai[nilai.length - 1];

                    form.querySelectorAll('[data-tahap-satuan]').forEach(function (s) { s.textContent = satuan[jenis] || jenis; });

                    // Ringkasan dalam kalimat: syarat penuh, poin tahap, atau angka yang belum naik.
                    var turun = -1;
                    for (var i = 1; i < nilai.length; i++) {
                        if (nilai[i] !== null && nilai[i - 1] !== null && nilai[i] <= nilai[i - 1]) { turun = i; break; }
                    }
                    if (turun > -1) {
                        ringkas.textContent = 'Angka tahap ' + (turun + 1) + ' harus lebih besar dari tahap ' + turun + '.';
                    } else if (akhir === null) {
                        ringkas.textContent = 'Isi angka tahap terakhir sebagai syarat penuh lencana.';
                    } else {
                        var kalimat = 'Syarat penuh ' + angka.format(akhir) + ' ' + (satuanPanjang[jenis] || jenis) + '.';
                        if (semua.length > 1) {
                            kalimat += jenis === 'poin'
                                ? ' Tahap lencana poin tidak memberi poin tambahan.'
                                : ' Tiap tahap sebelum lencana penuh memberi ' + poinTahap + ' poin.';
                        }
                        ringkas.textContent = kalimat;
                    }

                    // Medali besar = lencana penuh; deretan kecil = rupa medali di tiap tahap.
                    if (pratinjau) {
                        var logamAkhir = logam[logam.length - 1] || 'emas';
                        pratinjau.className = pratinjau.className
                            .replace(/ct-medali--(bulat|perisai|heksagon|bintang|perunggu|perak|emas|zamrud|obsidian)/g, '')
                            .replace(/\s+/g, ' ').trim()
                            + ' ct-medali--' + (pilihan('shape') || 'bulat') + ' ct-medali--' + logamAkhir;
                        pratinjau.classList.toggle('ct-medali--berkilau', pilihan('frame_style') !== '');
                        var ikon = form.querySelector('input[name="icon"]:checked');
                        var sumber = ikon ? form.querySelector('label[for="' + ikon.id + '"] svg') : null;
                        var ikonMedali = pratinjau.querySelector('.ct-medali__ikon');
                        if (sumber && ikonMedali) { ikonMedali.innerHTML = sumber.outerHTML; }

                        if (deretTahap) {
                            deretTahap.innerHTML = '';
                            logam.forEach(function (l, i) {
                                var li = document.createElement('li');
                                var kecil = pratinjau.cloneNode(true);
                                kecil.className = kecil.className
                                    .replace(/ct-medali--(besar|berkilau|perunggu|perak|emas|zamrud|obsidian)/g, '')
                                    .replace(/\s+/g, ' ').trim() + ' ct-medali--mikro ct-medali--' + l;
                                li.appendChild(kecil);
                                var teks = document.createElement('span');
                                teks.textContent = nilai[i] !== null ? angka.format(nilai[i]) : 'Tahap ' + (i + 1);
                                li.appendChild(teks);
                                deretTahap.appendChild(li);
                            });
                        }

                        // Contoh bingkai ikut warna logam tahap terakhir.
                        form.querySelectorAll('[data-contoh-bingkai]').forEach(function (b) {
                            b.className = b.className.replace(/ct-bingkai--(perunggu|perak|emas|zamrud|obsidian)/g, '')
                                .replace(/\s+/g, ' ').trim() + ' ct-bingkai--' + logamAkhir;
                        });
                    }

                    if (tanggalMusim) { tanggalMusim.hidden = pilihan('masa') !== 'bermusim'; }
                }

                var kalimatJenis = form.querySelector('[data-satuan-jenis]');
                form.addEventListener('change', function (e) {
                    if (e.target.name === 'type' && kalimatJenis) {
                        kalimatJenis.textContent = 'Diukur dalam ' + e.target.dataset.satuan + '.';
                    }
                    perbarui();
                });
                form.addEventListener('input', function (e) {
                    if (e.target.matches('[data-tahap-ambang]')) { perbarui(); }
                });

                if (!terkunci) {
                    daftar.addEventListener('click', function (e) {
                        var hapus = e.target.closest('[data-hapus-tahap]');
                        if (!hapus || baris().length <= 1) { return; }
                        var el = hapus.closest('[data-tahap-baris]');
                        var sebelum = el.previousElementSibling || el.nextElementSibling;
                        el.remove();
                        nomori();
                        perbarui();
                        if (sebelum) { sebelum.querySelector('[data-tahap-ambang]').focus(); }
                    });

                    if (tombolTambah) {
                        tombolTambah.addEventListener('click', function () {
                            if (baris().length >= maks) { return; }
                            var el = tambahBaris();
                            nomori();
                            perbarui();
                            el.querySelector('[data-tahap-ambang]').focus();
                        });
                    }

                    // Bagi otomatis: angka tahap terakhir dibagi rata ke jumlah baris yang ada
                    // (empat kalau baru satu baris). Logam yang sudah dipilih tidak diubah.
                    if (tombolBagi) {
                        tombolBagi.addEventListener('click', function () {
                            var semua = baris();
                            var akhir = bacaAngka(semua[semua.length - 1].querySelector('[data-tahap-ambang]').value);
                            if (akhir === null) {
                                ringkas.textContent = 'Isi dulu angka tahap terakhir, lalu tekan Bagi otomatis.';
                                semua[semua.length - 1].querySelector('[data-tahap-ambang]').focus();
                                return;
                            }
                            var hasil = tahapOtomatis(akhir, semua.length > 1 ? semua.length : jumlahBawaan);
                            while (baris().length > hasil.length) { baris()[baris().length - 2].remove(); }
                            while (baris().length < hasil.length) { daftar.insertBefore(tambahBaris(), baris()[baris().length - 1]); }
                            nomori();
                            baris().forEach(function (el, i) {
                                el.querySelector('[data-tahap-ambang]').value = tulisAngka(hasil[i]);
                            });
                            perbarui();
                        });
                    }
                }

                nomori();
                perbarui();
            });

            var modalGalat = @json($modalGalat);
            if (modalGalat) { buka(modalGalat); }
        })();
    </script>
@endsection
