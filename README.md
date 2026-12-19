<h1 align="center">CarbonTrace</h1>

<p align="center">
  <strong>Platform Pelacakan dan Pemangkasan Jejak Karbon Harian</strong><br>
  Ubah perjalanan, listrik, makanan, dan sampah harian menjadi angka kg CO2e yang bisa dilihat, dibandingkan, dan diturunkan.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white" alt="PHP 8.3">
  <img src="https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white" alt="MySQL 8">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
  <img src="https://img.shields.io/badge/SDG-13_Climate_Action-3F7E44" alt="SDG 13 Climate Action">
</p>

<p align="center">
  <a href="#tentang">Tentang</a> ·
  <a href="#alur-penggunaan">Alur</a> ·
  <a href="#fitur">Fitur</a> ·
  <a href="#cara-emisi-dihitung">Perhitungan</a> ·
  <a href="#menjalankan-di-komputer-sendiri">Instalasi</a> ·
  <a href="#tim">Tim</a>
</p>

![Halaman beranda CarbonTrace](docs/gambar/beranda.jpg)

## Tentang

Banyak orang ingin mengurangi jejak karbonnya, tetapi tidak tahu dari mana asalnya. Kalkulator sekali pakai hanya memberi satu angka, tidak menyimpan riwayat, dan tidak bisa dibandingkan antarbulan.

CarbonTrace membantu pengguna mencatat aktivitas sehari-hari, menghitung emisinya secara otomatis, menetapkan batas bulanan, lalu melihat apakah kebiasaannya membaik. Proyek ini mendukung **SDG 13 (Penanganan Perubahan Iklim)** dan dibuat untuk mata kuliah Pengembangan Perangkat Lunak, Telkom University.

## Alur Penggunaan

```mermaid
flowchart TD
    A([Pengunjung]) --> B[Beranda]
    B --> C[Kalkulator publik<br/>tanpa akun]
    B --> D[Daftar atau masuk]
    C --> D
    D --> E[Dashboard]
    E --> F[Atur rumah tangga]
    E --> G[Catat aktivitas]
    F --> G
    G --> H{{Emisi dihitung otomatis}}
    H --> I[Riwayat dan ringkasan]
    H --> J[Sisa kuota target]
    J --> K{Mendekati atau<br/>melewati batas?}
    K -- Ya --> L[Ubah kebiasaan]
    K -- Tidak --> G
    L --> G
    I --> M[Laporan PDF per periode]
    E --> N[Tantangan, lencana &<br/>papan peringkat]
    P[Pengingat & notifikasi] -. email & lonceng bila belum mencatat .-> G
```

1. **Coba dulu.** Pengunjung menghitung satu aktivitas lewat kalkulator publik tanpa membuat akun.
2. **Daftar dan atur.** Pengguna membuat akun, mengisi kuis awal sebagai garis dasar emisi, lalu mengatur jumlah penghuni rumah supaya emisi listrik dibagi dengan tepat.
3. **Catat.** Pilih kategori, isi jumlahnya, dan sistem menghitung emisinya. Aktivitas rutin bisa disimpan sebagai template.
4. **Pantau.** Dashboard menampilkan emisi hari ini, bulan ini, garis dasar kuis awal, grafik tren harian, dan sisa kuota target.
5. **Tetapkan target.** Batas bulanan diberi status Aman, Hampir, atau Terlampaui.
6. **Evaluasi & konsisten.** Susun serta unduh laporan PDF per periode, ikuti tantangan pengurangan emisi, raih lencana, dan pantau posisi di papan peringkat.

### Alur administrator

```mermaid
flowchart LR
    A([Administrator]) --> B[Kategori emisi]
    A --> C[Faktor emisi dan sumbernya]
    A --> D[Konversi satuan]
    A --> E[Bank soal & hasil kuis]
    A --> F[Lencana & tantangan]
    A --> H[Pengguna dan peran]
    B & C & D --> G{{Dasar perhitungan emisi}}
```

## Tampilan

| Dashboard | Target emisi |
|---|---|
| ![Dashboard](docs/gambar/dashboard.jpg) | ![Target emisi bulanan](docs/gambar/target.jpg) |
| **Riwayat aktivitas** | **Susun laporan** |
| ![Riwayat aktivitas](docs/gambar/riwayat.jpg) | ![Susun laporan dengan pratinjau](docs/gambar/laporan.jpg) |

## Fitur

Keterangan: 🟩 done · 🟨 masih setengah pekerjaan · ⬜ belum dikerjakan · 🟥 ada error/bug

| Kelompok | Fitur | Status |
|---|---|:---:|
| **Publik** | Beranda dan kalkulator jejak karbon tanpa akun | 🟩 |
| **Akun** | Daftar, masuk, keluar, dan lupa kata sandi | 🟩 |
| | Profil pengguna dan pengaturan rumah tangga | 🟩 |
| | Manajemen pengguna dan peran | 🟩 |
| **Pencatatan** | Catat aktivitas harian dan riwayatnya | 🟩 |
| | Template aktivitas rutin | 🟩 |
| | Bank pertanyaan kuis | 🟩 |
| | Pengisian kuis awal dan garis dasar emisi | 🟩 |
| **Data emisi** | Kategori, faktor emisi, dan konversi satuan | 🟩 |
| **Target dan laporan** | Target emisi bulanan | 🟩 |
| | Pengingat pencatatan harian lewat email dan lonceng notifikasi | 🟩 |
| | Laporan jejak karbon dengan pratinjau, grafik SVG, dan unduhan PDF | 🟩 |
| **Dashboard** | Ringkasan angka, garis dasar kuis awal, aktivitas terbaru, dan lonceng notifikasi | 🟩 |
| | Grafik tren emisi (7 hari, 30 hari, dan periode target) | 🟩 |
| | Rincian emisi per kategori (grafik donat) | 🟩 |
| **Gamifikasi** | Papan peringkat komunitas | 🟩 |
| | Lencana, tantangan berjangka, dan keikutsertaan tantangan | 🟩 |
| **Edukasi** | Artikel edukasi | 🟩 |
| | Rekomendasi aksi dan pengumuman | 🟩 |
| | Moderasi balasan artikel | ⬜ |
| | Statistik dampak komunitas | 🟩 |

## Cara Emisi Dihitung

```text
emisi (kg CO2e) = jumlah × faktor emisi
```

| Kategori | Perhitungan |
|---|---|
| Transportasi | jarak (km) × faktor |
| Listrik | pemakaian (kWh) × faktor ÷ jumlah penghuni rumah |
| Makanan | berat (kg) atau porsi yang dikonversi × faktor |
| Sampah | berat (kg) × faktor |

Contoh: 4 kWh × 0,681 kg CO2e/kWh = **2,72 kg CO2e**. Pembagian jumlah penghuni hanya berlaku bagi pengguna yang sudah mengisi pengaturan rumah tangga. Faktor emisi dikelola administrator beserta tautan sumbernya.

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Basis data | MySQL 8 |
| Frontend | Blade, Tailwind CSS 4, Vite 8, JavaScript tanpa kerangka kerja |
| Peran dan izin | spatie/laravel-permission |
| Ekspor PDF | barryvdh/laravel-dompdf (grafik SVG sisi server) |
| Pengujian | PHPUnit 12, Laravel Dusk |

## Menjalankan di Komputer Sendiri

**Kebutuhan:** PHP 8.3 atau lebih baru, Composer, Node.js 22, dan MySQL 8 atau SQLite. Di Windows, [Laragon](https://laragon.org) sudah menyediakan PHP dan MySQL. Pengaturan basis data ada di `.env`.

1. Unduh proyek dan pasang paketnya.

   ```bash
   git clone https://github.com/TUBES-PPL-KELOMPOK-B-C/CarbonTrace.git
   cd CarbonTrace
   composer install
   npm install
   ```

2. Siapkan konfigurasi.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Buat tabel beserta data contoh, lalu jalankan. `storage:link` cukup sekali, supaya foto profil yang diunggah bisa tampil.

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   php artisan serve
   ```

Buka `http://127.0.0.1:8000`. Data contoh menyediakan akun berikut, **hanya untuk pengembangan dan uji coba**:

| Peran | Nama | Email | Kata sandi |
|---|---|---|---|
| Pengguna | Pengguna CarbonTrace | `pengguna@carbontrace.id` | `Password123!` |
| Pengguna | Hadi Dwi Pranoto | `hadi.user@carbontrace.id` | `Password123!` |
| Pengguna | Rosi Rahmawati | `rosi.user@carbontrace.id` | `Password123!` |
| Pengguna | Renaya Marvela Adoe | `renaya.user@carbontrace.id` | `Password123!` |
| Pengguna | Tio Maria Anggita Sinaga | `tio.user@carbontrace.id` | `Password123!` |
| Administrator | Administrator CarbonTrace | `admin@carbontrace.id` | `Admin123!` |
| Administrator | Alvin Hibatullah | `alvin@carbontrace.id` | `Admin123!` |
| Administrator | Hadi Dwi Pranoto | `hadi@carbontrace.id` | `Admin123!` |
| Administrator | Man Rezki Setiawan | `man@carbontrace.id` | `Admin123!` |
| Administrator | Rosi Rahmawati | `rosi@carbontrace.id` | `Admin123!` |
| Administrator | Renaya Marvela Adoe | `renaya@carbontrace.id` | `Admin123!` |
| Administrator | Tio Maria Anggita Sinaga | `tio@carbontrace.id` | `Admin123!` |

Pengingat harian, pengingat otomatis 24 jam, dan perhitungan kemajuan tantangan dijalankan oleh penjadwal; PDF laporan berentang panjang (lebih dari 92 hari) disusun oleh antrean. Keduanya dijalankan di terminal terpisah:

```bash
php artisan schedule:work
php artisan queue:work
```

Tanpa `queue:work`, unduhan PDF untuk rentang pendek tetap jalan; hanya rentang panjang yang menunggu di antrean.

Selama `MAIL_MAILER=log`, isi email dicatat di `storage/logs/laravel.log` dan tidak benar-benar dikirim.

### Menjalankan pengujian

```bash
php artisan test
php artisan dusk
```

## Contoh API

Semua jawaban berbentuk JSON. Selain kalkulator, daftar, dan masuk, pengguna harus sudah masuk. Kedua rute `pratinjau` juga memerlukan token CSRF, karena dipakai dari halaman aplikasi.

| Metode | Alamat | Kegunaan |
|---|---|---|
| `POST` | `/api/kalkulator` | Menghitung emisi tanpa akun |
| `POST` | `/api/daftar`, `/api/masuk`, `/api/keluar` | Autentikasi |
| `GET` | `/api/saya` | Data pengguna yang sedang masuk |
| `GET` | `/api/dashboard/tren` | Data grafik tren emisi harian (`?rentang=7\|30\|target`) |
| `POST` | `/api/aktivitas/pratinjau` | Menghitung emisi sebelum dicatat |
| `GET` | `/api/target/berjalan` | Sisa kuota target berjalan |
| `POST` | `/api/laporan/pratinjau` | Angka laporan tanpa menyimpan |
| `POST` | `/api/laporan/{laporan}/pdf` | Memulai penyusunan PDF laporan (antrean untuk rentang panjang) |
| `GET` | `/api/laporan/{laporan}/pdf/{token}` | Memeriksa status kesiapan PDF laporan |
| `GET` | `/api/tantangan-saya/progres` | Kemajuan seluruh tantangan yang diikuti pengguna |
| `GET` | `/api/papan-peringkat` | Data peringkat |

```bash
curl -X POST http://127.0.0.1:8000/api/kalkulator \
  -H "Content-Type: application/json" \
  -d '{"emission_factor_id": 1, "amount": 4}'
```

## Susunan Proyek

```text
app/
├── Console/Commands    perintah terjadwal (pengingat, notifikasi otomatis, kemajuan tantangan)
├── Http/Controllers    pengendali tiap modul
├── Jobs                antrean penyusunan PDF laporan berentang panjang
├── Notifications       notifikasi email dan lonceng dalam aplikasi
├── Policies            hak akses per data
└── Services            perhitungan emisi, target, laporan/PDF, dashboard, kuis awal, dan gamifikasi
database/               migrasi dan data contoh
resources/views/        tampilan Blade per modul
routes/                 satu berkas rute per modul
tests/                  pengujian fitur, unit, dan browser (Dusk)
Folder MD/              spesifikasi tiap anggota
```

Sebagian besar berkas berakhiran tiga angka yang menandai pembuatnya, misalnya `Target022.php`. Akhiran `111` dipakai untuk fitur pendukung. Nama tabel tidak memakai akhiran.

## Tim

Keterangan status: 🟩 done · 🟨 masih setengah pekerjaan · ⬜ belum dikerjakan · 🟥 ada error/bug

### Ringkasan Progres Anggota

| Anggota | Modul / Peran | Status | Ringkasan Pengerjaan di `main` |
|---|---|:---:|---|
| **Alvin Hibatullah** | Ketua, PM, Scrum Master, Fullstack & UI/UX Lead | 🟩 | **Selesai penuh** — PBI-10, 11, 12; lanjutan PBI-04, 05, 06; seluruh fitur pendukung (KF-01, 04, 20–25, 27), desain Midnight Emerald + latar air WebGL 120fps, & Dusk |
| **Hadi Dwi Pranoto** | Modul Pencatatan Aktivitas *(pindah ke STAN)* | 🟩 | **Selesai** — kode awal PBI-04, 05, 06 oleh Hadi, dilanjutkan & diselesaikan penuh oleh Alvin |
| **Rosi Rahmawati** | Modul Akun & Administrasi | 🟩 | **Selesai penuh** — PBI-01, PBI-02, PBI-20, & penyempurnaan KF-04 (PR #3, #6, #34, #35, #38; 53 Feature Tests & 7 Dusk Tests lolos) |
| **Man Rezki Setiawan** | Modul Gamifikasi | 🟩 | **Selesai penuh** — PBI-13, PBI-14, PBI-15, tahapan medali & `<x-bingkai-avatar>`, plus tes Dusk (PR #11, #25, #28, #32) |
| **Tio Maria Anggita Sinaga** | Modul Edukasi & Komunitas | 🟨 | **3 dari 4 PBI selesai** — PBI-16 Artikel Edukasi, PBI-17 Rekomendasi Aksi, & PBI-18 Pengumuman selesai (PR #30, #42, #44; 32 Feature Tests lolos); sisa PBI-19 Balasan Artikel |
| **Renaya Marvela Adoe** | Modul Data Master Emisi | 🟩 | **Selesai penuh (3/3 PBI)** — PBI-07 Kategori Emisi, PBI-08 Faktor Emisi, & PBI-09 Konversi Satuan selesai (PR #43 & perbaikan akhir `SCRUM-8`; 15 Feature Tests lolos) |

### Alvin Hibatullah

Ketua, Project Manager, Scrum Master, Fullstack Developer, Quality Assurance, Front-End Lead (UI/UX). Penanggung jawab modul Target, Pengingat, dan Laporan, modul Pencatatan Aktivitas, serta seluruh fitur pendukung dan pengujian integrasi.

| Kode | Pekerjaan | Status | Catatan |
|---|---|:---:|---|
| PBI-10 | Manajemen Target Emisi Bulanan | 🟩 | Cincin progres real-time, aturan anti-tumpang tindih, & riwayat anti N+1 |
| PBI-11 | Pengingat Pencatatan Harian | 🟩 | Terhubung ke email dan lonceng notifikasi (penjadwal WIB otomatis) |
| PBI-12 | Laporan Jejak Karbon | 🟩 | Termasuk unduhan PDF grafik SVG sisi server; rentang > 92 hari lewat antrean |
| PBI-04 | Pencatatan Aktivitas Emisi Harian | 🟩 | Dilanjutkan dari Hadi Dwi Pranoto |
| PBI-05 | Template Aktivitas Rutin | 🟩 | Dilanjutkan dari Hadi Dwi Pranoto |
| PBI-06 | Manajemen Bank Pertanyaan Kuis | 🟩 | Dilanjutkan dari Hadi Dwi Pranoto |
| KF-01 | Registrasi, login, logout, dan lupa kata sandi | 🟩 | Termasuk pilihan masuk Pengguna/Administrator |
| KF-04 | Manajemen Pengguna dan Peran | 🟩 | Kode awal & penyempurnaan aksesibilitas/CSS oleh Rosi (PR #38); aturan 1 admin dengan serah terima |
| KF-20 | Perhitungan Emisi Otomatis | 🟩 | |
| KF-21 | Dashboard Jejak Karbon | 🟩 | Tema Midnight Emerald (`#0E3B2E`), latar air cair WebGL GPU 120fps, sidebar & bilah atas melayang bulat, logo baru, dan animasi pembuka (PR #36, PR #37) |
| KF-22 | Grafik Tren Emisi | 🟩 | Grafik SVG 7/30 hari & periode target, garis pembanding, API `/api/dashboard/tren` (PR #31) |
| KF-23 | Rincian Emisi per Kategori | 🟩 | Donat SVG per kategori, legenda tertaut ke Riwayat, persen sama dengan PDF, API `/api/dashboard/kategori` (PR #33) |
| KF-24 | Kalkulator Jejak Karbon Publik | 🟩 | |
| KF-25 | Kuis Awal dan Garis Dasar | 🟩 | Ditambah halaman Hasil Kuis Awal untuk admin |
| KF-27 | Statistik Dampak Komunitas | 🟩 | Halaman publik `/komunitas`, empat angka gabungan juga di beranda, cache 1 jam, API `/api/komunitas/statistik` (PR #33) |
| Pendukung | Lonceng Notifikasi & Tes Browser Laravel Dusk | 🟩 | Pengingat otomatis 24 jam, sapaan masuk, dan tes browser Dusk (alur utama, grafik tren, responsif 1440/768/375px) |

### Hadi Dwi Pranoto

Fullstack Developer.

> **Catatan:** Hadi pindah kampus ke STAN. PBI-04, PBI-05, dan PBI-06 dilanjutkan oleh Alvin Hibatullah.

| Kode | Pekerjaan | Status | Catatan |
|---|---|:---:|---|
| PBI-04, PBI-05, PBI-06 | Modul Pencatatan Aktivitas | 🟩 | Kode awal oleh Hadi, kini dipegang & diselesaikan oleh Alvin |

### Renaya Marvela Adoe

Fullstack Developer. Modul Data Master Emisi.

| Kode | Pekerjaan | Status | Catatan |
|---|---|:---:|---|
| PBI-07 | Manajemen Kategori Emisi | 🟩 | CRUD kategori emisi, proteksi admin, & fix `is_active`/`@endsection` (`SCRUM-8`) |
| PBI-08 | Manajemen Faktor Emisi | 🟩 | CRUD & arsip faktor emisi, proteksi FK, API `/api/faktor-emisi`, & feature test (`SCRUM-9`) |
| PBI-09 | Manajemen Acuan Konversi Satuan | 🟩 | CRUD porsi makanan & perangkat listrik, validasi kategori, & feature test (`SCRUM-10`) |

### Rosi Rahmawati

Fullstack Developer. Modul Akun dan Administrasi.

| Kode | Pekerjaan | Status | Catatan |
|---|---|:---:|---|
| PBI-01 | Manajemen Profil Pengguna | 🟩 | Edit identitas, unggah/hapus foto otomatis, modal ubah sandi, soft delete multi-sesi (`PastikanAkunAktif314`), integrasi `<x-bingkai-avatar>` (PR #3, PR #6, PR #35) |
| PBI-02 | Pengaturan Konsumsi Rumah Tangga | 🟩 | Slider penghuni 1–20, daya PLN `<x-isian>`, simulasi beban per kapita, 1 baris per pengguna via transaksi, modal integrasi di Profil (PR #6) |
| PBI-20 | Papan Peringkat Komunitas | 🟩 | Agregasi `leftJoinSub` (bebas Cartesian product), filter status `mundur`, 3 periode & 3 urutan AJAX, navigasi keyboard & paginasi, cache 5 menit sinkron `PointLog015`, `<x-bingkai-avatar>` SSR & AJAX selaras (PR #6, PR #34, PR #35, PR #38) |
| KF-04 | Penyempurnaan Manajemen Pengguna | 🟩 | Ekstraksi `manajemen-pengguna-314.css` ke Vite, aksesibilitas ARIA, `<x-isian>`, serta 53 Feature Tests & 7 Dusk Tests lolos (PR #38) |

### Man Rezki Setiawan

Fullstack Developer. Modul Gamifikasi.

| Kode | Pekerjaan | Status | Catatan |
|---|---|:---:|---|
| PBI-13 | Manajemen Lencana | 🟩 | Galeri lencana, kelola admin, tahapan logam & medali rakitan, komponen `<x-bingkai-avatar>`, jenis lencana tantangan & notifikasi otomatis (PR #11, PR #28, PR #32) |
| PBI-14 | Manajemen Tantangan | 🟩 | CRUD tantangan berjangka, 3 tab status, `closed_at`, `nullOnDelete`, daftar peserta, & tes browser Dusk (PR #25, PR #28, PR #32) |
| PBI-15 | Keikutsertaan Tantangan | 🟩 | Ikut serta, filter kategori, kemajuan terjadwal harian, garis dasar tersimpan, poin hadiah, & tes browser Dusk (PR #25, PR #28, PR #32) |

### Tio Maria Anggita Sinaga

Fullstack Developer. Modul Edukasi dan Komunitas.

| Kode | Pekerjaan | Status | Catatan |
|---|---|:---:|---|
| PBI-16 | Manajemen Artikel Edukasi | 🟩 | CRUD artikel edukasi, pencarian & filter kategori/status, tampilan Blade (`index` & `form`), & feature test (PR #30) |
| PBI-17 | Manajemen Rekomendasi Aksi | 🟩 | CRUD rekomendasi aksi, pemicu kategori & uji pemicu, API `/api/rekomendasi/saya`, & feature test (PR #42) |
| PBI-18 | Manajemen Pengumuman | 🟩 | CRUD pengumuman berjadwal, API `/api/pengumuman/aktif`, & perbaikan form/policy (`67f9522`, PR #44) |
| PBI-19 | Manajemen Balasan Artikel | ⬜ | Belum dikerjakan (`To Do`) |

## Berkontribusi

1. Buat branch dari `main` terbaru.
2. Sertakan kunci Jira di pesan commit, misalnya `SCRUM-19 Unduh PDF laporan`.
3. Pastikan `php artisan test` lolos.
4. Ajukan pull request ke `main` dan minta minimal satu anggota meninjaunya.

---

<p align="center">Proyek Pengembangan Perangkat Lunak, Telkom University, 2026</p>
