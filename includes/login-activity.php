<?php
/**
 * Panggil catatAktivitasLogin($koneksi) segera setelah kredensial login berhasil.
 * Tabelnya dibuat oleh database/20261112_aktivitas_login.sql.
 */
function resetAktivitasLoginOtomatis(mysqli $koneksi, int $hariRetensi = 7): bool
{
    $hari = max(1, $hariRetensi);
    $stmt = mysqli_prepare($koneksi, 'DELETE FROM aktivitas_login WHERE login_at < DATE_SUB(NOW(), INTERVAL ? DAY)');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $hari);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function catatAktivitasLogin(mysqli $koneksi, ?int $userId = null, ?string $nama = null, ?string $username = null, ?string $role = null): bool
{
    // Bersihkan riwayat login yang sudah lebih dari 1 minggu (7 hari)
    resetAktivitasLoginOtomatis($koneksi, 7);

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
    $stmt = mysqli_prepare($koneksi, 'INSERT INTO aktivitas_login (user_id, nama, username, role, ip_address, user_agent, login_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 'isssss', $userId, $nama, $username, $role, $ip, $userAgent);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}
