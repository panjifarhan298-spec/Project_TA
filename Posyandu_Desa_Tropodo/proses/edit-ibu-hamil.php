<?php
require_once '../includes/auth.php';
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
cekRoleAdminAtauBidan();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../data-ibu-hamil.php');
    exit;
}

$id             = (int)($_POST['id'] ?? 0);
$tabelAda       = ($_POST['tabel_ada'] ?? '0') === '1';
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
$tanggalPemeriksaan = DateTime::createFromFormat('!Y-m-d', $tgl_periksa);
$tanggalLahir = DateTime::createFromFormat('!Y-m-d', $tgl_lahir);
if (($usiaInput !== '' && ($usia_hamil === null || $usia_hamil < 1 || $usia_hamil > 45)) || !$tanggalPemeriksaan || $tanggalPemeriksaan->format('Y-m-d') !== $tgl_periksa || !$tanggalLahir || $tanggalLahir->format('Y-m-d') !== $tgl_lahir) {
    header('Location: ../edit-ibu-hamil.php?id=' . $id . '&error=validasi');
    exit;
}
if ($usia_hamil !== null) {
    $tanggalPemeriksaan->modify('+' . ((40 - $usia_hamil) * 7) . ' days');
    $hpl = $tanggalPemeriksaan->format('Y-m-d');
}

if ($id <= 0 || $nama === '' || $nik === '' || $tgl_lahir === '' || $posyanduId <= 0) {
    header('Location: ../edit-ibu-hamil.php?id=' . $id . '&error=validasi');
    exit;
}

if (isPetugas()) {
    $assigned = getAssignedPosyanduId();
    $checkOwned = mysqli_prepare($koneksi, "SELECT posyandu_id FROM ibu_hamil WHERE id=? LIMIT 1");
    mysqli_stmt_bind_param($checkOwned, 'i', $id);
    mysqli_stmt_execute($checkOwned);
    $owned = mysqli_fetch_assoc(mysqli_stmt_get_result($checkOwned));
    if (!$assigned || !$owned || !validasiAksesPosyandu($owned['posyandu_id'])) { header('Location: ../data-ibu-hamil.php?error=akses_ditolak'); exit; }
    $posyanduId = (int)$assigned;
}

$umur = $umurInput > 0 ? $umurInput : (int)date_diff(date_create($tgl_lahir), date_create())->y;

if ($tabelAda) {
    $cekCol = mysqli_query($koneksi, "SHOW COLUMNS FROM ibu_hamil LIKE 'lingkar_kepala'");
    if (mysqli_num_rows($cekCol) > 0) {
        $stmt = mysqli_prepare($koneksi, "UPDATE ibu_hamil SET posyandu_id=?, nik=?, nama=?, tanggal_lahir=?, umur=?, alamat=?, no_telepon=?, usia_kehamilan=?, hpl=?, berat_badan=?, lingkar_kepala=?, lingkar_lengan=?, tekanan_darah=?, tanggal_periksa=?, status_peserta=?, updated_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'isssissisdddsssi', $posyanduId, $nik, $nama, $tgl_lahir, $umur, $alamat, $no_telp, $usia_hamil, $hpl, $berat, $lingkarKepala, $lingkarLengan, $tekanan, $tgl_periksa, $statusPeserta, $id);
    } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE ibu_hamil SET posyandu_id=?, nik=?, nama=?, tanggal_lahir=?, umur=?, alamat=?, no_telepon=?, usia_kehamilan=?, hpl=?, berat_badan=?, tekanan_darah=?, tanggal_periksa=?, status_peserta=?, updated_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'isssissisddssi', $posyanduId, $nik, $nama, $tgl_lahir, $umur, $alamat, $no_telp, $usia_hamil, $hpl, $berat, $tekanan, $tgl_periksa, $statusPeserta, $id);
    }
    mysqli_stmt_execute($stmt);
} else {
    $stmt = mysqli_prepare($koneksi, "UPDATE balita SET posyandu_id=?, nama=?, nik=?, ttl=?, umur=?, berat=?, updated_at=NOW() WHERE id=? AND kategori='ibu_hamil'");
    mysqli_stmt_bind_param($stmt, 'isssidi', $posyanduId, $nama, $nik, $tgl_lahir, $umur, $berat, $id);
    mysqli_stmt_execute($stmt);
}

header('Location: ../data-ibu-hamil.php?sukses=edit');
exit;
