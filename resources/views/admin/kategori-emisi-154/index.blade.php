@extends('layouts.aplikasi-111')
@section('judul', 'Manajemen Kategori Emisi')
@section('isi')
    <style>
        .ke-halaman { display: flex; flex-direction: column; gap: var(--ct-s6, 1.5rem); }
        .ke-kepala { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: var(--ct-s4, 1rem); }
        .ke-judul { margin: 0; font-size: 1.5rem; font-weight: 700; color: var(--ct-text); }
        .ke-subjudul { margin: 0.35rem 0 0; font-size: 0.9rem; color: var(--ct-text-muted); }
        .ke-tabel { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem; }
        .ke-tabel thead tr { color: var(--ct-text-muted); font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em; }
        .ke-tabel th, .ke-tabel td { padding: 0.85rem 1rem; border-bottom: 1px solid var(--ct-border); }
        .ke-nama { display: inline-flex; align-items: center; gap: 0.55rem; font-weight: 600; color: var(--ct-text); }
        .ke-titik { width: 0.75rem; height: 0.75rem; border-radius: 9999px; flex: none; background: var(--ct-primary); }
        .ke-mono { font-family: monospace; color: var(--ct-text-muted); }
        .ke-satuan { font-family: monospace; font-weight: 700; color: var(--ct-primary); }
        .ke-badge-ikon {
            display: inline-block;
            background: color-mix(in srgb, var(--ct-primary) 12%, transparent);
            color: var(--ct-primary);
            border: 1px solid color-mix(in srgb, var(--ct-primary) 30%, transparent);
            padding: 0.2rem 0.6rem;
            border-radius: var(--ct-r-ctrl, 0.5rem);
            font-size: 0.8rem;
        }
        .ke-aksi { display: flex; gap: 0.45rem; }
        .ke-btn-ubah {
            background: color-mix(in srgb, var(--ct-info) 15%, transparent);
            color: var(--ct-info);
            border: 1px solid color-mix(in srgb, var(--ct-info) 35%, transparent);
            border-radius: var(--ct-r-ctrl, 0.5rem);
            padding: 0.35rem 0.7rem;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
        }
        .ke-btn-hapus {
            background: color-mix(in srgb, var(--ct-danger) 15%, transparent);
            color: var(--ct-danger);
            border: 1px solid color-mix(in srgb, var(--ct-danger) 35%, transparent);
            border-radius: var(--ct-r-ctrl, 0.5rem);
            padding: 0.35rem 0.7rem;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
        }
        .ke-form { display: flex; flex-direction: column; gap: var(--ct-s4, 1rem); }
        .ke-label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--ct-text); margin-bottom: 0.35rem; }
        .ke-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
        .ke-isian-penuh { width: 100%; border-radius: var(--ct-r-ctrl, 0.6rem); padding: 0.6rem 0.8rem; }
        .ke-isian-warna { width: 100%; height: 2.5rem; border-radius: var(--ct-r-ctrl, 0.6rem); padding: 0.2rem; }
        .ke-form-aksi { display: flex; justify-content: flex-end; margin-top: 0.5rem; }
    </style>

    <div class="ke-halaman">
        <div class="ke-kepala">
            <div>
                <h1 class="ke-judul">Manajemen Kategori Emisi</h1>
                <p class="ke-subjudul">Kelola kategori induk, warna identitas, ikon, dan satuan baku perhitungan emisi.</p>
            </div>
            <button type="button" onclick="bukaPanelTambahKategori()" class="ct-tombol ct-tombol--utama">+ Tambah Kategori</button>
        </div>

        @if (session('sukses')) <x-notifikasi tipe="sukses" :pesan="session('sukses')" /> @endif
        @if (session('galat')) <x-notifikasi tipe="galat" :pesan="session('galat')" /> @endif

        <div class="ct-tabel-wadah">
            <table class="ct-tabel ke-tabel">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Warna Hex</th>
                        <th>Ikon</th>
                        <th>Satuan Baku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $kategori)
                        <tr>
                            <td>
                                <span class="ke-nama">
                                    <span class="ke-titik" @if ($kategori->color) style="background: {{ $kategori->color }};" @endif></span>
                                    {{ $kategori->name }}
                                </span>
                            </td>
                            <td class="ke-mono">{{ $kategori->color ?? '-' }}</td>
                            <td>
                                <span class="ke-badge-ikon">{{ $daftarIkon[$kategori->icon] ?? ($kategori->icon ?? 'leaf') }}</span>
                            </td>
                            <td class="ke-satuan">{{ $kategori->base_unit ?? '-' }}</td>
                            <td>
                                <div class="ke-aksi">
                                    <button type="button" class="ke-btn-ubah" onclick='bukaPanelUbahKategori(@json($kategori))'>Ubah</button>
                                    <form method="POST" action="{{ route('kategori.destroy', $kategori->id) }}" onsubmit="return confirm('Hapus kategori {{ $kategori->name }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="ke-btn-hapus">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <x-panel-geser id="panelKategoriEmisi" judul="Tambah Kategori Emisi">
        <form id="formKategoriEmisi" method="POST" action="{{ route('kategori.store') }}" class="ke-form">
            @csrf
            <input type="hidden" name="_method" id="methodKategoriEmisi" value="POST">
            <div>
                <label class="ke-label" for="inputNamaKategori">Nama Kategori</label>
                <input id="inputNamaKategori" class="ct-isian ke-isian-penuh" type="text" name="name" maxlength="60" required>
            </div>
            <div class="ke-grid-2">
                <div>
                    <label class="ke-label" for="inputWarnaKategori">Warna Hex</label>
                    <input id="inputWarnaKategori" class="ct-isian ke-isian-warna" type="color" name="color" value="#22C55E">
                </div>
                <div>
                    <label class="ke-label" for="inputSatuanKategori">Satuan Baku</label>
                    <select id="inputSatuanKategori" class="ct-isian ke-isian-penuh" name="base_unit" required>
                        @foreach ($daftarSatuan as $satuan)
                            <option value="{{ $satuan }}">{{ $satuan }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="ke-label" for="inputIkonKategori">Ikon Kategori</label>
                <select id="inputIkonKategori" class="ct-isian ke-isian-penuh" name="icon" required>
                    @foreach ($daftarIkon as $kode => $label)
                        <option value="{{ $kode }}">{{ $label }} ({{ $kode }})</option>
                    @endforeach
                </select>
            </div>
            <div class="ke-form-aksi">
                <button type="submit" class="ct-tombol ct-tombol--utama">Simpan Kategori</button>
            </div>
        </form>
    </x-panel-geser>

        <script>
        function bukaPanelGeser(id) {
            const backdrop = document.getElementById(id + '-backdrop');
            const panel = document.getElementById(id);
            if (backdrop) backdrop.classList.remove('hidden');
            if (panel) {
                requestAnimationFrame(() => panel.classList.remove('translate-x-full'));
            }
        }

        function bukaPanelTambahKategori() {
            const f = document.getElementById('formKategoriEmisi');
            f.action = "{{ route('kategori.store') }}";
            document.getElementById('methodKategoriEmisi').value = 'POST';
            f.reset();
            document.getElementById('inputWarnaKategori').value = '#22C55E';
            bukaPanelGeser('panelKategoriEmisi');
        }

        function bukaPanelUbahKategori(k) {
            const f = document.getElementById('formKategoriEmisi');
            f.action = `/admin/kategori-emisi/${k.id}`;
            document.getElementById('methodKategoriEmisi').value = 'PUT';
            document.getElementById('inputNamaKategori').value = k.name;
            document.getElementById('inputWarnaKategori').value = k.color || '#22C55E';
            document.getElementById('inputSatuanKategori').value = k.base_unit || 'km';
            document.getElementById('inputIkonKategori').value = k.icon || 'leaf';
            bukaPanelGeser('panelKategoriEmisi');
        }
    </script>
@endsection
