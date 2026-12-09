<?php
require_once 'includes/auth.php';
require_once 'config/koneksi.php';
require_once 'includes/functions.php';
cekRoleAdminAtauBidan();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['csrf_token'];

$posyanduFilter = isPetugas() ? (int)(getAssignedPosyanduId() ?? 0) : (int)($_GET['posyandu_id'] ?? 0);
if (isPetugas() && $posyanduFilter <= 0) { header('Location: login.php?error=akses_ditolak'); exit; }
$cari = trim($_GET['cari'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$daftarPosyandu = [];
$resP = isPetugas() ? mysqli_query($koneksi, "SELECT id, nama FROM posyandu WHERE id=" . $posyanduFilter) : mysqli_query($koneksi, "SELECT id, nama FROM posyandu ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($resP)) $daftarPosyandu[] = $row;

$sql = "SELECT b.*, p.nama AS nama_posyandu FROM balita b JOIN posyandu p ON p.id=b.posyandu_id WHERE b.kategori='balita'";
$params = []; $types = '';

if ($posyanduFilter > 0) { 
    $sql .= " AND b.posyandu_id=?"; 
    $params[] = $posyanduFilter; 
    $types .= 'i'; 
}
if ($statusFilter !== '') {
    $sql .= " AND b.status=?";
    $params[] = $statusFilter;
    $types .= 's';
}
if ($cari !== '') { 
    $sql .= " AND (b.nama LIKE ? OR b.nik LIKE ? OR b.nama_ayah LIKE ? OR b.nama_ibu LIKE ?)"; 
    $like = "%$cari%"; 
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like; 
    $types .= 'ssss'; 
}
$sql .= " ORDER BY b.id DESC";

if ($types) {
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $daftarData = [];
    while ($row = mysqli_fetch_assoc($res)) $daftarData[] = $row;
} else {
    $res = mysqli_query($koneksi, $sql);
    $daftarData = [];
    while ($row = mysqli_fetch_assoc($res)) $daftarData[] = $row;
}

$sukses = $_GET['sukses'] ?? '';
$aksesDitolak = ($_GET['error'] ?? '') === 'akses_ditolak';
$importResult = $_SESSION['import_result'] ?? null;
if (($importResult['kategori'] ?? '') === 'balita') unset($_SESSION['import_result']);
else $importResult = null;
$pageTitle = 'Data Balita';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>
<main class="container-fluid px-3 px-lg-4 py-4">
  <?php if (($_GET['error'] ?? '') === 'akses_ditolak'): ?><div class="alert alert-warning">Akses hanya tersedia untuk Posyandu yang ditugaskan kepada akun Petugas ini.</div><?php endif; ?>
  <div class="page-heading mb-4 d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
      <h4 class="fw-bold mb-0"><i class="fa-solid fa-child-reaching me-2" style="color: #60A5FA;"></i>Data Balita</h4>
      <p class="text-muted small mb-0">Pengelolaan data pertumbuhan dan gizi balita Posyandu Tropodo</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="export-data.php?kategori=balita&cari=<?= urlencode($cari) ?>&posyandu_id=<?= $posyanduFilter ?>" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-file-excel me-1"></i> Rekap Excel</a>
      <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importBalitaModal"><i class="fa-solid fa-file-import me-1"></i> Import CSV</button>
      <a href="tambah-balita.php" class="btn btn-pink-solid btn-3d"><i class="fa-solid fa-plus me-1"></i> Tambah Balita</a>
    </div>
  </div>

  <?php if ($aksesDitolak): ?>
    <div class="alert alert-warning"><i class="fa-solid fa-lock me-2"></i>Akun Petugas hanya dapat mengakses data Balita, Ibu Hamil, dan Lansia.</div>
  <?php endif; ?>

  <?php if ($importResult): ?>
    <?php if (!empty($importResult['success'])): ?>
      <div class="alert alert-success"><i class="fa-solid fa-circle-check me-2"></i><?= bersih($importResult['success']) ?></div>
    <?php else: ?>
      <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?= bersih($importResult['error'] ?? 'Impor gagal.') ?>
        <?php if (!empty($importResult['errors'])): ?>
          <ul class="mb-0 mt-2"><?php foreach ($importResult['errors'] as $error): ?><li><?= bersih($error) ?></li><?php endforeach; ?></ul>
          <?php if (($importResult['error_count'] ?? 0) > count($importResult['errors'])): ?><small>Menampilkan <?= count($importResult['errors']) ?> dari <?= (int)$importResult['error_count'] ?> kesalahan.</small><?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <div class="modal fade" id="importBalitaModal" tabindex="-1" aria-labelledby="importBalitaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form action="proses/import-data.php" method="POST" enctype="multipart/form-data">
          <div class="modal-header">
            <h5 class="modal-title" id="importBalitaModalLabel">Import Data Balita</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="kategori" value="balita">
            <input type="hidden" name="csrf_token" value="<?= bersih($csrfToken) ?>">
            <label for="csvBalita" class="form-label">File CSV</label>
            <input type="file" id="csvBalita" name="file_csv" class="form-control" accept=".csv,text/csv" required>
            <div class="form-text">Maksimal 5 MB. Semua baris harus valid agar data diimpor.</div>
            <p class="mt-3 mb-2"><a href="template-import.php?kategori=balita"><i class="fa-solid fa-download me-1"></i>Unduh template CSV</a></p>
            <div class="small text-muted">Gunakan posyandu_id berikut:
              <?php foreach ($daftarPosyandu as $p): ?><span class="badge bg-light text-dark border"><?= (int)$p['id'] ?>: <?= bersih($p['nama']) ?></span> <?php endforeach; ?>
            </div>
            <div class="small text-muted mt-2">Tanggal gunakan YYYY-MM-DD atau DD/MM/YYYY; jenis kelamin L/P. NIK yang sudah terdaftar tidak dapat diimpor.</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-file-import me-1"></i> Import Data</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <?php if ($sukses === 'tambah'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fa-solid fa-circle-check me-2"></i>Data balita berhasil ditambahkan!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php elseif ($sukses === 'edit'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fa-solid fa-circle-check me-2"></i>Data balita berhasil diperbarui!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php elseif ($sukses === 'hapus'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fa-solid fa-circle-check me-2"></i>Data balita berhasil dihapus!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Filter & Pencarian -->
  <div class="chart-card mb-3">
    <form method="GET" class="row g-2 align-items-center">
      <div class="col-md-4">
        <div class="input-group">
          <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
          <input type="text" name="cari" value="<?= bersih($cari) ?>" class="form-control" placeholder="Cari nama, NIK, ortu...">
        </div>
      </div>
      <div class="col-md-3">
        <select name="posyandu_id" class="form-select">
          <?php if (!isPetugas()): ?><option value="0">Semua Posyandu</option><?php endif; ?>
          <?php foreach ($daftarPosyandu as $p): ?>
            <option value="<?= $p['id'] ?>" <?= $posyanduFilter == $p['id'] ? 'selected' : '' ?>><?= bersih($p['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <option value="Normal" <?= $statusFilter === 'Normal' ? 'selected' : '' ?>>Normal</option>
          <option value="Berisiko" <?= $statusFilter === 'Berisiko' ? 'selected' : '' ?>>Berisiko</option>
          <option value="Stunting" <?= $statusFilter === 'Stunting' ? 'selected' : '' ?>>Stunting</option>
        </select>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-pink-outline w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
      </div>
      <div class="col-md-1">
        <a href="data-balita.php" class="btn btn-light w-100" title="Reset filter"><i class="fa-solid fa-rotate-left"></i></a>
      </div>
    </form>
  </div>

  <!-- Tabel Data Balita Responsif -->
  <div class="chart-card">
    <div class="table-responsive">
      <table class="table table-modern align-middle mb-0">
        <thead>
          <tr>
            <th>No</th>
            <th>ID Balita</th>
            <th>NIK Anak</th>
            <th>Nama Balita</th>
            <th>JK</th>
            <th>Tgl Lahir</th>
            <th>Umur</th>
            <th>Nama Orang Tua</th>
            <th>Alamat</th>
            <th>Berat</th>
            <th>Tinggi</th>
            <th>Status Gizi</th>
            <th>Status Balita</th>
            <th>Tgl Periksa</th>
            <th>Posyandu</th>
            <th class="text-center" style="min-width: 120px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarData)): ?>
            <tr>
              <td colspan="16" class="text-center text-muted py-4">
                <i class="fa-solid fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                Belum ada data balita. <a href="tambah-balita.php" class="fw-semibold" style="color: #60A5FA;">Tambah data baru</a>
              </td>
            </tr>
          <?php endif; ?>
          <?php 
          $no = 1; 
          foreach ($daftarData as $b): 
            $umurBulan = hitungUmurBulan($b['ttl']);
            $ortu = [];
            if (!empty($b['nama_ayah'])) $ortu[] = 'A: ' . bersih($b['nama_ayah']);
            if (!empty($b['nama_ibu'])) $ortu[] = 'I: ' . bersih($b['nama_ibu']);
            $ortuStr = !empty($ortu) ? implode('<br>', $ortu) : '-';
          ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><span class="badge bg-light text-dark fw-bold border">B-<?= str_pad($b['id'], 3, '0', STR_PAD_LEFT) ?></span></td>
              <td class="fw-semibold text-nowrap"><?= bersih($b['nik']) ?></td>
              <td class="fw-bold text-nowrap" style="color: #123B70;"><?= bersih($b['nama']) ?></td>
              <td><?= $b['jk'] === 'L' ? '<span class="badge" style="background:#E0EFFE; color:#123B70;">L</span>' : '<span class="badge" style="background:#FCE7F3; color:#9D174D;">P</span>' ?></td>
              <td class="text-nowrap"><?= date('d-m-Y', strtotime($b['ttl'])) ?></td>
              <td class="text-nowrap"><?= formatUmur($umurBulan) ?></td>
              <td class="small text-nowrap"><?= $ortuStr ?></td>
              <td class="small" style="max-width: 140px;"><?= bersih($b['alamat'] ?? '-') ?></td>
              <td><?= $b['berat'] ?> kg</td>
              <td><?= $b['tinggi'] ?> cm</td>
              <td><span class="<?= badgeStatus($b['status']) ?>"><?= bersih($b['status']) ?></span></td>
              <td><span class="badge <?= ($b['status_peserta'] ?? 'Aktif') === 'Sudah Remaja' ? 'bg-warning text-dark' : 'bg-success' ?>"><?= bersih($b['status_peserta'] ?? 'Aktif') ?></span></td>
              <td class="text-nowrap"><?= !empty($b['tanggal_periksa']) ? date('d-m-Y', strtotime($b['tanggal_periksa'])) : date('d-m-Y', strtotime($b['created_at'])) ?></td>
              <td class="text-nowrap"><span class="badge bg-secondary bg-opacity-10 text-dark"><?= bersih($b['nama_posyandu']) ?></span></td>
              <td class="text-center text-nowrap">
                <a href="detail-balita.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-pink" title="Lihat Detail & Grafik"><i class="fa-solid fa-eye"></i></a>
                <a href="edit-balita.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-blue" title="Edit Data"><i class="fa-solid fa-pen"></i></a>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                  <a href="proses/hapus-balita.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger btn-hapus" title="Hapus Data"><i class="fa-solid fa-trash"></i></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
<?php require_once 'includes/footer.php'; ?>
