<?php
ob_start();
require_once '../includes/auth.php';
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
cekRoleAdminAtauBidan();

$halaman = [
    'balita' => '../data-balita.php',
    'ibu_hamil' => '../data-ibu-hamil.php',
    'lansia' => '../data-lansia.php',
];
$kategori = $_POST['kategori'] ?? '';
if (!isset($halaman[$kategori])) {
    http_response_code(400);
    exit('Kategori impor tidak valid.');
}
$redirect = $halaman[$kategori];
$assignedPosyandu = isPetugas() ? getAssignedPosyanduId() : null;
if (isPetugas() && !$assignedPosyandu) { http_response_code(403); exit('Akun Petugas belum memiliki penugasan Posyandu.'); }

function importSelesai($kategori, $hasil, $redirect) {
    $_SESSION['import_result'] = ['kategori' => $kategori] + $hasil;
    if (ob_get_level() > 0) ob_end_clean();
    header('Location: ' . $redirect);
    exit;
}

function importTanggal($nilai) {
    $nilai = trim($nilai);
    if ($nilai === '') return null;
    foreach (['!Y-m-d', '!d/m/Y'] as $format) {
        $tanggal = DateTime::createFromFormat($format, $nilai);
        $kesalahan = DateTime::getLastErrors();
        if ($tanggal && (!$kesalahan || (!$kesalahan['warning_count'] && !$kesalahan['error_count']))) {
            return $tanggal->format('Y-m-d');
        }
    }
    return false;
}

function importAngka($nilai) {
    $nilai = trim($nilai);
    if ($nilai === '') return null;
    $nilai = str_replace(',', '.', $nilai);
    return is_numeric($nilai) ? (float)$nilai : false;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirect);
    exit;
}

$token = $_SESSION['csrf_token'] ?? '';
if ($token === '' || !hash_equals($token, $_POST['csrf_token'] ?? '')) {
    importSelesai($kategori, ['error' => 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.'], $redirect);
}

$file = $_FILES['file_csv'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    importSelesai($kategori, ['error' => 'Pilih file CSV yang valid untuk diimpor.'], $redirect);
}
if ($file['size'] > 5 * 1024 * 1024 || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
    importSelesai($kategori, ['error' => 'File harus berformat .csv dan berukuran maksimal 5 MB.'], $redirect);
}

$handle = fopen($file['tmp_name'], 'r');
if (!$handle) {
    importSelesai($kategori, ['error' => 'File CSV tidak dapat dibaca.'], $redirect);
}

$barisAwal = fgets($handle);
if ($barisAwal === false) {
    fclose($handle);
    importSelesai($kategori, ['error' => 'File CSV kosong.'], $redirect);
}
$delimiter = substr_count($barisAwal, ';') > substr_count($barisAwal, ',') ? ';' : ',';
rewind($handle);
$headers = fgetcsv($handle, null, $delimiter);
if (!$headers) {
    fclose($handle);
    importSelesai($kategori, ['error' => 'Header CSV tidak dapat dibaca.'], $redirect);
}
$headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
$headers = array_map(static function ($header) {
    return strtolower(trim($header));
}, $headers);

$skema = [
    'balita' => [
        'table' => 'balita',
        'headers' => ['posyandu_id', 'nik', 'nama', 'ttl', 'jk', 'nama_ayah', 'nama_ibu', 'alamat', 'berat', 'tinggi', 'tanggal_periksa'],
        'required' => ['posyandu_id', 'nik', 'nama', 'ttl', 'jk', 'berat', 'tinggi'],
    ],
    'ibu_hamil' => [
        'table' => 'ibu_hamil',
        'headers' => ['posyandu_id', 'nik', 'nama', 'tanggal_lahir', 'alamat', 'no_telepon', 'usia_kehamilan', 'hpl', 'berat_badan', 'lingkar_kepala', 'lingkar_lengan', 'tekanan_darah', 'tanggal_periksa'],
        'required' => ['posyandu_id', 'nik', 'nama', 'tanggal_lahir'],
    ],
    'lansia' => [
        'table' => 'lansia',
        'headers' => ['posyandu_id', 'nik', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'alamat', 'no_telepon', 'berat_badan', 'penyakit_kronis', 'tekanan_darah', 'tanggal_periksa'],
        'required' => ['posyandu_id', 'nik', 'nama', 'jenis_kelamin', 'tanggal_lahir'],
    ],
];
$spec = $skema[$kategori];
$missing = array_diff($spec['required'], $headers);
$unexpected = array_diff($headers, $spec['headers']);
if ($missing || $unexpected || count($headers) !== count(array_unique($headers))) {
    fclose($handle);
    importSelesai($kategori, ['error' => 'Header CSV tidak sesuai template. Unduh template terbaru dan jangan ubah nama kolom.'], $redirect);
}

$tabelCheck = mysqli_query($koneksi, 'SHOW TABLES');
$tabelAda = false;
if ($tabelCheck) {
    while ($tableRow = mysqli_fetch_row($tabelCheck)) {
        if ($tableRow[0] === $spec['table']) $tabelAda = true;
    }
}
if (!$tabelAda) {
    fclose($handle);
    importSelesai($kategori, ['error' => 'Tabel data belum tersedia. Jalankan migrasi database terlebih dahulu.'], $redirect);
}

$posyanduIds = [];
$resPosyandu = mysqli_query($koneksi, 'SELECT id FROM posyandu');
while ($posyandu = mysqli_fetch_assoc($resPosyandu)) $posyanduIds[(int)$posyandu['id']] = true;
$rows = [];
$errors = [];
$nikDalamFile = [];
$nomorBaris = 1;

while (($values = fgetcsv($handle, null, $delimiter)) !== false) {
    $nomorBaris++;
    if (count($values) === 1 && trim((string)($values[0] ?? '')) === '') continue;
    if (count($values) !== count($headers)) {
        $errors[] = "Baris $nomorBaris: jumlah kolom tidak sesuai header.";
        continue;
    }
    $row = array_combine($headers, array_map(static function ($value) {
        return trim((string)$value);
    }, $values));
    foreach ($spec['headers'] as $header) {
        if (!array_key_exists($header, $row)) $row[$header] = '';
    }
    $lineErrors = [];
    $posyanduId = filter_var($row['posyandu_id'], FILTER_VALIDATE_INT);
    if (!$posyanduId || !isset($posyanduIds[$posyanduId])) $lineErrors[] = 'ID Posyandu tidak ditemukan';
    if (isPetugas() && (int)$posyanduId !== (int)$assignedPosyandu) $lineErrors[] = 'Petugas hanya dapat mengimpor data untuk Posyandu penugasannya';
    $nik = $row['nik'];
    if ($nik === '' || strlen($nik) > 20) $lineErrors[] = 'NIK wajib diisi (maksimal 20 karakter)';
    if ($row['nama'] === '' || preg_match('/^.{1,100}$/u', $row['nama']) !== 1) $lineErrors[] = 'Nama wajib diisi (maksimal 100 karakter)';
    if ($nik !== '') {
        if (isset($nikDalamFile[$nik])) $lineErrors[] = 'NIK duplikat di dalam file';
        $nikDalamFile[$nik] = true;
    }

    $tanggalLahir = importTanggal($kategori === 'balita' ? $row['ttl'] : $row['tanggal_lahir']);
    if ($tanggalLahir === false || $tanggalLahir === null) $lineErrors[] = 'Tanggal lahir tidak valid (YYYY-MM-DD atau DD/MM/YYYY)';
    elseif ($tanggalLahir > date('Y-m-d')) $lineErrors[] = 'Tanggal lahir tidak boleh di masa depan';

    $tanggalPeriksa = importTanggal($row['tanggal_periksa']);
    if ($tanggalPeriksa === false) $lineErrors[] = 'Tanggal periksa tidak valid';
    if ($tanggalPeriksa === null) $tanggalPeriksa = date('Y-m-d');

    if ($kategori === 'balita') {
        $jk = strtoupper($row['jk']);
        if (!in_array($jk, ['L', 'P'], true)) $lineErrors[] = 'Jenis kelamin balita harus L atau P';
        $berat = importAngka($row['berat']);
        $tinggi = importAngka($row['tinggi']);
        if ($berat === null || $berat === false || $berat <= 0 || $berat > 999.99) $lineErrors[] = 'Berat harus angka lebih dari 0';
        if ($tinggi === null || $tinggi === false || $tinggi <= 0 || $tinggi > 999.99) $lineErrors[] = 'Tinggi harus angka lebih dari 0';
        $data = compact('posyanduId', 'nik', 'jk', 'tanggalLahir', 'tanggalPeriksa', 'berat', 'tinggi');
        $data['nama'] = $row['nama'];
        $data['nama_ayah'] = $row['nama_ayah'];
        $data['nama_ibu'] = $row['nama_ibu'];
        $data['alamat'] = $row['alamat'];
    } elseif ($kategori === 'ibu_hamil') {
        $data = ['posyanduId' => $posyanduId, 'nik' => $nik, 'nama' => $row['nama'], 'tanggalLahir' => $tanggalLahir, 'tanggalPeriksa' => $tanggalPeriksa];
        foreach (['berat_badan', 'lingkar_kepala', 'lingkar_lengan'] as $field) {
            $number = importAngka($row[$field]);
            if ($number === false || ($number !== null && ($number < 0 || $number > 999.99))) $lineErrors[] = "$field harus angka positif";
            $data[$field] = $number;
        }
        $usia = $row['usia_kehamilan'] === '' ? null : filter_var($row['usia_kehamilan'], FILTER_VALIDATE_INT);
        if ($row['usia_kehamilan'] !== '' && ($usia === false || $usia < 1 || $usia > 45)) $lineErrors[] = 'Usia kehamilan harus antara 1 dan 45 minggu';
        $data['usia_kehamilan'] = $usia;
        $hpl = importTanggal($row['hpl']);
        if ($hpl === false) $lineErrors[] = 'HPL tidak valid';
        if ($usia !== null && $usia !== false && $usia >= 1 && $usia <= 45) {
            $dasarHPL = DateTime::createFromFormat('!Y-m-d', $tanggalPeriksa);
            if ($dasarHPL) { $dasarHPL->modify('+' . ((40 - $usia) * 7) . ' days'); $hpl = $dasarHPL->format('Y-m-d'); }
        }
        $data['hpl'] = $hpl;
        $data['alamat'] = $row['alamat'];
        $data['no_telepon'] = $row['no_telepon'];
        $data['tekanan_darah'] = $row['tekanan_darah'];
    } else {
        $jk = strtoupper($row['jenis_kelamin']);
        if (!in_array($jk, ['L', 'P'], true)) $lineErrors[] = 'Jenis kelamin harus L atau P';
        $berat = importAngka($row['berat_badan']);
        if ($berat === false || ($berat !== null && ($berat < 0 || $berat > 999.99))) $lineErrors[] = 'Berat badan harus angka positif';
        $data = compact('posyanduId', 'nik', 'jk', 'tanggalLahir', 'tanggalPeriksa', 'berat');
        $data['nama'] = $row['nama'];
        $data['alamat'] = $row['alamat'];
        $data['no_telepon'] = $row['no_telepon'];
        $data['penyakit_kronis'] = $row['penyakit_kronis'] ?: 'Tidak Ada';
        $data['tekanan_darah'] = $row['tekanan_darah'];
    }

    if ($nik !== '' && strlen($nik) <= 20) {
        $tableForDuplicate = $kategori === 'balita' ? 'balita' : $spec['table'];
        $check = mysqli_prepare($koneksi, "SELECT id FROM `$tableForDuplicate` WHERE nik=? LIMIT 1");
        mysqli_stmt_bind_param($check, 's', $nik);
        mysqli_stmt_execute($check);
        if (mysqli_stmt_get_result($check)->num_rows > 0) $lineErrors[] = 'NIK sudah terdaftar';
        mysqli_stmt_close($check);
    }

    if ($lineErrors) {
        $errors[] = "Baris $nomorBaris: " . implode(', ', array_unique($lineErrors)) . '.';
    } else {
        $rows[] = $data;
    }
    if (count($rows) + count($errors) > 1000) {
        $errors[] = 'Jumlah data melebihi batas maksimum 1.000 baris.';
        break;
    }
}
fclose($handle);

if (!$rows && !$errors) $errors[] = 'File tidak berisi data untuk diimpor.';
if ($errors) {
    importSelesai($kategori, ['error' => 'Tidak ada data yang diimpor karena ditemukan kesalahan.', 'errors' => array_slice($errors, 0, 10), 'error_count' => count($errors)], $redirect);
}

mysqli_begin_transaction($koneksi);
try {
    $inserted = 0;
    foreach ($rows as $data) {
        if ($kategori === 'balita') {
            $umur = hitungUmurBulan($data['tanggalLahir']);
            $status = hitungStatusBalita($umur, $data['tinggi'], $data['berat']);
            $kategoriBalita = 'balita';
            $foto = null;
            $stmt = mysqli_prepare($koneksi, "INSERT INTO balita (posyandu_id, kategori, nama, nama_ayah, nama_ibu, alamat, nik, ttl, umur, jk, foto, berat, tinggi, status, tanggal_periksa, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
            mysqli_stmt_bind_param($stmt, 'isssssssissddss', $data['posyanduId'], $kategoriBalita, $data['nama'], $data['nama_ayah'], $data['nama_ibu'], $data['alamat'], $data['nik'], $data['tanggalLahir'], $umur, $data['jk'], $foto, $data['berat'], $data['tinggi'], $status, $data['tanggalPeriksa']);
            mysqli_stmt_execute($stmt);
            $balitaId = mysqli_insert_id($koneksi);
            $ukur = mysqli_prepare($koneksi, "INSERT INTO pengukuran (id_balita, tanggal, berat, tinggi, keterangan, created_at) VALUES (?, ?, ?, ?, 'Impor data', NOW())");
            mysqli_stmt_bind_param($ukur, 'isdd', $balitaId, $data['tanggalPeriksa'], $data['berat'], $data['tinggi']);
            mysqli_stmt_execute($ukur);
            mysqli_stmt_close($ukur);
        } elseif ($kategori === 'ibu_hamil') {
            $umur = (int)date_diff(date_create($data['tanggalLahir']), date_create())->y;
            $stmt = mysqli_prepare($koneksi, "INSERT INTO ibu_hamil (posyandu_id, nik, nama, tanggal_lahir, umur, alamat, no_telepon, usia_kehamilan, hpl, berat_badan, lingkar_kepala, lingkar_lengan, tekanan_darah, tanggal_periksa, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            mysqli_stmt_bind_param($stmt, 'isssissisdddss', $data['posyanduId'], $data['nik'], $data['nama'], $data['tanggalLahir'], $umur, $data['alamat'], $data['no_telepon'], $data['usia_kehamilan'], $data['hpl'], $data['berat_badan'], $data['lingkar_kepala'], $data['lingkar_lengan'], $data['tekanan_darah'], $data['tanggalPeriksa']);
            mysqli_stmt_execute($stmt);
        } else {
            $umur = (int)date_diff(date_create($data['tanggalLahir']), date_create())->y;
            $stmt = mysqli_prepare($koneksi, "INSERT INTO lansia (posyandu_id, nik, nama, jenis_kelamin, tanggal_lahir, umur, alamat, no_telepon, berat_badan, penyakit_kronis, tekanan_darah, tanggal_periksa, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            mysqli_stmt_bind_param($stmt, 'issssissdsss', $data['posyanduId'], $data['nik'], $data['nama'], $data['jk'], $data['tanggalLahir'], $umur, $data['alamat'], $data['no_telepon'], $data['berat'], $data['penyakit_kronis'], $data['tekanan_darah'], $data['tanggalPeriksa']);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
        $inserted++;
    }
    mysqli_commit($koneksi);
    importSelesai($kategori, ['success' => "$inserted data berhasil diimpor."], $redirect);
} catch (Throwable $error) {
    mysqli_rollback($koneksi);
    error_log('Impor ' . $kategori . ' gagal: ' . $error->getMessage());
    importSelesai($kategori, ['error' => 'Impor gagal disimpan. Tidak ada perubahan data; periksa log aplikasi atau pastikan struktur database sudah dimigrasikan.'], $redirect);
}
