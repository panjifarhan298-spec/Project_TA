
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../includes/auth.php';
require_once '../config/koneksi.php';
require_once '../includes/functions.php';

cekRoleAdminAtauBidan();

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../data-balita.php');
    exit;
}

// Mengambil data form
$id         = (int)($_POST['id'] ?? 0);
$nama       = trim($_POST['nama'] ?? '');
$nik        = trim($_POST['nik'] ?? '');
$ttl        = trim($_POST['ttl'] ?? '');
$jk         = trim($_POST['jk'] ?? '');
$pid        = (int)($_POST['posyandu_id'] ?? 0);
$berat      = (float)($_POST['berat'] ?? 0);
$tinggi     = (float)($_POST['tinggi'] ?? 0);
$ayah       = trim($_POST['nama_ayah'] ?? '');
$ibu        = trim($_POST['nama_ibu'] ?? '');
$alamat     = trim($_POST['alamat'] ?? '');
$statusUser = trim($_POST['status'] ?? '');
$statusPeserta = trim($_POST['status_peserta'] ?? 'Aktif');
$tglPeriksa = trim($_POST['tanggal_periksa'] ?? '');

$kategori = 'balita';

if (!in_array($statusPeserta, ['Aktif', 'Sudah Remaja'], true)) {
    $statusPeserta = 'Aktif';
}

if ($tglPeriksa === '') {
    $tglPeriksa = date('Y-m-d');
}

// Validasi data
if (
    $id <= 0 ||
    $nama === '' ||
    $nik === '' ||
    $ttl === '' ||
    !in_array($jk, ['L', 'P'], true) ||
    $pid <= 0 ||
    $berat <= 0 ||
    $tinggi <= 0
) {
    header("Location: ../edit-balita.php?id=$id&error=validasi");
    exit;
}

// Mengambil data balita
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id, foto, posyandu_id FROM balita
     WHERE id = ? AND kategori = 'balita'"
);

if (!$stmt) {
    error_log(mysqli_error($koneksi));
    die("Gagal menyiapkan pemeriksaan data balita.");
}

mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);

$balitaLama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$balitaLama) {
    header('Location: ../data-balita.php?error=data_tidak_ditemukan');
    exit;
}

// Validasi akses bidan/petugas
if (isPetugas()) {
    $assigned = (int)(getAssignedPosyanduId() ?? 0);

    if (
        $assigned <= 0 ||
        !validasiAksesPosyandu($balitaLama['posyandu_id']) ||
        $pid !== $assigned
    ) {
        header('Location: ../data-balita.php?error=akses_ditolak');
        exit;
    }

    $pid = $assigned;
} else {
    // Pastikan posyandu tujuan tersedia
    $cekPosyandu = mysqli_prepare(
        $koneksi,
        "SELECT id FROM posyandu WHERE id = ?"
    );

    mysqli_stmt_bind_param($cekPosyandu, 'i', $pid);
    mysqli_stmt_execute($cekPosyandu);

    $posyanduAda = mysqli_fetch_assoc(
        mysqli_stmt_get_result($cekPosyandu)
    );

    mysqli_stmt_close($cekPosyandu);

    if (!$posyanduAda) {
        header("Location: ../edit-balita.php?id=$id&error=posyandu");
        exit;
    }
}

// Foto lama tetap digunakan jika tidak mengganti foto
$foto = $balitaLama['foto'] ?? null;

if (
    isset($_FILES['foto']) &&
    $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
) {
    if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        header("Location: ../edit-balita.php?id=$id&error=foto");
        exit;
    }

    $fotoBaru = uploadFoto('foto', '../assets/upload');

    if (!$fotoBaru) {
        header("Location: ../edit-balita.php?id=$id&error=upload");
        exit;
    }

    $foto = $fotoBaru;
}

// Menghitung umur dan status pertumbuhan
$umur = hitungUmurBulan($ttl);

$status = in_array(
    $statusUser,
    ['Normal', 'Berisiko', 'Stunting'],
    true
)
    ? $statusUser
    : hitungStatusBalita($umur, $tinggi, $berat);

// Memeriksa kolom database
$kolom = [];

$resultKolom = mysqli_query($koneksi, "SHOW COLUMNS FROM balita");

if (!$resultKolom) {
    error_log(mysqli_error($koneksi));
    die("Gagal memeriksa struktur tabel balita.");
}

while ($row = mysqli_fetch_assoc($resultKolom)) {
    $kolom[] = $row['Field'];
}

$hasAlamat = in_array('alamat', $kolom, true);
$hasTanggalPeriksa = in_array('tanggal_periksa', $kolom, true);
$hasStatusPeserta = in_array('status_peserta', $kolom, true);
$hasUpdatedAt = in_array('updated_at', $kolom, true);

// Menyusun query UPDATE
$set = [
    'posyandu_id = ?',
    'kategori = ?',
    'nama = ?',
    'nama_ayah = ?',
    'nama_ibu = ?',
    'nik = ?',
    'ttl = ?',
    'umur = ?',
    'jk = ?',
    'foto = ?',
    'berat = ?',
    'tinggi = ?',
    'status = ?'
];

$values = [
    $pid,
    $kategori,
    $nama,
    $ayah,
    $ibu,
    $nik,
    $ttl,
    $umur,
    $jk,
    $foto,
    $berat,
    $tinggi,
    $status
];

$types = 'issssssissdds';

// Kolom alamat
if ($hasAlamat) {
    $set[] = 'alamat = ?';
    $values[] = $alamat;
    $types .= 's';
}

// Status peserta
if ($hasStatusPeserta) {
    $set[] = 'status_peserta = ?';
    $values[] = $statusPeserta;
    $types .= 's';
}

// Tanggal pemeriksaan
if ($hasTanggalPeriksa) {
    $set[] = 'tanggal_periksa = ?';
    $values[] = $tglPeriksa;
    $types .= 's';
}

// Updated at
if ($hasUpdatedAt) {
    $set[] = 'updated_at = NOW()';
}

// ID balita
$values[] = $id;
$types .= 'i';

$sql = "UPDATE balita SET " . implode(', ', $set) .
       " WHERE id = ? AND kategori = 'balita'";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    error_log("Prepare UPDATE gagal: " . mysqli_error($koneksi));
    die("Gagal menyiapkan proses penyimpanan data.");
}

// Binding parameter secara dinamis
$bindValues = [];

foreach ($values as $key => &$value) {
    $bindValues[$key] = &$value;
}

unset($value);

$bindResult = mysqli_stmt_bind_param(
    $stmt,
    $types,
    ...$bindValues
);

if (!$bindResult) {
    error_log("Bind parameter gagal: " . mysqli_stmt_error($stmt));
    die("Gagal menghubungkan data penyimpanan.");
}

// Menjalankan UPDATE
if (!mysqli_stmt_execute($stmt)) {
    error_log("UPDATE balita gagal: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die("Gagal menyimpan perubahan data balita.");
}

mysqli_stmt_close($stmt);

// Berhasil
header('Location: ../data-balita.php?sukses=edit');
exit;
