{{-- PBI-13: tabel lencana di halaman Kelola Lencana, dipakai tab Tayang maupun Draf.
     Lencana bermusim yang musimnya sudah lewat tetap di tab-nya: kolom Musim memberi pelat
     "Musim selesai", dan tombol Ubah diganti "Perpanjang musim" karena syaratnya dibekukan.
     Dipanggil: @include('gamifikasi.manajemen-lencana-015._tabel-lencana-015', [
         'daftar' => $tayang, 'pengguna' => $pengguna]) --}}
<x-tabel :kepala="['Lencana', 'Syarat dan tahap', 'Musim', 'Pengguna', 'Status', 'Aksi']" class="ct-tabel-lencana">
    @foreach ($daftar as $lencana)
        @php
            $ringkas = $pengguna[$lencana->id] ?? ['meraih' => 0, 'menuju' => 0];
            $musimSelesai = $lencana->statusMusim() === 'selesai';
        @endphp
        <tr @class(['ct-tabel-lencana__baris--nonaktif' => ! $lencana->is_active]) data-menu-baris="{{ $lencana->name }}">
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
                @if ($musimSelesai)
                    <x-pelat varian="netral">Musim selesai</x-pelat>
                @else
                    <x-pelat :varian="$lencana->varianPelatMusim()">{{ $lencana->statusMusimTerbaca() }}</x-pelat>
                @endif
                @if ($lencana->bermusim())
                    <span class="ct-tantangan__kategori">{{ $lencana->musimTerbaca() }}</span>
                @endif
            </td>
            <td data-kolom="Pengguna">
                @include('gamifikasi.manajemen-lencana-015._sel-pengguna-015', ['lencana' => $lencana, 'ringkas' => $ringkas])
            </td>
            <td data-kolom="Status">
                {{-- Saklar tanpa tulisan: tab sudah menyebut statusnya. Keadaannya dibacakan lewat
                     aria-checked dan aria-label, dan title memberi keterangan saat kursor diarahkan. --}}
                <form method="POST" action="{{ route('lencana.status', $lencana) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" role="switch" class="ct-saklar"
                            data-menu-aksi="{{ $lencana->is_active ? 'Jadikan draf' : 'Tayangkan' }}"
                            aria-checked="{{ $lencana->is_active ? 'true' : 'false' }}"
                            aria-label="{{ $lencana->is_active ? 'Jadikan draf' : 'Tayangkan' }} {{ $lencana->name }}"
                            title="{{ $lencana->is_active ? 'Tayang. Klik untuk menjadikan draf' : 'Draf. Klik untuk menayangkan' }}">
                        <span class="ct-saklar__jalur" aria-hidden="true"><span class="ct-saklar__kenop"></span></span>
                    </button>
                </form>
            </td>
            <td data-kolom="Aksi">
                <div class="ct-tantangan__aksi">
                    @if ($musimSelesai)
                        <x-tombol varian="sekunder" data-menu-aksi="Perpanjang musim" data-buka-modal="modal-lencana-perpanjang-{{ $lencana->id }}">
                            Perpanjang musim
                        </x-tombol>
                    @else
                        <x-tombol varian="sekunder" data-menu-aksi="Ubah" data-buka-modal="modal-lencana-ubah-{{ $lencana->id }}">
                            Ubah
                        </x-tombol>
                    @endif

                    {{-- Lencana yang sudah diraih atau tahapnya sudah dicapai tidak bisa dihapus permanen. Tombolnya tetap
                         ada, berwarna kelabu, dan menjelaskan alasannya saat diklik, bukan hilang begitu saja. --}}
                    @if ($ringkas['meraih'] > 0 || $ringkas['menuju'] > 0)
                        @php
                            $alasan = $ringkas['meraih'] > 0
                                ? 'Sudah diraih '.$ringkas['meraih'].' pengguna'
                                : $ringkas['menuju'].' pengguna sudah mencapai tahapnya';
                            $saran = $lencana->is_active ? ', jadikan draf saja' : '. Lencana ini sudah berstatus draf';
                        @endphp
                        <x-tombol varian="sekunder" class="ct-aksi-terkunci" data-menu-aksi="Hapus (tidak bisa)"
                                  :data-hapus-nama="$lencana->name"
                                  :data-hapus-ditolak="$alasan.$saran.'. Lencana draf hilang dari galeri, tetapi tetap terlihat oleh yang sudah meraihnya.'"
                                  :title="$alasan.$saran">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                            Hapus
                        </x-tombol>
                    @else
                        <x-tombol varian="bahaya" data-menu-aksi="Hapus"
                                  :data-hapus-url="route('lencana.destroy', $lencana)"
                                  :data-hapus-nama="$lencana->name"
                                  data-hapus-akibat="Lencana ini dihapus permanen dan tidak bisa dikembalikan. Kalau hanya ingin menyembunyikannya, jadikan draf."
                                  title="Hapus lencana ini">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg>
                            Hapus
                        </x-tombol>
                    @endif
                </div>
            </td>
        </tr>
    @endforeach
</x-tabel>
