<?php
// rpp.php (Halaman Publik)
require 'config/koneksi.php';

$whr = [];
$filter_kelas = $_GET['kelas'] ?? '';
$filter_mapel = $_GET['mapel'] ?? '';
$filter_tgl = $_GET['tanggal'] ?? '';

// Filter menggunakan LIKE agar bisa mencari data di dalam string yang digabung
if ($filter_kelas) $whr[] = "u.kelas_diajar LIKE '%" . mysqli_real_escape_string($koneksi, $filter_kelas) . "%'";
if ($filter_mapel) $whr[] = "u.mata_pelajaran = '" . mysqli_real_escape_string($koneksi, $filter_mapel) . "'";
if ($filter_tgl) $whr[] = "r.tanggal = '" . mysqli_real_escape_string($koneksi, $filter_tgl) . "'";

$where_sql = count($whr) > 0 ? "WHERE " . implode(" AND ", $whr) : "";

// Menarik u.kelas_diajar AS kelas_guru dari tabel users
$query_rpp = mysqli_query($koneksi, "
    SELECT r.*, u.nama_lengkap, u.mata_pelajaran AS mapel_guru, u.kelas_diajar AS kelas_guru 
    FROM rpp_guru r 
    JOIN users u ON r.id_user = u.id_user 
    $where_sql 
    ORDER BY r.tanggal DESC, r.id_rpp DESC
");

// LOGIKA PEMBERSIH DROPDOWN KELAS
$opt_kelas_query = mysqli_query($koneksi, "SELECT DISTINCT kelas_diajar FROM users WHERE role='guru'");
$daftar_kelas_bersih = [];
while($k = mysqli_fetch_assoc($opt_kelas_query)) {
    $kls_arr = explode(',', $k['kelas_diajar']);
    foreach($kls_arr as $c) {
        $c = trim($c);
        if(!empty($c) && $c != '-' && !in_array($c, $daftar_kelas_bersih)) {
            $daftar_kelas_bersih[] = $c;
        }
    }
}
sort($daftar_kelas_bersih);

$opt_mapel = mysqli_query($koneksi, "SELECT DISTINCT mata_pelajaran FROM users WHERE role='guru' ORDER BY mata_pelajaran");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rencana Pembelajaran - Publik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .table-rpp th { background-color: #0d6efd !important; color: white !important; text-align: center; }
        .btn-kembali { transition: all 0.3s; }
        .btn-kembali:hover { transform: translateX(-5px); }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="fas fa-home me-2"></i>Beranda Publik</a>
        <a href="login.php" class="btn btn-outline-light btn-sm fw-bold">Login Sistem</a>
    </div>
</nav>

<div class="container-fluid px-4 mb-5">
    
    <!-- TOMBOL KEMBALI -->
    <div class="mb-3">
        <a href="index.php" class="btn btn-outline-secondary fw-bold btn-kembali shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Kembali ke Beranda
        </a>
    </div>

    <h3 class="text-primary fw-bold text-center mb-4">Rencana Pembelajaran Guru (RPP)</h3>

    <!-- KOTAK FILTER -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-body">
            <form action="" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Filter Kelas</label>
                    <select name="kelas" class="form-select border-primary">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach($daftar_kelas_bersih as $kls): ?>
                            <option value="<?= htmlspecialchars($kls); ?>" <?= ($filter_kelas == $kls) ? 'selected' : ''; ?>><?= htmlspecialchars($kls); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small">Filter Mata Pelajaran</label>
                    <select name="mapel" class="form-select border-primary">
                        <option value="">-- Semua Mapel --</option>
                        <?php while($m = mysqli_fetch_assoc($opt_mapel)): ?>
                            <option value="<?= $m['mata_pelajaran']; ?>" <?= ($filter_mapel == $m['mata_pelajaran']) ? 'selected' : ''; ?>><?= $m['mata_pelajaran']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Tanggal / Bulan / Tahun</label>
                    <input type="date" name="tanggal" class="form-control border-primary" value="<?= $filter_tgl; ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary fw-bold w-100"><i class="fas fa-search me-2"></i>Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL DATA -->
    <div class="card shadow-sm border-0 border-top border-primary border-4">
        <div class="card-body p-0 table-responsive">
            <table class="table table-bordered table-hover table-rpp mb-0">
                <thead>
                    <tr>
                        <th width="8%">Tanggal</th>
                        <th width="14%">Guru, Mapel & Kelas</th>
                        <th width="18%">Tujuan</th>
                        <th width="20%">Materi / Isi</th>
                        <th width="14%">Metode</th>
                        <th width="13%">Media</th>
                        <th width="13%">Evaluasi</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php while($row = mysqli_fetch_assoc($query_rpp)): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                        <td>
                            <strong class="text-primary"><?= $row['nama_lengkap']; ?></strong><br>
                            <small class="text-dark fw-bold"><?= $row['mapel_guru']; ?></small><br>
                            <span class="badge bg-success mt-1">Kelas: <?= htmlspecialchars($row['kelas_guru']); ?></span>
                        </td>
                        <td><?= nl2br($row['tujuan_pembelajaran']); ?></td>
                        <td><?= nl2br($row['materi_isi']); ?></td>
                        <td><?= $row['metode_strategi']; ?></td>
                        <td><?= $row['media_sumber']; ?></td>
                        <td><?= $row['asesmen_evaluasi']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if(mysqli_num_rows($query_rpp) == 0): ?><tr><td colspan="7" class="text-center py-4 text-muted">Data tidak ditemukan.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>