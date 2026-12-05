@use('App\Services\PerhitunganEmisi111')
@use('Illuminate\Support\Carbon')
@php
    // PBI-12: isi berkas PDF (dompdf). Hanya CSS 2.1 dan tabel; grafik berupa gambar SVG dari PdfLaporan022.
    $kg = fn (float $n) => PerhitunganEmisi111::angka($n, 2, true);
    $tgl = fn (string $t) => Carbon::parse($t)->locale('id')->translatedFormat('j M Y');
    $puncak = max(array_column($angka['tren'], 'emisi') ?: [0]);
    $hariBerisi = array_values(array_filter($angka['tren'], fn ($t) => $t['emisi'] > 0));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $laporan->title }}</title>
    <style>
        @page { margin: 28px 34px 46px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #1F2937; }
        h1 { margin: 0 0 4px; font-size: 19px; color: #064E3B; }
        h2 { margin: 18px 0 8px; font-size: 12.5px; color: #064E3B; border-bottom: 1px solid #D1FAE5; padding-bottom: 4px; }
        .merek { font-size: 10px; font-weight: bold; letter-spacing: 1.5px; color: #10B981; margin-bottom: 10px; }
        .redup { color: #6B7280; }
        .ringkas { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 10px -8px 0; }
        .ringkas td { width: 33%; padding: 10px 12px; background: #ECFDF5; border: 1px solid #D1FAE5; }
        .ringkas .label { font-size: 9px; color: #047857; text-transform: uppercase; letter-spacing: .5px; }
        .ringkas .nilai { font-size: 17px; font-weight: bold; color: #064E3B; margin-top: 3px; }
        .ringkas .satuan { font-size: 9px; font-weight: normal; color: #6B7280; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .4px; color: #6B7280; border-bottom: 1px solid #D1D5DB; padding: 5px 6px; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #F3F4F6; }
        .angka, table.data th.angka { text-align: right; }
        .warna { display: inline-block; width: 8px; height: 8px; margin-right: 6px; }
        .sumbu { width: 100%; font-size: 8.5px; color: #6B7280; }
        .catatan { padding: 10px 12px; background: #F9FAFB; border: 1px dashed #D1D5DB; color: #4B5563; }
        .kaki { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 8.5px; color: #9CA3AF; border-top: 1px solid #E5E7EB; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="kaki">
        CarbonTrace · Dicetak {{ $dicetak->locale('id')->translatedFormat('j F Y, H.i') }} WIB untuk {{ $pemilik }}.
        Angka dihitung dari catatan aktivitas saat dicetak, jadi ikut berubah bila catatan dikoreksi.
    </div>

    <div class="merek">CARBONTRACE · LAPORAN JEJAK KARBON</div>
    <h1>{{ $laporan->title }}</h1>
    <div class="redup">{{ $tgl($laporan->period_start) }} – {{ $tgl($laporan->period_end) }} · {{ $angka['jumlah_hari'] }} hari · {{ $pemilik }}</div>

    <table class="ringkas">
        <tr>
            <td><div class="label">Total emisi</div><div class="nilai">{{ $kg($angka['total']) }} <span class="satuan">kg CO2e</span></div></td>
            <td><div class="label">Rata-rata per hari</div><div class="nilai">{{ $kg($angka['rata_harian']) }} <span class="satuan">kg CO2e</span></div></td>
            <td><div class="label">Catatan</div><div class="nilai">{{ $angka['jumlah_catatan'] }} <span class="satuan">dalam {{ $angka['jumlah_hari'] }} hari</span></div></td>
        </tr>
    </table>

    @if ($angka['jumlah_catatan'] === 0)
        <h2>Ringkasan</h2>
        <div class="catatan">Tidak ada catatan pada rentang ini. Laporan tetap disusun supaya rentang kosong juga terdokumentasi.</div>
    @else
        <h2>Tren emisi harian</h2>
        <div class="redup" style="font-size: 8.5px;">Puncak {{ $kg($puncak) }} kg CO2e</div>
        <img src="{{ $grafikTren }}" alt="Grafik tren emisi harian" style="width: 100%;">
        <table class="sumbu"><tr><td>{{ $tgl($laporan->period_start) }}</td><td style="text-align: right;">{{ $tgl($laporan->period_end) }}</td></tr></table>

        <h2>Rincian per kategori</h2>
        @if ($grafikKategori)
            <img src="{{ $grafikKategori }}" alt="Grafik porsi emisi per kategori" style="width: 100%; margin-bottom: 8px;">
        @endif
        <table class="data">
            <thead><tr><th>Kategori</th><th class="angka">Emisi (kg CO2e)</th><th class="angka">Porsi</th></tr></thead>
            <tbody>
                @foreach ($angka['per_kategori'] as $k)
                    <tr>
                        <td><span class="warna" style="background: {{ $k['warna'] }};"></span>{{ $k['nama'] }}</td>
                        <td class="angka">{{ $kg($k['emisi']) }}</td>
                        <td class="angka">{{ PerhitunganEmisi111::angka($k['persen'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>Emisi per hari</h2>
        <div class="redup" style="margin-bottom: 4px;">Hanya hari yang memiliki catatan.</div>
        <table class="data">
            <thead><tr><th>Tanggal</th><th class="angka">Emisi (kg CO2e)</th></tr></thead>
            <tbody>
                @foreach ($hariBerisi as $t)
                    <tr><td>{{ Carbon::parse($t['tanggal'])->locale('id')->translatedFormat('l, j M Y') }}</td><td class="angka">{{ $kg($t['emisi']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
