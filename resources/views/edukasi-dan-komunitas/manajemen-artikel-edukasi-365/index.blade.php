@extends('layouts.aplikasi-111')

@section('title', 'Manajemen Artikel Edukasi')

@push('styles')
<style>
    .artikel-container {
        max-width: 1150px;
        margin: 0 auto;
        color: var(--ct-text, #E8EDEB);
    }

    .artikel-container h1 {
        margin: 0 0 6px;
        font-size: 1.5rem;
        font-weight: 700;
        color: #F4F8F6;
    }

    .artikel-subtitle {
        margin: 0;
        color: #B6C7C1;
        font-size: 0.95rem;
    }

    .artikel-topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin: 22px 0 18px;
        color: #D7E3DF;
    }

    .artikel-topbar strong {
        color: #F4F8F6;
    }

    .artikel-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 16px;
        border: 1px solid transparent;
        border-radius: var(--ct-r-ctrl, 12px);
        text-decoration: none;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: filter .15s ease, background-color .15s ease, border-color .15s ease;
    }

    .artikel-btn:hover {
        filter: brightness(1.08);
    }

    .artikel-btn-primary,
    .artikel-btn-search {
        background: linear-gradient(90deg, var(--ct-primary, #10B981), var(--ct-accent, #A3E635));
        color: var(--ct-bg, #06130E);
        font-weight: 700;
    }

    .artikel-btn-edit {
        background: rgb(16 185 129 / .16);
        border-color: rgb(16 185 129 / .38);
        color: #6EE7B7;
        padding: 7px 13px;
        font-size: 13px;
    }

    .artikel-btn-delete {
        background: rgb(244 63 94 / .16);
        border-color: rgb(244 63 94 / .38);
        color: #FDA4AF;
        padding: 7px 13px;
        font-size: 13px;
    }

    .artikel-btn-reset {
        background: rgb(255 255 255 / .08);
        border-color: var(--ap-garis, rgb(255 255 255 / .12));
        color: var(--ct-text, #E8EDEB);
    }

    .artikel-filter {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 18px 0;
        padding: 16px;
        background: var(--ap-kaca, rgb(17 26 23 / .72));
        border: 1px solid var(--ap-garis, rgb(255 255 255 / .12));
        border-radius: var(--ct-r-card, 16px);
        box-shadow: inset 0 1px 0 rgb(255 255 255 / .08);
    }

    .artikel-filter input,
    .artikel-filter select {
        flex: 1;
        min-width: 170px;
        padding: 10px 13px;
        background: rgb(6 19 14 / .62);
        color: var(--ct-text, #E8EDEB);
        border: 1px solid var(--ap-garis, rgb(255 255 255 / .14));
        border-radius: var(--ct-r-ctrl, 12px);
        font-size: 14px;
        color-scheme: dark;
    }

    .artikel-filter input::placeholder {
        color: #9FB3AC;
    }

    .artikel-filter input:focus,
    .artikel-filter select:focus {
        outline: none;
        border-color: var(--ct-primary, #10B981);
        box-shadow: var(--ct-ring, 0 0 0 3px rgb(16 185 129 / .35));
    }

    .artikel-filter select option {
        background: var(--ct-surface, #111A17);
        color: var(--ct-text, #E8EDEB);
    }

    .artikel-table-wrapper {
        overflow-x: auto;
        background: var(--ap-kaca, rgb(17 26 23 / .72));
        border: 1px solid var(--ap-garis, rgb(255 255 255 / .12));
        border-radius: var(--ct-r-card, 16px);
        box-shadow: inset 0 1px 0 rgb(255 255 255 / .08);
    }

    .artikel-table {
        width: 100%;
        border-collapse: collapse;
    }

    .artikel-table th,
    .artikel-table td {
        padding: 14px 14px;
        border-bottom: 1px solid rgb(255 255 255 / .08);
        text-align: left;
        vertical-align: middle;
        color: var(--ct-text, #E8EDEB);
        font-size: 14px;
    }

    .artikel-table th {
        background: rgb(255 255 255 / .05);
        color: #CBDAD4;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }

    .artikel-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .artikel-table tbody tr:hover {
        background: rgb(255 255 255 / .03);
    }

    .artikel-table td strong {
        color: #F4F8F6;
    }

    .artikel-table td small {
        display: inline-block;
        margin-top: 3px;
        color: #A8BBB4;
        line-height: 1.45;
    }

    .artikel-status {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid transparent;
    }

    .artikel-success {
        background: rgb(16 185 129 / .18);
        border-color: rgb(16 185 129 / .38);
        color: #6EE7B7;
    }

    .artikel-warning {
        background: rgb(245 158 11 / .18);
        border-color: rgb(245 158 11 / .38);
        color: #FCD34D;
    }

    .artikel-danger {
        background: rgb(244 63 94 / .18);
        border-color: rgb(244 63 94 / .38);
        color: #FDA4AF;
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
        padding: 38px 16px !important;
        color: #B6C7C1 !important;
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
        gap: 6px;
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
        border: 1px solid var(--ap-garis, rgb(255 255 255 / .14));
        border-radius: 8px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
    }

    .artikel-pagination a {
        color: var(--ct-text, #E8EDEB);
        background: rgb(255 255 255 / .06);
    }

    .artikel-pagination a:hover {
        background: rgb(16 185 129 / .18);
        border-color: rgb(16 185 129 / .4);
        color: #6EE7B7;
    }

    .artikel-pagination span[aria-current="page"] span {
        color: var(--ct-bg, #06130E);
        background: linear-gradient(90deg, var(--ct-primary, #10B981), var(--ct-accent, #A3E635));
        border-color: transparent;
        font-weight: 700;
    }

    .artikel-pagination span[aria-disabled="true"] span {
        color: #6F857D;
        background: rgb(255 255 255 / .03);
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
