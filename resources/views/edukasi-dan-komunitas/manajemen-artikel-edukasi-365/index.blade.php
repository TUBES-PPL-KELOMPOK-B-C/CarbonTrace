<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Artikel Edukasi | CarbonTrace</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #f3f6f4;
            margin: 0;
            padding: 30px;
            color: #26352d;
        }
        .container {
            max-width: 1150px;
            margin: auto;
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 15px #0000000d;
        }
        h1 { margin-top: 0; }
        .subtitle { color: #68776e; }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin: 25px 0;
        }
        .btn {
            display: inline-block;
            padding: 10px 15px;
            border: 0;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-primary, .btn-search {
            background: #168653;
            color: white;
        }
        .btn-edit { background: #e7f2eb; color: #167346; }
        .btn-delete { background: #fde9e7; color: #b42318; }
        .btn-reset { background: #e7ece8; color: #26352d; }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 20px 0;
            padding: 18px;
            background: #f7faf8;
            border: 1px solid #e5eae6;
            border-radius: 9px;
        }
        .filter-form input,
        .filter-form select {
            flex: 1;
            min-width: 170px;
            padding: 11px;
            border: 1px solid #d5ded8;
            border-radius: 7px;
            font-size: 14px;
        }

        table { width: 100%; border-collapse: collapse; }
        th, td {
            padding: 13px 10px;
            border-bottom: 1px solid #e5eae6;
            text-align: left;
            vertical-align: middle;
        }
        th { background: #f0f6f2; }
        .status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 12px;
            background: #edf0ee;
        }
        .success { background: #e0f5e8; color: #167346; }
        .warning { background: #fff3d6; color: #946200; }
        .danger { background: #fde9e7; color: #b42318; }
        .alert {
            padding: 12px;
            margin: 15px 0;
            border-radius: 7px;
            background: #e0f5e8;
            color: #167346;
        }
        .actions { display: flex; gap: 7px; align-items: center; }
        .actions form { margin: 0; }
        .empty { text-align: center; padding: 35px; color: #68776e; }
        .pagination { margin-top: 20px; }

        @media (max-width: 700px) {
            body { padding: 12px; }
            .container { padding: 15px; overflow-x: auto; }
            .topbar { align-items: flex-start; flex-direction: column; }
        }
    </style>
</head>
<body>
<div class="container">

    <h1>Manajemen Artikel Edukasi</h1>
    <p class="subtitle">Kelola artikel edukasi CarbonTrace.</p>

    @if(session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif

    <div class="topbar">
        <div>
            <strong>Total artikel:</strong> {{ $articles->total() }}
        </div>

        <a href="{{ route('artikel-edukasi.create') }}"
           class="btn btn-primary">
            + Tambah Artikel
        </a>
    </div>

    <!-- Pencarian dan Filter Artikel -->
    <form action="{{ route('artikel-edukasi.index') }}"
          method="GET"
          class="filter-form">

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

        <button type="submit" class="btn btn-search">
            Cari / Filter
        </button>

        <a href="{{ route('artikel-edukasi.index') }}"
           class="btn btn-reset">
            Reset
        </a>
    </form>

    <table>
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
                            <span class="status success">Terbit</span>
                        @elseif($article->status === 'draf')
                            <span class="status warning">Draf</span>
                        @else
                            <span class="status danger">Dicabut</span>
                        @endif
                    </td>

                    <td>
                        {{ $article->published_at
                            ? $article->published_at->format('d-m-Y H:i')
                            : '-' }}
                    </td>

                    <td>
                        <div class="actions">
                            <a href="{{ route('artikel-edukasi.edit', $article->id) }}"
                               class="btn btn-edit">
                                Edit
                            </a>

                            <form action="{{ route('artikel-edukasi.destroy', $article->id) }}"
                                  method="POST"
                                  onsubmit="return confirm('Yakin ingin menghapus artikel ini?')">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-delete">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">
                        Artikel tidak ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="pagination">
        {{ $articles->links() }}
    </div>

</div>
</body>
</html>
