-- Migrasi V4: akun Petugas satu Posyandu per akun dan status peserta.
USE posyandu_tropodo;
ALTER TABLE users
  MODIFY COLUMN role ENUM('admin','bidan','petugas') NOT NULL DEFAULT 'petugas',
  ADD COLUMN IF NOT EXISTS posyandu_id INT NULL DEFAULT NULL AFTER role;
ALTER TABLE balita
  ADD COLUMN IF NOT EXISTS status_peserta VARCHAR(30) NOT NULL DEFAULT 'Aktif' AFTER status;
ALTER TABLE lansia
  ADD COLUMN IF NOT EXISTS status_peserta VARCHAR(30) NOT NULL DEFAULT 'Aktif' AFTER tanggal_periksa;
ALTER TABLE ibu_hamil
  ADD COLUMN IF NOT EXISTS status_peserta VARCHAR(30) NOT NULL DEFAULT 'Aktif' AFTER tanggal_periksa;
-- Akun baru dibuat melalui run_migration.php agar password di-hash oleh PHP.
-- Username petugas1..petugas8, password awal petugas123; masing-masing dipasangkan ke Posyandu dengan ID sama.
