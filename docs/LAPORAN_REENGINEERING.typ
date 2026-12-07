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
2. **Duplikasi Kode dan Bug Autentikasi (Bagian C):**
   - Pada `shared/login.php`, terdapat bug logika validasi di mana `$error_found = true` saat `username` kosong langsung tertimpa kembali oleh `$error_found = false`.
   - Fungsi pembuatan token dan URL reset kata sandi (`random_string()` dan `createURLPwdCode()`) terduplikasi identik (*copy-paste*) antara `classes/Staff.php` dan `classes/Member.php`, termasuk pemanggilan fungsi usang `mcrypt_create_iv`.
   - Alur reset kata sandi staf (`admin/staff_pwd_*`) dan anggota (`circ/mbr_pwd_reset*`, `opac/mbr_pwd_*`) memiliki logika yang nyaris kembar namun terpisah.

== Temuan pada Modul Admin (Bagian B)
Selain belum adanya modul untuk mengelola permintaan buku, memoderasi ulasan, memantau umpan balik, dan menganalisis pencarian, halaman admin legacy (misalnya `admin/collections_*.php` dan `admin/staff_*.php`) mengikuti pola *page script*: satu file PHP sekaligus menangani input, aturan bisnis, akses basis data, dan tampilan HTML. Pola ini membawa beberapa masalah yang dijadikan dasar perancangan modul Admin Management:

#figure(
  table(
    columns: (auto, 1.5fr, 1.4fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*No*], [*Temuan*], [*Bukti di Kode Legacy*],
    [1], [Aksi yang mengubah data dijalankan lewat `GET` tanpa proteksi CSRF; kata `csrf` tidak ditemukan di seluruh kode.], [`admin/staff_del.php` langsung menghapus staf berdasarkan parameter `UID` dari URL.],
    [2], [SQL dirakit dari string dengan format `%Q`/`%N`/`%!`, bukan *prepared statements*.], [`classes/Query.php`, fungsi `mkSQL()`.],
    [3], [Halaman error menampilkan SQL dan *backtrace* lengkap (termasuk argumen fungsi) kepada pengguna.], [`classes/FatalHandler.php`, fungsi `dbError()` dan `printBackTrace()`.],
    [4], [Kontrak error palsu: `errorOccurred()` selalu mengembalikan `false`, sehingga 152 pengecekan error di halaman tidak pernah berfungsi.], [`classes/Query.php`; contoh pemakaian di `admin/staff_new.php`.],
    [5], [Aturan bisnis, query, dan HTML bercampur dalam satu file sehingga sulit diuji dan diubah.], [`admin/collections_edit.php`.],
  ),
  caption: [Temuan *Reverse Engineering* pada Modul Admin Legacy],
)

Temuan nomor 4 juga terlihat langsung saat aplikasi dijalankan sebelum basis data dibuat: halaman menampilkan `Fatal error: Uncaught mysqli_sql_exception` lengkap dengan *stack trace*, bukan pesan error yang ramah bagi pengguna.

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

== Keputusan Desain Bagian B
Sebelum implementasi, struktur seluruh tabel Bagian B disepakati terlebih dahulu dalam `docs/ADMIN_DATA_CONTRACT.md`, karena tabel-tabel tersebut diisi dari sisi OPAC/pencarian dan dibaca dari sisi admin. Keputusan utama yang diambil:

#figure(
  table(
    columns: (1.3fr, 1fr, 1.6fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*Keputusan*], [*Alternatif*], [*Alasan*],
    [Kontrak data ditulis sebelum coding], [Langsung membuat tabel saat implementasi], [Memungkinkan Bagian B dan pemilik OPAC/pencarian bekerja paralel tanpa saling menunggu.],
    [Seluruh kode baru berada di file baru (`classes/admin/`, `admin/`, file *locale* per fitur)], [Mengubah `Query.php` atau `locale/*/admin.php`], [Menghindari konflik dengan anggota lain; satu-satunya file bersama yang diubah adalah `shared/sidebar.php` (penambahan menu).],
    [Pola *Page–Service–Repository* dengan `AdminDb`], [Pola *page script* legacy dengan `mkSQL()`], [Memisahkan aturan bisnis dari SQL dan HTML; *prepared statements* mencegah SQL injection secara struktural.],
    [Tabel baru memakai `InnoDB` dan `utf8mb4`], [`MyISAM` seperti tabel legacy], [Mendukung transaksi tanpa mengubah tabel lama.],
    [Satu tabel `feedback` dengan kolom `feedback_type`], [Tiga tabel terpisah], [Ketiga jenis umpan balik berstruktur hampir sama dan ditampilkan dalam satu dashboard.],
    [Ulasan dan umpan balik hanya dari anggota; nama/e-mail diambil lewat JOIN ke `member`], [Menyimpan nama/e-mail di setiap baris], [Menghindari duplikasi data anggota.],
    [Permintaan buku boleh dari tamu (`mbrid` boleh `NULL`)], [Hanya anggota], [Pengunjung tanpa akun tetap bisa mengusulkan pengadaan buku.],
    [Satu anggota boleh menulis lebih dari satu ulasan per buku], [*Unique key* pada `(bibid, mbrid)`], [Keputusan tim.],
    [Pertanyaan (*question*) wajib dibalas sebelum ditandai *handled*], [Boleh ditutup tanpa balasan], [Balasan staf adalah jawaban yang dilihat anggota di OPAC.],
    [Pencatatan pencarian melalui satu fungsi `logSearch()`], [Bagian B mengedit kode pencarian], [Pemilik `shared/biblio_search.php` cukup menambahkan satu pemanggilan fungsi.],
  ),
  caption: [Keputusan Desain Modul Admin Management],
)

== Arsitektur Berlapis Bagian B
Setiap fitur Bagian B mengikuti lapisan yang sama. Halaman hanya menangani input, pengecekan login dan CSRF, serta tampilan; aturan bisnis berada di *Service*; SQL hanya berada di *Repository*; sedangkan `AdminDb` mengelola koneksi, *prepared statements*, dan mengubah error basis data menjadi *exception*.

#figure(
  table(
    columns: (1fr, 1.6fr, 1.3fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*Lapisan*], [*Tanggung Jawab*], [*Tidak Boleh Berisi*],
    [Halaman (`admin/*.php`)], [Membaca input, `shared/logincheck.php`, cek token CSRF, memanggil *Service*, menampilkan HTML, *Post/Redirect/Get*], [SQL, aturan bisnis],
    [*Service* (`classes/admin/*Service.php`)], [Siklus status, validasi, nilai bawaan], [SQL, HTML],
    [*Repository* (`classes/admin/*Repository.php`)], [Query ke satu tabel beserta JOIN yang diperlukan], [Aturan bisnis, HTML],
    [`AdminDb`], [Koneksi `mysqli`, *prepared statements*, error sebagai *exception*], [Logika fitur],
    [`Csrf`], [Token per sesi, dibandingkan dengan `hash_equals()`], [—],
  ),
  caption: [Pembagian Tanggung Jawab Lapisan pada Bagian B],
)

#figure(
  placeholder-box("Diagram Arsitektur Lama (Page Script) vs Baru (Page–Service–Repository–AdminDb) Bagian B"),
  caption: [Perbandingan Arsitektur Modul Admin Sebelum dan Sesudah Re-engineering],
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
Empat fitur administrasi baru diimplementasikan sebagai *forward engineering* dengan arsitektur pada BAB 3. Komponen yang dibuat:

#figure(
  table(
    columns: (1fr, 2fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*Komponen*], [*File*],
    [Infrastruktur bersama], [`classes/admin/AdminDb.php`, `classes/admin/Csrf.php`],
    [Book Request Management], [`BookRequestRepository.php`, `BookRequestService.php`; `admin/book_request_list.php`, `book_request_edit_form.php`, `book_request_edit.php`],
    [Review Moderation], [`ReviewRepository.php`, `ReviewService.php`; `admin/review_list.php`, `review_moderate.php`],
    [Admin Feedback Dashboard], [`FeedbackRepository.php`, `FeedbackService.php`; `admin/feedback_list.php`, `feedback_edit_form.php`, `feedback_edit.php`],
    [Search Analytics Dashboard], [`SearchLogRepository.php`, `SearchAnalyticsService.php`; `functions/searchLogFuncs.php`; `admin/search_analytics.php`],
    [Skema basis data], [`install/0.8.1/sql/` (`book_request.sql`, `review.sql`, `feedback.sql`, `search_log.sql`) untuk instalasi baru; `install/admin_management/001`–`008` untuk basis data yang sudah ada beserta data contoh],
    [Teks antarmuka (`en`, `de`)], [`locale/*/admin_book_request.php`, `admin_review.php`, `admin_feedback.php`, `admin_search_analytics.php`],
    [Navigasi], [`shared/sidebar.php` (empat menu baru di bagian Admin)],
  ),
  caption: [Komponen Implementasi Bagian B],
)

Total: 10 *class*, 9 halaman, 1 file fungsi, 8 file *locale*, 12 file SQL, dan 1 file legacy yang diubah.

=== Book Request Management
Halaman `admin/book_request_list.php` menampilkan permintaan buku terbaru beserta filter dan jumlah per status. Pada halaman detail, staf mengubah status dan menulis catatan. Aturan perpindahan status disimpan di konstanta `BookRequestService::TRANSITIONS`:

#figure(
  table(
    columns: (1fr, 2fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*Status Saat Ini*], [*Status Berikutnya yang Diizinkan*],
    [`new`], [`ordered`, `rejected`],
    [`ordered`], [`fulfilled`, `rejected`],
    [`rejected`, `fulfilled`], [Final; hanya catatan staf yang masih bisa diubah],
  ),
  caption: [Siklus Status Book Request],
)

=== Review Moderation
Halaman `admin/review_list.php` terbuka pada antrean `pending` dan menampilkan judul buku, nama anggota, rating, serta isi ulasan. Tombol *Approve* dan *Reject* berada langsung pada setiap baris sebagai form `POST` dengan token CSRF, diproses oleh `admin/review_moderate.php`. Aturan aksi disimpan di `ReviewService::ACTIONS`:

#figure(
  table(
    columns: (1fr, 1.4fr, 1fr),
    inset: 6pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*Aksi*], [*Dari Status*], [*Menjadi*],
    [*Approve*], [`pending`, `rejected` (memulihkan)], [`approved`],
    [*Reject*], [`pending`, `approved` (menyembunyikan)], [`rejected`],
  ),
  caption: [Aturan Moderasi Ulasan],
)

OPAC hanya menampilkan ulasan berstatus `approved`.

=== Admin Feedback Dashboard
Halaman `admin/feedback_list.php` menampilkan ringkasan per jenis (*Ask a Librarian*, *Library Experience*, *Facility Feedback*): jumlah yang masih `open`, total, dan rata-rata rating untuk jenis yang memiliki rating. Di bawahnya terdapat daftar dengan filter jenis dan status. Pada halaman detail, staf menulis balasan (`staff_reply`) dan menandai umpan balik sebagai `handled`. `FeedbackService::save()` menolak penandaan `handled` untuk jenis `question` yang belum memiliki balasan.

=== Search Analytics Dashboard
Halaman `admin/search_analytics.php` menyediakan pilihan periode 7, 30, 90, dan 365 hari, dengan isi:
- ringkasan: total pencarian, asal OPAC atau staf, jumlah kata kunci berbeda, serta jumlah dan persentase pencarian tanpa hasil;
- sepuluh kata kunci terpopuler beserta rata-rata jumlah hasilnya;
- pencarian tanpa hasil, sebagai kandidat pengadaan buku;
- distribusi jenis pencarian dan jumlah pencarian per hari.

Data dicatat melalui `logSearch()` di `functions/searchLogFuncs.php`. Fungsi ini menormalkan teks pencarian (huruf kecil, spasi dirapikan, maksimal 255 karakter), tidak menyimpan ID anggota maupun staf, dan menangkap seluruh error sehingga kegagalan pencatatan tidak pernah menghentikan pencarian. Pemilik `shared/biblio_search.php` cukup menambahkan pemanggilan berikut setelah pencarian berhasil:

```php
# Admin Management: log new searches for the Search Analytics Dashboard
if (!isset($_POST["page"])) {
  require_once("../functions/searchLogFuncs.php");
  logSearch($searchText, $searchType, $tab == "opac" ? "opac" : "staff", $biblioQ->getRowCount());
}
```

Pengecekan `page` memastikan perpindahan halaman hasil atau perubahan urutan tidak tercatat sebagai pencarian baru.

=== Perbandingan Kode Sebelum dan Sesudah (Bagian B)
Perbedaan pola legacy dan pola baru terlihat jelas pada aksi yang mengubah data.

*Sebelum*: `admin/staff_del.php` (legacy)
```php
if (!isset($_GET["UID"])){
  header("Location: ../admin/staff_list.php");
  exit();
}
$uid = $_GET["UID"];
...
$staffQ = new StaffQuery();
$staffQ->connect_e();
if ($staffQ->errorOccurred()) {      // selalu false
  $staffQ->close();
  displayErrorPage($staffQ);
}
if (!$staffQ->delete($uid)) {        // SQL dirakit dengan mkSQL()
```

*Sesudah*: `admin/review_moderate.php` (Bagian B)
```php
if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || !isset($_POST["id"]) || !ctype_digit((string) $_POST["id"])) {
    header("Location: ../admin/review_list.php");
    exit();
}
...
if (!Csrf::isValid(isset($_POST[Csrf::FIELD_NAME]) ? $_POST[Csrf::FIELD_NAME] : "")) {
    $errors = array("reviewErrCsrf");
} else {
    try {
        $errors = $service->moderate($reviewId, $action, $_SESSION["userid"]);
    } catch (Exception $e) {
        error_log("review_moderate: " . $e->getMessage());
        $errors = array("reviewErrLoad");
    }
}
```

Akses basis data pada *Repository* menggunakan *prepared statements* melalui `AdminDb`:
```php
return AdminDb::execute(
    "UPDATE review"
    . " SET status = ?, last_change_dt = NOW(), last_change_userid = ?"
    . " WHERE review_id = ?",
    array($status, (int) $staffUserid, (int) $reviewId)
);
```

#figure(
  placeholder-box("Screenshot Book Request (daftar & detail) dan Review Moderation"),
  caption: [Implementasi Book Request Management dan Review Moderation],
)

#figure(
  placeholder-box("Screenshot Admin Feedback Dashboard dan Search Analytics Dashboard"),
  caption: [Implementasi Admin Feedback Dashboard dan Search Analytics Dashboard],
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
Seluruh branch tim (`feature/bibliography-management`, `feature/admin-management`, dan `reengineering/bagian-c`) digabungkan menggunakan Git dengan hasil **0 konflik merge** pada kode aplikasi, dan seluruh halaman manajemen diseragamkan tampilannya melalui `shared/mgmt_ui.php`.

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
    [TC-06], [Staff Login], [Submit login dengan username kosong], [Pesan error username wajib diisi tampil (bug lama teratasi)], [PASS],
    [TC-07], [Unified Pwd Reset], [Reset password staf & anggota dengan input tidak cocok], [Validasi menolak dan menampilkan pesan error seragam], [PASS],
  ),
  caption: [Hasil Pengujian Fungsional Bagian A, C, dan Integrasi Lintas Modul],
)

== Pengujian Fungsional Bagian B
Data uji berasal dari `install/admin_management/*_sample_*.sql`.

#figure(
  table(
    columns: (auto, 1fr, 1.4fr, 1.4fr, auto),
    inset: 5.5pt,
    stroke: 0.5pt + luma(160),
    fill: (_, y) => if y == 0 { luma(235) } else { none },
    [*ID*], [*Fitur*], [*Skenario Uji*], [*Hasil yang Diharapkan*], [*Status*],
    [TC-B01], [Book Request], [Buka daftar], [Filter: All (5), New (2), Ordered (1), Rejected (1), Fulfilled (1)], [PASS],
    [TC-B02], [Book Request], [Buka permintaan berstatus `new`], [Pilihan status hanya New, Ordered, Rejected], [PASS],
    [TC-B03], [Book Request], [Ubah ke `ordered` dengan catatan, lalu simpan], [Kembali ke daftar dengan pesan berhasil; jumlah per status berubah], [PASS],
    [TC-B04], [Book Request], [Buka permintaan berstatus `fulfilled`], [Muncul keterangan permintaan sudah ditutup; hanya catatan yang bisa diubah], [PASS],
    [TC-B05], [Review Moderation], [Buka halaman], [Terbuka pada Pending (3); Approved (1), Rejected (1), All (5)], [`[isi]`],
    [TC-B06], [Review Moderation], [*Approve* ulasan `pending`], [Pesan berhasil; jumlah Pending berkurang dan Approved bertambah], [`[isi]`],
    [TC-B07], [Review Moderation], [Buka filter Approved dan Rejected], [Hanya tombol *Reject* (Approved) atau *Approve* (Rejected) yang muncul], [`[isi]`],
    [TC-B08], [Feedback], [Buka dashboard], [Question Open 1/Total 2; Experience Open 2/Total 2, rata-rata 4.0; Facility Open 1/Total 2, rata-rata 3.0], [`[isi]`],
    [TC-B09], [Feedback], [Tandai `question` sebagai `handled` tanpa balasan], [Ditolak dengan pesan bahwa balasan wajib diisi], [`[isi]`],
    [TC-B10], [Feedback], [Tandai `question` sebagai `handled` dengan balasan], [Tersimpan; jumlah Open untuk Question berkurang], [`[isi]`],
    [TC-B11], [Feedback], [Tandai `facility` sebagai `handled` tanpa balasan], [Tersimpan], [`[isi]`],
    [TC-B12], [Search Analytics], [Buka dengan periode 30 hari], [70 pencarian (55 OPAC, 15 staf), 12 kata kunci, 8 tanpa hasil (11.4%)], [`[isi]`],
    [TC-B13], [Search Analytics], [Lihat kata kunci teratas dan pencarian tanpa hasil], [python (24), laskar pelangi (11), harry potter (6); tanpa hasil teratas: tere liye (4)], [`[isi]`],
    [TC-B14], [Search Analytics], [Ganti periode ke 7 hari], [Semua angka mengecil], [`[isi]`],
  ),
  caption: [Hasil Pengujian Fungsional Bagian B — Admin Management],
)

== Verifikasi Selama Pengembangan Bagian B
- Seluruh file PHP Bagian B lolos pemeriksaan sintaks (`php -l`).
- Aturan bisnis setiap *Service* diuji dengan *repository* tiruan tanpa basis data: siklus status, batas panjang teks, ID yang tidak ditemukan, aksi atau filter yang tidak valid, serta `logSearch()` yang tetap aman ketika basis data error. Karena *Service* menerima *Repository* melalui konstruktor, pengujian ini tidak membutuhkan server web maupun basis data.
- Seluruh file *locale* `en` dan `de` diperiksa: setiap kunci teks yang dipakai halaman tersedia, dan kedua bahasa memiliki kunci yang sama.

Pengujian *Service* tersebut dilakukan di luar repositori; *unit test* PHPUnit yang tersimpan di repositori masih termasuk saran pengembangan.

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

== Keterbatasan dan Saran Pengembangan Lanjutan
*Keterbatasan Bagian B:*
- Daftar admin menampilkan maksimal 50 data terbaru; belum ada *pagination*.
- Review Moderation belum memiliki fitur hapus; ulasan *spam* hanya dapat di-*reject*.
- Perubahan status permintaan buku belum dikirim melalui e-mail kepada pemohon.
- `AdminDb` berjalan berdampingan dengan class `Query` legacy, sehingga halaman admin baru membuka dua koneksi basis data per permintaan.
- Search Analytics Dashboard baru menampilkan data contoh sampai pemanggilan `logSearch()` dipasang di `shared/biblio_search.php`.

*Saran Pengembangan:*
1. Migrasi menyeluruh tabel legacy `MyISAM` ke `InnoDB` agar integritas referensial dapat ditegakkan langsung melalui *foreign key* di level basis data.
2. Melengkapi antarmuka input anggota di sisi OPAC untuk pengiriman ulasan, permintaan buku, dan *feedback* secara langsung.
3. Membuat *unit test* PHPUnit untuk seluruh *Service* (Bagian A & B) dan menjalankannya secara otomatis di CI.
4. Memigrasikan halaman admin legacy (misalnya `admin/staff_del.php`) ke pola *Page–Service–Repository* dengan proteksi CSRF serta menjadikan `AdminDb`/`BiblioDb` dasar refaktorisasi class `Query` legacy menuju *prepared statements* secara menyeluruh.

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
  - `docs/REENGINEERING_ADMIN_MANAGEMENT.md` — Dokumentasi teknis lengkap Bagian B.

*Riwayat commit Bagian B* (branch `feature/admin-management`):

#table(
  columns: (auto, auto, 1fr),
  inset: 5.5pt,
  stroke: 0.5pt + luma(160),
  fill: (_, y) => if y == 0 { luma(235) } else { none },
  [*Commit*], [*Tanggal*], [*Keterangan*],
  [`d304581`], [2026-12-06], [`feat(admin): add book request management`],
  [`67ae777`], [2026-12-06], [`docs: record data contract decisions for review and feedback`],
  [`f3b9c5d`], [2026-12-06], [`feat(admin): add review moderation`],
  [`c036456`], [2026-12-06], [`feat(admin): add admin feedback dashboard`],
  [`36ae72f`], [2026-12-06], [`feat(admin): add search analytics dashboard`],
  [`ee1e336`], [2026-12-06], [`fix(admin): update file reference for search logging function`],
)
