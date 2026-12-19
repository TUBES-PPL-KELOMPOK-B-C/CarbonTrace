// KF-23 Rincian Emisi per Kategori (fitur pendukung, Alvin-111): grafik donat porsi emisi tiap kategori
// di dashboard, digambar sendiri sebagai SVG (tanpa pustaka grafik). Pergantian rentang memanggil
// GET /api/dashboard/kategori tanpa memuat ulang halaman; permintaan lama dibatalkan supaya data lama
// tidak menimpa data baru.
//
// Setiap potongan donat dan baris legenda adalah tautan ke Riwayat (modul Hadi) yang sudah tersaring
// kategori dan rentang yang sama, sehingga bisa dicapai dengan Tab dan dibacakan isinya.

const kartu = document.querySelector('[data-grafik-donat]');

if (kartu) {
    const q = (s) => kartu.querySelector(s);
    const svg = q('[data-gd-svg]');
    const isiKotak = q('[data-gd-isi]');
    const kerangka = q('[data-gd-kerangka]');
    const tengah = q('[data-gd-tengah]');
    const tengahAngka = q('[data-gd-tengah-angka]');
    const tengahLabel = q('[data-gd-tengah-label]');
    const legenda = q('[data-gd-legenda]');
    const galat = q('[data-gd-galat]');
    const tabel = q('[data-gd-tabel] tbody');
    const ringkas = q('[data-gd-ringkas]');
    const pilih = q('[data-gd-rentang]');

    const NS = 'http://www.w3.org/2000/svg';
    const R = 80;
    const KELILING = 2 * Math.PI * R;
    const kg = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const persen = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    const kurangiGerak = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let data = null;
    let permintaan = null;
    let sorotan = null; // kategori_id yang sedang ditunjuk

    const el = (nama, atribut = {}) => {
        const e = document.createElementNS(NS, nama);
        Object.entries(atribut).forEach(([k, v]) => e.setAttribute(k, v));
        return e;
    };
    const buat = (tag, kelas, teks) => {
        const e = document.createElement(tag);
        if (kelas) e.className = kelas;
        if (teks !== undefined) e.textContent = teks;
        return e;
    };

    // Warna datang dari admin (kolom categories.color): hanya heksadesimal enam digit yang dipakai
    const warnaAman = (w) => (/^#[0-9a-f]{6}$/i.test(w ?? '') ? w : '#8CA099');
    // Angka persen di atas potongan: gelap di atas warna terang, putih di atas warna gelap
    const teksDiAtas = (hex) => {
        const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
            .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
        return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.35 ? '#04130D' : '#FFFFFF';
    };
    const kalimat = (s) => `${s.nama}: ${kg.format(s.emisi)} kg CO2e, ${persen.format(s.persen)} persen`;

    const keadaan = (nama) => {
        kerangka.style.display = nama === 'memuat' ? '' : 'none';
        galat.hidden = nama !== 'galat';
        svg.style.visibility = nama === 'isi' ? 'visible' : 'hidden';
        tengah.style.visibility = nama === 'isi' ? 'visible' : 'hidden';
        legenda.style.visibility = nama === 'galat' ? 'hidden' : 'visible';
        isiKotak.setAttribute('aria-busy', nama === 'memuat' ? 'true' : 'false');
        if (nama === 'memuat') {
            legenda.replaceChildren(...Array.from({ length: Math.max(data?.segmen.length ?? 4, 2) }, () => {
                const li = buat('li', 'gd-legenda__kerangka');
                li.setAttribute('aria-hidden', 'true');
                li.append(buat('i'), buat('span'));
                return li;
            }));
        }
    };

    // Teks di tengah donat: total, atau isi kategori yang sedang ditunjuk
    const isiTengah = () => {
        const s = data?.segmen.find((k) => k.kategori_id === sorotan);
        if (s) {
            tengahAngka.textContent = `${persen.format(s.persen)}%`;
            tengahLabel.textContent = `${s.nama} · ${kg.format(s.emisi)} kg`;
        } else if (data && data.total > 0) {
            tengahAngka.textContent = kg.format(data.total);
            tengahLabel.textContent = 'kg CO2e total';
        } else {
            tengahAngka.textContent = 'Belum ada data';
            tengahLabel.textContent = 'pada rentang ini';
        }
        tengah.classList.toggle('gd-tengah--kosong', !s && !(data && data.total > 0));
    };

    const sorot = (id) => {
        sorotan = id;
        kartu.classList.toggle('gd--menyorot', id !== null);
        kartu.querySelectorAll('[data-id]').forEach((e) => e.classList.toggle('gd--aktif', Number(e.dataset.id) === id));
        isiTengah();
    };

    const gambar = (animasi) => {
        svg.replaceChildren();
        svg.append(el('circle', { class: 'gd-jalur', cx: 100, cy: 100, r: R }));

        const terisi = data.segmen.filter((s) => s.emisi > 0 && s.persen > 0);
        if (data.total <= 0 || terisi.length === 0) {
            // Total nol: donat abu-abu utuh dengan teks di tengah, bukan lingkaran hilang
            svg.classList.add('gd-svg--kosong');
            return;
        }
        svg.classList.remove('gd-svg--kosong');

        // Potongan tumbuh dari nol lewat topeng yang berputar searah jarum jam selama 400 milidetik
        const idTopeng = 'gd-tumbuh';
        const topeng = el('mask', { id: idTopeng, maskUnits: 'userSpaceOnUse', x: 0, y: 0, width: 200, height: 200 });
        const sapuan = el('circle', {
            cx: 100, cy: 100, r: R, fill: 'none', stroke: '#fff', 'stroke-width': 40,
            'stroke-dasharray': KELILING, 'stroke-dashoffset': animasi ? KELILING : 0, transform: 'rotate(-90 100 100)',
        });
        topeng.append(sapuan);
        const defs = el('defs');
        defs.append(topeng);
        svg.append(defs);

        const grup = el('g', { class: 'gd-potongan', mask: `url(#${idTopeng})` });
        const label = el('g', { class: 'gd-label', 'aria-hidden': 'true' });
        // Celah tipis di antara potongan: pembeda selain warna, juga bagi penderita buta warna
        const celah = terisi.length > 1 ? 2.2 : 0;
        let awal = 0;

        terisi.forEach((s) => {
            const warna = warnaAman(s.warna);
            const panjang = Math.max((s.persen / 100) * KELILING - celah, 1);
            const lingkaran = el('circle', {
                class: 'gd-potong', cx: 100, cy: 100, r: R, stroke: warna,
                'stroke-dasharray': `${panjang} ${KELILING - panjang}`,
                'stroke-dashoffset': -(awal + celah / 2),
                transform: 'rotate(-90 100 100)',
            });

            const wadah = s.tautan ? el('a', { href: s.tautan }) : el('g', { tabindex: 0, role: 'img' });
            wadah.setAttribute('aria-label', s.tautan ? `${kalimat(s)}. Buka riwayat aktivitas ${s.nama}` : kalimat(s));
            wadah.setAttribute('class', 'gd-potong-tautan');
            wadah.dataset.id = s.kategori_id;
            const judul = el('title');
            judul.textContent = kalimat(s);
            wadah.append(judul, lingkaran);
            grup.append(wadah);

            // Angka persen di atas potongan yang cukup lebar
            if (s.persen >= 9) {
                const sudut = ((awal + ((s.persen / 100) * KELILING) / 2) / KELILING) * 2 * Math.PI - Math.PI / 2;
                const teks = el('text', { x: 100 + R * Math.cos(sudut), y: 100 + R * Math.sin(sudut) + 4, fill: teksDiAtas(warna) });
                teks.textContent = `${Math.round(s.persen)}%`;
                label.append(teks);
            }
            awal += (s.persen / 100) * KELILING;
        });
        svg.append(grup, label);

        if (animasi) {
            label.style.opacity = '0';
            sapuan.getBoundingClientRect();
            sapuan.style.transition = 'stroke-dashoffset 400ms cubic-bezier(.3, .7, .2, 1)';
            sapuan.setAttribute('stroke-dashoffset', '0');
            label.style.transition = 'opacity 200ms ease 300ms';
            requestAnimationFrame(() => { label.style.opacity = '1'; });
        }
    };

    const isiLegenda = () => {
        const total = data.total;
        legenda.replaceChildren(...data.segmen.map((s) => {
            const li = buat('li');
            const ada = s.emisi > 0 && s.tautan;
            const butir = buat(ada ? 'a' : 'div', `gd-legenda__butir${s.emisi > 0 ? '' : ' gd-legenda__butir--nol'}`);
            if (ada) {
                butir.href = s.tautan;
                butir.title = `Buka riwayat aktivitas ${s.nama}`;
            }
            if (s.emisi > 0) butir.dataset.id = s.kategori_id;
            const kotak = buat('i');
            kotak.style.background = warnaAman(s.warna);
            const batang = buat('span', 'gd-legenda__batang');
            const isiBatang = buat('span');
            isiBatang.style.width = `${total > 0 ? s.persen : 0}%`;
            isiBatang.style.background = warnaAman(s.warna);
            batang.append(isiBatang);
            batang.setAttribute('aria-hidden', 'true');
            const rinci = buat('span', 'gd-legenda__rinci');
            rinci.append(buat('span', 'gd-legenda__persen', `${persen.format(s.persen)}%`), buat('span', 'gd-legenda__kg', `${kg.format(s.emisi)} kg`));
            butir.append(kotak, buat('span', 'gd-legenda__nama', s.nama), rinci, batang);
            li.append(butir);
            return li;
        }));
    };

    const isiTabel = () => {
        tabel.replaceChildren(...data.segmen.map((s) => {
            const baris = buat('tr');
            baris.append(buat('td', '', s.nama), buat('td', '', kg.format(s.emisi)), buat('td', '', `${persen.format(s.persen)}%`));
            return baris;
        }));
    };

    const isiRingkas = () => {
        const teratas = data.segmen.find((s) => s.emisi > 0);
        ringkas.textContent = teratas
            ? `${teratas.nama} menyumbang ${persen.format(teratas.persen)}% dari total ${kg.format(data.total)} kg CO2e.`
            : 'Belum ada catatan pada rentang ini.';
    };

    const tampilkan = (isi, animasi) => {
        data = isi;
        keadaan('isi');
        gambar(animasi && !kurangiGerak());
        isiLegenda();
        isiTabel();
        isiRingkas();
        sorot(null);
    };

    const muat = async () => {
        const opsi = pilih.selectedOptions[0];
        if (!opsi) return;
        permintaan?.abort();
        const kendali = new AbortController();
        permintaan = kendali;
        keadaan('memuat');
        ringkas.textContent = 'Memuat rincian...';

        try {
            const alamat = `${kartu.dataset.api}?mulai=${encodeURIComponent(opsi.dataset.mulai)}&selesai=${encodeURIComponent(opsi.dataset.selesai)}`;
            const jawaban = await fetch(alamat, { headers: { Accept: 'application/json' }, signal: kendali.signal });
            const isi = await jawaban.json().catch(() => ({}));
            if (kendali !== permintaan) return;
            if (!jawaban.ok) throw Object.assign(new Error(String(jawaban.status)), { pesan: isi.pesan });
            tampilkan(isi, true);
        } catch (e) {
            if (e.name === 'AbortError' || kendali !== permintaan) return;
            ringkas.textContent = '';
            q('[data-gd-galat-teks]').textContent = e.pesan ?? 'Gagal memuat rincian kategori.';
            keadaan('galat');
        }
    };

    // Menunjuk potongan atau baris legenda (kursor atau Tab) menyorot pasangannya
    const cariId = (target) => {
        const e = target.closest?.('[data-id]');
        return e && kartu.contains(e) ? Number(e.dataset.id) : null;
    };
    [svg, legenda].forEach((bagian) => {
        bagian.addEventListener('pointerover', (e) => { const id = cariId(e.target); if (id !== null) sorot(id); });
        bagian.addEventListener('pointerleave', () => { if (!kartu.contains(document.activeElement) || cariId(document.activeElement) === null) sorot(null); });
        bagian.addEventListener('focusin', (e) => sorot(cariId(e.target)));
        bagian.addEventListener('focusout', (e) => { if (cariId(e.relatedTarget ?? document.body) === null) sorot(null); });
    });

    pilih.addEventListener('change', muat);
    q('[data-gd-coba]').addEventListener('click', muat);

    await muat();
}
