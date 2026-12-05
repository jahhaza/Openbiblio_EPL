# Pembagian Tugas OpenBiblio EPL

## Admin & Bibliography Management

### Admin Side

Fokus pada seluruh fitur yang digunakan pustakawan dan staf untuk mengelola sistem perpustakaan.

#### A. Bibliography Management

| Fitur | Area kode awal |
| --- | --- |
| Genre Management | Baru; terkait `catalog/`, `classes/Biblio*` |
| Recommendation Management | Baru; terkait `catalog/`, `opac/` |

#### B. Admin Management

| Fitur | Area kode awal |
| --- | --- |
| Review Moderation | Baru; `admin/` |
| Book Request Management | Baru; `admin/` |
| Admin Feedback Dashboard | Baru; `admin/` |
| Search Analytics Dashboard | Baru; `admin/`, `reports/` |

#### C. Admin Authentication

| Fitur | Area kode awal |
| --- | --- |
| Clean Up Staff Login | `shared/login.php`, `admin/staff_*`, `classes/Staff*.php` |
| Shared Password Reset Token Helper | Alur yang sudah ada: `admin/staff_pwd_forget*.php`, `admin/staff_pwd_newset_form.php`, `circ/mbr_pwd_reset*.php` |
| Unified Password Reset Workflow | Menyatukan reset sandi staf (`admin/staff_pwd_*`) dan anggota (`circ/mbr_pwd_reset*`) |

**Tanggung jawab:** Mengelola data bibliografi, genre, rekomendasi, akun staf, dan dashboard administrasi.
