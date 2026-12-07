// ============================================================================
// Laporan Re-engineering Perangkat Lunak — OpenBiblio EPL
// Format: Typst (https://typst.app)
// Kompilasi: typst compile docs/LAPORAN_REENGINEERING.typ
// ============================================================================

#set document(
  title: "Laporan Re-engineering Perangkat Lunak: OpenBiblio EPL",
  author: "Tim Admin & Bibliography Management",
)

#set page(
  paper: "a4",
  margin: (top: 2.5cm, bottom: 2.5cm, left: 3cm, right: 2.5cm),
)

#set text(
  font: ("Times New Roman", "Liberation Serif", "New Computer Modern"),
  size: 11pt,
  lang: "id",
)

#set par(
  justify: true,
  leading: 0.75em,
  spacing: 1.1em,
)

#set heading(numbering: "1.1")

#show heading.where(level: 1): it => {
  pagebreak(weak: true)
  v(0.6em)
  block(
    width: 100%,
    below: 1em,
    stroke: (bottom: 0.8pt + luma(140)),
    inset: (bottom: 6pt),
    text(size: 14pt, weight: "bold")[
      #if it.numbering != none [BAB #counter(heading).display() — ]#it.body
    ],
  )
}

#show heading.where(level: 2): it => {
  v(0.5em)
  text(size: 12pt, weight: "bold")[#counter(heading).display() #it.body]
  v(0.2em)
}

#show heading.where(level: 3): it => {
  v(0.3em)
  text(size: 11pt, weight: "bold", style: "italic")[#counter(heading).display() #it.body]
}

#show raw.where(block: true): it => block(
  width: 100%,
  fill: luma(245),
  stroke: 0.5pt + luma(200),
  inset: 8pt,
  radius: 3pt,
  text(size: 9pt, it),
)

#let placeholder-box(caption) = block(
  width: 100%,
  height: 4.2cm,
  fill: luma(248),
  stroke: (paint: luma(160), dash: "dashed"),
  radius: 4pt,
  align(center + horizon)[
    #text(fill: luma(100), style: "italic")[[Sisipkan Gambar / Screenshot: #caption]]
  ],
)

// ============================================================================
// HALAMAN SAMPUL (COVER)
// ============================================================================
#align(center)[
  #v(1.2cm)
  #text(size: 13pt, weight: "bold")[LAPORAN PROYEK MATA KULIAH]
  #v(0.3cm)
  #text(size: 16pt, weight: "bold")[EVOLUSI PERANGKAT LUNAK (RE-ENGINEERING)]
  #v(1.2cm)

  #text(size: 18pt, weight: "bold")[
    Re-engineering Sistem Otomasi Perpustakaan\
    OpenBiblio EPL pada Modul Admin & Bibliography Management
  ]
  #v(0.4cm)
  #text(size: 11pt, style: "italic")[
    Studi Kasus: Genre Management, Top-Rated Recommendation Management,\
    Admin Management, dan Refaktorisasi Admin Authentication
  ]

  #v(2.2cm)
  #text(weight: "bold")[Disusun Oleh:]
  #v(0.4cm)
  #table(
    columns: (auto, 1fr, auto),
    inset: 7pt,
    stroke: 0.5pt + luma(180),
    align: (center, left, left),
    [*No*], [*Nama / NRP*], [*Tanggung Jawab*],
    [1], [Maleka Ghaniya — `[Isi NRP]`], [Bagian A: Bibliography Management],
    [2], [`[Nama Anggota 2]` — `[Isi NRP]`], [Bagian B: Admin Management],
    [3], [`[Nama Anggota 3]` — `[Isi NRP]`], [Bagian C: Admin Authentication],
  )

  #v(1fr)
  #text(size: 12pt, weight: "bold")[
    DEPARTEMEN TEKNIK INFORMATIKA\
    `[NAMA FAKULTAS / UNIVERSITAS]`\
    2026
  ]
]

#pagebreak()

// ============================================================================
// DAFTAR ISI
// ============================================================================
#set page(
  numbering: "i",
  footer: context align(center)[#counter(page).display("i")],
)
#counter(page).update(1)

#outline(
  title: text(size: 14pt, weight: "bold")[Daftar Isi],
  indent: auto,
  depth: 3,
)

#pagebreak()

// Mulai penomoran halaman isi (1, 2, 3, ...)
#set page(
  numbering: "1",
  header: context [
    #set text(size: 9pt, fill: luma(120))
    Laporan Re-engineering — OpenBiblio EPL
    #h(1fr)
    Admin & Bibliography Management
    #line(length: 100%, stroke: 0.4pt + luma(200))
  ],
  footer: context align(center)[#text(size: 9pt)[#counter(page).display("1")]],
)
#counter(page).update(1)

// ============================================================================
// BAB 1: PENDAHULUAN
// ============================================================================
= Pendahuluan

== Latar Belakang
OpenBiblio (`v0.8.2a`) merupakan sistem otomasi perpustakaan sumber terbuka berbasis PHP dan MySQL/MariaDB. Meskipun fungsional untuk kebutuhan dasar sirkulasi dan katalogisasi, basis kode (*codebase*) OpenBiblio masih membawa banyak warisan arsitektur lama (*legacy system*), seperti logika prosedural yang bercampur langsung dengan tampilan HTML, penggunaan tabel `MyISAM` tanpa normalisasi genre, duplikasi kode pada mekanisme autentikasi serta reset kata sandi, dan ketiadaan fitur manajemen administrasi modern.

Melalui pendekatan *Software Re-engineering*, sistem OpenBiblio dievolusikan menjadi **OpenBiblio EPL** dengan meningkatkan *maintainability*, keamanan (*prepared statements* dan proteksi CSRF), konsistensi antarmuka, serta menambahkan fungsionalitas baru di sisi pustakawan (*Admin Side*) dan katalog publik (*OPAC*) tanpa merusak fitur bawaan.

== Rumusan Masalah dan Tujuan
Tujuan utama kegiatan *re-engineering* ini adalah:
1. Mengidentifikasi *code smells*, *technical debt*, dan keterbatasan struktur data pada OpenBiblio legacy melalui *reverse engineering*.
2. Melakukan *data restructuring* dan *code restructuring* dengan pola pemisahan layer (*Repository–Service–View*) serta komponen antarmuka bersama.
3. Melakukan *forward engineering* pada modul **Bibliography Management** dan **Admin Management**, serta *refactoring* penuh pada modul **Admin Authentication**.
4. Memastikan integrasi lintas modul berjalan mulus tanpa regresi terhadap fitur bawaan OpenBiblio pada PHP 8.2.

== Ruang Lingkup dan Pembagian Tugas
Berdasarkan dokumen pembagian tugas (`docs/TASK_DISTRIBUTION.md`), lingkup pengembangan dibagi menjadi tiga bagian utama:

#figure(
  table(
    columns: (auto, 1.2fr, 1.5fr, 1fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*Bagian*], [*Modul*], [*Fitur Utama*], [*Area Kode*],
    [A], [Bibliography Management], [Genre Management; Top-Rated Recommendation Management], [`catalog/`, `classes/Biblio*`, `opac/`],
    [B], [Admin Management], [Book Request Management; Review Moderation; Admin Feedback Dashboard; Search Analytics Dashboard], [`admin/`, `classes/admin/`, `functions/`],
    [C], [Admin Authentication], [Clean Up Staff Login; Shared Password Reset Token Helper; Unified Password Reset Workflow], [`shared/`, `admin/staff_*`, `circ/mbr_*`, `classes/`],
  ),
  caption: [Pembagian Tugas Re-engineering OpenBiblio EPL],
)

// ============================================================================
// BAB 2: ANALISIS SISTEM LEGACY (INVENTORY & REVERSE ENGINEERING)
// ============================================================================
= Analisis Sistem Legacy

== Inventarisasi Aset Sistem (*Inventory Analysis*)
Sistem awal berjalan pada lingkungan PHP 8.2, MariaDB 10.4, dan antarmuka AdminLTE. Struktur direktori utama terdiri atas `catalog/` (katalogisasi), `admin/` (administrasi sistem), `circ/` (sirkulasi & anggota), `opac/` (katalog publik), `shared/` (komponen bersama & autentikasi), `classes/` (akses basis data dan entitas), serta `locale/` (multibahasa `en` dan `de`).

== Temuan *Reverse Engineering* dan *Technical Debt*
Hasil analisis kode sumber dan skema basis data legacy menemukan beberapa permasalahan utama:

1. **Keterbatasan Domain Bibliografi (Bagian A):**
   - Tabel `biblio` hanya menyimpan subjek dalam lima kolom teks bebas (`topic1`–`topic5`), sehingga menyulitkan pengelompokan dan penjelajahan katalog berdasarkan genre yang konsisten.
   - Belum ada mekanisme rekomendasi buku otomatis berbasis penilaian pembaca maupun rekomendasi buku serupa per genre pada OPAC.
   - Ditemukan bug warisan PHP 4 berupa *short open tag* (`<?` pada `shared/biblio_view.php`) yang menyebabkan sebagian tautan aksi staf tidak ter-render saat `short_open_tag = Off` pada PHP 8.2.
2. **Ketiadaan Fitur Administrasi Modern (Bagian B):**
   - Pustakawan belum memiliki modul khusus untuk mengelola permintaan pengadaan buku, memoderasi ulasan anggota, memantau umpan balik layanan, maupun menganalisis tren pencarian katalog.
3. **Duplikasi Kode dan Bug Autentikasi (Bagian C):**
   - Pada `shared/login.php`, terdapat bug logika validasi di mana `$error_found = true` saat `username` kosong langsung tertimpa kembali oleh `$error_found = false`.
   - Fungsi pembuatan token dan URL reset kata sandi (`random_string()` dan `createURLPwdCode()`) terduplikasi identik (*copy-paste*) antara `classes/Staff.php` dan `classes/Member.php`, termasuk pemanggilan fungsi usang `mcrypt_create_iv`.
   - Alur reset kata sandi staf (`admin/staff_pwd_*`) dan anggota (`circ/mbr_pwd_reset*`, `opac/mbr_pwd_*`) memiliki logika yang nyaris kembar namun terpisah.

// ============================================================================
// BAB 3: STRATEGI DAN PERANCANGAN RE-ENGINEERING
// ============================================================================
= Strategi dan Perancangan Re-engineering

== Strategi *Data Restructuring*
Karena tabel legacy OpenBiblio (`biblio`, `member`, `staff`) menggunakan engine `MyISAM`, seluruh tabel baru dirancang menggunakan `InnoDB` (`utf8mb4`) dengan indeks eksplisit dan dokumentasi kontrak data (`docs/BIBLIOGRAPHY_DATA_CONTRACT.md` dan `docs/ADMIN_DATA_CONTRACT.md`) agar kompatibel dengan instalasi baru (`install/0.8.1/sql/`) maupun migrasi basis data eksisting (`install/bibliography_management/` dan `install/admin_management/`).

#figure(
  table(
    columns: (1.2fr, 0.8fr, 2fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*Nama Tabel*], [*Pemilik*], [*Fungsi Utama*],
    [`genre`], [Bagian A], [Master data genre (`code`, `name`, `sort_order`, `active_flg`).],
    [`biblio_genre`], [Bagian A], [Relasi *many-to-many* antara `biblio.bibid` dan `genre.genre_id`.],
    [`recommendation_settings`], [Bagian A], [Konfigurasi ambang rekomendasi (`min_rating`, `min_reviews`, `max_items`).],
    [`biblio_recommendation`], [Bagian A], [Menyimpan pengecualian (*exclude*) buku oleh staf dari daftar Top-Rated.],
    [`book_request`], [Bagian B], [Permintaan pengadaan buku dari anggota maupun tamu.],
    [`review`], [Bagian B], [Ulasan dan rating anggota (1–5) dengan status moderasi `pending`/`approved`/`rejected`.],
    [`feedback`], [Bagian B], [Pertanyaan, rating pengalaman, dan masukan fasilitas perpustakaan.],
    [`search_log`], [Bagian B], [Catatan pencarian OPAC dan staf untuk analitik pencarian.],
  ),
  caption: [Daftar Tabel Baru Hasil *Data Restructuring*],
)

== Strategi *Code Restructuring* dan *Forward Engineering*
- **Pemisahan Layer (*Repository–Service–View*):** Akses basis data modul baru menggunakan *prepared statements* (`classes/BiblioDb.php` dan `classes/admin/AdminDb.php`) untuk mencegah SQL injection tanpa mengubah perilaku class `Query` legacy.
- **Keamanan Form:** Seluruh aksi perubahan data (`POST`) dilindungi token CSRF per sesi (`classes/BiblioCsrf.php` dan `classes/admin/Csrf.php`) serta *output escaping* `H()`.
- **Penyelarasan UI Terpusat:** Komponen visual (*AdminLTE status badge*, *filter bar*, *flash message*, dan *striped table*) disatukan di `shared/mgmt_ui.php` sehingga modul Bagian A dan B memiliki tampilan yang seragam.
- **Isolasi Lokalisasi:** Seluruh teks multibahasa (`en` dan `de`) ditempatkan di file domain terpisah (`locale/*/bibliography_management.php`, `admin_*.php`) guna mencegah konflik *merge*.
- **Integrasi Lintas Modul:** Modul *Recommendation Management* (Bagian A) mengambil sumber peringkat langsung dari ulasan berstatus `approved` pada tabel `review` yang dimoderasi oleh *Review Moderation* (Bagian B).

#figure(
  placeholder-box("Diagram Arsitektur Layer & ERD Tabel Baru OpenBiblio EPL"),
  caption: [Perancangan Arsitektur dan Skema Relasi Basis Data],
)

// ============================================================================
// BAB 4: IMPLEMENTASI HASIL RE-ENGINEERING
// ============================================================================
= Implementasi Hasil Re-engineering

== Bagian A: Bibliography Management
=== Genre Management
Fitur ini menambahkan pengelolaan master genre secara penuh di tab *Cataloging* (`catalog/genre_list.php`, `genre_new_form.php`, `genre_edit_form.php`, `genre_del_confirm.php`, `genre_books.php`) yang didukung `BiblioGenreRepository` dan `BiblioGenreService`. Integrasi ke data bibliografi dilakukan dengan memperluas `classes/Biblio.php` (`getGenreIds()`, `setGenreIds()`) dan `classes/BiblioQuery.php` (muat otomatis saat `doQuery`, sinkronisasi saat `insert`/`update`, serta pembersihan relasi saat `delete`), serta menampilkan pilihan multi-checkbox genre di `catalog/biblio_fields.php`.

=== Top-Rated Recommendation Management & OPAC
Rekomendasi buku pada OPAC dibangkitkan secara otomatis dari rata-rata rating tertinggi ulasan berstatus `approved` pada tabel `review`. Pustakawan dapat mengatur ambang batas (`min_rating`, `min_reviews`, `max_items`) serta melakukan *Exclude* atau *Restore* buku tertentu melalui `catalog/recommendation_list.php`. Pada sisi pengunjung, hasil rekomendasi dan penjelajahan per genre ditampilkan melalui widget beranda (`opac/recommendations_widget.php`), halaman `opac/recommendations.php`, serta bagian *Top Rated* dan *Similar Books by Genre* pada `shared/biblio_view.php`.

#figure(
  placeholder-box("Screenshot Halaman Genre Management & Top-Rated Recommendation Management"),
  caption: [Implementasi Bagian A pada Sisi Staf dan OPAC],
)

== Bagian B: Admin Management
Empat fitur administrasi baru diimplementasikan di direktori `admin/` dan `classes/admin/`:
1. **Book Request Management (`admin/book_request_list.php`):** Pengelolaan status permintaan buku (`new` -> `ordered` -> `fulfilled`/`rejected`) disertai catatan staf.
2. **Review Moderation (`admin/review_list.php`):** Antrean moderasi ulasan anggota dengan aksi *Approve* dan *Reject*; ulasan yang disetujui langsung memengaruhi daftar *Top-Rated Recommendations* di OPAC.
3. **Admin Feedback Dashboard (`admin/feedback_list.php`):** Ringkasan metrik dan pengelolaan balasan untuk tipe `question`, `experience`, dan `facility`.
4. **Search Analytics Dashboard (`admin/search_analytics.php`):** Visualisasi total pencarian (OPAC vs staf), *top search terms*, pencarian tanpa hasil (*zero results*), distribusi tipe pencarian, dan tren harian, disertai helper `functions/searchLogFuncs.php`.

#figure(
  placeholder-box("Screenshot Halaman Book Request, Review Moderation, Feedback, & Search Analytics"),
  caption: [Implementasi Bagian B — Admin Management],
)

== Bagian C: Admin Authentication (*Refactoring*)
1. **Clean Up Staff Login (`shared/login.php`):** Memperbaiki bug tertimpanya status error saat username kosong serta merapikan alur validasi kredensial, migrasi hash MD5, dan *lockout timeout*.
2. **Shared Password Reset Token Helper (`classes/PwdResetToken.php`):** Menghilangkan duplikasi kode pembuatan token acak aman dan pembangkitan URL reset kata sandi dari `Staff.php` dan `Member.php`.
3. **Unified Password Reset Workflow (`classes/PwdResetWorkflow.php` & `shared/pwd_newset.php`):** Menyatukan alur lupa dan pengaturan ulang kata sandi antara staf (`admin/staff_pwd_*`) dan anggota (`circ/mbr_pwd_reset*`, `opac/mbr_pwd_*`).

```php
// Contoh ringkas pengurangan duplikasi pada Bagian C:
// Sebelum: random_string() dan createURLPwdCode() disalin di Staff.php & Member.php
// Sesudah: didelegasikan ke satu helper bersama PwdResetToken & PwdResetWorkflow
```

== Integrasi Branch dan Penyelarasan UI
Seluruh branch tim (`feature/bibliography-management`, `feature/admin-management`, dan `reengineering/bagian-c`) digabungkan menggunakan Git dengan hasil **0 konflik merge**, dan seluruh halaman manajemen diseragamkan tampilannya melalui `shared/mgmt_ui.php`.

// ============================================================================
// BAB 5: PENGUJIAN DAN EVALUASI
// ============================================================================
= Pengujian dan Evaluasi

== Pengujian Fungsional (*Black-Box Testing*)
Pengujian dilakukan terhadap seluruh alur utama, validasi negatif, serta integrasi lintas modul pada lingkungan lokal (`PHP 8.2` + `MariaDB 10.4`).

#figure(
  table(
    columns: (auto, 1fr, 1.4fr, 1.2fr, auto),
    inset: 5.5pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*ID*], [*Fitur*], [*Skenario Uji*], [*Hasil yang Diharapkan*], [*Status*],
    [TC-01], [Genre CRUD], [Tambah genre tanpa mengisi slug `code`], [Slug otomatis terbentuk & tampil di daftar], [PASS],
    [TC-02], [Biblio–Genre], [Ubah pilihan genre di `biblio_edit.php`], [Relasi `biblio_genre` tersimpan & tampil di `biblio_view.php`], [PASS],
    [TC-03], [Top-Rated Config], [Ubah `min_rating` menjadi `4.5` & simpan], [Buku rating `< 4.5` berstatus *Below Threshold* & hilang dari OPAC], [PASS],
    [TC-04], [Exclude / Restore], [Klik *Exclude* pada buku rating tertinggi], [Buku tidak tampil di OPAC; kembali tampil saat *Restore*], [PASS],
    [TC-05], [Integrasi B -> A], [*Approve* ulasan *pending* di Review Moderation], [Buku otomatis muncul / naik peringkat di OPAC Top-Rated], [PASS],
    [TC-06], [Book Request], [Ubah status `new` ke `ordered` + isi catatan], [Status & catatan tersimpan dengan badge warna sesuai], [PASS],
    [TC-07], [Feedback & Analytics], [Buka dashboard feedback & ganti periode 7/30/90 hari], [Ringkasan rating & statistik pencarian tampil akurat], [PASS],
    [TC-08], [Staff Login], [Submit login dengan username kosong], [Pesan error username wajib diisi tampil (bug lama teratasi)], [PASS],
    [TC-09], [Unified Pwd Reset], [Reset password staf & anggota dengan input tidak cocok], [Validasi menolak dan menampilkan pesan error seragam], [PASS],
  ),
  caption: [Hasil Pengujian Fungsional (*Black-Box Testing*)],
)

== Pengujian Regresi dan Evaluasi Kualitas (*Before vs After*)
Pemeriksaan sintaks (`php -l`) dan *smoke-render* terhadap seluruh halaman utama memastikan tidak ada error maupun warning PHP 8.2 pada fitur baru maupun fitur bawaan OpenBiblio.

#figure(
  table(
    columns: (1fr, 1.4fr, 1.5fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*Aspek Kualitas*], [*Sebelum Re-engineering*], [*Sesudah Re-engineering*],
    [Maintainability], [Logika bisnis bercampur di view; kode reset sandi terduplikasi], [Terpisah dalam *Repository–Service–View*; helper token & UI terpusat],
    [Keamanan], [Query string lama tanpa CSRF di modul baru; bug login kosong], [*Prepared statements*, validasi CSRF token, escaping `H()`, validasi login bersih],
    [Integrasi Data], [Topik teks bebas tanpa genre & tanpa fitur rekomendasi], [Master genre ternormalisasi & rekomendasi otomatis terhubung ke ulasan `approved`],
    [Evolvability], [Perubahan rentan bentrok antar-modul], [Migrasi SQL terpisah, cek `isSchemaReady()`, file *locale* terisolasi],
  ),
  caption: [Evaluasi Perbandingan Kualitas Sistem Sebelum dan Sesudah Re-engineering],
)

// ============================================================================
// BAB 6: PENUTUP
// ============================================================================
= Penutup

== Kesimpulan
Proses *re-engineering* pada **OpenBiblio EPL** berhasil memodernisasi dan memperluas sistem perpustakaan legacy pada tiga area utama: **Bibliography Management** (Genre & Top-Rated Recommendations), **Admin Management** (Book Requests, Review Moderation, Feedback, Search Analytics), dan **Admin Authentication** (pembersihan login serta penyatuan alur reset sandi). Penerapan arsitektur berlapis, kontrak data yang jelas, dan komponen UI bersama menghasilkan integrasi lintas modul yang bersih tanpa konflik serta bebas regresi.

== Saran Pengembangan Lanjutan
1. Migrasi menyeluruh tabel legacy `MyISAM` ke `InnoDB` agar integritas referensial dapat ditegakkan langsung melalui *foreign key* di level basis data.
2. Melengkapi antarmuka input anggota di sisi OPAC untuk pengiriman ulasan, permintaan buku, dan *feedback* secara langsung.
3. Menambahkan *automated unit & integration testing* berbasis PHPUnit dalam alur CI/CD repositori.

// ============================================================================
// LAMPIRAN
// ============================================================================
#pagebreak()
#heading(level: 1, numbering: none)[Lampiran]

- **Repositori GitHub:** `https://github.com/jahhaza/Openbiblio_EPL`
- **Branch Integrasi:** `feature/bibliography-management` (menggabungkan Bagian A, `feature/admin-management`, dan `reengineering/bagian-c`)
- **Dokumen Pendukung di Repositori:**
  - `docs/TASK_DISTRIBUTION.md` — Pembagian tugas tim.
  - `docs/BIBLIOGRAPHY_DATA_CONTRACT.md` — Kontrak skema Basis Data Bagian A.
  - `docs/ADMIN_DATA_CONTRACT.md` — Kontrak skema Basis Data Bagian B.
  - `docs/HANDOFF_MALEKA.md` — Dokumentasi handoff teknis & panduan QA Bagian A.
