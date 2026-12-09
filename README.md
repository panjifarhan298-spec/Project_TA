# PENTING BALITA — Desa Tropodo

Website ini adalah Sistem Informasi Posyandu berbasis **PHP Native, MySQL/MariaDB, Bootstrap 5, Tailwind CSS, Chart.js, Font Awesome, dan JavaScript**. Source code disusun agar dapat langsung diletakkan di `C:\xampp\htdocs\Posyandu_Desa_Tropodo` dan dibuka melalui `http://localhost/Posyandu_Desa_Tropodo/`.

## Fitur utama

Sistem menyediakan tepat **8 Posyandu Tropodo**, data Balita, Ibu Hamil, dan Lansia terpisah berdasarkan Posyandu, dashboard Admin dan Bidan, pencarian serta filter data, detail dan edit data, upload foto, impor data CSV untuk ketiga kategori, serta riwayat pengukuran Balita dan riwayat pemeriksaan Ibu Hamil/Lansia yang tersimpan per kunjungan. Template CSV dan panduan kolom tersedia melalui tombol **Import CSV** pada masing-masing halaman data. Impor hanya memproses file dengan baris valid, maksimal 1.000 baris dan 5 MB.

Terdapat tiga role: **Admin**, **Bidan**, dan **Petugas**. Admin dapat mengelola seluruh data serta akun pengguna. Bidan dapat mengelola data operasional dan layanan. Delapan akun Petugas disediakan, masing-masing hanya dapat mengakses satu Posyandu untuk data Balita, Ibu Hamil, dan Lansia beserta detail, tambah/edit, impor/ekspor, serta pemeriksaan terkait. Modul lain dan penghapusan data tidak tersedia untuk Petugas.

## Instalasi melalui XAMPP

Pertama, aktifkan modul **Apache** dan **MySQL** pada XAMPP. Salin folder `Posyandu_Desa_Tropodo` ke `C:\xampp\htdocs\`. Pastikan folder `assets/upload/` memiliki izin tulis untuk menyimpan foto balita.

Selanjutnya, buka `http://localhost/phpmyadmin`, buat atau pilih database `posyandu_tropodo`, kemudian pilih menu **Import** dan unggah file `database/posyandu_tropodo.sql`. File SQL tersebut membuat empat tabel (`users`, `posyandu`, `balita`, dan `pengukuran`) serta mengisi tepat delapan Posyandu default. Setelah itu, jalankan sekali `http://localhost/Posyandu_Desa_Tropodo/database/run_migration.php`. Migrasi ini menyiapkan tabel kategori dan riwayat pemeriksaan, kolom HPL serta status peserta, dan delapan akun Petugas. Migrasi aman dijalankan ulang.

Setelah migrasi selesai, buka sekali `http://localhost/Posyandu_Desa_Tropodo/database/install_users.php`. Script tersebut membuat akun default Admin dan Bidan menggunakan `password_hash()`. Demi keamanan, hapus atau pindahkan file `database/install_users.php` setelah akun berhasil dibuat.

## Hosting aplikasi PHP

Untuk hosting aplikasi, unggah isi proyek ke document root hosting yang mendukung PHP dan MySQL/MariaDB. `index.php` di root menjadi halaman utama; pastikan hosting mengatur `index.php` sebagai default directory index (umumnya sudah aktif), lalu sesuaikan konfigurasi database di `config/koneksi.php`.

Workflow `.github/workflows/pages.yml` secara terpisah memublikasikan halaman informasi statis ke GitHub Pages saat ada push ke branch `main` atau `master`. Workflow membuat halaman redirect statisnya sendiri; halaman tersebut hanya untuk informasi dan tidak menjalankan login, database, atau fitur PHP. Pilih **Settings → Pages → GitHub Actions** untuk publikasi Pages, atau jalankan workflow manual dari tab **Actions**.

## Akun default

| Role | Username | Password | Akses utama |
|---|---|---|---|
| Admin | `admin` | `admin123` | Akses penuh dashboard, balita, pengukuran, grafik, Posyandu, dan user Bidan |
| Bidan | `bidan` | `bidan123` | Dashboard operasional, balita, pengukuran, grafik, dan delapan Posyandu |
| Petugas 1–8 | `petugas1` sampai `petugas8` | `petugas123` | Satu akun hanya dapat mengakses satu Posyandu |

Migrasi memasangkan `petugas1` sampai `petugas8` dengan Posyandu Tropodo 1 sampai 8. Segera ganti semua password awal setelah login. Password tidak disimpan dalam plaintext; proses login menggunakan `password_verify()` dan pembuatan akun menggunakan `password_hash()`.

## Struktur folder

```text
Posyandu_Desa_Tropodo/
├── index.php
├── login.php
├── logout.php
├── dashboard-admin.php
├── dashboard-bidan.php
├── data-balita.php
├── data-ibu-hamil.php
├── data-lansia.php
├── tambah-balita.php
├── edit-balita.php
├── detail-balita.php
├── detail-ibu-hamil.php
├── detail-lansia.php
├── tambah-pengukuran.php
├── riwayat-pengukuran.php
├── grafik.php
├── data-posyandu.php
├── manajemen-user.php
├── tambah-user.php
├── edit-user.php
├── config/koneksi.php
├── includes/{auth,functions,header,footer,navbar,sidebar,dashboard-data}.php
├── proses/*.php
├── assets/css/style.css
├── assets/js/script.js
├── assets/img/
├── assets/upload/
└── database/posyandu_tropodo.sql
```

## Keamanan dan validasi

Query dinamis menggunakan prepared statement `mysqli`, session dilindungi dengan `session_regenerate_id(true)` saat login, output halaman disaring dengan `htmlspecialchars()`, file foto divalidasi berdasarkan MIME type dan ukuran maksimum 2 MB, dan halaman manajemen user dilindungi dengan pengecekan role Admin. Penghapusan balita hanya tersedia untuk Admin, sementara penghapusan akun dibatasi pada role Bidan sehingga Admin tidak dapat menghapus dirinya sendiri.

## Catatan desain

Tema yang dipakai adalah **Pita & Catatan Kesehatan**. Palet utama menggunakan Tropodo Bloom `#D879C5`, biru aqua `#69B6CC`, putih hangat `#FFF7FB`, dan plum `#3E3040`, dengan status Normal `#55C96F`, Berisiko `#F2A63B`, serta Stunting `#EA6372`. Font menggunakan Fraunces untuk heading dan angka, serta DM Sans untuk body, tabel, dan kontrol.
# Project_TA
