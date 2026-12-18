// KF-27 Statistik Dampak Komunitas (fitur pendukung, Alvin-111).
// Untuk tiap [data-statistik-komunitas]:
// - data-muat="1" (cache kosong atau basi): ambil GET /api/komunitas/statistik, isi angka.
// - Angka menghitung naik sekali saat bagian masuk layar; dilewati bila pengguna memilih kurangi gerak.
//   Teks lengkap untuk pembaca layar ada di span .sk-baca dan tidak ikut beranimasi.
// - Galat: angka terakhir tetap tampil dengan catatan "Data per X lalu."; jika belum ada angka sama
//   sekali, tampil pesan dan tombol Coba lagi.

const kurangiGerak = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const LAMA_HITUNG = 1400;

const format = (n, desimal) => new Intl.NumberFormat('id-ID', {
    minimumFractionDigits: desimal,
    maximumFractionDigits: desimal,
}).format(n);

// Sama dengan RingkasanKomunitas111::waktuLalu
function waktuLalu(iso) {
    const menit = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 60000));
    if (menit < 1) return 'baru saja';
    if (menit < 60) return `${menit} menit lalu`;
    if (menit < 60 * 24) return `${Math.floor(menit / 60)} jam lalu`;
    return `${Math.floor(menit / (60 * 24))} hari lalu`;
}

function siapkan(akar) {
    const angka = [...akar.querySelectorAll('[data-sk-nilai]')];
    const galat = akar.querySelector('[data-sk-galat]');
    const galatTeks = akar.querySelector('[data-sk-galat-teks]');
    const waktu = akar.querySelector('[data-sk-waktu]');
    const banding = akar.querySelector('[data-sk-banding]');
    const kosong = akar.querySelector('[data-sk-kosong]');
    let terlihat = false;
    let sudahNaik = false;
    let diperbarui = null;
    let pengendali = null;

    const adaAngka = () => !akar.classList.contains('sk--memuat');

    function hitungNaik() {
        if (sudahNaik || !terlihat || !adaAngka()) return;
        sudahNaik = true;
        if (kurangiGerak()) return;

        const mulai = performance.now();
        const target = angka.map((dd) => {
            const tampil = dd.querySelector('[data-sk-tampil]');
            return { tampil, nilai: Number(tampil.dataset.nilai || 0), desimal: Number(dd.dataset.desimal) };
        });

        akar.classList.add('sk--menghitung');
        const langkah = (kini) => {
            const t = Math.min(1, (kini - mulai) / LAMA_HITUNG);
            const lentur = 1 - Math.pow(1 - t, 3); // cepat di awal, melambat di akhir
            target.forEach(({ tampil, nilai, desimal }) => { tampil.textContent = format(nilai * lentur, desimal); });
            if (t < 1) {
                requestAnimationFrame(langkah);
            } else {
                target.forEach(({ tampil, nilai, desimal }) => { tampil.textContent = format(nilai, desimal); });
                akar.classList.remove('sk--menghitung');
            }
        };
        requestAnimationFrame(langkah);
    }

    function isi(data) {
        angka.forEach((dd) => {
            const kunci = dd.dataset.skNilai;
            const desimal = Number(dd.dataset.desimal);
            const nilai = Number(data[kunci] ?? 0);
            const teks = format(nilai, desimal);
            const tampil = dd.querySelector('[data-sk-tampil]');
            dd.querySelector('[data-sk-baca]').textContent = `${teks} ${dd.dataset.satuan}`;
            tampil.dataset.nilai = String(nilai);
            tampil.textContent = teks;
        });

        akar.querySelector('[data-sk-banding-teks]').textContent = data.perbandingan;
        banding.hidden = false;
        kosong.hidden = !data.kosong;
        akar.classList.toggle('sk--kosong', Boolean(data.kosong));
        akar.classList.toggle('sk--basi', Boolean(data.basi));
        diperbarui = data.diperbarui;
        waktu.textContent = data.basi
            ? `Data per ${waktuLalu(data.diperbarui)}.`
            : `Diperbarui ${waktuLalu(data.diperbarui)}, dihitung ulang tiap jam.`;
        galat.hidden = true;
        akar.classList.remove('sk--memuat');
        akar.setAttribute('aria-busy', 'false');
        hitungNaik();
    }

    function gagal(pesan) {
        akar.setAttribute('aria-busy', 'false');
        if (adaAngka()) {
            // Angka terakhir tetap tampil, hanya ditandai kapan terakhir diperbarui
            akar.classList.add('sk--basi');
            const iso = diperbarui || akar.dataset.diperbarui;
            if (iso) waktu.textContent = `Data per ${waktuLalu(iso)}.`;
            return;
        }
        galatTeks.textContent = pesan || 'Statistik komunitas belum bisa dimuat.';
        galat.hidden = false;
        akar.classList.add('sk--galat');
    }

    async function muat() {
        pengendali?.abort();
        pengendali = new AbortController();
        galat.hidden = true;
        akar.classList.remove('sk--galat');
        if (!adaAngka()) akar.setAttribute('aria-busy', 'true');

        try {
            const jawab = await fetch(akar.dataset.api, {
                headers: { Accept: 'application/json' },
                signal: pengendali.signal,
            });
            const data = await jawab.json().catch(() => ({}));
            if (!jawab.ok) {
                gagal(data.pesan);
                return;
            }
            isi(data);
        } catch (e) {
            if (e.name !== 'AbortError') gagal();
        }
    }

    akar.querySelector('[data-sk-coba]').addEventListener('click', muat);

    if ('IntersectionObserver' in window) {
        const pengamat = new IntersectionObserver((entri) => {
            if (!entri.some((e) => e.isIntersecting)) return;
            terlihat = true;
            pengamat.disconnect();
            hitungNaik();
        }, { threshold: 0.35 });
        pengamat.observe(akar);
    } else {
        terlihat = true;
    }

    if (akar.dataset.muat === '1') muat();
}

document.querySelectorAll('[data-statistik-komunitas]').forEach(siapkan);
