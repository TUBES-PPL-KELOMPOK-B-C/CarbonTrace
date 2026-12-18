document.querySelectorAll('[data-pengumuman-banner]').forEach((banner) => {
    const id = banner.dataset.pengumumanId;
    if (id && localStorage.getItem(`carbontrace.pengumuman.tutup.${id}`) === '1') banner.hidden = true;
    banner.querySelector('[data-pengumuman-tutup]')?.addEventListener('click', () => {
        if (id) localStorage.setItem(`carbontrace.pengumuman.tutup.${id}`, '1');
        banner.hidden = true;
    });
});
