@extends('layouts.aplikasi-111')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Manajemen Rekomendasi Aksi</h3>
            <p>Kelola rekomendasi berdasarkan kategori emisi.</p>
        </div>

        <a href="{{ route('rekom.create') }}" class="btn btn-primary">
            Tambah Rekomendasi
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @forelse ($rekomendasiPerKategori as $namaKategori => $daftarRekomendasi)
        <div class="card mb-4">
            <div class="card-header">
                <strong>{{ $namaKategori }}</strong>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Ambang Batas</th>
                                <th>Estimasi Penghematan</th>
                                <th>Isi Rekomendasi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftarRekomendasi as $rekom)
                                <tr>
                                    <td>{{ $rekom->title }}</td>
                                    <td>{{ number_format((float) $rekom->threshold, 2, ',', '.') }} kg</td>
                                    <td>{{ number_format((float) $rekom->estimated_saving, 2, ',', '.') }} kg</td>
                                    <td>{{ $rekom->content }}</td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('rekom.edit', $rekom->id) }}"
                                               class="btn btn-sm btn-warning">
                                                Edit
                                            </a>

                                            <form action="{{ route('rekom.destroy', $rekom->id) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Yakin ingin menghapus rekomendasi ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @empty
        <div class="alert alert-info">
            Belum ada data rekomendasi aksi.
        </div>
    @endforelse
</div>
@endsection