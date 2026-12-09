<?php
require_once '../includes/auth.php';
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
cekRoleAdminAtauBidan();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../data-lansia.php');
    exit;
}

$id              = (int)($_POST['id'] ?? 0);
$tabelAda        = ($_POST['tabel_ada'] ?? '0') === '1';
$nama            = trim($_POST['nama'] ?? '');
$nik             = trim($_POST['nik'] ?? '');
$jk              = trim($_POST['jenis_kelamin'] ?? '');
$tgl_lahir       = trim($_POST['tanggal_lahir'] ?? '');
$umurInput       = (int)($_POST['umur'] ?? 0);
$no_telp         = trim($_POST['no_telepon'] ?? '');
$alamat          = trim($_POST['alamat'] ?? '');
$berat           = (float)($_POST['berat_badan'] ?? 0);
$penyakitKronis  = trim($_POST['penyakit_kronis'] ?? '') ?: 'Tidak Ada';
$tekanan         = trim($_POST['tekanan_darah'] ?? '');
$tgl_periksa     = trim($_POST['tanggal_periksa'] ?? '') ?: date('Y-m-d');
$posyanduId      = (int)($_POST['posyandu_id'] ?? 0);
$statusPeserta   = trim($_POST['status_peserta'] ?? 'Aktif');
if (!in_array($statusPeserta, ['Aktif', 'Telah Meninggal'], true)) $statusPeserta = 'Aktif';

if ($id <= 0 || $nama === '' || $nik === '' || !in_array($jk, ['L', 'P']) || $tgl_lahir === '' || $posyanduId <= 0) {
    header('Location: ../edit-lansia.php?id=' . $id . '&error=validasi');
    exit;
}

if (isPetugas()) {
    $assigned = getAssignedPosyanduId();
    $checkOwned = mysqli_prepare($koneksi, "SELECT posyandu_id FROM lansia WHERE id=? LIMIT 1");
    mysqli_stmt_bind_param($checkOwned, 'i', $id);
    mysqli_stmt_execute($checkOwned);
    $owned = mysqli_fetch_assoc(mysqli_stmt_get_result($checkOwned));
    if (!$assigned || !$owned || !validasiAksesPosyandu($owned['posyandu_id'])) { header('Location: ../data-lansia.php?error=akses_ditolak'); exit; }
    $posyanduId = (int)$assigned;
}

$umur = $umurInput > 0 ? $umurInput : (int)date_diff(date_create($tgl_lahir), date_create())->y;

if ($tabelAda) {
    // Cek kolom penyakit_kronis
    $cekCol = mysqli_query($koneksi, "SHOW COLUMNS FROM lansia LIKE 'penyakit_kronis'");
    if (mysqli_num_rows($cekCol) > 0) {
        $stmt = mysqli_prepare($koneksi, "UPDATE lansia SET posyandu_id=?, nik=?, nama=?, jenis_kelamin=?, tanggal_lahir=?, umur=?, alamat=?, no_telepon=?, berat_badan=?, penyakit_kronis=?, tekanan_darah=?, tanggal_periksa=?, status_peserta=?, updated_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'issssissdssssi', $posyanduId, $nik, $nama, $jk, $tgl_lahir, $umur, $alamat, $no_telp, $berat, $penyakitKronis, $tekanan, $tgl_periksa, $statusPeserta, $id);
    } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE lansia SET posyandu_id=?, nik=?, nama=?, jenis_kelamin=?, tanggal_lahir=?, umur=?, alamat=?, no_telepon=?, berat_badan=?, tekanan_darah=?, tanggal_periksa=?, status_peserta=?, updated_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'issssissdsssi', $posyanduId, $nik, $nama, $jk, $tgl_lahir, $umur, $alamat, $no_telp, $berat, $tekanan, $tgl_periksa, $statusPeserta, $id);
    }
    mysqli_stmt_execute($stmt);
} else {
    $stmt = mysqli_prepare($koneksi, "UPDATE balita SET posyandu_id=?, nama=?, nik=?, ttl=?, umur=?, jk=?, berat=?, status_peserta=?, updated_at=NOW() WHERE id=? AND kategori='lansia'");
    mysqli_stmt_bind_param($stmt, 'isssisdsi', $posyanduId, $nama, $nik, $tgl_lahir, $umur, $jk, $berat, $statusPeserta, $id);
    mysqli_stmt_execute($stmt);
}

header('Location: ../data-lansia.php?sukses=edit');
exit;
