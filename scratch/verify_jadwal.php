<?php
$html = file_get_contents('http://localhost/Posyandu_Desa_Tropodo/index.php');
$tests = [
    'Jadwal Pelayanan Posyandu' => strpos($html, 'Jadwal Pelayanan Posyandu') !== false,
    'Section #jadwal' => strpos($html, 'id="jadwal"') !== false,
    'Nav link #jadwal' => strpos($html, 'href="#jadwal"') !== false,
    'jadwalSearch' => strpos($html, 'id="jadwalSearch"') !== false,
    'jadwalFilterPosyandu' => strpos($html, 'id="jadwalFilterPosyandu"') !== false,
    'Posyandu Kemuning Tropodo 1' => strpos($html, 'Posyandu Kemuning Tropodo 1') !== false,
    'Posyandu Kemuning Tropodo 8' => strpos($html, 'Posyandu Kemuning Tropodo 8') !== false,
    'Balai RW 01 Dusun Tropodo 1' => strpos($html, 'Balai RW 01 Dusun Tropodo 1') !== false,
    'Schedule date 01 Des 2026' => strpos($html, '01 Des 2026') !== false,
    'Modal next schedule' => strpos($html, 'Jadwal Pelayanan Terdekat') !== false,
    'Card next schedule' => strpos($html, 'posyandu-next-schedule') !== false,
    'Created by SMK KRIAN 1 SIDOARJO' => strpos($html, 'Created by <strong>SMK KRIAN 1 SIDOARJO</strong>') !== false,
];

$allPassed = true;
foreach ($tests as $name => $ok) {
    echo ($ok ? "[PASS]" : "[FAIL]") . " $name\n";
    if (!$ok) $allPassed = false;
}

if ($allPassed) {
    echo "\nALL 12 CHECKS PASSED!\n";
} else {
    echo "\nSOME CHECKS FAILED!\n";
    exit(1);
}
