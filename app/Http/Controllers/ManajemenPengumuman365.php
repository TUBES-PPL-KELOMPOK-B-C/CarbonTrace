<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanManajemenPengumuman365;
use App\Models\Announcement365;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ManajemenPengumuman365 extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Announcement365::class);
        $pengumuman = Announcement365::query()->latest('start_date')->latest('id')->paginate(10);

        return view('edukasi-dan-komunitas.manajemen-pengumuman-365.index', compact('pengumuman'));
    }

    public function create(): View
    {
        Gate::authorize('create', Announcement365::class);
        return view('edukasi-dan-komunitas.manajemen-pengumuman-365.form', ['pengumuman' => new Announcement365()]);
    }

    public function store(SimpanManajemenPengumuman365 $request): RedirectResponse
    {
        Gate::authorize('create', Announcement365::class);
        Announcement365::create($request->validated() + ['user_id' => $request->user()->id]);

        return redirect()->route('umum.index')->with('sukses', 'Pengumuman berhasil ditambahkan.');
    }

    public function edit(Announcement365 $pengumuman): View
    {
        Gate::authorize('update', $pengumuman);
        return view('edukasi-dan-komunitas.manajemen-pengumuman-365.form', compact('pengumuman'));
    }

    public function update(SimpanManajemenPengumuman365 $request, Announcement365 $pengumuman): RedirectResponse
    {
        Gate::authorize('update', $pengumuman);
        $pengumuman->update($request->validated());

        return redirect()->route('umum.index')->with('sukses', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement365 $pengumuman): RedirectResponse
    {
        Gate::authorize('delete', $pengumuman);
        $pengumuman->delete();

        return redirect()->route('umum.index')->with('sukses', 'Pengumuman berhasil dihapus.');
    }

    public function aktif(): JsonResponse
    {
        $pengumuman = Announcement365::active()->latest('start_date')->latest('id')->first();

        return response()->json([
            'ada' => $pengumuman !== null,
            'pengumuman' => $pengumuman ? [
                'id' => $pengumuman->id,
                'judul' => $pengumuman->title,
                'isi' => $pengumuman->content,
                'mulai' => $pengumuman->start_date?->toDateString(),
                'selesai' => $pengumuman->end_date?->toDateString(),
            ] : null,
        ]);
    }
}
