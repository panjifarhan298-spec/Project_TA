<?php
require_once 'config/koneksi.php';
require_once 'includes/functions.php';

// Cek apakah tabel lansia dan ibu_hamil sudah ada
$cekL = mysqli_query($koneksi, "SHOW TABLES LIKE 'lansia'");
$hasLansiaTbl = mysqli_num_rows($cekL) > 0;
$cekB = mysqli_query($koneksi, "SHOW TABLES LIKE 'ibu_hamil'");
$hasBumilTbl = mysqli_num_rows($cekB) > 0;

$posyanduList = [];
$sqlP = "SELECT p.id, p.nama, p.alamat,
                SUM(CASE WHEN b.kategori='balita' THEN 1 ELSE 0 END) AS total,
                SUM(CASE WHEN b.kategori='balita' AND b.status='Normal' THEN 1 ELSE 0 END) AS normal,
                SUM(CASE WHEN b.kategori='balita' AND b.status='Berisiko' THEN 1 ELSE 0 END) AS berisiko,
                SUM(CASE WHEN b.kategori='balita' AND b.status='Stunting' THEN 1 ELSE 0 END) AS stunting
         FROM posyandu p
         LEFT JOIN balita b ON b.posyandu_id = p.id
         GROUP BY p.id ORDER BY p.id ASC";
$result = mysqli_query($koneksi, $sqlP);
while ($row = mysqli_fetch_assoc($result)) {
    $pid = $row['id'];
    $row['nama'] = 'Posyandu Kemuning Tropodo ' . $pid;
    
    // Hitung bumil per posyandu
    if ($hasBumilTbl) {
        $c = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM ibu_hamil WHERE posyandu_id = $pid"));
        $row['ibu_hamil'] = (int)($c['total'] ?? 0);
    } else {
        $c = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM balita WHERE kategori='ibu_hamil' AND posyandu_id = $pid"));
        $row['ibu_hamil'] = (int)($c['total'] ?? 0);
    }

    // Hitung lansia per posyandu
    if ($hasLansiaTbl) {
        $c = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM lansia WHERE posyandu_id = $pid"));
        $row['lansia'] = (int)($c['total'] ?? 0);
    } else {
        $c = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM balita WHERE kategori='lansia' AND posyandu_id = $pid"));
        $row['lansia'] = (int)($c['total'] ?? 0);
    }

    $posyanduList[] = $row;
}

// Hitung ringkasan total untuk Hero Stat Cards
$totalBalita = 0;
$totalBumil = 0;
$totalLansia = 0;
foreach ($posyanduList as $pItem) {
    $totalBalita += (int)$pItem['total'];
    $totalBumil  += (int)$pItem['ibu_hamil'];
    $totalLansia += (int)$pItem['lansia'];
}

// Data Jadwal Pelayanan Posyandu
$jadwalList = [];
$jadwalPerPosyandu = [];
$totalJadwalMendatang = 0;
$hariIniDate = date('Y-m-d');
$cekTabelJadwal = mysqli_query($koneksi, "SHOW TABLES LIKE 'jadwal_posyandu'");
$hasJadwalTbl = $cekTabelJadwal && mysqli_num_rows($cekTabelJadwal) > 0;
if ($hasJadwalTbl) {
    $sqlJadwal = "SELECT j.*, p.nama AS nama_posyandu, p.alamat AS alamat_posyandu
                  FROM jadwal_posyandu j
                  JOIN posyandu p ON p.id = j.posyandu_id
                  ORDER BY j.tanggal ASC, j.waktu_mulai ASC";
    $resJadwal = mysqli_query($koneksi, $sqlJadwal);
    if ($resJadwal) {
        while ($rowJ = mysqli_fetch_assoc($resJadwal)) {
            $pid = (int)$rowJ['posyandu_id'];
            $rowJ['nama_posyandu'] = 'Posyandu Kemuning Tropodo ' . $pid;
            $jadwalList[] = $rowJ;
            if ($rowJ['tanggal'] >= $hariIniDate) {
                $totalJadwalMendatang++;
            }
            if (!isset($jadwalPerPosyandu[$pid])) {
                $jadwalPerPosyandu[$pid] = [];
            }
            $jadwalPerPosyandu[$pid][] = $rowJ;
        }
    }
}

// Rata-rata berat & tinggi untuk grafik per posyandu
$grafikPosyandu = [];
foreach ($posyanduList as $p) {
    $grafikPosyandu[$p['id']] = ['label' => [], 'berat' => [], 'tinggi' => []];
}

$sqlG = "SELECT b.posyandu_id, pk.tanggal,
                AVG(pk.berat) AS rerata_berat, AVG(pk.tinggi) AS rerata_tinggi
         FROM pengukuran pk
         JOIN balita b ON b.id = pk.id_balita
         WHERE b.kategori = 'balita'
         GROUP BY b.posyandu_id, pk.tanggal
         ORDER BY pk.tanggal ASC";
$resG = mysqli_query($koneksi, $sqlG);
if ($resG) {
    while ($row = mysqli_fetch_assoc($resG)) {
        $pid = $row['posyandu_id'];
        if (!isset($grafikPosyandu[$pid])) continue;
        $grafikPosyandu[$pid]['label'][] = date('d M Y', strtotime($row['tanggal']));
        $grafikPosyandu[$pid]['berat'][] = round($row['rerata_berat'], 1);
        $grafikPosyandu[$pid]['tinggi'][] = round($row['rerata_tinggi'], 1);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Posyandu Tropodo - Sistem Informasi Kesehatan</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="assets/css/style.css?v=<?= file_exists(__DIR__ . '/assets/css/style.css') ? filemtime(__DIR__ . '/assets/css/style.css') : time() ?>">
</head>
<body class="landing-body">

<div class="official-top-strip">
  <div class="container d-flex justify-content-between align-items-center">
    <span><i class="fa-solid fa-shield-halved me-1"></i> Portal layanan Desa Tropodo</span>
    <span class="official-strip-right"><i class="fa-solid fa-circle me-1"></i> Informasi pelayanan aktif</span>
  </div>
</div>

<div class="hero-splash-screen" id="heroSplashScreen" role="status" aria-label="Memuat Posyandu Tropodo">
  <div class="hero-splash-logo">
    <img src="assets/img/logo-sidoarjo.png" alt="Lambang Kabupaten Sidoarjo">
  </div>
  <div class="hero-splash-brand">Posyandu Tropodo</div>
  <div class="hero-splash-place">Sistem Informasi Posyandu Tropodo</div>
  <div class="hero-splash-loading"><span></span><span></span><span></span></div>
  <div class="hero-splash-progress" aria-hidden="true"><span></span></div>
</div>

<nav class="navbar navbar-expand-lg landing-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand app-brand fw-bold official-brand" href="index.php" style="color: #0f172a !important; font-size: 1.02rem;">
      <img class="app-brand-logo" src="assets/img/logo-sidoarjo.png" alt="Lambang Kabupaten Sidoarjo">
      <span>
        <strong>Posyandu Tropodo</strong>
        <small>Sistem Informasi Kesehatan Desa</small>
      </span>
    </a>
    <div class="d-flex align-items-center gap-2 order-lg-3 ms-lg-3">
      <a href="#posyandu" class="nav-search-action" title="Cari Posyandu"><i class="fa-solid fa-magnifying-glass me-2"></i><span>Cari Posyandu</span></a>
      <a href="login.php" class="nav-login-button"><i class="fa-solid fa-right-to-bracket me-2"></i><span>Masuk Sistem</span></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navLanding" aria-controls="navLanding" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>
    <div class="collapse navbar-collapse order-lg-2" id="navLanding">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 mt-3 mt-lg-0">
        <li class="nav-item"><a class="nav-link nav-pill-active" href="#beranda">Beranda</a></li>
        <li class="nav-item"><a class="nav-link" href="#tentang">Profil &amp; Program</a></li>
        <li class="nav-item"><a class="nav-link" href="#jadwal">Dashboard <i class="fa-solid fa-arrow-up-right-from-square fa-xs"></i></a></li>
        <li class="nav-item"><a class="nav-link" href="#kategori">Layanan &amp; Bantuan</a></li>
        <li class="nav-item"><a class="nav-link" href="#posyandu">Panduan</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- ================= HERO MODERN GLASS ================= -->
<header id="beranda" class="hero-modern-section">
  <div class="container position-relative" style="z-index: 2;">
    <div class="row align-items-center g-4 g-xl-5 hero-new-layout">
      <!-- Kiri: Sambutan, CTA, & 4 Stat Glass Cards -->
      <div class="col-lg-7 hero-new-copy">
        <div class="hero-pill-badge">
          <span class="hero-pill-dot"></span>
          <span>Portal Resmi Posyandu Desa Tropodo</span>
        </div>
        <h1 class="hero-modern-title">
          Pusat Informasi<br>
          <span class="hero-highlight">Posyandu Desa Tropodo</span>
        </h1>
        <p class="hero-modern-desc">
          Platform terpadu untuk informasi pelayanan, jadwal pemeriksaan, pemantauan balita, ibu hamil, lansia, serta kegiatan Posyandu di seluruh wilayah Desa Tropodo.
        </p>

        <div class="d-flex flex-wrap gap-3">
          <a href="#jadwal" class="btn btn-hero-white">
            <i class="fa-solid fa-calendar-check me-2"></i>Jelajahi Layanan
          </a>
          <a href="#posyandu" class="btn btn-hero-glass">
            <i class="fa-solid fa-chart-column me-2"></i>Dashboard Statistik
          </a>
          <a href="login.php" class="btn btn-hero-accent">
            <i class="fa-solid fa-user-shield me-2"></i>Akses Akun
          </a>
        </div>

        <div class="hero-service-tags" aria-label="Kategori pelayanan">
          <small>Layanan &amp; cakupan pelayanan</small>
          <div>
            <span><i class="fa-solid fa-graduation-cap"></i> Pendidikan</span>
            <span><i class="fa-solid fa-heart-pulse"></i> Kesehatan</span>
            <span><i class="fa-solid fa-people-group"></i> Keluarga</span>
            <span><i class="fa-solid fa-person-pregnant"></i> Ibu &amp; Anak</span>
          </div>
        </div>

        <!-- 4 Kartu Statistik Live -->
        <div class="row g-2 g-sm-3 mt-4 pt-2">
          <div class="col-6 col-sm-3">
            <div class="hero-stat-glass">
              <div class="hero-stat-top">
                <i class="fa-solid fa-child-reaching" style="color: #38bdf8;"></i>
                <span class="hero-stat-value"><?= $totalBalita ?></span>
              </div>
              <div class="hero-stat-label">Balita terdaftar</div>
            </div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="hero-stat-glass">
              <div class="hero-stat-top">
                <i class="fa-solid fa-person-pregnant" style="color: #4ade80;"></i>
                <span class="hero-stat-value"><?= $totalBumil ?></span>
              </div>
              <div class="hero-stat-label">Ibu &amp; hamil</div>
            </div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="hero-stat-glass">
              <div class="hero-stat-top">
                <i class="fa-solid fa-person-cane" style="color: #facc15;"></i>
                <span class="hero-stat-value"><?= $totalLansia ?></span>
              </div>
              <div class="hero-stat-label">Lansia terdaftar</div>
            </div>
          </div>
          <div class="col-6 col-sm-3">
            <div class="hero-stat-glass">
              <div class="hero-stat-top">
                <i class="fa-regular fa-calendar-check" style="color: #7dd3fc;"></i>
                <span class="hero-stat-value"><?= $totalJadwalMendatang ?></span>
              </div>
              <div class="hero-stat-label">Jadwal mendatang</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Kanan: Card Glass Layanan Cepat -->
      <div class="col-lg-5 hero-new-panel-wrap">
        <div class="hero-feature-panel" aria-label="Informasi layanan Posyandu">
          <div class="hero-feature-photo">
            <img src="assets/img/tropodo-community.jpg" alt="Pelayanan masyarakat Posyandu Tropodo">
            <div class="hero-feature-badge"><i class="fa-solid fa-house-medical me-1"></i> POSYANDU</div>
          </div>
          <div class="hero-feature-caption">
            <div class="hero-feature-icon"><i class="fa-solid fa-heart-pulse"></i></div>
            <div>
              <strong>Layanan Posyandu Terpadu</strong>
              <span>Pemantauan balita, ibu hamil, dan lansia di Desa Tropodo</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>

<section class="public-summary-wrap" aria-label="Ringkasan data Posyandu">
  <div class="container">
    <div class="public-summary-grid">
      <article class="public-summary-card public-summary-primary">
        <div class="public-summary-card-head">
          <span>DATA WILAYAH</span>
          <i class="fa-solid fa-location-dot"></i>
        </div>
        <div class="public-summary-numbers">
          <div><small>Jumlah Posyandu</small><strong>8</strong></div>
          <div><small>Wilayah Aktif</small><strong>8</strong></div>
        </div>
        <p>Klasifikasi data berdasarkan wilayah pelayanan Desa Tropodo.</p>
      </article>
      <article class="public-summary-card">
        <div class="public-summary-card-head">
          <span>TOTAL DATA BALITA</span>
          <i class="fa-solid fa-children"></i>
        </div>
        <strong class="public-summary-value"><?= $totalBalita ?></strong>
        <p>Terdaftar di sistem informasi Posyandu.</p>
      </article>
      <article class="public-summary-card">
        <div class="public-summary-card-head">
          <span>TOTAL IBU HAMIL</span>
          <i class="fa-solid fa-circle-check"></i>
        </div>
        <strong class="public-summary-value"><?= $totalBumil ?></strong>
        <p>Data pemantauan ibu hamil aktif.</p>
      </article>
      <article class="public-summary-card">
        <div class="public-summary-card-head">
          <span>JADWAL PELAYANAN</span>
          <i class="fa-regular fa-clock"></i>
        </div>
        <strong class="public-summary-value"><?= $totalJadwalMendatang ?></strong>
        <p>Agenda pemeriksaan mendatang.</p>
      </article>
    </div>
  </div>
</section>

<!-- ================= JELAJAHI LAYANAN ================= -->
<section id="jelajahi" class="explore-section">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
      <div>
        <div class="explore-eyebrow">Jelajahi Layanan</div>
        <h3 class="fw-bold mb-0" style="color: #0f172a; font-size: 1.5rem;">Informasi &amp; Fitur Posyandu</h3>
      </div>
      <p class="small text-muted mb-0">Pilih menu di bawah untuk langsung menuju layanan yang dibutuhkan.</p>
    </div>

    <div class="row g-3 g-lg-4">
      <div class="col-6 col-lg-3">
        <a href="#posyandu" class="explore-feature-card">
          <div class="explore-icon-box" style="background: #eff6ff; color: #2563eb;">
            <i class="fa-solid fa-magnifying-glass"></i>
          </div>
          <h4 class="explore-card-title">Cari Data Posyandu</h4>
          <p class="explore-card-desc">Statistik balita, bumil &amp; lansia di 8 wilayah Tropodo.</p>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="#jadwal" class="explore-feature-card">
          <div class="explore-icon-box" style="background: #f0fdf4; color: #16a34a;">
            <i class="fa-regular fa-calendar-days"></i>
          </div>
          <h4 class="explore-card-title">Jadwal Kegiatan</h4>
          <p class="explore-card-desc">Cek tanggal, jam layanan, dan lokasi posyandu terdekat.</p>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="#kategori" class="explore-feature-card">
          <div class="explore-icon-box" style="background: #e0f2fe; color: #0284c7;">
            <i class="fa-solid fa-heart-pulse"></i>
          </div>
          <h4 class="explore-card-title">Layanan Terpadu</h4>
          <p class="explore-card-desc">Pemantauan balita, ibu hamil, dan kesehatan lansia.</p>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="#tentang" class="explore-feature-card">
          <div class="explore-icon-box" style="background: #fefce8; color: #ca8a04;">
            <i class="fa-solid fa-circle-info"></i>
          </div>
          <h4 class="explore-card-title">Profil Posyandu</h4>
          <p class="explore-card-desc">Tentang sistem informasi kesehatan Desa Tropodo.</p>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ================= TIGA KATEGORI LAYANAN ================= -->
<section id="kategori" class="py-5 bg-white">
  <div class="container">
    <div class="text-center mb-4">
      <span class="section-badge">Tiga Kategori Utama</span>
      <h3 class="fw-bold mt-2" style="color: #123B70;">Layanan Terpisah & Terfokus</h3>
      <p class="text-muted">Pemisahan data mandiri untuk mendukung pencatatan kesehatan yang akurat dan terorganisir.</p>
    </div>
    <div class="row g-4">
      <!-- Card Balita -->
      <div class="col-md-4">
        <div class="stat-card stat-card-balita h-100 text-center p-4">
          <div class="stat-icon mb-3 mx-auto" style="width: 60px; height: 60px; font-size: 1.5rem; background: linear-gradient(135deg, #60A5FA, #123B70);">
            <i class="fa-solid fa-child-reaching"></i>
          </div>
          <h5 class="fw-bold mb-2" style="color: #123B70;">Data Balita</h5>
          <p class="text-muted small mb-0">Pemantauan berat badan, tinggi badan, status gizi (Normal, Berisiko, Stunting), serta grafik pertumbuhan balita.</p>
        </div>
      </div>
      <!-- Card Ibu Hamil -->
      <div class="col-md-4">
        <div class="stat-card stat-card-bumil h-100 text-center p-4">
          <div class="stat-icon mb-3 mx-auto" style="width: 60px; height: 60px; font-size: 1.5rem; background: linear-gradient(135deg, #3B82F6, #1D4ED8);">
            <i class="fa-solid fa-person-pregnant"></i>
          </div>
          <h5 class="fw-bold mb-2" style="color: #123B70;">Data Ibu Hamil</h5>
          <p class="text-muted small mb-0">Pencatatan usia kehamilan, perkiraan lahir (HPL), tekanan darah, dan pemeriksaan rutin ibu hamil.</p>
        </div>
      </div>
      <!-- Card Lansia -->
      <div class="col-md-4">
        <div class="stat-card stat-card-lansia h-100 text-center p-4">
          <div class="stat-icon mb-3 mx-auto" style="width: 60px; height: 60px; font-size: 1.5rem; background: linear-gradient(135deg, #93C5FD, #1E40AF);">
            <i class="fa-solid fa-person-cane"></i>
          </div>
          <h5 class="fw-bold mb-2" style="color: #123B70;">Data Lansia</h5>
          <p class="text-muted small mb-0">Monitoring tekanan darah, berat & tinggi badan, serta riwayat pemeriksaan kesehatan lansia secara berkala.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= JADWAL PELAYANAN POSYANDU ================= -->
<section id="jadwal" class="py-5" style="background: #F0F7FF;">
  <div class="container">
    <div class="text-center mb-4">
      <span class="section-badge"><i class="fa-regular fa-calendar-check me-1"></i> Informasi Agenda</span>
      <h3 class="fw-bold mt-2" style="color: #123B70;">Jadwal Pelayanan Posyandu</h3>
      <p class="text-muted mx-auto" style="max-width: 680px;">
        Informasi jadwal pemeriksaan dan pelayanan kesehatan rutin bagi Balita, Ibu Hamil, dan Lansia di seluruh 8 Posyandu Tropodo.
      </p>
    </div>

    <!-- Filter & Search Bar -->
    <div class="schedule-filter-bar bg-white p-3 p-md-3 rounded-4 shadow-sm mb-4 border">
      <div class="row g-2 align-items-center">
        <div class="col-md-5 col-lg-4">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="text" id="jadwalSearch" class="form-control bg-light border-start-0" placeholder="Cari posyandu, dusun, atau kegiatan...">
          </div>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-4">
          <select id="jadwalFilterPosyandu" class="form-select form-select-sm bg-light">
            <option value="all">Semua Posyandu (8 Wilayah)</option>
            <?php foreach ($posyanduList as $p): ?>
              <option value="<?= $p['id'] ?>"><?= bersih($p['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-6 col-md-3 col-lg-4 d-flex justify-content-sm-end gap-2">
          <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="btnResetJadwalFilter">
            <i class="fa-solid fa-rotate-right me-1"></i> Reset Filter
          </button>
        </div>
      </div>
    </div>

    <!-- Cards Grid -->
    <div class="row g-3 g-lg-4" id="jadwalCardContainer">
      <?php if (!empty($jadwalList)): ?>
        <?php 
        $listBulanIndo = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        foreach ($jadwalList as $j):
          $tglUnix = strtotime($j['tanggal']);
          $curDate = date('Y-m-d');
          $isHariIni = ($curDate === $j['tanggal']);
          $isLewat = ($curDate > $j['tanggal']);
          $pid = (int)$j['posyandu_id'];
          $tglAngka = date('d', $tglUnix);
          $blnSingkat = $listBulanIndo[(int)date('n', $tglUnix) - 1];
          $tglIndoTeks = $tglAngka . ' ' . $blnSingkat . ' ' . date('Y', $tglUnix);
          $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int)date('w', $tglUnix)];
        ?>
          <div class="col-md-6 col-lg-4 jadwal-item"
               data-posyandu="<?= $pid ?>"
               data-text="<?= strtolower(bersih($j['nama_posyandu'] . ' ' . $j['lokasi'] . ' ' . $j['keterangan'] . ' ' . $j['alamat_posyandu'])) ?>">
            <div class="card schedule-public-card h-100 border-0 shadow-sm position-relative overflow-hidden">
              <div class="schedule-card-accent" style="height: 4px; background: linear-gradient(90deg, #60A5FA, #123B70);"></div>
              <div class="card-body p-3.5 p-md-4 d-flex flex-column">
                
                <!-- Header Tanggal & Status Badge -->
                <div class="d-flex justify-content-between align-items-start mb-3">
                  <div class="d-flex align-items-center gap-2.5">
                    <div class="schedule-calendar-badge text-center rounded-3 p-2 text-white" style="background: linear-gradient(135deg, #123B70, #3B82F6); min-width: 54px;">
                      <div class="fw-bold fs-4 lh-1"><?= $tglAngka ?></div>
                      <div class="small text-uppercase fw-semibold" style="font-size: 0.65rem; opacity: 0.95;"><?= $blnSingkat ?></div>
                    </div>
                    <div class="ms-1">
                      <span class="badge rounded-pill px-2 py-0.5 mb-1" style="background: #E0EFFE; color: #123B70; font-size: 0.72rem;">
                        <i class="fa-regular fa-calendar me-1"></i><?= $namaHari ?>
                      </span>
                      <div class="small fw-semibold text-muted"><?= $tglIndoTeks ?></div>
                    </div>
                  </div>
                  <?php if ($isHariIni): ?>
                    <span class="badge bg-success text-white rounded-pill px-2.5 py-1 small animate-pulse">
                      <i class="fa-solid fa-circle-dot me-1"></i> Hari Ini
                    </span>
                  <?php elseif ($isLewat): ?>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1 small">
                      Selesai
                    </span>
                  <?php else: ?>
                    <span class="badge rounded-pill px-2.5 py-1 small" style="background: #DBEAFE; color: #1D4ED8;">
                      <i class="fa-regular fa-clock me-1"></i> Akan Datang
                    </span>
                  <?php endif; ?>
                </div>

                <!-- Nama Posyandu -->
                <h5 class="fw-bold mb-2" style="color: #123B70; font-size: 1.05rem;">
                  <?= bersih($j['nama_posyandu']) ?>
                </h5>

                <!-- Meta Jam & Lokasi -->
                <div class="schedule-meta-list small text-muted mb-3 d-grid gap-2">
                  <div class="d-flex align-items-center gap-2">
                    <span style="width: 28px; height: 28px; background: #E0EFFE; color: #3B82F6; display: flex; align-items: center; justify-content: center; border-radius: 50%; flex-shrink: 0;">
                      <i class="fa-regular fa-clock"></i>
                    </span>
                    <span>
                      <strong class="text-dark"><?= date('H:i', strtotime($j['waktu_mulai'])) ?> - <?= $j['waktu_selesai'] ? date('H:i', strtotime($j['waktu_selesai'])) : 'Selesai' ?> WIB</strong>
                    </span>
                  </div>
                  <div class="d-flex align-items-start gap-2">
                    <span style="width: 28px; height: 28px; background: #FEE2E2; color: #EF4444; display: flex; align-items: center; justify-content: center; border-radius: 50%; flex-shrink: 0; margin-top: 2px;">
                      <i class="fa-solid fa-location-dot"></i>
                    </span>
                    <span class="text-break"><?= bersih($j['lokasi'] ?: $j['alamat_posyandu']) ?></span>
                  </div>
                </div>

                <!-- Keterangan -->
                <?php if (!empty($j['keterangan'])): ?>
                  <div class="p-2.5 rounded-3 mb-3 small flex-grow-1" style="background: #F8FAFC; border-left: 3px solid #60A5FA;">
                    <div class="text-muted" style="line-height: 1.45;">
                      <i class="fa-solid fa-clipboard-check text-primary me-1"></i>
                      <?= bersih($j['keterangan']) ?>
                    </div>
                  </div>
                <?php else: ?>
                  <div class="flex-grow-1"></div>
                <?php endif; ?>

                <!-- Footer Kartu -->
                <div class="pt-2 border-top d-flex justify-content-between align-items-center mt-auto">
                  <span class="small text-muted" style="font-size: 0.75rem;"><i class="fa-solid fa-user-doctor text-success me-1"></i>Bidan Terjadwal</span>
                  <button type="button" class="btn btn-sm btn-link text-decoration-none fw-semibold p-0" style="color: #3B82F6;"
                          data-bs-toggle="modal" data-bs-target="#modalPosyandu<?= $pid ?>">
                    Lihat Detail <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.75rem;"></i>
                  </button>
                </div>

              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="col-12 text-center py-5">
          <div class="p-4 bg-white rounded-4 shadow-sm mx-auto" style="max-width: 460px;">
            <i class="fa-regular fa-calendar-xmark fs-1 text-muted mb-3 d-block"></i>
            <h6 class="fw-bold text-dark">Belum Ada Jadwal Terdaftar</h6>
            <p class="small text-muted mb-0">Jadwal pemeriksaan belum diumumkan oleh Bidan / Petugas Posyandu.</p>
          </div>
        </div>
      <?php endif; ?>

      <!-- State Kosong jika filter tidak cocok -->
      <div class="col-12 text-center py-5 d-none" id="jadwalEmptyState">
        <div class="p-4 bg-white rounded-4 shadow-sm mx-auto" style="max-width: 460px;">
          <i class="fa-solid fa-filter-circle-xmark fs-1 text-muted mb-3 d-block"></i>
          <h6 class="fw-bold text-dark">Tidak Ada Jadwal yang Cocok</h6>
          <p class="small text-muted mb-3">Tidak ditemukan jadwal untuk posyandu atau kata kunci yang dicari.</p>
          <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="document.getElementById('btnResetJadwalFilter').click();">
            Tampilkan Semua Jadwal
          </button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= 8 POSYANDU ================= -->
<section id="posyandu" class="py-5" style="background: #FFFFFF;">
  <div class="container">
    <div class="text-center mb-4">
      <span class="section-badge">Wilayah Pelayanan</span>
      <h3 class="fw-bold mt-2" style="color: #123B70;">8 Posyandu Aktif di Tropodo</h3>
      <p class="text-muted">Klik pada kartu Posyandu untuk melihat ringkasan statistik dan grafik pertumbuhan wilayah.</p>
    </div>
    <div class="row g-3 g-lg-4">
      <?php
      $ikonList = ['fa-house-chimney-medical','fa-hand-holding-medical','fa-baby','fa-heart-pulse','fa-syringe','fa-weight-scale','fa-ruler-vertical','fa-child'];
      foreach ($posyanduList as $i => $p): ?>
        <div class="col-6 col-md-4 col-lg-3">
          <div class="card posyandu-landing-card h-100 text-center posyandu-clickable"
               role="button" tabindex="0"
               data-bs-toggle="modal" data-bs-target="#modalPosyandu<?= $p['id'] ?>">
            <div class="card-body">
              <div class="posyandu-icon mb-2">
                <i class="fa-solid <?= $ikonList[$i % count($ikonList)] ?>"></i>
              </div>
              <h6 class="fw-bold mb-1" style="color: #123B70;"><?= bersih($p['nama']) ?></h6>
              <p class="small text-muted mb-2"><?= bersih($p['alamat']) ?></p>
              <div class="posyandu-category-counts" aria-label="Ringkasan data">
                <span class="badge-status badge-normal"><i class="fa-solid fa-child-reaching me-1"></i><?= (int)$p['total'] ?> Balita</span>
                <span class="badge-status badge-ibu-hamil"><i class="fa-solid fa-person-pregnant me-1"></i><?= (int)$p['ibu_hamil'] ?> Bumil</span>
                <span class="badge-status badge-lansia"><i class="fa-solid fa-person-cane me-1"></i><?= (int)$p['lansia'] ?> Lansia</span>
              </div>
              <?php if (!empty($jadwalPerPosyandu[$p['id']])): 
                $nj = $jadwalPerPosyandu[$p['id']][0];
                $tglUnixNj = strtotime($nj['tanggal']);
                $tglIndoNj = date('d', $tglUnixNj) . ' ' . $listBulanIndo[(int)date('n', $tglUnixNj) - 1] . ' ' . date('Y', $tglUnixNj);
              ?>
                <div class="posyandu-next-schedule mt-2 pt-2 border-top text-center" style="font-size: 0.74rem; color: #123B70;">
                  <i class="fa-regular fa-calendar-days text-primary me-1"></i> Jadwal: <strong><?= $tglIndoNj ?></strong>
                </div>
              <?php endif; ?>
              <p class="small mt-2 mb-0 fw-semibold" style="color: #60A5FA;"><i class="fa-solid fa-chart-simple me-1"></i>Lihat Detail</p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (empty($posyanduList)): ?>
        <div class="col-12 text-center text-muted">
          Data Posyandu belum tersedia. Pastikan database sudah di-import.
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ================= MODAL GRAFIK & DATA PER POSYANDU ================= -->
<?php foreach ($posyanduList as $p): ?>
<div class="modal fade" id="modalPosyandu<?= $p['id'] ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content posyandu-modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" style="color: #123B70;">
          <i class="fa-solid fa-house-medical me-2" style="color: #60A5FA;"></i> <?= bersih($p['nama']) ?>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-3"><?= bersih($p['alamat']) ?></p>

        <div class="row g-2 mb-3 text-center">
          <div class="col-3">
            <div class="mini-stat">
              <div class="fw-bold fs-5" style="color: #123B70;"><?= (int)$p['total'] ?></div>
              <div class="small text-muted">Total Balita</div>
            </div>
          </div>
          <div class="col-3">
            <div class="mini-stat">
              <div class="fw-bold fs-5 text-success"><?= (int)$p['normal'] ?></div>
              <div class="small text-muted">Normal</div>
            </div>
          </div>
          <div class="col-3">
            <div class="mini-stat">
              <div class="fw-bold fs-5" style="color:#d97706;"><?= (int)$p['berisiko'] ?></div>
              <div class="small text-muted">Berisiko</div>
            </div>
          </div>
          <div class="col-3">
            <div class="mini-stat">
              <div class="fw-bold fs-5 text-danger"><?= (int)$p['stunting'] ?></div>
              <div class="small text-muted">Stunting</div>
            </div>
          </div>
        </div>

        <?php if (!empty($grafikPosyandu[$p['id']]['label'])): ?>
          <h6 class="fw-bold mb-2 mt-3" style="color: #123B70;">Grafik Pertumbuhan Balita (Rata-rata)</h6>
          <canvas id="modalChart<?= $p['id'] ?>" height="160"></canvas>
        <?php else: ?>
          <div class="text-center text-muted py-3 small mt-3">
            Belum ada data riwayat pengukuran balita untuk Posyandu ini.
          </div>
        <?php endif; ?>

        <!-- Jadwal Pelayanan Terdekat di Posyandu ini -->
        <div class="mt-3 p-3 rounded-3" style="background: #F0F7FF; border: 1px solid #BFDBFE;">
          <h6 class="fw-bold mb-2" style="color: #123B70; font-size: 0.9rem;">
            <i class="fa-regular fa-calendar-check me-2 text-primary"></i>Jadwal Pelayanan Terdekat
          </h6>
          <?php if (!empty($jadwalPerPosyandu[$p['id']])): 
            $nextJadwal = $jadwalPerPosyandu[$p['id']][0];
          ?>
            <div>
              <div class="fw-semibold text-dark small">
                <i class="fa-regular fa-calendar me-1 text-primary"></i> <?= formatTanggalIndo($nextJadwal['tanggal'], true) ?>
                <span class="badge rounded-pill ms-2" style="background: #DBEAFE; color: #1D4ED8;"><i class="fa-regular fa-clock me-1"></i><?= date('H:i', strtotime($nextJadwal['waktu_mulai'])) ?> - <?= $nextJadwal['waktu_selesai'] ? date('H:i', strtotime($nextJadwal['waktu_selesai'])) : 'Selesai' ?> WIB</span>
              </div>
              <div class="small text-muted mt-1">
                <i class="fa-solid fa-location-dot text-danger me-1"></i> <?= bersih($nextJadwal['lokasi'] ?: $nextJadwal['alamat_posyandu']) ?>
              </div>
              <?php if (!empty($nextJadwal['keterangan'])): ?>
                <div class="small text-muted mt-1">
                  <i class="fa-solid fa-clipboard-check text-primary me-1"></i> <?= bersih($nextJadwal['keterangan']) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div class="small text-muted">
              <i class="fa-regular fa-circle-question me-1"></i> Belum ada jadwal pelayanan terdaftar untuk Posyandu ini.
            </div>
          <?php endif; ?>
        </div>

      </div>
      <div class="modal-footer justify-content-end">
        <button type="button" class="btn btn-sm btn-light border px-4" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>

<!-- ================= TENTANG ================= -->
<section id="tentang" class="py-5 tentang-section">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-md-6">
        <span class="section-badge">Tentang Posyandu</span>
        <h3 class="fw-bold mt-2" style="color: #123B70;">Sistem Informasi Posyandu Tropodo</h3>
        <p class="text-muted">Aplikasi ini hadir untuk membantu para kader dan bidan desa dalam memantau kesehatan seluruh warga dari berbagai generasi secara terintegrasi:</p>
        <ul class="list-unstyled tentang-list">
          <li><i class="fa-solid fa-circle-check text-primary"></i> <strong>Data Balita:</strong> Pemantauan status gizi dan deteksi dini risiko stunting.</li>
          <li><i class="fa-solid fa-circle-check text-primary"></i> <strong>Data Ibu Hamil:</strong> Pengawalan usia kehamilan dan hari perkiraan lahir (HPL).</li>
          <li><i class="fa-solid fa-circle-check text-primary"></i> <strong>Data Lansia:</strong> Pemeriksaan berkala tekanan darah dan kondisi fisik lansia.</li>
        </ul>
      </div>
      <div class="col-md-6 text-center">
        <img src="assets/img/tropodo-community.jpg" alt="Pelayanan Posyandu Tropodo" class="img-fluid rounded-4 shadow-sm border" style="max-height: 320px; width: 100%; object-fit: cover;">
      </div>
    </div>
  </div>
</section>

<footer class="app-footer text-center py-4 bg-white border-top">
  <div class="container">
    <p class="mb-0 small text-muted">
      &copy; <?= date('Y') ?> Posyandu Tropodo &mdash; Sistem Informasi Posyandu Terpadu. <br>
      Created by <strong>SMK KRIAN 1 SIDOARJO</strong>
    </p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="assets/js/script.js?v=20261117blue"></script>
<script type="application/json" id="grafik-data"><?= json_encode($grafikPosyandu, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<script>
const grafikData = JSON.parse(document.getElementById('grafik-data').textContent);

// Inisialisasi chart modal saat dibuka
document.querySelectorAll('[id^="modalPosyandu"]').forEach(function(modalEl) {
  modalEl.addEventListener('shown.bs.modal', function () {
    const pid = this.id.replace('modalPosyandu', '');
    const canvasId = 'modalChart' + pid;
    const canvas = document.getElementById(canvasId);
    if (!canvas || canvas.dataset.rendered) return;

    const data = grafikData[pid];
    if (!data || !data.label.length) return;

    new Chart(canvas, {
      type: 'line',
      data: {
        labels: data.label,
        datasets: [
          { label: 'Berat (kg)', data: data.berat, yAxisID: 'yBerat', borderColor: '#60A5FA', backgroundColor: 'rgba(96,165,250,0.12)', tension: 0.35, fill: false },
          { label: 'Tinggi (cm)', data: data.tinggi, yAxisID: 'yTinggi', borderColor: '#123B70', backgroundColor: 'rgba(18,59,112,0.12)', tension: 0.35, fill: false }
        ]
      },
      options: {
        responsive: true,
        scales: {
          x: { title: { display: true, text: 'Tanggal pengukuran' } },
          yBerat: {
            type: 'linear',
            position: 'left',
            title: { display: true, text: 'Berat (kg)' }
          },
          yTinggi: {
            type: 'linear',
            position: 'right',
            grid: { drawOnChartArea: false },
            title: { display: true, text: 'Tinggi (cm)' }
          }
        }
      }
    });
    canvas.dataset.rendered = "true";
  });
});

// Filter & pencarian jadwal posyandu
const jadwalSearch = document.getElementById('jadwalSearch');
const jadwalFilterPosyandu = document.getElementById('jadwalFilterPosyandu');
const btnResetJadwalFilter = document.getElementById('btnResetJadwalFilter');
const jadwalItems = document.querySelectorAll('.jadwal-item');
const jadwalEmptyState = document.getElementById('jadwalEmptyState');

function filterJadwal() {
  const query = jadwalSearch ? jadwalSearch.value.trim().toLowerCase() : '';
  const posyanduVal = jadwalFilterPosyandu ? jadwalFilterPosyandu.value : 'all';
  let visibleCount = 0;

  jadwalItems.forEach(item => {
    const itemPosyandu = item.getAttribute('data-posyandu');
    const itemText = item.getAttribute('data-text') || '';

    const matchPosyandu = (posyanduVal === 'all' || itemPosyandu === posyanduVal);
    const matchSearch = (!query || itemText.includes(query));

    if (matchPosyandu && matchSearch) {
      item.classList.remove('d-none');
      visibleCount++;
    } else {
      item.classList.add('d-none');
    }
  });

  if (jadwalEmptyState) {
    if (visibleCount === 0 && jadwalItems.length > 0) {
      jadwalEmptyState.classList.remove('d-none');
    } else {
      jadwalEmptyState.classList.add('d-none');
    }
  }
}

if (jadwalSearch) jadwalSearch.addEventListener('input', filterJadwal);
if (jadwalFilterPosyandu) jadwalFilterPosyandu.addEventListener('change', filterJadwal);
if (btnResetJadwalFilter) {
  btnResetJadwalFilter.addEventListener('click', function() {
    if (jadwalSearch) jadwalSearch.value = '';
    if (jadwalFilterPosyandu) jadwalFilterPosyandu.value = 'all';
    filterJadwal();
  });
}

// Highlight menu navigasi saat diklik
document.querySelectorAll('#navLanding .nav-link').forEach(function(link) {
  link.addEventListener('click', function() {
    document.querySelectorAll('#navLanding .nav-link').forEach(l => l.classList.remove('nav-pill-active'));
    this.classList.add('nav-pill-active');
  });
});
</script>
</body>
</html>
