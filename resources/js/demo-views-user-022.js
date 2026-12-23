import { fmtDate, fmtInt, fmtNum, monthBounds, todayIso } from './demo-store-022.js';

export function esc(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function renderTrendSvg(series) {
  const { points, avgComparison } = series;
  const W = 580;
  const H = 220;
  const padL = 42;
  const padR = 16;
  const padT = 18;
  const padB = 34;
  const plotW = W - padL - padR;
  const plotH = H - padT - padB;
  const maxVal = Math.max(5, avgComparison * 1.25, ...points.map((p) => p.emission)) * 1.1;

  const xy = points.map((p, i) => {
    const x = padL + (points.length <= 1 ? plotW / 2 : (i / (points.length - 1)) * plotW);
    const y = padT + plotH - (p.emission / maxVal) * plotH;
    return { ...p, x: Math.round(x * 10) / 10, y: Math.round(y * 10) / 10 };
  });

  const linePath = xy.map((p, i) => `${i === 0 ? 'M' : 'L'}${p.x} ${p.y}`).join(' ');
  const areaPath = xy.length
    ? `${linePath} L${xy[xy.length - 1].x} ${padT + plotH} L${xy[0].x} ${padT + plotH} Z`
    : '';
  const avgY = Math.round((padT + plotH - (avgComparison / maxVal) * plotH) * 10) / 10;
  const stepLabel = points.length > 12 ? Math.ceil(points.length / 7) : 1;

  const gridLines = [0, 0.5, 1].map((ratio) => {
    const val = maxVal * ratio;
    const y = Math.round((padT + plotH - ratio * plotH) * 10) / 10;
    return `
      <line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="rgba(94,190,151,0.16)" stroke-dasharray="3 4"/>
      <text x="${padL - 8}" y="${y + 4}" text-anchor="end" fill="#8CA099" font-size="11">${fmtNum(val, 1)}</text>
    `;
  }).join('');

  const dots = xy.map((p, i) => `
    <g>
      <circle cx="${p.x}" cy="${p.y}" r="${points.length > 14 ? 3 : 4.2}" fill="#A3E635" stroke="#06130E" stroke-width="1.5">
        <title>${esc(fmtDate(p.date))}: ${fmtNum(p.emission)} kg CO2e</title>
      </circle>
      ${(i % stepLabel === 0 || i === xy.length - 1)
        ? `<text x="${p.x}" y="${H - 10}" text-anchor="middle" fill="#8CA099" font-size="11">${esc(p.label)}</text>`
        : ''}
    </g>
  `).join('');

  return `
    <svg class="dm-chart-svg" viewBox="0 0 ${W} ${H}" role="img" aria-label="Grafik tren emisi harian">
      <defs>
        <linearGradient id="dmTrendFill" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#10B981" stop-opacity="0.38"/>
          <stop offset="100%" stop-color="#10B981" stop-opacity="0.02"/>
        </linearGradient>
      </defs>
      ${gridLines}
      <line x1="${padL}" y1="${avgY}" x2="${W - padR}" y2="${avgY}" stroke="#F59E0B" stroke-width="1.5" stroke-dasharray="6 4"/>
      <text x="${W - padR}" y="${Math.max(12, avgY - 6)}" text-anchor="end" fill="#FCD34D" font-size="11">Pembanding: ${fmtNum(avgComparison)} kg/hari</text>
      ${areaPath ? `<path d="${areaPath}" fill="url(#dmTrendFill)"/>` : ''}
      ${linePath ? `<path d="${linePath}" fill="none" stroke="#10B981" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/>` : ''}
      ${dots}
    </svg>
  `;
}

export function renderDonutSvg(breakdown) {
  const { total, rows } = breakdown;
  const r = 68;
  const C = 2 * Math.PI * r;
  let offset = 0;

  const segments = total > 0
    ? rows.filter((row) => row.emission > 0).map((row) => {
        const dash = (row.percent / 100) * C;
        const seg = `<circle cx="90" cy="90" r="${r}" fill="none" stroke="${esc(row.color)}" stroke-width="22" stroke-dasharray="${dash.toFixed(2)} ${(C - dash).toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}" transform="rotate(-90 90 90)"><title>${esc(row.name)}: ${fmtNum(row.emission)} kg (${fmtNum(row.percent, 1)}%)</title></circle>`;
        offset += dash;
        return seg;
      }).join('')
    : `<circle cx="90" cy="90" r="${r}" fill="none" stroke="rgba(148,163,184,0.24)" stroke-width="22"/>`;

  return `
    <svg width="180" height="180" viewBox="0 0 180 180" role="img" aria-label="Grafik donat rincian emisi per kategori">
      ${segments}
      <text x="90" y="84" text-anchor="middle" fill="#E8EDEB" font-size="20" font-weight="800">${fmtNum(total, 1)}</text>
      <text x="90" y="103" text-anchor="middle" fill="#8CA099" font-size="11">kg CO2e</text>
    </svg>
  `;
}

export function renderDashboard(store, ui) {
  const user = store.currentUser();
  const firstName = user.name.trim().split(/\s+/)[0];
  const hour = new Date().getHours();
  const greet = hour >= 4 && hour < 11 ? 'Selamat pagi' : hour < 15 ? 'Selamat siang' : hour < 18 ? 'Selamat sore' : 'Selamat malam';
  const dateLabel = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

  const todayEm = store.todayEmission();
  const monthEm = store.monthEmission();
  const baseline = store.quizBaseline();
  const tgt = store.activeTarget();
  const spentTarget = tgt ? store.sumEmissionInRange(tgt.periodStart, tgt.periodEnd) : 0;
  const sisaTarget = tgt ? Math.round((tgt.limitKg - spentTarget) * 100) / 100 : 0;
  const pctTarget = tgt && tgt.limitKg > 0 ? Math.min(100, Math.round((spentTarget / tgt.limitKg) * 100)) : 0;
  const overTarget = tgt && sisaTarget < 0;

  const ann = store.activeAnnouncement();
  const trend = store.trendSeries(ui.trendRange || '7');
  const breakdown = store.categoryBreakdown();
  const rekoms = store.triggeredRecommendations();
  const recent = [...store.state.activities]
    .sort((a, b) => (b.date.localeCompare(a.date) || b.id - a.id))
    .slice(0, 5);

  return `
    <div class="ds">
      <header class="ds-kepala">
        <p class="ds-kepala__tanggal">${esc(dateLabel)}</p>
        <h2 class="ds-kepala__judul">${greet}, ${esc(firstName)}</h2>
        <p class="ds-kepala__teks">Ini ringkasan jejak karbonmu. Pantau emisi hari ini, jaga targetmu, dan lihat perkembangannya.</p>
      </header>

      ${ann ? `
        <aside class="ds-umum" aria-label="Pengumuman">
          <svg class="ap-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10v4h3l6 4V6L7 10zM17 9a4 4 0 0 1 0 6"/></svg>
          <div>
            <p class="ds-umum__judul">${esc(ann.title)}</p>
            <p class="ds-umum__isi">${esc(ann.content)}</p>
          </div>
          <button type="button" class="ct-tombol-tutup" data-action="dismiss-announcement" data-key="${esc(ann.versionKey)}" aria-label="Tutup pengumuman">&times;</button>
        </aside>
      ` : ''}

      <section class="ds-statistik" aria-label="Ringkasan angka">
        <article class="ds-stat ds-stat--sorot">
          <div class="ds-stat__kepala">
            <h3 class="ds-stat__label">Emisi hari ini</h3>
            <span class="ds-stat__ikon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2"/></svg></span>
          </div>
          <p class="ds-stat__angka">${fmtNum(todayEm)} <span class="ds-stat__satuan">kg CO2e</span></p>
          <p class="ds-stat__ket">Garis dasar kuis awal ${fmtNum(baseline.total)} kg per hari</p>
        </article>

        <article class="ds-stat">
          <div class="ds-stat__kepala">
            <h3 class="ds-stat__label">Emisi bulan ini</h3>
            <span class="ds-stat__ikon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/></svg></span>
          </div>
          <p class="ds-stat__angka">${fmtNum(monthEm)} <span class="ds-stat__satuan">kg CO2e</span></p>
          <p class="ds-stat__ket">${store.state.activities.length} catatan tersimpan</p>
        </article>

        <article class="ds-stat">
          <div class="ds-stat__kepala">
            <h3 class="ds-stat__label">Sisa kuota target</h3>
            <span class="ds-stat__ikon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/></svg></span>
          </div>
          ${tgt ? `
            <p class="ds-stat__angka" style="${overTarget ? 'color:#FDA4AF' : ''}">${fmtNum(Math.abs(sisaTarget))} <span class="ds-stat__satuan">kg CO2e</span></p>
            <progress class="ds-stat__batang ${overTarget ? 'ds-stat__batang--lewat' : ''}" value="${pctTarget}" max="100"></progress>
            <p class="ds-stat__ket">${overTarget ? 'Terlampaui' : 'Tersisa'} dari batas ${fmtNum(tgt.limitKg)} kg (${pctTarget}%)</p>
          ` : `
            <p class="ds-stat__ket">Belum ada target untuk periode ini.</p>
            <a href="#target" class="dm-btn dm-btn--secondary dm-btn--sm" data-dm-nav="target">Tetapkan Target</a>
          `}
        </article>

        <article class="ds-stat">
          <div class="ds-stat__kepala">
            <h3 class="ds-stat__label">EcoPoint</h3>
            <span class="ds-stat__ikon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14Z"/><path d="m5 19 8-8"/></svg></span>
          </div>
          <p class="ds-stat__angka">${fmtInt(user.points)} <span class="ds-stat__satuan">poin</span></p>
          <p class="ds-stat__ket">Streak berjalan: ${user.streak} hari</p>
        </article>
      </section>

      <div class="dm-grid-2">
        <section class="dm-card" style="margin-bottom:0">
          <div class="dm-card__head">
            <h3 class="dm-card__title">Tren emisi harian</h3>
            <div class="dm-tabs">
              ${[['7', '7 hari'], ['30', '30 hari'], ['target', 'Periode Target']].map(([k, lbl]) => `
                <button type="button" class="dm-tab ${(ui.trendRange || '7') === k ? 'is-active' : ''}" data-action="set-trend" data-val="${k}">${lbl}</button>
              `).join('')}
            </div>
          </div>
          ${renderTrendSvg(trend)}
        </section>

        <section class="dm-card" style="margin-bottom:0">
          <div class="dm-card__head">
            <h3 class="dm-card__title">Rincian per kategori</h3>
            <span class="dm-pill dm-pill--aman">Bulan ini</span>
          </div>
          <div class="dm-donut-wrap">
            <div style="display:grid;place-items:center">${renderDonutSvg(breakdown)}</div>
            <ul class="dm-legend">
              ${breakdown.rows.map((r) => `
                <li class="dm-legend__item" data-action="filter-riwayat-cat" data-id="${r.categoryId}" title="Lihat riwayat ${esc(r.name)}">
                  <span class="dm-legend__left">
                    <span class="dm-cat-dot" style="background:${esc(r.color)}"></span>
                    <span class="dm-legend__name">${esc(r.name)}</span>
                  </span>
                  <span class="dm-legend__val">${fmtNum(r.emission)} kg (${fmtNum(r.percent, 1)}%)</span>
                </li>
              `).join('')}
            </ul>
          </div>
        </section>
      </div>

      <section class="dm-card" style="margin-top:20px">
        <div class="dm-card__head">
          <div>
            <h3 class="dm-card__title">Rekomendasi aksi untukmu</h3>
            <p class="dm-help">Otomatis muncul ketika emisi kategori melewati ambang pemicu (maksimal 3 kartu).</p>
          </div>
          ${user.role === 'administrator' ? '<a href="#admin-rekomendasi" class="dm-btn dm-btn--ghost dm-btn--sm" data-dm-nav="admin-rekomendasi">Kelola Pemicu</a>' : ''}
        </div>
        ${rekoms.length ? `
          <div class="dm-rekom-grid">
            ${rekoms.map((r) => `
              <article class="dm-rekom-item">
                <span class="dm-pill dm-pill--info" style="align-self:flex-start;border-color:${esc(r.categoryColor)}55;color:${esc(r.categoryColor)}">${esc(r.categoryName)} · Hemat ~${fmtNum(r.estimatedSaving, 1)} kg</span>
                <h4>${esc(r.title)}</h4>
                <p>${esc(r.content)}</p>
                <p style="font-size:12px;color:#FCD34D">${esc(r.triggerText)}</p>
                <button type="button" class="ct-tombol-tutup" data-action="dismiss-rekom" data-id="${r.id}" aria-label="Tutup rekomendasi ${esc(r.categoryName)}">&times;</button>
              </article>
            `).join('')}
          </div>
        ` : `<p class="dm-help">Seluruh kategori emisimu masih berada di bawah ambang rekomendasi. Pertahankan!</p>`}
      </section>

      <section class="dm-card">
        <div class="dm-card__head">
          <h3 class="dm-card__title">Aktivitas terbaru</h3>
          <div class="dm-actions">
            <a href="#aktivitas-buat" class="dm-btn dm-btn--primary dm-btn--sm" data-dm-nav="aktivitas-buat">+ Catat Aktivitas</a>
            <a href="#aktivitas" class="dm-btn dm-btn--secondary dm-btn--sm" data-dm-nav="aktivitas">Lihat semua</a>
          </div>
        </div>
        <div class="dm-table-wrap">
          <table class="dm-table">
            <thead>
              <tr><th>Tanggal</th><th>Kategori</th><th>Aktivitas</th><th class="num">Jumlah</th><th class="num">Emisi</th></tr>
            </thead>
            <tbody>
              ${recent.map((a) => {
                const f = store.getFactor(a.factorId);
                const c = f ? store.getCategory(f.categoryId) : null;
                return `
                  <tr>
                    <td>${esc(fmtDate(a.date))}</td>
                    <td><span class="dm-pill dm-pill--muted"><span class="dm-cat-dot" style="background:${esc(c?.color || '#10B981')}"></span>${esc(c?.name || '-')}</span></td>
                    <td><strong>${esc(f?.name || '-')}</strong><div class="dm-help">${esc(a.note || '')}</div></td>
                    <td class="num">${fmtNum(a.amount, 2)} ${esc(f?.unit || '')}</td>
                    <td class="num" style="color:var(--ct-accent);font-weight:700">${fmtNum(a.emission)} kg CO2e</td>
                  </tr>
                `;
              }).join('')}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  `;
}

export function renderCatatAktivitas(store, ui) {
  const activeCats = store.state.categories.filter((c) => c.isActive);
  const selectedCatId = Number(ui.catatCatId) || (activeCats[0]?.id ?? 1);
  const cat = store.getCategory(selectedCatId) || activeCats[0];
  const factors = store.state.emissionFactors.filter((f) => f.isActive && f.categoryId === cat?.id);
  const selectedFactorId = factors.some((f) => f.id === Number(ui.catatFactorId)) ? Number(ui.catatFactorId) : (factors[0]?.id ?? 0);

  const isFood = cat?.code === 'makanan';
  const isElec = cat?.code === 'listrik';
  const mode = (isFood && ui.catatMode === 'porsi') || (isElec && ui.catatMode === 'perangkat') ? ui.catatMode : 'langsung';

  const portions = store.state.portionUnits.filter((p) => p.factorId === selectedFactorId);
  const appliances = store.state.appliances;
  const amountVal = ui.catatAmount ?? (isFood && mode === 'porsi' ? '1' : isElec && mode === 'perangkat' ? '4' : '10');
  const selectedPortionId = Number(ui.catatPortionId) || portions[0]?.id || '';
  const selectedAppId = Number(ui.catatApplianceId) || appliances[0]?.id || '';

  const preview = selectedFactorId
    ? store.calculateEmission({
        factorId: selectedFactorId,
        amount: mode === 'perangkat' ? 1 : amountVal,
        hours: mode === 'perangkat' ? amountVal : 0,
        mode,
        portionId: selectedPortionId,
        applianceId: selectedAppId,
        useHousehold: true,
      })
    : { error: 'Belum ada faktor emisi aktif pada kategori ini.' };

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Catat Aktivitas Emisi Harian</h2>
        <p class="dm-head__sub">Terhubung langsung dengan Data Master Kategori/Faktor, Konversi Satuan, Pembagian Rumah Tangga (${store.state.household.occupants} penghuni), Target, dan Dashboard.</p>
      </div>
      <a href="#aktivitas" class="dm-btn dm-btn--secondary" data-dm-nav="aktivitas">Lihat Riwayat</a>
    </div>

    <div class="dm-card">
      <label class="dm-label" style="display:block;margin-bottom:10px">1. Pilih Kategori Emisi</label>
      <div class="dm-cat-grid">
        ${activeCats.map((c) => `
          <button type="button" class="dm-cat-btn ${c.id === cat?.id ? 'is-active' : ''}" data-action="catat-pick-cat" data-id="${c.id}">
            <span class="dm-cat-dot" style="background:${esc(c.color)}"></span>
            <span>${esc(c.name)}</span>
          </button>
        `).join('')}
      </div>

      <form id="dm-form-catat" class="dm-form-grid">
        <div class="dm-field">
          <label class="dm-label" for="dm-catat-factor">2. Faktor Emisi</label>
          <select class="dm-select" id="dm-catat-factor" name="factorId" data-action="catat-change">
            ${factors.map((f) => `<option value="${f.id}" ${f.id === selectedFactorId ? 'selected' : ''}>${esc(f.name)} (${fmtNum(f.factor, 3)} kg/${esc(f.unit)})</option>`).join('')}
          </select>
        </div>

        <div class="dm-field">
          <label class="dm-label" for="dm-catat-date">Tanggal Aktivitas</label>
          <input class="dm-input" id="dm-catat-date" name="date" type="date" value="${esc(ui.catatDate || todayIso(0))}" required>
        </div>

        ${(isFood && portions.length) || (isElec && appliances.length) ? `
          <div class="dm-field dm-field--full">
            <label class="dm-label">Metode Input (Konversi Satuan PBI-09)</label>
            <div class="dm-tabs">
              <button type="button" class="dm-tab ${mode === 'langsung' ? 'is-active' : ''}" data-action="catat-mode" data-val="langsung">Input Langsung (${esc(cat?.baseUnit || '')})</button>
              ${isFood && portions.length ? `<button type="button" class="dm-tab ${mode === 'porsi' ? 'is-active' : ''}" data-action="catat-mode" data-val="porsi">Pakai Acuan Porsi</button>` : ''}
              ${isElec && appliances.length ? `<button type="button" class="dm-tab ${mode === 'perangkat' ? 'is-active' : ''}" data-action="catat-mode" data-val="perangkat">Pakai Perangkat Listrik (Watt × Jam)</button>` : ''}
            </div>
          </div>
        ` : ''}

        ${mode === 'porsi' && portions.length ? `
          <div class="dm-field">
            <label class="dm-label" for="dm-catat-portion">Acuan Porsi Makanan</label>
            <select class="dm-select" id="dm-catat-portion" name="portionId" data-action="catat-change">
              ${portions.map((p) => `<option value="${p.id}" ${p.id === selectedPortionId ? 'selected' : ''}>${esc(p.name)} (${fmtNum(p.kgConversion, 2)} kg)</option>`).join('')}
            </select>
          </div>
        ` : ''}

        ${mode === 'perangkat' && appliances.length ? `
          <div class="dm-field">
            <label class="dm-label" for="dm-catat-appliance">Perangkat Listrik</label>
            <select class="dm-select" id="dm-catat-appliance" name="applianceId" data-action="catat-change">
              ${appliances.map((a) => `<option value="${a.id}" ${a.id === selectedAppId ? 'selected' : ''}>${esc(a.name)} (${a.watt} Watt)</option>`).join('')}
            </select>
          </div>
        ` : ''}

        <div class="dm-field">
          <label class="dm-label" for="dm-catat-amount">${mode === 'porsi' ? 'Jumlah Porsi' : mode === 'perangkat' ? 'Durasi Pemakaian (Jam)' : `Jumlah (${esc(cat?.baseUnit || 'unit')})`}</label>
          <input class="dm-input" id="dm-catat-amount" name="amount" type="number" step="any" min="0.01" value="${esc(amountVal)}" data-action="catat-change" required>
        </div>

        <div class="dm-field dm-field--full">
          <label class="dm-label" for="dm-catat-note">Catatan (opsional)</label>
          <input class="dm-input" id="dm-catat-note" name="note" type="text" placeholder="Contoh: Perjalanan ke kampus Telkom University" value="${esc(ui.catatNote || '')}">
        </div>

        <div class="dm-field dm-field--full">
          <div class="dm-calc-box">
            <div>
              <div class="dm-label">Pratinjau Perhitungan Otomatis (KF-20)</div>
              ${preview.error
                ? `<p class="dm-calc-box__step" style="color:#FDA4AF">${esc(preview.error)}</p>`
                : `<div class="dm-calc-box__val">${fmtNum(preview.emission)} kg CO2e</div><p class="dm-calc-box__step">${esc(preview.step)}</p>`}
            </div>
            <button type="submit" class="dm-btn dm-btn--primary" ${preview.error ? 'disabled' : ''}>Simpan Catatan (+5 EcoPoint)</button>
          </div>
        </div>
      </form>
    </div>
  `;
}

export function renderRiwayat(store, ui) {
  const catFilter = ui.riwayatCat || '';
  const search = (ui.riwayatSearch || '').trim().toLowerCase();
  const rows = [...store.state.activities]
    .sort((a, b) => b.date.localeCompare(a.date) || b.id - a.id)
    .filter((a) => {
      const f = store.getFactor(a.factorId);
      if (catFilter && (!f || String(f.categoryId) !== String(catFilter))) return false;
      if (search) {
        const hay = `${f?.name || ''} ${a.note || ''} ${a.date}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    });

  const totalEm = rows.reduce((s, a) => s + Number(a.emission || 0), 0);

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Riwayat Aktivitas Emisi</h2>
        <p class="dm-head__sub">Menampilkan ${rows.length} catatan dengan total <strong>${fmtNum(totalEm)} kg CO2e</strong>.</p>
      </div>
      <a href="#aktivitas-buat" class="dm-btn dm-btn--primary" data-dm-nav="aktivitas-buat">+ Catat Aktivitas Baru</a>
    </div>

    <div class="dm-card">
      <div class="dm-toolbar">
        <div class="dm-toolbar__group">
          <select class="dm-select" style="width:210px" data-action="riwayat-filter-cat">
            <option value="">Semua Kategori</option>
            ${store.state.categories.map((c) => `<option value="${c.id}" ${String(catFilter) === String(c.id) ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
          </select>
          <input class="dm-input" style="width:240px" type="search" placeholder="Cari catatan atau faktor..." value="${esc(ui.riwayatSearch || '')}" data-action="riwayat-search">
        </div>
      </div>

      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead>
            <tr><th>Tanggal</th><th>Kategori</th><th>Faktor & Catatan</th><th class="num">Jumlah</th><th class="num">Emisi</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            ${rows.length ? rows.map((a) => {
              const f = store.getFactor(a.factorId);
              const c = f ? store.getCategory(f.categoryId) : null;
              return `
                <tr>
                  <td>${esc(fmtDate(a.date))}</td>
                  <td><span class="dm-pill dm-pill--muted"><span class="dm-cat-dot" style="background:${esc(c?.color || '#10B981')}"></span>${esc(c?.name || '-')}</span></td>
                  <td><strong>${esc(f?.name || '-')}</strong><div class="dm-help">${esc(a.note || '-')}</div></td>
                  <td class="num">${fmtNum(a.amount, 2)} ${esc(f?.unit || '')}</td>
                  <td class="num" style="color:var(--ct-accent);font-weight:700">${fmtNum(a.emission)} kg</td>
                  <td>
                    <div class="dm-actions">
                      <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="edit-activity-modal" data-id="${a.id}">Ubah</button>
                      <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="delete-activity" data-id="${a.id}">Hapus</button>
                    </div>
                  </td>
                </tr>
              `;
            }).join('') : `<tr><td colspan="6" class="dm-empty">Tidak ada catatan yang cocok.</td></tr>`}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

export function renderTemplate(store) {
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Template Aktivitas Rutin</h2>
        <p class="dm-head__sub">Simpan kebiasaan harian sekali, lalu klik "Pakai Hari Ini" untuk langsung mencatat emisi ke Riwayat & Dashboard.</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="new-template-modal">+ Tambah Template</button>
    </div>

    <div class="dm-grid-3">
      ${store.state.templates.map((t) => {
        const f = store.getFactor(t.factorId);
        const c = f ? store.getCategory(f.categoryId) : null;
        const calc = store.calculateEmission({ factorId: t.factorId, amount: t.amount });
        return `
          <article class="dm-card" style="margin-bottom:0;display:flex;flex-direction:column;gap:12px">
            <span class="dm-pill dm-pill--muted" style="align-self:flex-start"><span class="dm-cat-dot" style="background:${esc(c?.color || '#10B981')}"></span>${esc(c?.name || '-')}</span>
            <h3 class="dm-card__title">${esc(t.name)}</h3>
            <p class="dm-help">${esc(f?.name || '-')} · ${fmtNum(t.amount, 2)} ${esc(f?.unit || '')} ≈ <strong style="color:var(--ct-accent)">${fmtNum(calc.emission || 0)} kg CO2e</strong></p>
            <p class="dm-help">${esc(t.note || '')}</p>
            <div class="dm-actions" style="margin-top:auto;padding-top:8px">
              <button type="button" class="dm-btn dm-btn--primary dm-btn--sm" data-action="use-template" data-id="${t.id}">Pakai Hari Ini</button>
              <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="delete-template" data-id="${t.id}">Hapus</button>
            </div>
          </article>
        `;
      }).join('')}
    </div>
  `;
}

export function renderTarget(store) {
  const active = store.activeTarget();
  const spent = active ? store.sumEmissionInRange(active.periodStart, active.periodEnd) : 0;
  const pct = active && active.limitKg > 0 ? Math.round((spent / active.limitKg) * 100) : 0;
  const clamped = Math.min(100, pct);
  const status = pct >= 100 ? ['Terlampaui', 'lewat', '#F43F5E'] : pct >= 70 ? ['Hampir', 'hampir', '#F59E0B'] : ['Aman', 'aman', '#10B981'];
  const r = 58;
  const C = 2 * Math.PI * r;
  const dash = (clamped / 100) * C;

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Target Emisi Bulanan</h2>
        <p class="dm-head__sub">Tetapkan batas kuota emisi per periode. Sistem otomatis mencegah tumpang tindih periode dan memperbarui Dashboard.</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="new-target-modal">+ Tambah Target</button>
    </div>

    ${active ? `
      <div class="dm-card">
        <div class="dm-ring-box">
          <svg class="dm-ring-svg" viewBox="0 0 148 148">
            <circle cx="74" cy="74" r="${r}" fill="none" stroke="rgba(255,255,255,0.09)" stroke-width="14"/>
            <circle cx="74" cy="74" r="${r}" fill="none" stroke="${status[2]}" stroke-width="14" stroke-linecap="round" stroke-dasharray="${dash.toFixed(1)} ${C.toFixed(1)}" transform="rotate(-90 74 74)"/>
            <text x="74" y="72" text-anchor="middle" fill="#E8EDEB" font-size="24" font-weight="800">${pct}%</text>
            <text x="74" y="92" text-anchor="middle" fill="#8CA099" font-size="11">terpakai</text>
          </svg>
          <div style="flex:1;min-width:240px">
            <span class="dm-pill dm-pill--${status[1]}">Status: ${status[0]}</span>
            <h3 class="dm-card__title" style="margin-top:10px">${esc(fmtDate(active.periodStart))} – ${esc(fmtDate(active.periodEnd))}</h3>
            <p class="dm-help" style="margin:6px 0 12px">${esc(active.note || 'Target aktif bulan berjalan')}</p>
            <div class="dm-grid-3" style="margin-bottom:0">
              <div><div class="dm-help">Terpakai</div><strong>${fmtNum(spent)} kg CO2e</strong></div>
              <div><div class="dm-help">Batas Target</div><strong>${fmtNum(active.limitKg)} kg CO2e</strong></div>
              <div><div class="dm-help">${active.limitKg - spent >= 0 ? 'Sisa Kuota' : 'Kelebihan'}</div><strong style="color:${status[2]}">${fmtNum(Math.abs(active.limitKg - spent))} kg CO2e</strong></div>
            </div>
          </div>
          <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="edit-target-modal" data-id="${active.id}">Ubah Batas</button>
        </div>
      </div>
    ` : ''}

    <div class="dm-card">
      <h3 class="dm-card__title" style="margin-bottom:14px">Riwayat Target Emisi</h3>
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Periode</th><th class="num">Batas</th><th class="num">Realisasi</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr></thead>
          <tbody>
            ${store.state.targets.map((t) => {
              const used = t.historicalSpent !== undefined ? t.historicalSpent : store.sumEmissionInRange(t.periodStart, t.periodEnd);
              const p = t.limitKg > 0 ? Math.round((used / t.limitKg) * 100) : 0;
              const st = p >= 100 ? ['Terlampaui', 'lewat'] : p >= 70 ? ['Hampir', 'hampir'] : ['Aman', 'aman'];
              return `
                <tr>
                  <td>${esc(fmtDate(t.periodStart))} – ${esc(fmtDate(t.periodEnd))}</td>
                  <td class="num">${fmtNum(t.limitKg)} kg</td>
                  <td class="num">${fmtNum(used)} kg (${p}%)</td>
                  <td><span class="dm-pill dm-pill--${st[1]}">${st[0]}</span></td>
                  <td>${esc(t.note || '-')}</td>
                  <td>
                    <div class="dm-actions">
                      <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="edit-target-modal" data-id="${t.id}">Ubah</button>
                      <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="delete-target" data-id="${t.id}">Hapus</button>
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

export function renderPengingat(store) {
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Pengingat Pencatatan Harian</h2>
        <p class="dm-head__sub">Atur jadwal pengingat otomatis WIB via email dan lonceng notifikasi aplikasi.</p>
      </div>
      <button type="button" class="dm-btn dm-btn--primary" data-action="new-reminder-modal">+ Tambah Pengingat</button>
    </div>

    <div class="dm-grid-2">
      ${store.state.reminders.map((r) => `
        <article class="dm-card" style="margin-bottom:0">
          <div class="dm-card__head">
            <div>
              <div style="font-size:28px;font-weight:800;color:var(--ct-accent)">${esc(r.time)} <span style="font-size:13px;color:var(--ct-text-muted)">WIB</span></div>
              <div class="dm-help">${esc(r.days)} · ${esc(r.channel)}</div>
            </div>
            <label class="dm-switch">
              <input type="checkbox" ${r.isActive ? 'checked' : ''} data-action="toggle-reminder" data-id="${r.id}">
              <span>${r.isActive ? 'Aktif' : 'Nonaktif'}</span>
            </label>
          </div>
          <p class="dm-help" style="margin-bottom:14px">${esc(r.note || '-')}</p>
          <div class="dm-actions">
            <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="test-reminder" data-id="${r.id}">Uji Kirim Notifikasi</button>
            <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="delete-reminder" data-id="${r.id}">Hapus</button>
          </div>
        </article>
      `).join('')}
    </div>
  `;
}

export function renderLaporan(store, ui) {
  if (ui.selectedReportId) {
    const rep = store.state.reports.find((r) => r.id === Number(ui.selectedReportId));
    if (rep) {
      const acts = store.state.activities.filter((a) => a.date >= rep.periodStart && a.date <= rep.periodEnd);
      const total = acts.reduce((s, a) => s + Number(a.emission || 0), 0);
      const brk = store.categoryBreakdown(rep.periodStart, rep.periodEnd);
      const trend = store.trendSeries('30');
      const user = store.currentUser();
      return `
        <div class="dm-head dm-no-print">
          <div>
            <h2 class="dm-head__title">${esc(rep.title)}</h2>
            <p class="dm-head__sub">Periode ${esc(fmtDate(rep.periodStart))} – ${esc(fmtDate(rep.periodEnd))} · Siap cetak / unduh PDF.</p>
          </div>
          <div class="dm-head__actions">
            <button type="button" class="dm-btn dm-btn--secondary" data-action="close-report">← Kembali</button>
            <button type="button" class="dm-btn dm-btn--primary" data-action="print-report">Unduh / Cetak PDF</button>
          </div>
        </div>

        <div class="dm-card">
          <div class="dm-card__head">
            <div>
              <h3 class="dm-card__title">${esc(rep.title)}</h3>
              <p class="dm-help">Pemilik: ${esc(user.name)} (${esc(user.campus)}) · Periode: ${esc(fmtDate(rep.periodStart))} s.d. ${esc(fmtDate(rep.periodEnd))}</p>
            </div>
            <span class="dm-pill dm-pill--aman">Total: ${fmtNum(total)} kg CO2e</span>
          </div>

          <div class="dm-grid-2">
            <div>
              <h4 style="margin:0 0 10px">Grafik Tren Periode</h4>
              ${renderTrendSvg(trend)}
            </div>
            <div>
              <h4 style="margin:0 0 10px">Distribusi per Kategori</h4>
              <div class="dm-donut-wrap">
                <div>${renderDonutSvg(brk)}</div>
                <ul class="dm-legend">
                  ${brk.rows.map((r) => `<li class="dm-legend__item"><span class="dm-legend__left"><span class="dm-cat-dot" style="background:${esc(r.color)}"></span><span>${esc(r.name)}</span></span><span>${fmtNum(r.emission)} kg (${fmtNum(r.percent, 1)}%)</span></li>`).join('')}
                </ul>
              </div>
            </div>
          </div>

          <h4 style="margin:18px 0 10px">Rincian Aktivitas (${acts.length} catatan)</h4>
          <div class="dm-table-wrap">
            <table class="dm-table">
              <thead><tr><th>Tanggal</th><th>Aktivitas</th><th class="num">Jumlah</th><th class="num">Emisi</th></tr></thead>
              <tbody>
                ${acts.map((a) => {
                  const f = store.getFactor(a.factorId);
                  return `<tr><td>${esc(fmtDate(a.date))}</td><td>${esc(f?.name || '-')} — ${esc(a.note || '')}</td><td class="num">${fmtNum(a.amount)} ${esc(f?.unit || '')}</td><td class="num">${fmtNum(a.emission)} kg</td></tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>
        </div>
      `;
    }
  }

  const cur = monthBounds();
  const start = ui.repStart || cur.start;
  const end = ui.repEnd || todayIso(0);
  const previewTotal = store.sumEmissionInRange(start, end);
  const previewCount = store.state.activities.filter((a) => a.date >= start && a.date <= end).length;

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Laporan Jejak Karbon</h2>
        <p class="dm-head__sub">Susun laporan periode tertentu dengan pratinjau angka langsung, grafik SVG, dan ekspor PDF.</p>
      </div>
    </div>

    <div class="dm-card">
      <h3 class="dm-card__title" style="margin-bottom:14px">Susun Laporan Baru</h3>
      <form id="dm-form-report" class="dm-form-grid">
        <div class="dm-field dm-field--full">
          <label class="dm-label" for="dm-rep-title">Judul Laporan</label>
          <input class="dm-input" id="dm-rep-title" name="title" value="${esc(ui.repTitle || 'Laporan Jejak Karbon Periode Ini')}" required>
        </div>
        <div class="dm-field">
          <label class="dm-label" for="dm-rep-start">Tanggal Mulai</label>
          <input class="dm-input" id="dm-rep-start" name="start" type="date" value="${esc(start)}" data-action="rep-preview-change" required>
        </div>
        <div class="dm-field">
          <label class="dm-label" for="dm-rep-end">Tanggal Selesai</label>
          <input class="dm-input" id="dm-rep-end" name="end" type="date" value="${esc(end)}" data-action="rep-preview-change" required>
        </div>
        <div class="dm-field dm-field--full">
          <div class="dm-calc-box">
            <div>
              <div class="dm-label">Pratinjau Langsung</div>
              <div class="dm-calc-box__val">${fmtNum(previewTotal)} kg CO2e</div>
              <p class="dm-calc-box__step">Dihitung dari ${previewCount} aktivitas pada rentang ${esc(fmtDate(start))} – ${esc(fmtDate(end))}</p>
            </div>
            <button type="submit" class="dm-btn dm-btn--primary">Simpan & Buka Laporan</button>
          </div>
        </div>
      </form>
    </div>

    <div class="dm-card">
      <h3 class="dm-card__title" style="margin-bottom:14px">Daftar Laporan Tersimpan</h3>
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Judul</th><th>Periode</th><th class="num">Total Emisi</th><th>Aksi</th></tr></thead>
          <tbody>
            ${store.state.reports.map((r) => `
              <tr>
                <td><strong>${esc(r.title)}</strong></td>
                <td>${esc(fmtDate(r.periodStart))} – ${esc(fmtDate(r.periodEnd))}</td>
                <td class="num" style="color:var(--ct-accent);font-weight:700">${fmtNum(store.sumEmissionInRange(r.periodStart, r.periodEnd))} kg</td>
                <td>
                  <div class="dm-actions">
                    <button type="button" class="dm-btn dm-btn--primary dm-btn--sm" data-action="open-report" data-id="${r.id}">Lihat & PDF</button>
                    <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="delete-report" data-id="${r.id}">Hapus</button>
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

export function renderTantangan(store, ui, mineOnly = false) {
  const today = todayIso(0);
  const catFilter = ui.tantanganCat || '';
  const list = store.state.challenges.filter((ch) => {
    if (mineOnly && !ch.joined) return false;
    if (catFilter && String(ch.categoryId) !== String(catFilter)) return false;
    return true;
  });

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">${mineOnly ? 'Tantangan Saya' : 'Cari Tantangan'}</h2>
        <p class="dm-head__sub">${mineOnly ? 'Pantau progres tantangan yang kamu ikuti dan klaim hadiah EcoPoint saat mencapai 100%.' : 'Ikuti tantangan pengurangan emisi untuk meraih EcoPoint dan naik peringkat di Papan Peringkat.'}</p>
      </div>
      <div class="dm-head__actions">
        <select class="dm-select" style="width:200px" data-action="tantangan-filter-cat">
          <option value="">Semua Kategori</option>
          ${store.state.categories.map((c) => `<option value="${c.id}" ${String(catFilter) === String(c.id) ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
        </select>
        <a href="#${mineOnly ? 'tantangan' : 'tantangan-saya'}" class="dm-btn dm-btn--secondary" data-dm-nav="${mineOnly ? 'tantangan' : 'tantangan-saya'}">${mineOnly ? 'Cari Tantangan Lain' : 'Tantangan Saya'}</a>
      </div>
    </div>

    <div class="dm-grid-2">
      ${list.length ? list.map((ch) => {
        const c = store.getCategory(ch.categoryId);
        const st = ch.endDate < today ? ['Berakhir', 'muted'] : ch.startDate > today ? ['Akan Datang', 'info'] : ['Berjalan', 'aman'];
        return `
          <article class="dm-card" style="margin-bottom:0;display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
              <span class="dm-pill dm-pill--${st[1]}">${st[0]}</span>
              <span class="dm-pill dm-pill--hampir">+${ch.rewardPoints} EcoPoint</span>
            </div>
            <h3 class="dm-card__title">${esc(ch.title)}</h3>
            <p class="dm-help">${esc(ch.description)}</p>
            <div class="dm-help">Kategori: <strong>${esc(c?.name || '-')}</strong> · Target turun ${ch.reductionTarget}% · ${esc(fmtDate(ch.startDate))} – ${esc(fmtDate(ch.endDate))} · ${ch.participants} peserta</div>
            ${ch.joined ? `
              <div>
                <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:6px">
                  <span>Progres kamu</span><strong>${ch.progress}%${ch.completed ? ' (Selesai)' : ''}</strong>
                </div>
                <div class="dm-prog"><div class="dm-prog__fill" style="width:${ch.progress}%"></div></div>
              </div>
            ` : ''}
            <div class="dm-actions" style="margin-top:auto;padding-top:6px">
              ${!ch.joined && st[0] !== 'Berakhir'
                ? `<button type="button" class="dm-btn dm-btn--primary dm-btn--sm" data-action="join-challenge" data-id="${ch.id}">Ikuti Tantangan</button>`
                : ''}
              ${ch.joined && !ch.completed && st[0] === 'Berjalan'
                ? `<button type="button" class="dm-btn dm-btn--primary dm-btn--sm" data-action="advance-challenge" data-id="${ch.id}">Hitung Progres (+20%)</button>
                   <button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="leave-challenge" data-id="${ch.id}">Mundur</button>`
                : ''}
              ${ch.completed ? `<span class="dm-pill dm-pill--aman">Hadiah +${ch.rewardPoints} Poin Diklaim</span>` : ''}
            </div>
          </article>
        `;
      }).join('') : `<div class="dm-card dm-empty" style="grid-column:1/-1">Belum ada tantangan pada filter ini.</div>`}
    </div>
  `;
}

export function renderLencana(store) {
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Galeri Lencana & Bingkai Avatar</h2>
        <p class="dm-head__sub">Raih lencana dari konsistensi pencatatan, tantangan, dan diskusi artikel. Pasang bingkai avatar yang langsung tampil di bilah atas & Papan Peringkat.</p>
      </div>
      ${store.state.activeFrameBadgeId ? `<button type="button" class="dm-btn dm-btn--secondary" data-action="remove-frame">Lepas Bingkai Aktif</button>` : ''}
    </div>

    <div class="dm-grid-4">
      ${store.state.badges.filter((b) => b.isActive).map((b) => {
        const isEquipped = store.state.activeFrameBadgeId === b.id;
        return `
          <article class="dm-badge-card ${b.unlocked ? '' : 'dm-badge-card--locked'}">
            <div style="display:flex;justify-content:space-between;align-items:center">
              <div class="dm-badge-medal">${b.tier === 'Emas' ? '🏆' : b.tier === 'Perak' ? '🥈' : '🥉'}</div>
              <span class="dm-pill dm-pill--${b.unlocked ? 'aman' : 'muted'}">${b.unlocked ? 'Diraih' : 'Terkunci'}</span>
            </div>
            <h3 class="dm-card__title" style="font-size:16px">${esc(b.name)}</h3>
            <p class="dm-help">${esc(b.description)}</p>
            <div class="dm-help">Tahap: <strong>${esc(b.tier)}</strong> · +${b.rewardPoints} EcoPoint</div>
            <div style="margin-top:auto;padding-top:8px">
              ${b.unlocked
                ? (isEquipped
                    ? `<span class="dm-pill dm-pill--hampir">Bingkai Terpasang</span>`
                    : `<button type="button" class="dm-btn dm-btn--primary dm-btn--sm" data-action="equip-frame" data-id="${b.id}">Pasang Bingkai</button>`)
                : `<span class="dm-help">Selesaikan syarat untuk membuka</span>`}
            </div>
          </article>
        `;
      }).join('')}
    </div>
  `;
}

export function renderPeringkat(store, ui) {
  const period = ui.rankPeriod || 'bulan';
  const sortBy = ui.rankSort || 'poin';
  const rows = store.leaderboard(period, sortBy);
  const podium = rows.slice(0, 3);
  const curId = store.state.currentUserId;
  const me = rows.find((r) => r.userId === curId) || rows[0];
  const frameClass = store.state.activeFrameBadgeId ? 'dm-avatar-framed' : '';

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Papan Peringkat Komunitas</h2>
        <p class="dm-head__sub">Bersaing positif bersama civitas akademika dalam memangkas jejak karbon harian. Poin langsung naik setiap kali aktivitas atau tantangan diselesaikan.</p>
      </div>
      <div class="dm-head__actions">
        <div class="dm-tabs">
          ${[['minggu', 'Mingguan'], ['bulan', 'Bulanan'], ['semua', 'Sepanjang Waktu']].map(([k, lbl]) => `
            <button type="button" class="dm-tab ${period === k ? 'is-active' : ''}" data-action="rank-period" data-val="${k}">${lbl}</button>
          `).join('')}
        </div>
        <select class="dm-select" style="width:185px" data-action="rank-sort">
          <option value="poin" ${sortBy === 'poin' ? 'selected' : ''}>Urut: Total Poin</option>
          <option value="streak" ${sortBy === 'streak' ? 'selected' : ''}>Urut: Streak Berjalan</option>
          <option value="penurunan" ${sortBy === 'penurunan' ? 'selected' : ''}>Urut: Penurunan Emisi</option>
        </select>
      </div>
    </div>

    ${podium.length >= 3 ? `
      <div class="ct-podium-wadah" style="margin-bottom:24px">
        ${[1, 0, 2].map((idx) => {
          const p = podium[idx];
          const pos = idx + 1;
          const isMe = p.userId === curId;
          return `
            <div class="ct-podium-item ct-podium-item--${pos}">
              <div class="ct-podium-lencana">${pos === 1 ? '👑 1' : pos}</div>
              <div class="ct-podium-foto-wadah ${isMe ? frameClass : ''}">
                <div class="ct-podium-foto">${esc(p.name.charAt(0).toUpperCase())}</div>
              </div>
              <h4 class="ct-podium-nama">${esc(p.name)}</h4>
              <div class="ct-podium-skor">
                <span class="ct-podium-angka" ${pos === 1 ? 'style="color:#F59E0B"' : ''}>${fmtInt(p.points)}</span>
                <span class="ct-podium-satuan">Poin Jejak</span>
              </div>
              <div class="ct-podium-badge-bar">
                <span class="dm-pill dm-pill--aman">🔥 ${p.streak} Hari</span>
                <span class="dm-pill dm-pill--hampir">📉 ${fmtNum(p.reduction, 1)}%</span>
              </div>
            </div>
          `;
        }).join('')}
      </div>
    ` : ''}

    <div class="dm-card">
      <div class="dm-table-wrap">
        <table class="dm-table">
          <thead><tr><th>Peringkat</th><th>Pengguna</th><th class="num">Total Poin</th><th class="num">Streak</th><th class="num">Penurunan Emisi</th></tr></thead>
          <tbody>
            ${rows.map((r) => {
              const isMe = r.userId === curId;
              return `
                <tr ${isMe ? 'style="background:rgba(16,185,129,0.12)"' : ''}>
                  <td><strong>#${r.rank}</strong></td>
                  <td>
                    <div style="display:flex;align-items:center;gap:10px">
                      <span class="dm-reply__avatar ${isMe ? frameClass : ''}">${esc(r.name.charAt(0).toUpperCase())}</span>
                      <strong>${esc(r.name)}</strong>
                      ${isMe ? '<span class="dm-pill dm-pill--aman">Kamu</span>' : ''}
                    </div>
                  </td>
                  <td class="num" style="color:var(--ct-accent);font-weight:800">${fmtInt(r.points)}</td>
                  <td class="num">🔥 ${r.streak} hari</td>
                  <td class="num" style="color:#6EE7B7">${fmtNum(r.reduction, 1)}%</td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
      ${me ? `
        <div class="dm-calc-box" style="margin-top:16px">
          <div><strong>Posisi Kamu di Komunitas: #${me.rank} dari ${rows.length} peserta</strong></div>
          <div class="dm-actions">
            <span class="dm-pill dm-pill--aman">Poin: ${fmtInt(me.points)}</span>
            <span class="dm-pill dm-pill--hampir">Streak: ${me.streak} hari</span>
            <span class="dm-pill dm-pill--info">Penurunan: ${fmtNum(me.reduction, 1)}%</span>
          </div>
        </div>
      ` : ''}
    </div>
  `;
}

function renderReplyTree(store, articleId, parentId, depth, ui) {
  const curId = store.state.currentUserId;
  const nowMs = Date.now();
  const list = store.state.articleComments
    .filter((c) => c.articleId === articleId && c.parentId === parentId)
    .filter((c) => c.status === 'approved' || (c.status === 'pending' && c.userId === curId) || c.isDeleted)
    .sort((a, b) => a.createdAtMs - b.createdAtMs);

  if (!list.length) return '';

  return `
    <ul class="dm-replies ${depth > 1 ? 'dm-replies--nested' : ''}">
      ${list.map((c) => {
        const isAuthor = c.userId === curId;
        const minutesAgo = Math.floor((nowMs - c.createdAtMs) / 60000);
        const canEdit = isAuthor && !c.isDeleted && minutesAgo < 15;
        const canReply = depth < 3 && !c.isDeleted && c.status === 'approved';
        const isReplyingHere = Number(ui.replyToId) === c.id;
        const isEditingHere = Number(ui.editReplyId) === c.id;

        return `
          <li>
            <div class="dm-reply">
              <div class="dm-reply__head">
                <div class="dm-reply__author">
                  <span class="dm-reply__avatar">${esc(c.authorName.charAt(0).toUpperCase())}</span>
                  <div>
                    <strong>${esc(c.authorName)}</strong>
                    <span class="dm-help" style="margin-left:8px">${minutesAgo < 1 ? 'Baru saja' : `${minutesAgo} menit lalu`} · Tingkat ${depth}</span>
                  </div>
                </div>
                <div>
                  ${c.status === 'pending' && !c.isDeleted ? `<span class="dm-pill dm-pill--hampir">Menunggu persetujuan</span>` : ''}
                  ${isAuthor && !c.isDeleted ? `<span class="dm-pill dm-pill--aman">Kamu</span>` : ''}
                </div>
              </div>

              ${isEditingHere ? `
                <form class="dm-reply__inline-form" data-action="save-edit-reply" data-id="${c.id}">
                  <textarea class="dm-textarea" name="content" required minlength="2" maxlength="1000">${esc(c.content)}</textarea>
                  <div class="dm-actions">
                    <button type="submit" class="dm-btn dm-btn--primary dm-btn--sm">Simpan Suntingan</button>
                    <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="cancel-reply-box">Batal</button>
                  </div>
                </form>
              ` : `
                <p class="dm-reply__text ${c.isDeleted ? 'dm-reply__text--deleted' : ''}">
                  ${c.isDeleted ? 'Balasan ini telah dihapus.' : esc(c.content)}
                </p>
              `}

              ${!c.isDeleted ? `
                <div class="dm-reply__foot">
                  ${canReply ? `<button type="button" class="dm-btn dm-btn--ghost dm-btn--sm" data-action="open-reply-box" data-id="${c.id}" aria-label="Balas balasan dari ${esc(c.authorName)}">Balas</button>` : ''}
                  ${depth >= 3 ? `<span class="dm-help">Batas kedalaman 3 tingkat</span>` : ''}
                  ${canEdit ? `<button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="open-edit-reply" data-id="${c.id}">Sunting (${15 - minutesAgo} mnt tersisa)</button>` : ''}
                  ${isAuthor ? `<button type="button" class="dm-btn dm-btn--danger dm-btn--sm" data-action="delete-reply" data-id="${c.id}">Hapus</button>` : ''}
                </div>
              ` : ''}

              ${isReplyingHere ? `
                <form class="dm-reply__inline-form" data-action="submit-reply" data-article-id="${articleId}" data-parent-id="${c.id}">
                  <textarea class="dm-textarea" name="content" placeholder="Tulis balasan untuk ${esc(c.authorName)} (2–1000 karakter)..." required minlength="2" maxlength="1000"></textarea>
                  <div class="dm-actions">
                    <button type="submit" class="dm-btn dm-btn--primary dm-btn--sm">Kirim Balasan</button>
                    <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="cancel-reply-box">Batal</button>
                  </div>
                </form>
              ` : ''}
            </div>
            ${renderReplyTree(store, articleId, c.id, depth + 1, ui)}
          </li>
        `;
      }).join('')}
    </ul>
  `;
}

export function renderEdukasi(store, ui) {
  if (ui.activeArticleSlug) {
    const art = store.state.articles.find((a) => a.slug === ui.activeArticleSlug && a.status === 'terbit');
    if (art) {
      const cat = store.state.articleCategories.find((c) => c.id === art.categoryId);
      const words = art.content.trim().split(/\s+/).length;
      const readMin = Math.max(1, Math.ceil(words / 180));
      const repliesHtml = renderReplyTree(store, art.id, null, 1, ui);
      const approvedCount = store.state.articleComments.filter((c) => c.articleId === art.id && c.status === 'approved' && !c.isDeleted).length;

      return `
        <div class="dm-head">
          <button type="button" class="dm-btn dm-btn--secondary" data-action="close-article">← Kembali ke Edukasi</button>
          ${store.currentUser().role === 'administrator' ? `<a href="#admin-balasan" class="dm-btn dm-btn--ghost dm-btn--sm" data-dm-nav="admin-balasan">Buka Antrean Moderasi Balasan (${store.pendingRepliesCount()})</a>` : ''}
        </div>

        <article class="dm-card dm-prose">
          <div class="dm-article-cover" style="background:${esc(art.coverGradient)};border-radius:14px;margin-bottom:20px">
            <span class="dm-pill dm-pill--aman" style="background:rgba(6,19,14,0.72)">${esc(cat?.name || 'Edukasi')}</span>
            <span class="dm-pill dm-pill--muted" style="background:rgba(6,19,14,0.72)">${readMin} menit baca</span>
          </div>
          <h2 class="dm-head__title" style="font-size:30px;margin-bottom:10px">${esc(art.title)}</h2>
          <p class="dm-help" style="margin-bottom:22px">Oleh <strong>${esc(art.author)}</strong> · Terbit ${esc(fmtDate(art.publishedAt))} · Slug: <code>/edukasi/${esc(art.slug)}</code></p>
          <div class="dm-prose__content">
            ${art.content.split(/\n+/).map((p) => `<p>${esc(p)}</p>`).join('')}
          </div>
        </article>

        <section class="dm-card dm-prose">
          <div class="dm-card__head">
            <h3 class="dm-card__title">Diskusi & Balasan Artikel (${approvedCount})</h3>
            <span class="dm-pill dm-pill--info">Berjenjang maks. 3 tingkat · Moderasi Admin</span>
          </div>

          <form data-action="submit-reply" data-article-id="${art.id}" data-parent-id="" style="display:flex;flex-direction:column;gap:10px">
            <textarea class="dm-textarea" name="content" placeholder="Tulis pendapat atau pertanyaanmu tentang artikel ini (2–1000 karakter)..." required minlength="2" maxlength="1000"></textarea>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
              <span class="dm-help">Balasan baru masuk antrean moderasi dengan pelat "Menunggu persetujuan".</span>
              <button type="submit" class="dm-btn dm-btn--primary dm-btn--sm">Kirim Balasan</button>
            </div>
          </form>

          ${repliesHtml || `<div class="dm-empty">Belum ada balasan. Jadi yang pertama berbagi pendapat.</div>`}
        </section>
      `;
    }
  }

  const catFilter = ui.eduCat || '';
  const search = (ui.eduSearch || '').trim().toLowerCase();
  const published = store.state.articles
    .filter((a) => a.status === 'terbit')
    .filter((a) => !catFilter || String(a.categoryId) === String(catFilter))
    .filter((a) => !search || `${a.title} ${a.summary}`.toLowerCase().includes(search));

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Edukasi Jejak Karbon</h2>
        <p class="dm-head__sub">Halaman baca publik artikel terbit (PBI-16) lengkap dengan diskusi balasan berjenjang 3 tingkat (PBI-19).</p>
      </div>
      <div class="dm-head__actions">
        <select class="dm-select" style="width:210px" data-action="edu-filter-cat">
          <option value="">Semua Kategori</option>
          ${store.state.articleCategories.map((c) => `<option value="${c.id}" ${String(catFilter) === String(c.id) ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
        </select>
        <input class="dm-input" style="width:220px" type="search" placeholder="Cari artikel..." value="${esc(ui.eduSearch || '')}" data-action="edu-search">
      </div>
    </div>

    ${published.length ? `
      <div class="dm-grid-3">
        ${published.map((a) => {
          const cat = store.state.articleCategories.find((c) => c.id === a.categoryId);
          const readMin = Math.max(1, Math.ceil(a.content.trim().split(/\s+/).length / 180));
          const replyCnt = store.state.articleComments.filter((c) => c.articleId === a.id && c.status === 'approved' && !c.isDeleted).length;
          return `
            <article class="dm-article-card" data-action="open-article" data-slug="${esc(a.slug)}">
              <div class="dm-article-cover" style="background:${esc(a.coverGradient)}">
                <span class="dm-pill dm-pill--aman" style="background:rgba(6,19,14,0.72)">${esc(cat?.name || 'Edukasi')}</span>
                <span class="dm-pill dm-pill--muted" style="background:rgba(6,19,14,0.72)">${readMin} menit baca</span>
              </div>
              <div class="dm-article-body">
                <h3>${esc(a.title)}</h3>
                <p>${esc(a.summary)}</p>
                <div class="dm-article-meta">
                  <span>${esc(fmtDate(a.publishedAt))}</span>
                  <span>💬 ${replyCnt} balasan</span>
                </div>
              </div>
            </article>
          `;
        }).join('')}
      </div>
    ` : `<div class="dm-card dm-empty">Artikel sedang disiapkan. Kembali lagi nanti.</div>`}
  `;
}

export function renderProfil(store) {
  const user = store.currentUser();
  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Profil Saya</h2>
        <p class="dm-head__sub">Kelola identitas akun, kampus, dan program studi (PBI-01).</p>
      </div>
      <div class="dm-head__actions">
        <button type="button" class="dm-btn dm-btn--secondary dm-btn--sm" data-action="reset-demo">Reset Data Awal</button>
      </div>
    </div>

    <div class="dm-grid-2">
      <div class="dm-card" style="margin-bottom:0">
        <h3 class="dm-card__title" style="margin-bottom:14px">Identitas Pengguna</h3>
        <form id="dm-form-profil" class="dm-form-grid">
          <div class="dm-field dm-field--full">
            <label class="dm-label">Nama Lengkap</label>
            <input class="dm-input" name="name" value="${esc(user.name)}" required>
          </div>
          <div class="dm-field dm-field--full">
            <label class="dm-label">Email</label>
            <input class="dm-input" value="${esc(user.email)}" disabled>
          </div>
          <div class="dm-field">
            <label class="dm-label">Kampus / Instansi</label>
            <input class="dm-input" name="campus" value="${esc(user.campus)}">
          </div>
          <div class="dm-field">
            <label class="dm-label">Program Studi</label>
            <input class="dm-input" name="studyProgram" value="${esc(user.studyProgram)}">
          </div>
          <div class="dm-field dm-field--full">
            <button type="submit" class="dm-btn dm-btn--primary">Simpan Perubahan Profil</button>
          </div>
        </form>
      </div>

      <div class="dm-card" style="margin-bottom:0">
        <h3 class="dm-card__title" style="margin-bottom:14px">Ganti Perspektif Akun Cepat</h3>
        <p class="dm-help" style="margin-bottom:14px">Pindah akun aktif dalam 1 klik untuk mendemokan alur multi-pengguna (mis. balasan artikel antar anggota atau peringkat).</p>
        <div style="display:flex;flex-direction:column;gap:8px">
          ${store.state.users.filter((u) => u.isActive).map((u) => `
            <button type="button" class="dm-cat-btn ${u.id === user.id ? 'is-active' : ''}" data-action="switch-user" data-id="${u.id}">
              <span class="dm-reply__avatar">${esc(u.name.charAt(0).toUpperCase())}</span>
              <span style="flex:1">${esc(u.name)} <span class="dm-help" style="display:block">${esc(u.email)} · ${esc(u.role)}</span></span>
              ${u.id === user.id ? '<span class="dm-pill dm-pill--aman">Aktif</span>' : ''}
            </button>
          `).join('')}
        </div>
      </div>
    </div>
  `;
}

export function renderRumahTangga(store) {
  const { occupants, powerVa } = store.state.household;
  const sampleKwh = 10;
  const factor = 0.79;
  const perCapita = (sampleKwh * factor) / Math.max(1, occupants);

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Pengaturan Konsumsi Rumah Tangga</h2>
        <p class="dm-head__sub">Jumlah penghuni otomatis membagi emisi listrik PLN di Catat Aktivitas (PBI-02 terintegrasi KF-20).</p>
      </div>
    </div>

    <div class="dm-card">
      <form id="dm-form-rumah" class="dm-form-grid">
        <div class="dm-field">
          <label class="dm-label" for="dm-occ-range">Jumlah Penghuni Rumah: <strong id="dm-occ-val" style="color:var(--ct-accent)">${occupants} orang</strong></label>
          <input class="dm-range" id="dm-occ-range" name="occupants" type="range" min="1" max="20" value="${occupants}">
          <p class="dm-help">Rentang valid 1 hingga 20 penghuni.</p>
        </div>

        <div class="dm-field">
          <label class="dm-label" for="dm-power-va">Daya Listrik PLN</label>
          <select class="dm-select" id="dm-power-va" name="powerVa">
            ${[450, 900, 1300, 2200, 3500, 4400, 6600].map((va) => `<option value="${va}" ${Number(powerVa) === va ? 'selected' : ''}>${fmtInt(va)} VA</option>`).join('')}
          </select>
        </div>

        <div class="dm-field dm-field--full">
          <div class="dm-calc-box">
            <div>
              <div class="dm-label">Simulasi Beban Listrik Per Kapita (Contoh 10 kWh PLN)</div>
              <div class="dm-calc-box__val" id="dm-rumah-sim">${fmtNum(perCapita)} kg CO2e / orang</div>
              <p class="dm-calc-box__step">10 kWh × 0,79 kg/kWh ÷ ${occupants} penghuni</p>
            </div>
            <button type="submit" class="dm-btn dm-btn--primary">Simpan Pengaturan</button>
          </div>
        </div>
      </form>
    </div>
  `;
}

export function renderKuisAwal(store) {
  const activeQs = store.state.quizQuestions.filter((q) => q.isActive);
  const baseline = store.quizBaseline();

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Kuis Awal & Garis Dasar Emisi</h2>
        <p class="dm-head__sub">Pertanyaan diambil langsung dari Bank Soal Kuis (PBI-06). Hasilnya langsung memperbarui garis dasar di Dashboard.</p>
      </div>
      <span class="dm-pill dm-pill--aman">Garis Dasar Saat Ini: ${fmtNum(baseline.total)} kg CO2e/hari</span>
    </div>

    <div class="dm-card">
      <form id="dm-form-kuis">
        ${activeQs.map((q, idx) => `
          <div style="margin-bottom:22px;padding-bottom:18px;border-bottom:1px solid var(--ap-garis)">
            <p style="margin:0 0 12px;font-weight:700">${idx + 1}. ${esc(q.question)}</p>
            <div class="dm-grid-2" style="margin-bottom:0">
              ${q.options.map((opt, oi) => `
                <label class="dm-cat-btn" style="font-weight:500">
                  <input type="radio" name="q_${q.id}" value="${oi}" ${Number(store.state.quizAnswers[q.id]) === oi ? 'checked' : ''} required>
                  <span>${esc(opt.label)} <span class="dm-help">(${fmtNum(opt.score, 1)} kg/hari)</span></span>
                </label>
              `).join('')}
            </div>
          </div>
        `).join('')}
        <button type="submit" class="dm-btn dm-btn--primary">Simpan Jawaban & Hitung Garis Dasar</button>
      </form>
    </div>
  `;
}

export function renderKalkulator(store, ui) {
  const factors = store.state.emissionFactors.filter((f) => f.isActive);
  const factorId = Number(ui.calcFactorId) || factors[0]?.id || 1;
  const amount = ui.calcAmount ?? '15';
  const res = store.calculateEmission({ factorId, amount, useHousehold: false });
  const kmEq = res.emission ? res.emission / 0.12 : 0;

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Kalkulator Jejak Karbon Publik</h2>
        <p class="dm-head__sub">Simulasi cepat tanpa pembagian rumah tangga memakai mesin KF-20 & Data Master Faktor Emisi aktif (KF-24).</p>
      </div>
    </div>

    <div class="dm-card">
      <div class="dm-form-grid">
        <div class="dm-field">
          <label class="dm-label">Pilih Aktivitas / Faktor Emisi</label>
          <select class="dm-select" data-action="calc-change-factor">
            ${factors.map((f) => {
              const c = store.getCategory(f.categoryId);
              return `<option value="${f.id}" ${f.id === factorId ? 'selected' : ''}>${esc(c?.name || '')} — ${esc(f.name)} (${fmtNum(f.factor, 3)} kg/${esc(f.unit)})</option>`;
            }).join('')}
          </select>
        </div>
        <div class="dm-field">
          <label class="dm-label">Jumlah</label>
          <input class="dm-input" type="number" step="any" min="0.01" value="${esc(amount)}" data-action="calc-change-amount">
        </div>
      </div>

      <div class="dm-calc-box">
        <div>
          <div class="dm-label">Estimasi Jejak Karbon</div>
          <div class="dm-calc-box__val">${res.error ? '0,00' : fmtNum(res.emission)} kg CO2e</div>
          <p class="dm-calc-box__step">${res.error ? esc(res.error) : `${esc(res.step)} · Setara ${fmtNum(kmEq, 1)} km berkendara motor`}</p>
        </div>
        <a href="#aktivitas-buat" class="dm-btn dm-btn--primary" data-dm-nav="aktivitas-buat">Catat ke Riwayat</a>
      </div>
    </div>
  `;
}

export function renderKomunitas(store) {
  const activeUsers = store.state.users.filter((u) => u.isActive).length;
  const totalActs = store.state.activities.length + 142;
  const totalPoints = store.state.users.reduce((s, u) => s + (Number(u.points) || 0), 0);
  const totalSaved = Math.round((store.state.users.reduce((s, u) => s + (Number(u.reduction) || 0) * 6.5, 0)) * 10) / 10;

  return `
    <div class="dm-head">
      <div>
        <h2 class="dm-head__title">Statistik Dampak Komunitas</h2>
        <p class="dm-head__sub">Ringkasan kontribusi gabungan civitas akademika CarbonTrace terhadap SDG 13 (KF-27).</p>
      </div>
    </div>

    <div class="dm-grid-4">
      <div class="dm-card" style="margin-bottom:0"><div class="dm-help">Pengguna Aktif</div><div style="font-size:32px;font-weight:800;color:var(--ct-accent)">${activeUsers}</div><div class="dm-help">Telkom University</div></div>
      <div class="dm-card" style="margin-bottom:0"><div class="dm-help">Aktivitas Tercatat</div><div style="font-size:32px;font-weight:800;color:#6EE7B7">${fmtInt(totalActs)}</div><div class="dm-help">Catatan terverifikasi</div></div>
      <div class="dm-card" style="margin-bottom:0"><div class="dm-help">Estimasi Emisi Dipangkas</div><div style="font-size:32px;font-weight:800;color:#38BDF8">${fmtNum(totalSaved, 1)} kg</div><div class="dm-help">CO2e terselamatkan</div></div>
      <div class="dm-card" style="margin-bottom:0"><div class="dm-help">Total EcoPoint Komunitas</div><div style="font-size:32px;font-weight:800;color:#FCD34D">${fmtInt(totalPoints)}</div><div class="dm-help">Dari tantangan & lencana</div></div>
    </div>
  `;
}
