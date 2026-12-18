@extends('layouts.aplikasi-111')

@section('judul', 'Manajemen Rekomendasi Aksi')

@section('content')
@php
    $sedangEdit = isset($rekom) && $rekom->exists;
@endphp

<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6">
        <h3 class="text-2xl font-bold text-gray-900">
            {{ $sedangEdit ? 'Edit Rekomendasi Aksi' : 'Tambah Rekomendasi Aksi' }}
        </h3>
        <p class="mt-1 text-sm text-gray-600">
            Lengkapi informasi rekomendasi aksi di bawah ini.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <form
            action="{{ $sedangEdit ? route('rekom.update', $rekom->id) : route('rekom.store') }}"
            method="POST"
            class="space-y-5"
        >
            @csrf

            @if ($sedangEdit)
                @method('PUT')
            @endif

            <div>
                <label for="category_id" class="mb-2 block text-sm font-medium text-gray-700">
                    Kategori
                </label>
                <select
                    name="category_id"
                    id="category_id"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    required
                >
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
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="title" class="mb-2 block text-sm font-medium text-gray-700">
                    Judul Rekomendasi
                </label>
                <input
                    type="text"
                    name="title"
                    id="title"
                    maxlength="140"
                    value="{{ old('title', $rekom->title) }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    required
                >
                @error('title')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="content" class="mb-2 block text-sm font-medium text-gray-700">
                    Isi Rekomendasi
                </label>
                <textarea
                    name="content"
                    id="content"
                    rows="5"
                    minlength="80"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    required
                >{{ old('content', $rekom->content) }}</textarea>
                @error('content')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="threshold" class="mb-2 block text-sm font-medium text-gray-700">
                    Ambang Batas Emisi
                </label>
                <input
                    type="number"
                    name="threshold"
                    id="threshold"
                    step="0.0001"
                    min="0.0001"
                    value="{{ old('threshold', $rekom->threshold) }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    required
                >
                @error('threshold')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="estimated_saving" class="mb-2 block text-sm font-medium text-gray-700">
                    Estimasi Penghematan
                </label>
                <input
                    type="number"
                    name="estimated_saving"
                    id="estimated_saving"
                    step="0.0001"
                    min="0.0001"
                    value="{{ old('estimated_saving', $rekom->estimated_saving) }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    required
                >
                @error('estimated_saving')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap gap-3 border-t border-gray-100 pt-5">
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300"
                >
                    {{ $sedangEdit ? 'Simpan Perubahan' : 'Simpan Rekomendasi' }}
                </button>

                <a
                    href="{{ route('rekom.index') }}"
                    class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                >
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
