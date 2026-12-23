import { fmtDate, fmtInt, fmtNum, todayIso } from './demo-store-022.js';
import { esc } from './demo-views-user-022.js';

export function renderAdminPengguna(store, ui) {
  const search = (ui.admUserSearch || '').trim().toLowerCase();
  const roleFilter = ui.admUserRole || '';
  const list = store.state.users.filter((u) => {
    if (roleFilter && u.role !== roleFilter) return false;
    if (search && !`${u.name} ${u.email}`.toLowerCase().includes(search)) return false;
    return true;
  });

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Manajemen Pengguna & Peran</h2>
        <p class="dm-head__sub">Kelola akun pengguna, aturan serah terima administrator, serta aktivasi/blokir akun (KF-04).</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="admin-new-user-modal">+ Tambah Pengguna</button>
    </div>

    <div class="dm-card">
      <div class="dm-toolbar">
        <div class="dm-toolbar__group">
          <select class="dm-select" style="width:190px" data-action="adm-user-role">
            <option value="">Semua Peran</option>
            <option value="administrator" ${roleFilter === 'administrator' ? 'selected' : ''}>Administrator</option>
            <option value="pengguna" ${roleFilter === 'pengguna' ? 'selected' : ''}>Pengguna</option>
          </select>
          <input class="dm-input" style="width:240px" type="search" placeholder="Cari nama atau email..." value="${esc(ui.admUserSearch || '')}" data-action="adm-user-search">
        </div>
      </div>

      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Pengguna</th><th>Peran</th><th>Status</th><th class="num">EcoPoint</th><th>Aksi</th></tr></thead>
          <tbody>
            ${list.map((u) => {
              const isMe = u.id === store.state.currentUserId;
              return `
                <tr>
                  <td>
                    <strong>${esc(u.name)}</strong> ${isMe ? '<span class="dm-pill dm-pill--aman">Kamu</span>' : ''}
                    <div class="dm-help">${esc(u.email)} · ${esc(u.studyProgram)}</div>
                  </td>
                  <td><span class="dm-pill dm-pill--${u.role === 'administrator' ? 'hampir' : 'info'}">${esc(u.role)}</span></td>
                  <td><span class="dm-pill dm-pill--${u.isActive ? 'aman' : 'lewat'}">${u.isActive ? 'Aktif' : 'Nonaktif'}</span></td>
                  <td class="num">${fmtInt(u.points)}</td>
                  <td>
                    <div class="dm-actions">
                      ${!isMe && u.role !== 'administrator' && u.isActive
                        ? `<button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="adm-handover" data-id="${u.id}">Serahkan Admin</button>`
                        : ''}
                      <button type="button" class="dm-btn dm-btn--${u.isActive ? 'danger' : 'primary'} dm-btn--sm" data-action="adm-toggle-user" data-id="${u.id}" ${isMe ? 'disabled' : ''}>${u.isActive ? 'Blokir' : 'Aktifkan'}</button>
                    </div>
                  </td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminKuis(store) {
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Bank Soal Kuis Awal</h2>
        <p class="dm-head__sub">Soal yang berstatus aktif langsung tampil di halaman Kuis Awal pengguna (PBI-06).</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="adm-new-quiz-modal">+ Tambah Soal</button>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Pertanyaan</th><th>Jumlah Opsi</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            ${store.state.quizQuestions.map((q) => `
              <tr>
                <td>
                  <strong>${esc(q.question)}</strong>
                  <div class="dm-help">${q.options.map((o) => `${esc(o.label)} (${o.score})`).join(' · ')}</div>
                </td>
                <td>${q.options.length} opsi</td>
                <td><span class="dm-pill dm-pill--${q.isActive ? 'aman' : 'muted'}">${q.isActive ? 'Aktif' : 'Nonaktif'}</span></td>
                <td>
                  <div class="dm-actions">
                    <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="adm-toggle-quiz" data-id="${q.id}">${q.isActive ? 'Nonaktifkan' : 'Aktifkan'}</button>
                    <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-quiz" data-id="${q.id}">Hapus</button>
                  </div>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminKuisHasil(store) {
  const baseline = store.quizBaseline();
  const me = store.currentUser();
  const rows = store.state.quizSummaryUsers.map((r) => (
    r.email === me.email ? { ...r, baseline: baseline.total, answered: baseline.answered } : r
  ));
  const avg = rows.length ? rows.reduce((s, r) => s + r.baseline, 0) / rows.length : 0;

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Hasil Kuis Awal Pengguna</h2>
        <p class="dm-head__sub">Ringkasan garis dasar emisi harian seluruh responden (KF-25).</p>
      </div>
      <span class="dm-pill dm-pill--info">Rata-rata Komunitas: ${fmtNum(avg)} kg CO2e/hari</span>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Pengguna</th><th>Tanggal</th><th class="num">Soal Terjawab</th><th class="num">Garis Dasar Harian</th></tr></thead>
          <tbody>
            ${rows.map((r) => `
              <tr>
                <td><strong>${esc(r.name)}</strong><div class="dm-help">${esc(r.email)}</div></td>
                <td>${esc(fmtDate(r.date))}</td>
                <td class="num">${r.answered} soal</td>
                <td class="num" style="color:var(--ct-accent);font-weight:700">${fmtNum(r.baseline)} kg CO2e/hari</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminKategori(store) {
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Manajemen Kategori Emisi</h2>
        <p class="dm-head__sub">Mengubah nama atau warna kategori langsung memperbarui grafik donat Dashboard & dropdown Catat Aktivitas (PBI-07 / SCRUM-8).</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="adm-new-cat-modal">+ Tambah Kategori</button>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Warna</th><th>Nama Kategori</th><th>Kode</th><th>Satuan Dasar</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            ${store.state.categories.map((c) => `
              <tr>
                <td><span class="dm-cat-dot" style="display:inline-block;width:20px;height:20px;background:${esc(c.color)}"></span></td>
                <td><strong>${esc(c.name)}</strong></td>
                <td><code>${esc(c.code)}</code></td>
                <td>${esc(c.baseUnit)}</td>
                <td><span class="dm-pill dm-pill--${c.isActive ? 'aman' : 'muted'}">${c.isActive ? 'Aktif' : 'Nonaktif'}</span></td>
                <td>
                  <div class="dm-actions">
                    <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="adm-edit-cat-modal" data-id="${c.id}">Ubah</button>
                    <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="adm-toggle-cat" data-id="${c.id}">${c.isActive ? 'Nonaktifkan' : 'Aktifkan'}</button>
                  </div>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminFaktor(store) {
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Manajemen Faktor Emisi</h2>
        <p class="dm-head__sub">Kelola nilai faktor emisi beserta sumber resminya. Faktor yang terpakai di aktivitas dilindungi dan cukup diarsipkan (PBI-08 / SCRUM-9).</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="adm-new-factor-modal">+ Tambah Faktor</button>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Faktor Emisi</th><th>Kategori</th><th class="num">Nilai</th><th>Sumber</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            ${store.state.emissionFactors.map((f) => {
              const c = store.getCategory(f.categoryId);
              return `
                <tr>
                  <td><strong>${esc(f.name)}</strong></td>
                  <td><span class="dm-pill dm-pill--muted"><span class="dm-cat-dot" style="background:${esc(c?.color || '#10B981')}"></span>${esc(c?.name || '-')}</span></td>
                  <td class="num" style="color:var(--ct-accent);font-weight:700">${fmtNum(f.factor, 3)} kg/${esc(f.unit)}</td>
                  <td>${esc(f.source)}</td>
                  <td><span class="dm-pill dm-pill--${f.isActive ? 'aman' : 'muted'}">${f.isActive ? 'Aktif' : 'Diarsipkan'}</span></td>
                  <td>
                    <div class="dm-actions">
                      <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="adm-toggle-factor" data-id="${f.id}">${f.isActive ? 'Arsipkan' : 'Aktifkan'}</button>
                      <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-factor" data-id="${f.id}">Hapus</button>
                    </div>
                  </td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminKonversi(store, ui) {
  const tab = ui.konversiTab || 'porsi';
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Manajemen Acuan Konversi Satuan</h2>
        <p class="dm-head__sub">Acuan porsi makanan & daya perangkat listrik langsung dipakai pada formulir Catat Aktivitas (PBI-09 / SCRUM-10).</p>
      </div>
      <div class="dm-head__actions">
        <div class="dm-tabs">
          <button type="button" class="dm-tab ${tab === 'porsi' ? 'is-active' : ''}" data-action="adm-konversi-tab" data-val="porsi">Porsi Makanan (${store.state.portionUnits.length})</button>
          <button type="button" class="dm-tab ${tab === 'perangkat' ? 'is-active' : ''}" data-action="adm-konversi-tab" data-val="perangkat">Perangkat Listrik (${store.state.appliances.length})</button>
        </div>
        <button type="button" class="dm-btn dm-btn--primary" data-action="${tab === 'porsi' ? 'adm-new-portion-modal' : 'adm-new-appliance-modal'}">+ Tambah ${tab === 'porsi' ? 'Porsi' : 'Perangkat'}</button>
      </div>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        ${tab === 'porsi' ? `
          <table class="dm-table">
            <thead><tr><th>Nama Acuan Porsi</th><th>Faktor Makanan</th><th class="num">Konversi (kg)</th><th>Aksi</th></tr></thead>
            <tbody>
              ${store.state.portionUnits.map((p) => {
                const f = store.getFactor(p.factorId);
                return `
                  <tr>
                    <td><strong>${esc(p.name)}</strong></td>
                    <td>${esc(f?.name || '-')}</td>
                    <td class="num">${fmtNum(p.kgConversion, 3)} kg</td>
                    <td><button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-portion" data-id="${p.id}">Hapus</button></td>
                  </tr>
                `;
              }).join('')}
            </tbody>
          </table>
        ` : `
          <table class="dm-table">
            <thead><tr><th>Nama Perangkat</th><th>Faktor Listrik</th><th class="num">Daya (Watt)</th><th>Aksi</th></tr></thead>
            <tbody>
              ${store.state.appliances.map((a) => {
                const f = store.getFactor(a.factorId);
                return `
                  <tr>
                    <td><strong>${esc(a.name)}</strong></td>
                    <td>${esc(f?.name || '-')}</td>
                    <td class="num">${fmtInt(a.watt)} W</td>
                    <td><button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-appliance" data-id="${a.id}">Hapus</button></td>
                  </tr>
                `;
              }).join('')}
            </tbody>
          </table>
        `}
      </div>
    </div>
  `;
}

export function renderAdminLencana(store) {
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Kelola Lencana</h2>
        <p class="dm-head__sub">Atur definisi lencana, tahap medali, poin hadiah, dan status aktifnya di Galeri Lencana (PBI-13).</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="adm-new-badge-modal">+ Tambah Lencana</button>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Lencana</th><th>Tahap</th><th class="num">Hadiah</th><th class="num">Peraih</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            ${store.state.badges.map((b) => `
              <tr>
                <td><strong>${esc(b.name)}</strong><div class="dm-help">${esc(b.description)}</div></td>
                <td>${esc(b.tier)}</td>
                <td class="num">+${b.rewardPoints} poin</td>
                <td class="num">${b.earners} pengguna</td>
                <td><span class="dm-pill dm-pill--${b.isActive ? 'aman' : 'muted'}">${b.isActive ? 'Aktif' : 'Nonaktif'}</span></td>
                <td>
                  <div class="dm-actions">
                    <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="adm-toggle-badge" data-id="${b.id}">${b.isActive ? 'Nonaktifkan' : 'Aktifkan'}</button>
                    <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-badge" data-id="${b.id}">Hapus</button>
                  </div>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminTantangan(store, ui) {
  const today = todayIso(0);
  const tab = ui.admTantanganTab || 'berjalan';
  const list = store.state.challenges.filter((ch) => {
    if (tab === 'berjalan') return ch.startDate <= today && ch.endDate >= today;
    if (tab === 'akan') return ch.startDate > today;
    return ch.endDate < today;
  });

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Kelola Tantangan Berjangka</h2>
        <p class="dm-head__sub">Tantangan baru yang dibuat di sini langsung tampil di menu Cari Tantangan pengguna (PBI-14).</p>
      </div>
      <div class="dm-head__actions">
        <div class="dm-tabs">
          <button type="button" class="dm-tab ${tab === 'berjalan' ? 'is-active' : ''}" data-action="adm-tantangan-tab" data-val="berjalan">Berjalan</button>
          <button type="button" class="dm-tab ${tab === 'akan' ? 'is-active' : ''}" data-action="adm-tantangan-tab" data-val="akan">Akan Datang</button>
          <button type="button" class="dm-tab ${tab === 'berakhir' ? 'is-active' : ''}" data-action="adm-tantangan-tab" data-val="berakhir">Berakhir</button>
        </div>
        <button type="button" class="dm-btn dm-btn--primary" data-action="adm-new-challenge-modal">+ Buat Tantangan</button>
      </div>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Tantangan</th><th>Kategori</th><th>Periode</th><th class="num">Target</th><th class="num">Hadiah</th><th class="num">Peserta</th><th>Aksi</th></tr></thead>
          <tbody>
            ${list.length ? list.map((ch) => {
              const c = store.getCategory(ch.categoryId);
              return `
                <tr>
                  <td><strong>${esc(ch.title)}</strong><div class="dm-help">${esc(ch.description)}</div></td>
                  <td>${esc(c?.name || '-')}</td>
                  <td>${esc(fmtDate(ch.startDate))} – ${esc(fmtDate(ch.endDate))}</td>
                  <td class="num">${ch.reductionTarget}%</td>
                  <td class="num">+${ch.rewardPoints} poin</td>
                  <td class="num">${ch.participants}</td>
                  <td><button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-challenge" data-id="${ch.id}">Hapus</button></td>
                </tr>
              `;
            }).join('') : `<tr><td colspan="7" class="dm-empty">Tidak ada tantangan di tab ini.</td></tr>`}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminArtikel(store, ui) {
  const statusFilter = ui.admArtStatus || '';
  const list = store.state.articles.filter((a) => !statusFilter || a.status === statusFilter);

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Manajemen Artikel Edukasi</h2>
        <p class="dm-head__sub">Artikel berstatus Terbit langsung tampil di halaman Edukasi publik, sedangkan Draf/Dicabut otomatis tersembunyi (PBI-16).</p>
      </div>
      <div class="dm-head__actions">
        <select class="dm-select" style="width:170px" data-action="adm-art-status">
          <option value="">Semua Status</option>
          <option value="terbit" ${statusFilter === 'terbit' ? 'selected' : ''}>Terbit</option>
          <option value="draf" ${statusFilter === 'draf' ? 'selected' : ''}>Draf</option>
          <option value="dicabut" ${statusFilter === 'dicabut' ? 'selected' : ''}>Dicabut</option>
        </select>
        <button type="button" class="dm-btn dm-btn--primary" data-action="adm-new-article-modal">+ Tulis Artikel</button>
      </div>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Artikel</th><th>Kategori</th><th>Status</th><th>Terbit</th><th>Aksi</th></tr></thead>
          <tbody>
            ${list.map((a) => {
              const cat = store.state.articleCategories.find((c) => c.id === a.categoryId);
              const pill = a.status === 'terbit' ? 'aman' : a.status === 'draf' ? 'hampir' : 'lewat';
              return `
                <tr>
                  <td><strong>${esc(a.title)}</strong><div class="dm-help">/edukasi/${esc(a.slug)}</div></td>
                  <td>${esc(cat?.name || '-')}</td>
                  <td><span class="dm-pill dm-pill--${pill}">${esc(a.status)}</span></td>
                  <td>${a.publishedAt ? esc(fmtDate(a.publishedAt)) : '-'}</td>
                  <td>
                    <div class="dm-actions">
                      ${a.status === 'terbit' ? `<button type="button" class="dm-btn dm-btn--ghost dm-btn--sm" data-action="open-article" data-slug="${esc(a.slug)}">Lihat Publik</button>` : ''}
                      <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="adm-toggle-article" data-id="${a.id}">${a.status === 'terbit' ? 'Cabut' : 'Terbitkan'}</button>
                      <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-article" data-id="${a.id}">Hapus</button>
                    </div>
                  </td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminRekomendasi(store, ui) {
  const testCatId = Number(ui.ujiCatId) || 1;
  const testEmission = Number(ui.ujiEmission ?? 25);
  const matched = store.state.recommendations
    .filter((r) => r.categoryId === testCatId && testEmission >= r.threshold)
    .sort((a, b) => b.estimatedSaving - a.estimatedSaving);

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Manajemen Rekomendasi Aksi</h2>
        <p class="dm-head__sub">Atur ambang pemicu per kategori & uji pemicu secara langsung tanpa mencatat aktivitas sungguhan (PBI-17).</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="adm-new-rekom-modal">+ Tambah Rekomendasi</button>
    </div>

    <div class="dm-card">
      <h3 class="dm-card__title" style="margin-bottom:12px">Uji Pemicu Rekomendasi</h3>
      <div class="dm-form-grid">
        <div class="dm-field">
          <label class="dm-label">Kategori Uji</label>
          <select class="dm-select" data-action="uji-pemicu-cat">
            ${store.state.categories.map((c) => `<option value="${c.id}" ${c.id === testCatId ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
          </select>
        </div>
        <div class="dm-field">
          <label class="dm-label">Simulasi Emisi Periode (kg CO2e)</label>
          <input class="dm-input" type="number" step="0.5" min="0" value="${testEmission}" data-action="uji-pemicu-val">
        </div>
      </div>
      <div class="dm-calc-box">
        <div>
          <div class="dm-label">Hasil Simulasi Pemicu (${matched.length} rekomendasi cocok)</div>
          <p class="dm-calc-box__step">${matched.length ? matched.map((m) => `✓ ${m.title} (ambang ≥ ${fmtNum(m.threshold)} kg)`).join(' · ') : 'Belum ada rekomendasi yang terpicu pada angka emisi ini.'}</p>
        </div>
      </div>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Kategori</th><th>Judul & Isi Rekomendasi</th><th class="num">Ambang Pemicu</th><th class="num">Taksiran Hemat</th><th>Aksi</th></tr></thead>
          <tbody>
            ${store.state.recommendations.map((r) => {
              const c = store.getCategory(r.categoryId);
              return `
                <tr>
                  <td><span class="dm-pill dm-pill--muted"><span class="dm-cat-dot" style="background:${esc(c?.color || '#10B981')}"></span>${esc(c?.name || '-')}</span></td>
                  <td><strong>${esc(r.title)}</strong><div class="dm-help">${esc(r.content)}</div></td>
                  <td class="num">&ge; ${fmtNum(r.threshold)} kg</td>
                  <td class="num" style="color:var(--ct-accent);font-weight:700">${fmtNum(r.estimatedSaving, 1)} kg</td>
                  <td><button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-rekom" data-id="${r.id}">Hapus</button></td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminPengumuman(store) {
  const today = todayIso(0);
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Manajemen Pengumuman</h2>
        <p class="dm-head__sub">Pengumuman paling baru yang sedang tayang otomatis tampil sebagai banner di puncak Dashboard (PBI-18).</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="adm-new-ann-modal">+ Buat Pengumuman</button>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Pengumuman</th><th>Periode Tayang</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            ${store.state.announcements.map((a) => {
              const st = a.endDate < today ? ['Kedaluwarsa', 'muted'] : a.startDate > today ? ['Akan tayang', 'info'] : ['Sedang tayang', 'aman'];
              return `
                <tr>
                  <td><strong>${esc(a.title)}</strong><div class="dm-help">${esc(a.content)}</div></td>
                  <td>${esc(fmtDate(a.startDate))} – ${esc(fmtDate(a.endDate))}</td>
                  <td><span class="dm-pill dm-pill--${st[1]}">${st[0]}</span></td>
                  <td><button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-delete-ann" data-id="${a.id}">Hapus</button></td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderAdminBalasan(store, ui) {
  const tab = ui.balasanTab || 'pending';
  const counts = {
    pending: store.state.articleComments.filter((c) => c.status === 'pending' && !c.isDeleted).length,
    approved: store.state.articleComments.filter((c) => c.status === 'approved' && !c.isDeleted).length,
    rejected: store.state.articleComments.filter((c) => c.status === 'rejected' && !c.isDeleted).length,
  };
  const list = store.state.articleComments
    .filter((c) => !c.isDeleted && c.status === tab)
    .sort((a, b) => b.createdAtMs - a.createdAtMs);

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Moderasi Balasan Artikel</h2>
        <p class="dm-head__sub">Setujui atau tolak balasan pengguna sebelum tampil di halaman baca Edukasi (PBI-19 / SCRUM-23).</p>
      </div>
      <div class="dm-tabs">
        <button type="button" class="dm-tab ${tab === 'pending' ? 'is-active' : ''}" data-action="adm-balasan-tab" data-val="pending">Menunggu (${counts.pending})</button>
        <button type="button" class="dm-tab ${tab === 'approved' ? 'is-active' : ''}" data-action="adm-balasan-tab" data-val="approved">Disetujui (${counts.approved})</button>
        <button type="button" class="dm-tab ${tab === 'rejected' ? 'is-active' : ''}" data-action="adm-balasan-tab" data-val="rejected">Ditolak (${counts.rejected})</button>
      </div>
    </div>

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Penulis</th><th>Artikel & Tingkat</th><th>Isi Balasan</th><th>Aksi Moderasi</th></tr></thead>
          <tbody>
            ${list.length ? list.map((c) => {
              const art = store.state.articles.find((a) => a.id === c.articleId);
              const depth = store.replyDepth(c.id);
              return `
                <tr>
                  <td><strong>${esc(c.authorName)}</strong></td>
                  <td>
                    <button type="button" class="dm-btn dm-btn--ghost dm-btn--sm" style="padding:0;height:auto;border:0" data-action="open-article" data-slug="${esc(art?.slug || '')}">${esc(art?.title || 'Artikel')}</button>
                    <div class="dm-help">Tingkat ${depth}${c.parentId ? ` · Membalas #${c.parentId}` : ' · Komentar utama'}</div>
                  </td>
                  <td style="max-width:360px">${esc(c.content)}</td>
                  <td>
                    <div class="dm-actions">
                      ${c.status !== 'approved' ? `<button type="button" class="dm-btn dm-btn--primary dm-btn--sm" data-action="adm-approve-reply" data-id="${c.id}">Setujui</button>` : ''}
                      ${c.status !== 'rejected' ? `<button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="adm-reject-reply" data-id="${c.id}">Tolak</button>` : ''}
                    </div>
                  </td>
                </tr>
              `;
            }).join('') : `<tr><td colspan="4" class="dm-empty">Tidak ada balasan pada tab ini.</td></tr>`}
          </tbody>
        </table>
      </div>
    </div>
  `;
}
