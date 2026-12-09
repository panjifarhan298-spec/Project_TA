<?php
require_once '../includes/auth.php';
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../manajemen-user.php");
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$posyanduRaw = trim($_POST['posyandu_id'] ?? '');
$posyanduId = $posyanduRaw !== '' ? (int)$posyanduRaw : null;

if ($id <= 0) {
    header("Location: ../manajemen-user.php?error=posyandu");
    exit;
}

$stmtUser = mysqli_prepare($koneksi, "SELECT id, role FROM users WHERE id = ? AND role != 'admin' LIMIT 1");
mysqli_stmt_bind_param($stmtUser, 'i', $id);
mysqli_stmt_execute($stmtUser);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtUser));

if (!$user) {
    header("Location: ../manajemen-user.php?error=posyandu");
    exit;
}

if ($user['role'] === 'bidan' && ($posyanduId === null || $posyanduId <= 0)) {
    header("Location: ../manajemen-user.php?error=posyandu");
    exit;
}

if ($posyanduId !== null && $posyanduId > 0) {
    $stmtPos = mysqli_prepare($koneksi, "SELECT id FROM posyandu WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtPos, 'i', $posyanduId);
    mysqli_stmt_execute($stmtPos);
    if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmtPos))) {
        header("Location: ../manajemen-user.php?error=posyandu");
        exit;
    }
}

$stmtUp = mysqli_prepare($koneksi, "UPDATE users SET posyandu_id = ? WHERE id = ?");
mysqli_stmt_bind_param($stmtUp, 'ii', $posyanduId, $id);
mysqli_stmt_execute($stmtUp);

header("Location: ../manajemen-user.php?sukses=posyandu");
exit;
