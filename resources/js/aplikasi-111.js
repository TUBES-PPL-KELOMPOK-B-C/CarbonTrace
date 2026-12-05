// Kerangka aplikasi (layouts.aplikasi-111), dimuat di semua halaman setelah masuk.

// Komponen <x-modal> dan <x-panel-geser> disembunyikan dengan tiga cara sekaligus: kelas "hidden",
// atribut hidden, dan style display:none. Atribut hidden dipaksa tersembunyi oleh Tailwind
// (display:none !important), sehingga skrip yang hanya menghapus kelas "hidden" tidak pernah bisa
// memunculkan jendelanya. Di sini atribut dan style mengikuti kelasnya, apa pun skrip pembukanya.
const selaraskan = (latar) => {
    const sembunyi = latar.classList.contains('hidden');
    if (latar.hasAttribute('hidden') !== sembunyi) latar.toggleAttribute('hidden', sembunyi);
    const display = sembunyi ? 'none' : '';
    if (latar.style.display !== display) latar.style.display = display;
};

document.querySelectorAll('.ct-latar-belakang').forEach((latar) => {
    selaraskan(latar);
    new MutationObserver(() => selaraskan(latar)).observe(latar, { attributes: true, attributeFilter: ['class'] });
});

// Drill-down menu samping: pilihan buka/tutup tiap kelompok diingat di browser ini (kunci "ct-menu-<kelompok>").
// Pilihan tersimpan diterapkan oleh skrip kecil di layouts/aplikasi-111.blade.php sebelum halaman tampil;
// kelompok yang memuat halaman aktif selalu terbuka supaya posisi pengguna tetap terlihat.
const simpan = (kunci, nilai) => { try { localStorage.setItem(kunci, nilai); } catch { /* penyimpanan diblokir: abaikan */ } };

document.querySelectorAll('details.ap-kelompok[data-kelompok]').forEach((kelompok) => {
    const kunci = `ct-menu-${kelompok.dataset.kelompok}`;

    // Disimpan saat summary diklik (juga Enter/Spasi), bukan lewat event "toggle",
    // karena "toggle" ikut terpicu oleh atribut open bawaan saat halaman dimuat.
    kelompok.querySelector(':scope > summary')?.addEventListener('click', () => simpan(kunci, kelompok.open ? '0' : '1'));
});

// Lonceng notifikasi: panel dibuka-tutup lewat tombol, tertutup saat klik di luar atau tombol Esc.
document.querySelectorAll('[data-notif]').forEach((wadah) => {
    const tombol = wadah.querySelector('[data-notif-tombol]');
    const panel = wadah.querySelector('[data-notif-panel]');
    if (!tombol || !panel) return;

    const atur = (buka) => {
        panel.hidden = !buka;
        tombol.setAttribute('aria-expanded', String(buka));
    };

    tombol.addEventListener('click', () => atur(panel.hidden));
    document.addEventListener('click', (e) => { if (!panel.hidden && !wadah.contains(e.target)) atur(false); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !panel.hidden) {
            atur(false);
            tombol.focus();
        }
    });
});

// Sidebar: posisi gulirnya disimpan sebelum pindah halaman, lalu dipulihkan oleh skrip kecil
// di layouts/aplikasi-111.blade.php, supaya menu tidak melompat kembali ke atas.
const sisi = document.querySelector('.ap-sisi');
if (sisi) {
    window.addEventListener('pagehide', () => {
        try { sessionStorage.setItem('ct-sisi-gulir', String(sisi.scrollTop)); } catch { /* diblokir: abaikan */ }
    });
}

// Akun antartab. Semua tab di satu browser memakai satu cookie login, jadi masuk atau keluar di
// satu tab ikut mengganti akun di tab lain. Tab yang tertinggal tidak diam-diam berganti: ia
// menutup halamannya dengan pemberitahuan dan tombol muat ulang. Kabarnya lewat localStorage
// (kunci "ct-akun"), yang memicu event "storage" di tab lain pada browser yang sama.
const akunTab = { id: document.body.dataset.akunId, nama: document.body.dataset.akunNama };
const kabarkanAkun = (isi) => { try { localStorage.setItem('ct-akun', JSON.stringify({ ...isi, waktu: Date.now() })); } catch { /* diblokir: abaikan */ } };

const tutupTab = (pesan) => {
    if (document.querySelector('.ap-akun-berganti')) return;
    const lapisan = document.createElement('div');
    lapisan.className = 'ap-akun-berganti';
    lapisan.setAttribute('role', 'alertdialog');
    lapisan.setAttribute('aria-modal', 'true');
    lapisan.setAttribute('aria-labelledby', 'ap-akun-berganti-judul');
    lapisan.innerHTML = `
        <div class="ap-akun-berganti__kotak">
            <h2 id="ap-akun-berganti-judul">Akun di tab ini sudah berganti</h2>
            <p></p>
            <p class="ap-akun-berganti__saran">Untuk memakai akun admin dan pengguna bersamaan, buka salah satunya di jendela InPrivate/Incognito.</p>
            <button type="button" class="ct-tombol ct-tombol--utama">Muat ulang</button>
        </div>`;
    lapisan.querySelector('p').textContent = pesan;
    lapisan.querySelector('button').addEventListener('click', () => window.location.reload());
    document.body.append(lapisan);
    lapisan.querySelector('button').focus();
};

if (akunTab.id) {
    kabarkanAkun({ id: akunTab.id, nama: akunTab.nama });

    window.addEventListener('storage', (e) => {
        if (e.key !== 'ct-akun' || !e.newValue) return;
        let baru;
        try { baru = JSON.parse(e.newValue); } catch { return; }
        if (baru.id === akunTab.id) return;
        tutupTab(baru.id
            ? `Di tab lain kamu masuk sebagai ${baru.nama}. Halaman ini masih menampilkan akun ${akunTab.nama} dan tidak bisa dipakai lagi.`
            : `Akun ${akunTab.nama} sudah keluar di tab lain.`);
    });

    document.querySelectorAll('[data-form-keluar]').forEach((form) => {
        form.addEventListener('submit', () => kabarkanAkun({ id: null }));
    });
}

// Menu titik tiga (komponen bersama .ct-menu-titik-tiga) di dalam .ct-tabel-wadah: wadah itu bergulir
// mendatar (overflow-x:auto), sehingga menu pada baris terakhir terpotong dan tombol Hapus nyaris tak
// terlihat. Saat menu terbuka, posisinya dihitung terhadap layar (position: fixed) supaya keluar dari
// potongan wadah; bila ruang di bawah tidak cukup, menu dibuka ke atas.
const letakkanMenu = (menu) => {
    if (menu.classList.contains('hidden')) {
        menu.style.cssText = '';
        return;
    }
    const tombol = menu.parentElement.querySelector('button');
    if (!tombol) return;
    const kotak = tombol.getBoundingClientRect();
    menu.style.position = 'fixed';
    menu.style.right = `${Math.max(8, window.innerWidth - kotak.right)}px`;
    menu.style.left = 'auto';
    const tinggi = menu.offsetHeight;
    const atas = kotak.bottom + 4 + tinggi > window.innerHeight ? kotak.top - 4 - tinggi : kotak.bottom + 4;
    menu.style.top = `${Math.max(8, atas)}px`;
    menu.style.marginTop = '0';
};

document.querySelectorAll('.ct-menu-titik-tiga__dropdown').forEach((menu) => {
    new MutationObserver(() => letakkanMenu(menu)).observe(menu, { attributes: true, attributeFilter: ['class'] });
});
// Saat halaman atau tabel digulir, menu yang terbuka ikut berpindah bersama tombolnya.
window.addEventListener('scroll', () => {
    document.querySelectorAll('.ct-menu-titik-tiga__dropdown:not(.hidden)').forEach(letakkanMenu);
}, { capture: true, passive: true });
window.addEventListener('resize', () => {
    document.querySelectorAll('.ct-menu-titik-tiga__dropdown:not(.hidden)').forEach(letakkanMenu);
});

// Animasi pembuka sekali sesudah masuk (lapisan [data-intro] di layouts/aplikasi-111.blade.php).
// 1. Lambang dan nama tampil di tengah layar selama kira-kira satu detik (animasi CSS).
// 2. Lambang melayang ke lambang sidebar sambil mengecil, latar memudar, kartu dashboard naik bergantian.
// 3. Lapisan dihapus, lalu sapaan "Halo, selamat datang" tampil penuh empat detik.
// Bila pengguna memilih mengurangi gerakan, semuanya dilewati dan sapaan tampil seperti biasa.
const intro = document.querySelector('[data-intro]');
if (intro) {
    const badan = document.body;
    const tunda = (ms) => new Promise((selesai) => setTimeout(selesai, ms));
    const toast = document.getElementById('ct-toast');

    // Sapaan ditahan sampai animasi selesai. Id-nya diganti (dan tidak dikembalikan) supaya penghapus
    // empat detik milik <x-notifikasi>, yang dihitung sejak halaman dimuat, tidak menemukannya; empat
    // detiknya dihitung ulang sejak sapaan benar-benar terlihat.
    const tahanSapaan = () => {
        if (!toast) return;
        toast.id = 'ct-toast-sapaan';
        toast.style.display = 'none';
    };
    const tampilkanSapaan = () => {
        if (!toast || !toast.isConnected) return;
        toast.style.display = '';
        setTimeout(() => toast.remove(), 4000);
    };
    const akhiri = () => {
        intro.remove();
        badan.classList.add('ap--intro-mendarat');
        tampilkanSapaan();
        // Kelas dilepas setelah kartu terakhir selesai naik, supaya efek hover kartu kembali berlaku.
        setTimeout(() => badan.classList.remove('ap--intro', 'ap--intro-js', 'ap--intro-tiba', 'ap--intro-mendarat'), 1200);
    };

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !intro.animate) {
        intro.remove();
        badan.classList.remove('ap--intro');
    } else {
        badan.classList.add('ap--intro-js');
        tahanSapaan();

        (async () => {
            try {
                await tunda(1050);
                const lambang = intro.querySelector('[data-intro-lambang]');
                const tujuan = document.querySelector('.ap-merek__lambang');
                const dari = lambang.getBoundingClientRect();
                const ke = tujuan?.getBoundingClientRect();
                const gerak = { duration: 700, easing: 'cubic-bezier(.65, 0, .35, 1)', fill: 'forwards' };

                badan.classList.add('ap--intro-tiba');
                intro.querySelectorAll('[data-intro-teks]').forEach((teks) => teks.animate(
                    [{ opacity: 1 }, { opacity: 0, transform: 'translateY(-8px)' }],
                    { duration: 220, easing: 'ease-in', fill: 'forwards' },
                ));
                intro.querySelector('[data-intro-latar]').animate(
                    [{ opacity: 1 }, { opacity: 0 }],
                    { duration: 520, delay: 160, easing: 'ease-out', fill: 'forwards' },
                );

                // Sidebar tersembunyi di layar sempit: lambang cukup mengecil dan memudar di tempat.
                const terbang = ke && ke.width > 0
                    ? lambang.animate([
                        { transform: 'none' },
                        {
                            transform: `translate(${ke.left + ke.width / 2 - (dari.left + dari.width / 2)}px, ${ke.top + ke.height / 2 - (dari.top + dari.height / 2)}px) scale(${ke.width / dari.width})`,
                            filter: 'drop-shadow(0 0 0 transparent)',
                        },
                    ], gerak)
                    : lambang.animate([{ transform: 'none', opacity: 1 }, { transform: 'scale(.4)', opacity: 0 }], { ...gerak, duration: 450 });

                await terbang.finished;
            } finally {
                akhiri();
            }
        })();
    }
}
