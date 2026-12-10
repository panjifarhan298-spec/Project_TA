<?php

$host   = 'localhost';
$user   = 'w12db_posyandu';
$pass   = '+_)(*&^%$#@!';
$dbname = 'w12posyandu_tropodo_baru';

$koneksi = mysqli_connect($host, $user, $pass, $dbname);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, 'utf8mb4');

?>