<?php

$host   = 'localhost';
$user   = 'w12db_posyandu';
$pass   = '!@#$%^&*()_+';
$dbname = 'w12posyandu_tropodo';

$koneksi = mysqli_connect($host, $user, $pass, $dbname);

if (!$koneksi) {
    error_log("Database error: " . mysqli_connect_error());
    die("Koneksi database gagal.");
}

mysqli_set_charset($koneksi, 'utf8mb4');