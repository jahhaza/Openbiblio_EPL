# Reengineering Modul Admin Management – OpenBiblio EPL

| | |
|---|---|
| **Bagian tugas** | B. Admin Management (lihat `docs/TASK_DISTRIBUTION.md`) |
| **Branch** | `feature/admin-management` |
| **Fitur** | Book Request Management, Review Moderation, Admin Feedback Dashboard, Search Analytics Dashboard |
| **Penulis** | Fathiya |

---

## 1. Ruang Lingkup

Bagian ini mencakup empat fitur administrasi yang dipakai pustakawan/staf:

| Fitur | Fungsi |
|---|---|
| Book Request Management | Mengelola permintaan buku dari pengunjung (new → ordered → fulfilled, atau rejected). |
| Review Moderation | Menyetujui atau menolak ulasan buku dari member sebelum tampil di OPAC. |
| Admin Feedback Dashboard | Ringkasan dan penanganan Ask a Librarian, Library Experience Rating, dan Facility Feedback. |
| Search Analytics Dashboard | Statistik pencarian katalog: kata kunci terpopuler, pencarian tanpa hasil, tren harian. |

Keempat fitur ini adalah fitur baru (*forward engineering*). Namun fitur-fitur ini tidak dibangun dengan meniru pola kode lama OpenBiblio. Semuanya dibangun dengan **arsitektur target** hasil analisis reengineering. Dengan begitu, modul ini sekaligus menjadi contoh bagaimana kode OpenBiblio seharusnya terlihat setelah di-reengineer, dan dapat dijadikan acuan untuk memigrasikan halaman admin lama.

---

## 2. Kondisi Awal (Reverse Engineering)

### 2.1 Arsitektur lama modul admin

Halaman admin lama (contoh: `admin/collections_*.php`, `admin/staff_*.php`) mengikuti pola *page script*: setiap file PHP sekaligus menjadi controller, tempat aturan bisnis, dan tampilan.

```mermaid
flowchart LR
    A["Halaman PHP<br/>(admin/staff_del.php)<br/>input + aturan bisnis + HTML"] --> B["Class *Query<br/>(StaffQuery)"]
    B --> C["Query::mkSQL()<br/>SQL dirakit dari string"]
    C --> D["QueryMysqli<br/>(mysqli)"]
    D --> E[("MySQL<br/>MyISAM")]
    A -. error .-> F["FatalHandler<br/>tampilkan SQL + backtrace"]
```

### 2.2 Temuan masalah

| # | Masalah | Bukti di kode lama | Dampak |
|---|---|---|---|
| 1 | Aksi yang mengubah data memakai GET, tanpa proteksi CSRF | `admin/staff_del.php` langsung menghapus `$_GET["UID"]`; kata `csrf` tidak ada di seluruh kode | Admin yang membuka link berbahaya bisa tanpa sadar menghapus data |
| 2 | SQL dirakit dari string dengan `mkSQL()`, bukan prepared statements | `classes/Query.php` `mkSQL()` (format `%Q`, `%N`, `%!`) | Keamanan bergantung pada format string yang benar di setiap pemanggilan |
| 3 | Error menampilkan SQL dan backtrace (beserta argumen fungsi) ke pengguna | `classes/FatalHandler.php` `dbError()`, `printBackTrace()` | Kebocoran informasi, termasuk kemungkinan password saat error login |
| 4 | Kontrak error palsu | `Query::errorOccurred()` selalu mengembalikan `false`, sehingga 152 pengecekan di halaman tidak pernah berfungsi | Error tidak tertangani; di PHP 8.1+ pengguna melihat *stack trace* mentah |
| 5 | Aturan bisnis bercampur dengan HTML dan SQL | `admin/collections_edit.php` (validasi, query, dan tampilan dalam satu file) | Sulit diuji dan sulit diubah |
| 6 | Tabel MyISAM, tanpa transaksi dan tanpa *foreign key* | `install/0.8.1/sql/*.sql` (`ENGINE=MyISAM`) | Tidak ada jaminan konsistensi data |

> Contoh nyata temuan #4 muncul saat menjalankan aplikasi di XAMPP sebelum database dibuat: halaman menampilkan `Fatal error: Uncaught mysqli_sql_exception: Unknown database 'openbiblio'` lengkap dengan *stack trace*, bukan pesan error yang ramah.

---

## 3. Keputusan Desain

| Keputusan | Alternatif | Alasan |
|---|---|---|
| Kontrak data ditulis lebih dulu (`docs/ADMIN_DATA_CONTRACT.md`) | Langsung membuat tabel saat coding | Tabel diisi oleh tim OPAC/search dan dibaca oleh admin, jadi struktur harus disepakati agar bisa dikerjakan paralel |
| Semua kode baru di **file baru** (`classes/admin/`, `admin/*`, locale terpisah) | Mengubah `Query.php`, `admin.php`, dll. | Tidak bentrok dengan anggota yang me-refactor inti sistem; satu-satunya file bersama yang diubah adalah `shared/sidebar.php` (penambahan menu saja) |
| Lapisan **Service + Repository** | Pola *page script* lama | Memisahkan aturan bisnis dari SQL dan HTML, sehingga aturan bisa diuji tanpa database |
| Koneksi sendiri (`AdminDb`) dengan **prepared statements** | Memakai `mkSQL()` | Mencegah SQL injection secara struktural; dapat menjadi dasar migrasi `Query.php` nanti |
| **InnoDB** untuk tabel baru | MyISAM seperti tabel lama | Mendukung transaksi; tabel lama tidak diubah |
| Satu tabel `feedback` dengan kolom `feedback_type` | Tiga tabel terpisah | Ketiga jenis feedback berstruktur hampir sama, dan dashboard-nya satu |
| Review dan feedback hanya untuk member (`mbrid NOT NULL`, nama/e-mail diambil lewat JOIN ke `member`) | Menyimpan nama/e-mail di setiap baris | Menghindari duplikasi data |
| Book request boleh dari tamu (`mbrid NULL`) | Hanya member | Pengunjung tanpa akun tetap bisa mengusulkan buku |
| Review boleh lebih dari satu per member per buku | *Unique key* `(bibid, mbrid)` | Keputusan tim |
| Pertanyaan (*question*) wajib dibalas sebelum ditandai *handled* | Boleh ditutup tanpa balasan | Balasan staf adalah jawaban yang dilihat member di OPAC |
| Logging pencarian lewat satu fungsi `logSearch()` | Tim admin mengedit kode search | Pemilik `shared/biblio_search.php` cukup menambahkan satu pemanggilan |

---

## 4. Arsitektur Baru (Forward Engineering)

### 4.1 Lapisan

```mermaid
flowchart LR
    P["Halaman<br/>admin/*.php<br/>input, tampilan, redirect"] --> S["Service<br/>classes/admin/*Service.php<br/>aturan bisnis"]
    S --> R["Repository<br/>classes/admin/*Repository.php<br/>hanya SQL"]
    R --> D["AdminDb<br/>prepared statements<br/>error = exception"]
    D --> DB[("MySQL<br/>tabel baru InnoDB")]
    P --> C["Csrf<br/>token per sesi"]
    P -. exception .-> L["error_log()<br/>+ pesan umum ke pengguna"]
```

| Lapisan | Tanggung jawab | Tidak boleh berisi |
|---|---|---|
| Halaman (`admin/*.php`) | Membaca input, cek login (`shared/logincheck.php`), cek CSRF, memanggil Service, menampilkan HTML | SQL, aturan bisnis |
| Service | Aturan bisnis: siklus status, validasi, nilai default | SQL, HTML |
| Repository | Query ke satu tabel (beserta JOIN yang diperlukan) | Aturan bisnis, HTML |
| `AdminDb` | Koneksi, prepared statements, mengubah error menjadi exception | Logika fitur |

### 4.2 Komponen yang dibuat

| Komponen | File |
|---|---|
| Infrastruktur bersama | `classes/admin/AdminDb.php`, `classes/admin/Csrf.php` |
| Book Request Management | `classes/admin/BookRequestRepository.php`, `BookRequestService.php`; `admin/book_request_list.php`, `book_request_edit_form.php`, `book_request_edit.php` |
| Review Moderation | `classes/admin/ReviewRepository.php`, `ReviewService.php`; `admin/review_list.php`, `review_moderate.php` |
| Admin Feedback Dashboard | `classes/admin/FeedbackRepository.php`, `FeedbackService.php`; `admin/feedback_list.php`, `feedback_edit_form.php`, `feedback_edit.php` |
| Search Analytics Dashboard | `classes/admin/SearchLogRepository.php`, `SearchAnalyticsService.php`; `functions/searchLogFuncs.php`; `admin/search_analytics.php` |
| Skema | `install/0.8.1/sql/book_request.sql`, `review.sql`, `feedback.sql`, `search_log.sql` (instalasi baru) |
| Migrasi database lama | `install/admin_management/001`–`008_*.sql` (`create` + data contoh) |
| Teks antarmuka (EN/DE) | `locale/{en,de}/admin_book_request.php`, `admin_review.php`, `admin_feedback.php`, `admin_search_analytics.php` |
| Navigasi | `shared/sidebar.php` (4 menu baru di bagian Admin) |

Total: 10 class, 9 halaman, 1 file fungsi, 8 file locale, 12 file SQL, dan 1 file lama yang diubah.

### 4.3 Aturan bisnis per fitur

**Book Request** (`BookRequestService::TRANSITIONS`)

```mermaid
stateDiagram-v2
    [*] --> new
    new --> ordered
    new --> rejected
    ordered --> fulfilled
    ordered --> rejected
    rejected --> [*]
    fulfilled --> [*]
```

Status final (*rejected*, *fulfilled*) masih bisa diberi catatan staf, tetapi statusnya tidak bisa diubah.

**Review** (`ReviewService::ACTIONS`)

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> approved: approve
    pending --> rejected: reject
    approved --> rejected: reject (sembunyikan)
    rejected --> approved: approve (pulihkan)
```

OPAC hanya menampilkan review berstatus `approved`.

**Feedback** (`FeedbackService::save()`)
- `open → handled`. *Handled* bersifat final, tetapi balasan masih bisa diedit.
- Jenis `question` hanya bisa ditandai *handled* jika `staff_reply` sudah diisi.

**Search log** (`SearchAnalyticsService::record()`)
- Teks pencarian dinormalisasi: huruf kecil, spasi dirapikan, maksimal 255 karakter. Pencarian kosong tidak dicatat.
- `logSearch()` menangkap semua error (`Throwable`), sehingga kegagalan logging tidak pernah menghentikan pencarian.
- Tidak menyimpan ID member atau staf.

---

## 5. Perbandingan Sebelum dan Sesudah

### 5.1 Ringkasan

| Aspek | Sebelum (modul admin lama) | Sesudah (Admin Management) |
|---|---|---|
| Struktur kode | Satu file berisi input, aturan, SQL, dan HTML | Halaman → Service → Repository → AdminDb |
| Akses database | `mkSQL()` + escaping manual | Prepared statements (`AdminDb::run()`) |
| Aksi yang mengubah data | GET, tanpa token | POST + token CSRF (`Csrf::isValid()`, `hash_equals`) |
| Penanganan error | SQL dan backtrace tampil ke pengguna; `errorOccurred()` selalu `false` | Exception ditangkap di halaman, detail ke `error_log()`, pengguna melihat pesan umum |
| Pola setelah submit | Halaman hasil ditampilkan langsung (refresh = submit ulang) | Post/Redirect/Get dengan pesan *flash* di sesi |
| Aturan bisnis | Tersebar di halaman dan class Query | Terpusat di Service; konstanta `TRANSITIONS`/`ACTIONS` mudah dibaca dan diubah |
| Keterujian | Butuh database dan server web | Service menerima Repository lewat konstruktor, sehingga bisa diuji dengan repository palsu |
| Engine tabel | MyISAM | InnoDB, utf8mb4 |
| Teks antarmuka | Satu file besar per modul (`locale/en/admin.php`) | File locale terpisah per fitur, sehingga tidak bentrok saat merge |

### 5.2 Contoh kode: menghapus/mengubah data

**Sebelum:** `admin/staff_del.php`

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

**Sesudah:** `admin/review_moderate.php`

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

### 5.3 Contoh kode: query

**Sebelum:** `classes/StaffQuery.php`

```php
$sql = $this->mkSQL("delete from staff where userid = %N ", $userid);
return $this->_query($sql, "Error deleting staff information.");
```

**Sesudah:** `classes/admin/ReviewRepository.php`

```php
return AdminDb::execute(
    "UPDATE review"
    . " SET status = ?, last_change_dt = NOW(), last_change_userid = ?"
    . " WHERE review_id = ?",
    array($status, (int) $staffUserid, (int) $reviewId)
);
```

---

## 6. Pengujian

### 6.1 Verifikasi selama pengembangan
- Semua file PHP lolos pemeriksaan sintaks (`php -l`).
- Aturan bisnis setiap Service diuji dengan repository palsu (tanpa database): siklus status, validasi panjang teks, ID tidak ditemukan, aksi tidak valid, filter tidak valid, dan `logSearch()` tetap aman saat database error.
- Setiap file locale EN/DE diperiksa: semua kunci yang dipakai halaman tersedia, dan kunci EN dan DE sama.

> Pengujian ini dilakukan di luar repository. Unit test PHPUnit yang tersimpan di repo masih termasuk rencana lanjutan (Bagian 8).

### 6.2 Uji manual (XAMPP, data contoh dari `install/admin_management/*_sample_*.sql`)

| Fitur | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| Book Request | Buka daftar | Filter: All (5), New (2), Ordered (1), Rejected (1), Fulfilled (1) | ✅ |
| Book Request | Buka request berstatus New | Pilihan status hanya New, Ordered, Rejected | ✅ |
| Book Request | Ubah ke Ordered + catatan, lalu Save | Kembali ke daftar, pesan "Request #… was updated.", hitungan berubah | ✅ |
| Book Request | Buka request berstatus Fulfilled | Pesan bahwa request sudah ditutup, hanya catatan yang bisa diubah | ✅ |

---

## 7. Keterbatasan dan Rencana Lanjutan

**Keterbatasan**
- Daftar dibatasi 50 baris terbaru; belum ada *pagination*.
- Review Moderation belum punya fitur hapus (spam hanya bisa di-*reject*).
- Status Book Request belum dikirim lewat e-mail ke pemohon.
- `AdminDb` berjalan berdampingan dengan `Query.php` lama (dua koneksi per request di halaman admin baru).
- Search Analytics baru berisi data contoh sampai `logSearch()` dipasang oleh pemilik search.

**Rencana lanjutan**
1. Unit test PHPUnit untuk keempat Service, disimpan di repo dan dijalankan di CI.
2. Memigrasikan halaman admin lama (misalnya `admin/staff_del.php`) ke pola Service + Repository + CSRF yang sama.
3. Menjadikan `AdminDb` dasar refactoring inti (exception + prepared statements untuk seluruh `Query.php`), berkoordinasi dengan anggota Core System.
4. Menambahkan *pagination* dan pencarian di daftar admin.

---

## 8. Riwayat Commit

| Commit | Tanggal | Isi |
|---|---|---|
| `d304581` | 2026-12-06 | feat(admin): add book request management |
| `67ae777` | 2026-12-06 | docs: record data contract decisions for review and feedback |
| `f3b9c5d` | 2026-12-06 | feat(admin): add review moderation |
| `c036456` | 2026-12-06 | feat(admin): add admin feedback dashboard |
| `36ae72f` | 2026-12-06 | feat(admin): add search analytics dashboard |
| `ee1e336` | 2026-12-06 | fix(admin): update file reference for search logging function |