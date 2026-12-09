# Handoff Document – Bibliography Management (Maleka Ghaniya)

- **PIC / Owner:** Maleka Ghaniya
- **Bagian:** A. Bibliography Management (`Genre Management` & `Recommendation Management`)
- **Branch:** `feature/bibliography-management`
- **Referensi Kontrak Skema:** [`docs/BIBLIOGRAPHY_DATA_CONTRACT.md`](./BIBLIOGRAPHY_DATA_CONTRACT.md)

---

## 1. Ringkasan Fitur yang Dikerjakan

### A.1 Genre Management (`catalog/`, `classes/Biblio*`)
- **CRUD Master Genre** untuk pustakawan/staf katalog: tambah, ubah, hapus, filter status (`All` / `Active` / `Inactive`), pengaturan urutan tampil (`sort_order`), serta pembuatan slug/kode otomatis (`code`).
- **Daftar Buku per Genre (`catalog/genre_books.php`)**: melihat seluruh bibliografi yang terhubung pada suatu genre.
- **Integrasi Langsung ke Data Bibliografi**:
  - Pilihan multi-checkbox **Genres** pada form tambah, edit, dan salin (*New Like*) bibliografi (`catalog/biblio_fields.php`, `biblio_new.php`, `biblio_edit.php`, `biblio_post_conversion.php`).
  - Ekstensi model `classes/Biblio.php` (`getGenreIds()`, `setGenreIds()`, `isGenreIdsModified()`) dan `classes/BiblioQuery.php` (otomatis memuat, menyinkronkan saat `insert`/`update`, serta membersihkan relasi saat `delete`).

### A.2 Recommendation Management (`catalog/`, `opac/`)
- **Rekomendasi Otomatis Berbasis Rating Tertinggi (*Top-Rated Recommendations*)**: mengambil buku OPAC (`opac_flg = 'Y'`) berdasarkan rata-rata rating tertinggi dari ulasan berstatus `approved` pada tabel `review` (terintegrasi langsung dengan modul **B. Review Moderation**).
- **Pengaturan Ambang Batas & Kontrol Staf (`catalog/recommendation_list.php`)**: pustakawan dapat mengatur `min_rating`, `min_reviews`, dan `max_items` (`recommendation_settings`), memfilter status kelayakan buku (`Shown in OPAC`, `Excluded by Staff`, `Below Threshold`, `OPAC Hidden`, `Over Max Limit`), serta melakukan **Exclude / Restore** pada buku tertentu.
- **Showcase & Penjelajahan di OPAC**:
  - Widget *Top Rated Recommendations* & *Browse by Genre* di beranda OPAC (`opac/index.php` melalui `opac/recommendations_widget.php`).
  - Halaman khusus `opac/recommendations.php` untuk melihat peringkat buku rating tertinggi beserta ketersediaan eksemplar dan memfilter katalog publik berdasarkan genre.
  - Banner *Top Rated Library Recommendation* serta bagian otomatis **Similar Books by Genre** (diurutkan berdasarkan kesamaan genre & rating tertinggi) pada halaman detail buku OPAC (`shared/biblio_view.php?bibid=...&tab=opac`).

---

## 2. Langkah Setup Database untuk Rekan Tim

### Jika Menggunakan Database OpenBiblio yang Sudah Ada (Existing DB)
Jalankan 3 file migrasi berikut secara berurutan melalui phpMyAdmin / CLI MySQL pada database `openbiblio` (aman dijalankan ulang karena memakai `IF NOT EXISTS` & `INSERT IGNORE`):

1. `install/bibliography_management/001_create_genre_tables.sql`
2. `install/bibliography_management/002_create_recommendation_table.sql`
3. `install/bibliography_management/003_sample_bibliography_management.sql` *(opsional — berisi sample genre & rekomendasi untuk pengujian lokal)*

Contoh via terminal:
```bash
mysql -u root openbiblio < install/bibliography_management/001_create_genre_tables.sql
mysql -u root openbiblio < install/bibliography_management/002_create_recommendation_table.sql
mysql -u root openbiblio < install/bibliography_management/003_sample_bibliography_management.sql
```

### Jika Melakukan Fresh Install OpenBiblio
Tidak perlu langkah tambahan — skema tabel sudah disertakan di `install/0.8.1/sql/` (`genre.sql`, `biblio_genre.sql`, `biblio_recommendation.sql`). Selain itu, seluruh komponen UI memeriksa kesiapan tabel (`isSchemaReady()`) sehingga halaman lama **tidak akan error/crash** meskipun migrasi SQL belum dijalankan.

---

## 3. Daftar File Baru & File yang Dimodifikasi

### File Baru
| Area | File | Fungsi |
| --- | --- | --- |
| Dokumentasi & SQL | `docs/BIBLIOGRAPHY_DATA_CONTRACT.md` | Spesifikasi tabel `genre`, `biblio_genre`, `biblio_recommendation` |
| SQL Fresh Install | `install/0.8.1/sql/genre.sql`, `biblio_genre.sql`, `biblio_recommendation.sql` | Skema tabel untuk installer bawaan |
| SQL Migrasi & Seed | `install/bibliography_management/001_*.sql` s/d `003_*.sql` | Migrasi DB eksisting & sample data |
| Infrastruktur & Keamanan | `classes/BiblioDb.php`, `classes/BiblioCsrf.php`, `shared/mgmt_ui.php` | Helper query *prepared statements* (`mysqli`), proteksi CSRF, & komponen UI seragam (AdminLTE status badges, filter bar, flash banner) lintas Admin & Bibliography Management |
| Domain Genre | `classes/BiblioGenreRepository.php`, `classes/BiblioGenreService.php` | Data access, validasi, slugify, & sinkronisasi relasi genre |
| Domain Rekomendasi | `classes/BiblioRecommendationRepository.php`, `classes/BiblioRecommendationService.php` | Data access & logika kurasi OPAC + rekomendasi berbasis genre |
| UI Staf – Genre | `catalog/genre_list.php`, `genre_books.php`, `genre_new_form.php`, `genre_new.php`, `genre_edit_form.php`, `genre_edit.php`, `genre_del_confirm.php`, `genre_del.php` | Halaman manajemen genre di tab Cataloging |
| UI Staf – Rekomendasi | `catalog/recommendation_list.php`, `recommendation_settings_save.php`, `recommendation_toggle.php` | Pengaturan ambang rating tertinggi & *exclude/restore* buku di tab Cataloging |
| UI Publik – OPAC | `opac/recommendations.php`, `opac/recommendations_widget.php` | Halaman rekomendasi & filter genre OPAC serta widget beranda |
| Lokalisasi | `locale/en/bibliography_management.php`, `locale/de/bibliography_management.php` | Teks multibahasa terisolasi (`en` & `de`) |

### File Eksisting yang Disentuh (Minimal & Terisolasi)
- `classes/Biblio.php` & `classes/BiblioQuery.php` — properti `genreIds`, sinkronisasi `biblio_genre`, dan pembersihan relasi saat buku dihapus.
- `catalog/biblio_fields.php`, `catalog/biblio_new.php`, `catalog/biblio_edit.php`, `catalog/biblio_post_conversion.php` — input pilihan genre saat tambah/edit bibliografi.
- `shared/biblio_view.php` — menampilkan genre buku, pintasan rekomendasi staf, banner *Staff Pick*, dan *Similar Books by Genre* di OPAC.
- `opac/index.php` — 1 baris `include("../opac/recommendations_widget.php")` sebelum footer.
- `shared/sidebar.php` & `shared/sidebar_opac.php` — penambahan menu navigasi di grup **Cataloging** dan **OPAC**.

---

## 4. Catatan Integrasi Lintas Tim (Anti-Konflik Merge)

1. **Tim B (Admin Management) & Tim C (Admin Authentication):**
   - Tidak ada perubahan sama sekali pada `admin/*`, `circ/*`, `shared/login.php`, maupun `classes/Staff*`.
   - Di `shared/sidebar.php`, menu baru hanya ditambahkan pada grup **Cataloging**, terpisah dari grup **Admin**, sehingga *merge* antar-branch aman.
   - Seluruh string teks disimpan di file domain tersendiri (`locale/*/bibliography_management.php`), tidak menyentuh `cataloging.php`, `admin.php`, atau `shared.php`.
2. **Tim OPAC / Search (Jika Perlu Mengakses Data Genre / Rekomendasi):**
   - Ambil daftar genre aktif beserta jumlah buku OPAC:
     ```php
     require_once("../classes/BiblioGenreService.php");
     $genres = (new BiblioGenreService())->listActiveForOpac();
     ```
   - Ambil daftar genre milik satu `bibid`:
     ```php
     $bookGenres = (new BiblioGenreService())->getGenresForBiblio($bibid, true);
     ```
   - Ambil daftar buku rekomendasi kurasi pustakawan atau buku serupa per genre:
     ```php
     require_once("../classes/BiblioRecommendationService.php");
     $recSvc = new BiblioRecommendationService();
     $featured = $recSvc->listFeaturedForOpac(6);
     $related  = $recSvc->listRelatedByGenres($bibid, 4);
     ```

---

## 5. Checklist Pengujian Cepat (QA)

1. Login staf (`admin`), buka **Cataloging -> Genre Management** (`catalog/genre_list.php`), buat genre baru tanpa mengisi kode, pastikan slug terbuat otomatis.
2. Buka **Cataloging -> New Bibliography** atau **Edit** buku yang ada, centang beberapa genre lalu simpan — pastikan genre tampil di `shared/biblio_view.php`.
3. Dari detail buku staf (`shared/biblio_view.php`), klik **Feature in OPAC Recommendations**, isi badge & catatan pustakawan, lalu simpan.
4. Buka **OPAC** (`opac/index.php` dan `opac/recommendations.php`), pastikan rekomendasi kurasi, jumlah eksemplar tersedia, filter per genre, serta daftar **Similar Books by Genre** pada halaman detail buku OPAC tampil dengan benar.
