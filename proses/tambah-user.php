<?php
require_once '../includes/auth.php';
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../tambah-user.php');
    exit;
}

$nama = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$role = trim($_POST['role'] ?? 'petugas');
$password = trim($_POST['password'] ?? '');
$konfirmasi = trim($_POST['konfirmasi_password'] ?? '');
$posyanduId = (int)($_POST['posyandu_id'] ?? 0);
@mysqli_query($koneksi, "ALTER TABLE users ADD COLUMN IF NOT EXISTS posyandu_id INT NULL DEFAULT NULL AFTER role");
$cekRoleCol = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'role'");
$roleColInfo = mysqli_fetch_assoc($cekRoleCol);
if ($roleColInfo && strpos($roleColInfo['Type'], 'petugas') === false) {
    @mysqli_query($koneksi, "ALTER TABLE users MODIFY COLUMN role ENUM('admin','bidan','petugas') NOT NULL DEFAULT 'petugas'");
}

$redirectError = '../tambah-user.php?error=';

if ($nama === '' || strlen($nama) > 100) {
    header('Location: ' . $redirectError . 'nama');
    exit;
}

if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
    header('Location: ' . $redirectError . 'username');
    exit;
}

if (!in_array($role, ['bidan', 'petugas'], true)) {
    header('Location: ' . $redirectError . 'role');
    exit;
}

if ($role === 'petugas') {
    if ($posyanduId <= 0) {
        header('Location: ' . $redirectError . 'posyandu');
        exit;
    }
    $cekJumlah = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users WHERE role='petugas'");
    if ((int)(mysqli_fetch_assoc($cekJumlah)['total'] ?? 0) >= 8) {
        header('Location: ' . $redirectError . 'batas_petugas');
        exit;
    }
    $cekPosyandu = mysqli_prepare($koneksi, "SELECT id FROM posyandu WHERE id=? LIMIT 1");
    mysqli_stmt_bind_param($cekPosyandu, 'i', $posyanduId);
    mysqli_stmt_execute($cekPosyandu);
    if (!mysqli_fetch_assoc(mysqli_stmt_get_result($cekPosyandu))) {
        header('Location: ' . $redirectError . 'posyandu');
        exit;
    }
    $cekPenugasan = mysqli_prepare($koneksi, "SELECT id FROM users WHERE role='petugas' AND posyandu_id=? LIMIT 1");
    mysqli_stmt_bind_param($cekPenugasan, 'i', $posyanduId);
    mysqli_stmt_execute($cekPenugasan);
    if (mysqli_stmt_get_result($cekPenugasan)->num_rows > 0) {
        header('Location: ' . $redirectError . 'posyandu');
        exit;
    }
} else {
    $posyanduId = $posyanduId > 0 ? $posyanduId : null;
}

if (strlen($password) < 6 || $password !== $konfirmasi) {
    header('Location: ' . $redirectError . 'password');
    exit;
}

$stmtCek = mysqli_prepare($koneksi, 'SELECT id FROM users WHERE username = ? LIMIT 1');
mysqli_stmt_bind_param($stmtCek, 's', $username);
mysqli_stmt_execute($stmtCek);
$hasilCek = mysqli_stmt_get_result($stmtCek);

if (mysqli_num_rows($hasilCek) > 0) {
    header('Location: ' . $redirectError . 'username_terpakai');
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

// Pastikan skema mendukung role Petugas dan penugasan Posyandu.
@mysqli_query($koneksi, "ALTER TABLE users ADD COLUMN IF NOT EXISTS posyandu_id INT NULL DEFAULT NULL AFTER role");
$cekEnum = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'role'");
$colInfo = mysqli_fetch_assoc($cekEnum);
if ($colInfo && strpos($colInfo['Type'], 'petugas') === false) {
    @mysqli_query($koneksi, "ALTER TABLE users MODIFY COLUMN role ENUM('admin','bidan','petugas') NOT NULL DEFAULT 'petugas'");
}

// Simpan user baru
$stmt = mysqli_prepare($koneksi, "INSERT INTO users (username, password, nama, role, posyandu_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
mysqli_stmt_bind_param($stmt, 'ssssi', $username, $hash, $nama, $role, $posyanduId);
if (mysqli_stmt_execute($stmt)) {
    header('Location: ../manajemen-user.php?sukses=user');
} else {
    header('Location: ' . $redirectError . 'simpan');
}
exit;
