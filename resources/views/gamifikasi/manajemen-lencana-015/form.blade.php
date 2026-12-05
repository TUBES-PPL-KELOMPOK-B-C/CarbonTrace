{{-- PBI-13: isian formulir lencana, dipakai modal tambah maupun modal ubah.
     $lencana null berarti modal tambah. $modalId dipakai supaya modal yang sama terbuka lagi
     kalau validasinya gagal.
     Dipanggil: @include('gamifikasi.manajemen-lencana-015.form', [
         'lencana' => null, 'jenis' => $jenis, 'modalId' => 'modal-lencana-tambah']) --}}
@php
    $lencana = $lencana ?? null;
    $jenis = $jenis ?? [];
    $modalId = $modalId ?? '';
    $awalan = $lencana ? 'ubah-'.$lencana->id.'-' : 'tambah-';
    $ikonPilihan = ['bintang', 'piala', 'mahkota', 'api', 'kalender', 'buku', 'kotak', 'jejak', 'bumi', 'roket'];
    // Nilai desimal ditampilkan tanpa angka nol di belakang koma: 1000 bukan 1000,0000.
    $nilaiSyarat = $lencana
        ? rtrim(rtrim(number_format((float) $lencana->required_value, 4, ',', ''), '0'), ',')
        : null;
@endphp

<input type="hidden" name="_modal" value="{{ $modalId }}">

{{-- Modal dibuat melebar (persegi panjang horizontal): kolom kiri isian teks, syarat, dan musim;
     kolom kanan pratinjau dan rupa medali. Di layar sempit kedua kolom ditumpuk. --}}
<div class="ct-lencana-formulir">
<div class="ct-lencana-formulir__kolom space-y-4">
    <x-isian label="Nama lencana" nama="name" :id="$awalan.'name'" wajib
             :nilai="$lencana?->name" placeholder="Tujuh Hari Lurus" maxlength="80" />

    <x-isian label="Keterangan" nama="description" tipe="textarea" :id="$awalan.'description'"
             :nilai="$lencana?->description" rows="2"
             placeholder="Catat aktivitas tujuh hari berturut-turut." maxlength="500" />

    {{-- Jenis syarat sebagai pil radio, bukan <select>: kelima pilihan langsung terlihat dan
         daftar pilihan bawaan peramban (kotak bersudut tajam yang tidak bisa diberi gaya) tidak
         muncul. Satuannya disebut di bawah pil yang terpilih. --}}
    <fieldset class="ct-pilihan" id="{{ $awalan }}type" data-pilihan-jenis
              aria-describedby="{{ $awalan }}type-satuan"
              @error('type') aria-invalid="true" @enderror>
        <legend class="ct-label">Jenis syarat <span class="text-rose-500">*</span></legend>
        <div class="ct-opsi-baris">
            @foreach ($jenis as $kunci => $satuan)
                <label class="ct-opsi" for="{{ $awalan }}type-{{ $kunci }}">
                    <input type="radio" name="type" value="{{ $kunci }}" id="{{ $awalan }}type-{{ $kunci }}"
                           data-satuan="{{ $satuan }}" required
                           @checked(old('type', $lencana?->type ?? 'poin') === $kunci)>
                    <span class="ct-opsi__kartu">
                        <span class="ct-opsi__satuan" aria-hidden="true">{{ \App\Models\Badge015::SATUAN_SINGKAT[$kunci] ?? $kunci }}</span>
                        <span class="ct-opsi__label">{{ ucfirst($kunci) }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <p class="ct-pilihan__satuan" id="{{ $awalan }}type-satuan" data-satuan-jenis aria-live="polite">
            Diukur dalam {{ $jenis[old('type', $lencana?->type ?? 'poin')] ?? 'poin' }}.
        </p>
        @error('type')
            <span class="ct-galat" role="alert">{{ $message }}</span>
        @enderror
    </fieldset>

    <x-isian label="Angka syarat" nama="required_value" :id="$awalan.'required_value'" wajib
             :nilai="$nilaiSyarat" placeholder="1000" inputmode="decimal" />

    {{-- Pratinjau tahap: dihitung ulang di peramban setiap kali jenis atau angka syarat diubah,
         dengan rumus yang sama dengan Badge015::ambangTahap(). --}}
    <p class="ct-pratinjau-tahap" data-pratinjau-tahap aria-live="polite"
       data-jenis="#{{ $awalan }}type" data-syarat="#{{ $awalan }}required_value">
        {{ $lencana ? 'Dibagi menjadi tahap '.$lencana->tahapTerbaca().'.' : 'Isi angka syarat untuk melihat pembagian tahapnya.' }}
    </p>

    {{-- Musim berlaku: kosongkan keduanya untuk lencana permanen. Lencana bermusim hanya bisa
         diraih selama musimnya berjalan, dan kemajuannya dihitung di dalam musim itu saja. --}}
    <fieldset class="ct-musim-isian" aria-describedby="{{ $awalan }}musim-petunjuk">
        <legend class="ct-label">Musim berlaku</legend>
        <p id="{{ $awalan }}musim-petunjuk" class="ct-musim-isian__petunjuk">
            Kosongkan keduanya untuk lencana permanen.
        </p>
        <div class="ct-musim-isian__baris">
            <x-isian label="Mulai" nama="starts_at" tipe="date" :id="$awalan.'starts_at'"
                     :nilai="$lencana?->starts_at?->toDateString()" />
            <x-isian label="Selesai" nama="ends_at" tipe="date" :id="$awalan.'ends_at'"
                     :nilai="$lencana?->ends_at?->toDateString()" />
        </div>
    </fieldset>

</div>

<div class="ct-lencana-formulir__kolom space-y-4">
    {{-- Pratinjau medali: kelasnya diganti JavaScript setiap kali bentuk, logam, atau ikon dipilih. --}}
    <div class="ct-pratinjau-medali" data-pratinjau-medali>
        @include('gamifikasi.manajemen-lencana-015._medali-015', [
            'lencana' => $lencana ?? new \App\Models\Badge015(['shape' => 'bulat', 'metal' => 'zamrud', 'icon' => 'bintang']),
            'ukuran' => 'besar',
        ])
        <p class="ct-pratinjau-medali__teks">Rupa medali di galeri pengguna.</p>
    </div>

    {{-- Bentuk dan logam medali: kartu horizontal, masing-masing dengan contoh medali mini. --}}
    <fieldset class="ct-pilihan" id="{{ $awalan }}shape" @error('shape') aria-invalid="true" @enderror>
        <legend class="ct-label">Bentuk medali</legend>
        <div class="ct-opsi-baris">
            @foreach (\App\Models\Badge015::BENTUK as $kunci => $label)
                <label class="ct-opsi" for="{{ $awalan }}shape-{{ $kunci }}">
                    <input type="radio" name="shape" value="{{ $kunci }}" id="{{ $awalan }}shape-{{ $kunci }}"
                           @checked(old('shape', $lencana?->shape ?? 'bulat') === $kunci)>
                    <span class="ct-opsi__kartu">
                        @include('gamifikasi.manajemen-lencana-015._medali-015', [
                            'lencana' => new \App\Models\Badge015(['shape' => $kunci, 'metal' => 'perak', 'icon' => 'bintang']),
                            'ukuran' => 'mikro',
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

    <fieldset class="ct-pilihan" id="{{ $awalan }}metal" @error('metal') aria-invalid="true" @enderror>
        <legend class="ct-label">Warna logam</legend>
        <div class="ct-opsi-baris">
            @foreach (\App\Models\Badge015::LOGAM as $kunci => $label)
                <label class="ct-opsi" for="{{ $awalan }}metal-{{ $kunci }}">
                    <input type="radio" name="metal" value="{{ $kunci }}" id="{{ $awalan }}metal-{{ $kunci }}"
                           @checked(old('metal', $lencana?->metal ?? 'zamrud') === $kunci)>
                    <span class="ct-opsi__kartu">
                        <span class="ct-opsi__logam ct-medali--{{ $kunci }}" aria-hidden="true"></span>
                        <span class="ct-opsi__label">{{ $label }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('metal')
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
                           @checked(old('icon', $lencana?->icon ?? 'bintang') === $ikon)>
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

    <label class="flex items-start gap-2 text-sm" for="{{ $awalan }}gives_frame">
        <input type="hidden" name="gives_frame" value="0">
        <input type="checkbox" name="gives_frame" id="{{ $awalan }}gives_frame" value="1" class="mt-1"
               @checked(old('gives_frame', $lencana?->gives_frame ?? false))>
        <span>
            Beri bingkai profil kepada peraihnya.
            <span class="block text-xs" style="color: var(--ct-text-muted);">
                Pakai untuk lencana yang sulit atau lencana event, supaya bingkainya tetap langka.
            </span>
        </span>
    </label>

    <label class="flex items-center gap-2 text-sm" for="{{ $awalan }}is_active">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" id="{{ $awalan }}is_active" value="1"
               @checked(old('is_active', $lencana?->is_active ?? true))>
        <span>Aktifkan lencana ini — lencana aktif muncul di galeri semua pengguna.</span>
    </label>
</div>
</div>
