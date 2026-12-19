@extends('layouts.aplikasi-111')

@section('judul', 'Manajemen Pengguna')

@push('aset')
    @vite(['resources/css/profil-314.css', 'resources/css/manajemen-pengguna-314.css'])
@endpush

@section('isi')
<div class="ct-profil-wadah">
    {{-- Header --}}
    <div class="mp-kepala">
        <div>
            <h2 class="mp-judul">Manajemen Pengguna & Peran</h2>
            <p class="mp-subjudul">
                Kelola hak akses, penugasan peran administrator, dan status keaktifan akun pengguna.
            </p>
        </div>
        <button type="button" class="ct-tombol ct-tombol--utama" onclick="bukaModal('modal-tambah-pengguna')">
            <svg class="mp-ikon-tombol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
            Tambah Akun Baru
        </button>
    </div>

    {{-- Pesan Notifikasi Sukses / Galat --}}
    @if (session('sukses'))
        <output class="mp-notifikasi-sukses" aria-live="polite">
            ✓ {{ session('sukses') }}
        </output>
    @endif

    @if ($errors->any())
        <div class="mp-notifikasi-galat" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bilah Pencarian & Penyaring --}}
    <form method="GET" action="{{ route('pengguna.index') }}" class="ct-admin-filter" role="search" aria-label="Pencarian dan penyaring pengguna">
        <div class="ct-admin-cari">
            <label for="cari-pengguna" class="sr-only">Cari nama atau surel</label>
            <input type="text"
                   id="cari-pengguna"
                   name="cari"
                   value="{{ $cari }}"
                   class="ct-isian mp-isian-ringkas"
                   placeholder="Cari nama atau surel...">
        </div>

        <label for="filter-peran" class="sr-only">Saring peran</label>
        <select id="filter-peran" name="peran" class="ct-isian mp-pilih-peran">
            <option value="">Semua Peran</option>
            @foreach ($semuaPeran as $peran)
                <option value="{{ $peran->id }}" {{ $peranId == $peran->id ? 'selected' : '' }}>
                    {{ ucfirst($peran->name) }}
                </option>
            @endforeach
        </select>

        <label for="filter-status" class="sr-only">Saring status</label>
        <select id="filter-status" name="status" class="ct-isian mp-pilih-status">
            <option value="">Semua Status</option>
            <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ $status === '0' ? 'selected' : '' }}>Nonaktif / Diblokir</option>
        </select>

        <button type="submit" class="ct-tombol ct-tombol--sekunder mp-tombol-saring">
            Saring
        </button>

        @if ($cari || $peranId || ($status !== null && $status !== ''))
            <a href="{{ route('pengguna.index') }}" class="ct-tombol ct-tombol--hantu mp-tombol-saring">
                Reset
            </a>
        @endif
    </form>

    {{-- Tabel Pengguna --}}
    @if ($daftarPengguna->isEmpty())
        <div class="ct-kartu mp-kosong">
            <svg class="mp-kosong__ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <h3 class="mp-kosong__judul">Tidak Ada Pengguna Ditemukan</h3>
            <p class="mp-kosong__teks">
                Tidak ada pengguna yang cocok dengan kata kunci atau filter pencarian itu.
            </p>
            <a href="{{ route('pengguna.index') }}" class="ct-tombol ct-tombol--utama">
                Bersihkan Pencarian
            </a>
        </div>
    @else
        <div class="ct-kartu mp-tabel-kartu">
            <table class="ct-tabel mp-tabel-penuh" aria-label="Daftar pengguna dan peran">
                <thead>
                    <tr>
                        <th scope="col" class="mp-kolom-id">ID</th>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Peran Akun</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="mp-kolom-tanggal">Terdaftar</th>
                        <th scope="col" class="mp-kolom-kanan">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarPengguna as $p)
                        @php $adalahSaya = (int) $p->id === (int) auth()->id(); @endphp
                        <tr class="{{ $adalahSaya ? 'mp-baris-saya' : '' }}">
                            <td data-label="ID" class="mp-sel-id">
                                #{{ $p->id }}
                            </td>
                            <td data-label="Pengguna">
                                <div class="mp-sel-pengguna">
                                    <div class="ct-avatar mp-mini-avatar" aria-hidden="true">
                                        {{ \Illuminate\Support\Str::upper(substr($p->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="mp-nama-pengguna">
                                            {{ $p->name }}
                                            @if ($adalahSaya)
                                                <span class="ct-pelat ct-pelat--aman mp-pelat-kamu">Kamu</span>
                                            @endif
                                        </div>
                                        <div class="mp-email-pengguna">{{ $p->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Peran">
                                @if ($adalahSaya)
                                    <span class="ct-pelat ct-pelat--aman mp-pelat-tebal">
                                        {{ ucfirst($p->role?->name ?? 'Administrator') }}
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('pengguna.peran', $p->id) }}" class="mp-form-sebaris">
                                        @csrf
                                        @method('PATCH')
                                        {{-- Memilih Administrator = serah terima: admin hanya satu, admin lama menjadi pengguna biasa --}}
                                        <label for="peran-pengguna-{{ $p->id }}" class="sr-only">Peran untuk {{ $p->name }}</label>
                                        <select id="peran-pengguna-{{ $p->id }}"
                                                name="role_id"
                                                class="ct-isian mp-select-peran"
                                                data-semula="{{ $p->role_id }}"
                                                onchange="if (this.selectedOptions[0].dataset.admin && !confirm('Serahkan peran administrator kepada {{ addslashes($p->name) }}? Akunmu akan menjadi pengguna biasa dan tidak bisa membuka panel admin lagi.')) { this.value = this.dataset.semula; return; } this.form.submit();">
                                            @php
                                                $opsiPeranBaris = $p->is_active ? ['administrator', 'pengguna'] : ['pengguna'];
                                            @endphp
                                            @foreach ($semuaPeran->whereIn('name', $opsiPeranBaris) as $peran)
                                                <option value="{{ $peran->id }}" {{ $p->role_id == $peran->id ? 'selected' : '' }} @if ($peran->name === 'administrator') data-admin="1" @endif>
                                                    {{ ucfirst($peran->name) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endif
                            </td>
                            <td data-label="Status">
                                @if ($p->is_active)
                                    <span class="ct-pelat ct-pelat--aman">Aktif</span>
                                @else
                                    <span class="ct-pelat ct-pelat--terlampaui">Nonaktif</span>
                                @endif
                            </td>
                            <td data-label="Terdaftar" class="mp-tanggal-daftar">
                                {{ $p->created_at ? $p->created_at->format('d M Y') : '-' }}
                            </td>
                            <td data-label="Aksi" class="mp-kolom-kanan">
                                @if ($adalahSaya)
                                    <span class="mp-akun-saat-ini">Akun Saat Ini</span>
                                @else
                                    <form method="POST" action="{{ route('pengguna.status', $p->id) }}" class="mp-form-sebaris" onsubmit="return confirm('Apakah kamu yakin ingin mengubah status akun {{ addslashes($p->name) }}?');">
                                        @csrf
                                        @method('PATCH')
                                        @if ($p->is_active)
                                            <button type="submit" class="ct-saklar-btn ct-saklar-btn--aktif" title="Nonaktifkan Akun">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit" class="ct-saklar-btn ct-saklar-btn--nonaktif" title="Aktifkan Kembali">
                                                Aktifkan
                                            </button>
                                        @endif
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Paginasi --}}
        <div class="mp-paginasi">
            {{ $daftarPengguna->links() }}
        </div>
    @endif
</div>

{{-- Modal Tambah Pengguna --}}
<dialog id="modal-tambah-pengguna" class="ct-latar-belakang hidden" hidden aria-labelledby="judul-modal-tambah">
    <div class="ct-modal mp-modal-kotak">
        <div class="ct-modal__kepala">
            <h3 id="judul-modal-tambah" class="ct-modal__judul">Tambah Akun Pengguna</h3>
            <button type="button" class="ct-modal__tutup" aria-label="Tutup dialog" onclick="tutupModal('modal-tambah-pengguna')">&times;</button>
        </div>
        <form method="POST" action="{{ route('pengguna.store') }}" id="form-tambah-pengguna">
            @csrf
            <div class="ct-modal__isi mp-modal-isi">
                <x-isian label="Nama Lengkap" nama="name" id="tambah-nama" :wajib="true" placeholder="Contoh: Budi Prasetyo" />
                <x-isian label="Surel / Email" nama="email" id="tambah-email" tipe="email" :wajib="true" placeholder="user@carbontrace.id" />
                <x-isian label="Kata Sandi Awal" nama="password" id="tambah-password" tipe="password" :wajib="true" placeholder="Minimal 8 karakter" />

                <div class="ct-isian-grup">
                    <label class="ct-label" for="tambah-peran">Peran Akun <span class="text-rose-500">*</span></label>
                    {{-- Administrator hanya satu, jadi akun baru selalu pengguna biasa --}}
                    <select id="tambah-peran" name="role_id" class="ct-isian" required>
                        @foreach ($semuaPeran->whereIn('name', ['pengguna']) as $peran)
                            <option value="{{ $peran->id }}">{{ ucfirst($peran->name) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="ct-modal__kaki">
                <button type="button" class="ct-tombol ct-tombol--sekunder" onclick="tutupModal('modal-tambah-pengguna')">Batal</button>
                <button type="submit" class="ct-tombol ct-tombol--utama" id="tombol-simpan-pengguna">Simpan Akun</button>
            </div>
        </form>
    </div>
</dialog>

<script>
    function bukaModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('hidden');
            modal.removeAttribute('hidden');
            modal.style.display = 'flex';
        }
    }

    function tutupModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('hidden');
            modal.setAttribute('hidden', '');
            modal.style.display = 'none';
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            tutupModal('modal-tambah-pengguna');
        }
    });

    const formTambah = document.getElementById('form-tambah-pengguna');
    if (formTambah) {
        formTambah.addEventListener('submit', function() {
            const btn = document.getElementById('tombol-simpan-pengguna');
            if (btn) {
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                btn.innerHTML = '<span class="ct-spinner" aria-hidden="true"></span><span>Menyimpan...</span>';
            }
        });
    }

    // Buka ulang modal Tambah Akun secara otomatis jika terdapat galat validasi
    document.addEventListener('DOMContentLoaded', function() {
        @if ($errors->hasAny(['name', 'email', 'password', 'role_id']))
            bukaModal('modal-tambah-pengguna');
        @endif
    });
</script>
@endsection
