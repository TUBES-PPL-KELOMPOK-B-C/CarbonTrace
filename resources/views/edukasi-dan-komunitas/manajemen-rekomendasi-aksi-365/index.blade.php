@extends('layouts.aplikasi-111')

@section('judul', 'Manajemen Rekomendasi Aksi')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h3 class="text-2xl font-bold text-gray-900">
                Manajemen Rekomendasi Aksi
            </h3>
            <p class="mt-1 text-sm text-gray-600">
                Kelola rekomendasi berdasarkan kategori emisi.
            </p>
        </div>

        <a
            href="{{ route('rekom.create') }}"
            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
        >
            + Tambah Rekomendasi
        </a>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @forelse ($rekomendasiPerKategori as $namaKategori => $daftarRekomendasi)
        <div class="mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 bg-gray-50 px-5 py-4">
                <h4 class="font-semibold text-gray-900">
                    {{ $namaKategori }}
                </h4>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                Judul
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                Ambang Batas
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                Estimasi Penghematan
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                Isi Rekomendasi
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200 bg-white">
                        @foreach ($daftarRekomendasi as $rekom)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-4 text-sm font-medium text-gray-900">
                                    {{ $rekom->title }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ number_format((float) $rekom->threshold, 2, ',', '.') }} kg
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ number_format((float) $rekom->estimated_saving, 2, ',', '.') }} kg
                                </td>

                                <td class="max-w-md px-5 py-4 text-sm text-gray-700">
                                    {{ $rekom->content }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <a
                                            href="{{ route('rekom.edit', $rekom->id) }}"
                                            class="rounded-md bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-600"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="{{ route('rekom.destroy', $rekom->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus rekomendasi ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="rounded-md bg-red-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-red-700"
                                            >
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
    @empty
        <div class="rounded-lg border border-blue-200 bg-blue-50 p-5 text-sm text-blue-700">
            Belum ada data rekomendasi aksi.
        </div>
    @endforelse
</div>
@endsection
