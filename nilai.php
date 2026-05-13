<?php
// nilai.php (Halaman Publik - Root Folder)
require 'config/koneksi.php';
date_default_timezone_set('Asia/Makassar');

// --- Menangkap filter ---
$filter_nama  = isset($_GET['nama_siswa']) ? trim($_GET['nama_siswa']) : '';
$filter_kelas = isset($_GET['kelas']) ? trim($_GET['kelas']) : '';
$filter_mapel = isset($_GET['mapel']) ? trim($_GET['mapel']) : '';
$filter_jenis = isset($_GET['jenis_nilai']) ? trim($_GET['jenis_nilai']) : ''; 
$tgl_awal  = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : '';
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : '';

$whr = [];

if ($filter_nama != '') $whr[] = "s.nama_siswa LIKE '%" . mysqli_real_escape_string($koneksi, $filter_nama) . "%'";
if ($filter_kelas != '') $whr[] = "n.kelas = '" . mysqli_real_escape_string($koneksi, $filter_kelas) . "'";
if ($filter_mapel != '') $whr[] = "n.mata_pelajaran = '" . mysqli_real_escape_string($koneksi, $filter_mapel) . "'";
if ($filter_jenis != '') $whr[] = "n.jenis_nilai = '" . mysqli_real_escape_string($koneksi, $filter_jenis) . "'";

// Filter Tanggal Penilaian
if ($tgl_awal != '' && $tgl_akhir != '') {
    $whr[] = "n.tanggal_penilaian BETWEEN '" . mysqli_real_escape_string($koneksi, $tgl_awal) . "' AND '" . mysqli_real_escape_string($koneksi, $tgl_akhir) . "'";
}

$where_sql = count($whr) > 0 ? "WHERE " . implode(" AND ", $whr) : "";

// =========================================================================================
// PERBAIKAN PENTING: 
// Mengubah 'LEFT JOIN siswa' menjadi 'JOIN siswa' (Inner Join).
// Ini berfungsi untuk MENYEMBUNYIKAN data nilai lama jika siswanya sudah dihapus di Master Data.
// =========================================================================================
$query_nilai = mysqli_query($koneksi, "
    SELECT n.*, s.nama_siswa, u.nama_lengkap AS nama_guru
    FROM nilai_siswa n 
    JOIN siswa s ON n.nisn = s.nisn 
    LEFT JOIN users u ON n.id_user = u.id_user 
    $where_sql 
    ORDER BY n.tanggal_penilaian DESC, s.nama_siswa ASC
");

$opt_kelas = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC");
$opt_mapel = mysqli_query($koneksi, "SELECT DISTINCT mata_pelajaran FROM users WHERE role='guru' ORDER BY mata_pelajaran ASC");
$opt_jenis = mysqli_query($koneksi, "SELECT DISTINCT jenis_nilai FROM nilai_siswa ORDER BY jenis_nilai ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Nilai Siswa - Publik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .table-nilai th { background-color: #0dcaf0 !important; color: #000 !important; text-align: center; border: 1px solid #dee2e6;}
        .table-nilai td { vertical-align: middle; border: 1px solid #dee2e6;}
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4 shadow-sm"><div class="container"><a class="navbar-brand fw-bold" href="index.php">Beranda Publik</a></div></nav>
<div class="container-fluid px-4 mb-5">
    <div class="mb-3"><a href="index.php" class="btn btn-outline-secondary fw-bold shadow-sm">← Kembali</a></div>
    <div class="text-center mb-4"><h3 class="fw-bold">Laporan Penilaian Siswa</h3></div>

    <div class="card shadow-sm border-0 mb-4 bg-white"><div class="card-body">
        <form action="" method="GET" class="row g-3 align-items-end">
            <div class="col-md-2"><label class="form-label fw-bold small">Cari Nama Siswa</label><input type="text" name="nama_siswa" class="form-control border-info" placeholder="Ketik nama anak..." value="<?= htmlspecialchars($filter_nama); ?>"></div>
            
            <div class="col-md-2"><label class="form-label fw-bold small">Kelas</label><select name="kelas" class="form-select border-info"><option value="">-- Semua --</option><?php while($k = mysqli_fetch_assoc($opt_kelas)): ?><option value="<?= htmlspecialchars($k['kelas']); ?>" <?= ($filter_kelas == $k['kelas']) ? 'selected' : ''; ?>><?= htmlspecialchars($k['kelas']); ?></option><?php endwhile; ?></select></div>
            <div class="col-md-2"><label class="form-label fw-bold small">Mapel</label><select name="mapel" class="form-select border-info"><option value="">-- Semua --</option><?php while($m = mysqli_fetch_assoc($opt_mapel)): ?><option value="<?= htmlspecialchars($m['mata_pelajaran']); ?>" <?= ($filter_mapel == $m['mata_pelajaran']) ? 'selected' : ''; ?>><?= htmlspecialchars($m['mata_pelajaran']); ?></option><?php endwhile; ?></select></div>
            <div class="col-md-2"><label class="form-label fw-bold small">Jenis</label><select name="jenis_nilai" class="form-select border-info"><option value="">-- Semua --</option><?php while($j = mysqli_fetch_assoc($opt_jenis)): ?><option value="<?= htmlspecialchars($j['jenis_nilai']); ?>" <?= ($filter_jenis == $j['jenis_nilai']) ? 'selected' : ''; ?>><?= htmlspecialchars($j['jenis_nilai']); ?></option><?php endwhile; ?></select></div>
            <div class="col-md-2"><label class="form-label fw-bold small">Dari Tgl</label><input type="date" name="tgl_awal" class="form-control border-info" value="<?= htmlspecialchars($tgl_awal); ?>"></div>
            <div class="col-md-2"><label class="form-label fw-bold small">Sampai Tgl</label><input type="date" name="tgl_akhir" class="form-control border-info" value="<?= htmlspecialchars($tgl_akhir); ?>"></div>
            
            <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                <button type="submit" class="btn btn-info fw-bold px-4">Filter</button>
                <a href="nilai.php" class="btn btn-secondary px-3" title="Reset">↺ Reset</a>
            </div>
        </form>
    </div></div>

    <div class="card shadow-sm border-0 border-top border-4 border-info"><div class="card-body p-0 table-responsive">
        <table class="table table-striped table-hover table-nilai mb-0">
            <thead><tr><th width="12%">Tgl Penilaian</th><th width="8%">Kelas</th><th width="30%">Nama Siswa</th><th width="20%">Mapel</th><th width="15%">Jenis</th><th width="15%">Nilai</th></tr></thead>
            <tbody class="bg-white">
                <?php while($row = mysqli_fetch_assoc($query_nilai)): ?>
                <tr>
                    <td class="text-center fw-bold">
                        <?= (!empty($row['tanggal_penilaian']) && $row['tanggal_penilaian'] != '0000-00-00') ? date('d/m/Y', strtotime($row['tanggal_penilaian'])) : '-'; ?>
                    </td>
                    <td class="text-center"><span class="badge bg-dark fs-6"><?= htmlspecialchars($row['kelas']); ?></span></td>
                    <td><strong><?= htmlspecialchars($row['nama_siswa']); ?></strong><br><small class="text-muted">NISN: <?= htmlspecialchars($row['nisn']); ?></small></td>
                    <td><span class="fw-bold text-info"><?= htmlspecialchars($row['mata_pelajaran']); ?></span></td>
                    <td class="text-center fw-bold text-secondary"><?= htmlspecialchars($row['jenis_nilai']); ?></td>
                    <td class="text-center"><h4 class="fw-bold text-success mb-0"><?= htmlspecialchars($row['nilai']); ?></h4></td>
                </tr>
                <?php endwhile; ?>
                <?php if(mysqli_num_rows($query_nilai) == 0): ?><tr><td colspan="6" class="text-center py-5">Data belum tersedia atau tidak ditemukan.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div>
</div>
</body>
</html>