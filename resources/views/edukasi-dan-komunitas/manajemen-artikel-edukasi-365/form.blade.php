@extends('layouts.aplikasi-111')

@section('title', isset($article) ? 'Edit Artikel' : 'Tambah Artikel')

@push('styles')
<style>
    .artikel-form-container {
        max-width: 780px;
        margin: 0 auto;
        padding: 28px;
        color: var(--ct-text, #E8EDEB);
        background: var(--ap-kaca, rgb(17 26 23 / .72));
        border: 1px solid var(--ap-garis, rgb(255 255 255 / .12));
        border-radius: var(--ct-r-card, 16px);
        box-shadow: inset 0 1px 0 rgb(255 255 255 / .08), 0 24px 48px -24px rgb(0 0 0 / .65);
    }

    .artikel-form-container h1 {
        margin: 0 0 6px;
        font-size: 1.5rem;
        font-weight: 700;
        color: #F4F8F6;
    }

    .artikel-form-container > p {
        margin: 0 0 10px;
        color: #B6C7C1;
        font-size: 0.95rem;
    }

    .artikel-form-container label {
        display: block;
        font-weight: 600;
        font-size: 14px;
        color: #E8EDEB;
        margin: 18px 0 7px;
    }

    .artikel-form-container input,
    .artikel-form-container select,
    .artikel-form-container textarea {
        width: 100%;
        padding: 11px 14px;
        background: rgb(6 19 14 / .62);
        color: var(--ct-text, #E8EDEB);
        border: 1px solid var(--ap-garis, rgb(255 255 255 / .14));
        border-radius: var(--ct-r-ctrl, 12px);
        font-size: 14px;
        font-family: inherit;
        color-scheme: dark;
    }

    .artikel-form-container input::placeholder,
    .artikel-form-container textarea::placeholder {
        color: #9FB3AC;
    }

    .artikel-form-container input:focus,
    .artikel-form-container select:focus,
    .artikel-form-container textarea:focus {
        outline: none;
        border-color: var(--ct-primary, #10B981);
        box-shadow: var(--ct-ring, 0 0 0 3px rgb(16 185 129 / .35));
    }

    .artikel-form-container select option {
        background: var(--ct-surface, #111A17);
        color: var(--ct-text, #E8EDEB);
    }

    .artikel-form-container input[type="file"] {
        padding: 8px 12px;
        color: #CBDAD4;
    }

    .artikel-form-container input[type="file"]::file-selector-button {
        margin-right: 12px;
        padding: 7px 13px;
        border: 1px solid rgb(16 185 129 / .4);
        border-radius: 8px;
        background: rgb(16 185 129 / .18);
        color: #6EE7B7;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
    }

    .artikel-form-container input[type="file"]::file-selector-button:hover {
        background: rgb(16 185 129 / .28);
    }

    .artikel-form-container textarea {
        min-height: 160px;
        resize: vertical;
        line-height: 1.6;
    }

    .artikel-hint {
        margin: 6px 0 0;
        color: #A8BBB4;
        font-size: 12.5px;
    }

    .artikel-form-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 11px 20px;
        border: 1px solid transparent;
        border-radius: var(--ct-r-ctrl, 12px);
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        transition: filter .15s ease, background-color .15s ease;
    }

    .artikel-form-btn:hover {
        filter: brightness(1.08);
    }

    .artikel-form-primary {
        background: linear-gradient(90deg, var(--ct-primary, #10B981), var(--ct-accent, #A3E635));
        color: var(--ct-bg, #06130E);
        font-weight: 700;
    }

    .artikel-form-secondary {
        background: rgb(255 255 255 / .08);
        border-color: var(--ap-garis, rgb(255 255 255 / .14));
        color: var(--ct-text, #E8EDEB);
    }

    .artikel-form-actions {
        display: flex;
        gap: 10px;
        margin-top: 26px;
    }

    .artikel-form-errors {
        background: rgb(244 63 94 / .16);
        border: 1px solid rgb(244 63 94 / .42);
        color: #FECDD3;
        padding: 14px 16px;
        border-radius: var(--ct-r-ctrl, 12px);
        margin: 14px 0 18px;
        font-size: 14px;
    }

    .artikel-form-errors ul {
        margin: 8px 0 0;
        padding-left: 20px;
    }

    .artikel-current-image {
        max-width: 220px;
        display: block;
        margin-top: 10px;
        border-radius: 10px;
        border: 1px solid var(--ap-garis, rgb(255 255 255 / .14));
    }

    @media (max-width: 600px) {
        .artikel-form-container {
            padding: 20px;
        }

        .artikel-form-actions {
            flex-wrap: wrap;
        }
    }
</style>
@endpush

@section('content')
<div class="artikel-form-container">

    <h1>{{ isset($article) ? 'Edit Artikel' : 'Tambah Artikel Baru' }}</h1>
    <p>Lengkapi informasi artikel edukasi CarbonTrace.</p>

    @if($errors->any())
        <div class="artikel-form-errors">
            <strong>Periksa kembali data berikut:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        action="{{ isset($article)
            ? route('artikel-edukasi.update', $article->id)
            : route('artikel-edukasi.store') }}"
        method="POST"
        enctype="multipart/form-data">

        @csrf

        @if(isset($article))
            @method('PUT')
        @endif

        <label for="article_category_id">Kategori Artikel</label>
        <select name="article_category_id" id="article_category_id" required>
            <option value="">-- Pilih Kategori --</option>

            @foreach($categories as $category)
                <option value="{{ $category->id }}"
                    {{ old('article_category_id', $article->article_category_id ?? '') == $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <label for="title">Judul Artikel</label>
        <input
            type="text"
            name="title"
            id="title"
            maxlength="160"
            value="{{ old('title', $article->title ?? '') }}"
            placeholder="Masukkan judul artikel"
            required>

        <label for="summary">Ringkasan Artikel</label>
        <textarea
            name="summary"
            id="summary"
            maxlength="300"
            required
            placeholder="Tuliskan ringkasan artikel maksimal 300 karakter">{{ old('summary', $article->summary ?? '') }}</textarea>

        <label for="content">Isi Artikel</label>
        <textarea
            name="content"
            id="content"
            minlength="200"
            required
            placeholder="Tuliskan isi artikel minimal 200 karakter">{{ old('content', $article->content ?? '') }}</textarea>

        <p class="artikel-hint">Isi artikel minimal 200 karakter.</p>

        <label for="cover_image">Gambar Sampul</label>
        <input
            type="file"
            name="cover_image"
            id="cover_image"
            accept=".jpg,.jpeg,.png">

        <p class="artikel-hint">Format JPG, JPEG, atau PNG. Maksimal 2 MB.</p>

        @if(isset($article) && $article->cover_image)
            <p>Gambar saat ini:</p>
            <img
                src="{{ asset('storage/' . $article->cover_image) }}"
                alt="Gambar sampul artikel"
                class="artikel-current-image">
        @endif

        <label for="status">Status Artikel</label>
        <select name="status" id="status" required>
            <option value="draf"
                {{ old('status', $article->status ?? 'draf') === 'draf' ? 'selected' : '' }}>
                Draf
            </option>

            <option value="terbit"
                {{ old('status', $article->status ?? '') === 'terbit' ? 'selected' : '' }}>
                Terbit
            </option>

            <option value="dicabut"
                {{ old('status', $article->status ?? '') === 'dicabut' ? 'selected' : '' }}>
                Dicabut
            </option>
        </select>

        <div class="artikel-form-actions">
            <button type="submit" class="artikel-form-btn artikel-form-primary">
                {{ isset($article) ? 'Simpan Perubahan' : 'Simpan Artikel' }}
            </button>

            <a href="{{ route('artikel-edukasi.index') }}"
               class="artikel-form-btn artikel-form-secondary">
                Kembali
            </a>
        </div>

    </form>
</div>
@endsection
