<?php
require_once 'includes/auth.php';
cekRoleAdminAtauBidan();

$templates = [
    'balita' => ['posyandu_id', 'nik', 'nama', 'ttl', 'jk', 'nama_ayah', 'nama_ibu', 'alamat', 'berat', 'tinggi', 'tanggal_periksa'],
    'ibu_hamil' => ['posyandu_id', 'nik', 'nama', 'tanggal_lahir', 'alamat', 'no_telepon', 'usia_kehamilan', 'hpl', 'berat_badan', 'lingkar_kepala', 'lingkar_lengan', 'tekanan_darah', 'tanggal_periksa'],
    'lansia' => ['posyandu_id', 'nik', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'alamat', 'no_telepon', 'berat_badan', 'penyakit_kronis', 'tekanan_darah', 'tanggal_periksa'],
];

$kategori = $_GET['kategori'] ?? '';
if (!isset($templates[$kategori])) {
    http_response_code(400);
    exit('Kategori impor tidak valid.');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="template-' . $kategori . '.csv"');
$output = fopen('php://output', 'w');
fputcsv($output, $templates[$kategori]);
fclose($output);
