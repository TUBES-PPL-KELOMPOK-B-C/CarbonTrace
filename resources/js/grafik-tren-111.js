// KF-22 Grafik Tren Emisi (fitur pendukung, Alvin-111): grafik garis emisi harian di dashboard.
// Digambar sendiri sebagai SVG (tanpa pustaka grafik). Pergantian rentang memanggil
// GET /api/dashboard/tren tanpa memuat ulang halaman; permintaan lama dibatalkan supaya data lama
// tidak menimpa data baru.

const kartu = document.querySelector('[data-grafik-tren]');

if (kartu) {
    const q = (s) => kartu.querySelector(s);
    const svg = q('[data-gt-svg]');
    const wadah = q('[data-gt-wadah]');
    const kerangka = q('[data-gt-kerangka]');
    const kosong = q('[data-gt-kosong]');
    const galat = q('[data-gt-galat]');
    const tip = q('[data-gt-tip]');
    const tabel = q('[data-gt-tabel] tbody');
    const judul = q('[data-gt-judul]');
    const ringkas = q('[data-gt-ringkas]');
    const tombol = [...kartu.querySelectorAll('[data-rentang]')];

    const NS = 'http://www.w3.org/2000/svg';
    const NAMA = { 7: '7 hari', 30: '30 hari', target: 'periode target' };
    const angka = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const angkaSumbu = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
    const tglPendek = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', timeZone: 'UTC' });
    const tglPanjang = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
    const keTanggal = (s) => new Date(`${s}T00:00:00Z`);
    const layar = (kueri) => window.matchMedia(kueri).matches;

    let data = null;
    let rentang = '7';
    let permintaan = null;
    let sorot = null; // indeks titik yang sedang ditunjuk
    let ukur = null; // fungsi posisi dari gambar terakhir
    let tahap = 'isi'; // isi, memuat, atau galat

    const el = (nama, atribut = {}) => {
        const e = document.createElementNS(NS, nama);
        Object.entries(atribut).forEach(([k, v]) => e.setAttribute(k, v));
        return e;
    };

    const keadaan = (nama) => {
        tahap = nama;
        kerangka.hidden = nama !== 'memuat';
        galat.hidden = nama !== 'galat';
        if (nama !== 'isi') kosong.hidden = true;
        svg.style.visibility = nama === 'isi' ? 'visible' : 'hidden';
        wadah.setAttribute('aria-busy', nama === 'memuat' ? 'true' : 'false');
        tip.hidden = true;
    };

    const isiTabel = () => {
        tabel.replaceChildren(...data.titik.map((t) => {
            const baris = document.createElement('tr');
            const tgl = document.createElement('td');
            const nilai = document.createElement('td');
            tgl.textContent = tglPanjang.format(keTanggal(t.tanggal));
            nilai.textContent = angka.format(t.emisi);
            baris.append(tgl, nilai);
            return baris;
        }));
    };

    const isiRingkas = () => {
        const total = data.titik.reduce((s, t) => s + t.emisi, 0);
        const rata = total / data.titik.length;
        let teks = `Total ${angka.format(total)} kg CO2e, rata-rata ${angka.format(rata)} kg per hari.`;
        if (data.pembanding > 0 && total > 0) {
            const selisih = Math.round(((rata - data.pembanding) / data.pembanding) * 100);
            if (selisih === 0) {
                teks += ' Sama dengan periode sebelumnya.';
            } else {
                const arah = selisih < 0 ? 'lebih rendah' : 'lebih tinggi';
                teks += ` ${Math.abs(selisih)}% ${arah} dari periode sebelumnya.`;
            }
        }
        ringkas.textContent = teks;
    };

    const gambar = (animasi = false) => {
        if (!data) return;
        const W = Math.max(wadah.clientWidth, 200);
        const H = wadah.clientHeight;
        const kiri = 40;
        const kanan = 12;
        const atas = 16;
        const bawah = 26;
        const { titik } = data;
        const n = titik.length;
        const puncak = Math.max(0, data.pembanding, ...titik.map((t) => t.emisi));
        const skala = puncak > 0 ? puncak * 1.15 : 1;
        const x = (i) => kiri + (n > 1 ? i / (n - 1) : 0.5) * (W - kiri - kanan);
        const y = (v) => atas + (1 - v / skala) * (H - atas - bawah);
        ukur = { x, y, kiri, kanan, W, H, n };

        svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
        svg.replaceChildren();

        // Garis bantu dan angka sumbu tegak
        const bantu = el('g', { class: 'gt-bantu' });
        for (let k = 0; k <= 3; k++) {
            const nilai = (skala * k) / 3;
            bantu.append(el('line', { x1: kiri, x2: W - kanan, y1: y(nilai), y2: y(nilai) }));
            const label = el('text', { x: kiri - 8, y: y(nilai) + 4, 'text-anchor': 'end' });
            label.textContent = puncak > 0 || k === 0 ? angkaSumbu.format(nilai) : '';
            bantu.append(label);
        }
        svg.append(bantu);

        // Label tanggal: semua di layar lebar, diselang-seling di 768px, ujung-ujungnya saja di 375px
        const sumbu = el('g', { class: 'gt-sumbu' });
        const kecil = layar('(max-width: 560px)');
        let langkah = Math.max(1, Math.ceil((n * 48) / (W - kiri - kanan)));
        if (layar('(max-width: 1024px)')) langkah = Math.max(langkah, 2);
        titik.forEach((t, i) => {
            const tampil = kecil ? i === 0 || i === n - 1 : i % langkah === 0;
            if (!tampil) return;
            let jangkar = 'middle';
            if (n > 1 && i === 0) jangkar = 'start';
            else if (n > 1 && i === n - 1) jangkar = 'end';
            const label = el('text', { x: x(i), y: H - 6, 'text-anchor': jangkar });
            label.textContent = tglPendek.format(keTanggal(t.tanggal));
            sumbu.append(label);
        });
        svg.append(sumbu);

        // Pembanding: garis putus-putus, bukan hanya beda warna
        if (data.pembanding > 0) {
            svg.append(el('line', { class: 'gt-pembanding', x1: kiri, x2: W - kanan, y1: y(data.pembanding), y2: y(data.pembanding) }));
            const label = el('text', { class: 'gt-pembanding-label', x: W - kanan, y: y(data.pembanding) - 6, 'text-anchor': 'end' });
            label.textContent = `Rata-rata sebelumnya ${angka.format(data.pembanding)}`;
            svg.append(label);
        }

        // Area dan garis data
        const pts = titik.map((t, i) => `${x(i).toFixed(1)},${y(t.emisi).toFixed(1)}`).join(' ');
        svg.append(el('polygon', { class: 'gt-area', points: `${x(0).toFixed(1)},${y(0).toFixed(1)} ${pts} ${x(n - 1).toFixed(1)},${y(0).toFixed(1)}` }));
        const garis = el('polyline', { class: 'gt-garis', points: pts });
        svg.append(garis);

        const bulatan = el('g', { class: 'gt-titik' });
        titik.forEach((t, i) => {
            if (n <= 31 || t.emisi > 0) bulatan.append(el('circle', { cx: x(i), cy: y(t.emisi), r: n > 31 ? 2.5 : 3.5 }));
        });
        svg.append(bulatan);

        svg.append(el('line', { class: 'gt-penunjuk', 'data-gt-penunjuk': '', x1: 0, x2: 0, y1: atas, y2: H - bawah, visibility: 'hidden' }));
        svg.append(el('circle', { class: 'gt-sorot', 'data-gt-sorot': '', r: 5, cx: 0, cy: 0, visibility: 'hidden' }));

        // Rentang tanpa catatan: garis datar di nol dengan teks di tengah
        kosong.hidden = tahap !== 'isi' || titik.some((t) => t.emisi > 0);

        // Pergantian rentang: garis digambar ulang selama 300 milidetik
        if (animasi && !layar('(prefers-reduced-motion: reduce)')) {
            const panjang = garis.getTotalLength();
            garis.style.strokeDasharray = `${panjang}`;
            garis.style.strokeDashoffset = `${panjang}`;
            garis.getBoundingClientRect();
            garis.style.transition = 'stroke-dashoffset 300ms ease-out';
            garis.style.strokeDashoffset = '0';
        }

        if (sorot !== null) tunjuk(Math.min(sorot, n - 1));
    };

    // Kotak informasi: tanggal dan angka emisi titik yang ditunjuk kursor atau tombol panah
    const tunjuk = (i) => {
        if (!data || !ukur) return;
        sorot = i;
        const t = data.titik[i];
        const px = ukur.x(i);
        const py = ukur.y(t.emisi);
        const penunjuk = svg.querySelector('[data-gt-penunjuk]');
        const titikSorot = svg.querySelector('[data-gt-sorot]');
        penunjuk.setAttribute('x1', px);
        penunjuk.setAttribute('x2', px);
        penunjuk.setAttribute('visibility', 'visible');
        titikSorot.setAttribute('cx', px);
        titikSorot.setAttribute('cy', py);
        titikSorot.setAttribute('visibility', 'visible');

        const tgl = document.createElement('span');
        const nilai = document.createElement('strong');
        tgl.textContent = tglPanjang.format(keTanggal(t.tanggal));
        nilai.textContent = `${angka.format(t.emisi)} kg CO2e`;
        tip.replaceChildren(tgl, nilai);
        tip.hidden = false;
        const setengah = tip.offsetWidth / 2;
        tip.style.left = `${Math.min(Math.max(px, setengah), ukur.W - setengah)}px`;
        tip.style.top = `${py}px`;
    };

    const lepas = () => {
        sorot = null;
        tip.hidden = true;
        svg.querySelector('[data-gt-penunjuk]')?.setAttribute('visibility', 'hidden');
        svg.querySelector('[data-gt-sorot]')?.setAttribute('visibility', 'hidden');
    };

    svg.addEventListener('pointermove', (e) => {
        if (!ukur) return;
        const kotak = svg.getBoundingClientRect();
        const posisi = ((e.clientX - kotak.left) / kotak.width) * ukur.W;
        const i = Math.round(((posisi - ukur.kiri) / (ukur.W - ukur.kiri - ukur.kanan)) * (ukur.n - 1));
        tunjuk(Math.min(Math.max(i, 0), ukur.n - 1));
    });
    svg.addEventListener('pointerleave', lepas);
    svg.addEventListener('blur', lepas);
    svg.addEventListener('keydown', (e) => {
        if (!ukur || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
        e.preventDefault();
        const akhir = ukur.n - 1;
        const kini = sorot ?? (e.key === 'ArrowLeft' ? akhir + 1 : -1);
        const tujuan = { ArrowLeft: kini - 1, ArrowRight: kini + 1, Home: 0, End: akhir }[e.key];
        tunjuk(Math.min(Math.max(tujuan, 0), akhir));
    });

    const tampilkan = (isi, animasi) => {
        data = isi;
        sorot = null;
        keadaan('isi');
        gambar(animasi);
        isiTabel();
        isiRingkas();
    };

    const muat = async (pilihan) => {
        permintaan?.abort();
        const kendali = new AbortController();
        permintaan = kendali;
        keadaan('memuat');
        ringkas.textContent = 'Memuat grafik...';

        try {
            const jawaban = await fetch(`${kartu.dataset.api}?rentang=${encodeURIComponent(pilihan)}`, {
                headers: { Accept: 'application/json' },
                signal: kendali.signal,
            });
            if (!jawaban.ok) throw new Error(String(jawaban.status));
            const isi = await jawaban.json();
            if (kendali !== permintaan) return;
            // Pemuatan pertama tanpa animasi; pergantian rentang menganimasikan garis.
            tampilkan(isi, data !== null);
        } catch (e) {
            if (e.name === 'AbortError' || kendali !== permintaan) return;
            ringkas.textContent = '';
            q('[data-gt-galat-teks]').textContent = 'Gagal memuat grafik.';
            keadaan('galat');
        }
    };

    tombol.forEach((t) => t.addEventListener('click', () => {
        rentang = t.dataset.rentang;
        tombol.forEach((lain) => lain.setAttribute('aria-pressed', String(lain === t)));
        judul.textContent = NAMA[rentang];
        muat(rentang);
    }));
    q('[data-gt-coba]').addEventListener('click', () => muat(rentang));

    // Ukuran kotak berubah (layar diputar, sidebar dilipat): gambar ulang tanpa animasi
    let bingkai = null;
    new ResizeObserver(() => {
        cancelAnimationFrame(bingkai);
        bingkai = requestAnimationFrame(() => gambar(false));
    }).observe(wadah);

    await muat('7');
}
