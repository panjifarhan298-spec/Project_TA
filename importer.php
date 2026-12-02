<?php
/*
 * IMPORTER DATABASE POSYANDU DESA TROPODO
 *
 * CARA PAKAI:
 * 1. Isi konfigurasi database di bawah.
 * 2. Ganti IMPORTER_PASSWORD dengan kata sandi rahasia milik Anda.
 * 3. Upload file ini ke folder website melalui ISPConfig.
 * 4. Buka https://domain-anda/importer.php
 * 5. Masukkan kata sandi importer dan pilih file posyandu_tropodo.sql.
 * 6. Setelah berhasil, HAPUS importer.php dari server.
 *
 * PENTING:
 * - Jalankan pada database kosong yang sudah dibuat di ISPConfig.
 * - Dump SQL ini membuat tabel dan memasukkan data. Jangan jalankan
 *   berulang kali pada database yang sudah berisi tabel/data.
 */

// ====== KONFIGURASI DATABASE: UBAH BAGIAN INI ======
$db_host = "localhost";
$db_name = "w12posyandu_tropodo_baru"; // Sesuaikan jika nama database hosting berbeda
$db_user = "w12db_posyandu";
$db_pass = "!@#$%^&*()_+";

// Ganti dengan kata sandi rahasia yang hanya Anda ketahui.
define("IMPORTER_PASSWORD", "+_)(*&^%$#@!");

// Batas ukuran file SQL (20 MB).
define("MAX_SQL_SIZE", 20 * 1024 * 1024);

session_start();

$message = "";
$message_type = "info";

if (empty($_SESSION["importer_csrf"])) {
    $_SESSION["importer_csrf"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Keluar dari halaman importer.
if (isset($_GET["logout"])) {
    unset($_SESSION["importer_authenticated"]);
    header("Location: " . strtok($_SERVER["REQUEST_URI"], "?"));
    exit;
}

// Autentikasi sederhana untuk membatasi akses importer.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login"])) {
    $password = (string)($_POST["importer_password"] ?? "");
    if (hash_equals(IMPORTER_PASSWORD, $password) && IMPORTER_PASSWORD !== "GANTI_DENGAN_PASSWORD_RAHASIA_YANG_KUAT") {
        $_SESSION["importer_authenticated"] = true;
    } else {
        $message = "Kata sandi importer salah atau belum diganti di konfigurasi PHP.";
        $message_type = "error";
    }
}

if (!empty($_SESSION["importer_authenticated"]) &&
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["do_import"])) {

    if (!hash_equals($_SESSION["importer_csrf"], (string)($_POST["csrf_token"] ?? ""))) {
        $message = "Permintaan tidak valid. Muat ulang halaman dan coba lagi.";
        $message_type = "error";
    } elseif (!isset($_FILES["sql_file"]) || $_FILES["sql_file"]["error"] !== UPLOAD_ERR_OK) {
        $uploadError = $_FILES["sql_file"]["error"] ?? UPLOAD_ERR_NO_FILE;
        $message = "File gagal diunggah. Kode kesalahan upload: " . (int)$uploadError;
        $message_type = "error";
    } else {
        $file = $_FILES["sql_file"];

        if ($file["size"] <= 0 || $file["size"] > MAX_SQL_SIZE) {
            $message = "Ukuran file tidak valid. Maksimal 20 MB.";
            $message_type = "error";
        } elseif (strtolower(pathinfo($file["name"], PATHINFO_EXTENSION)) !== "sql") {
            $message = "Pilih file dengan ekstensi .sql.";
            $message_type = "error";
        } else {
            $sql = file_get_contents($file["tmp_name"]);

            if ($sql === false || trim($sql) === "") {
                $message = "File SQL kosong atau tidak dapat dibaca.";
                $message_type = "error";
            } else {
                mysqli_report(MYSQLI_REPORT_OFF);
                $db = new mysqli($db_host, $db_user, $db_pass, $db_name);

                if ($db->connect_error) {
                    $message = "Koneksi database gagal. Periksa host, nama database, username, dan password pada konfigurasi importer.";
                    $message_type = "error";
                } else {
                    $db->set_charset("utf8mb4");

                    // Dump phpMyAdmin menggunakan banyak perintah SQL dalam satu file.
                    // multi_query diperlukan agar CREATE, INSERT, ALTER, dan COMMIT diproses.
                    $success = $db->multi_query($sql);
                    $errorText = "";

                    if (!$success) {
                        $errorText = $db->error;
                    } else {
                        do {
                            if ($result = $db->store_result()) {
                                $result->free();
                            }

                            if ($db->more_results()) {
                                if (!$db->next_result()) {
                                    $errorText = $db->error;
                                    $success = false;
                                    break;
                                }
                            } else {
                                break;
                            }
                        } while (true);
                    }

                    if ($success && $errorText === "") {
                        $message = "Import berhasil! Database " . $db_name . " sudah diproses. Periksa daftar tabel di phpMyAdmin.";
                        $message_type = "success";
                    } else {
                        $message = "Import berhenti karena ada kesalahan SQL: " . $errorText .
                            " Periksa database melalui phpMyAdmin. Sebagian perintah sebelumnya mungkin sudah berhasil dijalankan. Untuk mencoba ulang, gunakan database kosong.";
                        $message_type = "error";
                    }

                    $db->close();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Importer Database - Posyandu Desa Tropodo</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 24px; min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: #f3f6fb; color: #1f2937;
            font-family: Arial, Helvetica, sans-serif;
        }
        .card {
            width: 100%; max-width: 620px; background: #fff;
            border: 1px solid #e5e7eb; border-radius: 16px;
            padding: 28px; box-shadow: 0 10px 30px rgba(15,23,42,.07);
        }
        h1 { margin: 0 0 8px; font-size: 24px; }
        .sub { color: #64748b; margin: 0 0 22px; line-height: 1.6; }
        label { display: block; font-weight: 700; margin: 16px 0 8px; }
        input[type=password], input[type=file] {
            width: 100%; padding: 12px; border: 1px solid #cbd5e1;
            border-radius: 9px; background: #fff;
        }
        button {
            width: 100%; border: 0; border-radius: 9px; padding: 13px 16px;
            margin-top: 18px; background: #1769aa; color: #fff;
            font-size: 15px; font-weight: 700; cursor: pointer;
        }
        button:hover { background: #12578e; }
        .notice {
            padding: 13px 15px; border-radius: 9px; margin: 18px 0;
            line-height: 1.55; font-size: 14px;
        }
        .info { background: #eff6ff; color: #1e40af; }
        .success { background: #ecfdf5; color: #166534; }
        .error { background: #fef2f2; color: #991b1b; }
        .warning { background: #fff7ed; color: #9a3412; }
        .small { font-size: 13px; color: #64748b; line-height: 1.6; }
        .top { display:flex; justify-content:space-between; align-items:center; gap:12px; }
        .top a { color:#1769aa; font-size:13px; text-decoration:none; }
        code { background:#f1f5f9; padding:2px 5px; border-radius:4px; }
    </style>
</head>
<body>
<div class="card">
    <div class="top">
        <div>
            <h1>Importer Database</h1>
            <p class="sub">Posyandu Desa Tropodo</p>
        </div>
        <?php if (!empty($_SESSION["importer_authenticated"])): ?>
            <a href="?logout=1">Keluar</a>
        <?php endif; ?>
    </div>

    <?php if ($message !== ""): ?>
        <div class="notice <?php echo e($message_type); ?>"><?php echo e($message); ?></div>
    <?php endif; ?>

    <?php if (empty($_SESSION["importer_authenticated"])): ?>
        <p>Masukkan kata sandi importer untuk melanjutkan.</p>
        <form method="post">
            <label for="importer_password">Kata sandi importer</label>
            <input type="password" id="importer_password" name="importer_password" required>
            <button type="submit" name="login" value="1">Masuk</button>
        </form>
        <p class="small">Jika belum bisa masuk, ubah <code>IMPORTER_PASSWORD</code> di bagian konfigurasi file PHP terlebih dahulu.</p>
    <?php else: ?>
        <div class="notice warning">
            <strong>Perhatian:</strong> Gunakan database kosong. File SQL akan membuat tabel dan memasukkan data Posyandu Tropodo. Jangan mengimpor ulang ke database yang sudah berisi tabel yang sama.
        </div>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["importer_csrf"]); ?>">
            <label for="sql_file">Pilih file backup SQL</label>
            <input type="file" id="sql_file" name="sql_file" accept=".sql" required>
            <p class="small">Pilih file <code>posyandu_tropodo (1).sql</code> yang sudah Anda unggah sebelumnya ke komputer. Maksimal 20 MB.</p>
            <button type="submit" name="do_import" value="1" onclick="return confirm('Pastikan database tujuan kosong. Lanjutkan import SQL?')">Mulai Import Database</button>
        </form>
    <?php endif; ?>

    <p class="small" style="margin-top:24px;">
        Demi keamanan, setelah import berhasil, hapus file <code>importer.php</code> dari server.
        Jangan membagikan alamat importer maupun kata sandinya kepada orang lain.
    </p>
</div>
</body>
</html>
