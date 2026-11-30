<?php
$baseUrl = 'http://localhost/Posyandu_Desa_Tropodo';

$htmlIndex = file_get_contents("$baseUrl/index.php");

$checks = [];

// 1. HTTP Status & Non-empty
$checks['index.php HTTP 200'] = !empty($htmlIndex);

// 2. Title & Branding
$checks['Branding Posyandu Desa Kemuning Tropodo'] = strpos($htmlIndex, 'Posyandu Desa Kemuning Tropodo') !== false;

// 3. Navbar Link Jadwal
$checks['Navbar link #jadwal exists'] = strpos($htmlIndex, 'href="#jadwal"') !== false;

// 4. Hero Section CTA
$checks['Hero CTA button to #jadwal'] = strpos($htmlIndex, 'Lihat Jadwal Pemeriksaan') !== false;

// 5. Section #jadwal exists
$checks['Section id="jadwal" exists'] = strpos($htmlIndex, 'id="jadwal"') !== false;

// 6. Search & Filter controls
$checks['jadwalSearch input exists'] = strpos($htmlIndex, 'id="jadwalSearch"') !== false;
$checks['jadwalFilterPosyandu select exists'] = strpos($htmlIndex, 'id="jadwalFilterPosyandu"') !== false;
$checks['btnResetJadwalFilter button exists'] = strpos($htmlIndex, 'id="btnResetJadwalFilter"') !== false;

// 7. Schedule cards rendered for all 8 Posyandu
for ($i = 1; $i <= 8; $i++) {
    $checks["Posyandu Kemuning Tropodo $i card rendered"] = strpos($htmlIndex, "Posyandu Kemuning Tropodo $i") !== false;
}

// 8. Schedule locations & times
$checks['Location Dusun Tropodo 1 exists'] = strpos($htmlIndex, 'Balai RW 01 Dusun Tropodo 1') !== false;
$checks['Time 08:30 WIB exists'] = strpos($htmlIndex, '08:30') !== false;

// 9. Badges
$checks['Akan Datang badge exists'] = strpos($htmlIndex, 'Akan Datang') !== false;

// 10. Next schedule in 8 Posyandu cards
$checks['posyandu-next-schedule in Posyandu section'] = strpos($htmlIndex, 'posyandu-next-schedule') !== false;

// 11. Next schedule in Modals
$checks['Jadwal Pelayanan Terdekat in modal'] = strpos($htmlIndex, 'Jadwal Pelayanan Terdekat') !== false;

// 12. Empty state element
$checks['jadwalEmptyState element exists'] = strpos($htmlIndex, 'id="jadwalEmptyState"') !== false;

// 13. JS filter logic
$checks['filterJadwal function in JS'] = strpos($htmlIndex, 'filterJadwal') !== false;

// 14. Footer attribution
$checks['Footer Created by SMK KRIAN 1 SIDOARJO'] = strpos($htmlIndex, 'Created by <strong>SMK KRIAN 1 SIDOARJO</strong>') !== false;

echo "=== HASIL VERIFIKASI FITUR JADWAL POSYANDU ===\n";
$allOk = true;
foreach ($checks as $title => $ok) {
    echo ($ok ? "[PASS] " : "[FAIL] ") . $title . "\n";
    if (!$ok) $allOk = false;
}

if ($allOk) {
    echo "\nSEMUA " . count($checks) . " PENGUJIAN BERHASIL 100%!\n";
    exit(0);
} else {
    echo "\nADA PENGUJIAN YANG GAGAL!\n";
    exit(1);
}
