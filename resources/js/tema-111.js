// Pengendali pemilih tema tombol lampu (disinkronkan lewat localStorage "ct-tema" lintas halaman & tab).
const KUNCI_TEMA = 'ct-tema';
const TEMA_SAH = ['emerald', 'terang', 'ungu', 'samudra', 'cyan', 'merah', 'senja'];

function bacaTema() {
  try {
    const tersimpan = localStorage.getItem(KUNCI_TEMA);
    if (tersimpan && TEMA_SAH.includes(tersimpan)) return tersimpan;
  } catch {
    // Abaikan bila localStorage diblokir
  }
  return 'emerald';
}

function terapkanTema(tema, simpan = true) {
  const aman = TEMA_SAH.includes(tema) ? tema : 'emerald';
  document.documentElement.dataset.tema = aman;

  if (simpan) {
    try {
      localStorage.setItem(KUNCI_TEMA, aman);
    } catch {
      // Abaikan
    }
  }

  document.querySelectorAll('[data-tema-opsi]').forEach((btn) => {
    btn.setAttribute('aria-checked', String(btn.dataset.temaOpsi === aman));
  });
}

function inisialisasiPemilihTema() {
  terapkanTema(bacaTema(), false);

  document.querySelectorAll('[data-tema-wadah]').forEach((wadah) => {
    const tombol = wadah.querySelector('[data-tema-tombol]');
    const menu = wadah.querySelector('[data-tema-menu]');
    if (!tombol || !menu) return;

    const atur = (buka) => {
      menu.hidden = !buka;
      tombol.setAttribute('aria-expanded', String(buka));
    };

    tombol.addEventListener('click', (e) => {
      e.stopPropagation();
      const akanBuka = menu.hidden;
      document.querySelectorAll('[data-tema-menu]').forEach((m) => { m.hidden = true; });
      document.querySelectorAll('[data-tema-tombol]').forEach((t) => { t.setAttribute('aria-expanded', 'false'); });
      atur(akanBuka);
    });

    menu.querySelectorAll('[data-tema-opsi]').forEach((opsi) => {
      opsi.addEventListener('click', () => {
        terapkanTema(opsi.dataset.temaOpsi, true);
        atur(false);
      });
    });

    document.addEventListener('click', (e) => {
      if (!menu.hidden && !wadah.contains(e.target)) atur(false);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !menu.hidden) {
        atur(false);
        tombol.focus();
      }
    });
  });

  window.addEventListener('storage', (e) => {
    if (e.key === KUNCI_TEMA && e.newValue) {
      terapkanTema(e.newValue, false);
    }
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', inisialisasiPemilihTema);
} else {
  inisialisasiPemilihTema();
}
