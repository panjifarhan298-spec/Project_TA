<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/login-activity.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    header("Location: ../login.php?error=gagal");
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT id, username, password, nama, role, posyandu_id FROM users WHERE username = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if ($user && password_verify($password, $user['password'])) {
    try {
        if (!catatAktivitasLogin(
            $koneksi,
            (int) $user['id'],
            $user['nama'],
            $user['username'],
            $user['role']
        )) {
            error_log('Gagal menyimpan aktivitas login untuk user ID ' . (int) $user['id']);
        }
    } catch (mysqli_sql_exception $exception) {
        error_log('Gagal menyimpan aktivitas login: ' . $exception->getMessage());
    }

    $_SESSION['user_id']     = $user['id'];
    $_SESSION['id']          = $user['id'];
    $_SESSION['username']    = $user['username'];
    $_SESSION['nama']        = $user['nama'];
    $_SESSION['role']        = $user['role'];
    $_SESSION['posyandu_id'] = !empty($user['posyandu_id']) ? (int)$user['posyandu_id'] : null;

    // Fallback jika posyandu_id belum terisi tapi username bidan1..bidan8
    if ($user['role'] === 'bidan' && empty($_SESSION['posyandu_id']) && preg_match('/^bidan([1-8])$/i', $user['username'], $m)) {
        $_SESSION['posyandu_id'] = (int)$m[1];
    }

    if ($user['role'] === 'admin') {
        header("Location: ../dashboard-admin.php");
    } elseif ($user['role'] === 'petugas') {
        header("Location: ../data-balita.php");
    } else {
        header("Location: ../dashboard-bidan.php");
    }
    exit;
} else {
    header("Location: ../login.php?error=gagal");
    exit;
}
