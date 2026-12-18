const preview = document.querySelector('[data-preview-uji]');
if (preview) {
    const form = preview.querySelector('[data-preview-form]');
    const input = preview.querySelector('#preview-emisi');
    const hasil = preview.querySelector('[data-preview-hasil]');
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const emisi = Number(input.value || 0);
        hasil.innerHTML = [35, 20, 15].map((nilai, index) => `<p><strong>${['Listrik', 'Transportasi', 'Makanan'][index]}</strong>: ${emisi > nilai ? 'terpicu' : 'belum terpicu'} — ambang ${nilai} kg CO2e.</p>`).join('');
    });
    preview.querySelectorAll('[data-preview-tutup]').forEach((button) => button.addEventListener('click', () => button.closest('[data-preview-card]')?.remove()));
}
