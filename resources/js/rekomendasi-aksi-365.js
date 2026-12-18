const kartuRekomendasi = document.querySelector('[data-rekomendasi-aksi]');

if (kartuRekomendasi) {
    const daftar = kartuRekomendasi.querySelector('[data-rekom-daftar]');
    const memuat = kartuRekomendasi.querySelector('[data-rekom-memuat]');
    const kosong = kartuRekomendasi.querySelector('[data-rekom-kosong]');
    const galat = kartuRekomendasi.querySelector('[data-rekom-galat]');

    const tampilkan = (bagian) => {
        [memuat, daftar, kosong, galat].forEach((item) => { item.hidden = item !== bagian; });
        kartuRekomendasi.setAttribute('aria-busy', bagian === memuat ? 'true' : 'false');
    };

    const escapeHtml = (nilai) => String(nilai ?? '').replace(/[&<>'"]/g, (karakter) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
    }[karakter]));

    const muat = async () => {
        tampilkan(memuat);
        try {
            const respons = await fetch(kartuRekomendasi.dataset.api, { headers: { Accept: 'application/json' } });
            if (!respons.ok) throw new Error('Gagal mengambil rekomendasi');
            const jawaban = await respons.json();
            const data = Array.isArray(jawaban.data) ? jawaban.data : [];
            if (data.length === 0) { tampilkan(kosong); return; }
            daftar.innerHTML = data.map((item) => `
                <article class="ds-rekom__item">
                    <span class="ds-rekom__ikon" style="--rekom-warna:${escapeHtml(item.kategori?.warna || '#10B981')}">${escapeHtml((item.kategori?.nama || 'A').slice(0, 1).toUpperCase())}</span>
                    <div class="ds-rekom__isi"><p class="ds-rekom__kategori">${escapeHtml(item.kategori?.nama || 'Kategori emisi')}</p><h3>${escapeHtml(item.judul)}</h3><p>${escapeHtml(item.isi)}</p><small>${escapeHtml(item.pemicu)}</small></div>
                    <button class="ds-rekom__tutup" type="button" data-tutup-rekom="${escapeHtml(item.id)}" aria-label="Sembunyikan rekomendasi ${escapeHtml(item.judul)}">×</button>
                </article>`).join('');
            tampilkan(daftar);
        } catch { tampilkan(galat); }
    };

    daftar.addEventListener('click', async (event) => {
        const tombol = event.target.closest('[data-tutup-rekom]');
        if (!tombol) return;
        tombol.disabled = true;
        await fetch(`/api/rekomendasi/${encodeURIComponent(tombol.dataset.tutupRekom)}/tutup`, {
            method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }
        });
        tombol.closest('.ds-rekom__item')?.remove();
        if (!daftar.children.length) tampilkan(kosong);
    });

    galat.querySelector('[data-rekom-coba]').addEventListener('click', muat);
    muat();
}
