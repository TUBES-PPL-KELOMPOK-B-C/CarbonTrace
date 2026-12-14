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
    $semua = $tayang->concat($draf);
    $tabLencana = ['tayang' => 'Tayang', 'draf' => 'Draf'];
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
                masing-masing memberi {{ \App\Models\BadgeMilestone015::POIN_TAHAP }} poin. Tab Tayang berisi
                lencana yang terlihat di galeri pengguna, tab Draf berisi yang masih disembunyikan.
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
                    'label' => $label.' ('.($id === 'draf' ? $draf : $tayang)->count().')',
                ])->values()->all()"
                :aktif="$tabTerbuka"
                data-tablist
                class="mb-4"
            />

            <p class="ct-petunjuk-menu">Klik kanan pada baris juga membuka aksi yang sama dengan kolom Aksi.</p>

            {{-- Tab Tayang: lencana yang terlihat dan bisa diraih pengguna (selama musimnya berjalan). --}}
            <div data-panel-tab="tayang" role="tabpanel" aria-label="Tayang"
                 @unless ($tabTerbuka === 'tayang') hidden @endunless>
                @if ($tayang->isEmpty())
                    <x-kosong pesan="Belum ada lencana yang tayang"
                              subpesan="Tayangkan lencana dari tab Draf, atau tambah lencana baru." />
                @else
                    @include('gamifikasi.manajemen-lencana-015._tabel-lencana-015', ['daftar' => $tayang])
                @endif
            </div>

            {{-- Tab Draf: lencana yang disembunyikan admin. Peraihnya tetap melihatnya di galeri. --}}
            <div data-panel-tab="draf" role="tabpanel" aria-label="Draf"
                 @unless ($tabTerbuka === 'draf') hidden @endunless>
                @if ($draf->isEmpty())
                    <x-kosong pesan="Tidak ada draf"
                              subpesan="Lencana yang dijadikan draf disimpan di sini dan tidak terlihat pengguna." />
                @else
                    <p class="text-sm m-0 mb-3" style="color: var(--ct-text-muted); max-width: 60ch;">
                        Lencana di sini tidak muncul di galeri dan tidak bisa diraih. Pengguna yang sudah
                        meraihnya tetap melihatnya.
                    </p>
                    @include('gamifikasi.manajemen-lencana-015._tabel-lencana-015', ['daftar' => $draf])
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

    {{-- Modal ubah, satu per lencana yang musimnya belum selesai. Yang selesai dibekukan. --}}
    @foreach ($semua->reject(fn ($l) => $l->statusMusim() === 'selesai') as $lencana)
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
    @foreach ($semua->filter(fn ($l) => $l->statusMusim() === 'selesai') as $lencana)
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
                            .replace(/ct-medali--(runcing|datar|lengkung|walet|zigzag|perunggu|perak|emas|zamrud|obsidian)/g, '')
                            .replace(/\s+/g, ' ').trim()
                            + ' ct-medali--' + (pilihan('shape') || 'runcing') + ' ct-medali--' + logamAkhir;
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
                // Bentuk mengikuti jenis syarat sampai admin memilih bentuknya sendiri.
                var bentukJenis = @json(\App\Models\Badge015::BENTUK_JENIS);
                var bentukDipilih = form.id !== 'form-lencana-tambah';
                form.addEventListener('change', function (e) {
                    if (e.target.name === 'shape') { bentukDipilih = true; }
                    if (e.target.name === 'type' && kalimatJenis) {
                        kalimatJenis.textContent = 'Diukur dalam ' + e.target.dataset.satuan + '.';
                    }
                    if (e.target.name === 'type' && !bentukDipilih) {
                        var bentuk = form.querySelector('input[name="shape"][value="' + (bentukJenis[e.target.value] || 'runcing') + '"]');
                        if (bentuk) { bentuk.checked = true; }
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
