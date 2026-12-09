-- =========================================================
-- Migration V3: 1 User Bidan = 1 Posyandu (Total 8 Bidan)
-- =========================================================

USE posyandu_tropodo;

-- 1. Pastikan kolom posyandu_id ada pada tabel users
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS posyandu_id INT NULL DEFAULT NULL AFTER role;

CREATE INDEX IF NOT EXISTS idx_users_posyandu ON users(posyandu_id);

-- 2. Hapus akun bidan lama yang tidak terikat ke posyandu spesifik
DELETE FROM users WHERE role = 'bidan' AND username NOT IN ('bidan1','bidan2','bidan3','bidan4','bidan5','bidan6','bidan7','bidan8');

-- 3. Buat 8 user Bidan (bidan1 .. bidan8), masing-masing terikat ke 1 Posyandu (id 1 .. 8)
-- Password default semua bidan: bidan123
INSERT INTO users (username, password, nama, role, posyandu_id)
SELECT CONCAT('bidan', p.id),
       '$2y$10$hH3pGnb3Ib9f.Jaj3BlX2eL7h0e4LcGFc.Itwm0ufoPFHdnzUODFy',
       CONCAT('Bidan ', p.nama),
       'bidan',
       p.id
FROM posyandu p
ORDER BY p.id ASC
ON DUPLICATE KEY UPDATE
  nama = VALUES(nama),
  role = 'bidan',
  posyandu_id = VALUES(posyandu_id);
