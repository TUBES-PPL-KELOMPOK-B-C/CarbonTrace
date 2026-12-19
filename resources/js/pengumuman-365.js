document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-pengumuman-banner]').forEach((banner) => {
        const key = banner.dataset.pengumumanKey;

        if (key && localStorage.getItem(`carbontrace.pengumuman.tutup.${key}`) === '1') {
            banner.hidden = true;
        }

        banner.querySelector('[data-pengumuman-tutup]')?.addEventListener('click', () => {
            if (key) {
                localStorage.setItem(`carbontrace.pengumuman.tutup.${key}`, '1');
            }

            banner.hidden = true;
        });
    });
});