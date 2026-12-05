
<section class="lp-bagian lp-bagian--alt" id="edukasi" aria-labelledby="lp-edukasi-judul">
    <div class="lp-wadah">

        <header class="lp-kepala" data-muncul>
            <p class="lp-label">EDUKASI</p>
            <h2 class="lp-judul-bagian" id="lp-edukasi-judul">
                Pahami alasan di balik angkanya.
            </h2>
        </header>

        <div class="lp-kisi-3">
            @forelse ($articles as $article)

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

                        <p>{{ $article->summary }}</p>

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

                <p>Belum ada artikel edukasi yang diterbitkan.</p>

            @endforelse
        </div>

    </div>
</section>
