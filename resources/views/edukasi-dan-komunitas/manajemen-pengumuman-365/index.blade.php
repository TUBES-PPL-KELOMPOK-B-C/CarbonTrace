@extends('layouts.aplikasi-111')

@section('judul', 'Manajemen Pengumuman')

@section('content')
@push('aset')
    @vite('resources/css/pengumuman-365.css')
@endpush
<main class="umum-admin ct-halaman">
    <div class="ct-halaman__kepala"><div><p class="rekomendasi-eyebrow">EDUKASI DAN KOMUNITAS</p><h1>Manajemen Pengumuman</h1><p class="ct-teks-muted">Kelola pengumuman yang tampil pada Dashboard pengguna.</p></div><a class="ct-tombol ct-tombol--utama" href="{{ route('umum.create') }}">+ Tambah Pengumuman</a></div>
    @if(session('sukses'))<div class="ct-pesan ct-pesan--sukses" role="status">{{ session('sukses') }}</div>@endif
    <section class="ct-kartu" aria-labelledby="daftar-pengumuman"><h2 id="daftar-pengumuman" class="ct-kartu__judul">Daftar Pengumuman</h2>
        <div class="umum-tabel"><table><thead><tr><th>Judul</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        @forelse($pengumuman as $item)
            @php($aktif = $item->start_date->isPast() || $item->start_date->isToday() ? ($item->end_date->isFuture() || $item->end_date->isToday()) : false)
            <tr><td><strong>{{ $item->title }}</strong><small>{{ \Illuminate\Support\Str::limit($item->content, 100) }}</small></td><td>{{ $item->start_date->format('d/m/Y') }} – {{ $item->end_date->format('d/m/Y') }}</td><td><span class="umum-status umum-status--{{ $aktif ? 'aktif' : ($item->start_date->isFuture() ? 'mendatang' : 'selesai') }}">{{ $aktif ? 'Sedang tayang' : ($item->start_date->isFuture() ? 'Akan tayang' : 'Selesai') }}</span></td><td class="umum-aksi"><a href="{{ route('umum.edit', $item) }}">Edit</a><form method="POST" action="{{ route('umum.destroy', $item) }}" onsubmit="return confirm('Hapus pengumuman ini?')">@csrf @method('DELETE')<button type="submit">Hapus</button></form></td></tr>
        @empty
            <tr><td colspan="4" class="umum-kosong">Belum ada pengumuman.</td></tr>
        @endforelse
        </tbody></table></div>{{ $pengumuman->links() }}
    </section>
</main>
@endsection
