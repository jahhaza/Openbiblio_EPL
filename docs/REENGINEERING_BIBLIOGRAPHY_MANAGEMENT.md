# Reengineering Modul Bibliography Management – OpenBiblio EPL

| | |
|---|---|
| **Bagian tugas** | A. Bibliography Management (lihat `docs/TASK_DISTRIBUTION.md`) |
| **Branch** | `feature/bibliography-management` |
| **Fitur** | Genre Management, Recommendation Management (Top-Rated & Similar Books by Genre) |
| **Area kode awal** | `catalog/`, `classes/Biblio*`, `opac/` |
| **Penulis** | Maleka Ghaniya |

---

## 1. Ruang Lingkup

Bagian ini berfokus pada pengelolaan klasifikasi dan kurasi/rekomendasi bibliografi di sisi pustakawan (*Cataloging*) serta penampilannya di katalog publik (*OPAC*):

| Fitur | Area kode awal | Fungsi |
|---|---|---|
| Genre Management | Baru; terkait `catalog/`, `classes/Biblio*` | Master CRUD genre, pembuatan *slug* otomatis, penugasan banyak-ke-banyak (*many-to-many*) pada form bibliografi, dan daftar buku per genre. |
| Recommendation Management | Baru; terkait `catalog/`, `opac/` | Rekomendasi buku otomatis berdasarkan rata-rata rating tertinggi dari ulasan `approved` (tabel `review` Bagian B), pengaturan ambang batas (*min rating*, *min reviews*, *max items*), aksi *Exclude/Restore* oleh staf, serta tampilan *Top Rated*, *Browse by Genre*, dan *Similar Books by Genre* di OPAC. |

Selain membangun dua fitur baru (*forward engineering*) di atas arsitektur berlapis modern, bagian ini juga melakukan **integrasi defensif** ke entitas legacy `classes/Biblio.php` dan `classes/BiblioQuery.php`, memperbaiki bug warisan PHP 4 (*short open tag*) pada `shared/biblio_view.php`, serta menyediakan komponen antarmuka bersama `shared/mgmt_ui.php` untuk menyelaraskan tampilan Bagian A dan Bagian B.

---

## 2. Kondisi Awal (Reverse Engineering)

### 2.1 Arsitektur lama modul katalog & bibliografi

Pada OpenBiblio legacy (`v0.8.2a`), halaman katalogisasi (`catalog/biblio_new.php`, `biblio_edit.php`, `biblio_del.php`) dan detail buku (`shared/biblio_view.php`) bekerja dengan pola prosedural langsung terhadap class `BiblioQuery` dan tabel `MyISAM`:

```mermaid
flowchart LR
    A["Halaman Katalog & OPAC<br/>(catalog/biblio_*.php, shared/biblio_view.php)<br/>input + validasi + HTML"] --> B["Biblio & BiblioQuery<br/>(classes/Biblio*.php)"]
    B --> C["Query::mkSQL()<br/>SQL string concatenation"]
    C --> D["QueryMysqli<br/>(mysqli)"]
    D --> E[("MySQL MyISAM<br/>biblio: topic1..topic5<br/>teks bebas")]
```

### 2.2 Temuan masalah

| # | Masalah | Bukti di kode lama | Dampak |
|---|---|---|---|
| 1 | Klasifikasi subjek/genre tidak ternormalisasi | `install/0.8.1/sql/biblio.sql` hanya memiliki 5 kolom teks bebas `topic1`–`topic5` | Penulisan genre tidak konsisten (typo/duplikasi), sulit dihitung statistiknya, dan pengunjung OPAC tidak bisa menjelajah buku per genre |
| 2 | Tidak ada mekanisme rekomendasi buku di OPAC | `opac/index.php` hanya menampilkan kotak pencarian kata kunci tanpa daftar buku unggulan maupun buku serupa | Pengunjung baru kesulitan menemukan buku berkualitas tinggi atau buku sejenis saat melihat detail bibliografi |
| 3 | Penghapusan data katalog lewat `GET` tanpa CSRF | `catalog/biblio_del.php` langsung menghapus bibliografi berdasarkan `$_GET["bibid"]` | Rawan CSRF dan pemanggilan tidak sengaja lewat tautan/prefetch |
| 4 | Akses basis data memakai `mkSQL()` & `Query::errorOccurred()` selalu `false` | `classes/BiblioQuery.php` mewarisi `classes/Query.php` | Tidak memakai *prepared statements* dan error basis data menampilkan *stack trace* mentah di PHP 8.2 |
| 5 | Bug *short open tag* PHP 4 pada detail bibliografi | `shared/biblio_view.php` baris 318 memakai `<?` alih-alih `<?php` untuk menutup blok `if (isset($biblioFlds["902a"]))` | Saat `short_open_tag = Off` (bawaan PHP 8.2), tautan **Add New Copy** dan aksi staf di bawah gambar buku tidak pernah ter-render untuk buku tanpa sampul |
| 6 | Tampilan modul baru belum seragam lintas tim | Tabel dan status di tiap modul ditulis manual dengan HTML/CSS berbeda | Pengalaman pengguna pustakawan tidak konsisten antara tab *Cataloging* dan *Admin* |

---

## 3. Keputusan Desain

| Keputusan | Alternatif | Alasan |
|---|---|---|
| Kontrak skema ditulis lebih dulu (`docs/BIBLIOGRAPHY_DATA_CONTRACT.md`) | Membuat tabel ad-hoc saat coding | Memastikan struktur `genre`, `biblio_genre`, `recommendation_settings`, dan `biblio_recommendation` jelas bagi tim OPAC & Admin |
| Relasi *many-to-many* (`genre` + `biblio_genre`) tanpa *foreign key* keras lintas engine | Menambah kolom `genre_id` tunggal di tabel `biblio` | Satu buku sering memiliki lebih dari satu genre; tabel legacy `biblio` memakai `MyISAM`, sehingga integritas dijaga lewat indeks + pembersihan di `BiblioQuery::delete()` |
| Flag defensif `Biblio::isGenreIdsModified()` | Selalu menulis ulang `biblio_genre` setiap `BiblioQuery::update()` | Mencegah pemanggil legacy lain (mis. editor MARC atau unggah gambar) secara tidak sengaja menghapus genre yang sudah terpasang |
| Rekomendasi OPAC otomatis dari ulasan `approved` pada tabel `review` (Bagian B) | Kurasi manual sepenuhnya oleh staf | Menghubungkan langsung modul Bagian A dan B: begitu admin menyetujui ulasan di *Review Moderation*, peringkat buku di OPAC otomatis terbarui |
| Tabel `recommendation_settings` + pengecualian (`biblio_recommendation.active_flg = 'N'`) | Hardcode batas rating di PHP tanpa kontrol staf | Pustakawan tetap memegang kendali penuh atas ambang batas (`min_rating`, `min_reviews`, `max_items`) dan dapat mengecualikan buku tertentu (*Exclude/Restore*) |
| Pengecekan defensif `BiblioDb::tableExists()` / `isSchemaReady()` | Mengasumsikan seluruh tabel baru selalu ada | Menjamin halaman legacy (`biblio_fields.php`, `biblio_view.php`, `opac/index.php`) tidak crash bila anggota tim lain belum menjalankan migrasi SQL |
| Helper `BiblioDb` mendukung `OBIB_HOST` berformat `host:port` (mis. `127.0.0.1:3307`) | Mengirim `OBIB_HOST` mentah ke `new mysqli()` | Kompatibel dengan konfigurasi port non-standar XAMPP/MariaDB maupun port standar `3306` |
| File *locale* terpisah (`locale/{en,de}/bibliography_management.php`) | Menambah kunci di `cataloging.php` dan `opac.php` | Menghilangkan risiko konflik *merge* dengan anggota tim lain |
| Helper UI bersama `shared/mgmt_ui.php` | Styling terpisah per halaman | Menyeragamkan *AdminLTE badge*, *filter bar*, *flash message*, dan baris tabel belang di seluruh modul Bagian A dan B |

---

## 4. Arsitektur Baru (Forward Engineering & Refactoring)

### 4.1 Lapisan Arsitektur

```mermaid
flowchart LR
    V["Halaman & Widget<br/>catalog/genre_*.php<br/>catalog/recommendation_*.php<br/>opac/recommendations*.php"] --> S["Service<br/>BiblioGenreService<br/>BiblioRecommendationService"]
    S --> R["Repository<br/>BiblioGenreRepository<br/>BiblioRecommendationRepository"]
    R --> D["BiblioDb<br/>prepared statements<br/>host:port + tableExists"]
    D --> DB[("MariaDB / MySQL<br/>genre, biblio_genre,<br/>recommendation_settings,<br/>biblio_recommendation,<br/>review (Bagian B)")]
    V --> C["BiblioCsrf<br/>hash_equals()"]
    V --> UI["shared/mgmt_ui.php<br/>badge, filter bar, flash"]
    BQ["Biblio & BiblioQuery<br/>(legacy extended)"] --> R
```

| Lapisan | Tanggung jawab | Tidak boleh berisi |
|---|---|---|
| Halaman (`catalog/*.php`, `opac/*.php`) | Membaca input, `logincheck.php` (khusus staf), cek `BiblioCsrf`, memanggil *Service*, *Post/Redirect/Get*, dan render HTML | SQL, aturan bisnis |
| *Service* (`classes/Biblio*Service.php`) | Validasi input, pembuatan *slug*, penentuan status kelayakan Top-Rated, dan aturan bisnis | SQL, HTML |
| *Repository* (`classes/Biblio*Repository.php`) | Query SQL terparameterisasi (`?`), agregasi rating `review`, dan JOIN ke `biblio`/`biblio_copy` | Aturan bisnis, HTML |
| `BiblioDb` & `BiblioCsrf` | Koneksi `mysqli` dengan `MYSQLI_REPORT_STRICT` lokal, *prepared statements*, pengecekan tabel, dan proteksi token CSRF | Logika fitur |
| `shared/mgmt_ui.php` | Helper tampilan seragam (*status badge*, *filter bar*, *flash*, *row striping*) lintas Bagian A & B | Query database |

### 4.2 Komponen yang dibuat dan dimodifikasi

| Komponen | File |
|---|---|
| Infrastruktur & UI bersama | `classes/BiblioDb.php`, `classes/BiblioCsrf.php`, `shared/mgmt_ui.php` |
| Genre Management (Domain) | `classes/BiblioGenreRepository.php`, `classes/BiblioGenreService.php` |
| Genre Management (UI Staf) | `catalog/genre_list.php`, `genre_books.php`, `genre_new_form.php`, `genre_new.php`, `genre_edit_form.php`, `genre_edit.php`, `genre_del_confirm.php`, `genre_del.php` |
| Integrasi Bibliografi Legacy | `classes/Biblio.php`, `classes/BiblioQuery.php`, `catalog/biblio_fields.php`, `biblio_new.php`, `biblio_edit.php`, `biblio_post_conversion.php` |
| Recommendation Management (Domain) | `classes/BiblioRecommendationRepository.php`, `classes/BiblioRecommendationService.php` |
| Recommendation Management (UI Staf) | `catalog/recommendation_list.php`, `recommendation_settings_save.php`, `recommendation_toggle.php` |
| Tampilan Publik & Detail | `opac/recommendations.php`, `opac/recommendations_widget.php`, `opac/index.php`, `shared/biblio_view.php` |
| Skema & Migrasi SQL | `install/0.8.1/sql/` (`genre.sql`, `biblio_genre.sql`, `biblio_recommendation.sql`, `recommendation_settings.sql`); `install/bibliography_management/001`–`005_*.sql` |
| Lokalisasi & Navigasi | `locale/{en,de}/bibliography_management.php`, `shared/sidebar.php`, `shared/sidebar_opac.php` |
| Dokumentasi | `docs/BIBLIOGRAPHY_DATA_CONTRACT.md`, `docs/HANDOFF_MALEKA.md`, `docs/LAPORAN_REENGINEERING.typ` |

### 4.3 Aturan bisnis per fitur

**1. Genre Management (`BiblioGenreService`)**
- Nama genre wajib diisi (maks. 100 karakter) dan unik (*case-insensitive*).
- `code` (slug) bersifat opsional saat input: jika kosong dibangkitkan otomatis oleh `BiblioGenreService::slugify()` (huruf kecil, angka, tanda hubung `-`, maks. 40 karakter) dan divalidasi unik.
- `sort_order` berupa bilangan bulat `-999` s/d `9999`; `active_flg` bernilai `'Y'` atau `'N'`.
- Form tambah/edit bibliografi (`catalog/biblio_fields.php`) menampilkan seluruh genre aktif **ditambah** genre tidak aktif yang sudah terpasang pada buku tersebut agar data lama tidak hilang saat diedit.
- Menghapus genre (`POST` + CSRF) otomatis menghapus relasinya di `biblio_genre` tanpa menghapus data buku; menghapus buku di `BiblioQuery::delete()` otomatis membersihkan baris terkait di `biblio_genre` dan `biblio_recommendation`.

**2. Top-Rated Recommendation Management (`BiblioRecommendationService`)**
- Sumber peringkat adalah ulasan dengan `review.status = 'approved'` yang diagregasi per `bibid` (`AVG(rating) DESC, COUNT(review_id) DESC, title ASC`).
- Parameter konfigurasi (`recommendation_settings`):
  - `min_rating`: `1.0` – `5.0` (bawaan `3.50`)
  - `min_reviews`: `1` – `100` (bawaan `1`)
  - `max_items`: `1` – `50` (bawaan `10`; widget beranda OPAC menampilkan maksimal 4 teratas)
- Setiap buku yang memiliki minimal 1 ulasan `approved` dievaluasi status kelayakannya secara berurutan pada `listRatedForAdmin()`:

```mermaid
flowchart TD
    S["Buku dengan >= 1 ulasan approved"] --> E{"Di-exclude staf?<br/>(biblio_recommendation.active_flg = 'N')"}
    E -- Ya --> ST1["excluded (Excluded by Staff)"]
    E -- Tidak --> O{"biblio.opac_flg = 'Y'?"}
    O -- Tidak --> ST2["opac_off (OPAC Hidden)"]
    O -- Ya --> T{"avg_rating >= min_rating<br/>AND review_count >= min_reviews?"}
    T -- Tidak --> ST3["below_threshold (Below Threshold)"]
    T -- Ya --> L{"Urutan <= max_items?"}
    L -- Tidak --> ST4["over_limit (Over Max Limit)"]
    L -- Ya --> ST5["shown (Shown in OPAC + Rank #n)"]
```

**3. Similar Books by Genre (`BiblioRecommendationRepository::findRelatedByGenres`)**
- Pada halaman detail buku OPAC (`shared/biblio_view.php?bibid=...&tab=opac`), sistem menampilkan maksimal 4 buku lain (`opac_flg = 'Y'`) yang berbagi genre aktif terbanyak, lalu diurutkan berdasarkan rata-rata rating `approved` tertinggi.

---

## 5. Perbandingan Sebelum dan Sesudah

### 5.1 Ringkasan

| Aspek | Sebelum (katalog & OPAC lama) | Sesudah (Bibliography Management) |
|---|---|---|
| Klasifikasi buku | 5 kolom teks bebas `topic1`–`topic5` | Master tabel `genre` + pivot `biblio_genre` (*many-to-many*) terintegrasi di form & detail buku |
| Rekomendasi OPAC | Tidak ada | Otomatis dari rating tertinggi ulasan `approved` + *Similar Books by Genre* + *Browse by Genre* |
| Akses database modul baru | `mkSQL()` string concatenation | *Prepared statements* melalui `BiblioDb` dengan dukungan `host:port` |
| Keamanan aksi ubah/hapus | `GET` tanpa CSRF (mis. `catalog/biblio_del.php`) | `POST` + token CSRF (`BiblioCsrf::isValid()`, `hash_equals`) + *Post/Redirect/Get* |
| Kompatibilitas PHP 8.2 | Tag pendek `<?` di `shared/biblio_view.php` menyembunyikan tautan aksi staf | Diperbaiki menjadi `<?php`, seluruh link & integrasi tampil normal |
| Konsistensi tampilan | Gaya tabel & status terpisah-pisah | Diselaraskan lewat `shared/mgmt_ui.php` bersama seluruh modul Bagian B |

### 5.2 Contoh kode: penghapusan data

**Sebelum:** `catalog/biblio_del.php` (legacy — lewat `GET`, tanpa CSRF)

```php
$bibid = $_GET["bibid"];
$title = $_GET["title"];
$biblioQ = new BiblioQuery();
$biblioQ->connect_e();
if (!$biblioQ->delete($bibid)) {
  $biblioQ->close();
  displayErrorPage($biblioQ);
}
```

**Sesudah:** `catalog/genre_del.php` (Bagian A — `POST` + CSRF + Service)

```php
if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || !isset($_POST["id"]) || !ctype_digit((string) $_POST["id"])) {
    header("Location: ../catalog/genre_list.php");
    exit();
}
$genreId = (int) $_POST["id"];
if (!BiblioCsrf::isValid(isset($_POST[BiblioCsrf::FIELD_NAME]) ? $_POST[BiblioCsrf::FIELD_NAME] : "")) {
    $_SESSION["genre_msg"] = $loc->getText("genreErrCsrf");
    header("Location: ../catalog/genre_list.php");
    exit();
}
$service = new BiblioGenreService();
$errors = $service->deleteGenre($genreId);
```

### 5.3 Contoh kode: query rekomendasi rating tertinggi

**Sesudah:** `classes/BiblioRecommendationRepository.php` (*prepared statement* lintas tabel `review`, `biblio`, dan `biblio_recommendation`)

```php
$rows = BiblioDb::fetchAll(
    "SELECT b.bibid, b.title, b.author,"
    . " ROUND(AVG(rv.rating), 2) AS avg_rating,"
    . " COUNT(DISTINCT rv.review_id) AS review_count"
    . " FROM review rv"
    . " JOIN biblio b ON b.bibid = rv.bibid"
    . " LEFT JOIN biblio_recommendation ex ON ex.bibid = b.bibid AND ex.active_flg = 'N'"
    . " WHERE rv.status = 'approved' AND b.opac_flg = 'Y' AND ex.recommendation_id IS NULL"
    . " GROUP BY b.bibid"
    . " HAVING AVG(rv.rating) >= ? AND COUNT(DISTINCT rv.review_id) >= ?"
    . " ORDER BY avg_rating DESC, review_count DESC, b.title ASC"
    . " LIMIT ?",
    array($minRatingStr, (int) $minReviews, (int) $limit)
);
```

---

## 6. Pengujian

### 6.1 Verifikasi otomatis lokal
- **Pemeriksaan sintaks (`php -l`):** 92 file PHP di `classes/Biblio*.php`, `catalog/*.php`, `opac/*.php`, `shared/*.php`, dan `locale/*/bibliography_management.php` lolos dengan 0 error.
- **Uji integrasi service & lokalisasi:** Seluruh kunci teks `en` dan `de` dievaluasi tanpa error `eval()`; alur CRUD genre, auto-slug, tolak duplikasi nama/kode, sinkronisasi `BiblioQuery::update()`, validasi ambang batas rekomendasi, dan *Exclude/Restore* lolos seluruhnya.
- **Smoke-render 16 halaman gabungan (A + B + C):** Seluruh halaman staf dan OPAC ter-render dengan 0 PHP warning/notice/fatal error dan seluruh penanda UI (*badge*, *filter bar*, *CSRF field*, *Top Rated*, *Similar Books*) tampil sesuai harapan.

### 6.2 Uji fungsional (XAMPP MariaDB 10.4 + PHP 8.2)

| ID | Fitur | Skenario | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| TC-A01 | Genre Management | Buka `catalog/genre_list.php` | Daftar 7 sample genre tampil dengan filter `All`, `Active`, `Inactive`, jumlah buku, dan badge status | PASS |
| TC-A02 | Genre Management | Tambah genre baru tanpa mengisi kolom `Code / Slug` | Slug dibuat otomatis, tersimpan, dan muncul pesan *flash* sukses | PASS |
| TC-A03 | Genre Management | Tambah genre dengan nama atau kode duplikat | Ditolak dengan pesan error dan input form tetap terisi (*sticky*) | PASS |
| TC-A04 | Genre Management | Klik `view books` pada salah satu genre (`catalog/genre_books.php`) | Menampilkan seluruh buku dalam genre beserta badge status OPAC | PASS |
| TC-A05 | Biblio–Genre | Edit buku (`catalog/biblio_edit.php`), centang/ubah genre, lalu simpan | Relasi `biblio_genre` diperbarui dan genre tampil di `shared/biblio_view.php` | PASS |
| TC-A06 | Genre Management | Hapus genre uji coba lewat konfirmasi `POST` + CSRF | Genre dan relasinya di `biblio_genre` terhapus; data buku tetap utuh | PASS |
| TC-A07 | Recommendation Settings | Ubah `min_rating` menjadi `4.5` lalu *Save Settings* | Pengaturan tersimpan di `recommendation_settings`; buku rating `< 4.5` berstatus `Below Threshold` | PASS |
| TC-A08 | Recommendation Exclude | Klik *Exclude* pada buku berstatus `Shown in OPAC` | Status menjadi `Excluded by Staff` dan buku hilang dari OPAC; klik *Restore* mengembalikannya | PASS |
| TC-A09 | Integrasi B → A | *Approve* ulasan `pending` di `admin/review_list.php` | Buku otomatis muncul / peringkatnya diperbarui pada `catalog/recommendation_list.php` dan OPAC | PASS |
| TC-A10 | OPAC Showcase | Buka `opac/index.php` dan `opac/recommendations.php` | Widget dan tabel *Top Rated Recommendations* tampil berurutan sesuai peringkat & ketersediaan eksemplar | PASS |
| TC-A11 | OPAC Browse by Genre | Klik salah satu genre di `opac/recommendations.php?genre=...` | Menampilkan daftar buku OPAC khusus genre tersebut | PASS |
| TC-A12 | OPAC Similar Books | Buka `shared/biblio_view.php?bibid=3&tab=opac` | Banner *Top Rated* tampil di atas dan tabel *Similar Books by Genre* tampil di bawah | PASS |

---

## 7. Keterbatasan dan Rencana Lanjutan

**Keterbatasan**
- Penjelajahan genre pada OPAC saat ini dilakukan melalui halaman `opac/recommendations.php?genre=...`, belum ditambahkan sebagai filter checkbox di kotak pencarian utama `shared/biblio_search.php` agar tidak bentrok dengan pemilik modul pencarian.
- Daftar rekomendasi otomatis bergantung pada ulasan `approved` pada tabel `review`; selama belum ada ulasan yang disetujui, daftar *Top Rated* tetap kosong (tetapi ditangani dengan pesan ramah tanpa error).
- Seperti `AdminDb`, `BiblioDb` berjalan berdampingan dengan class `Query` legacy agar perubahan terhadap inti legacy tetap minimal.

**Rencana lanjutan**
1. Menyatukan `BiblioDb` dan `AdminDb` serta `BiblioCsrf` dan `Csrf` menjadi satu lapisan infrastruktur bersama di `classes/core/` pada tahap konsolidasi pasca-merge.
2. Menambahkan filter genre pada halaman pencarian utama (`opac/index.php` dan `shared/biblio_search.php`) bersama pemilik modul pencarian.
3. Menambahkan *unit test* PHPUnit untuk `BiblioGenreService` dan `BiblioRecommendationService` ke dalam repositori.

---

## 8. Riwayat Commit

| Commit | Tanggal | Isi |
|---|---|---|
| `4b5f814` | 2026-12-06 | `docs: add bibliography management data contract and SQL schemas` |
| `4eae133` | 2026-12-06 | `feat(catalog): add genre management and Biblio genre integration` |
| `5f6a585` | 2026-12-06 | `feat(catalog,opac): add recommendation management and OPAC showcase` |
| `7361a73` | 2026-12-06 | `docs: add handoff documentation for Bibliography Management (Maleka)` |
| `8edd1c2` | 2026-12-06 | `style(admin,catalog,opac): unify management UI badges, filter bars, and fix biblio_view short tag` |
| `49ed312` | 2026-12-06 | `style(admin): align review, feedback, and search analytics UI with shared management helpers` |
| `65d6065` | 2026-12-06 | `feat(catalog,opac): switch recommendations to automatic top-rated approved reviews` |
| `37e2aaf` | 2026-12-07 | `docs: add Typst re-engineering report template` |
