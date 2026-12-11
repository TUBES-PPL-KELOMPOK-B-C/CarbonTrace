@extends('layouts.aplikasi-111')

@section('judul', 'Tantangan Saya')

@push('aset')
    @vite(['resources/css/gamifikasi-015.css'])
    {{-- Tanpa JavaScript, batang kemajuan tidak pernah diisi dari API, jadi angka yang sudah
         dirender di server yang dipakai dan kerangka berdenyutnya disembunyikan. --}}
    <noscript>
        <style>
            [data-kemajuan-kerangka] { display: none !important; }
            [data-kemajuan-isi][hidden] { display: block !important; }
        </style>
    </noscript>
@endpush

@section('isi')
    <x-notifikasi />

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <p class="text-sm m-0" style="color: var(--ct-text-muted); max-width: 56ch;">
            Kemajuan dihitung ulang sekali sehari dari catatan aktivitasmu, jadi angka hari ini
            muncul setelah perhitungan malam berikutnya.
        </p>
        <x-tombol varian="sekunder" href="{{ route('ikut.daftar') }}">Cari Tantangan</x-tombol>
    </div>

    @if ($daftar->isEmpty())
        <x-kosong pesan="Kamu belum mengikuti tantangan"
                  subpesan="Ikut satu untuk mengubah kebiasaan dalam periode tertentu.">
            <x-slot:aksi>
                <x-tombol varian="utama" href="{{ route('ikut.daftar') }}">Cari Tantangan</x-tombol>
            </x-slot:aksi>
        </x-kosong>
    @else
        {{-- Tiga bagian, masing-masing dengan judulnya sendiri supaya pembaca layar bisa melompat
             antarbagian lewat daftar judul. Bagian Berjalan selalu tampil: kalau kosong, kalimatnya
             mengarahkan ke Cari Tantangan, bukan meninggalkan halaman yang dimulai dari Riwayat. --}}
        @php
            $bagianHalaman = [
                ['id' => 'berjalan', 'judul' => 'Berjalan', 'daftar' => $berjalan,
                 'kosong' => 'Tidak ada tantangan yang sedang berjalan. Cari satu untuk mulai mengurangi emisimu.'],
                ['id' => 'akan-datang', 'judul' => 'Akan Datang', 'daftar' => $akanDatang, 'kosong' => null],
                ['id' => 'riwayat', 'judul' => 'Riwayat', 'daftar' => $riwayat, 'kosong' => null],
            ];
        @endphp

        @foreach ($bagianHalaman as $bagian)
            @if ($bagian['daftar']->isNotEmpty() || $bagian['kosong'])
                <section class="ct-tantangan-bagian" aria-labelledby="bagian-{{ $bagian['id'] }}">
                    <h2 id="bagian-{{ $bagian['id'] }}" class="ct-tantangan-bagian__judul">
                        {{ $bagian['judul'] }}
                        <span class="ct-tantangan-bagian__jumlah">{{ $bagian['daftar']->count() }}</span>
                    </h2>

                    @if ($bagian['daftar']->isEmpty())
                        <p class="ct-catatan m-0">{{ $bagian['kosong'] }}</p>
                    @else
                        <ul class="ct-tantangan-kisi" role="list">
                            @foreach ($bagian['daftar'] as $ikut)
                                @include('gamifikasi.keikutsertaan-tantangan-015._kartu-tantangan-saya-015', [
                                    'ikut' => $ikut,
                                    'poinDiperoleh' => $poinDiperoleh->get($ikut->challenge_id),
                                    'baru' => $baruDiikuti !== null && (int) $baruDiikuti === (int) $ikut->challenge_id,
                                ])
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        @endforeach

        {{-- Modal konfirmasi mundur, satu per tantangan yang belum berakhir --}}
        @foreach ($daftar as $ikut)
            @if (in_array($ikut->tantangan->status(), ['berjalan', 'akan-datang'], true))
                <x-modal id="modal-mundur-{{ $ikut->tantangan->id }}" judul="Mundur dari tantangan?" :bahaya="true">
                    <p class="text-sm m-0" style="color: var(--ct-text-muted);">
                        Kamu akan keluar dari <strong>{{ $ikut->tantangan->title }}</strong>.
                        Poin yang sudah kamu peroleh tidak ditarik kembali, dan kamu masih boleh ikut
                        lagi nanti — hanya saja perhitungan kemajuanmu dimulai ulang dari saat itu.
                    </p>
                    <x-slot:tombol>
                        <x-tombol varian="hantu" onclick="document.getElementById('modal-mundur-{{ $ikut->tantangan->id }}').style.display='none'">
                            Batal
                        </x-tombol>
                        <form method="POST" action="{{ route('ikut.destroy', $ikut->tantangan) }}">
                            @csrf
                            @method('DELETE')
                            <x-tombol varian="bahaya" tipe="submit">Ya, mundur</x-tombol>
                        </form>
                    </x-slot:tombol>
                </x-modal>
            @endif
        @endforeach
    @endif

    <script>
        (function () {
            // Angka kemajuan diambil dari API supaya kartunya memakai hasil hitungan penjadwal,
            // sekaligus menghindari batang nol tampil sebagai "tidak ada kemajuan" saat memuat.
            function tampilkan(id) {
                var kerangka = document.querySelector('[data-kemajuan-kerangka="' + id + '"]');
                var isi = document.querySelector('[data-kemajuan-isi="' + id + '"]');
                if (kerangka) { kerangka.remove(); }
                if (isi) { isi.hidden = false; }
            }

            fetch('{{ route('ikut.progres') }}', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
                .then(function (jawaban) {
                    (jawaban.data || []).forEach(function (baris) {
                        var isi = document.querySelector('[data-kemajuan-isi="' + baris.tantangan_id + '"]');
                        if (isi) {
                            var batang = isi.querySelector('[data-batang-kini]');
                            var wadah = isi.querySelector('[role="progressbar"]');
                            if (batang && baris.rata_sekarang !== null && baris.garis_dasar !== null) {
                                var skala = Math.max(baris.garis_dasar, baris.rata_sekarang, 0.0001);
                                batang.style.width = (baris.rata_sekarang / skala * 100) + '%';
                            }
                            if (wadah) { wadah.setAttribute('aria-valuenow', baris.progres); }
                        }
                        tampilkan(baris.tantangan_id);
                    });
                })
                .catch(function () {
                    // API gagal: tetap tampilkan angka yang sudah dirender server, jangan biarkan
                    // kerangka berdenyut selamanya.
                })
                .finally(function () {
                    document.querySelectorAll('[data-kemajuan-isi]').forEach(function (isi) {
                        tampilkan(isi.dataset.kemajuanIsi);
                    });
                });

            // Kartu yang baru diikuti digulir ke layar, karena bisa saja jatuh di bawah kartu lain.
            // Pengguna yang memilih kurangi gerak tetap dibawa ke sana, hanya tanpa gulir halus.
            var kartuBaru = document.querySelector('[data-baru-diikuti]');
            if (kartuBaru) {
                var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                kartuBaru.scrollIntoView({ block: 'center', behavior: kurangiGerak ? 'auto' : 'smooth' });
            }

            // Modal mundur harus bisa dipakai hanya dengan papan ketik (README, aturan aksesibilitas 2):
            // fokus pindah ke dalam modal saat terbuka, Tab tidak keluar dari modal, Esc menutupnya,
            // dan fokus kembali ke tombol Mundur setelah modal tertutup.
            var modalTerbuka = null;
            var pemicu = null;

            function dapatDifokus(m) {
                return Array.prototype.filter.call(
                    m.querySelectorAll('button, [href], input, select, textarea'),
                    function (el) { return !el.disabled && el.offsetParent !== null; }
                );
            }

            function bukaModal(m, tombol) {
                pemicu = tombol;
                modalTerbuka = m;
                m.removeAttribute('hidden');
                m.classList.remove('hidden');
                m.style.display = 'flex';
                var daftar = dapatDifokus(m);
                if (daftar.length) { daftar[0].focus(); }
            }

            function tutupModal(m) {
                m.classList.add('hidden');
                m.setAttribute('hidden', '');
                m.style.display = 'none';
                modalTerbuka = null;
                if (pemicu) { pemicu.focus(); }
            }

            document.querySelectorAll('[data-buka-modal]').forEach(function (tombol) {
                tombol.addEventListener('click', function () {
                    var m = document.getElementById(tombol.dataset.bukaModal);
                    if (m) { bukaModal(m, tombol); }
                });
            });

            // Tombol silang, Batal, dan klik latar sudah menyembunyikan modal lewat komponen
            // bersama x-modal; di sini fokusnya saja yang dikembalikan ke tombol Mundur.
            document.querySelectorAll('[id^="modal-mundur-"]').forEach(function (m) {
                m.addEventListener('click', function (e) {
                    var tombol = e.target.closest('button');
                    if (e.target === m || (tombol && tombol.type !== 'submit')) { tutupModal(m); }
                });
            });

            document.addEventListener('keydown', function (e) {
                if (!modalTerbuka) { return; }
                if (e.key === 'Escape') {
                    e.preventDefault();
                    tutupModal(modalTerbuka);
                    return;
                }
                if (e.key !== 'Tab') { return; }
                var daftar = dapatDifokus(modalTerbuka);
                if (!daftar.length) { return; }
                var pertama = daftar[0];
                var terakhir = daftar[daftar.length - 1];
                if (e.shiftKey && document.activeElement === pertama) {
                    e.preventDefault();
                    terakhir.focus();
                } else if (!e.shiftKey && document.activeElement === terakhir) {
                    e.preventDefault();
                    pertama.focus();
                }
            });
        })();
    </script>
@endsection
