import { DemoStore, fmtNum, monthBounds, slugify, todayIso } from './demo-store-022.js';
import {
  esc,
  renderCatatAktivitas,
  renderDashboard,
  renderEdukasi,
  renderKalkulator,
  renderKomunitas,
  renderKuisAwal,
  renderLaporan,
  renderLencana,
  renderPengingat,
  renderPeringkat,
  renderProfil,
  renderRiwayat,
  renderRumahTangga,
  renderTantangan,
  renderTarget,
  renderTemplate,
} from './demo-views-user-022.js';
import {
  renderAdminArtikel,
  renderAdminBalasan,
  renderAdminFaktor,
  renderAdminKategori,
  renderAdminKonversi,
  renderAdminKuis,
  renderAdminKuisHasil,
  renderAdminLencana,
  renderAdminPengguna,
  renderAdminPengumuman,
  renderAdminRekomendasi,
  renderAdminTantangan,
} from './demo-views-admin-022.js';

const PAGE_TITLES = {
  dashboard: 'Dashboard',
  'aktivitas-buat': 'Catat Aktivitas',
  aktivitas: 'Riwayat Aktivitas',
  template: 'Template Aktivitas Rutin',
  target: 'Target Emisi Bulanan',
  pengingat: 'Pengingat Harian',
  laporan: 'Laporan Jejak Karbon',
  tantangan: 'Cari Tantangan',
  'tantangan-saya': 'Tantangan Saya',
  lencana: 'Galeri Lencana',
  peringkat: 'Papan Peringkat',
  edukasi: 'Edukasi',
  profil: 'Profil Saya',
  rumah: 'Pengaturan Rumah Tangga',
  'kuis-awal': 'Kuis Awal',
  kalkulator: 'Kalkulator Publik',
  komunitas: 'Statistik Dampak Komunitas',
  'admin-pengguna': 'Manajemen Pengguna',
  'admin-kuis': 'Bank Soal Kuis',
  'admin-kuis-hasil': 'Hasil Kuis Awal',
  'admin-kategori': 'Kategori Emisi',
  'admin-faktor': 'Faktor Emisi',
  'admin-konversi': 'Konversi Satuan',
  'admin-lencana': 'Kelola Lencana',
  'admin-tantangan': 'Kelola Tantangan',
  'admin-artikel': 'Kelola Artikel',
  'admin-rekomendasi': 'Rekomendasi Aksi',
  'admin-pengumuman': 'Manajemen Pengumuman',
  'admin-balasan': 'Moderasi Balasan',
};

const store = new DemoStore();
const ui = {
  page: 'dashboard',
  trendRange: '7',
  catatCatId: 1,
  catatFactorId: 1,
  catatMode: 'langsung',
  catatAmount: '12',
  catatDate: todayIso(0),
  catatNote: '',
  riwayatCat: '',
  riwayatSearch: '',
  selectedReportId: null,
  repTitle: 'Laporan Jejak Karbon Bulanan',
  repStart: monthBounds().start,
  repEnd: todayIso(0),
  tantanganCat: '',
  rankPeriod: 'bulan',
  rankSort: 'poin',
  eduCat: '',
  eduSearch: '',
  activeArticleSlug: null,
  replyToId: null,
  editReplyId: null,
  calcFactorId: 1,
  calcAmount: '15',
  admUserRole: '',
  admUserSearch: '',
  konversiTab: 'porsi',
  admTantanganTab: 'berjalan',
  admArtStatus: '',
  ujiCatId: 1,
  ujiEmission: 25,
  balasanTab: 'pending',
};

const rootEl = document.getElementById('dm-root');
const titleEl = document.getElementById('dm-page-title');
const docTitleEl = document.getElementById('dm-doc-title');
const toastHost = document.getElementById('dm-toast-host');
const modalHost = document.getElementById('dm-modal-host');
const modalTitleEl = document.getElementById('dm-modal-title');
const modalBodyEl = document.getElementById('dm-modal-body');

function toast(msg, isError = false) {
  if (!toastHost) return;
  const el = document.createElement('div');
  el.className = `dm-toast${isError ? ' dm-toast--error' : ''}`;
  el.innerHTML = `<span>${esc(msg)}</span><button type="button" aria-label="Tutup">&times;</button>`;
  el.querySelector('button').addEventListener('click', () => el.remove());
  toastHost.appendChild(el);
  setTimeout(() => el.remove(), 4200);
}

function openModal(title, html) {
  modalTitleEl.textContent = title;
  modalBodyEl.innerHTML = html;
  modalHost.hidden = false;
}

function closeModal() {
  modalHost.hidden = true;
  modalBodyEl.innerHTML = '';
}

function syncChrome() {
  const user = store.currentUser();
  const isAdmin = user.role === 'administrator';
  const firstName = user.name.trim().split(/\s+/)[0];
  const avatarEl = document.getElementById('dm-topbar-avatar');
  const nameEl = document.getElementById('dm-topbar-name');
  if (avatarEl) {
    avatarEl.textContent = user.name.charAt(0).toUpperCase();
    avatarEl.classList.toggle('dm-avatar-framed', Boolean(store.state.activeFrameBadgeId));
  }
  if (nameEl) nameEl.textContent = firstName;

  // Tampilkan kelompok menu Administrator hanya bila akun aktif berperan administrator
  const adminSection = document.getElementById('dm-admin-section');
  if (adminSection) {
    adminSection.hidden = !isAdmin;
  }

  // Pending replies badge in sidebar
  const pending = store.pendingRepliesCount();
  const badgeEl = document.getElementById('dm-badge-balasan');
  if (badgeEl) {
    badgeEl.textContent = String(pending);
    badgeEl.hidden = !isAdmin || pending === 0;
  }

  // Notification bell (notifikasi jenis 'admin' hanya untuk administrator)
  const visibleNotifs = store.state.notifications.filter((n) => isAdmin || n.jenis !== 'admin');
  const unread = visibleNotifs.filter((n) => !n.read).length;
  const countEl = document.getElementById('dm-notif-count');
  if (countEl) {
    countEl.textContent = unread > 9 ? '9+' : String(unread);
    countEl.hidden = unread === 0;
  }
  const listEl = document.getElementById('dm-notif-list');
  if (listEl) {
    listEl.innerHTML = visibleNotifs.length
      ? visibleNotifs.map((n) => `
          <a href="#${esc(n.targetPage)}" class="ap-notif__butir ${n.read ? '' : 'ap-notif__butir--baru'}" data-action="open-notif" data-id="${n.id}" data-page="${esc(n.targetPage)}">
            <span class="ap-notif__ikon ap-notif__ikon--${esc(n.jenis)}">
              <svg viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></svg>
            </span>
            <span class="ap-notif__teks">
              <strong>${esc(n.title)}</strong>
              <span>${esc(n.message)}</span>
              <time>${esc(n.timeLabel)}</time>
            </span>
            ${n.read ? '' : '<span class="ap-notif__titik"></span>'}
          </a>
        `).join('')
      : '<p class="ap-notif__kosong">Belum ada notifikasi.</p>';
  }

  // Sidebar active highlight
  document.querySelectorAll('[data-dm-nav]').forEach((a) => {
    const active = a.dataset.dmNav === ui.page;
    if (active) {
      a.setAttribute('aria-current', 'page');
      const details = a.closest('details.ap-kelompok');
      if (details) details.open = true;
    } else {
      a.removeAttribute('aria-current');
    }
  });

  const label = PAGE_TITLES[ui.page] || 'Dashboard';
  if (titleEl) titleEl.textContent = label;
  if (docTitleEl) docTitleEl.textContent = `${label} — CarbonTrace`;
}

function render() {
  syncChrome();
  if (!rootEl) return;

  const views = {
    dashboard: () => renderDashboard(store, ui),
    'aktivitas-buat': () => renderCatatAktivitas(store, ui),
    aktivitas: () => renderRiwayat(store, ui),
    template: () => renderTemplate(store),
    target: () => renderTarget(store),
    pengingat: () => renderPengingat(store),
    laporan: () => renderLaporan(store, ui),
    tantangan: () => renderTantangan(store, ui, false),
    'tantangan-saya': () => renderTantangan(store, ui, true),
    lencana: () => renderLencana(store),
    peringkat: () => renderPeringkat(store, ui),
    edukasi: () => renderEdukasi(store, ui),
    profil: () => renderProfil(store),
    rumah: () => renderRumahTangga(store),
    'kuis-awal': () => renderKuisAwal(store),
    kalkulator: () => renderKalkulator(store, ui),
    komunitas: () => renderKomunitas(store),
    'admin-pengguna': () => renderAdminPengguna(store, ui),
    'admin-kuis': () => renderAdminKuis(store),
    'admin-kuis-hasil': () => renderAdminKuisHasil(store),
    'admin-kategori': () => renderAdminKategori(store),
    'admin-faktor': () => renderAdminFaktor(store),
    'admin-konversi': () => renderAdminKonversi(store, ui),
    'admin-lencana': () => renderAdminLencana(store),
    'admin-tantangan': () => renderAdminTantangan(store, ui),
    'admin-artikel': () => renderAdminArtikel(store, ui),
    'admin-rekomendasi': () => renderAdminRekomendasi(store, ui),
    'admin-pengumuman': () => renderAdminPengumuman(store),
    'admin-balasan': () => renderAdminBalasan(store, ui),
  };

  rootEl.innerHTML = (views[ui.page] || views.dashboard)();
}

function navigate(page) {
  if (!PAGE_TITLES[page]) page = 'dashboard';
  if (page.startsWith('admin-') && store.currentUser().role !== 'administrator') {
    toast('Halaman tersebut khusus Administrator.', true);
    page = 'dashboard';
  }
  ui.page = page;
  if (page !== 'edukasi') {
    ui.replyToId = null;
    ui.editReplyId = null;
  }
  if (window.location.hash !== `#${page}`) {
    history.replaceState(null, '', `#${page}`);
  }
  render();
  window.scrollTo({ top: 0, behavior: 'instant' });
}

// Notification panel toggle
const notifBtn = document.getElementById('dm-notif-btn');
const notifPanel = document.getElementById('dm-notif-panel');
if (notifBtn && notifPanel) {
  notifBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    const open = notifPanel.hidden;
    notifPanel.hidden = !open;
    notifBtn.setAttribute('aria-expanded', String(open));
  });
  document.addEventListener('click', (e) => {
    if (!notifPanel.hidden && !e.target.closest('#dm-notif-wrap')) {
      notifPanel.hidden = true;
      notifBtn.setAttribute('aria-expanded', 'false');
    }
  });
}

document.getElementById('dm-notif-read-all')?.addEventListener('click', () => {
  store.state.notifications.forEach((n) => { n.read = true; });
  store.save();
  syncChrome();
});

document.getElementById('dm-modal-close')?.addEventListener('click', closeModal);
modalHost?.addEventListener('click', (e) => {
  if (e.target === modalHost) closeModal();
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && !modalHost.hidden) closeModal();
});

// Global click delegation
document.addEventListener('click', (e) => {
  const navEl = e.target.closest('[data-dm-nav]');
  if (navEl) {
    e.preventDefault();
    if (navEl.dataset.dmNav === 'edukasi') ui.activeArticleSlug = null;
    if (navEl.dataset.dmNav === 'laporan') ui.selectedReportId = null;
    navigate(navEl.dataset.dmNav);
    return;
  }

  const el = e.target.closest('[data-action]');
  if (!el) return;
  const action = el.dataset.action;
  const id = Number(el.dataset.id);

  switch (action) {
    case 'open-notif': {
      e.preventDefault();
      const n = store.state.notifications.find((x) => x.id === id);
      if (n) n.read = true;
      store.save();
      if (notifPanel) notifPanel.hidden = true;
      navigate(el.dataset.page || 'dashboard');
      break;
    }
    case 'set-trend':
      ui.trendRange = el.dataset.val;
      render();
      break;
    case 'filter-riwayat-cat':
      ui.riwayatCat = String(id);
      navigate('aktivitas');
      break;
    case 'dismiss-announcement':
      store.state.dismissedAnnouncements.push(el.dataset.key);
      store.save();
      render();
      break;
    case 'dismiss-rekom':
      store.state.dismissedRecommendations.push(id);
      store.save();
      toast('Rekomendasi disembunyikan selama 7 hari.');
      render();
      break;

    // Catat Aktivitas
    case 'catat-pick-cat':
      ui.catatCatId = id;
      ui.catatMode = 'langsung';
      ui.catatFactorId = store.state.emissionFactors.find((f) => f.isActive && f.categoryId === id)?.id || 0;
      render();
      break;
    case 'catat-mode':
      ui.catatMode = el.dataset.val;
      ui.catatAmount = el.dataset.val === 'porsi' ? '1' : el.dataset.val === 'perangkat' ? '4' : '10';
      render();
      break;

    // Riwayat
    case 'delete-activity':
      store.state.activities = store.state.activities.filter((a) => a.id !== id);
      store.save();
      toast('Catatan aktivitas dihapus. Dashboard & Target diperbarui.');
      render();
      break;
    case 'edit-activity-modal': {
      const act = store.state.activities.find((a) => a.id === id);
      if (!act) break;
      const f = store.getFactor(act.factorId);
      openModal('Ubah Catatan Aktivitas', `
        <form id="dm-modal-edit-act" data-id="${act.id}" class="dm-form-grid">
          <div class="dm-field">
            <label class="dm-label">Jumlah (${esc(f?.unit || '')})</label>
            <input class="dm-input" name="amount" type="number" step="any" min="0.01" value="${act.amount}" required>
          </div>
          <div class="dm-field">
            <label class="dm-label">Tanggal</label>
            <input class="dm-input" name="date" type="date" value="${esc(act.date)}" required>
          </div>
          <div class="dm-field dm-field--full">
            <label class="dm-label">Catatan</label>
            <input class="dm-input" name="note" value="${esc(act.note)}">
          </div>
          <div class="dm-field dm-field--full">
            <button type="submit" class="dm-btn dm-btn--primary">Simpan Perubahan</button>
          </div>
        </form>
      `);
      break;
    }

    // Template
    case 'use-template': {
      const tpl = store.state.templates.find((t) => t.id === id);
      if (!tpl) break;
      const calc = store.calculateEmission({ factorId: tpl.factorId, amount: tpl.amount });
      if (calc.error) { toast(calc.error, true); break; }
      const factor = store.getFactor(tpl.factorId);
      store.state.activities.unshift({
        id: store.allocId(),
        userId: store.state.currentUserId,
        factorId: tpl.factorId,
        amount: calc.amount,
        emission: calc.emission,
        date: todayIso(0),
        note: `${tpl.name} — ${tpl.note || 'Dari template rutin'}`,
      });
      store.addPoints(5);
      store.syncGamificationAfterActivity(factor?.categoryId);
      store.pushNotification('pengisian', 'Template Dipakai', `"${tpl.name}" mencatat +${fmtNum(calc.emission)} kg CO2e (+5 EcoPoint).`, 'aktivitas');
      store.save();
      toast(`Template "${tpl.name}" berhasil dicatat (+${fmtNum(calc.emission)} kg CO2e, +5 EcoPoint).`);
      render();
      break;
    }
    case 'delete-template':
      store.state.templates = store.state.templates.filter((t) => t.id !== id);
      store.save();
      toast('Template dihapus.');
      render();
      break;
    case 'new-template-modal':
      openModal('Tambah Template Aktivitas Rutin', `
        <form id="dm-modal-new-tpl" class="dm-form-grid">
          <div class="dm-field dm-field--full">
            <label class="dm-label">Nama Template</label>
            <input class="dm-input" name="name" placeholder="Mis. Komuter Bus Kampus" required>
          </div>
          <div class="dm-field">
            <label class="dm-label">Faktor Emisi</label>
            <select class="dm-select" name="factorId">
              ${store.state.emissionFactors.filter((f) => f.isActive).map((f) => `<option value="${f.id}">${esc(f.name)} (${esc(f.unit)})</option>`).join('')}
            </select>
          </div>
          <div class="dm-field">
            <label class="dm-label">Jumlah Bawaan</label>
            <input class="dm-input" name="amount" type="number" step="any" min="0.01" value="10" required>
          </div>
          <div class="dm-field dm-field--full">
            <label class="dm-label">Catatan</label>
            <input class="dm-input" name="note" placeholder="Keterangan singkat">
          </div>
          <div class="dm-field dm-field--full">
            <button type="submit" class="dm-btn dm-btn--primary">Simpan Template</button>
          </div>
        </form>
      `);
      break;

    // Target
    case 'new-target-modal': {
      const nextM = new Date();
      nextM.setMonth(nextM.getMonth() + 1, 1);
      const y = nextM.getFullYear();
      const m = nextM.getMonth();
      const st = `${y}-${String(m + 1).padStart(2, '0')}-01`;
      const en = `${y}-${String(m + 1).padStart(2, '0')}-${String(new Date(y, m + 1, 0).getDate()).padStart(2, '0')}`;
      openModal('Tambah Target Emisi Bulanan', `
        <form id="dm-modal-new-target" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Tanggal Mulai</label><input class="dm-input" name="start" type="date" value="${st}" required></div>
          <div class="dm-field"><label class="dm-label">Tanggal Selesai</label><input class="dm-input" name="end" type="date" value="${en}" required></div>
          <div class="dm-field"><label class="dm-label">Batas Emisi (kg CO2e)</label><input class="dm-input" name="limitKg" type="number" step="0.5" min="1" value="120" required></div>
          <div class="dm-field"><label class="dm-label">Catatan</label><input class="dm-input" name="note" value="Target pengurangan bulan depan"></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Target</button></div>
        </form>
      `);
      break;
    }
    case 'edit-target-modal': {
      const tgt = store.state.targets.find((t) => t.id === id);
      if (!tgt) break;
      openModal('Ubah Batas Target Emisi', `
        <form id="dm-modal-edit-target" data-id="${tgt.id}" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Batas Emisi (kg CO2e)</label><input class="dm-input" name="limitKg" type="number" step="0.5" min="1" value="${tgt.limitKg}" required></div>
          <div class="dm-field"><label class="dm-label">Catatan</label><input class="dm-input" name="note" value="${esc(tgt.note)}"></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Perbarui Target</button></div>
        </form>
      `);
      break;
    }
    case 'delete-target':
      store.state.targets = store.state.targets.filter((t) => t.id !== id);
      store.save();
      toast('Target emisi dihapus.');
      render();
      break;

    // Pengingat
    case 'new-reminder-modal':
      openModal('Tambah Pengingat Harian', `
        <form id="dm-modal-new-rem" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Jam (WIB)</label><input class="dm-input" name="time" type="time" value="20:00" required></div>
          <div class="dm-field"><label class="dm-label">Saluran</label><select class="dm-select" name="channel"><option>Email & Lonceng</option><option>Lonceng Aplikasi</option><option>Email Saja</option></select></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Catatan</label><input class="dm-input" name="note" value="Jangan lupa catat emisi harianmu!"></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Pengingat</button></div>
        </form>
      `);
      break;
    case 'test-reminder': {
      const rem = store.state.reminders.find((r) => r.id === id);
      if (!rem) break;
      store.pushNotification('pengingat', `Pengingat ${rem.time} WIB`, rem.note || 'Waktunya mencatat jejak karbon harianmu!', 'aktivitas-buat');
      store.save();
      toast('Notifikasi pengingat terkirim ke lonceng bilah atas!');
      syncChrome();
      break;
    }
    case 'delete-reminder':
      store.state.reminders = store.state.reminders.filter((r) => r.id !== id);
      store.save();
      toast('Pengingat dihapus.');
      render();
      break;

    // Laporan
    case 'open-report':
      ui.selectedReportId = id;
      render();
      break;
    case 'close-report':
      ui.selectedReportId = null;
      render();
      break;
    case 'print-report':
      window.print();
      break;
    case 'delete-report':
      store.state.reports = store.state.reports.filter((r) => r.id !== id);
      store.save();
      toast('Laporan dihapus.');
      render();
      break;

    // Tantangan
    case 'join-challenge': {
      const ch = store.state.challenges.find((c) => c.id === id);
      if (!ch) break;
      ch.joined = true;
      ch.progress = 20;
      ch.participants += 1;
      store.pushNotification('pengisian', 'Bergabung ke Tantangan', `Kamu resmi mengikuti "${ch.title}".`, 'tantangan-saya');
      store.save();
      toast(`Berhasil bergabung ke tantangan "${ch.title}"!`);
      render();
      break;
    }
    case 'advance-challenge': {
      const ch = store.state.challenges.find((c) => c.id === id);
      if (!ch || ch.completed) break;
      ch.progress = Math.min(100, ch.progress + 20);
      if (ch.progress >= 100) {
        ch.completed = true;
        store.addPoints(ch.rewardPoints);
        store.pushNotification('pengisian', 'Tantangan Selesai!', `Selamat! +${ch.rewardPoints} EcoPoint dari "${ch.title}".`, 'peringkat');
        toast(`Tantangan selesai! +${ch.rewardPoints} EcoPoint ditambahkan ke Papan Peringkat.`);
      } else {
        toast(`Progres "${ch.title}" diperbarui menjadi ${ch.progress}%.`);
      }
      store.save();
      render();
      break;
    }
    case 'leave-challenge': {
      const ch = store.state.challenges.find((c) => c.id === id);
      if (!ch) break;
      ch.joined = false;
      ch.progress = 0;
      ch.participants = Math.max(0, ch.participants - 1);
      store.save();
      toast(`Kamu mundur dari tantangan "${ch.title}".`);
      render();
      break;
    }

    // Lencana
    case 'equip-frame':
      store.state.activeFrameBadgeId = id;
      store.save();
      toast('Bingkai avatar berhasil dipasang di profil & Papan Peringkat!');
      render();
      break;
    case 'remove-frame':
      store.state.activeFrameBadgeId = null;
      store.save();
      toast('Bingkai avatar dilepas.');
      render();
      break;

    // Papan Peringkat
    case 'rank-period':
      ui.rankPeriod = el.dataset.val;
      render();
      break;

    // Edukasi & Balasan (PBI-16 + PBI-19 / SCRUM-23)
    case 'open-article':
      ui.activeArticleSlug = el.dataset.slug;
      ui.replyToId = null;
      ui.editReplyId = null;
      navigate('edukasi');
      break;
    case 'close-article':
      ui.activeArticleSlug = null;
      render();
      break;
    case 'open-reply-box':
      ui.replyToId = id;
      ui.editReplyId = null;
      render();
      break;
    case 'open-edit-reply':
      ui.editReplyId = id;
      ui.replyToId = null;
      render();
      break;
    case 'cancel-reply-box':
      ui.replyToId = null;
      ui.editReplyId = null;
      render();
      break;
    case 'delete-reply': {
      const target = store.state.articleComments.find((c) => c.id === id);
      if (!target) break;
      const hasChild = store.state.articleComments.some((c) => c.parentId === id);
      if (hasChild) {
        target.isDeleted = true;
        target.content = '';
        toast('Balasan ditandai terhapus; balasan turunannya tetap terjaga.');
      } else {
        store.state.articleComments = store.state.articleComments.filter((c) => c.id !== id);
        toast('Balasan berhasil dihapus.');
      }
      store.save();
      render();
      break;
    }

    // Profil
    case 'switch-user':
      store.state.currentUserId = id;
      store.save();
      toast(`Berpindah perspektif ke ${store.currentUser().name} (${store.currentUser().role}).`);
      if (ui.page.startsWith('admin-') && store.currentUser().role !== 'administrator') {
        navigate('dashboard');
      } else {
        render();
      }
      break;
    case 'reset-demo':
      store.reset();
      ui.activeArticleSlug = null;
      ui.selectedReportId = null;
      toast('Seluruh data contoh berhasil diatur ulang ke kondisi awal.');
      render();
      break;

    // ================= ADMIN ACTIONS =================
    case 'admin-new-user-modal':
      openModal('Tambah Akun Pengguna Baru', `
        <form id="dm-modal-adm-user" class="dm-form-grid">
          <div class="dm-field dm-field--full"><label class="dm-label">Nama Lengkap</label><input class="dm-input" name="name" required></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Email</label><input class="dm-input" name="email" type="email" required></div>
          <div class="dm-field"><label class="dm-label">Kampus</label><input class="dm-input" name="campus" value="Telkom University"></div>
          <div class="dm-field"><label class="dm-label">Program Studi</label><input class="dm-input" name="studyProgram" value="S1 Rekayasa Perangkat Lunak"></div>
          <div class="dm-field dm-field--full"><p class="dm-help">Aturan satu administrator: akun baru selalu dibuat sebagai Pengguna biasa.</p><button type="submit" class="dm-btn dm-btn--primary">Simpan Pengguna</button></div>
        </form>
      `);
      break;
    case 'adm-handover': {
      const target = store.state.users.find((u) => u.id === id);
      if (!target) break;
      store.state.users.forEach((u) => { if (u.role === 'administrator') u.role = 'pengguna'; });
      target.role = 'administrator';
      store.save();
      toast(`Peran administrator diserahkan kepada ${target.name}. Akun aktif sekarang pengguna biasa.`);
      navigate('dashboard');
      break;
    }
    case 'adm-toggle-user': {
      const u = store.state.users.find((x) => x.id === id);
      if (!u || u.id === store.state.currentUserId) break;
      if (u.role === 'administrator' && u.isActive) {
        const activeAdmins = store.state.users.filter((x) => x.role === 'administrator' && x.isActive).length;
        if (activeAdmins <= 1) {
          toast('Sistem harus punya minimal satu administrator aktif.', true);
          break;
        }
      }
      u.isActive = !u.isActive;
      store.save();
      toast(`Akun ${u.name} berhasil ${u.isActive ? 'diaktifkan' : 'dinonaktifkan'}.`);
      render();
      break;
    }

    // Admin Kuis
    case 'adm-new-quiz-modal':
      openModal('Tambah Soal Kuis Awal', `
        <form id="dm-modal-adm-quiz" class="dm-form-grid">
          <div class="dm-field dm-field--full"><label class="dm-label">Pertanyaan</label><input class="dm-input" name="question" placeholder="Mis. Seberapa sering memesan makanan secara daring?" required></div>
          <div class="dm-field"><label class="dm-label">Opsi 1 (Skor rendah)</label><input class="dm-input" name="opt1" value="Jarang / masak sendiri" required></div>
          <div class="dm-field"><label class="dm-label">Skor Opsi 1 (kg/hari)</label><input class="dm-input" name="sc1" type="number" step="0.1" value="0.5" required></div>
          <div class="dm-field"><label class="dm-label">Opsi 2 (Skor tinggi)</label><input class="dm-input" name="opt2" value="Hampir setiap hari" required></div>
          <div class="dm-field"><label class="dm-label">Skor Opsi 2 (kg/hari)</label><input class="dm-input" name="sc2" type="number" step="0.1" value="2.5" required></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Soal</button></div>
        </form>
      `);
      break;
    case 'adm-toggle-quiz': {
      const q = store.state.quizQuestions.find((x) => x.id === id);
      if (q) { q.isActive = !q.isActive; store.save(); toast('Status soal diperbarui.'); render(); }
      break;
    }
    case 'adm-delete-quiz':
      store.state.quizQuestions = store.state.quizQuestions.filter((x) => x.id !== id);
      store.save();
      toast('Soal kuis dihapus.');
      render();
      break;

    // Admin Kategori (PBI-07)
    case 'adm-new-cat-modal':
      openModal('Tambah Kategori Emisi', `
        <form id="dm-modal-adm-cat" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Nama Kategori</label><input class="dm-input" name="name" required></div>
          <div class="dm-field"><label class="dm-label">Satuan Dasar</label><input class="dm-input" name="baseUnit" value="kg" required></div>
          <div class="dm-field"><label class="dm-label">Warna Grafik</label><input class="dm-input" name="color" type="color" value="#EC4899" style="padding:4px"></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Kategori</button></div>
        </form>
      `);
      break;
    case 'adm-edit-cat-modal': {
      const cat = store.getCategory(id);
      if (!cat) break;
      openModal('Ubah Kategori Emisi', `
        <form id="dm-modal-adm-edit-cat" data-id="${cat.id}" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Nama Kategori</label><input class="dm-input" name="name" value="${esc(cat.name)}" required></div>
          <div class="dm-field"><label class="dm-label">Satuan Dasar</label><input class="dm-input" name="baseUnit" value="${esc(cat.baseUnit)}" required></div>
          <div class="dm-field"><label class="dm-label">Warna Grafik Donat</label><input class="dm-input" name="color" type="color" value="${esc(cat.color)}" style="padding:4px"></div>
          <div class="dm-field dm-field--full"><p class="dm-help">Status aktif kategori tetap terjaga saat mengubah nama atau warna.</p><button type="submit" class="dm-btn dm-btn--primary">Simpan Perubahan</button></div>
        </form>
      `);
      break;
    }
    case 'adm-toggle-cat': {
      const cat = store.getCategory(id);
      if (cat) { cat.isActive = !cat.isActive; store.save(); toast('Status kategori diperbarui.'); render(); }
      break;
    }

    // Admin Faktor (PBI-08)
    case 'adm-new-factor-modal':
      openModal('Tambah Faktor Emisi', `
        <form id="dm-modal-adm-factor" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Kategori</label><select class="dm-select" name="categoryId">${store.state.categories.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
          <div class="dm-field"><label class="dm-label">Nama Faktor</label><input class="dm-input" name="name" placeholder="Mis. Motor Listrik" required></div>
          <div class="dm-field"><label class="dm-label">Nilai Faktor (kg CO2e)</label><input class="dm-input" name="factor" type="number" step="0.001" min="0.001" value="0.03" required></div>
          <div class="dm-field"><label class="dm-label">Satuan</label><input class="dm-input" name="unit" value="km" required></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Sumber Referensi</label><input class="dm-input" name="source" value="KLHK 2025" required></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Faktor</button></div>
        </form>
      `);
      break;
    case 'adm-toggle-factor': {
      const f = store.getFactor(id);
      if (f) { f.isActive = !f.isActive; store.save(); toast(`Faktor "${f.name}" ${f.isActive ? 'diaktifkan' : 'diarsipkan'}.`); render(); }
      break;
    }
    case 'adm-delete-factor': {
      const used = store.state.activities.some((a) => a.factorId === id);
      if (used) {
        toast('Faktor emisi sudah dipakai pada catatan aktivitas. Gunakan tombol Arsipkan agar riwayat tetap utuh.', true);
        break;
      }
      store.state.emissionFactors = store.state.emissionFactors.filter((f) => f.id !== id);
      store.save();
      toast('Faktor emisi dihapus.');
      render();
      break;
    }

    // Admin Konversi (PBI-09)
    case 'adm-konversi-tab':
      ui.konversiTab = el.dataset.val;
      render();
      break;
    case 'adm-new-portion-modal': {
      const foodFactors = store.state.emissionFactors.filter((f) => store.getCategory(f.categoryId)?.code === 'makanan');
      openModal('Tambah Acuan Porsi Makanan', `
        <form id="dm-modal-adm-portion" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Faktor Makanan</label><select class="dm-select" name="factorId">${foodFactors.map((f) => `<option value="${f.id}">${esc(f.name)}</option>`).join('')}</select></div>
          <div class="dm-field"><label class="dm-label">Nama Porsi</label><input class="dm-input" name="name" placeholder="Mis. 1 Mangkuk Soto" required></div>
          <div class="dm-field"><label class="dm-label">Konversi ke kg</label><input class="dm-input" name="kgConversion" type="number" step="0.01" min="0.01" value="0.25" required></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Acuan</button></div>
        </form>
      `);
      break;
    }
    case 'adm-new-appliance-modal': {
      const elecFactors = store.state.emissionFactors.filter((f) => store.getCategory(f.categoryId)?.code === 'listrik');
      openModal('Tambah Perangkat Listrik', `
        <form id="dm-modal-adm-appliance" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Faktor Listrik</label><select class="dm-select" name="factorId">${elecFactors.map((f) => `<option value="${f.id}">${esc(f.name)}</option>`).join('')}</select></div>
          <div class="dm-field"><label class="dm-label">Nama Perangkat</label><input class="dm-input" name="name" placeholder="Mis. Rice Cooker" required></div>
          <div class="dm-field"><label class="dm-label">Daya (Watt)</label><input class="dm-input" name="watt" type="number" min="1" value="350" required></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Perangkat</button></div>
        </form>
      `);
      break;
    }
    case 'adm-delete-portion':
      store.state.portionUnits = store.state.portionUnits.filter((p) => p.id !== id);
      store.save();
      toast('Acuan porsi dihapus.');
      render();
      break;
    case 'adm-delete-appliance':
      store.state.appliances = store.state.appliances.filter((a) => a.id !== id);
      store.save();
      toast('Perangkat listrik dihapus.');
      render();
      break;

    // Admin Lencana (PBI-13)
    case 'adm-new-badge-modal':
      openModal('Tambah Lencana Baru', `
        <form id="dm-modal-adm-badge" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Nama Lencana</label><input class="dm-input" name="name" required></div>
          <div class="dm-field"><label class="dm-label">Tahap</label><select class="dm-select" name="tier"><option>Perunggu</option><option>Perak</option><option>Emas</option></select></div>
          <div class="dm-field"><label class="dm-label">Poin Hadiah</label><input class="dm-input" name="rewardPoints" type="number" min="5" value="50" required></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Deskripsi</label><input class="dm-input" name="description" required></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Lencana</button></div>
        </form>
      `);
      break;
    case 'adm-toggle-badge': {
      const b = store.state.badges.find((x) => x.id === id);
      if (b) { b.isActive = !b.isActive; store.save(); toast('Status lencana diperbarui.'); render(); }
      break;
    }
    case 'adm-delete-badge':
      store.state.badges = store.state.badges.filter((x) => x.id !== id);
      store.save();
      toast('Lencana dihapus.');
      render();
      break;

    // Admin Tantangan (PBI-14)
    case 'adm-tantangan-tab':
      ui.admTantanganTab = el.dataset.val;
      render();
      break;
    case 'adm-new-challenge-modal':
      openModal('Buat Tantangan Berjangka', `
        <form id="dm-modal-adm-challenge" class="dm-form-grid">
          <div class="dm-field dm-field--full"><label class="dm-label">Judul Tantangan</label><input class="dm-input" name="title" required></div>
          <div class="dm-field"><label class="dm-label">Kategori</label><select class="dm-select" name="categoryId">${store.state.categories.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
          <div class="dm-field"><label class="dm-label">Target Penurunan (%)</label><input class="dm-input" name="reductionTarget" type="number" min="1" value="15" required></div>
          <div class="dm-field"><label class="dm-label">Mulai</label><input class="dm-input" name="startDate" type="date" value="${todayIso(0)}" required></div>
          <div class="dm-field"><label class="dm-label">Selesai</label><input class="dm-input" name="endDate" type="date" value="${todayIso(14)}" required></div>
          <div class="dm-field"><label class="dm-label">Poin Hadiah</label><input class="dm-input" name="rewardPoints" type="number" min="10" value="100" required></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Deskripsi</label><textarea class="dm-textarea" name="description" required></textarea></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Tantangan</button></div>
        </form>
      `);
      break;
    case 'adm-delete-challenge':
      store.state.challenges = store.state.challenges.filter((x) => x.id !== id);
      store.save();
      toast('Tantangan dihapus.');
      render();
      break;

    // Admin Artikel (PBI-16)
    case 'adm-new-article-modal':
      openModal('Tulis Artikel Edukasi Baru', `
        <form id="dm-modal-adm-article" class="dm-form-grid">
          <div class="dm-field dm-field--full"><label class="dm-label">Judul Artikel (maks. 160 karakter)</label><input class="dm-input" name="title" maxlength="160" required></div>
          <div class="dm-field"><label class="dm-label">Kategori</label><select class="dm-select" name="categoryId">${store.state.articleCategories.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
          <div class="dm-field"><label class="dm-label">Status Publikasi</label><select class="dm-select" name="status"><option value="terbit">Terbit langsung</option><option value="draf">Simpan sebagai Draf</option></select></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Ringkasan (maks. 300 karakter)</label><input class="dm-input" name="summary" maxlength="300" required></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Isi Artikel (minimal 200 karakter)</label><textarea class="dm-textarea" name="content" minlength="200" placeholder="Tulis minimal 200 karakter artikel edukasi..." required></textarea></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Artikel</button></div>
        </form>
      `);
      break;
    case 'adm-toggle-article': {
      const a = store.state.articles.find((x) => x.id === id);
      if (!a) break;
      a.status = a.status === 'terbit' ? 'dicabut' : 'terbit';
      if (a.status === 'terbit' && !a.publishedAt) a.publishedAt = todayIso(0);
      store.save();
      toast(`Artikel "${a.title}" kini berstatus ${a.status}.`);
      render();
      break;
    }
    case 'adm-delete-article':
      store.state.articles = store.state.articles.filter((x) => x.id !== id);
      store.state.articleComments = store.state.articleComments.filter((c) => c.articleId !== id);
      store.save();
      toast('Artikel beserta balasannya dihapus (cascade).');
      render();
      break;

    // Admin Rekomendasi (PBI-17)
    case 'adm-new-rekom-modal':
      openModal('Tambah Rekomendasi Aksi', `
        <form id="dm-modal-adm-rekom" class="dm-form-grid">
          <div class="dm-field"><label class="dm-label">Kategori Sasaran</label><select class="dm-select" name="categoryId">${store.state.categories.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
          <div class="dm-field"><label class="dm-label">Ambang Pemicu (kg CO2e)</label><input class="dm-input" name="threshold" type="number" step="0.5" min="0.5" value="10" required></div>
          <div class="dm-field"><label class="dm-label">Taksiran Penghematan (kg)</label><input class="dm-input" name="estimatedSaving" type="number" step="0.5" min="0.5" value="8.5" required></div>
          <div class="dm-field"><label class="dm-label">Judul Rekomendasi</label><input class="dm-input" name="title" required></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Isi Penjelasan (min. 20 karakter)</label><textarea class="dm-textarea" name="content" minlength="20" required></textarea></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Simpan Rekomendasi</button></div>
        </form>
      `);
      break;
    case 'adm-delete-rekom':
      store.state.recommendations = store.state.recommendations.filter((x) => x.id !== id);
      store.save();
      toast('Rekomendasi dihapus.');
      render();
      break;

    // Admin Pengumuman (PBI-18)
    case 'adm-new-ann-modal':
      openModal('Buat Pengumuman Baru', `
        <form id="dm-modal-adm-ann" class="dm-form-grid">
          <div class="dm-field dm-field--full"><label class="dm-label">Judul Pengumuman</label><input class="dm-input" name="title" maxlength="140" required></div>
          <div class="dm-field"><label class="dm-label">Tanggal Mulai</label><input class="dm-input" name="startDate" type="date" value="${todayIso(0)}" required></div>
          <div class="dm-field"><label class="dm-label">Tanggal Berakhir</label><input class="dm-input" name="endDate" type="date" value="${todayIso(7)}" required></div>
          <div class="dm-field dm-field--full"><label class="dm-label">Isi Pengumuman</label><textarea class="dm-textarea" name="content" minlength="20" required></textarea></div>
          <div class="dm-field dm-field--full"><button type="submit" class="dm-btn dm-btn--primary">Terbitkan Pengumuman</button></div>
        </form>
      `);
      break;
    case 'adm-delete-ann':
      store.state.announcements = store.state.announcements.filter((x) => x.id !== id);
      store.save();
      toast('Pengumuman dihapus.');
      render();
      break;

    // Admin Moderasi Balasan (PBI-19 / SCRUM-23)
    case 'adm-balasan-tab':
      ui.balasanTab = el.dataset.val;
      render();
      break;
    case 'adm-approve-reply': {
      const c = store.state.articleComments.find((x) => x.id === id);
      if (!c) break;
      c.status = 'approved';
      store.pushNotification('pengisian', 'Balasan Disetujui', `Balasan dari ${c.authorName} kini tampil di halaman Edukasi.`, 'edukasi');
      store.save();
      toast(`Balasan dari ${c.authorName} disetujui dan langsung tampil di halaman Edukasi.`);
      render();
      break;
    }
    case 'adm-reject-reply': {
      const c = store.state.articleComments.find((x) => x.id === id);
      if (!c) break;
      c.status = 'rejected';
      store.save();
      toast(`Balasan dari ${c.authorName} ditolak.`);
      render();
      break;
    }
    default:
      break;
  }
});

// Input & change delegation
document.addEventListener('input', (e) => {
  const el = e.target;
  if (el.id === 'dm-occ-range') {
    const v = Number(el.value) || 1;
    const lbl = document.getElementById('dm-occ-val');
    const sim = document.getElementById('dm-rumah-sim');
    if (lbl) lbl.textContent = `${v} orang`;
    if (sim) sim.textContent = `${fmtNum((10 * 0.79) / v)} kg CO2e / orang`;
    return;
  }
  const action = el.dataset.action;
  if (action === 'catat-change') {
    if (el.name === 'amount') ui.catatAmount = el.value;
    if (el.name === 'factorId') ui.catatFactorId = Number(el.value);
    if (el.name === 'portionId') ui.catatPortionId = Number(el.value);
    if (el.name === 'applianceId') ui.catatApplianceId = Number(el.value);
    render();
    const refocus = document.getElementById(el.id);
    if (refocus && el.type === 'number') {
      refocus.focus();
      refocus.setSelectionRange?.(refocus.value.length, refocus.value.length);
    }
  } else if (action === 'riwayat-search') {
    ui.riwayatSearch = el.value;
    render();
    const inp = document.querySelector('[data-action="riwayat-search"]');
    inp?.focus();
  } else if (action === 'edu-search') {
    ui.eduSearch = el.value;
    render();
    document.querySelector('[data-action="edu-search"]')?.focus();
  } else if (action === 'adm-user-search') {
    ui.admUserSearch = el.value;
    render();
    document.querySelector('[data-action="adm-user-search"]')?.focus();
  } else if (action === 'calc-change-amount') {
    ui.calcAmount = el.value;
    render();
    document.querySelector('[data-action="calc-change-amount"]')?.focus();
  } else if (action === 'uji-pemicu-val') {
    ui.ujiEmission = Number(el.value || 0);
    render();
    document.querySelector('[data-action="uji-pemicu-val"]')?.focus();
  }
});

document.addEventListener('change', (e) => {
  const el = e.target;
  const action = el.dataset.action;
  if (action === 'riwayat-filter-cat') { ui.riwayatCat = el.value; render(); }
  else if (action === 'rep-preview-change') {
    ui.repTitle = document.getElementById('dm-rep-title')?.value || ui.repTitle;
    ui.repStart = document.getElementById('dm-rep-start')?.value || ui.repStart;
    ui.repEnd = document.getElementById('dm-rep-end')?.value || ui.repEnd;
    render();
  }
  else if (action === 'tantangan-filter-cat') { ui.tantanganCat = el.value; render(); }
  else if (action === 'rank-sort') { ui.rankSort = el.value; render(); }
  else if (action === 'edu-filter-cat') { ui.eduCat = el.value; render(); }
  else if (action === 'calc-change-factor') { ui.calcFactorId = Number(el.value); render(); }
  else if (action === 'adm-user-role') { ui.admUserRole = el.value; render(); }
  else if (action === 'adm-art-status') { ui.admArtStatus = el.value; render(); }
  else if (action === 'uji-pemicu-cat') { ui.ujiCatId = Number(el.value); render(); }
  else if (action === 'toggle-reminder') {
    const r = store.state.reminders.find((x) => x.id === Number(el.dataset.id));
    if (r) { r.isActive = el.checked; store.save(); toast(`Pengingat ${r.time} WIB ${r.isActive ? 'diaktifkan' : 'dinonaktifkan'}.`); render(); }
  }
});

// Form submit delegation
document.addEventListener('submit', (e) => {
  const form = e.target;
  e.preventDefault();
  const fd = new FormData(form);

  if (form.id === 'dm-form-catat') {
    const factorId = Number(fd.get('factorId'));
    const rawAmt = Number(fd.get('amount'));
    const calc = store.calculateEmission({
      factorId,
      amount: ui.catatMode === 'perangkat' ? 1 : rawAmt,
      hours: ui.catatMode === 'perangkat' ? rawAmt : 0,
      mode: ui.catatMode,
      portionId: fd.get('portionId'),
      applianceId: fd.get('applianceId'),
      useHousehold: true,
    });
    if (calc.error) { toast(calc.error, true); return; }
    const factor = store.getFactor(factorId);
    store.state.activities.unshift({
      id: store.allocId(),
      userId: store.state.currentUserId,
      factorId,
      amount: calc.amount,
      emission: calc.emission,
      date: String(fd.get('date') || todayIso(0)),
      note: String(fd.get('note') || calc.step),
    });
    store.addPoints(5);
    store.syncGamificationAfterActivity(factor?.categoryId);
    store.pushNotification('pengisian', 'Aktivitas Tersimpan', `${factor?.name || 'Aktivitas'} (${fmtNum(calc.emission)} kg CO2e) tercatat (+5 EcoPoint).`, 'dashboard');
    store.save();
    ui.catatNote = '';
    toast(`Aktivitas tersimpan (${fmtNum(calc.emission)} kg CO2e, +5 EcoPoint)!`);
    navigate('dashboard');
    return;
  }

  if (form.id === 'dm-modal-edit-act') {
    const act = store.state.activities.find((a) => a.id === Number(form.dataset.id));
    if (!act) return;
    const calc = store.calculateEmission({ factorId: act.factorId, amount: Number(fd.get('amount')) });
    if (calc.error) { toast(calc.error, true); return; }
    act.amount = calc.amount;
    act.emission = calc.emission;
    act.date = String(fd.get('date'));
    act.note = String(fd.get('note') || '');
    store.save();
    closeModal();
    toast('Catatan aktivitas diperbarui.');
    render();
    return;
  }

  if (form.id === 'dm-modal-new-tpl') {
    store.state.templates.unshift({
      id: store.allocId(),
      name: String(fd.get('name')),
      factorId: Number(fd.get('factorId')),
      amount: Number(fd.get('amount')),
      note: String(fd.get('note') || ''),
    });
    store.save();
    closeModal();
    toast('Template aktivitas rutin disimpan.');
    render();
    return;
  }

  if (form.id === 'dm-modal-new-target') {
    const start = String(fd.get('start'));
    const end = String(fd.get('end'));
    if (end <= start) { toast('Tanggal selesai harus setelah tanggal mulai.', true); return; }
    const overlap = store.state.targets.some((t) => !(end < t.periodStart || start > t.periodEnd));
    if (overlap) { toast('Periode target bertumpang tindih dengan target yang sudah ada.', true); return; }
    store.state.targets.unshift({
      id: store.allocId(),
      periodStart: start,
      periodEnd: end,
      limitKg: Number(fd.get('limitKg')),
      note: String(fd.get('note') || ''),
    });
    store.save();
    closeModal();
    toast('Target emisi baru berhasil disimpan.');
    render();
    return;
  }

  if (form.id === 'dm-modal-edit-target') {
    const tgt = store.state.targets.find((t) => t.id === Number(form.dataset.id));
    if (tgt) {
      tgt.limitKg = Number(fd.get('limitKg'));
      tgt.note = String(fd.get('note') || '');
      store.save();
      closeModal();
      toast('Batas target diperbarui.');
      render();
    }
    return;
  }

  if (form.id === 'dm-modal-new-rem') {
    store.state.reminders.unshift({
      id: store.allocId(),
      time: String(fd.get('time')),
      channel: String(fd.get('channel')),
      days: 'Setiap Hari',
      isActive: true,
      note: String(fd.get('note') || ''),
    });
    store.save();
    closeModal();
    toast('Pengingat harian berhasil ditambahkan.');
    render();
    return;
  }

  if (form.id === 'dm-form-report') {
    const start = String(fd.get('start'));
    const end = String(fd.get('end'));
    if (end < start) { toast('Tanggal selesai tidak boleh sebelum tanggal mulai.', true); return; }
    const rep = {
      id: store.allocId(),
      title: String(fd.get('title')),
      periodStart: start,
      periodEnd: end,
      createdAt: todayIso(0),
    };
    store.state.reports.unshift(rep);
    store.save();
    ui.selectedReportId = rep.id;
    toast('Laporan jejak karbon tersimpan.');
    render();
    return;
  }

  if (form.dataset.action === 'submit-reply') {
    const articleId = Number(form.dataset.articleId);
    const parentId = form.dataset.parentId ? Number(form.dataset.parentId) : null;
    const content = String(fd.get('content') || '').trim();
    if (content.length < 2 || content.length > 1000) {
      toast('Isi balasan harus antara 2 hingga 1000 karakter.', true);
      return;
    }
    if (parentId && store.replyDepth(parentId) >= 3) {
      toast('Kedalaman balasan dibatasi maksimal 3 tingkat.', true);
      return;
    }
    const user = store.currentUser();
    store.state.articleComments.push({
      id: store.allocId(),
      articleId,
      parentId,
      userId: user.id,
      authorName: user.name,
      content,
      status: 'pending',
      isDeleted: false,
      createdAtMs: Date.now(),
    });
    const b4 = store.state.badges.find((b) => b.id === 4);
    if (b4 && !b4.unlocked) {
      b4.unlocked = true;
      store.addPoints(b4.rewardPoints);
    }
    store.pushNotification('admin', 'Balasan Baru Menunggu Moderasi', `${user.name} mengirim balasan artikel baru.`, 'admin-balasan');
    store.save();
    ui.replyToId = null;
    toast('Balasan terkirim dengan status "Menunggu persetujuan" dan masuk antrean Moderasi Admin.');
    render();
    return;
  }

  if (form.dataset.action === 'save-edit-reply') {
    const c = store.state.articleComments.find((x) => x.id === Number(form.dataset.id));
    if (!c) return;
    if ((Date.now() - c.createdAtMs) / 60000 >= 15) {
      toast('Batas waktu sunting 15 menit sudah terlewati.', true);
      return;
    }
    c.content = String(fd.get('content') || '').trim();
    store.save();
    ui.editReplyId = null;
    toast('Balasan berhasil disunting.');
    render();
    return;
  }

  if (form.id === 'dm-form-profil') {
    const user = store.currentUser();
    user.name = String(fd.get('name')).trim() || user.name;
    user.campus = String(fd.get('campus') || '').trim();
    user.studyProgram = String(fd.get('studyProgram') || '').trim();
    store.save();
    toast('Profil berhasil diperbarui.');
    render();
    return;
  }

  if (form.id === 'dm-form-rumah') {
    store.state.household.occupants = Math.max(1, Math.min(20, Number(fd.get('occupants')) || 1));
    store.state.household.powerVa = Number(fd.get('powerVa')) || 1300;
    store.save();
    toast(`Pengaturan rumah tangga disimpan (${store.state.household.occupants} penghuni, ${store.state.household.powerVa} VA).`);
    render();
    return;
  }

  if (form.id === 'dm-form-kuis') {
    const activeQs = store.state.quizQuestions.filter((q) => q.isActive);
    activeQs.forEach((q) => {
      const val = fd.get(`q_${q.id}`);
      if (val !== null) store.state.quizAnswers[q.id] = Number(val);
    });
    store.save();
    const base = store.quizBaseline();
    toast(`Kuis awal tersimpan! Garis dasar emisimu kini ${fmtNum(base.total)} kg CO2e/hari.`);
    navigate('dashboard');
    return;
  }

  // Admin modal submits
  if (form.id === 'dm-modal-adm-user') {
    const email = String(fd.get('email')).trim().toLowerCase();
    if (store.state.users.some((u) => u.email.toLowerCase() === email)) {
      toast('Email sudah terdaftar.', true);
      return;
    }
    store.state.users.push({
      id: store.allocId(),
      name: String(fd.get('name')).trim(),
      email,
      role: 'pengguna',
      campus: String(fd.get('campus') || 'Telkom University'),
      studyProgram: String(fd.get('studyProgram') || 'S1 RPL'),
      isActive: true,
      points: 0,
      streak: 0,
      reduction: 0,
      createdAt: todayIso(0),
    });
    store.save();
    closeModal();
    toast('Akun pengguna baru berhasil ditambahkan.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-quiz') {
    store.state.quizQuestions.push({
      id: store.allocId(),
      question: String(fd.get('question')).trim(),
      isActive: true,
      options: [
        { label: String(fd.get('opt1')).trim(), score: Number(fd.get('sc1')) || 0.5 },
        { label: String(fd.get('opt2')).trim(), score: Number(fd.get('sc2')) || 2.0 },
      ],
    });
    store.save();
    closeModal();
    toast('Soal kuis baru ditambahkan ke Bank Soal.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-cat') {
    const name = String(fd.get('name')).trim();
    store.state.categories.push({
      id: store.allocId(),
      name,
      code: slugify(name),
      baseUnit: String(fd.get('baseUnit')).trim(),
      color: String(fd.get('color') || '#10B981'),
      isActive: true,
    });
    store.save();
    closeModal();
    toast('Kategori emisi baru ditambahkan.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-edit-cat') {
    const cat = store.getCategory(form.dataset.id);
    if (cat) {
      cat.name = String(fd.get('name')).trim();
      cat.baseUnit = String(fd.get('baseUnit')).trim();
      cat.color = String(fd.get('color') || cat.color);
      store.save();
      closeModal();
      toast('Kategori diperbarui — warna donat Dashboard langsung menyesuaikan.');
      render();
    }
    return;
  }

  if (form.id === 'dm-modal-adm-factor') {
    store.state.emissionFactors.push({
      id: store.allocId(),
      categoryId: Number(fd.get('categoryId')),
      name: String(fd.get('name')).trim(),
      factor: Number(fd.get('factor')),
      unit: String(fd.get('unit')).trim(),
      source: String(fd.get('source')).trim(),
      sourceUrl: 'https://signsmart.menlhk.go.id',
      isActive: true,
    });
    store.save();
    closeModal();
    toast('Faktor emisi baru ditambahkan.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-portion') {
    store.state.portionUnits.push({
      id: store.allocId(),
      factorId: Number(fd.get('factorId')),
      name: String(fd.get('name')).trim(),
      kgConversion: Number(fd.get('kgConversion')),
    });
    store.save();
    closeModal();
    toast('Acuan porsi makanan disimpan.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-appliance') {
    store.state.appliances.push({
      id: store.allocId(),
      factorId: Number(fd.get('factorId')),
      name: String(fd.get('name')).trim(),
      watt: Number(fd.get('watt')),
    });
    store.save();
    closeModal();
    toast('Perangkat listrik disimpan.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-badge') {
    store.state.badges.push({
      id: store.allocId(),
      name: String(fd.get('name')).trim(),
      tier: String(fd.get('tier')),
      rewardPoints: Number(fd.get('rewardPoints')),
      description: String(fd.get('description')).trim(),
      criterion: 'custom',
      frameStyle: 'emerald',
      isActive: true,
      unlocked: true,
      earners: 1,
    });
    store.save();
    closeModal();
    toast('Lencana baru berhasil dibuat.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-challenge') {
    const startDate = String(fd.get('startDate'));
    const endDate = String(fd.get('endDate'));
    if (endDate <= startDate) { toast('Tanggal selesai harus setelah mulai.', true); return; }
    store.state.challenges.unshift({
      id: store.allocId(),
      title: String(fd.get('title')).trim(),
      description: String(fd.get('description')).trim(),
      categoryId: Number(fd.get('categoryId')),
      startDate,
      endDate,
      reductionTarget: Number(fd.get('reductionTarget')),
      rewardPoints: Number(fd.get('rewardPoints')),
      joined: false,
      progress: 0,
      completed: false,
      participants: 0,
    });
    store.save();
    closeModal();
    toast('Tantangan berjangka berhasil dibuat.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-article') {
    const title = String(fd.get('title')).trim();
    const status = String(fd.get('status'));
    const baseSlug = slugify(title);
    const exists = store.state.articles.some((a) => a.slug === baseSlug);
    const slug = exists ? `${baseSlug}-${Date.now().toString().slice(-3)}` : baseSlug;
    store.state.articles.unshift({
      id: store.allocId(),
      categoryId: Number(fd.get('categoryId')),
      title,
      slug,
      author: store.currentUser().name,
      summary: String(fd.get('summary')).trim(),
      content: String(fd.get('content')).trim(),
      status,
      publishedAt: status === 'terbit' ? todayIso(0) : null,
      coverGradient: 'linear-gradient(135deg, #065F46, #10B981 60%, #A3E635)',
    });
    store.save();
    closeModal();
    toast(status === 'terbit' ? 'Artikel diterbitkan dan langsung tampil di halaman Edukasi!' : 'Artikel disimpan sebagai Draf.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-rekom') {
    store.state.recommendations.unshift({
      id: store.allocId(),
      categoryId: Number(fd.get('categoryId')),
      title: String(fd.get('title')).trim(),
      content: String(fd.get('content')).trim(),
      threshold: Number(fd.get('threshold')),
      estimatedSaving: Number(fd.get('estimatedSaving')),
    });
    store.save();
    closeModal();
    toast('Rekomendasi aksi disimpan & langsung dievaluasi pada Dashboard.');
    render();
    return;
  }

  if (form.id === 'dm-modal-adm-ann') {
    const startDate = String(fd.get('startDate'));
    const endDate = String(fd.get('endDate'));
    if (endDate <= startDate) { toast('Tanggal berakhir harus setelah tanggal mulai.', true); return; }
    store.state.announcements.unshift({
      id: store.allocId(),
      title: String(fd.get('title')).trim(),
      content: String(fd.get('content')).trim(),
      startDate,
      endDate,
      updatedAt: Date.now(),
    });
    store.save();
    closeModal();
    toast('Pengumuman baru disimpan dan tayang di puncak Dashboard.');
    render();
  }
});

// Boot from hash
window.addEventListener('hashchange', () => {
  const h = window.location.hash.replace(/^#/, '') || 'dashboard';
  if (PAGE_TITLES[h] && h !== ui.page) {
    ui.page = h;
    render();
  }
});

const initialHash = window.location.hash.replace(/^#/, '');
if (PAGE_TITLES[initialHash]) {
  ui.page = (initialHash.startsWith('admin-') && store.currentUser().role !== 'administrator')
    ? 'dashboard'
    : initialHash;
}
render();
