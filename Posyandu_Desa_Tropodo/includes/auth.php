<?php
/**
 * Proteksi Halaman Berdasarkan Role
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function cekLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /Posyandu_Desa_Tropodo/login.php");
        exit;
    }
}

function cekRole($role) {
    cekLogin();
    if ($_SESSION['role'] === $role) {
        return;
    }
    // Jika mengecek bidan atau petugas, perbolehkan role staf layanan (bidan & petugas)
    if (in_array($role, ['bidan', 'petugas'], true) && in_array($_SESSION['role'], ['bidan', 'petugas'], true)) {
        return;
    }
    header("Location: /Posyandu_Desa_Tropodo/login.php?error=akses_ditolak");
    exit;
}

function cekRoleAdminAtauBidan() {
    cekLogin();
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, ['admin', 'bidan', 'petugas'], true)) {
        header("Location: /Posyandu_Desa_Tropodo/login.php");
        exit;
    }

    if ($role === 'petugas') {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $route = strpos($script, '/proses/') !== false
            ? 'proses/' . basename($script)
            : basename($script);
        $routesPetugas = [
            'data-balita.php',
            'data-ibu-hamil.php',
            'data-lansia.php',
            'detail-balita.php',
            'detail-ibu-hamil.php',
            'detail-lansia.php',
            'edit-balita.php',
            'edit-ibu-hamil.php',
            'edit-lansia.php',
            'tambah-balita.php',
            'tambah-ibu-hamil.php',
            'tambah-lansia.php',
            'riwayat-pengukuran.php',
            'tambah-pengukuran.php',
            'template-import.php',
            'export-data.php',
            'proses/edit-balita.php',
            'proses/edit-ibu-hamil.php',
            'proses/edit-lansia.php',
            'proses/tambah-balita.php',
            'proses/tambah-ibu-hamil.php',
            'proses/tambah-lansia.php',
            'proses/tambah-pemeriksaan-ibu-hamil.php',
            'proses/tambah-pemeriksaan-lansia.php',
            'proses/tambah-pengukuran.php',
            'proses/import-data.php',
        ];
        if (!in_array($route, $routesPetugas, true)) {
            header("Location: /Posyandu_Desa_Tropodo/data-balita.php?error=akses_ditolak");
            exit;
        }
    }
}

/**
 * Helper pemeriksaan role pengguna
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isBidan() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'bidan';
}

function isPetugas() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'petugas';
}

/**
 * Ambil ID Posyandu yang ditugaskan untuk pengguna (khususnya Bidan)
 */
function getAssignedPosyanduId() {
    if (!isset($_SESSION['user_id'])) return null;
    if (!in_array($_SESSION['role'] ?? '', ['bidan', 'petugas'], true)) return null;

    global $koneksi;
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        $uid = (int)$_SESSION['user_id'];
        $q = mysqli_query($koneksi, "SELECT posyandu_id FROM users WHERE id = $uid LIMIT 1");
        if ($q && ($row = mysqli_fetch_assoc($q)) && !empty($row['posyandu_id'])) {
            $_SESSION['posyandu_id'] = (int)$row['posyandu_id'];
            return (int)$row['posyandu_id'];
        }
    }

    // Petugas wajib memiliki penugasan eksplisit di database; jangan gunakan fallback nama akun.
    if (isPetugas()) {
        $_SESSION['posyandu_id'] = null;
        return null;
    }

    // Fallback hanya untuk akun Bidan lama yang memakai pola bidan1..8.
    $prefix = 'bidan';
    if (isset($_SESSION['username']) && preg_match('/^' . $prefix . '([1-8])$/i', $_SESSION['username'], $matches)) {
        $_SESSION['posyandu_id'] = (int)$matches[1];
        return (int)$matches[1];
    }
    $_SESSION['posyandu_id'] = null;
    return null;
}

/**
 * Ambil nama Posyandu yang ditugaskan
 */
function getAssignedPosyanduNama() {
    $pid = getAssignedPosyanduId();
    if ($pid) {
        return 'Posyandu Tropodo ' . $pid;
    }
    return null;
}

/**
 * Validasi apakah user memiliki akses ke posyandu tertentu
 */
function validasiAksesPosyandu($posyanduId) {
    if (isAdmin()) {
        return true;
    }
    if (isPetugas()) {
        $assigned = getAssignedPosyanduId();
        return $assigned !== null && (int)$assigned === (int)$posyanduId;
    }
    if (isBidan()) {
        $assigned = getAssignedPosyanduId();
        return $assigned === null || (int)$assigned === (int)$posyanduId;
    }
    return true;
}
