// Store interaktif terisolasi (sessionStorage) untuk ruang pratinjau CarbonTrace.
// Seluruh 20 PBI & 9 KF saling terhubung secara real-time tanpa menyentuh basis data utama.

const STORAGE_KEY = 'carbontrace_demo_state_v1';

export function todayIso(offsetDays = 0) {
  const d = new Date();
  d.setHours(12, 0, 0, 0);
  d.setDate(d.getDate() + offsetDays);
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

export function monthBounds() {
  const d = new Date();
  const y = d.getFullYear();
  const m = d.getMonth();
  const start = `${y}-${String(m + 1).padStart(2, '0')}-01`;
  const endDate = new Date(y, m + 1, 0).getDate();
  const end = `${y}-${String(m + 1).padStart(2, '0')}-${String(endDate).padStart(2, '0')}`;
  return { start, end };
}

export function prevMonthBounds() {
  const d = new Date();
  const prev = new Date(d.getFullYear(), d.getMonth() - 1, 1);
  const y = prev.getFullYear();
  const m = prev.getMonth();
  const start = `${y}-${String(m + 1).padStart(2, '0')}-01`;
  const endDate = new Date(y, m + 1, 0).getDate();
  const end = `${y}-${String(m + 1).padStart(2, '0')}-${String(endDate).padStart(2, '0')}`;
  return { start, end };
}

export function fmtNum(val, decimals = 2) {
  const n = Number(val) || 0;
  return n.toLocaleString('id-ID', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  });
}

export function fmtInt(val) {
  return Math.round(Number(val) || 0).toLocaleString('id-ID');
}

export function fmtDate(iso) {
  if (!iso) return '-';
  const parts = String(iso).slice(0, 10).split('-');
  if (parts.length !== 3) return iso;
  const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

export function slugify(text) {
  return String(text || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '') || 'artikel';
}

function buildInitialState() {
  const cur = monthBounds();
  const prev = prevMonthBounds();
  const nowMs = Date.now();

  return {
    nextId: 500,
    currentUserId: 1,
    activeFrameBadgeId: 1,
    dismissedAnnouncements: [],
    dismissedRecommendations: [],

    users: [
      { id: 1, name: 'Alvin Hibatullah', email: 'alvin@carbontrace.id', role: 'administrator', campus: 'Telkom University', studyProgram: 'S1 Rekayasa Perangkat Lunak', isActive: true, points: 320, streak: 12, reduction: 21.4, createdAt: todayIso(-60) },
      { id: 2, name: 'Hadi Dwi Pranoto', email: 'hadi@carbontrace.id', role: 'pengguna', campus: 'Telkom University', studyProgram: 'S1 Rekayasa Perangkat Lunak', isActive: true, points: 285, streak: 10, reduction: 18.4, createdAt: todayIso(-58) },
      { id: 3, name: 'Rosi Rahmawati', email: 'rosi@carbontrace.id', role: 'pengguna', campus: 'Telkom University', studyProgram: 'S1 Informatika', isActive: true, points: 260, streak: 9, reduction: 15.2, createdAt: todayIso(-55) },
      { id: 4, name: 'Man Rezki Setiawan', email: 'man@carbontrace.id', role: 'pengguna', campus: 'Telkom University', studyProgram: 'S1 Rekayasa Perangkat Lunak', isActive: true, points: 240, streak: 8, reduction: 12.6, createdAt: todayIso(-50) },
      { id: 5, name: 'Renaya Marvela Adoe', email: 'renaya@carbontrace.id', role: 'pengguna', campus: 'Telkom University', studyProgram: 'S1 Sistem Informasi', isActive: true, points: 195, streak: 6, reduction: 10.1, createdAt: todayIso(-45) },
      { id: 6, name: 'Tio Maria Anggita Sinaga', email: 'tio@carbontrace.id', role: 'pengguna', campus: 'Telkom University', studyProgram: 'S1 Sistem Informasi', isActive: true, points: 150, streak: 5, reduction: 7.8, createdAt: todayIso(-40) },
    ],

    household: {
      occupants: 3,
      powerVa: 1300,
    },

    categories: [
      { id: 1, name: 'Transportasi', code: 'transportasi', baseUnit: 'km', color: '#10B981', isActive: true },
      { id: 2, name: 'Listrik & Energi', code: 'listrik', baseUnit: 'kWh', color: '#38BDF8', isActive: true },
      { id: 3, name: 'Makanan', code: 'makanan', baseUnit: 'kg', color: '#F59E0B', isActive: true },
      { id: 4, name: 'Sampah & Limbah', code: 'sampah', baseUnit: 'kg', color: '#A855F7', isActive: true },
    ],

    emissionFactors: [
      { id: 1, categoryId: 1, name: 'Motor Bensin', factor: 0.12, unit: 'km', source: 'KLHK 2024', sourceUrl: 'https://signsmart.menlhk.go.id', isActive: true },
      { id: 2, categoryId: 1, name: 'Mobil Bensin', factor: 0.21, unit: 'km', source: 'IPCC 2023', sourceUrl: 'https://www.ipcc-nggip.iges.or.jp', isActive: true },
      { id: 3, categoryId: 1, name: 'Bus Umum / Trans Metro', factor: 0.08, unit: 'km', source: 'DEFRA 2024', sourceUrl: 'https://www.gov.uk/government/collections/government-conversion-factors', isActive: true },
      { id: 4, categoryId: 2, name: 'Listrik Jaringan PLN (Jawa-Bali)', factor: 0.79, unit: 'kWh', source: 'ESDM 2024', sourceUrl: 'https://gatrik.esdm.go.id', isActive: true },
      { id: 5, categoryId: 3, name: 'Daging Sapi', factor: 27.0, unit: 'kg', source: 'Poore & Nemecek', sourceUrl: 'https://ourworldindata.org/food-choice-vs-eating-local', isActive: true },
      { id: 6, categoryId: 3, name: 'Daging Ayam', factor: 6.9, unit: 'kg', source: 'Poore & Nemecek', sourceUrl: 'https://ourworldindata.org/food-choice-vs-eating-local', isActive: true },
      { id: 7, categoryId: 3, name: 'Menu Nabati & Sayuran', factor: 1.6, unit: 'kg', source: 'FAO 2023', sourceUrl: 'https://www.fao.org', isActive: true },
      { id: 8, categoryId: 4, name: 'Sampah Organik Rumah Tangga', factor: 0.45, unit: 'kg', source: 'KLHK 2024', sourceUrl: 'https://sipsn.menlhk.go.id', isActive: true },
      { id: 9, categoryId: 4, name: 'Sampah Plastik Campuran', factor: 2.5, unit: 'kg', source: 'EPA 2024', sourceUrl: 'https://www.epa.gov', isActive: true },
    ],

    portionUnits: [
      { id: 1, factorId: 5, name: '1 Porsi Rendang / Sapi', kgConversion: 0.18 },
      { id: 2, factorId: 6, name: '1 Potong Dada / Paha Ayam', kgConversion: 0.15 },
      { id: 3, factorId: 7, name: '1 Piring Nasi & Sayur', kgConversion: 0.35 },
    ],

    appliances: [
      { id: 1, factorId: 4, name: 'AC 1 PK', watt: 900 },
      { id: 2, factorId: 4, name: 'Laptop & Monitor Kerja', watt: 95 },
      { id: 3, factorId: 4, name: 'Kulkas 2 Pintu', watt: 150 },
      { id: 4, factorId: 4, name: 'Kipas Angin', watt: 45 },
    ],

    activities: [
      { id: 1, userId: 1, factorId: 1, amount: 14, emission: 1.68, date: todayIso(0), note: 'Perjalanan pulang pergi kampus Telkom University' },
      { id: 2, userId: 1, factorId: 4, amount: 9, emission: 2.37, date: todayIso(0), note: 'Pemakaian listrik AC & laptop (dibagi 3 penghuni)' },
      { id: 3, userId: 1, factorId: 6, amount: 0.30, emission: 2.07, date: todayIso(0), note: 'Makan siang ayam panggang 2 porsi' },
      { id: 4, userId: 1, factorId: 2, amount: 26, emission: 5.46, date: todayIso(-1), note: 'Mobil bersama tim ke lokasi wawancara' },
      { id: 5, userId: 1, factorId: 4, amount: 11, emission: 2.90, date: todayIso(-1), note: 'Listrik harian rumah tangga' },
      { id: 6, userId: 1, factorId: 5, amount: 0.20, emission: 5.40, date: todayIso(-2), note: 'Makan malam daging sapi' },
      { id: 7, userId: 1, factorId: 1, amount: 16, emission: 1.92, date: todayIso(-2), note: 'Komuter motor ke kampus' },
      { id: 8, userId: 1, factorId: 8, amount: 1.8, emission: 0.81, date: todayIso(-3), note: 'Sampah dapur organik harian' },
      { id: 9, userId: 1, factorId: 4, amount: 10, emission: 2.63, date: todayIso(-3), note: 'Pemakaian listrik rumah' },
      { id: 10, userId: 1, factorId: 2, amount: 38, emission: 7.98, date: todayIso(-4), note: 'Perjalanan antar kota Bandung' },
      { id: 11, userId: 1, factorId: 9, amount: 1.2, emission: 3.00, date: todayIso(-5), note: 'Kemasan belanja mingguan' },
      { id: 12, userId: 1, factorId: 1, amount: 20, emission: 2.40, date: todayIso(-6), note: 'Aktivitas harian kampus' },
      { id: 13, userId: 1, factorId: 4, amount: 12, emission: 3.16, date: todayIso(-9), note: 'Listrik rumah awal bulan' },
      { id: 14, userId: 1, factorId: 2, amount: 65, emission: 13.65, date: todayIso(-12), note: 'Perjalanan akhir pekan keluarga' },
    ],

    templates: [
      { id: 1, name: 'Komuter Kampus (Motor 14 km)', factorId: 1, amount: 14, note: 'Rute kos ke Telkom University PP' },
      { id: 2, name: 'Listrik Harian Kamar (9 kWh)', factorId: 4, amount: 9, note: 'AC malam + laptop kerja' },
      { id: 3, name: 'Makan Siang Nabati (0,35 kg)', factorId: 7, amount: 0.35, note: 'Nasi sayur kantin teknik' },
    ],

    quizQuestions: [
      {
        id: 1,
        question: 'Moda transportasi utama yang paling sering kamu gunakan ke kampus/kerja?',
        isActive: true,
        options: [
          { label: 'Jalan kaki atau sepeda', score: 0.2 },
          { label: 'Transportasi umum (bus / angkot)', score: 1.4 },
          { label: 'Sepeda motor pribadi', score: 2.8 },
          { label: 'Mobil pribadi', score: 5.6 },
        ],
      },
      {
        id: 2,
        question: 'Berapa lama rata-rata pemakaian AC atau kipas listrik per hari di kamar?',
        isActive: true,
        options: [
          { label: 'Tidak memakai AC (kipas saja)', score: 0.6 },
          { label: '1 – 4 jam per hari', score: 2.1 },
          { label: '5 – 8 jam per hari', score: 4.2 },
          { label: 'Lebih dari 8 jam per hari', score: 6.8 },
        ],
      },
      {
        id: 3,
        question: 'Seberapa sering kamu mengonsumsi daging merah dalam seminggu?',
        isActive: true,
        options: [
          { label: 'Jarang / pola makan nabati', score: 1.2 },
          { label: '1 – 2 kali seminggu', score: 2.9 },
          { label: '3 – 5 kali seminggu', score: 5.4 },
          { label: 'Hampir setiap hari', score: 7.8 },
        ],
      },
      {
        id: 4,
        question: 'Bagaimana kebiasaanmu terhadap kemasan plastik sekali pakai?',
        isActive: true,
        options: [
          { label: 'Selalu membawa tumbler & tas belanja sendiri', score: 0.3 },
          { label: 'Sesekali masih memakai kemasan sekali pakai', score: 1.1 },
          { label: 'Sering membeli minuman/makanan berkemasan plastik', score: 2.4 },
        ],
      },
    ],

    quizAnswers: {
      1: 2, // Motor pribadi (2.8)
      2: 2, // 5-8 jam (4.2)
      3: 1, // 1-2 kali (2.9)
      4: 1, // Sesekali (1.1) -> baseline = 11.00 kg/hari
    },

    quizSummaryUsers: [
      { name: 'Alvin Hibatullah', email: 'alvin@carbontrace.id', baseline: 11.0, answered: 4, date: todayIso(-14) },
      { name: 'Hadi Dwi Pranoto', email: 'hadi@carbontrace.id', baseline: 14.4, answered: 4, date: todayIso(-12) },
      { name: 'Rosi Rahmawati', email: 'rosi@carbontrace.id', baseline: 9.2, answered: 4, date: todayIso(-10) },
      { name: 'Renaya Marvela Adoe', email: 'renaya@carbontrace.id', baseline: 12.1, answered: 4, date: todayIso(-9) },
      { name: 'Tio Maria Anggita Sinaga', email: 'tio@carbontrace.id', baseline: 16.5, answered: 4, date: todayIso(-8) },
    ],

    targets: [
      { id: 1, periodStart: cur.start, periodEnd: cur.end, limitKg: 80.0, note: 'Target hemat emisi bulan berjalan' },
      { id: 2, periodStart: prev.start, periodEnd: prev.end, limitKg: 140.0, note: 'Target bulan lalu', historicalSpent: 112.4 },
    ],

    reminders: [
      { id: 1, time: '19:30', channel: 'Email & Lonceng', days: 'Setiap Hari', isActive: true, note: 'Pengingat rekap aktivitas harian sebelum istirahat' },
      { id: 2, time: '08:00', channel: 'Lonceng Aplikasi', days: 'Senin – Jumat', isActive: false, note: 'Pengingat cek target mingguan' },
    ],

    reports: [
      { id: 1, title: 'Laporan Jejak Karbon Bulanan — Alvin', periodStart: cur.start, periodEnd: todayIso(0), createdAt: todayIso(-1) },
    ],

    badges: [
      { id: 1, name: 'Pencatat Teladan', description: 'Mencatat aktivitas emisi secara konsisten minimal 5 hari.', criterion: 'activities >= 5', tier: 'Emas', frameStyle: 'emas', rewardPoints: 50, isActive: true, unlocked: true, earners: 5 },
      { id: 2, name: 'Pejuang Transportasi Hijau', description: 'Berpartisipasi aktif dalam tantangan pengurangan emisi transportasi.', criterion: 'challenges >= 1', tier: 'Perak', frameStyle: 'emerald', rewardPoints: 40, isActive: true, unlocked: true, earners: 4 },
      { id: 3, name: 'Penjaga Kuota Target', description: 'Berhasil menjaga emisi bulanan tetap di bawah ambang target.', criterion: 'target_safe', tier: 'Perunggu', frameStyle: 'emerald', rewardPoints: 30, isActive: true, unlocked: true, earners: 3 },
      { id: 4, name: 'Kontributor Komunitas', description: 'Berbagi diskusi & wawasan melalui balasan artikel edukasi.', criterion: 'replies >= 1', tier: 'Emas', frameStyle: 'emas', rewardPoints: 60, isActive: true, unlocked: false, earners: 2 },
    ],

    challenges: [
      { id: 1, title: 'Pekan Transportasi Hijau', description: 'Kurangi pemakaian kendaraan bermotor pribadi dan beralih ke bus umum atau jalan kaki selama 14 hari.', categoryId: 1, startDate: todayIso(-4), endDate: todayIso(10), reductionTarget: 15, rewardPoints: 120, joined: true, progress: 64, completed: false, participants: 5 },
      { id: 2, title: 'Hemat Listrik Malam Kampus', description: 'Matikan perangkat standby dan kurangi jam AC minimal 2 jam setiap malam.', categoryId: 2, startDate: todayIso(-2), endDate: todayIso(12), reductionTarget: 12, rewardPoints: 100, joined: false, progress: 0, completed: false, participants: 3 },
      { id: 3, title: 'Dapur Rendah Emisi', description: 'Ganti minimal 3 porsi daging merah per minggu dengan menu nabati segar.', categoryId: 3, startDate: todayIso(5), endDate: todayIso(20), reductionTarget: 18, rewardPoints: 150, joined: false, progress: 0, completed: false, participants: 2 },
      { id: 4, title: 'Zero Plastik Pekan Lalu', description: 'Bawa botol minum dan kotak makan sendiri selama satu pekan penuh.', categoryId: 4, startDate: todayIso(-24), endDate: todayIso(-6), reductionTarget: 10, rewardPoints: 80, joined: true, progress: 100, completed: true, participants: 6 },
    ],

    articleCategories: [
      { id: 1, name: 'Gaya Hidup Berkelanjutan', slug: 'gaya-hidup' },
      { id: 2, name: 'Energi & Listrik', slug: 'energi-listrik' },
      { id: 3, name: 'Transportasi Hijau', slug: 'transportasi-hijau' },
    ],

    articles: [
      {
        id: 1,
        categoryId: 3,
        title: 'Cara Memangkas Emisi Komuter Kampus Hingga 40% Tanpa Mengubah Jadwal',
        slug: 'cara-memangkas-emisi-komuter-kampus-40-persen',
        author: 'Alvin Hibatullah',
        summary: 'Perbandingan nyata emisi motor, mobil, dan bus umum pada rute harian mahasiswa beserta strategi carpooling sederhana.',
        content: 'Sektor transportasi menyumbang porsi terbesar dari jejak karbon harian mahasiswa dan pekerja perkotaan. Satu perjalanan pulang pergi sejauh 16 kilometer dengan mobil pribadi menghasilkan sekitar 3,36 kg CO2e setiap hari, atau lebih dari 70 kg CO2e dalam satu bulan aktif kuliah.\n\nDengan mengalihkan dua hingga tiga hari perjalanan per minggu ke transportasi umum atau berbagi tumpangan (carpooling) bersama rekan satu jurusan, total emisi bulanan dapat turun langsung hingga 40 persen tanpa mengorbankan waktu tiba di kelas.\n\nLangkah paling efektif adalah mencatat perjalanan selama satu pekan penuh di CarbonTrace agar pola jam sibuk dan kontribusi tiap moda terlihat jelas, lalu menetapkan target pengurangan bertahap sebesar 15 persen pada bulan berikutnya.',
        status: 'terbit',
        publishedAt: todayIso(-5),
        coverGradient: 'linear-gradient(135deg, #0E5A42, #10B981 60%, #A3E635)',
      },
      {
        id: 2,
        categoryId: 2,
        title: 'Mengapa Pembagian Penghuni Rumah Membuat Angka Listrik Lebih Adil',
        slug: 'pembagian-penghuni-rumah-emisi-listrik-adil',
        author: 'Rosi Rahmawati',
        summary: 'Memahami rumus perhitungan kWh jaringan PLN per kapita agar catatan emisi kos maupun rumah keluarga tetap akurat.',
        content: 'Banyak kalkulator jejak karbon membebankan seluruh pemakaian listrik satu meteran PLN kepada satu pengguna saja. Akibatnya, mahasiswa yang tinggal bersama tiga anggota keluarga atau teman kontrakan tampak memiliki jejak listrik jauh lebih besar dari kenyataannya.\n\nCarbonTrace mengatasi hal tersebut melalui fitur Pengaturan Rumah Tangga (PBI-02) yang terhubung langsung dengan mesin Perhitungan Emisi Otomatis (KF-20). Setiap catatan kWh atau perangkat listrik otomatis dibagi dengan jumlah penghuni rumah.\n\nSelain lebih adil, mematikan perangkat dalam kondisi standby dan menaikkan suhu AC dari 22°C ke 25°C dapat menghemat 12 hingga 18 persen konsumsi listrik bulanan di rumah tangga perkotaan.',
        status: 'terbit',
        publishedAt: todayIso(-3),
        coverGradient: 'linear-gradient(135deg, #0C4A6E, #0284C7 55%, #38BDF8)',
      },
      {
        id: 3,
        categoryId: 1,
        title: 'Mengenal Dampak Pilihan Makan Siang Terhadap Jejak Karbon Harian',
        slug: 'dampak-pilihan-makan-siang-jejak-karbon',
        author: 'Renaya Marvela Adoe',
        summary: 'Satu porsi daging sapi bisa setara puluhan kilometer berkendara; pelajari substitusi praktis yang tetap bergizi.',
        content: 'Tidak banyak yang menyadari bahwa produksi satu kilogram daging sapi menghasilkan sekitar 27 kg CO2e, jauh lebih tinggi dibandingkan daging ayam (6,9 kg CO2e) atau menu berbasis nabati (1,6 kg CO2e).\n\nMengganti menu daging merah dua kali seminggu dengan protein nabati seperti tempe, tahu, atau kacang-kacangan tidak hanya memangkas jejak karbon pangan secara signifikan, tetapi juga lebih ramah di kantong mahasiswa.\n\nGunakan acuan konversi porsi pada halaman Catat Aktivitas agar kamu tidak perlu menimbang makanan secara manual—cukup pilih jenis porsi dan sistem langsung menghitung kilogram CO2e-nya.',
        status: 'terbit',
        publishedAt: todayIso(-1),
        coverGradient: 'linear-gradient(135deg, #78350F, #D97706 58%, #FBBF24)',
      },
      {
        id: 4,
        categoryId: 1,
        title: 'Draf Panduan Pemilahan Sampah Organik di Asrama Mahasiswa',
        slug: 'draf-panduan-pemilahan-sampah-organik-asrama',
        author: 'Tio Maria Anggita Sinaga',
        summary: 'Artikel ini masih berstatus draf dan hanya terlihat pada panel administrator sampai diterbitkan.',
        content: 'Artikel ini sedang dalam tahap penyusunan redaksi. Pemilahan sampah organik dan anorganik sejak dari sumbernya mampu menekan emisi gas metana di tempat pemrosesan akhir secara drastis. Saat admin mengubah status artikel ini menjadi Terbit, artikel akan langsung tampil di halaman Edukasi publik.',
        status: 'draf',
        publishedAt: null,
        coverGradient: 'linear-gradient(135deg, #4C1D95, #7C3AED 60%, #C084FC)',
      },
    ],

    // PBI-19 / SCRUM-23: Balasan artikel berjenjang 3 tingkat + antrean moderasi
    articleComments: [
      {
        id: 101,
        articleId: 1,
        parentId: null,
        userId: 3,
        authorName: 'Rosi Rahmawati',
        content: 'Artikel ini membantu banget! Minggu ini aku mulai naik Trans Metro 3 hari sekali dan emisi transportasiku langsung turun 35%.',
        status: 'approved', // approved | pending | rejected
        isDeleted: false,
        createdAtMs: nowMs - 1000 * 60 * 180,
      },
      {
        id: 102,
        articleId: 1,
        parentId: 101,
        userId: 2,
        authorName: 'Hadi Dwi Pranoto',
        content: 'Setuju Rosi! Kalau ditambah fitur Template Rutin, catat perjalanan bus tiap pagi cuma butuh 1 klik saja.',
        status: 'approved',
        isDeleted: false,
        createdAtMs: nowMs - 1000 * 60 * 120,
      },
      {
        id: 103,
        articleId: 1,
        parentId: 102,
        userId: 4,
        authorName: 'Man Rezki Setiawan',
        content: 'Betul banget, sekalian ikut tantangan Pekan Transportasi Hijau biar dapat tambahan 120 EcoPoint!',
        status: 'approved',
        isDeleted: false,
        createdAtMs: nowMs - 1000 * 60 * 60,
      },
      {
        id: 104,
        articleId: 1,
        parentId: null,
        userId: 5,
        authorName: 'Renaya Marvela Adoe',
        content: 'Apakah faktor emisi motor listrik juga sudah tersedia di menu Data Master supaya bisa dibandingkan langsung?',
        status: 'pending',
        isDeleted: false,
        createdAtMs: nowMs - 1000 * 60 * 20,
      },
      {
        id: 105,
        articleId: 2,
        parentId: null,
        userId: 6,
        authorName: 'Tio Maria Anggita Sinaga',
        content: 'Penjelasan pembagian jumlah penghuni ini bikin angka listrik di rumah jadi masuk akal, terima kasih!',
        status: 'pending',
        isDeleted: false,
        createdAtMs: nowMs - 1000 * 60 * 10,
      },
    ],

    recommendations: [
      { id: 1, categoryId: 1, title: 'Beralih ke Bus Umum 2 Hari Seminggu', content: 'Mengganti 2 hari perjalanan mobil atau motor dengan bus umum dapat memangkas emisi transportasi mingguan secara nyata.', threshold: 15.0, estimatedSaving: 14.5 },
      { id: 2, categoryId: 2, title: 'Naikkan Suhu AC ke 25°C & Cabut Charger Standby', content: 'Setiap kenaikan 1°C pada AC menghemat sekitar 6% konsumsi listrik tanpa mengurangi kenyamanan ruang belajar.', threshold: 8.0, estimatedSaving: 9.2 },
      { id: 3, categoryId: 3, title: 'Terapkan Hari Nabati Setiap Senin & Kamis', content: 'Mengganti porsi daging sapi dengan protein nabati memangkas lebih dari 80% emisi karbon dari menu makan siangmu.', threshold: 5.0, estimatedSaving: 11.4 },
      { id: 4, categoryId: 4, title: 'Bawa Tumbler & Pilah Sampah Organik', content: 'Menghindari 5 botol plastik sekali pakai per minggu dan mengompos sampah dapur menjaga jejak limbah tetap minimal.', threshold: 2.5, estimatedSaving: 4.8 },
    ],

    announcements: [
      { id: 1, title: 'Pekan Transportasi Hijau Telkom University Dibuka!', content: 'Ikuti tantangan pengurangan emisi transportasi bulan ini dan raih hingga 120 EcoPoint beserta lencana eksklusif.', startDate: todayIso(-4), endDate: todayIso(12), updatedAt: 1 },
      { id: 2, title: 'Pembaruan Faktor Emisi Grid PLN Semester Genap', content: 'Data acuan faktor emisi listrik akan diperbarui mengikuti rilis resmi Kementerian ESDM awal bulan depan.', startDate: todayIso(6), endDate: todayIso(20), updatedAt: 1 },
      { id: 3, title: 'Rekap Tantangan Bulan Lalu Selesai', content: 'Terima kasih kepada seluruh civitas akademika yang berpartisipasi pada program Zero Plastik bulan lalu.', startDate: todayIso(-28), endDate: todayIso(-8), updatedAt: 1 },
    ],

    notifications: [
      { id: 1, jenis: 'pengisian', title: 'Aktivitas Tercatat', message: 'Perjalanan motor 14 km (+1,68 kg CO2e) berhasil dicatat.', targetPage: 'aktivitas', timeLabel: 'Baru saja', read: false },
      { id: 2, jenis: 'admin', title: '2 Balasan Menunggu Moderasi', message: 'Ada balasan artikel baru di halaman Edukasi yang perlu ditinjau.', targetPage: 'admin-balasan', timeLabel: '10 menit lalu', read: false },
      { id: 3, jenis: 'pengingat', title: 'Pengingat Pencatatan Harian', message: 'Jangan lupa catat aktivitas emisimu hari ini pukul 19:30 WIB.', targetPage: 'aktivitas-buat', timeLabel: '1 jam lalu', read: true },
    ],
  };
}

export class DemoStore {
  constructor() {
    this.state = this.load();
  }

  load() {
    try {
      const raw = sessionStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && parsed.users && parsed.categories) return parsed;
      }
    } catch {
      // Abaikan jika sessionStorage tidak tersedia
    }
    return buildInitialState();
  }

  save() {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify(this.state));
    } catch {
      // Abaikan
    }
  }

  reset() {
    this.state = buildInitialState();
    this.save();
  }

  allocId() {
    this.state.nextId += 1;
    return this.state.nextId;
  }

  currentUser() {
    return this.state.users.find((u) => u.id === this.state.currentUserId) || this.state.users[0];
  }

  getCategory(id) {
    return this.state.categories.find((c) => c.id === Number(id));
  }

  getFactor(id) {
    return this.state.emissionFactors.find((f) => f.id === Number(id));
  }

  // KF-20: Mesin Perhitungan Emisi Otomatis
  calculateEmission({ factorId, amount, mode = 'langsung', portionId = null, applianceId = null, hours = 0, useHousehold = true }) {
    const factor = this.getFactor(factorId);
    if (!factor || !factor.isActive) {
      return { error: 'Faktor emisi tidak aktif atau tidak ditemukan.' };
    }
    const cat = this.getCategory(factor.categoryId);
    const num = Number(amount);
    const occ = Math.max(1, Number(this.state.household.occupants) || 1);

    if (mode === 'porsi' && portionId) {
      const portion = this.state.portionUnits.find((p) => p.id === Number(portionId));
      if (!portion) return { error: 'Acuan porsi tidak ditemukan.' };
      if (!num || num <= 0) return { error: 'Jumlah porsi harus lebih dari 0.' };
      const kg = num * portion.kgConversion;
      const emission = Math.round(kg * factor.factor * 100) / 100;
      return {
        amount: Math.round(kg * 1000) / 1000,
        emission,
        unit: factor.unit,
        step: `${fmtNum(num, 1)} × ${portion.name} (${fmtNum(portion.kgConversion, 2)} kg) × ${fmtNum(factor.factor, 2)} = ${fmtNum(emission, 2)} kg CO2e`,
      };
    }

    if (mode === 'perangkat' && applianceId) {
      const app = this.state.appliances.find((a) => a.id === Number(applianceId));
      const h = Number(hours);
      if (!app) return { error: 'Perangkat listrik tidak ditemukan.' };
      if (!h || h <= 0) return { error: 'Durasi pemakaian (jam) harus lebih dari 0.' };
      const kwh = (app.watt * h) / 1000;
      const divisor = useHousehold ? occ : 1;
      const emission = Math.round(((kwh * factor.factor) / divisor) * 100) / 100;
      return {
        amount: Math.round(kwh * 100) / 100,
        emission,
        unit: factor.unit,
        step: `(${app.watt} W × ${fmtNum(h, 1)} jam ÷ 1000 = ${fmtNum(kwh, 2)} kWh) × ${fmtNum(factor.factor, 2)}${useHousehold ? ` ÷ ${occ} penghuni` : ''} = ${fmtNum(emission, 2)} kg CO2e`,
      };
    }

    if (!num || num <= 0) return { error: 'Jumlah harus lebih besar dari 0.' };
    const isElectric = cat && cat.code === 'listrik';
    const divisor = isElectric && useHousehold ? occ : 1;
    const emission = Math.round(((num * factor.factor) / divisor) * 100) / 100;
    const step = isElectric && useHousehold
      ? `${fmtNum(num, 2)} ${factor.unit} × ${fmtNum(factor.factor, 2)} ÷ ${occ} penghuni = ${fmtNum(emission, 2)} kg CO2e`
      : `${fmtNum(num, 2)} ${factor.unit} × ${fmtNum(factor.factor, 2)} = ${fmtNum(emission, 2)} kg CO2e`;

    return { amount: num, emission, unit: factor.unit, step };
  }

  pushNotification(jenis, title, message, targetPage = 'dashboard') {
    this.state.notifications.unshift({
      id: this.allocId(),
      jenis,
      title,
      message,
      targetPage,
      timeLabel: 'Baru saja',
      read: false,
    });
    if (this.state.notifications.length > 15) {
      this.state.notifications = this.state.notifications.slice(0, 15);
    }
  }

  addPoints(delta) {
    const user = this.currentUser();
    user.points = Math.max(0, (Number(user.points) || 0) + Number(delta));
  }

  // KF-25: Garis dasar kuis awal
  quizBaseline() {
    let total = 0;
    let answered = 0;
    const activeQs = this.state.quizQuestions.filter((q) => q.isActive);
    activeQs.forEach((q) => {
      const idx = this.state.quizAnswers[q.id];
      if (idx !== undefined && q.options[idx]) {
        total += Number(q.options[idx].score) || 0;
        answered += 1;
      }
    });
    return { total: Math.round(total * 100) / 100, answered, count: activeQs.length };
  }

  // PBI-10: Target berjalan & kalkulasi kuota
  activeTarget() {
    const today = todayIso(0);
    return this.state.targets.find((t) => t.periodStart <= today && t.periodEnd >= today) || null;
  }

  sumEmissionInRange(start, end, categoryId = null) {
    return Math.round(
      this.state.activities
        .filter((a) => a.date >= start && a.date <= end)
        .filter((a) => {
          if (!categoryId) return true;
          const f = this.getFactor(a.factorId);
          return f && f.categoryId === Number(categoryId);
        })
        .reduce((acc, a) => acc + (Number(a.emission) || 0), 0) * 100
    ) / 100;
  }

  todayEmission() {
    const t = todayIso(0);
    return this.sumEmissionInRange(t, t);
  }

  monthEmission() {
    const b = monthBounds();
    return this.sumEmissionInRange(b.start, b.end);
  }

  // KF-22: Data tren harian dengan pengisian 0 untuk tanggal kosong
  trendSeries(range = '7') {
    let days = 7;
    let endIso = todayIso(0);
    if (range === '30') {
      days = 30;
    } else if (range === 'target') {
      const tgt = this.activeTarget();
      if (tgt) {
        const d1 = new Date(`${tgt.periodStart}T12:00:00`);
        const d2 = new Date(`${todayIso(0)}T12:00:00`);
        days = Math.max(7, Math.min(31, Math.round((d2 - d1) / 86400000) + 1));
      }
    }

    const points = [];
    for (let i = days - 1; i >= 0; i -= 1) {
      const iso = todayIso(-i);
      const val = this.sumEmissionInRange(iso, iso);
      points.push({ date: iso, label: iso.slice(8, 10) + '/' + iso.slice(5, 7), emission: val });
    }
    const prevStart = todayIso(-(days * 2 - 1));
    const prevEnd = todayIso(-days);
    const prevTotal = this.sumEmissionInRange(prevStart, prevEnd);
    const avgComparison = prevTotal > 0 ? Math.round((prevTotal / days) * 100) / 100 : 3.2;

    return { points, avgComparison, endIso };
  }

  // KF-23: Rincian kategori dengan persentase tepat 100% & warna dinamis dari tabel categories
  categoryBreakdown(start = null, end = null) {
    const b = start && end ? { start, end } : monthBounds();
    const rows = this.state.categories.map((c) => ({
      categoryId: c.id,
      name: c.name,
      color: c.color,
      emission: this.sumEmissionInRange(b.start, b.end, c.id),
      percent: 0,
    }));
    const total = Math.round(rows.reduce((s, r) => s + r.emission, 0) * 100) / 100;
    if (total > 0) {
      let sumPct = 0;
      let maxIdx = 0;
      rows.forEach((r, idx) => {
        r.percent = Math.round(((r.emission / total) * 100) * 10) / 10;
        sumPct += r.percent;
        if (r.emission > rows[maxIdx].emission) maxIdx = idx;
      });
      const diff = Math.round((100 - sumPct) * 10) / 10;
      if (diff !== 0) {
        rows[maxIdx].percent = Math.round((rows[maxIdx].percent + diff) * 10) / 10;
      }
    }
    return { total, rows };
  }

  // PBI-17: Rekomendasi aksi aktif (maks 3, urut penghematan terbesar, lewat ambang)
  triggeredRecommendations() {
    const tgt = this.activeTarget();
    const b = tgt ? { start: tgt.periodStart, end: tgt.periodEnd } : monthBounds();
    return this.state.recommendations
      .filter((r) => !this.state.dismissedRecommendations.includes(r.id))
      .map((r) => {
        const cat = this.getCategory(r.categoryId);
        if (!cat || !cat.isActive) return null;
        const spent = this.sumEmissionInRange(b.start, b.end, r.categoryId);
        if (spent < r.threshold) return null;
        return {
          ...r,
          categoryName: cat.name,
          categoryColor: cat.color,
          spent,
          triggerText: `Emisi ${cat.name} ${fmtNum(spent)} kg, melewati ambang ${fmtNum(r.threshold)} kg`,
        };
      })
      .filter(Boolean)
      .sort((a, b) => b.estimatedSaving - a.estimatedSaving)
      .slice(0, 3);
  }

  // PBI-18: Pengumuman paling baru yang sedang berlaku (scopeActive)
  activeAnnouncement() {
    const today = todayIso(0);
    const active = this.state.announcements
      .filter((a) => a.startDate <= today && a.endDate >= today)
      .sort((a, b) => b.id - a.id);
    if (!active.length) return null;
    const latest = active[0];
    const key = `${latest.id}-${latest.updatedAt}`;
    if (this.state.dismissedAnnouncements.includes(key)) return null;
    return { ...latest, versionKey: key };
  }

  pendingRepliesCount() {
    return this.state.articleComments.filter((c) => c.status === 'pending' && !c.isDeleted).length;
  }

  // PBI-19: Hitung kedalaman balasan (1, 2, atau 3)
  replyDepth(commentId) {
    let depth = 1;
    let cur = this.state.articleComments.find((c) => c.id === Number(commentId));
    while (cur && cur.parentId) {
      depth += 1;
      cur = this.state.articleComments.find((c) => c.id === cur.parentId);
      if (depth > 5) break;
    }
    return depth;
  }

  // PBI-20: Daftar Papan Peringkat dinamis
  leaderboard(period = 'bulan', sortBy = 'poin') {
    const factor = period === 'minggu' ? 0.35 : period === 'bulan' ? 0.78 : 1;
    const list = this.state.users
      .filter((u) => u.isActive)
      .map((u) => ({
        userId: u.id,
        name: u.name,
        points: Math.round((Number(u.points) || 0) * factor),
        streak: Number(u.streak) || 0,
        reduction: Number(u.reduction) || 0,
      }));

    list.sort((a, b) => {
      if (sortBy === 'streak') return b.streak - a.streak || b.points - a.points;
      if (sortBy === 'penurunan') return b.reduction - a.reduction || b.points - a.points;
      return b.points - a.points || b.streak - a.streak;
    });

    return list.map((row, idx) => ({ ...row, rank: idx + 1 }));
  }

  // Re-evaluasi progres tantangan & lencana setelah aktivitas baru
  syncGamificationAfterActivity(categoryId) {
    this.state.challenges.forEach((ch) => {
      const today = todayIso(0);
      if (ch.joined && !ch.completed && ch.startDate <= today && ch.endDate >= today && ch.categoryId === Number(categoryId)) {
        ch.progress = Math.min(100, ch.progress + 12);
        if (ch.progress >= 100) {
          ch.completed = true;
          this.addPoints(ch.rewardPoints);
          this.pushNotification('pengisian', 'Tantangan Selesai!', `Kamu menyelesaikan "${ch.title}" dan meraih +${ch.rewardPoints} EcoPoint.`, 'tantangan-saya');
        }
      }
    });
    const b1 = this.state.badges.find((b) => b.id === 1);
    if (b1 && !b1.unlocked && this.state.activities.length >= 5) {
      b1.unlocked = true;
      this.addPoints(b1.rewardPoints);
    }
  }
}
