@extends('layouts.aplikasi-111')
@section('judul', 'Manajemen Faktor Emisi')
@section('isi')
    <div style="display:flex; flex-direction:column; gap:1.5rem;">
        {{-- Header Halaman --}}
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
            <div>
                <h1 style="margin:0; font-size:1.5rem; font-weight:700; color:var(--ct-teks, #F8FAFC);">
                    Manajemen Faktor Emisi
                </h1>
                <p style="margin:0.35rem 0 0; font-size:0.9rem; color:var(--ct-teks-redup, #94A3B8);">
                    Kelola nilai konversi emisi (kg CO₂e per satuan) untuk setiap kategori aktivitas.
                </p>
            </div>

            <button
                type="button"
                onclick="bukaPanelTambahFaktor()"
                style="background:var(--ct-aksen, #22C55E); color:#052E16; font-weight:600; border:none; border-radius:0.65rem; padding:0.65rem 1.15rem; cursor:pointer; display:inline-flex; align-items:center; gap:0.5rem;"
            >
                <span>+ Tambah Faktor Emisi</span>
            </button>
        </div>

        {{-- Notifikasi Sukses / Galat --}}
        @if (session('sukses'))
            <x-notifikasi tipe="sukses" :pesan="session('sukses')" />
        @endif

        @if (session('galat'))
            <x-notifikasi tipe="galat" :pesan="session('galat')" />
        @endif

        @if ($errors->any())
            <div style="background:rgba(239, 68, 68, 0.14); border:1px solid rgba(239, 68, 68, 0.45); color:#FCA5A5; border-radius:0.75rem; padding:0.9rem 1.1rem; font-size:0.875rem;">
                <strong style="display:block; margin-bottom:0.35rem;">Periksa kembali isian formulir:</strong>
                <ul style="margin:0; padding-left:1.25rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Bar Pencarian Nama & Filter Kategori --}}
        <form
            method="GET"
            action="{{ route('faktor.index') }}"
            style="background:var(--ct-permukaan, #111827); border:1px solid var(--ct-garis, #1F2937); border-radius:0.85rem; padding:1rem; display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:0.85rem; align-items:end;"
        >
            <div>
                <label for="cari" style="display:block; font-size:0.8rem; font-weight:600; color:var(--ct-teks-redup, #94A3B8); margin-bottom:0.35rem;">
                    Cari Nama Faktor Emisi
                </label>
                <input
                    id="cari"
                    type="text"
                    name="cari"
                    value="{{ $kataKunci }}"
                    placeholder="Contoh: Listrik PLN, Pertalite..."
                    style="width:100%; background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks, #F8FAFC); border-radius:0.6rem; padding:0.55rem 0.8rem; font-size:0.875rem;"
                >
            </div>

            <div>
                <label for="kategori" style="display:block; font-size:0.8rem; font-weight:600; color:var(--ct-teks-redup, #94A3B8); margin-bottom:0.35rem;">
                    Filter Kategori
                </label>
                <select
                    id="kategori"
                    name="kategori"
                    style="width:100%; background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks, #F8FAFC); border-radius:0.6rem; padding:0.55rem 0.8rem; font-size:0.875rem;"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($daftarKategori as $kat)
                        <option value="{{ $kat->id }}" @selected((string) $kategoriId === (string) $kat->id)>
                            {{ $kat->name }} ({{ $kat->base_unit }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" style="display:block; font-size:0.8rem; font-weight:600; color:var(--ct-teks-redup, #94A3B8); margin-bottom:0.35rem;">
                    Status Data
                </label>
                <select
                    id="status"
                    name="status"
                    style="width:100%; background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks, #F8FAFC); border-radius:0.6rem; padding:0.55rem 0.8rem; font-size:0.875rem;"
                >
                    <option value="semua" @selected($statusFilter === 'semua')>Semua Status</option>
                    <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                    <option value="arsip" @selected($statusFilter === 'arsip')>Diarsipkan</option>
                </select>
            </div>

            <div style="display:flex; gap:0.5rem;">
                <button
                    type="submit"
                    style="flex:1; background:var(--ct-aksen, #22C55E); color:#052E16; font-weight:600; border:none; border-radius:0.6rem; padding:0.55rem 0.9rem; cursor:pointer; font-size:0.875rem;"
                >
                    Terapkan
                </button>
                @if ($kataKunci !== '' || $kategoriId || $statusFilter !== 'semua')
                    <a
                        href="{{ route('faktor.index') }}"
                        style="background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks-redup, #CBD5E1); text-decoration:none; border-radius:0.6rem; padding:0.55rem 0.85rem; font-size:0.875rem; display:inline-flex; align-items:center;"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Tabel Daftar Faktor Emisi --}}
        @if ($daftarFaktor->isEmpty())
            <x-kosong
                judul="Belum ada data faktor emisi"
                deskripsi="Tambahkan faktor emisi baru atau ubah kata kunci pencarian dan filter kategori."
            />
        @else
            <x-tabel :kepala="['Kategori', 'Nama Faktor Emisi', 'Nilai Faktor (kg CO₂e)', 'Satuan', 'Sumber Referensi', 'Status', 'Aksi']">
                @foreach ($daftarFaktor as $faktor)
                    <tr style="border-bottom:1px solid var(--ct-garis, #1F2937); opacity:{{ $faktor->is_active ? '1' : '0.72' }};">
                        <td style="padding:0.85rem 1rem;">
                            <span style="display:inline-flex; align-items:center; gap:0.45rem; font-weight:600; color:var(--ct-teks, #F8FAFC);">
                                <span style="width:0.65rem; height:0.65rem; border-radius:9999px; background:{{ $faktor->category?->color ?? '#22C55E' }};"></span>
                                {{ $faktor->category?->name ?? '-' }}
                            </span>
                        </td>

                        <td style="padding:0.85rem 1rem; font-weight:600; color:var(--ct-teks, #F8FAFC);">
                            {{ $faktor->name }}
                        </td>

                        <td style="padding:0.85rem 1rem; font-family:monospace; font-size:0.95rem; font-weight:700; color:var(--ct-aksen, #4ADE80);">
                            {{ number_format((float) $faktor->factor_value, 4, ',', '.') }}
                        </td>

                        <td style="padding:0.85rem 1rem; color:var(--ct-teks-redup, #CBD5E1);">
                            kg CO₂e / {{ $faktor->unit }}
                        </td>

                        <td style="padding:0.85rem 1rem;">
                            @if ($faktor->source_url)
                                <a
                                    href="{{ $faktor->source_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    style="color:#60A5FA; text-decoration:underline; font-size:0.85rem; word-break:break-all;"
                                >
                                    {{ \Illuminate\Support\Str::limit($faktor->source_url, 38) }}
                                </a>
                            @else
                                <span style="color:var(--ct-teks-redup, #64748B);">-</span>
                            @endif
                        </td>

                        <td style="padding:0.85rem 1rem;">
                            @if ($faktor->is_active)
                                <span style="background:rgba(34, 197, 94, 0.16); color:#4ADE80; border:1px solid rgba(34, 197, 94, 0.35); padding:0.2rem 0.6rem; border-radius:9999px; font-size:0.75rem; font-weight:600;">
                                    Aktif
                                </span>
                            @else
                                <span style="background:rgba(148, 163, 184, 0.16); color:#CBD5E1; border:1px solid rgba(148, 163, 184, 0.35); padding:0.2rem 0.6rem; border-radius:9999px; font-size:0.75rem; font-weight:600;">
                                    Diarsipkan
                                </span>
                            @endif
                        </td>

                        <td style="padding:0.85rem 1rem;">
                            <div style="display:flex; flex-wrap:wrap; gap:0.45rem;">
                                <button
                                    type="button"
                                    onclick='bukaPanelUbahFaktor(@json($faktor))'
                                    style="background:rgba(59, 130, 246, 0.15); color:#93C5FD; border:1px solid rgba(59, 130, 246, 0.35); border-radius:0.5rem; padding:0.35rem 0.7rem; font-size:0.8rem; font-weight:600; cursor:pointer;"
                                >
                                    Ubah
                                </button>

                                @if ($faktor->is_active)
                                    <form method="POST" action="{{ route('faktor.arsip', $faktor) }}" onsubmit="return confirm('Arsipkan faktor emisi ini? Catatan aktivitas lama tetap aman, tetapi faktor tidak muncul pada pilihan baru.')">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            style="background:rgba(245, 158, 11, 0.15); color:#FCD34D; border:1px solid rgba(245, 158, 11, 0.35); border-radius:0.5rem; padding:0.35rem 0.7rem; font-size:0.8rem; font-weight:600; cursor:pointer;"
                                        >
                                            Arsipkan
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('faktor.aktifkan', $faktor) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            style="background:rgba(34, 197, 94, 0.15); color:#86EFAC; border:1px solid rgba(34, 197, 94, 0.35); border-radius:0.5rem; padding:0.35rem 0.7rem; font-size:0.8rem; font-weight:600; cursor:pointer;"
                                        >
                                            Aktifkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-tabel>
        @endif
    </div>

    {{-- Panel Geser Tambah / Ubah Faktor Emisi --}}
    <x-panel-geser id="panelFaktorEmisi" judul="Tambah Faktor Emisi">
        <form id="formFaktorEmisi" method="POST" action="{{ route('faktor.store') }}" style="display:flex; flex-direction:column; gap:1rem;">
            @csrf
            <input type="hidden" name="_method" id="methodFaktorEmisi" value="POST">

            {{-- Kotak Peringatan Saat Mode Ubah --}}
            <div
                id="kotakPeringatanUbah"
                style="display:none; background:rgba(245, 158, 11, 0.14); border:1px solid rgba(245, 158, 11, 0.45); color:#FDE68A; border-radius:0.75rem; padding:0.85rem 1rem; font-size:0.85rem;"
            >
                Mengubah nilai tidak mengubah catatan yang sudah ada.
            </div>

            <div>
                <label for="inputCategoryId" style="display:block; font-size:0.85rem; font-weight:600; color:var(--ct-teks, #F8FAFC); margin-bottom:0.35rem;">
                    Kategori Emisi
                </label>
                <select
                    id="inputCategoryId"
                    name="category_id"
                    required
                    onchange="sinkronSatuanKategori()"
                    style="width:100%; background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks, #F8FAFC); border-radius:0.6rem; padding:0.6rem 0.8rem; font-size:0.9rem;"
                >
                    <option value="">-- Pilih Kategori --</option>
                    @foreach ($daftarKategori as $kat)
                        <option value="{{ $kat->id }}" data-satuan="{{ $kat->base_unit }}">
                            {{ $kat->name }} (satuan baku: {{ $kat->base_unit }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="inputNamaFaktor" style="display:block; font-size:0.85rem; font-weight:600; color:var(--ct-teks, #F8FAFC); margin-bottom:0.35rem;">
                    Nama Faktor Emisi (maks. 120 karakter)
                </label>
                <input
                    id="inputNamaFaktor"
                    type="text"
                    name="name"
                    maxlength="120"
                    required
                    placeholder="Contoh: Listrik PLN Tegangan Rendah"
                    style="width:100%; background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks, #F8FAFC); border-radius:0.6rem; padding:0.6rem 0.8rem; font-size:0.9rem;"
                >
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label for="inputNilaiFaktor" style="display:block; font-size:0.85rem; font-weight:600; color:var(--ct-teks, #F8FAFC); margin-bottom:0.35rem;">
                        Nilai Faktor (kg CO₂e)
                    </label>
                    <input
                        id="inputNilaiFaktor"
                        type="text"
                        name="factor_value"
                        required
                        placeholder="0.6810"
                        style="width:100%; background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks, #F8FAFC); border-radius:0.6rem; padding:0.6rem 0.8rem; font-size:0.9rem; font-family:monospace;"
                    >
                    <small style="display:block; margin-top:0.25rem; color:var(--ct-teks-redup, #94A3B8); font-size:0.75rem;">
                        Harus &gt; 0, maks. 4 angka di belakang koma.
                    </small>
                </div>

                <div>
                    <label for="inputSatuanFaktor" style="display:block; font-size:0.85rem; font-weight:600; color:var(--ct-teks, #F8FAFC); margin-bottom:0.35rem;">
                        Satuan Baku
                    </label>
                    <input
                        id="inputSatuanFaktor"
                        type="text"
                        name="unit"
                        required
                        placeholder="kWh / km / kg / liter / porsi"
                        style="width:100%; background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks, #F8FAFC); border-radius:0.6rem; padding:0.6rem 0.8rem; font-size:0.9rem;"
                    >
                </div>
            </div>

            <div>
                <label for="inputSourceUrl" style="display:block; font-size:0.85rem; font-weight:600; color:var(--ct-teks, #F8FAFC); margin-bottom:0.35rem;">
                    Tautan Sumber Referensi (Wajib URL)
                </label>
                <input
                    id="inputSourceUrl"
                    type="url"
                    name="source_url"
                    required
                    placeholder="https://gatrik.esdm.go.id/..."
                    style="width:100%; background:var(--ct-latar, #0B1120); border:1px solid var(--ct-garis, #334155); color:var(--ct-teks, #F8FAFC); border-radius:0.6rem; padding:0.6rem 0.8rem; font-size:0.9rem;"
                >
            </div>

            <label style="display:inline-flex; align-items:center; gap:0.5rem; color:var(--ct-teks, #F8FAFC); font-size:0.875rem; cursor:pointer;">
                <input type="checkbox" id="inputIsActive" name="is_active" value="1" checked>
                <span>Aktifkan faktor emisi ini setelah disimpan</span>
            </label>

            <div style="display:flex; justify-content:flex-end; gap:0.6rem; margin-top:0.5rem;">
                <button
                    type="submit"
                    style="background:var(--ct-aksen, #22C55E); color:#052E16; font-weight:700; border:none; border-radius:0.6rem; padding:0.65rem 1.25rem; cursor:pointer;"
                >
                    Simpan Faktor Emisi
                </button>
            </div>
        </form>
    </x-panel-geser>

    <script>
        function sinkronSatuanKategori() {
            const select = document.getElementById('inputCategoryId');
            const opsi = select.options[select.selectedIndex];
            const satuan = opsi ? opsi.getAttribute('data-satuan') : '';
            if (satuan) {
                document.getElementById('inputSatuanFaktor').value = satuan;
            }
        }

        function bukaPanelTambahFaktor() {
            const form = document.getElementById('formFaktorEmisi');
            form.action = "{{ route('faktor.store') }}";
            document.getElementById('methodFaktorEmisi').value = 'POST';
            document.getElementById('kotakPeringatanUbah').style.display = 'none';
            form.reset();
            document.getElementById('inputIsActive').checked = true;

            const panel = document.getElementById('panelFaktorEmisi');
            if (panel && typeof panel.showModal === 'function') {
                panel.showModal();
            } else if (panel) {
                panel.classList.remove('hidden');
                panel.setAttribute('open', 'open');
            }
        }

        function bukaPanelUbahFaktor(faktor) {
            const form = document.getElementById('formFaktorEmisi');
            form.action = `/admin/faktor-emisi/${faktor.id}`;
            document.getElementById('methodFaktorEmisi').value = 'PUT';
            document.getElementById('kotakPeringatanUbah').style.display = 'block';

            document.getElementById('inputCategoryId').value = faktor.category_id;
            document.getElementById('inputNamaFaktor').value = faktor.name;
            document.getElementById('inputNilaiFaktor').value = Number(faktor.factor_value).toFixed(4);
            document.getElementById('inputSatuanFaktor').value = faktor.unit;
            document.getElementById('inputSourceUrl').value = faktor.source_url || '';
            document.getElementById('inputIsActive').checked = Boolean(faktor.is_active);

            const panel = document.getElementById('panelFaktorEmisi');
            if (panel && typeof panel.showModal === 'function') {
                panel.showModal();
            } else if (panel) {
                panel.classList.remove('hidden');
                panel.setAttribute('open', 'open');
            }
        }
    </script>
@endsection


