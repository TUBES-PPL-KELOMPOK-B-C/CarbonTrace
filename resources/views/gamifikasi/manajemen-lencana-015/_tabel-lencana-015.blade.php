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
                        <x-tombol varian="sekunder" data-buka-modal="modal-lencana-perpanjang-{{ $lencana->id }}">
                            Perpanjang musim
                        </x-tombol>
                    @else
                        <x-tombol varian="sekunder" data-buka-modal="modal-lencana-ubah-{{ $lencana->id }}">
                            Ubah
                        </x-tombol>
                    @endif

                    {{-- Lencana yang sudah diraih atau tahapnya sudah dicapai tidak bisa dihapus permanen. Tombolnya tetap
                         ada supaya admin melihat alasannya, bukan hilang tanpa penjelasan. --}}
                    <form method="POST" action="{{ route('lencana.destroy', $lencana) }}"
                          data-konfirmasi="Hapus lencana {{ $lencana->name }} secara permanen?">
                        @csrf
                        @method('DELETE')
                        <x-tombol varian="bahaya" tipe="submit"
                                  title="{{ $ringkas['meraih'] > 0
                                      ? 'Sudah diraih '.$ringkas['meraih'].' pengguna, jadikan draf saja'
                                      : ($ringkas['menuju'] > 0
                                          ? $ringkas['menuju'].' pengguna sudah mencapai tahapnya, jadikan draf saja'
                                          : 'Hapus lencana ini') }}">
                            Hapus
                        </x-tombol>
                    </form>
                </div>
            </td>
        </tr>
    @endforeach
</x-tabel>
