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
        <ul class="ct-tantangan-kisi" role="list">
            @foreach ($daftar as $ikut)
                @php
                    $tantangan = $ikut->tantangan;
                    $persen = (float) $ikut->progress;
                    $target = (float) $tantangan->reduction_target;
                    $statusTantangan = $tantangan->status();
                    // Mundur boleh selama periodenya belum lewat, termasuk sebelum hari H —
                    // orang yang salah klik tidak harus menunggu tantangannya mulai.
                    $bolehMundur = in_array($statusTantangan, ['berjalan', 'akan-datang'], true);
                    $sisaHari = (int) \App\Models\Challenge015::hariIni()->diffInDays(
                        \Carbon\CarbonImmutable::parse($tantangan->end_date->toDateString()), false);
                @endphp

                <li>
                    <x-kartu class="ct-tantangan-kartu">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="ct-kartu__judul mb-1">{{ $tantangan->title }}</h3>
                                <p class="ct-tantangan__kategori m-0">{{ $tantangan->kategori->name ?? 'Kategori kosong' }}</p>
                            </div>
                            @if ($statusTantangan === 'akan-datang' || $tantangan->ditutup())
                                <x-pelat :varian="$tantangan->varianPelat()">{{ $tantangan->statusTerbaca() }}</x-pelat>
                            @else
                                <x-pelat :varian="match ($ikut->status) {
                                    'selesai' => 'aman',
                                    'gagal' => 'terlampaui',
                                    default => 'hampir',
                                }">
                                    {{ \Illuminate\Support\Str::ucfirst($ikut->status === 'berjalan' ? 'Berjalan' : $ikut->status) }}
                                </x-pelat>
                            @endif
                        </div>

                        {{-- Keadaan memuat: kerangka berdenyut, bukan batang nol. Batang nol akan
                             terbaca sebagai "belum ada kemajuan", padahal angkanya belum tiba. --}}
                        <div class="mt-4" data-kemajuan-kerangka="{{ $tantangan->id }}" aria-hidden="true">
                            <div class="ct-kerangka h-2 w-full"></div>
                            <div class="ct-kerangka h-3 w-1/2 mt-2"></div>
                        </div>

                        <div class="mt-4" data-kemajuan-isi="{{ $tantangan->id }}" hidden>
                            <div class="ct-kemajuan"
                                 role="progressbar"
                                 aria-valuenow="{{ round($persen, 1) }}"
                                 aria-valuemin="0"
                                 aria-valuemax="100"
                                 aria-label="Kemajuan {{ $tantangan->title }}">
                                <span class="ct-kemajuan__batang" style="width: {{ min(100, max(0, $persen)) }}%"></span>
                            </div>

                            {{-- Padanan teks batang kemajuan, wajib ada (README bagian Aksesibilitas). --}}
                            <p class="ct-kemajuan__teks">
                                <strong>{{ $ikut->kemajuanTerbaca() }}</strong> turun dari kebiasaanmu
                                sebelum ikut, target {{ $tantangan->targetTerbaca() }}.
                            </p>
                        </div>

                        <dl class="ct-tantangan-rincian">
                            {{-- Angka tersimpan hasil penjadwal. Null berarti belum dihitung, bukan
                                 nol emisi, jadi barisnya tidak ditampilkan sama sekali. --}}
                            @if ($ikut->baseline_emission !== null)
                                <div>
                                    <dt>Sebelum ikut</dt>
                                    <dd>
                                        {{ \App\Models\ChallengeUser015::emisiTerbaca($ikut->baseline_emission) }}/hari
                                        @if ($ikut->baseline_is_fallback)
                                            <span class="ct-catatan block">Perkiraan dari rata-rata pengguna lain, karena kamu belum punya catatan sebelum ikut.</span>
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt>Sekarang</dt>
                                    <dd>
                                        {{ $ikut->current_avg === null
                                            ? 'Belum ada catatan'
                                            : \App\Models\ChallengeUser015::emisiTerbaca($ikut->current_avg).'/hari' }}
                                    </dd>
                                </div>
                            @endif
                            <div>
                                <dt>Periode</dt>
                                <dd>{{ $tantangan->periodeTerbaca() }}</dd>
                            </div>
                            <div>
                                <dt>Poin hadiah</dt>
                                <dd>{{ number_format($tantangan->reward_points, 0, ',', '.') }}</dd>
                            </div>
                        </dl>

                        @if ($statusTantangan === 'berjalan')
                            <p class="ct-sisa-waktu @if ($sisaHari < 3) ct-sisa-waktu--mendesak @endif">
                                {{ $sisaHari === 0 ? 'Hari terakhir' : 'Sisa '.$sisaHari.' hari' }}
                            </p>
                        @elseif ($statusTantangan === 'akan-datang')
                            <p class="ct-sisa-waktu">
                                {{ $tantangan->sisaHariMulai() === 1 ? 'Mulai besok' : 'Mulai dalam '.$tantangan->sisaHariMulai().' hari' }}
                            </p>
                        @elseif ($tantangan->ditutup())
                            <p class="ct-sisa-waktu">
                                Dibatalkan admin. Kemajuan berhenti di {{ $ikut->kemajuanTerbaca() }} dan tidak dinilai;
                                poin yang sudah kamu peroleh tetap milikmu.
                            </p>
                        @elseif ($ikut->status === 'selesai')
                            <p class="ct-sisa-waktu">Selesai, target tercapai. Poin hadiah sudah masuk.</p>
                        @else
                            <p class="ct-sisa-waktu">Periode berakhir, kemajuan berhenti di {{ $ikut->kemajuanTerbaca() }}.</p>
                        @endif

                        @if ($persen < $target && $statusTantangan === 'berjalan')
                            <p class="ct-catatan">
                                Belum sampai target. Kemajuan ikut terbaca nol kalau tidak ada aktivitas
                                yang dicatat — tanpa catatan, penurunanmu tidak bisa dibuktikan.
                            </p>
                        @endif

                        @if ($bolehMundur)
                            <div class="ct-tantangan-kartu__aksi">
                                <x-tombol varian="hantu" data-buka-modal="modal-mundur-{{ $tantangan->id }}">
                                    Mundur
                                </x-tombol>
                            </div>
                        @endif
                    </x-kartu>
                </li>
            @endforeach
        </ul>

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
                            var batang = isi.querySelector('.ct-kemajuan__batang');
                            var wadah = isi.querySelector('[role="progressbar"]');
                            if (batang) { batang.style.width = Math.min(100, Math.max(0, baris.progres)) + '%'; }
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
