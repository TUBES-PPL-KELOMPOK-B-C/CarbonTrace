# README Pengembangan — Man Rezki Setiawan

**Proyek** CarbonTrace — Platform Pelacakan dan Pemangkasan Jejak Karbon Harian  
**NIM** 102022430015  
**Peran** Developer  
**Modul** Gamifikasi  
**Akhiran berkas** `015` (tiga digit terakhir NIM)  
**Jumlah PBI** 3

---

## 1. Ruang Lingkup

Membangun mekanisme yang membuat pengguna bertahan memakai produk: lencana, tantangan
berjangka, pencatatan keikutsertaan, dan pemberian poin. Modul ini yang menulis angka poin
yang kemudian dibaca papan peringkat pada modul Akun.

### Yang dikerjakan

| PBI | KF | Nama Fitur | Kerumitan |
|---|---|---|---|
| PBI-13 | KF-14 | Manajemen Lencana | Menengah |
| PBI-14 | KF-15 | Manajemen Tantangan | Menengah |
| PBI-15 | KF-16 | Keikutsertaan Tantangan | Tinggi |

### Fitur pendukung (tidak dihitung sebagai PBI)

**Tidak ada fitur pendukung non-PBI**

Papan peringkat (KF-26) memakai data modul ini, namun dikerjakan pada modul Akun dan
Administrasi oleh Rosi.

---

## 2. Lingkungan dan Konvensi Penamaan

**Tumpukan teknologi:** Laravel 12, PHP 8.3, MySQL 8, Blade + Tailwind, ApexCharts, spatie/laravel-permission, barryvdh/laravel-dompdf.

Setiap berkas yang kamu buat diberi akhiran **`015`** sebelum ekstensinya, supaya terlihat siapa yang menulisnya. Nama kelas di dalam berkas harus sama persis dengan nama berkasnya.

```
app/Http/Controllers/ManajemenLencana015.php
   -> class ManajemenLencana015 extends Controller
```

> **Catatan penting.** Laravel menebak nama tabel dari nama model. Karena nama model ikut berakhiran NIM, setiap model **wajib** menyebut tabelnya sendiri, kalau tidak Eloquent akan mencari tabel yang tidak ada:
>
> ```php
> protected $table = 'nama_tabel_sebenarnya';
> ```
>
> Nama **tabel** tidak pernah diberi akhiran NIM. Tabel dipakai bersama seluruh anggota dan harus persis sama dengan ERD.

Agar tidak bentrok saat menggabungkan pekerjaan, letakkan rute milikmu di berkas terpisah `routes/modul-gamifikasi-015.php`, lalu daftarkan sekali saja di `routes/web.php`.

---

## 3. Rincian per PBI

### 3.1  PBI-13 — Manajemen Lencana

`KF-14` · Kerumitan **Menengah** · Endpoint `/admin/lencana`

**Kenapa tingkat kerumitannya segitu**

CRUD lugas ditambah mesin pemeriksa syarat yang berjalan setiap kali poin atau emisi
pengguna berubah.

**Tabel yang dimiliki PBI ini**

- `badges` — id, name, description, icon, shape, metal, frame_style, type, required_value, tiers (JSON), is_active, starts_at, ends_at
- `badge_user` — user_id, badge_id, earned_at, frame_active
- `badge_milestones` — user_id, badge_id, tahap, points, reached_at, celebrated_at

**Tabel yang hanya dibaca (milik anggota lain, jangan diubah strukturnya)**

- `users`, `point_logs`, `activities`

**Rincian CRUD**

| Operasi | Yang dilakukan |
|---|---|
| **Create** | Menambah lencana beserta jenis syarat dan nilai ambang perolehannya. |
| **Read** | Bagi admin, tabel lencana dalam dua tab (Tayang, Draf) beserta musim dan jumlah pengguna yang meraih dan sedang menuju; bagi pengguna, galeri miliknya sendiri beserta status terkunci atau terbuka. |
| **Update** | Mengubah nama, gambar, jenis syarat, nilai ambang, atau musim. Lencana yang musimnya selesai hanya bisa diperpanjang. |
| **Delete** | Menghapus lencana yang belum dicapai siapa pun, dengan dua langkah konfirmasi. Lencana yang sudah diraih atau tahapnya sudah dicapai hanya bisa dijadikan draf. |

**Aturan validasi**

- name wajib, maksimal 80 karakter, unik
- type wajib, salah satu dari: poin, runtutan, aktivitas, emisi, tantangan
- required_value wajib, desimal lebih besar dari 0, maksimal 1.000.000
- icon wajib, maksimal 40 karakter
- starts_at dan ends_at opsional: keduanya diisi atau keduanya kosong (permanen), ends_at tidak boleh sebelum starts_at

> **Status jenis syarat.** Spesifikasi awal menyebut `streak` dan `penurunan_emisi`. `streak`
> diterapkan dengan nama `runtutan` (hari berturut-turut mencatat). `penurunan_emisi` belum
> diterapkan: definisinya (dibanding periode apa, dan berapa lama) masih menunggu jawaban PM.
> Sebagai gantinya ada `aktivitas` (jumlah catatan) dan `emisi` (total kg CO2e tercatat).

**Logika bisnis yang harus diperhatikan**

- Pemeriksaan syarat diletakkan di satu kelas Service, dipanggil lewat event setelah aktivitas dicatat atau poin bertambah.
- Satu lencana hanya boleh diraih sekali per pengguna. Tegakkan dengan kunci unik gabungan pada badge_user.
- Mengubah nilai ambang tidak mencabut lencana yang sudah diraih.

**Penerapan**

- Seluruh pemeriksaan ada di `PemeriksaSyaratLencana015::periksa()`. Lencana ditulis dengan
  `insertOrIgnore`, jadi dua pemeriksaan yang berjalan bersamaan tidak menghasilkan baris ganda.
- Pemicunya ada empat:
  1. aktivitas disimpan (listener `eloquent.saved` di `GamifikasiServiceProvider015`, tanpa menyentuh kode modul Pencatatan);
  2. poin hadiah tantangan dibayar (PBI-15);
  3. sapuan harian `lencana:periksa` pukul 01.00 WIB, untuk syarat yang berubah dari modul lain seperti runtutan;
  4. galeri dibuka.
- Lencana yang baru terbuka dikabarkan sekali lewat lonceng notifikasi (`LencanaTerbuka015`) dan
  dirayakan sekali di galeri; setelah itu notifikasinya ditandai terbaca.

#### Skema Migrasi

```php
Schema::create('badges', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->text('description')->nullable();
    $table->string('icon');
    $table->string('type');
    $table->decimal('required_value', 12, 4);
    $table->boolean('is_active')->default(true);
    $table->date('starts_at')->nullable();   // 2026_12_05_000002: musim berlaku
    $table->date('ends_at')->nullable();
    $table->timestamps();

    $table->index(['is_active', 'type']);
});
Schema::create('badge_user', function (Blueprint $table) {
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
    $table->timestamp('earned_at')->nullable();
    $table->timestamps();

    $table->unique(['user_id', 'badge_id']);   // satu lencana sekali per pengguna
});
```

#### Rute dan Endpoint

| Metode | URI | Nama Rute | Aksi | Akses |
|---|---|---|---|---|
| `GET` | `/lencana` | `lencana.galeri` | Galeri lencana pengguna | auth |
| `GET` | `/admin/lencana` | `lencana.index` | Tabel admin, tab Tayang (`?tab=draf` untuk tab Draf) | auth + admin |
| `GET` | `/admin/lencana/{lencana}/pengguna` | `lencana.pengguna` | Daftar yang meraih dan yang sedang menuju | auth + admin |
| `PATCH` | `/admin/lencana/{lencana}/musim` | `lencana.perpanjang` | Perpanjang musim lencana yang selesai | auth + admin |
| `POST` | `/lencana/{lencana}/bingkai` | `lencana.bingkai.pakai` | Pakai bingkai dari lencana yang diraih | auth |
| `DELETE` | `/lencana/bingkai` | `lencana.bingkai.lepas` | Lepas bingkai | auth |
| `POST` | `/admin/lencana` | `lencana.store` | Tambah lencana | auth + admin |
| `PUT` | `/admin/lencana/{lencana}` | `lencana.update` | Ubah syarat | auth + admin |
| `PATCH` | `/admin/lencana/{lencana}/status` | `lencana.status` | Aktif / nonaktif | auth + admin |
| `DELETE` | `/admin/lencana/{lencana}` | `lencana.destroy` | Hapus (hanya yang belum diraih) | auth + admin |

#### Tampilan dan Pengalaman Pengguna

**Layar yang dibuat**

- `/admin/lencana` — tabel lencana bagi admin, dengan tab Tayang dan Draf
- `/admin/lencana/{lencana}/pengguna` — siapa yang sudah meraih dan siapa yang sedang menuju
- `/lencana` — galeri lencana bagi pengguna

**Kolom tabel admin**

| Kolom | Isi |
|---|---|
| Lencana | medali kecil, nama, keterangan, pelat "Bingkai <template>" |
| Syarat dan tahap | syarat penuh, lalu deretan cip tahap: warna logam + angka |
| Musim | pelat status dan rentang tanggal |
| Pengguna | "N meraih" dan "M menuju", menaut ke halaman pengguna |
| Status | saklar Tayang/Draf (`role="switch"`) |
| Aksi | Ubah dan Hapus; lencana yang musimnya selesai mendapat "Perpanjang musim" sebagai ganti Ubah |

**Komponen antarmuka**

- Lencana tanpa tahap ditampilkan abu-abu dengan gembok dan teks syaratnya
- Lencana yang sudah melewati tahap memakai logam tahap tertingginya: "Perak, tahap 2 dari 3"
- Lencana terbuka ditampilkan berwarna dengan tanggal perolehan
- Batang kemajuan kecil di bawah lencana terkunci: "840 dari 1000 poin"
- Perayaan singkat saat lencana baru diraih: konfeti sederhana dan modal

**Keadaan layar yang wajib dirancang**

| Keadaan | Perilaku dan teks yang dilihat pengguna |
|---|---|
| **Kosong** | Galeri pengguna baru menampilkan seluruh lencana dalam keadaan terkunci beserta syaratnya, bukan halaman kosong. |
| **Memuat** | Galeri: kartu kerangka. Admin: baris kerangka tabel. |
| **Galat** | Menghapus lencana yang sudah diraih: "Lencana ini sudah diraih 24 pengguna. Jadikan draf saja." |
| **Berhasil** | Modal perayaan muncul sekali, dapat ditutup, dan tidak muncul lagi untuk lencana yang sama. |

**Perilaku responsif**

- Galeri: 1440px enam kolom, 768px empat kolom, 375px tiga kolom
- Tabel admin: 1280px menyembunyikan keterangan lencana; 1180px ke bawah tiap baris menjadi satu
  kartu (lencana di atas, empat kolom dalam kisi 2 x 2 berlabel, tombol di bawah); 480px ke bawah
  kisinya satu kolom

**Aksesibilitas**

- Konfeti dimatikan jika pengguna memilih kurangi gerak
- Status terkunci atau terbuka disebut dalam teks, tidak hanya lewat warna abu-abu

**Komponen dan kelas CSS yang dipakai**

`.ct-lencana`, `.ct-lencana--terkunci`, `.ct-lencana--tahap-baru`, `.ct-jalur` (jalur tahap),
`.ct-tahap-ringkas`, `.ct-pratinjau-tahap`, `.ct-tabel-lencana`, `.ct-saklar`, `.ct-sel-pengguna`,
`.ct-tahap` (baris tahap formulir), `.ct-segmen` (Permanen/Bermusim, Tayang/Draf), `.ct-deret-tahap`,
`<x-tab>`, `<x-tabel>`, `<x-modal>`, `<x-kerangka jenis="kartu">`, `<x-kerangka jenis="tabel">`

#### Tahapan Lencana

Admin memecah syarat lencana menjadi 1 sampai 5 tahap, masing-masing dengan angka dan warna logam
sendiri (misalnya 300 perunggu, 500 perak, 1000 emas). Pengguna mendapat apresiasi sebelum target
penuhnya tercapai, dan medalinya berganti warna setiap naik tahap.

- **Disimpan** di `badges.tiers` (JSON `[{"ambang": 300, "logam": "perunggu"}, ...]`). Angka
  wajib naik; tahap terakhir menjadi `required_value`, logamnya disalin ke `metal`.
  Dibaca lewat `Badge015::tahapan()`, `ambangTahap()`, dan `logamTahap($n)`.
- **Bagi otomatis** (tombol di formulir) dan lencana tanpa `tiers` (jalur lama yang hanya
  mengirim `required_value`) memakai `Badge015::tahapOtomatis()`: `ceil(syarat × n / jumlah)`
  untuk n = 1..jumlah-1, lalu syarat itu sendiri, angka kembar dibuang. Contoh: 25 aktivitas → 7,
  13, 19, 25. Logam bawaannya perunggu → perak → emas → zamrud → obsidian.
- **Dikunci setelah ada kemajuan.** Begitu satu pengguna mencapai tahap atau meraih lencananya,
  angka dan jumlah tahap tidak bisa diubah (nomor tahap di `badge_milestones` akan menunjuk
  ambang lain). Warna logamnya masih boleh diganti.
- **Tahap terakhir = lencana penuh**, tetap dicatat di `badge_user` dan dirayakan dengan modal
  serta lonceng. Tahap sebelumnya dicatat di `badge_milestones`.
- **Poin:** 5 poin per tahap (`BadgeMilestone015::POIN_TAHAP`), ditulis ke `point_logs` dengan
  alasan `Tahap lencana #<id> ke-<n>`. Papan peringkat PBI-20 ikut menghitungnya.
- **Lencana jenis `poin`** mencatat tahap tanpa poin, supaya tidak mengisi dirinya sendiri.
- **Tidak dibayar ulang:** kunci unik `(user_id, badge_id, tahap)` plus cek alasan di
  `point_logs`. Runtutan yang turun tidak mencabut tahap. Lencana yang sudah diraih tidak
  mendapat tahap mundur.
- **Rantai poin:** setelah poin tahap dibayar, `periksa()` menghitung ulang capaian sekali, jadi
  lencana jenis poin bisa terbuka pada pemeriksaan yang sama.
- **Perayaan:** di galeri, tahap yang belum dirayakan (`celebrated_at` null) dianimasikan sekali:
  jalur terisi dari posisi lama, titik tahap menyala, chip "+N poin" naik lalu memudar, dan
  ringkasan `role="status"` dibacakan pembaca layar. Semua gerak hanya di dalam
  `prefers-reduced-motion: no-preference`.

```php
Schema::create('badge_milestones', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
    $table->unsignedTinyInteger('tahap');
    $table->integer('points')->default(0);
    $table->timestamp('reached_at')->nullable();
    $table->timestamp('celebrated_at')->nullable();
    $table->timestamps();
    $table->unique(['user_id', 'badge_id', 'tahap']);
    $table->index(['user_id', 'celebrated_at']);
});
```

#### Musim Berlaku

Lencana boleh diberi rentang tanggal untuk event, misalnya "Desember Hijau". Kosong berarti
**permanen**, jadi lencana lama tetap berlaku tanpa diisi ulang.

- **Status musim** dihitung dari tanggal terhadap tengah malam Asia/Jakarta, tidak disimpan:
  Permanen, Akan datang, Berjalan, Selesai (`Badge015::statusMusim()`).
- **Hanya bisa diraih selama berjalan.** `Badge015::scopeAktif()` mensyaratkan `is_active` dan
  musim berjalan (atau permanen), sehingga `periksa()`, `catatTahap()`, dan `lencana:periksa`
  ikut tanpa kode terpisah. Status Tayang/Draf tetap keputusan admin yang terpisah dari musim.
- **Capaian dihitung di dalam musim** (`capaianDalamRentang()`), supaya pengguna lama tidak
  langsung meraih lencana event begitu musimnya dibuka:
  - aktivitas dan emisi: `activities.activity_date` di dalam rentang;
  - tantangan: tantangan selesai yang `end_date`-nya di dalam rentang (`challenge_user` tidak
    mencatat kapan selesai);
  - poin: `point_logs.created_at` di dalam rentang, batas harinya WIB;
  - runtutan: runtutan saat ini.
- **Selesai = dibekukan.** Sehari setelah `ends_at`, lencana tetap di tab Tayang atau Draf sesuai
  statusnya, dengan pelat "Musim selesai". Syaratnya tidak bisa diubah lagi; tombol Ubah diganti
  "Perpanjang musim" (`PATCH /admin/lencana/{lencana}/musim`).
- **Galeri:** lencana yang akan datang tidak tampil, yang berjalan menyebut tenggatnya
  ("Berakhir 31 Des, 12 hari lagi"), yang selesai hanya tampil bagi peraihnya.

#### Medali Rakitan dan Bingkai Profil

Lencana tidak lagi seragam. Admin merakit medali tiap lencana, lalu boleh memilih template
**bingkai profil** untuk peraihnya: apresiasi yang ikut terlihat orang lain, bukan hanya ikon di
galeri.

- **Medali** = bentuk (`bulat`, `perisai`, `heksagon`, `bintang`) + logam per tahap (`perunggu`,
  `perak`, `emas`, `zamrud`, `obsidian`) + ikon. Digambar dengan CSS (`clip-path` dan gradien
  berlapis), tanpa unggahan gambar, jadi rupanya selalu seragam mutunya. Galeri memakai logam
  tahap tertinggi yang sudah dicapai; abu-abu hanya kalau belum ada tahap.
- **Palet logam** adalah variabel lokal modul `--g015-1/2/3/ikon` di
  `resources/css/bingkai-avatar-015.css`, bukan token tim `--ct-*`.
- **Template bingkai** (`badges.frame_style`): `cincin`, `daun`, `gerigi`, `orbit`, `aurora`, atau
  kosong (tanpa bingkai). Semuanya beranimasi dengan CSS saja (kilau berputar, daun bergoyang,
  gerigi berputar, dua bintang mengorbit, cahaya aurora) dan diam utuh kalau pengguna memilih
  kurangi gerak. Warnanya logam tahap terakhir. Bingkai didapat saat lencana diraih penuh.
- **Memakai bingkai:** pengguna memilih satu bingkai di galeri ("Pakai sebagai bingkai"),
  disimpan di `badge_user.frame_active`. Satu bingkai aktif per pengguna, dijaga
  `BingkaiAvatar015::pakai()` dalam transaksi. Kalau admin mengganti template ke "Tanpa", bingkai
  berhenti tampil tanpa barisnya dihapus; kalau admin mengganti templatenya, semua pemakai ikut.
- **Komponen `<x-bingkai-avatar :pengguna="$p" ukuran="kecil|sedang|besar">`** membungkus
  avatar yang sudah ada. Tanpa bingkai aktif, isinya diteruskan apa adanya. CSS-nya dimuat
  sendiri (`@once`), jadi bisa dipasang di halaman modul lain. Untuk banyak baris (papan
  peringkat) pakai `BingkaiAvatar015::untukBanyak()` (satu kueri) dan kirim `:bingkai`.
- **Pemasangan di bilah atas, profil, dan papan peringkat** menunggu persetujuan Alvin dan Rosi,
  karena berkasnya milik mereka.

#### Kasus Batas

- Syarat diturunkan admin sampai beberapa tahap langsung terlampaui: tiap tahap dibayar sekali dan dirayakan sebagai satu ringkasan.
- Syarat lencana diturunkan admin: pengguna yang sebelumnya belum memenuhi syarat langsung meraihnya pada pemeriksaan berikutnya, dan itu benar.
- Syarat dinaikkan: lencana yang sudah diraih tidak dicabut.
- Dua aktivitas tercatat hampir bersamaan dan keduanya memicu lencana yang sama: kunci unik pada badge_user mencegah baris ganda.
- Lencana dijadikan draf: hilang dari galeri publik, tetapi tetap terlihat pada pengguna yang sudah meraihnya.
- Admin mengubah angka tahap setelah ada yang mencapai tahap: ditolak dengan pesan, logam tetap boleh diganti.
- Pilihan Permanen membuang tanggal yang masih tertinggal di isian yang disembunyikan.

#### Pengujian yang Wajib Ada

- [x] Menolak ketika aturan dilanggar: name wajib
- [x] Menolak ketika aturan dilanggar: type wajib
- [x] Menolak ketika aturan dilanggar: required_value wajib
- [x] Menolak ketika aturan dilanggar: icon wajib
- [x] Memastikan: lencana otomatis diberikan ketika syaratnya terpenuhi
- [x] Memastikan: tidak muncul baris ganda pada badge_user
- [x] Memastikan: lencana yang pernah diraih tidak dapat dihapus permanen
- [x] Memastikan: ambang tahap 25 → 7/13/19/25, 2 → 1/2, 1 → satu tahap
- [x] Memastikan: tiap tahap dibayar 5 poin tepat sekali, termasuk saat runtutan turun
- [x] Memastikan: lencana jenis poin dan lencana yang sudah diraih tidak memberi poin tahap
- [x] Memastikan: galeri dan admin menampilkan tahap, perayaannya hanya sekali
- [x] Memastikan: musim yang belum mulai atau sudah selesai tidak memberi lencana maupun tahap
- [x] Memastikan: capaian lencana bermusim hanya menghitung yang terjadi di dalam musimnya
- [x] Memastikan: lencana selesai dibekukan sampai musimnya diperpanjang
- [x] Memastikan: jumlah peraih dan yang sedang menuju per lencana, tanpa id HTML kembar
- [x] Memastikan: bentuk dan logam medali divalidasi, isian lama mendapat rupa bawaan
- [x] Memastikan: bingkai hanya dari lencana yang diraih dan bertanda bingkai, satu yang aktif
- [x] Memastikan: komponen bingkai tidak mengubah avatar tanpa bingkai, papan peringkat satu kueri
- [x] Memastikan: tahap buatan admin tersimpan dengan logamnya, angka wajib naik, paling banyak 5
- [x] Memastikan: Permanen membuang tanggal, Bermusim mewajibkan kedua tanggal
- [x] Memastikan: template bingkai divalidasi dan dipakai komponen bingkai
- [x] Memastikan: angka tahap dikunci setelah ada kemajuan, logam tetap boleh diganti

Seluruhnya ada di `tests/Feature/ManajemenLencanaTest015.php` (77 tes), termasuk kasus batas
syarat diturunkan/dinaikkan, lencana nonaktif, pemberian otomatis saat aktivitas dicatat dan
saat tantangan selesai, kabar lonceng yang hanya muncul sekali, seluruh aturan tahapan, dan
musim berlaku.

**Berkas yang dibuat**

| Jenis | Berkas |
|---|---|
| Migration | `database/migrations/2026_11_23_000001_create_badges_table_015.php` |
| Migration | `database/migrations/2026_11_23_000002_create_badge_user_table_015.php` |
| Migration | `database/migrations/2026_12_05_000001_create_badge_milestones_table_015.php` |
| Migration | `database/migrations/2026_12_05_000002_tambah_musim_badges_table_015.php` |
| Model | `app/Models/Badge015.php` |
| Model | `app/Models/BadgeUser015.php` |
| Model | `app/Models/BadgeMilestone015.php` |
| Migration | `database/migrations/2026_12_05_000003_tambah_medali_dan_bingkai_015.php` |
| Migration | `database/migrations/2026_12_05_000004_tahap_logam_dan_template_bingkai_015.php` |
| Partial | `resources/views/gamifikasi/manajemen-lencana-015/_baris-tahap-015.blade.php` |
| Partial | `resources/views/gamifikasi/manajemen-lencana-015/_deret-tahap-015.blade.php` |
| Service | `app/Services/BingkaiAvatar015.php` |
| Komponen | `resources/views/components/bingkai-avatar.blade.php` |
| Partial | `resources/views/gamifikasi/manajemen-lencana-015/_medali-015.blade.php` |
| CSS | `resources/css/bingkai-avatar-015.css` |
| Controller | `app/Http/Controllers/ManajemenLencana015.php` |
| Form Request | `app/Http/Requests/SimpanManajemenLencana015.php` |
| Policy | `app/Policies/ManajemenLencanaPolicy015.php` |
| Service | `app/Services/PemeriksaSyaratLencana015.php` |
| Notification | `app/Notifications/LencanaTerbuka015.php` |
| Provider | `app/Providers/GamifikasiServiceProvider015.php` |
| Command | `app/Console/Commands/PeriksaLencana015.php` (`lencana:periksa`) |
| View daftar (tabel) | `resources/views/gamifikasi/manajemen-lencana-015/index.blade.php` |
| View formulir | `resources/views/gamifikasi/manajemen-lencana-015/form.blade.php` |
| View galeri | `resources/views/gamifikasi/manajemen-lencana-015/galeri.blade.php` |
| View pengguna | `resources/views/gamifikasi/manajemen-lencana-015/pengguna.blade.php` |
| Partial | `resources/views/gamifikasi/manajemen-lencana-015/_sel-pengguna-015.blade.php` |
| Seeder | `database/seeders/ManajemenLencanaSeeder015.php` |
| Feature Test | `tests/Feature/ManajemenLencanaTest015.php` |

**Kriteria selesai**

- [x] Lencana otomatis diberikan ketika syaratnya terpenuhi
- [x] Tidak muncul baris ganda pada badge_user
- [x] Lencana yang pernah diraih tidak dapat dihapus permanen

---

### 3.2  PBI-14 — Manajemen Tantangan

`KF-15` · Kerumitan **Menengah** · Endpoint `/admin/tantangan`

**Kenapa tingkat kerumitannya segitu**

CRUD dengan periode berjangka dan status yang berubah sendiri mengikuti tanggal, sehingga
perlu perhatian pada peralihan status.

**Tabel yang dimiliki PBI ini**

- `challenges` — id, category_id, title, description, start_date, end_date, reduction_target, reward_points

**Tabel yang hanya dibaca (milik anggota lain, jangan diubah strukturnya)**

- `categories`, `challenge_user`

**Rincian CRUD**

| Operasi | Yang dilakukan |
|---|---|
| **Create** | Membuat tantangan: judul, uraian, kategori sasaran, periode, target penurunan, dan poin hadiah. |
| **Read** | Daftar tantangan berjalan, akan datang, dan telah berakhir, beserta jumlah pesertanya. |
| **Update** | Mengubah periode, target, atau poin hadiah selama tantangan belum dimulai. |
| **Delete** | Menghapus tantangan yang belum pernah diikuti, dengan dua langkah konfirmasi; catatannya pindah ke tab Dihapus. Jika pernah diikuti, tantangan hanya ditutup. |

**Aturan validasi**

- title wajib, maksimal 120 karakter
- start_date wajib, tidak boleh di masa lalu saat dibuat
- end_date wajib, minimal tujuh hari setelah start_date
- reduction_target wajib, desimal lebih besar dari 0, maksimal 100 (persen)
- reward_points wajib, bilangan bulat 10 sampai 1000

**Logika bisnis yang harus diperhatikan**

- Tantangan yang sudah punya peserta tidak boleh diubah periodenya, karena kemajuan peserta dihitung dari rentang itu.
- Status berjalan, akan datang, dan berakhir dihitung dari tanggal, bukan disimpan sebagai kolom.

**Penerapan (setelah tinjauan kode)**

- Menutup tantangan berpeserta mengisi kolom `closed_at`, bukan memangkas `end_date`. Riwayat
  periodenya tetap utuh, dan penutupan juga berlaku untuk tantangan yang mulai hari ini atau
  belum mulai. Tantangan yang ditutup terbaca "Dibatalkan" dan masuk tab Berakhir.
- Peserta tantangan yang ditutup tidak dinilai: kemajuannya dibekukan, tanpa lulus/gagal dan
  tanpa poin hadiah. Poin yang sudah diperoleh sebelumnya tidak ditarik.
- Tantangan yang sudah berakhir tidak bisa diubah lagi; tombol ubah dan tutupnya disembunyikan.
- Jumlah peserta dan kunci periode hanya menghitung peserta yang tidak mundur.

#### Kolom Aksi, Hapus Dua Langkah, dan Riwayat (12 Des 2026)

Dipakai bersama PBI-13 dan PBI-14 lewat `resources/views/gamifikasi/_aksi-admin-015.blade.php`.

- **Tombol dibedakan menurut akibatnya.** Tutup (pernah diikuti, data tetap ada) bergaris kuning
  dengan ikon gembok; Hapus (belum pernah diikuti) merah dengan ikon tempat sampah. Sebelumnya
  keduanya merah, dan tombol "Batalkan" ternyata menghapus.
- **Hapus dua langkah.** Langkah 1 menjelaskan akibatnya, langkah 2 meminta nama diketik ulang
  (huruf besar-kecil diabaikan). Ini pencegah salah klik di layar; aturan server tidak berubah.
- **Lencana yang sudah dicapai:** tombol Hapus kelabu, dan mengkliknya menjelaskan alasannya serta
  menawarkan "Jadikan draf".
- **Klik kanan pada baris** (atau Shift+F10) membuka menu berisi aksi yang sama. Menu hanya jalan
  pintas; kolom Aksi selalu terlihat.
- **Tab Dihapus** (`?tab=dihapus`) menampilkan tantangan yang dihapus beserta waktu (WIB) dan
  adminnya, dari `challenges.deleted_at` (SoftDeletes) dan `challenges.deleted_by`. Hanya dibaca.
  Tantangan yang dihapus sebelum migrasi ini tidak tercatat.

#### Laporan Dampak Tantangan Berakhir

Admin bisa melihat hasil tantangan setelah berakhir: lulus atau tidak, seberapa banyak emisi
benar-benar turun, dan berapa poin yang keluar. Seluruh angka dibaca dari `challenge_user`
(ditulis penjadwal PBI-15) dan `point_logs`, tanpa tabel baru. Logikanya ada di
`DampakTantangan015` (`untuk()` satu tantangan, `untukBanyak()` untuk tabel admin dalam dua kueri).

| Angka | Aturan |
|---|---|
| Lulus / dinilai | status `selesai` dibanding `selesai` + `gagal`; yang `mundur` tidak dinilai |
| kg CO2e | (garis dasar harian − rata-rata harian selama tantangan) × hari ikut (tanggal masuk s.d. `end_date`), dijumlah **bersih**: peserta yang emisinya naik mengurangi total |
| Tidak dijumlah ke kg | peserta dengan garis dasar pengganti dan peserta tanpa catatan selama tantangan; keduanya disebut terpisah di layar |
| Poin dibayar | jumlah `point_logs` beralasan `Hadiah tantangan #<id>` |
| Tantangan ditutup admin | "Tidak dinilai"; hanya poin yang sudah dibayar yang disebut |

- **Tab Berakhir:** di bawah jumlah peserta tampil ringkasan "N lulus · X kg CO2e terpangkas"
  (atau "bertambah" kalau totalnya naik).
- **Halaman peserta:** bagian "Hasil tantangan" berisi empat kartu (lulus, emisi, poin, mundur)
  dan catatan cara menghitung emisi. Kartu empat kolom, dua di 1024px, satu di 560px.
- Tantangan yang belum berakhir tidak punya laporan.

#### Skema Migrasi

```php
Schema::create('challenges', function (Blueprint $table) {
    $table->id();
    $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
    $table->string('title');
    $table->text('description')->nullable();
    $table->date('start_date');
    $table->date('end_date');
    $table->decimal('reduction_target', 12, 4);
    $table->integer('reward_points')->default(0);
    $table->timestamps();
});

// 2026_12_04_000001: kategori yang dihapus tidak lagi ikut menghapus tantangannya,
// dan penutupan oleh admin dicatat di kolom tersendiri.
Schema::table('challenges', function (Blueprint $table) {
    $table->dropForeign(['category_id']);
});
Schema::table('challenges', function (Blueprint $table) {
    $table->foreignId('category_id')->nullable()->change();
    $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
    $table->timestamp('closed_at')->nullable()->after('reward_points');
});
```

#### Rute dan Endpoint

| Metode | URI | Nama Rute | Aksi | Akses |
|---|---|---|---|---|
| `GET` | `/admin/tantangan` | `tantangan.index` | Tiga tab status | auth + admin |
| `POST` | `/admin/tantangan` | `tantangan.store` | Buat tantangan | auth + admin |
| `PUT` | `/admin/tantangan/{tantangan}` | `tantangan.update` | Ubah (hanya jika belum berpeserta) | auth + admin |
| `DELETE` | `/admin/tantangan/{tantangan}` | `tantangan.destroy` | Batalkan / tutup | auth + admin |
| `GET` | `/admin/tantangan/{tantangan}/peserta` | `tantangan.peserta` | Daftar peserta | auth + admin |

#### Tampilan dan Pengalaman Pengguna

**Layar yang dibuat**

- `/admin/tantangan` — tabel dengan tiga tab status (Berjalan, Akan Datang, Berakhir) dan tab riwayat Dihapus
- Modal lebar dua kolom untuk tambah dan ubah, disamakan dengan formulir lencana (PBI-13): kolom
  kiri judul, uraian, kategori (kartu pilihan seperti "Jenis syarat"), dan target; kolom kanan
  periode (kotak seperti "Masa berlaku") dan poin hadiah. Kotak periode memuat kalimat pembeda
  "Pengguna harus ikut dulu; hasilnya lulus atau gagal di akhir periode", dan masa berlaku
  lencana bermusim memuat "Berlaku otomatis untuk semua pengguna selama musim, tanpa perlu ikut",
  supaya keduanya tidak tertukar. Semula panel geser; diganti 9 Des 2026.

**Komponen antarmuka**

- Garis waktu kecil di tiap baris yang menunjukkan posisi hari ini dalam periode
- Pelat status berwarna beserta tulisannya
- Kolom jumlah peserta yang dapat diklik untuk melihat daftarnya
- Kotak peringatan saat mengubah tantangan berpeserta

**Keadaan layar yang wajib dirancang**

| Keadaan | Perilaku dan teks yang dilihat pengguna |
|---|---|
| **Kosong** | "Belum ada tantangan. Buat tantangan pertama untuk mendorong satu perubahan kebiasaan dalam periode tertentu." |
| **Memuat** | Kerangka tabel lima baris. |
| **Galat** | Periode kurang dari tujuh hari: "Tantangan minimal berjalan tujuh hari." Mengubah tantangan berpeserta: "Tantangan ini sudah diikuti 18 orang, periodenya tidak bisa diubah." |
| **Berhasil** | Baris baru muncul di tab yang sesuai dengan tanggalnya. |

**Perilaku responsif**

- 1440px: tabel tujuh kolom
- 768px: garis waktu disembunyikan
- 375px: kartu per tantangan

**Aksesibilitas**

- Garis waktu didampingi teks "Hari ke-4 dari 14"
- Tab berpindah dengan tombol panah

**Komponen dan kelas CSS yang dipakai**

`<x-tab>`, `<x-tabel>`, `.ct-garis-waktu`, `.ct-pelat`, `<x-modal>`, `.ct-lencana-formulir`, `.ct-opsi`, `.ct-musim-isian`, `.ct-catatan`

#### Kasus Batas

- Tantangan dibuat dengan tanggal mulai hari ini: langsung berstatus berjalan dan bisa diikuti seketika.
- Admin menutup tantangan yang sedang berjalan: peserta tidak kehilangan poin yang sudah diperoleh, statusnya menjadi dibatalkan.
- Kategori tantangan dihapus: tantangan tetap ada, kategorinya ditandai kosong. Admin membaca "Kategori dihapus"; pengguna membaca "Semua kategori", karena kemajuannya lalu dihitung dari semua aktivitas.
- Tantangan berakhir tepat tengah malam: peralihan status memakai zona waktu Asia/Jakarta, bukan UTC.

#### Pengujian yang Wajib Ada

- [x] Menolak ketika aturan dilanggar: title wajib
- [x] Menolak ketika aturan dilanggar: start_date wajib
- [x] Menolak ketika aturan dilanggar: end_date wajib
- [x] Menolak ketika aturan dilanggar: reduction_target wajib
- [x] Menolak ketika aturan dilanggar: reward_points wajib
- [x] Memastikan: tantangan dengan peserta tidak dapat diubah periodenya
- [x] Memastikan: status berganti sendiri saat tanggal terlewat
- [x] Memastikan: poin hadiah tersalurkan hanya satu kali per peserta

- [x] Memastikan: dampak dihitung bersih, peserta tanpa pembanding atau tanpa catatan dipisahkan
- [x] Memastikan: tantangan belum berakhir tanpa laporan, tantangan ditutup "Tidak dinilai"
- [x] Memastikan: formulir memakai modal dua kolom dan kartu kategori seperti lencana; galat validasi membuka lagi modal yang dikirim tanpa mengisi modal lain

Seluruhnya ada di `tests/Feature/ManajemenTantanganTest015.php` (41 tes), termasuk peralihan
status tengah malam Asia/Jakarta, kategori dihapus, penutupan tantangan yang mulai hari ini atau
akan datang, peserta tantangan yang ditutup tidak dinilai, dan laporan dampak.

**Berkas yang dibuat**

| Jenis | Berkas |
|---|---|
| Migration | `database/migrations/2026_11_23_000003_create_challenges_table_015.php` |
| Migration | `database/migrations/2026_12_04_000001_ubah_kategori_dan_penutupan_challenges_table_015.php` |
| Migration | `database/migrations/2026_12_12_000001_tambah_riwayat_hapus_challenges_table_015.php` |
| Model | `app/Models/Challenge015.php` |
| Controller | `app/Http/Controllers/ManajemenTantangan015.php` |
| Service | `app/Services/DampakTantangan015.php` (laporan dampak) |
| Form Request | `app/Http/Requests/SimpanManajemenTantangan015.php` |
| Policy | `app/Policies/ManajemenTantanganPolicy015.php` |
| View daftar | `resources/views/gamifikasi/manajemen-tantangan-015/index.blade.php` |
| View formulir | `resources/views/gamifikasi/manajemen-tantangan-015/form.blade.php` |
| View peserta | `resources/views/gamifikasi/manajemen-tantangan-015/peserta.blade.php` |
| Seeder | `database/seeders/ManajemenTantanganSeeder015.php` |
| Feature Test | `tests/Feature/ManajemenTantanganTest015.php` |

**Kriteria selesai**

- [x] Tantangan dengan peserta tidak dapat diubah periodenya
- [x] Status berganti sendiri saat tanggal terlewat
- [x] Poin hadiah tersalurkan hanya satu kali per peserta

---

### 3.3  PBI-15 — Keikutsertaan Tantangan

`KF-16` · Kerumitan **Tinggi** · Endpoint `/tantangan-saya`

**Kenapa tingkat kerumitannya segitu**

Kemajuan peserta harus dihitung dari emisi nyata pada rentang tantangan, dibandingkan dengan
emisi sebelum ikut. Perhitungan pembanding inilah yang membuatnya berat.

**Tabel yang dimiliki PBI ini**

- `challenge_user` — user_id, challenge_id, status, progress, baseline_emission, baseline_is_fallback, current_avg, joined_at
- `point_logs` — id, user_id, points, reason, created_at

**Tabel yang hanya dibaca (milik anggota lain, jangan diubah strukturnya)**

- `challenges`, `activities`, `users`, `badges`

**Rincian CRUD**

| Operasi | Yang dilakukan |
|---|---|
| **Create** | Mendaftarkan pengguna ke satu tantangan dan mengunci garis dasar emisinya pada saat itu. |
| **Read** | Daftar tantangan yang diikuti beserta persentase kemajuan dan sisa waktunya. |
| **Update** | Memperbarui status menjadi berjalan, selesai, atau gagal, beserta angka kemajuannya. |
| **Delete** | Mengundurkan diri dari tantangan. Poin yang sudah diperoleh tidak ditarik kembali. |

**Aturan validasi**

- Satu pengguna hanya boleh mendaftar satu kali per tantangan
- Pendaftaran ditolak jika tantangan sudah berakhir
- status hanya menerima: berjalan, selesai, gagal, mundur
- progress desimal 0 sampai 100

**Logika bisnis yang harus diperhatikan**

- Garis dasar pembanding diambil dari rata-rata emisi harian pengguna pada periode yang sama panjangnya sebelum ia mendaftar.
- progress = persentase penurunan terhadap garis dasar itu, dibatasi 100.
- Perhitungan ulang dijalankan lewat penjadwal harian, bukan pada setiap pemuatan halaman.
- Poin hadiah ditulis ke point_logs dan menjadi sumber angka papan peringkat (PBI-20) milik modul Akun.

**Penerapan (setelah tinjauan kode)**

- Penjadwal `tantangan:hitung-kemajuan` berjalan pukul 00.30 WIB. Pesertanya diproses per
  tantangan dalam potongan 200 baris berdasarkan `user_id`, karena `challenge_user` memakai kunci
  gabungan dan `chunkById` butuh kolom tunggal yang unik. Sebelumnya peserta ke-201 dan seterusnya
  terlewat.
- Hanya aktivitas sekategori dengan tantangan yang dihitung (join `activities` ke
  `emission_factors.category_id`).
- Garis dasar, tanda garis dasar pengganti, dan rata-rata sekarang disimpan di `challenge_user`.
  API progres dan kartu cukup membaca baris itu, tanpa menghitung ulang dari `activities`.
  Nilai `null` berarti belum dihitung penjadwal, bukan nol emisi.
- Poin hadiah yang masuk membersihkan cache papan peringkat PBI-20 (`papan_peringkat_{periode}_{urut}`),
  supaya poin baru langsung terlihat.
- Peserta tantangan yang ditutup admin tidak dihitung ulang (lihat PBI-14).
- Waktu hitung terakhir disimpan di `challenge_user.calculated_at` dan selalu ditulis setiap kali
  kemajuan dihitung, juga saat angkanya tetap. `updated_at` tidak dipakai karena hanya bergeser
  saat angkanya berubah. Mendaftar ulang mengosongkannya.

**Peningkatan Tantangan Saya (11 Des 2026)**

- Halaman dipisah menjadi tiga bagian: **Berjalan** (paling dekat berakhir di atas), **Akan Datang**,
  dan **Riwayat** (tantangan yang sudah lewat atau dibatalkan admin). Bagian Berjalan selalu tampil;
  saat kosong, kalimatnya mengarahkan ke Cari Tantangan.
- Kartu Berjalan punya tombol **Catat Aktivitas** (ke `aktivitas.create`) dan tulisan
  "Terakhir dihitung 11 Des, 00.30", atau "Belum dihitung" kalau penjadwal belum menghitungnya.
- Kartu Akan Datang tidak menampilkan batang kemajuan, karena tantangannya belum dimulai.
- Kartu Riwayat menampilkan **Poin diperoleh** dari `point_logs`, bukan janji `reward_points`.
- Keadaan berhasil: setelah mendaftar, kartu yang baru diikuti diberi label "Baru kamu ikuti",
  digulir ke layar, dan masuk dengan animasi singkat (dilewati bila pengguna memilih kurangi gerak).
#### Skema Migrasi

```php
Schema::create('challenge_user', function (Blueprint $table) {
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('challenge_id')->constrained('challenges')->cascadeOnDelete();
    $table->string('status');
    $table->decimal('progress', 12, 4);
    $table->timestamp('joined_at')->nullable();
    $table->timestamps();

    $table->primary(['user_id', 'challenge_id']);   // pendaftaran ganda ditolak basis data
});
// 2026_12_04_000002: hasil hitungan penjadwal disimpan, supaya API tidak menghitung ulang.
Schema::table('challenge_user', function (Blueprint $table) {
    $table->decimal('baseline_emission', 12, 4)->nullable()->after('progress');
    $table->boolean('baseline_is_fallback')->nullable()->after('baseline_emission');
    $table->decimal('current_avg', 12, 4)->nullable()->after('baseline_is_fallback');
});
Schema::create('point_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->integer('points')->default(0);
    $table->string('reason');
    $table->timestamp('created_at')->nullable();
});
```

#### Rute dan Endpoint

| Metode | URI | Nama Rute | Aksi | Akses |
|---|---|---|---|---|
| `GET` | `/tantangan` | `ikut.daftar` | Tantangan yang bisa diikuti | auth |
| `GET` | `/tantangan-saya` | `ikut.index` | Tantangan yang diikuti | auth |
| `POST` | `/tantangan/{tantangan}/ikuti` | `ikut.store` | Daftar ikut serta | auth |
| `DELETE` | `/tantangan/{tantangan}/mundur` | `ikut.destroy` | Mengundurkan diri | auth + pemilik |
| `GET` | `/api/tantangan-saya/progres` | `ikut.progres` | Kemajuan seluruh tantangan (JSON) | auth |

#### API

`GET /api/tantangan-saya/progres`

Dipakai batang kemajuan pada kartu tantangan. Seluruh angkanya dibaca dari `challenge_user`, hasil
hitungan penjadwal harian, bukan dihitung ulang pada setiap pemuatan halaman. `garis_dasar`,
`garis_dasar_pengganti`, dan `rata_sekarang` bernilai `null` selama penjadwal belum menghitungnya.

```jsonc
{
  "data": [
    {
      "tantangan_id": 4,
      "judul": "Seminggu Tanpa Motor",
      "status": "berjalan",
      "progres": 62.5,
      "garis_dasar": 4.80,
      "garis_dasar_pengganti": false,
      "rata_sekarang": 1.80,
      "sisa_hari": 3,
      "poin_hadiah": 150
    }
  ]
}
```

#### Tampilan dan Pengalaman Pengguna

**Layar yang dibuat**

- `/tantangan` — daftar tantangan yang bisa diikuti
- `/tantangan-saya` — tantangan yang sedang diikuti beserta kemajuannya

**Komponen antarmuka**

- Kartu Cari Tantangan: judul dan sisa hari, kategori dan periode, uraian, lalu target turun dan poin hadiah sebagai dua angka utama
- Perbandingan emisi harian (`_banding-emisi-015`): batang "Sebelum ikut" dan "Sekarang" pada skala yang sama, garis tegak di batas target, lalu hasilnya ("Turun 18%, target turun 10%"). Batang berwarna kuning kalau emisinya naik. Menggantikan batang 0-100% (12 Des 2026), yang tampak hampir kosong walau target 10% sudah tercapai
- Paling banyak satu catatan per kartu; garis dasar pengganti disebut di labelnya: "Sebelum ikut (rata-rata pengguna lain)"
- Tombol "Ikuti" berubah jadi "Sedang Diikuti" setelah ditekan
- Penanda sisa waktu yang berubah warna saat tersisa kurang dari tiga hari
- Modal konfirmasi saat mengundurkan diri, menjelaskan poin tidak ditarik

**Keadaan layar yang wajib dirancang**

| Keadaan | Perilaku dan teks yang dilihat pengguna |
|---|---|
| **Kosong** | Belum ikut apa pun: "Kamu belum mengikuti tantangan. Ikut satu untuk mengubah kebiasaan dalam periode tertentu." |
| **Memuat** | Batang kemajuan menampilkan kerangka berdenyut, bukan nol, supaya tidak terbaca sebagai kemajuan nol. |
| **Galat** | Tantangan sudah berakhir: "Tantangan ini sudah ditutup." Pendaftaran ganda: "Kamu sudah mengikuti tantangan ini." |
| **Berhasil** | Kartu berpindah sendiri ke bagian Sedang Diikuti dengan animasi singkat, disertai notifikasi. |

**Perilaku responsif**

- 1440px: kisi tiga kolom
- 768px: dua kolom
- 375px: satu kolom, tombol ikuti melebar penuh

**Aksesibilitas**

- Batang kemajuan memakai aria-valuenow dan punya padanan teks
- Perubahan tombol menjadi "Sedang Diikuti" diumumkan lewat aria-live
- Sisa waktu tidak hanya ditandai warna, ada tulisan "Sisa 2 hari"

**Komponen dan kelas CSS yang dipakai**

`<x-kartu>`, `.ct-banding`, `.ct-tantangan-taruhan`, `.ct-pelat`, `<x-modal>`, `<x-kosong>`, `<x-notifikasi>`

#### Kasus Batas

- Pengguna baru tanpa riwayat emisi mendaftar tantangan: garis dasar tidak bisa dihitung, pakai rata-rata seluruh pengguna sebagai pengganti dan beri catatan.
- Pengguna mengundurkan diri lalu mendaftar lagi pada tantangan yang sama: diperbolehkan, tetapi garis dasar dihitung ulang dari saat pendaftaran kedua.
- Pengguna tidak mencatat apa pun selama tantangan: kemajuan nol, bukan 100 persen. Nol catatan bukan berarti nol emisi.
- Tantangan selesai saat penjadwal sedang berjalan: hindari poin ganda dengan memeriksa point_logs sebelum menulis.
- Poin hadiah diberikan lalu tantangan dibatalkan admin: poin tidak ditarik kembali, sesuai yang dijanjikan di layar.

#### Pengujian yang Wajib Ada

- [x] Menolak ketika aturan dilanggar: Satu pengguna hanya boleh mendaftar satu kali per tantangan
- [x] Menolak ketika aturan dilanggar: Pendaftaran ditolak jika tantangan sudah berakhir
- [x] Menolak ketika aturan dilanggar: status hanya menerima: berjalan
- [x] Menolak ketika aturan dilanggar: progress desimal 0 sampai 100
- [x] Memastikan: pendaftaran ganda ditolak lewat kunci unik di basis data
- [x] Memastikan: kemajuan terhitung benar untuk kasus uji penurunan 20 persen
- [x] Memastikan: poin hadiah muncul di point_logs tepat satu kali
- [x] Memastikan: papan peringkat membaca angka ini tanpa perubahan apa pun di modul Akun

Seluruhnya ada di `tests/Feature/KeikutsertaanTantanganTest015.php` (42 tes), termasuk penjadwal
dengan lebih dari 200 peserta, filter kategori, garis dasar pengganti, mendaftar ulang setelah
mundur, dan API yang membaca angka tersimpan tanpa menghitung ulang.

**Berkas yang dibuat**

| Jenis | Berkas |
|---|---|
| Migration | `database/migrations/2026_11_23_000004_create_challenge_user_table_015.php` |
| Migration | `database/migrations/2026_11_23_000005_create_point_logs_table_015.php` |
| Migration | `database/migrations/2026_12_04_000002_tambah_garis_dasar_challenge_user_table_015.php` |
| Model | `app/Models/ChallengeUser015.php` |
| Model | `app/Models/PointLog015.php` |
| Controller | `app/Http/Controllers/KeikutsertaanTantangan015.php` |
| Form Request | `app/Http/Requests/SimpanKeikutsertaanTantangan015.php` |
| Policy | `app/Policies/KeikutsertaanTantanganPolicy015.php` |
| Service | `app/Services/PenghitungKemajuanTantangan015.php` |
| Command | `app/Console/Commands/HitungKemajuanTantangan015.php` (`tantangan:hitung-kemajuan`) |
| View tantangan saya | `resources/views/gamifikasi/keikutsertaan-tantangan-015/index.blade.php` |
| View cari tantangan | `resources/views/gamifikasi/keikutsertaan-tantangan-015/daftar.blade.php` |
| Partial kartu tantangan saya | `resources/views/gamifikasi/keikutsertaan-tantangan-015/_kartu-tantangan-saya-015.blade.php` |
| Migration | `database/migrations/2026_12_11_000001_tambah_waktu_hitung_challenge_user_table_015.php` |
| Seeder | `database/seeders/KeikutsertaanTantanganSeeder015.php` |
| Feature Test | `tests/Feature/KeikutsertaanTantanganTest015.php` |

**Kriteria selesai**

- [x] Pendaftaran ganda ditolak lewat kunci unik di basis data
- [x] Kemajuan terhitung benar untuk kasus uji penurunan 20 persen
- [x] Poin hadiah muncul di point_logs tepat satu kali
- [x] Papan peringkat membaca angka ini tanpa perubahan apa pun di modul Akun

---

## 4. Acuan Tampilan Modul Ini

Dua berkas prompt Figma menjadi acuan: versi wireframe hitam putih untuk struktur, dan versi berwarna untuk tampilan akhir.

- Frame 4 Dashboard: menu sidebar "Tantangan" dan "Papan Peringkat".
- Frame 1 Landing bagian Fitur, kartu "Tantangan & Lencana".

## Sistem Desain

Bagian ini sama persis di seluruh README anggota. Disalin ke tiap berkas dengan
sengaja, supaya satu README cukup diserahkan sendirian kepada AI agent tanpa
perlu berkas pendamping.

**Aturan tunggal yang paling penting.** Jangan pernah menulis nilai warna,
ukuran font, atau jarak langsung di Blade. Semuanya memakai variabel CSS dan
komponen di bawah ini. Kalau butuh sesuatu yang belum ada, tambahkan ke
komponen bersama, jangan dibuat sendiri di satu halaman.

### Token CSS

Letakkan di `resources/css/app.css`, dibuat sekali oleh Front-End Lead.

```css
:root {
  /* permukaan */
  --ct-bg:            #06130E;   /* latar halaman */
  --ct-bg-alt:        #0A0F0D;   /* bagian selang-seling */
  --ct-surface:       #111A17;   /* kartu, tabel, panel */
  --ct-surface-raised:#1A2622;   /* modal, menu, panel geser */
  --ct-border:        #1E2B26;   /* bingkai dan pemisah */

  /* makna */
  --ct-primary:       #10B981;   /* tombol utama, tautan, penanda aktif */
  --ct-accent:        #A3E635;   /* gradien, sorotan angka */
  --ct-warning:       #F59E0B;   /* target terpakai 70-99% */
  --ct-danger:        #F43F5E;   /* galat, hapus, target terlampaui */
  --ct-info:          #38BDF8;   /* catatan netral */

  /* teks */
  --ct-text:          #E8EDEB;
  --ct-text-muted:    #8CA099;

  /* jarak, kelipatan 4 */
  --ct-s1: 4px;  --ct-s2: 8px;  --ct-s3: 12px; --ct-s4: 16px;
  --ct-s5: 24px; --ct-s6: 32px; --ct-s7: 48px; --ct-s8: 64px;

  /* sudut */
  --ct-r-card: 16px;
  --ct-r-ctrl: 12px;
  --ct-r-pill: 999px;

  /* lainnya */
  --ct-font: 'Plus Jakarta Sans', system-ui, sans-serif;
  --ct-ring: 0 0 0 3px rgb(16 185 129 / 0.45);   /* bingkai fokus */
  --ct-max:  1200px;                              /* lebar isi maksimal */
  --ct-prose: 680px;                              /* lebar paragraf maksimal */
}

* { box-sizing: border-box; }
body {
  margin: 0;
  background: var(--ct-bg);
  color: var(--ct-text);
  font-family: var(--ct-font);
  font-size: 16px;
  line-height: 1.6;
}
:focus-visible { outline: none; box-shadow: var(--ct-ring); border-radius: var(--ct-r-ctrl); }

@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation: none !important; transition: none !important; }
}
```

### Skala tipografi

| Peran | Ukuran | Ketebalan | Tinggi baris |
|---|---|---|---|
| Judul besar | 48px | 800 | 1,1 |
| Judul halaman | 32px | 700 | 1,2 |
| Judul bagian | 24px | 700 | 1,3 |
| Judul kartu | 18px | 700 | 1,4 |
| Isi | 16px | 400 | 1,6 |
| Keterangan | 14px | 400 | 1,5 |
| Label kecil | 12px | 500 | 1,4 |
| Angka besar | 40px | 800 | 1,0 |

Paragraf tidak boleh lebih lebar dari `--ct-prose`.

### Jarak baku

| Konteks | Nilai |
|---|---|
| Antarelemen dalam satu kartu | `--ct-s3` |
| Isi kartu ke bingkainya | `--ct-s5` |
| Antarkartu | `--ct-s5` |
| Antarbagian halaman | `--ct-s8` |
| Tepi halaman di layar lebar | 120px |
| Tepi halaman di ponsel | `--ct-s4` |

### CSS komponen

```css
/* ---------- tombol ---------- */
.ct-tombol {
  display:inline-flex; align-items:center; justify-content:center; gap:var(--ct-s2);
  height:48px; padding:0 var(--ct-s5); border-radius:var(--ct-r-ctrl);
  font-weight:600; font-size:15px; border:1px solid transparent; cursor:pointer;
  transition:filter .15s ease;
}
.ct-tombol--utama    { background:linear-gradient(90deg,var(--ct-primary),var(--ct-accent)); color:var(--ct-bg); }
.ct-tombol--sekunder { background:var(--ct-surface); border-color:var(--ct-border); color:var(--ct-text); }
.ct-tombol--hantu    { background:transparent; color:var(--ct-primary); padding:0 var(--ct-s3); }
.ct-tombol--bahaya   { background:var(--ct-danger); color:#fff; }
.ct-tombol:hover:not(:disabled) { filter:brightness(1.08); }
.ct-tombol:disabled  { opacity:.5; cursor:not-allowed; }
/* saat memuat: ukuran TIDAK berubah, hanya isinya */
.ct-tombol[aria-busy="true"] { pointer-events:none; }
@media (max-width:640px) { .ct-tombol { height:52px; width:100%; } }

/* ---------- kolom isian ---------- */
.ct-isian-grup { display:flex; flex-direction:column; gap:var(--ct-s2); }
.ct-label      { font-size:14px; color:var(--ct-text-muted); }
.ct-isian {
  height:48px; padding:0 var(--ct-s4); border-radius:var(--ct-r-ctrl);
  background:var(--ct-surface); border:1px solid var(--ct-border);
  color:var(--ct-text); font-family:inherit; font-size:15px; width:100%;
}
.ct-isian::placeholder { color:var(--ct-text-muted); opacity:.7; }
.ct-isian[aria-invalid="true"] { border-color:var(--ct-danger); }
.ct-galat { font-size:13px; color:var(--ct-danger); }     /* tepat di bawah kolomnya */
.ct-isian-satuan { position:relative; }
.ct-isian-satuan > span {
  position:absolute; right:var(--ct-s4); top:50%; transform:translateY(-50%);
  color:var(--ct-text-muted); font-size:14px; pointer-events:none;
}

/* ---------- kartu ---------- */
.ct-kartu {
  background:var(--ct-surface); border:1px solid var(--ct-border);
  border-radius:var(--ct-r-card); padding:var(--ct-s5);
}
.ct-kartu__judul { font-size:18px; font-weight:700; margin:0 0 var(--ct-s3); }

/* ---------- pelat ---------- */
.ct-pelat {
  display:inline-flex; align-items:center; gap:var(--ct-s1);
  padding:2px var(--ct-s3); border-radius:var(--ct-r-pill);
  font-size:12px; font-weight:500; border:1px solid var(--ct-border);
}
.ct-pelat--aman       { color:var(--ct-primary); }
.ct-pelat--hampir     { color:var(--ct-warning); }
.ct-pelat--terlampaui { color:var(--ct-danger); }

/* ---------- tabel ---------- */
.ct-tabel { width:100%; border-collapse:collapse; }
.ct-tabel th {
  text-align:left; font-size:12px; font-weight:600; letter-spacing:.04em;
  color:var(--ct-text-muted); padding:var(--ct-s3) var(--ct-s4);
  border-bottom:1px solid var(--ct-border);
}
.ct-tabel td { padding:var(--ct-s4); border-bottom:1px solid var(--ct-border); }
.ct-tabel .angka { text-align:right; font-variant-numeric:tabular-nums; }
/* di ponsel tabel menjadi kartu, TIDAK digeser mendatar */
@media (max-width:640px) {
  .ct-tabel, .ct-tabel tbody, .ct-tabel tr, .ct-tabel td { display:block; width:100%; }
  .ct-tabel thead { display:none; }
  .ct-tabel tr { border:1px solid var(--ct-border); border-radius:var(--ct-r-card);
                 margin-bottom:var(--ct-s3); padding:var(--ct-s3); }
  .ct-tabel td { border:0; display:flex; justify-content:space-between; }
  .ct-tabel td::before { content:attr(data-label); color:var(--ct-text-muted); }
}

/* ---------- kerangka memuat ---------- */
/* ukurannya WAJIB sama dengan isi aslinya supaya halaman tidak melompat */
.ct-kerangka {
  background:linear-gradient(90deg,var(--ct-surface),var(--ct-surface-raised),var(--ct-surface));
  background-size:200% 100%; animation:ct-denyut 1.4s ease-in-out infinite;
  border-radius:var(--ct-r-ctrl);
}
@keyframes ct-denyut { 0%{background-position:200% 0} 100%{background-position:-200% 0} }

/* ---------- keadaan kosong ---------- */
.ct-kosong { text-align:center; padding:var(--ct-s8) var(--ct-s5); }
.ct-kosong__ikon  { color:var(--ct-text-muted); opacity:.6; margin-bottom:var(--ct-s4); }
.ct-kosong__teks  { color:var(--ct-text-muted); margin-bottom:var(--ct-s5); }

/* ---------- cincin kemajuan (target) ---------- */
.ct-cincin { --nilai:0; width:240px; aspect-ratio:1; border-radius:50%;
  background:conic-gradient(var(--ct-warna) calc(var(--nilai)*1%), var(--ct-border) 0);
  display:grid; place-items:center; }
.ct-cincin::after { content:''; width:76%; aspect-ratio:1; border-radius:50%;
  background:var(--ct-surface); grid-area:1/1; }
.ct-cincin__isi { grid-area:1/1; z-index:1; text-align:center; }
@media (max-width:1024px){ .ct-cincin{width:180px} }
@media (max-width:640px) { .ct-cincin{width:140px} }

/* ---------- batang kemajuan ---------- */
.ct-kemajuan { height:8px; background:var(--ct-border); border-radius:var(--ct-r-pill); overflow:hidden; }
.ct-kemajuan__isi { height:100%; background:var(--ct-primary); border-radius:inherit; }

/* ---------- tabel pendamping grafik (untuk pembaca layar) ---------- */
.ct-tabel-tersembunyi {
  position:absolute; width:1px; height:1px; overflow:hidden;
  clip:rect(0 0 0 0); white-space:nowrap;
}
```

### Komponen Blade bersama

Dibuat **sekali** oleh Hadi selaku Front-End Lead pada minggu pertama Sprint 1,
sebelum siapa pun mulai membuat halaman. Letaknya `resources/views/components/`.

| Komponen | Atribut | Catatan |
|---|---|---|
| `<x-tombol>` | `varian` (utama, sekunder, hantu, bahaya), `memuat` | Ukuran tidak berubah saat memuat |
| `<x-isian>` | `label`, `nama`, `satuan`, `galat` | Label selalu di atas, bukan teks bayangan |
| `<x-kartu>` | `judul` | |
| `<x-tabel>` | `kepala` | Otomatis jadi kartu di 640px |
| `<x-pelat>` | `varian` | Selalu berisi tulisan, bukan warna saja |
| `<x-modal>` | `judul`, `bahaya` | Menahan fokus, tutup dengan Esc |
| `<x-panel-geser>` | `judul`, `lebar` | Untuk formulir, daftar di belakang tetap terlihat |
| `<x-notifikasi>` | `jenis` | Kanan atas, hilang 4 detik, maksimal satu |
| `<x-kosong>` | `ikon`, `pesan`, `aksi` | Wajib untuk setiap daftar, tabel, dan grafik |
| `<x-kerangka>` | `jenis` (teks, kartu, tabel, grafik, angka) | Seukuran isi aslinya |
| `<x-tab>` | `item`, `aktif` | Dipindah dengan tombol panah |
| `<x-kartu-statistik>` | `label`, `angka`, `satuan` | |

### Empat keadaan yang wajib ada di setiap layar

| Keadaan | Aturan |
|---|---|
| **Kosong** | Ikon atau ilustrasi, satu kalimat yang menjelaskan kenapa kosong dan apa untungnya diisi, satu tombol menuju aksi pengisinya. Jangan pernah menulis "Data tidak ditemukan". |
| **Memuat** | Kerangka abu-abu seukuran isi aslinya, bukan lingkaran berputar di tengah halaman. Tiap bagian memuat sendiri-sendiri. |
| **Galat** | Galat satu bagian hanya merusak bagian itu. Selalu ada tombol "Coba lagi". Galat formulir muncul tepat di bawah kolomnya, bukan dikumpulkan di atas. |
| **Berhasil** | Umpan balik yang terlihat: notifikasi, baris baru yang disorot singkat, atau angka yang berubah. |

### Tata letak dan navigasi

| Kerangka | Dipakai untuk | Isi |
|---|---|---|
| Publik | Landing, kalkulator, edukasi, komunitas, masuk, daftar | Navbar pelat mengambang, isi di tengah maksimal `--ct-max`, footer empat kolom |
| Aplikasi | Seluruh halaman setelah masuk | Sidebar kiri 240px, bilah atas 72px, isi di kanan |

Sidebar berisi delapan menu berurutan: Dashboard, Catat Aktivitas, Riwayat,
Target, Tantangan, Papan Peringkat, Edukasi, Profil. Menu admin menjadi kelompok
terpisah di bawah, hanya bagi yang berperan administrator. Halaman yang sedang
dibuka ditandai garis warna utama di sisi kiri **dan** teks lebih terang, dua
penanda, bukan satu.

| Lebar | Perilaku |
|---|---|
| 1440px ke atas | Tata letak penuh, sidebar terbuka |
| 1024px | Isi menyempit, sidebar tetap terbuka |
| 768px | Sidebar menyusut jadi ikon saja |
| 375px | Sidebar jadi menu bawah lima ikon, isi satu kolom, aksi utama menempel di bawah layar |

### Aturan penulisan teks antarmuka

Seluruh teks berbahasa Indonesia, tanpa campuran.

| Jangan tulis | Tulis |
|---|---|
| Submit | Simpan |
| Delete | Hapus |
| Loading... | Memuat... |
| Data tidak valid | Jumlah harus lebih besar dari nol |
| Error 500 | Gagal memuat. Coba lagi. |
| Record berhasil di-create | Catatan tersimpan |
| Emission factor | Faktor emisi |

- Sapa pengguna dengan "kamu", bukan "Anda".
- Tombol memakai kata kerja yang menyebut hasilnya: "Simpan Perubahan", bukan "OK".
- Angka: koma untuk desimal, titik untuk ribuan — `1.840` dan `0,681`.
- Satuan emisi selalu `kg CO2e`, dengan spasi.
- Tanggal `26 Oktober 2026`, bukan `2026-10-26`, kecuali di tabel sempit.
- Tanpa tanda seru, kecuali modal perayaan lencana.

### Delapan aturan aksesibilitas yang wajib

1. Setiap kolom isian punya `label` terhubung lewat `for` dan `id`.
2. Seluruh alur selesai hanya dengan papan ketik, termasuk modal dan panel geser.
3. Bingkai fokus terlihat jelas; `--ct-ring` tidak boleh dihilangkan.
4. Setiap gambar punya teks alternatif; gambar hiasan diberi `alt=""`.
5. Setiap grafik didampingi tabel angka `.ct-tabel-tersembunyi`.
6. Angka yang berubah tanpa muat ulang memakai `aria-live="polite"`.
7. Animasi mati saat `prefers-reduced-motion` aktif.
8. Kontras teks minimal 4,5 banding 1; warna tidak pernah jadi satu-satunya pembeda.

---

## 5. Urutan Pengerjaan

| Sprint | Minggu | Yang dikerjakan |
|---|---|---|
| Sprint 1 | Week 7–10 | Persiapan dan dukungan modul lain |
| Sprint 2 | Week 11–15 | PBI-13, PBI-14, PBI-15 |

---

## 6. Catatan Khusus

- Modul ini menulis ke point_logs. Sepakati bentuk kolom reason bersama Rosi sebelum mulai,
  karena papan peringkat menyaring berdasarkan kolom itu.
- PBI-15 adalah yang terberat di modul ini. Dahulukan PBI-13 dan PBI-14 supaya ada data
  untuk diuji.
- Seluruh pemberian poin lewat satu kelas Service, jangan menulis ke point_logs dari banyak
  tempat.

### Riwayat penggabungan dan tinjauan kode

| PR | Isi | Status |
|---|---|---|
| #11, #25 | PBI-13, PBI-14, PBI-15 versi pertama | Digabung ke `main` |
| #28 | 5 commit perbaikan hasil tinjauan: `3db7c4a`, `9a9aa91`, `fc0f139`, `886c7c6`, `12d1fe3` | Digabung ke `main` |

**Tes browser:** `tests/Browser/GamifikasiTest015.php`, 17 tes Dusk (alur utama ketiga PBI, laporan dampak dari tab Berakhir ke halaman peserta,
medali rakitan dengan pratinjau langsung, memakai lalu melepas bingkai,
animasi tahap lencana yang muncul sekali, pratinjau tahap admin, lencana bermusim di tabel admin,
perpanjang musim yang selesai lalu tab Draf dibuka dengan tombol panah, responsif tiga lebar, dan papan ketik). Jalankan dengan `npm run build` lalu
`php artisan dusk tests/Browser/GamifikasiTest015.php`. Path-nya wajib ditulis: suite Dusk hanya
mengambil berkas berakhiran `Test.php`, sedangkan berkas ini berakhiran `015`, jadi
`php artisan dusk` tanpa path melewatinya.

**Masih terbuka:** jenis lencana `penurunan_emisi`, menunggu definisi dari PM.

**Setelah menarik `main`:** jalankan `php artisan migrate`, karena ada dua migrasi perbaikan
(`2026_12_04_000001` dan `2026_12_04_000002`) dan tiga migrasi lencana
(`2026_12_05_000001` tahapan, `2026_12_05_000002` musim, `2026_12_05_000003` medali dan bingkai).

---

## 7. Sebelum Mengajukan Permintaan Gabung

- [x] Seluruh kriteria selesai pada setiap PBI sudah tercentang
- [ ] Keempat keadaan layar sudah dibuat untuk setiap halaman: kosong, memuat, galat, dan berhasil
- [x] Sudah dicoba pada lebar 1440px, 768px, dan 375px (tes Dusk `test_tampilan_responsif_di_tiga_lebar`)
- [x] Seluruh alur dapat diselesaikan hanya dengan papan ketik (tes Dusk modal mundur dan tab admin)
- [ ] Seluruh teks antarmuka berbahasa Indonesia dan tanpa istilah teknis
- [x] Nama berkas sudah berakhiran `015` dan nama kelas di dalamnya cocok
- [x] Setiap model sudah menyebut `protected $table`
- [x] Migration dapat dijalankan dari nol tanpa galat (`migrate:fresh --seed`)
- [x] Tidak ada perubahan pada tabel milik anggota lain
- [x] Feature test untuk setiap PBI sudah lulus (90 tes)
- [ ] Sudah diuji Renaya selaku Quality Assurance
- [x] Sudah ditinjau Alvin selaku pemegang cabang utama (PR #25 dan #28)

