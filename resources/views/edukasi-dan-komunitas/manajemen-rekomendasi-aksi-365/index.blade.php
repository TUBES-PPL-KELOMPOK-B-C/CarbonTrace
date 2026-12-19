@extends('layouts.aplikasi-111')

@section('judul', 'Manajemen Rekomendasi Aksi')

@section('content')
@push('aset')
    @vite(['resources/css/rekomendasi-aksi-365.css', 'resources/js/rekomendasi-admin-365.js'])
@endpush
<div class="rekomendasi-admin mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h3 class="text-2xl font-bold">
                Manajemen Rekomendasi Aksi
            </h3>
            <p class="mt-1 text-sm rekomendasi-muted">
                Kelola rekomendasi pengurangan emisi berdasarkan kategori.
            </p>
        </div>

        <a href="{{ route('rekom.create') }}"
           class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
            + Tambah Rekomendasi
        </a>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-400">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-400">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="rekomendasi-uji ct-kartu" aria-labelledby="uji-pemicu-judul" data-uji-pemicu data-api="{{ route('rekom.uji-pemicu') }}">
        <div>
            <h2 id="uji-pemicu-judul" class="ct-kartu__judul">Uji Pemicu Rekomendasi</h2>
            <p class="rekomendasi-muted">Simulasikan emisi kategori tanpa menyimpan aktivitas sungguhan.</p>
        </div>
        <form class="rekomendasi-uji__form" data-uji-form>
            <div class="ct-isian-grup"><label class="ct-label" for="uji-category">Kategori</label><select class="ct-isian" id="uji-category" name="category_id" required><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
            <x-isian label="Emisi simulasi" nama="emission" tipe="number" satuan="kg CO2e" min="0" step="0.0001" wajib />
            <x-tombol tipe="submit">Uji Pemicu</x-tombol>
        </form>
        <div class="rekomendasi-uji__hasil" data-uji-hasil aria-live="polite" hidden></div>
    </section>

    @forelse ($rekomendasiPerKategori as $namaKategori => $daftarRekomendasi)
        <section class="mb-6 overflow-hidden rounded-xl border rekomendasi-border rekomendasi-surface shadow-sm">

            <div class="border-b rekomendasi-border px-5 py-4 rekomendasi-header">
                <h4 class="font-semibold">
                    {{ $namaKategori }}
                </h4>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y rekomendasi-border">
                    <thead class="rekomendasi-header">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">
                                Judul
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">
                                Ambang Batas
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">
                                Estimasi Penghematan
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">
                                Status
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">
                                Isi Rekomendasi
                            </th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y rekomendasi-border">
                        @foreach ($daftarRekomendasi as $rekom)
                            <tr class="transition hover:bg-white/5">
                                <td class="px-5 py-4 text-sm font-medium">
                                    {{ $rekom->title }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm">
                                    {{ number_format((float) $rekom->threshold, 2, ',', '.') }} kg
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm">
                                    {{ number_format((float) $rekom->estimated_saving, 2, ',', '.') }} kg
                                </td>

                                <td class="px-5 py-4 text-sm"><span class="rekom-status rekom-status--aktif">Aktif</span></td>

                                <td class="max-w-md px-5 py-4 text-sm rekomendasi-muted">
                                    {{ $rekom->content }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('rekom.edit', $rekom->id) }}"
                                           class="rounded-md bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600">
                                            Edit
                                        </a>

                                        <form action="{{ route('rekom.destroy', $rekom->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus rekomendasi ini?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="rounded-md bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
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
        </section>
    @empty
        <div class="rounded-lg border rekomendasi-border rekomendasi-surface p-5 text-sm">
            <p>Belum ada data rekomendasi aksi.</p>
            <p class="mt-1 rekomendasi-muted">
                Tambahkan rekomendasi untuk mulai mengelola saran pengurangan emisi.
            </p>
        </div>
    @endforelse
</div>

<style>
.rekomendasi-admin {
    color: var(--ct-text, #e5e7eb);
}

.rekomendasi-surface {
    background: var(--ct-surface, #111827);
}

.rekomendasi-header {
    background: var(--ct-surface, #111827);
    color: var(--ct-text, #e5e7eb);
}

.rekomendasi-border {
    border-color: var(--ct-border, rgba(148, 163, 184, 0.2));
}

.rekomendasi-muted {
    color: var(--ct-muted, #9ca3af);
}

.rekomendasi-admin table th,
.rekomendasi-admin table td {
    color: var(--ct-text, #e5e7eb);
}
</style>
@endsection
