-- Admin Authentication (Bagian C): simpan jumlah salah login di database.
-- Jalankan sekali di phpMyAdmin (tab SQL) pada database OpenBiblio yang SUDAH ada.
-- Instalasi baru mendapat kolom ini dari install/0.8.1/sql/staff.sql.
-- Jika lupa dijalankan, StaffQuery menambahkan kolom ini otomatis saat login pertama.

ALTER TABLE staff ADD COLUMN login_attempts integer not null default 0;
