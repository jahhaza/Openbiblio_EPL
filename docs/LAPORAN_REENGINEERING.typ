// ============================================================================
// Bagian B: Admin Management — kontribusi untuk LAPORAN_REENGINEERING.typ
//
// Susunan bab file ini SAMA dengan LAPORAN_REENGINEERING.typ.
// Setiap blok diberi komentar "MERGE KE: ..." yang menunjukkan
// di bab/subbab mana isinya dipindahkan pada laporan utama.
//
// Blok PREVIEW di bawah hanya supaya file ini bisa di-compile sendiri
// (typst compile bagian-b-admin-management.typ). Jangan ikut di-merge,
// karena laporan utama sudah punya pengaturan yang sama.
// ============================================================================

// ---------------------------- PREVIEW (jangan di-merge) ---------------------
#set page(paper: "a4", margin: (top: 2.5cm, bottom: 2.5cm, left: 3cm, right: 2.5cm))
#set text(font: ("Times New Roman", "Liberation Serif", "New Computer Modern"), size: 11pt, lang: "id")
#set par(justify: true, leading: 0.75em, spacing: 1.1em)
#set heading(numbering: "1.1")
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
// ---------------------------- AKHIR PREVIEW ---------------------------------


// ============================================================================
// BAB 2: ANALISIS SISTEM LEGACY
// ============================================================================
= Analisis Sistem Legacy

// MERGE KE: BAB 2 > "Temuan Reverse Engineering dan Technical Debt",
//           menggantikan poin 2 "Ketiadaan Fitur Administrasi Modern (Bagian B)".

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

// MERGE KE: BAB 3, sebagai subbab baru setelah "Strategi Code Restructuring
//           dan Forward Engineering".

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

// MERGE KE: BAB 4, menggantikan seluruh subbab "== Bagian B: Admin Management"
//           (dari heading tersebut sampai figure "Implementasi Bagian B").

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

=== Perbandingan Kode Sebelum dan Sesudah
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


// ============================================================================
// BAB 5: PENGUJIAN DAN EVALUASI
// ============================================================================
= Pengujian dan Evaluasi

// MERGE KE: BAB 5, sebagai subbab baru setelah "Pengujian Fungsional".
//           Data uji berasal dari install/admin_management/*_sample_*.sql.

== Pengujian Fungsional Bagian B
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


// ============================================================================
// BAB 6: PENUTUP
// ============================================================================
= Penutup

// MERGE KE: BAB 6 > "Saran Pengembangan Lanjutan", ditambahkan ke daftar
//           yang sudah ada (atau sebagai subbab "Keterbatasan Bagian B").

== Keterbatasan dan Saran Bagian B
*Keterbatasan:*
- Daftar admin menampilkan maksimal 50 data terbaru; belum ada *pagination*.
- Review Moderation belum memiliki fitur hapus; ulasan *spam* hanya dapat di-*reject*.
- Perubahan status permintaan buku belum dikirim melalui e-mail kepada pemohon.
- `AdminDb` berjalan berdampingan dengan class `Query` legacy, sehingga halaman admin baru membuka dua koneksi basis data per permintaan.
- Search Analytics Dashboard baru menampilkan data contoh sampai pemanggilan `logSearch()` dipasang di `shared/biblio_search.php`.

*Saran:*
+ Membuat *unit test* PHPUnit untuk keempat *Service* Bagian B dan menjalankannya di CI.
+ Memigrasikan halaman admin legacy (misalnya `admin/staff_del.php`) ke pola *Page–Service–Repository* dengan proteksi CSRF yang sama.
+ Menjadikan `AdminDb` dasar refaktorisasi class `Query` legacy menuju *prepared statements* dan *exception* secara menyeluruh.


// ============================================================================
// LAMPIRAN
// ============================================================================

// MERGE KE: Lampiran, sebagai butir tambahan.

#heading(level: 1, numbering: none)[Lampiran]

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