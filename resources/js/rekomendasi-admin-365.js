const panelUji = document.querySelector('[data-uji-pemicu]');

if (panelUji) {
    const form = panelUji.querySelector('[data-uji-form]');
    const hasil = panelUji.querySelector('[data-uji-hasil]');
    const tombol = form.querySelector('button[type="submit"]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const escapeHtml = (nilai) => String(nilai ?? '').replace(/[&<>'"]/g, (karakter) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[karakter]));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        tombol.disabled = true;
        tombol.setAttribute('aria-busy', 'true');
        hasil.hidden = false;
        hasil.textContent = 'Memuat hasil uji...';
        try {
            const respons = await fetch(panelUji.dataset.api, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(Object.fromEntries(new FormData(form))) });
            const jawaban = await respons.json();
            if (!respons.ok) throw new Error(Object.values(jawaban.errors || {}).flat()[0] || 'Uji pemicu gagal.');
            hasil.innerHTML = `<p class="rekomendasi-uji__berhasil">${escapeHtml(jawaban.pesan)}</p><ul>${(jawaban.data || []).map((item) => `<li><strong>${escapeHtml(item.judul)}</strong>: ${item.terpicu ? 'terpicu' : 'belum terpicu'} pada ${escapeHtml(item.emisi_uji)} kg, ambang ${escapeHtml(item.ambang)} kg.</li>`).join('')}</ul>`;
        } catch (error) { hasil.innerHTML = `<p class="rekomendasi-uji__gagal">${escapeHtml(error.message)}</p>`; }
        finally { tombol.disabled = false; tombol.removeAttribute('aria-busy'); }
    });
}
