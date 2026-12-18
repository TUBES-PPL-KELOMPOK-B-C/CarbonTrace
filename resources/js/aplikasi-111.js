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

// Latar gelombang air cair berbasis shader WebGL GPU (layouts/_latar-111.blade.php):
// Mendistorsi UV gambar latar-air-111.jpg per-piksel dengan 3 oktaf gelombang & riak air
// yang saling bersilangan (tanpa rotasi/geser kaku, tanpa mengubah palet warna asli,
// looping halus tanpa putus, dan sangat ringan di GPU sehingga scroll tetap mulus 120fps).
(() => {
    const wadah = document.querySelector('[data-latar-air]');
    const kanvas = wadah?.querySelector('[data-latar-kanvas]');
    const sumber = wadah?.dataset.latarAir;
    if (!wadah || !kanvas || !sumber) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const gl = kanvas.getContext('webgl', {
        alpha: false,
        antialias: false,
        depth: false,
        stencil: false,
        powerPreference: 'low-power',
        preserveDrawingBuffer: false,
    });
    if (!gl) return;

    const vsSrc = `
        attribute vec2 a_pos;
        varying vec2 v_uv;
        void main() {
            v_uv = a_pos * 0.5 + 0.5;
            v_uv.y = 1.0 - v_uv.y;
            gl_Position = vec4(a_pos, 0.0, 1.0);
        }
    `;

    const fsSrc = `
        #ifdef GL_FRAGMENT_PRECISION_HIGH
        precision highp float;
        #else
        precision mediump float;
        #endif
        uniform sampler2D u_tex;
        uniform vec2 u_res;
        uniform vec2 u_texRes;
        uniform float u_time;
        varying vec2 v_uv;

        vec2 coverUv(vec2 uv) {
            float screenAspect = u_res.x / max(u_res.y, 1.0);
            float texAspect = u_texRes.x / max(u_texRes.y, 1.0);
            vec2 scale = (screenAspect > texAspect)
                ? vec2(1.0, texAspect / screenAspect)
                : vec2(screenAspect / texAspect, 1.0);
            return (uv - 0.5) * scale + 0.5;
        }

        // Medan distorsi cairan organik 3 oktaf (alunan besar + arus silang + riak halus)
        vec2 riakAir(vec2 p, float t, out float kilau) {
            float w1 = sin(p.x * 3.8 + t * 0.92 + cos(p.y * 3.1 - t * 0.62) * 1.25);
            float w2 = cos(p.y * 4.2 - t * 0.78 + sin(p.x * 3.3 + t * 0.68) * 1.25);

            float d1 = p.x * 6.4 + p.y * 4.6;
            float d2 = p.x * 4.5 - p.y * 6.6;
            float w3 = sin(d1 - t * 1.32 + w2 * 0.72);
            float w4 = cos(d2 + t * 1.14 + w1 * 0.72);

            float w5 = sin(p.x * 11.8 - p.y * 8.6 + t * 2.05 + w4 * 0.55);
            float w6 = cos(p.x * 9.2 + p.y * 12.2 - t * 1.85 + w3 * 0.55);

            kilau = (w3 + w5) * 0.042;
            return vec2(
                w1 * 0.042 + w3 * 0.022 + w5 * 0.0085,
                w2 * 0.038 + w4 * 0.022 + w6 * 0.0085
            );
        }

        void main() {
            vec2 base = coverUv(v_uv);

            float k1;
            vec2 disp1 = riakAir(base, u_time, k1);
            vec2 uv1 = base + disp1;

            float k2;
            vec2 p2 = base * 1.12 + vec2(0.37, 0.21);
            vec2 disp2 = riakAir(p2, -u_time * 0.84 + 2.4, k2);
            vec2 uv2 = base + disp2 * 1.15 + vec2(0.024 * sin(u_time * 0.42), 0.020 * cos(u_time * 0.36));

            vec3 c1 = texture2D(u_tex, uv1).rgb;
            vec3 c2 = texture2D(u_tex, uv2).rgb;

            // Padukan dua lapis riak dari tekstur yang sama sehingga palet warna asli tetap utuh
            vec3 warna = mix(c1, c2, 0.34);
            warna *= (1.0 + (k1 + k2) * 0.55);

            gl_FragColor = vec4(warna, 1.0);
        }
    `;

    const kompilasi = (tipe, kode) => {
        const s = gl.createShader(tipe);
        gl.shaderSource(s, kode);
        gl.compileShader(s);
        if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) {
            gl.deleteShader(s);
            return null;
        }
        return s;
    };

    const vs = kompilasi(gl.VERTEX_SHADER, vsSrc);
    const fs = kompilasi(gl.FRAGMENT_SHADER, fsSrc);
    if (!vs || !fs) return;

    const prog = gl.createProgram();
    gl.attachShader(prog, vs);
    gl.attachShader(prog, fs);
    gl.linkProgram(prog);
    if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return;
    gl.useProgram(prog);

    const buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);

    const locPos = gl.getAttribLocation(prog, 'a_pos');
    gl.enableVertexAttribArray(locPos);
    gl.vertexAttribPointer(locPos, 2, gl.FLOAT, false, 0, 0);

    const locRes = gl.getUniformLocation(prog, 'u_res');
    const locTexRes = gl.getUniformLocation(prog, 'u_texRes');
    const locTime = gl.getUniformLocation(prog, 'u_time');

    const aturUkuran = () => {
        // Skala 0.65x (maks 1280px) lalu diperhalus bilinear GPU: tampil sangat lembut seperti air & <0.3ms/frame
        const skala = Math.min(0.65 * (window.devicePixelRatio || 1), 1);
        const w = Math.max(320, Math.min(1280, Math.round(window.innerWidth * skala)));
        const h = Math.max(240, Math.min(768, Math.round(window.innerHeight * skala)));
        if (kanvas.width !== w || kanvas.height !== h) {
            kanvas.width = w;
            kanvas.height = h;
            gl.viewport(0, 0, w, h);
        }
        gl.uniform2f(locRes, window.innerWidth, window.innerHeight);
    };

    const gbr = new Image();
    gbr.decoding = 'async';
    gbr.onload = () => {
        // Salin ke kanvas pangkat-dua (1024x512) agar MIRRORED_REPEAT berjalan di WebGL1 & WebGL2 tanpa jahitan tepi
        const pot = document.createElement('canvas');
        pot.width = 1024;
        pot.height = 512;
        pot.getContext('2d')?.drawImage(gbr, 0, 0, pot.width, pot.height);

        const tex = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.MIRRORED_REPEAT);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.MIRRORED_REPEAT);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, pot);

        gl.uniform2f(locTexRes, gbr.naturalWidth || 736, gbr.naturalHeight || 414);
        aturUkuran();
        window.addEventListener('resize', aturUkuran, { passive: true });

        let raf = 0;
        let berjalan = true;
        const mulai = performance.now();

        const gambar = (sekarang) => {
            if (!berjalan) return;
            gl.uniform1f(locTime, (sekarang - mulai) * 0.001);
            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
            raf = requestAnimationFrame(gambar);
        };

        // Render frame pertama dulu lalu munculkan kanvas dengan mulus
        gl.uniform1f(locTime, 0);
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
        wadah.classList.add('ap-latar--aktif');
        raf = requestAnimationFrame(gambar);

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                berjalan = false;
                cancelAnimationFrame(raf);
            } else if (!berjalan) {
                berjalan = true;
                raf = requestAnimationFrame(gambar);
            }
        });

        kanvas.addEventListener('webglcontextlost', (e) => {
            e.preventDefault();
            berjalan = false;
            cancelAnimationFrame(raf);
            wadah.classList.remove('ap-latar--aktif');
        });
    };
    gbr.src = sumber;
})();
