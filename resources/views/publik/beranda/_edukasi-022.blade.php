@php
    $daftarArtikel = $articles ?? collect();

    $artikelFallback = [
        [
            'kategori' => 'Gaya Hidup Berkelanjutan',
            'judul' => 'Mulai dari Kebiasaan Kecil untuk Mengurangi Jejak Karbon',
            'ringkasan' => 'Langkah sederhana dalam kehidupan sehari-hari dapat membantu mengurangi dampak terhadap lingkungan.',
        ],
        [
            'kategori' => 'Energi dan Lingkungan',
            'judul' => 'Menggunakan Energi secara Lebih Bijak',
            'ringkasan' => 'Kenali cara menggunakan energi secara efisien untuk mendukung lingkungan yang lebih baik.',
        ],
        [
            'kategori' => 'Pengelolaan Sampah',
            'judul' => 'Mengelola Sampah Mulai dari Rumah',
            'ringkasan' => 'Memilah dan mengelola sampah merupakan salah satu langkah untuk menjaga lingkungan.',
        ],
    ];
@endphp

<section class="lp-bagian lp-bagian--alt" id="edukasi" aria-labelledby="lp-edukasi-judul">
    <div class="lp-wadah">

        <header class="lp-kepala" data-muncul>
            <p class="lp-label">EDUKASI</p>
            <h2 class="lp-judul-bagian" id="lp-edukasi-judul">
                Pahami alasan di balik angkanya.
            </h2>
        </header>

        <div class="lp-kisi-3">

            @forelse ($daftarArtikel as $article)

                <article class="lp-artikel" data-muncul>

                    <div class="lp-artikel__gambar lp-artikel__gambar--1">
                        @if ($article->cover_image)
                            <img
                                src="{{ asset('storage/' . $article->cover_image) }}"
                                alt="{{ $article->title }}"
                                style="width: 100%; height: 100%; object-fit: cover;"
                            >
                        @else
                            <svg viewBox="0 0 200 110" aria-hidden="true">
                                <path class="lp-ilus__tanah" d="M0 92H200"/>
                                <path class="lp-ilus__garis" d="M100 85V40M100 55C70 55 65 30 65 30C90 25 100 40 100 55ZM100 65C130 65 140 40 140 40C115 35 100 50 100 65Z"/>
                            </svg>
                        @endif
                    </div>

                    <div class="lp-artikel__isi">
                        <span class="ct-pelat ct-pelat--aman">
                            {{ $article->category->name ?? 'Edukasi' }}
                        </span>

                        <h3 class="lp-artikel__judul">
                            {{ $article->title }}
                        </h3>

                        <p class="lp-artikel__ringkasan">
                            {{ $article->summary }}
                        </p>

                        <p class="lp-artikel__waktu">
                            <svg class="lp-ikon-kecil" viewBox="0 0 24 24"
                                aria-hidden="true" focusable="false">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M12 7v5l3 2"/>
                            </svg>
                            {{ $article->published_at
                                ? $article->published_at->format('d M Y')
                                : 'Artikel Edukasi' }}
                        </p>
                    </div>

                </article>

            @empty

                @foreach ($artikelFallback as $fallback)

                    <article class="lp-artikel" data-muncul>

                        <div class="lp-artikel__gambar lp-artikel__gambar--1">
                            <svg viewBox="0 0 200 110" aria-hidden="true">
                                <path class="lp-ilus__tanah" d="M0 92H200"/>
                                <path class="lp-ilus__garis" d="M100 85V40M100 55C70 55 65 30 65 30C90 25 100 40 100 55ZM100 65C130 65 140 40 140 40C115 35 100 50 100 65Z"/>
                            </svg>
                        </div>

                        <div class="lp-artikel__isi">
                            <span class="ct-pelat ct-pelat--aman">
                                {{ $fallback['kategori'] }}
                            </span>

                            <h3 class="lp-artikel__judul">
                                {{ $fallback['judul'] }}
                            </h3>

                            <p class="lp-artikel__ringkasan">
                                {{ $fallback['ringkasan'] }}
                            </p>

                            <p class="lp-artikel__waktu">
                                Artikel Edukasi
                            </p>
                        </div>

                    </article>

                @endforeach

            @endforelse

        </div>
    </div>
</section>

<style>
    .lp-artikel__ringkasan {
        color: var(--ct-text-muted, #A8BBB4);
        font-size: 0.9rem;
        line-height: 1.6;
        margin-top: 8px;
        margin-bottom: 16px;
    }
</style>
