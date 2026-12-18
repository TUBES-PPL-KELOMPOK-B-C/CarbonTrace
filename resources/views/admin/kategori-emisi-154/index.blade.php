@extends('layouts.aplikasi-111')
@section('judul', 'Manajemen Kategori Emisi')
@section('isi')
    <div style="display:flex; flex-direction:column; gap:1.5rem;">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
            <div>
                <h1 style="margin:0; font-size:1.5rem; font-weight:700; color:#F8FAFC;">Manajemen Kategori Emisi</h1>
                <p style="margin:0.35rem 0 0; font-size:0.9rem; color:#94A3B8;">Kelola kategori induk, warna identitas, ikon, dan satuan baku perhitungan emisi.</p>
            </div>
            <button type="button" onclick="bukaPanelTambahKategori()" style="background:#22C55E; color:#052E16; font-weight:600; border:none; border-radius:0.65rem; padding:0.65rem 1.15rem; cursor:pointer;">+ Tambah Kategori</button>
        </div>

        @if (session('sukses')) <x-notifikasi tipe="sukses" :pesan="session('sukses')" /> @endif
        @if (session('galat')) <x-notifikasi tipe="galat" :pesan="session('galat')" /> @endif

        <div class="ct-tabel-wadah" style="background:#111827; border:1px solid #1F2937; border-radius:0.85rem; overflow:hidden;">
            <table class="ct-tabel" style="width:100%; border-collapse:collapse; text-align:left; font-size:0.9rem;">
                <thead>
                    <tr style="border-bottom:1px solid #1F2937; color:#94A3B8; font-size:0.78rem; text-transform:uppercase;">
                        <th style="padding:0.85rem 1rem;">Kategori</th>
                        <th style="padding:0.85rem 1rem;">Warna Hex</th>
                        <th style="padding:0.85rem 1rem;">Ikon</th>
                        <th style="padding:0.85rem 1rem;">Satuan Baku</th>
                        <th style="padding:0.85rem 1rem;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $kategori)
                        <tr style="border-bottom:1px solid #1F2937;">
                            <td style="padding:0.85rem 1rem;"><span style="display:inline-flex; align-items:center; gap:0.55rem; font-weight:600; color:#F8FAFC;"><span style="width:0.75rem; height:0.75rem; border-radius:9999px; background:{{ $kategori->color ?? '#22C55E' }};"></span>{{ $kategori->name }}</span></td>
                            <td style="padding:0.85rem 1rem; font-family:monospace; color:#CBD5E1;">{{ $kategori->color ?? '#22C55E' }}</td>
                            <td style="padding:0.85rem 1rem;"><span style="background:rgba(34,197,94,0.12); color:#86EFAC; border:1px solid rgba(34,197,94,0.3); padding:0.2rem 0.6rem; border-radius:0.5rem; font-size:0.8rem;">{{ $daftarIkon[$kategori->icon] ?? ($kategori->icon ?? 'leaf') }}</span></td>
                            <td style="padding:0.85rem 1rem; font-family:monospace; font-weight:700; color:#4ADE80;">{{ $kategori->base_unit ?? '-' }}</td>
                            <td style="padding:0.85rem 1rem;">
                                <div style="display:flex; gap:0.45rem;">
                                    <button type="button" onclick='bukaPanelUbahKategori(@json($kategori))' style="background:rgba(59,130,246,0.15); color:#93C5FD; border:1px solid rgba(59,130,246,0.35); border-radius:0.5rem; padding:0.35rem 0.7rem; font-size:0.8rem; font-weight:600; cursor:pointer;">Ubah</button>
                                    <form method="POST" action="{{ route('kategori.destroy', $kategori->id) }}" onsubmit="return confirm('Hapus kategori {{ $kategori->name }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" style="background:rgba(239,68,68,0.15); color:#FCA5A5; border:1px solid rgba(239,68,68,0.35); border-radius:0.5rem; padding:0.35rem 0.7rem; font-size:0.8rem; font-weight:600; cursor:pointer;">Hapus</button>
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
        <form id="formKategoriEmisi" method="POST" action="{{ route('kategori.store') }}" style="display:flex; flex-direction:column; gap:1rem;">
            @csrf
            <input type="hidden" name="_method" id="methodKategoriEmisi" value="POST">
            <div><label style="display:block; font-size:0.85rem; font-weight:600; color:#F8FAFC; margin-bottom:0.35rem;">Nama Kategori</label><input id="inputNamaKategori" type="text" name="name" maxlength="60" required style="width:100%; background:#0B1120; border:1px solid #334155; color:#F8FAFC; border-radius:0.6rem; padding:0.6rem 0.8rem;"></div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div><label style="display:block; font-size:0.85rem; font-weight:600; color:#F8FAFC; margin-bottom:0.35rem;">Warna Hex</label><input id="inputWarnaKategori" type="color" name="color" value="#22C55E" style="width:100%; height:2.5rem; background:#0B1120; border:1px solid #334155; border-radius:0.6rem; padding:0.2rem;"></div>
                <div><label style="display:block; font-size:0.85rem; font-weight:600; color:#F8FAFC; margin-bottom:0.35rem;">Satuan Baku</label><select id="inputSatuanKategori" name="base_unit" required style="width:100%; background:#0B1120; border:1px solid #334155; color:#F8FAFC; border-radius:0.6rem; padding:0.6rem 0.8rem;">@foreach ($daftarSatuan as $satuan)<option value="{{ $satuan }}">{{ $satuan }}</option>@endforeach</select></div>
            </div>
            <div><label style="display:block; font-size:0.85rem; font-weight:600; color:#F8FAFC; margin-bottom:0.35rem;">Ikon Kategori</label><select id="inputIkonKategori" name="icon" required style="width:100%; background:#0B1120; border:1px solid #334155; color:#F8FAFC; border-radius:0.6rem; padding:0.6rem 0.8rem;">@foreach ($daftarIkon as $kode => $label)<option value="{{ $kode }}">{{ $label }} ({{ $kode }})</option>@endforeach</select></div>
            <div style="display:flex; justify-content:flex-end; margin-top:0.5rem;"><button type="submit" style="background:#22C55E; color:#052E16; font-weight:700; border:none; border-radius:0.6rem; padding:0.65rem 1.25rem; cursor:pointer;">Simpan Kategori</button></div>
        </form>
    </x-panel-geser>

    <script>
        function bukaPanelTambahKategori(){const f=document.getElementById('formKategoriEmisi');f.action="{{ route('kategori.store') }}";document.getElementById('methodKategoriEmisi').value='POST';f.reset();document.getElementById('inputWarnaKategori').value='#22C55E';const p=document.getElementById('panelKategoriEmisi');p.showModal?p.showModal():p.classList.remove('hidden');}
        function bukaPanelUbahKategori(k){const f=document.getElementById('formKategoriEmisi');f.action=`/admin/kategori-emisi/${k.id}`;document.getElementById('methodKategoriEmisi').value='PUT';document.getElementById('inputNamaKategori').value=k.name;document.getElementById('inputWarnaKategori').value=k.color||'#22C55E';document.getElementById('inputSatuanKategori').value=k.base_unit||'km';document.getElementById('inputIkonKategori').value=k.icon||'leaf';const p=document.getElementById('panelKategoriEmisi');p.showModal?p.showModal():p.classList.remove('hidden');}
    </script>
@endsection


