<?php
// absen.php (Halaman Publik - Root Folder)
require 'config/koneksi.php';

// Menyamakan zona waktu dengan akun Guru (WITA - Bali/Makassar)
date_default_timezone_set('Asia/Makassar');

// 1. MENANGKAP FILTER DARI FORM ORANG TUA
$filter_kelas = isset($_GET['kelas']) ? trim($_GET['kelas']) : '';
$filter_mapel = isset($_GET['mapel']) ? trim($_GET['mapel']) : '';

// Jika tidak ada tanggal yang dipilih, defaultnya menampilkan data khusus HARI INI saja
$tgl_awal  = isset($_GET['tgl_awal']) && $_GET['tgl_awal'] != '' ? $_GET['tgl_awal'] : date('Y-m-d');
$tgl_akhir = isset($_GET['tgl_akhir']) && $_GET['tgl_akhir'] != '' ? $_GET['tgl_akhir'] : date('Y-m-d');

// 2. LOGIKA RENTANG TANGGAL ABSOLUT (ANTI-MELESET)
$whr = [];

if ($filter_kelas != '') {
    $whr[] = "s.kelas = '" . mysqli_real_escape_string($koneksi, $filter_kelas) . "'";
}
if ($filter_mapel != '') {
    $whr[] = "u.mata_pelajaran = '" . mysqli_real_escape_string($koneksi, $filter_mapel) . "'";
}

// Menggunakan DATE() dan BETWEEN memastikan pencarian 12/05/2026 s/d 12/05/2026 mengunci tepat di 1 hari itu
$whr[] = "DATE(a.tanggal) BETWEEN '" . mysqli_real_escape_string($koneksi, $tgl_awal) . "' AND '" . mysqli_real_escape_string($koneksi, $tgl_akhir) . "'";

$where_sql = count($whr) > 0 ? "WHERE " . implode(" AND ", $whr) : "";

// ==========================================
// QUERY 1: REKAPITULASI (BERDASARKAN RENTANG)
// ==========================================
$query_rekap = mysqli_query($koneksi, "
    SELECT 
        s.nisn, s.nama_siswa, s.kelas,
        SUM(CASE WHEN a.keterangan = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
        SUM(CASE WHEN a.keterangan = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
        SUM(CASE WHEN a.keterangan = 'Izin' THEN 1 ELSE 0 END) AS total_izin,
        SUM(CASE WHEN a.keterangan = 'Alpa' THEN 1 ELSE 0 END) AS total_alpa
    FROM absensi_siswa a 
    JOIN siswa s ON a.id_siswa = s.id_siswa 
    JOIN users u ON a.id_user = u.id_user 
    $where_sql
    GROUP BY s.id_siswa
    ORDER BY s.kelas ASC, s.nama_siswa ASC
");

// ==========================================
// QUERY 2: RIWAYAT HARIAN (DETAIL)
// ==========================================
$query_harian = mysqli_query($koneksi, "
    SELECT a.tanggal, a.keterangan, s.nisn, s.nama_siswa, s.kelas, u.mata_pelajaran, u.nama_lengkap AS nama_guru
    FROM absensi_siswa a 
    JOIN siswa s ON a.id_siswa = s.id_siswa 
    JOIN users u ON a.id_user = u.id_user 
    $where_sql 
    ORDER BY a.tanggal DESC, s.kelas ASC, s.nama_siswa ASC
");

// ==========================================
// OPTION FILTER DROPDOWN
// ==========================================
$opt_kelas_query = mysqli_query($koneksi, "SELECT DISTINCT kelas_diajar FROM users WHERE role='guru'");
$daftar_kelas_bersih = [];
while($k = mysqli_fetch_assoc($opt_kelas_query)) {
    $kls_arr = explode(',', $k['kelas_diajar']);
    foreach($kls_arr as $c) {
        $c = trim($c);
        if(!empty($c) && $c != '-' && !in_array($c, $daftar_kelas_bersih)) $daftar_kelas_bersih[] = $c;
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
    <title>Rekap Absensi Siswa - Publik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .table-custom th { background-color: #fd7e14 !important; color: white !important; text-align: center; border: 1px solid #dee2e6;}
        .table-custom td { vertical-align: middle; border: 1px solid #dee2e6;}
        .nav-pills-custom .nav-link.active { background-color: #fd7e14; color: white; }
        .nav-pills-custom .nav-link { color: #fd7e14; font-weight: bold; }
        .card-filter { border-left: 5px solid #fd7e14; }
        .btn-kembali:hover { transform: translateX(-5px); transition: 0.3s; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="fas fa-home me-2"></i>Beranda Publik</a>
        <a href="login.php" class="btn btn-outline-light btn-sm fw-bold">Login Sistem</a>
    </div>
</nav>

<div class="container mb-5">
    
    <div class="mb-3">
        <a href="index.php" class="btn btn-outline-secondary fw-bold shadow-sm btn-kembali">
            <i class="fas fa-arrow-left me-2"></i>Kembali ke Beranda
        </a>
    </div>

    <div class="text-center mb-4">
        <h3 class="fw-bold mb-1" style="color: #fd7e14;">Rekapitulasi Kehadiran Siswa</h3>
        <p class="text-muted fst-italic mb-0">Menampilkan data periode: <strong class="text-dark"><?= date('d/m/Y', strtotime($tgl_awal)); ?></strong> s/d <strong class="text-dark"><?= date('d/m/Y', strtotime($tgl_akhir)); ?></strong></p>
    </div>

    <div class="card shadow-sm border-0 mb-4 card-filter bg-white">
        <div class="card-body">
            <form action="absen.php" method="GET" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label fw-bold small">Kelas</label>
                    <select name="kelas" class="form-select border-warning">
                        <option value="">-- Semua --</option>
                        <?php foreach($daftar_kelas_bersih as $kls): ?>
                            <option value="<?= htmlspecialchars($kls); ?>" <?= ($filter_kelas == $kls) ? 'selected' : ''; ?>><?= htmlspecialchars($kls); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Mata Pelajaran</label>
                    <select name="mapel" class="form-select border-warning">
                        <option value="">-- Semua Mapel --</option>
                        <?php while($m = mysqli_fetch_assoc($opt_mapel)): ?>
                            <option value="<?= htmlspecialchars($m['mata_pelajaran']); ?>" <?= ($filter_mapel == $m['mata_pelajaran']) ? 'selected' : ''; ?>><?= htmlspecialchars($m['mata_pelajaran']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small">Dari Tanggal</label>
                    <input type="date" name="tgl_awal" class="form-control border-warning" value="<?= htmlspecialchars($tgl_awal); ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small">Sampai Tanggal</label>
                    <input type="date" name="tgl_akhir" class="form-control border-warning" value="<?= htmlspecialchars($tgl_akhir); ?>" required>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn text-white fw-bold w-100 shadow-sm" style="background-color: #fd7e14;">
                        <i class="fas fa-filter me-2"></i>Filter
                    </button>
                    <a href="absen.php" class="btn btn-secondary fw-bold shadow-sm" title="Reset Filter">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <ul class="nav nav-pills nav-pills-custom nav-fill mb-4 p-2 bg-white rounded shadow-sm">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-rekap" type="button">
                <i class="fas fa-chart-pie me-2"></i>Total Akumulasi
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-harian" type="button">
                <i class="fas fa-calendar-alt me-2"></i>Riwayat Detail Harian
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-rekap">
            <div class="card shadow-sm border-0 border-top border-4" style="border-color: #fd7e14 !important;">
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover table-custom mb-0">
                        <thead>
                            <tr>
                                <th width="10%">Kelas</th>
                                <th width="40%">Nama Siswa (NISN)</th>
                                <th width="12%">Hadir</th>
                                <th width="12%">Sakit</th>
                                <th width="12%">Izin</th>
                                <th width="14%">Alpa</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white">
                            <?php while($r = mysqli_fetch_assoc($query_rekap)): ?>
                            <tr>
                                <td class="text-center"><span class="badge bg-dark fs-6"><?= htmlspecialchars($r['kelas']); ?></span></td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($r['nama_siswa']); ?></strong><br>
                                    <small class="text-muted">NISN: <?= htmlspecialchars($r['nisn']); ?></small>
                                </td>
                                <td class="text-center fw-bold text-success fs-5"><?= $r['total_hadir']; ?></td>
                                <td class="text-center fw-bold text-warning fs-5"><?= $r['total_sakit']; ?></td>
                                <td class="text-center fw-bold text-info fs-5"><?= $r['total_izin']; ?></td>
                                <td class="text-center fw-bold text-danger fs-5"><?= $r['total_alpa']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if(mysqli_num_rows($query_rekap) == 0): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">Data rekapitulasi tidak ditemukan untuk rentang tanggal tersebut.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-harian">
            <div class="card shadow-sm border-0 border-top border-4" style="border-color: #fd7e14 !important;">
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover table-custom mb-0">
                        <thead>
                            <tr>
                                <th width="12%">Tanggal</th>
                                <th width="18%">Kelas & Mapel</th>
                                <th width="35%">Nama Siswa (NISN)</th>
                                <th width="15%">Status Kehadiran</th>
                                <th width="20%">Guru Pencatat</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white">
                            <?php while($h = mysqli_fetch_assoc($query_harian)): 
                                $badge = 'bg-secondary';
                                if($h['keterangan'] == 'Hadir') $badge = 'bg-success';
                                elseif($h['keterangan'] == 'Sakit') $badge = 'bg-warning text-dark';
                                elseif($h['keterangan'] == 'Izin') $badge = 'bg-info text-dark';
                                elseif($h['keterangan'] == 'Alpa') $badge = 'bg-danger';
                            ?>
                            <tr>
                                <td class="text-center fw-bold text-dark"><?= date('d/m/Y', strtotime($h['tanggal'])); ?></td>
                                <td class="text-center">
                                    <span class="badge bg-dark fs-6 mb-1 d-block"><?= htmlspecialchars($h['kelas']); ?></span>
                                    <small class="text-muted fw-bold"><?= htmlspecialchars($h['mata_pelajaran']); ?></small>
                                </td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($h['nama_siswa']); ?></strong><br>
                                    <small class="text-muted">NISN: <?= htmlspecialchars($h['nisn']); ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $badge; ?> fs-6 shadow-sm"><?= htmlspecialchars($h['keterangan']); ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="text-secondary fst-italic"><i class="fas fa-user-edit me-1"></i> <?= htmlspecialchars($h['nama_guru']); ?></span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if(mysqli_num_rows($query_harian) == 0): ?>
                                <tr><td colspan="5" class="text-center py-5 text-muted">Riwayat absen tidak ditemukan untuk rentang tanggal tersebut.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>