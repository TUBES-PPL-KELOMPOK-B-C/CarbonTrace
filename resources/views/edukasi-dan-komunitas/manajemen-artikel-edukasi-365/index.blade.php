@extends('layouts.aplikasi-111')

@section('title', 'Manajemen Artikel Edukasi')

@push('styles')
<style>
    .artikel-container {
        max-width: 1150px;
        margin: 0 auto;
        color: #26352d;
    }

    .artikel-subtitle {
        color: #68776e;
    }

    .artikel-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin: 25px 0;
    }

    .artikel-btn {
        display: inline-block;
        padding: 10px 15px;
        border: 0;
        border-radius: 7px;
        text-decoration: none;
        cursor: pointer;
        font-size: 14px;
    }

    .artikel-btn-primary,
    .artikel-btn-search {
        background: #168653;
        color: white;
    }

    .artikel-btn-edit {
        background: #e7f2eb;
        color: #167346;
    }

    .artikel-btn-delete {
        background: #fde9e7;
        color: #b42318;
    }

    .artikel-btn-reset {
        background: #e7ece8;
        color: #26352d;
    }

    .artikel-filter {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 20px 0;
        padding: 18px;
        background: #f7faf8;
        border: 1px solid #e5eae6;
        border-radius: 9px;
    }

    .artikel-filter input,
    .artikel-filter select {
        flex: 1;
        min-width: 170px;
        padding: 11px;
        border: 1px solid #d5ded8;
        border-radius: 7px;
        font-size: 14px;
    }

    .artikel-table-wrapper {
        overflow-x: auto;
    }

    .artikel-table {
        width: 100%;
        border-collapse: collapse;
    }

    .artikel-table th,
    .artikel-table td {
        padding: 13px 10px;
        border-bottom: 1px solid #e5eae6;
        text-align: left;
        vertical-align: middle;
    }

    .artikel-table th {
        background: #f0f6f2;
    }

    .artikel-status {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 12px;
    }

    .artikel-success {
        background: #e0f5e8;
        color: #167346;
    }

    .artikel-warning {
        background: #fff3d6;
        color: #946200;
    }

    .artikel-danger {
        background: #fde9e7;
        color: #b42318;
    }

    .artikel-actions {
        display: flex;
        gap: 7px;
        align-items: center;
    }

    .artikel-actions form {
        margin: 0;
    }

    .artikel-empty {
        text-align: center !important;
        padding: 35px !important;
        color: #68776e;
    }

    .artikel-pagination {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }

    .artikel-pagination nav {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
    }

    .artikel-pagination nav > div:first-child {
        display: none;
    }

    .artikel-pagination nav > div:last-child {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .artikel-pagination a,
    .artikel-pagination span[aria-current="page"] span,
    .artikel-pagination span[aria-disabled="true"] span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        min-height: 36px;
        padding: 7px 11px;
        border: 1px solid #d5ded8;
        border-radius: 6px;
        text-decoration: none;
        font-size: 13px;
    }

    .artikel-pagination a {
        color: #168653;
        background: white;
    }

    .artikel-pagination span[aria-current="page"] span {
        color: white;
        background: #168653;
        border-color: #168653;
    }

    .artikel-pagination span[aria-disabled="true"] span {
        color: #9ca3af;
        background: #f3f4f6;
    }

    .artikel-pagination svg {
        width: 16px;
        height: 16px;
    }

    @media (max-width: 700px) {
        .artikel-topbar {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')
<div class="artikel-container">

    <h1>Manajemen Artikel Edukasi</h1>
    <p class="artikel-subtitle">Kelola artikel edukasi CarbonTrace.</p>

    <div class="artikel-topbar">
        <div>
            <strong>Total artikel:</strong> {{ $articles->total() }}
        </div>

        <a href="{{ route('artikel-edukasi.create') }}"
           class="artikel-btn artikel-btn-primary">
            + Tambah Artikel
        </a>
    </div>

    <form action="{{ route('artikel-edukasi.index') }}"
          method="GET"
          class="artikel-filter">

        <input
            type="text"
            name="search"
            placeholder="Cari judul artikel..."
            value="{{ request('search') }}"
        >

        <select name="category">
            <option value="">Semua Kategori</option>

            @foreach($categories as $category)
                <option value="{{ $category->id }}"
                    {{ request('category') == $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <select name="status">
            <option value="">Semua Status</option>

            <option value="draf" {{ request('status') == 'draf' ? 'selected' : '' }}>
                Draf
            </option>

            <option value="terbit" {{ request('status') == 'terbit' ? 'selected' : '' }}>
                Terbit
            </option>

            <option value="dicabut" {{ request('status') == 'dicabut' ? 'selected' : '' }}>
                Dicabut
            </option>
        </select>

        <button type="submit" class="artikel-btn artikel-btn-search">
            Cari / Filter
        </button>

        <a href="{{ route('artikel-edukasi.index') }}"
           class="artikel-btn artikel-btn-reset">
            Reset
        </a>
    </form>

    <div class="artikel-table-wrapper">
        <table class="artikel-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Judul Artikel</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Tanggal Publikasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($articles as $article)
                    <tr>
                        <td>
                            {{ $loop->iteration + ($articles->currentPage() - 1) * $articles->perPage() }}
                        </td>

                        <td>
                            <strong>{{ $article->title }}</strong>
                            <br>
                            <small>{{ $article->summary }}</small>
                        </td>

                        <td>{{ $article->category->name ?? '-' }}</td>

                        <td>
                            @if($article->status === 'terbit')
                                <span class="artikel-status artikel-success">Terbit</span>
                            @elseif($article->status === 'draf')
                                <span class="artikel-status artikel-warning">Draf</span>
                            @else
                                <span class="artikel-status artikel-danger">Dicabut</span>
                            @endif
                        </td>

                        <td>
                            {{ $article->published_at
                                ? $article->published_at->format('d-m-Y H:i')
                                : '-' }}
                        </td>

                        <td>
                            <div class="artikel-actions">
                                <a href="{{ route('artikel-edukasi.edit', $article->id) }}"
                                   class="artikel-btn artikel-btn-edit">
                                    Edit
                                </a>

                                <form
                                    action="{{ route('artikel-edukasi.destroy', $article->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus artikel ini?')">

                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="artikel-btn artikel-btn-delete">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="artikel-empty">
                            Artikel tidak ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="artikel-pagination">
        {{ $articles->links() }}
    </div>

</div>
@endsection
