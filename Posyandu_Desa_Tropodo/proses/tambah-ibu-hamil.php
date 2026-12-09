<?php
require_once '../includes/auth.php';
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
cekRoleAdminAtauBidan();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../data-ibu-hamil.php');
    exit;
}

$nama           = trim($_POST['nama'] ?? '');
$nik            = trim($_POST['nik'] ?? '');
$tgl_lahir      = trim($_POST['tanggal_lahir'] ?? '');
$umurInput      = (int)($_POST['umur'] ?? 0);
$no_telp        = trim($_POST['no_telepon'] ?? '');
$alamat         = trim($_POST['alamat'] ?? '');
$usiaInput     = trim($_POST['usia_kehamilan'] ?? '');
$usia_hamil     = $usiaInput === '' ? null : (ctype_digit($usiaInput) ? (int)$usiaInput : null);
$hpl            = !empty($_POST['hpl']) ? trim($_POST['hpl']) : null;
$berat          = (float)($_POST['berat_badan'] ?? 0);
$lingkarKepala  = !empty($_POST['lingkar_kepala']) ? (float)$_POST['lingkar_kepala'] : null;
$lingkarLengan  = !empty($_POST['lingkar_lengan']) ? (float)$_POST['lingkar_lengan'] : null;
$tekanan        = trim($_POST['tekanan_darah'] ?? '');
$tgl_periksa    = trim($_POST['tanggal_periksa'] ?? '') ?: date('Y-m-d');
$posyanduId     = (int)($_POST['posyandu_id'] ?? 0);
$statusPeserta  = trim($_POST['status_peserta'] ?? 'Aktif');
if (!in_array($statusPeserta, ['Aktif', 'Sudah Tidak Hamil'], true)) $statusPeserta = 'Aktif';
if (isPetugas()) { $assigned = getAssignedPosyanduId(); if (!$assigned) { header('Location: ../login.php?error=akses_ditolak'); exit; } $posyanduId = (int)$assigned; }
$tanggalPemeriksaan = DateTime::createFromFormat('!Y-m-d', $tgl_periksa);
$tanggalLahir = DateTime::createFromFormat('!Y-m-d', $tgl_lahir);
if (($usiaInput !== '' && ($usia_hamil === null || $usia_hamil < 1 || $usia_hamil > 45)) || !$tanggalPemeriksaan || $tanggalPemeriksaan->format('Y-m-d') !== $tgl_periksa || !$tanggalLahir || $tanggalLahir->format('Y-m-d') !== $tgl_lahir) {
    header('Location: ../tambah-ibu-hamil.php?error=validasi');
    exit;
}
if ($usia_hamil !== null) {
    $tanggalPemeriksaan->modify('+' . ((40 - $usia_hamil) * 7) . ' days');
    $hpl = $tanggalPemeriksaan->format('Y-m-d');
} else {
    $hpl = null;
}

if ($nama === '' || $nik === '' || $tgl_lahir === '' || $posyanduId <= 0) {
    header('Location: ../tambah-ibu-hamil.php?error=validasi');
    exit;
}

$umur = $umurInput > 0 ? $umurInput : (int)date_diff(date_create($tgl_lahir), date_create())->y;

$cekTabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'ibu_hamil'");
if (mysqli_num_rows($cekTabel) > 0) {
    // Cek kolom lingkar_kepala & lingkar_lengan
    $cekCol = mysqli_query($koneksi, "SHOW COLUMNS FROM ibu_hamil LIKE 'lingkar_kepala'");
    if (mysqli_num_rows($cekCol) > 0) {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO ibu_hamil (posyandu_id, nik, nama, tanggal_lahir, umur, alamat, no_telepon, usia_kehamilan, hpl, berat_badan, lingkar_kepala, lingkar_lengan, tekanan_darah, tanggal_periksa, status_peserta, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, 'isssissisdddsss', $posyanduId, $nik, $nama, $tgl_lahir, $umur, $alamat, $no_telp, $usia_hamil, $hpl, $berat, $lingkarKepala, $lingkarLengan, $tekanan, $tgl_periksa, $statusPeserta);
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO ibu_hamil (posyandu_id, nik, nama, tanggal_lahir, umur, alamat, no_telepon, usia_kehamilan, hpl, berat_badan, tekanan_darah, tanggal_periksa, status_peserta, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, 'isssissisddss', $posyanduId, $nik, $nama, $tgl_lahir, $umur, $alamat, $no_telp, $usia_hamil, $hpl, $berat, $tekanan, $tgl_periksa, $statusPeserta);
    }
    mysqli_stmt_execute($stmt);
} else {
    // Fallback simpan ke balita dengan kategori ibu_hamil
    $stmt = mysqli_prepare($koneksi, "INSERT INTO balita (posyandu_id, kategori, nama, nik, ttl, umur, jk, berat, tinggi, status, status_peserta, created_at, updated_at) VALUES (?, 'ibu_hamil', ?, ?, ?, ?, 'P', ?, 0, 'Normal', ?, NOW(), NOW())");
    mysqli_stmt_bind_param($stmt, 'isssids', $posyanduId, $nama, $nik, $tgl_lahir, $umur, $berat, $statusPeserta);
    mysqli_stmt_execute($stmt);
}

header('Location: ../data-ibu-hamil.php?sukses=tambah');
exit;
