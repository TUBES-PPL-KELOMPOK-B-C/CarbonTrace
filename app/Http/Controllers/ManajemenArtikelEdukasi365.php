<?php

namespace App\Http\Controllers;

use App\Models\Article365;
use App\Models\ArticleCategorie365;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ManajemenArtikelEdukasi365 extends Controller
{
    /**
     * Menampilkan daftar artikel dengan pencarian dan filter.
     */
    public function index(Request $request)
    {
        $query = Article365::with('category');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('category')) {
            $query->where('article_category_id', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $articles = $query->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = ArticleCategorie365::all();

        return view(
            'edukasi-dan-komunitas.manajemen-artikel-edukasi-365.index',
            compact('articles', 'categories')
        );
    }

    /**
     * Menampilkan form tambah artikel.
     */
    public function create()
    {
        $categories = ArticleCategorie365::all();

        return view(
            'edukasi-dan-komunitas.manajemen-artikel-edukasi-365.form',
            compact('categories')
        );
    }

    /**
     * Menyimpan artikel baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'article_category_id' => 'required|exists:article_categories,id',
            'title' => 'required|string|max:160',
            'summary' => 'required|string|max:300',
            'content' => 'required|string|min:200',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'status' => 'required|in:draf,terbit,dicabut',
        ]);

        $validated['user_id'] = Auth::id();

        $validated['slug'] = Str::slug($validated['title'])
            . '-' . Str::lower(Str::random(6));

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')
                ->store('artikel', 'public');
        }

        if ($validated['status'] === 'terbit') {
            $validated['published_at'] = now();
        } else {
            $validated['published_at'] = null;
        }

        Article365::create($validated);

        return redirect()
            ->route('artikel-edukasi.index')
            ->with('sukses', 'Artikel berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit artikel.
     */
    public function edit(Article365 $article)
    {
        $categories = ArticleCategorie365::all();

        return view(
            'edukasi-dan-komunitas.manajemen-artikel-edukasi-365.form',
            compact('article', 'categories')
        );
    }

    /**
     * Memperbarui artikel.
     */
    public function update(Request $request, Article365 $article)
    {
        $validated = $request->validate([
            'article_category_id' => 'required|exists:article_categories,id',
            'title' => 'required|string|max:160',
            'summary' => 'required|string|max:300',
            'content' => 'required|string|min:200',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'status' => 'required|in:draf,terbit,dicabut',
        ]);

        // Slug hanya berubah jika judul artikel berubah.
        if ($article->title !== $validated['title']) {
            $validated['slug'] = Str::slug($validated['title'])
                . '-' . Str::lower(Str::random(6));
        }

        // Mengganti gambar sampul jika ada gambar baru.
        if ($request->hasFile('cover_image')) {
            if ($article->cover_image) {
                Storage::disk('public')->delete($article->cover_image);
            }

            $validated['cover_image'] = $request->file('cover_image')
                ->store('artikel', 'public');
        }

        // Mengatur tanggal publikasi berdasarkan status.
        if ($validated['status'] === 'terbit' && !$article->published_at) {
            $validated['published_at'] = now();
        } elseif ($validated['status'] !== 'terbit') {
            $validated['published_at'] = null;
        }

        $article->update($validated);

        return redirect()
            ->route('artikel-edukasi.index')
            ->with('sukses', 'Artikel berhasil diperbarui.');
    }

    /**
     * Menghapus artikel.
     */
    public function destroy(Article365 $article)
    {
        if ($article->cover_image) {
            Storage::disk('public')->delete($article->cover_image);
        }

        $article->delete();

        return redirect()
            ->route('artikel-edukasi.index')
            ->with('sukses', 'Artikel berhasil dihapus.');
    }
}
