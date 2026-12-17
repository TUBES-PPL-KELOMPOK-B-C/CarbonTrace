@extends('layouts.aplikasi-111')

@section('content')
@php
    $sedangEdit = isset($rekom) && $rekom->exists;
@endphp

<div class="container-fluid py-4">
    <div class="mb-4">
        <h3>{{ $sedangEdit ? 'Edit Rekomendasi Aksi' : 'Tambah Rekomendasi Aksi' }}</h3>
        <p>Lengkapi informasi rekomendasi aksi di bawah ini.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form
                action="{{ $sedangEdit ? route('rekom.update', $rekom->id) : route('rekom.store') }}"
                method="POST"
            >
                @csrf

                @if ($sedangEdit)
                    @method('PUT')
                @endif

                <div class="mb-3">
                    <label for="category_id" class="form-label">Kategori</label>
                    <select name="category_id" id="category_id" class="form-select" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option
                                value="{{ $category->id }}"
                                {{ old('category_id', $rekom->category_id) == $category->id ? 'selected' : '' }}
                            >
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="title" class="form-label">Judul Rekomendasi</label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        class="form-control"
                        maxlength="140"
                        value="{{ old('title', $rekom->title) }}"
                        required
                    >
                    @error('title')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="content" class="form-label">Isi Rekomendasi</label>
                    <textarea
                        name="content"
                        id="content"
                        class="form-control"
                        rows="5"
                        minlength="80"
                        required
                    >{{ old('content', $rekom->content) }}</textarea>
                    @error('content')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="threshold" class="form-label">Ambang Batas Emisi</label>
                    <input
                        type="number"
                        name="threshold"
                        id="threshold"
                        class="form-control"
                        step="0.0001"
                        min="0.0001"
                        value="{{ old('threshold', $rekom->threshold) }}"
                        required
                    >
                    @error('threshold')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="estimated_saving" class="form-label">Estimasi Penghematan</label>
                    <input
                        type="number"
                        name="estimated_saving"
                        id="estimated_saving"
                        class="form-control"
                        step="0.0001"
                        min="0.0001"
                        value="{{ old('estimated_saving', $rekom->estimated_saving) }}"
                        required
                    >
                    @error('estimated_saving')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        {{ $sedangEdit ? 'Simpan Perubahan' : 'Simpan Rekomendasi' }}
                    </button>

                    <a href="{{ route('rekom.index') }}" class="btn btn-secondary">
                        Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection