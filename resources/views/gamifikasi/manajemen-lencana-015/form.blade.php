{{-- PBI-13: isian formulir lencana, dipakai modal tambah maupun modal ubah.
     $lencana null berarti modal tambah. $modalId dipakai supaya modal yang sama terbuka lagi
     kalau validasinya gagal. $tahapTerkunci true kalau sudah ada pengguna yang mencapai tahap
     lencana ini: angka dan jumlah tahapnya tidak bisa diubah lagi, logamnya masih bisa.
     Dipanggil: @include('gamifikasi.manajemen-lencana-015.form', [
         'lencana' => null, 'jenis' => $jenis, 'modalId' => 'modal-lencana-tambah']) --}}
@php
    use App\Models\Badge015;
    use App\Models\BadgeMilestone015;

    $lencana = $lencana ?? null;
    $jenis = $jenis ?? [];
    $modalId = $modalId ?? '';
    $tahapTerkunci = $tahapTerkunci ?? false;
    $awalan = $lencana ? 'ubah-'.$lencana->id.'-' : 'tambah-';
    $ikonPilihan = ['bintang', 'piala', 'mahkota', 'api', 'kalender', 'buku', 'kotak', 'jejak', 'bumi', 'roket'];

    // Isian lama (old) hanya dipakai di modal yang tadi dikirim, supaya modal lain tidak ikut terisi.
    $dariKiriman = old('_modal') === $modalId;
    $lama = fn (string $kunci, $bawaan) => $dariKiriman ? old($kunci, $bawaan) : $bawaan;

    // Nilai desimal ditampilkan tanpa angka nol di belakang koma: 1000 bukan 1000,0000.
    $angka = fn ($nilai) => $nilai === null || $nilai === ''
        ? ''
        : (is_numeric($nilai) ? rtrim(rtrim(number_format((float) $nilai, 4, ',', ''), '0'), ',') : $nilai);

    // Lencana baru mulai dengan tiga tahap kosong berwarna perunggu, perak, emas.
    $tahapAwal = $lencana
        ? $lencana->tahapan()
        : array_map(fn ($logam) => ['ambang' => '', 'logam' => $logam], array_slice(Badge015::LOGAM_BAWAAN, 0, 3));
    $daftarTahap = array_values($lama('tiers', $tahapAwal));
    $contohAngka = ['300', '500', '1000', '2000', '5000'];

    $jenisDipilih = $lama('type', $lencana?->type ?? 'poin');
    $masa = $lama('masa', $lencana?->bermusim() ? 'bermusim' : 'permanen');
    $bingkaiDipilih = (string) $lama('frame_style', $lencana?->frame_style ?? '');
    $tayang = (string) $lama('is_active', ($lencana?->is_active ?? true) ? '1' : '0');
    $logamAkhir = end($daftarTahap)['logam'] ?? 'emas';
@endphp

<input type="hidden" name="_modal" value="{{ $modalId }}">

{{-- Modal dibuat melebar (persegi panjang horizontal): kolom kiri isi dan aturan lencana (nama,
     syarat, tahap, musim); kolom kanan rupa dan hadiahnya (medali, bingkai, status tayang). Di layar
     sempit kedua kolom ditumpuk. --}}
<div class="ct-lencana-formulir">
<div class="ct-lencana-formulir__kolom space-y-4">
    <x-isian label="Nama lencana" nama="name" :id="$awalan.'name'" wajib
             :nilai="$lencana?->name" placeholder="Tujuh Hari Lurus" maxlength="80" />

    <x-isian label="Keterangan" nama="description" tipe="textarea" :id="$awalan.'description'"
             :nilai="$lencana?->description" rows="2"
             placeholder="Catat aktivitas tujuh hari berturut-turut." maxlength="500" />

    {{-- Jenis syarat: kartu radio, kelima pilihan langsung terlihat. --}}
    <fieldset class="ct-pilihan" id="{{ $awalan }}type" data-pilihan-jenis
              aria-describedby="{{ $awalan }}type-satuan"
              @error('type') aria-invalid="true" @enderror>
        <legend class="ct-label">Jenis syarat <span class="text-rose-500">*</span></legend>
        <div class="ct-opsi-baris">
            @foreach ($jenis as $kunci => $satuan)
                <label class="ct-opsi" for="{{ $awalan }}type-{{ $kunci }}">
                    <input type="radio" name="type" value="{{ $kunci }}" id="{{ $awalan }}type-{{ $kunci }}"
                           data-satuan="{{ $satuan }}" data-satuan-singkat="{{ Badge015::SATUAN_SINGKAT[$kunci] ?? $kunci }}" required
                           @checked($jenisDipilih === $kunci)>
                    <span class="ct-opsi__kartu">
                        <span class="ct-opsi__satuan" aria-hidden="true">{{ Badge015::SATUAN_SINGKAT[$kunci] ?? $kunci }}</span>
                        <span class="ct-opsi__label">{{ ucfirst($kunci) }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <p class="ct-pilihan__satuan" id="{{ $awalan }}type-satuan" data-satuan-jenis aria-live="polite">
            Diukur dalam {{ $jenis[$jenisDipilih] ?? 'poin' }}.
        </p>
        @error('type')
            <span class="ct-galat" role="alert">{{ $message }}</span>
        @enderror
    </fieldset>

    {{-- Tahap: admin memecah syarat menjadi 1-5 tahap, masing-masing dengan angka dan warna logam.
         Tahap terakhir adalah syarat penuh lencana. Baris baru dibuat JavaScript dari <template>. --}}
    <fieldset class="ct-pilihan ct-tahap" id="{{ $awalan }}tiers" data-tahap
              data-maks="{{ Badge015::MAKS_TAHAP }}" data-awalan="{{ $awalan }}"
              aria-describedby="{{ $awalan }}tiers-petunjuk"
              @if ($tahapTerkunci) data-terkunci @endif
              @if ($errors->has('tiers') && $dariKiriman) aria-invalid="true" @endif>
        <legend class="ct-label">Tahap dan warna logam <span class="text-rose-500">*</span></legend>
        <p class="ct-tahap__petunjuk" id="{{ $awalan }}tiers-petunjuk">
            @if ($tahapTerkunci)
                Sudah ada pengguna yang mencapai tahap lencana ini, jadi angka dan jumlah tahapnya dikunci.
                Warna logamnya masih bisa diganti.
            @else
                Pecah syaratnya menjadi tahap kecil. Tahap terakhir adalah syarat penuh lencana, dan medali
                pengguna berganti warna setiap naik tahap.
            @endif
        </p>

        <ol class="ct-tahap__daftar" role="list" data-tahap-daftar>
            @foreach ($daftarTahap as $i => $baris)
                @include('gamifikasi.manajemen-lencana-015._baris-tahap-015', [
                    'awalan' => $awalan,
                    'nomor' => $i,
                    'ambang' => $angka($baris['ambang'] ?? ''),
                    'logam' => $baris['logam'] ?? (Badge015::LOGAM_BAWAAN[$i] ?? 'emas'),
                    'contoh' => $contohAngka[$i] ?? '',
                    'satuan' => Badge015::SATUAN_SINGKAT[$jenisDipilih] ?? $jenisDipilih,
                    'terkunci' => $tahapTerkunci,
                    'galatAmbang' => $dariKiriman ? $errors->first('tiers.'.$i.'.ambang') : null,
                    'galatLogam' => $dariKiriman ? $errors->first('tiers.'.$i.'.logam') : null,
                ])
            @endforeach
        </ol>

        <template data-tahap-templat>
            @include('gamifikasi.manajemen-lencana-015._baris-tahap-015', [
                'awalan' => $awalan,
                'nomor' => '__N__',
                'ambang' => '',
                'logam' => 'emas',
                'contoh' => '',
                'satuan' => Badge015::SATUAN_SINGKAT[$jenisDipilih] ?? $jenisDipilih,
                'terkunci' => false,
                'galatAmbang' => null,
                'galatLogam' => null,
            ])
        </template>

        @unless ($tahapTerkunci)
            <div class="ct-tahap__aksi">
                <button type="button" class="ct-tombol-garis" data-tambah-tahap>+ Tambah tahap</button>
                <button type="button" class="ct-tombol-garis" data-bagi-otomatis
                        title="Isi angka tahap terakhir dulu, lalu tahap sebelumnya dibagi rata">
                    Bagi otomatis
                </button>
            </div>
        @endunless

        <p class="ct-pratinjau-tahap" data-ringkas-tahap aria-live="polite"
           data-poin-tahap="{{ BadgeMilestone015::POIN_TAHAP }}">
            {{ $lencana ? 'Syarat penuh '.$lencana->syaratTerbaca().'.' : 'Isi angka tahap terakhir sebagai syarat penuh lencana.' }}
        </p>

        @if ($dariKiriman && $errors->has('tiers'))
            <span class="ct-galat" role="alert">{{ $errors->first('tiers') }}</span>
        @endif
    </fieldset>

    {{-- Musim: dua tombol, bukan tanggal yang dikosongkan. Tanggal hanya muncul untuk Bermusim. --}}
    <fieldset class="ct-pilihan ct-musim-isian" data-masa>
        <legend class="ct-label">Masa berlaku</legend>
        <div class="ct-segmen" role="radiogroup" aria-label="Masa berlaku">
            <label class="ct-segmen__pilih" for="{{ $awalan }}masa-permanen">
                <input type="radio" name="masa" value="permanen" id="{{ $awalan }}masa-permanen" @checked($masa === 'permanen')>
                <span><strong>Permanen</strong><small>Bisa diraih kapan saja</small></span>
            </label>
            <label class="ct-segmen__pilih" for="{{ $awalan }}masa-bermusim">
                <input type="radio" name="masa" value="bermusim" id="{{ $awalan }}masa-bermusim" @checked($masa === 'bermusim')>
                <span><strong>Bermusim</strong><small>Hanya selama tanggal tertentu</small></span>
            </label>
        </div>
        <div class="ct-musim-isian__tanggal" data-masa-tanggal>
            <p class="ct-musim-isian__petunjuk">
                Berlaku otomatis untuk semua pengguna selama musim, tanpa perlu ikut. Kemajuan dihitung dari aktivitas di dalam musim saja.
            </p>
            <div class="ct-musim-isian__baris">
                <x-isian label="Mulai" nama="starts_at" tipe="date" :id="$awalan.'starts_at'"
                         :nilai="$lencana?->starts_at?->toDateString()" />
                <x-isian label="Selesai" nama="ends_at" tipe="date" :id="$awalan.'ends_at'"
                         :nilai="$lencana?->ends_at?->toDateString()" />
            </div>
        </div>
    </fieldset>
</div>

<div class="ct-lencana-formulir__kolom space-y-4">
    {{-- Pratinjau: medali penuh besar, lalu deretan medali per tahap. Diperbarui JavaScript setiap
         kali bentuk, ikon, angka, atau logam tahap berubah. --}}
    <div class="ct-pratinjau-medali" data-pratinjau-medali>
        @include('gamifikasi.manajemen-lencana-015._medali-015', [
            'lencana' => $lencana ?? new Badge015(['shape' => Badge015::bentukUntukJenis($jenisDipilih), 'metal' => $logamAkhir, 'icon' => 'bintang']),
            'ukuran' => 'besar',
        ])
        <div class="ct-pratinjau-medali__isi">
            <p class="ct-pratinjau-medali__teks">Rupa medali di galeri pengguna, dari tahap pertama sampai penuh.</p>
            <ol class="ct-pratinjau-medali__tahap" role="list" data-pratinjau-tahap-medali aria-hidden="true"></ol>
        </div>
    </div>

    <fieldset class="ct-pilihan" id="{{ $awalan }}shape" @error('shape') aria-invalid="true" @enderror>
        <legend class="ct-label">Bentuk medali</legend>
        <div class="ct-opsi-baris">
            @foreach (Badge015::BENTUK as $kunci => $label)
                <label class="ct-opsi" for="{{ $awalan }}shape-{{ $kunci }}">
                    <input type="radio" name="shape" value="{{ $kunci }}" id="{{ $awalan }}shape-{{ $kunci }}"
                           @checked($lama('shape', $lencana?->shape ?? Badge015::bentukUntukJenis($jenisDipilih)) === $kunci)>
                    <span class="ct-opsi__kartu">
                        @include('gamifikasi.manajemen-lencana-015._medali-015', [
                            'lencana' => new Badge015(['shape' => $kunci, 'metal' => 'perak']),
                            'ukuran' => 'kecil', 'tanpaIkon' => true,
                        ])
                        <span class="ct-opsi__label">{{ $label }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('shape')
            <span class="ct-galat" role="alert">{{ $message }}</span>
        @enderror
    </fieldset>

    {{-- Ikon sebagai kisi medali: admin memilih gambarnya, bukan membaca namanya. Namanya tetap
         dibacakan pembaca layar lewat aria-label. --}}
    <fieldset class="ct-pilihan" id="{{ $awalan }}icon" @error('icon') aria-invalid="true" @enderror>
        <legend class="ct-label">Ikon <span class="text-rose-500">*</span></legend>
        <div class="ct-pilihan__ikon">
            @foreach ($ikonPilihan as $ikon)
                <label class="ct-pil-ikon" for="{{ $awalan }}icon-{{ $ikon }}" title="{{ ucfirst($ikon) }}">
                    <input type="radio" name="icon" value="{{ $ikon }}" id="{{ $awalan }}icon-{{ $ikon }}"
                           aria-label="{{ ucfirst($ikon) }}" required
                           @checked($lama('icon', $lencana?->icon ?? 'bintang') === $ikon)>
                    <span class="ct-pil-ikon__medali" aria-hidden="true">
                        @include('gamifikasi.manajemen-lencana-015._ikon-lencana-015', ['nama' => $ikon])
                    </span>
                </label>
            @endforeach
        </div>
        @error('icon')
            <span class="ct-galat" role="alert">{{ $message }}</span>
        @enderror
    </fieldset>

    {{-- Bingkai profil: bingkai avatar bergaya game berwarna logam tahap terakhir, jadi kartu contoh
         ikut berganti warna saat logam itu diubah. Template musiman (Mesir) punya palet dan ornamen
         sendiri dan hanya sah untuk lencana bermusim. --}}
    <fieldset class="ct-pilihan" id="{{ $awalan }}frame_style" data-pilihan-bingkai
              aria-describedby="{{ $awalan }}frame_style-petunjuk"
              @error('frame_style') aria-invalid="true" @enderror>
        <legend class="ct-label">Bingkai profil untuk peraih</legend>
        <p class="ct-tahap__petunjuk" id="{{ $awalan }}frame_style-petunjuk">
            Diberikan saat tahap terakhir tercapai. Peraih bisa memasangnya di foto profil.
        </p>
        <div class="ct-opsi-baris ct-opsi-baris--bingkai">
            <label class="ct-opsi" for="{{ $awalan }}frame_style-tanpa">
                <input type="radio" name="frame_style" value="" id="{{ $awalan }}frame_style-tanpa"
                       @checked($bingkaiDipilih === '')>
                <span class="ct-opsi__kartu">
                    <span class="ct-opsi__avatar ct-opsi__avatar--polos" aria-hidden="true">A</span>
                    <span class="ct-opsi__label">Tanpa</span>
                </span>
            </label>
            @foreach (Badge015::BINGKAI as $kunci => $label)
                <label class="ct-opsi" for="{{ $awalan }}frame_style-{{ $kunci }}">
                    <input type="radio" name="frame_style" value="{{ $kunci }}" id="{{ $awalan }}frame_style-{{ $kunci }}"
                           @checked($bingkaiDipilih === $kunci)>
                    <span class="ct-opsi__kartu">
                        <span class="ct-bingkai ct-bingkai--sedang ct-bingkai--{{ $kunci }} ct-bingkai--{{ $logamAkhir }}"
                              data-contoh-bingkai aria-hidden="true">
                            <span class="ct-opsi__avatar">A</span>
                            @include('gamifikasi.manajemen-lencana-015._bingkai-svg-015', ['gaya' => $kunci])
                        </span>
                        <span class="ct-opsi__label">{{ $label }}@if (Badge015::bingkaiMusiman($kunci)) <span class="ct-opsi__catatan">musiman</span>@endif</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('frame_style')
            <span class="ct-galat" role="alert">{{ $message }}</span>
        @enderror
    </fieldset>

    {{-- Status tayang: dua tombol dengan penjelasan, menggantikan centang "aktif". --}}
    <fieldset class="ct-pilihan" aria-describedby="{{ $awalan }}is_active-petunjuk">
        <legend class="ct-label">Status</legend>
        <div class="ct-segmen" role="radiogroup" aria-label="Status lencana">
            <label class="ct-segmen__pilih" for="{{ $awalan }}is_active-1">
                <input type="radio" name="is_active" value="1" id="{{ $awalan }}is_active-1" @checked($tayang === '1')>
                <span><strong>Tayang</strong><small>Muncul di galeri dan bisa diraih</small></span>
            </label>
            <label class="ct-segmen__pilih" for="{{ $awalan }}is_active-0">
                <input type="radio" name="is_active" value="0" id="{{ $awalan }}is_active-0" @checked($tayang === '0')>
                <span><strong>Draf</strong><small>Disembunyikan dulu dari pengguna</small></span>
            </label>
        </div>
        <p class="ct-tahap__petunjuk" id="{{ $awalan }}is_active-petunjuk">
            Pengguna yang sudah meraih lencana draf tetap melihatnya di galeri mereka.
        </p>
    </fieldset>
</div>
</div>
