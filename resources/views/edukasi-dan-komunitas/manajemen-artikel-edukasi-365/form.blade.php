@extends('layouts.aplikasi-111')

@section('title', isset($article) ? 'Edit Artikel' : 'Tambah Artikel')

@push('styles')
<style>
    .artikel-form-container {
        max-width: 760px;
        margin: 0 auto;
        color: #26352d;
    }

    .artikel-form-container label {
        display: block;
        font-weight: bold;
        margin: 18px 0 7px;
    }

    .artikel-form-container input,
    .artikel-form-container select,
    .artikel-form-container textarea {
        width: 100%;
        padding: 11px;
        border: 1px solid #d5ded8;
        border-radius: 7px;
        font-size: 14px;
    }

    .artikel-form-container textarea {
        min-height: 160px;
        resize: vertical;
    }

    .artikel-hint {
        color: #68776e;
        font-size: 12px;
    }

    .artikel-form-btn {
        padding: 11px 17px;
        border: 0;
        border-radius: 7px;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
    }

    .artikel-form-primary {
        background: #168653;
        color: white;
    }

    .artikel-form-secondary {
        background: #e9eeeb;
        color: #26352d;
    }

    .artikel-form-actions {
        display: flex;
        gap: 10px;
        margin-top: 25px;
    }

    .artikel-form-errors {
        background: #fde9e7;
        color: #b42318;
        padding: 13px;
        border-radius: 7px;
        margin-bottom: 18px;
    }

    .artikel-current-image {
        max-width: 180px;
        display: block;
        margin-top: 10px;
        border-radius: 8px;
    }

    @media (max-width: 600px) {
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
