<?php
// jurnal.php (Halaman Publik - Root Folder)
require 'config/koneksi.php';

$whr = [];
$filter_kelas = $_GET['kelas'] ?? '';
$filter_mapel = $_GET['mapel'] ?? '';
$filter_tgl = $_GET['tanggal'] ?? '';

// Filter kelas mencari spesifik kelas yang diajarkan pada jurnal tersebut
if ($filter_kelas) $whr[] = "j.kelas = '" . mysqli_real_escape_string($koneksi, $filter_kelas) . "'";
// Filter Mapel diarahkan langsung ke tabel users (u.mata_pelajaran) agar sesuai data master terbaru
if ($filter_mapel) $whr[] = "u.mata_pelajaran = '" . mysqli_real_escape_string($koneksi, $filter_mapel) . "'";
if ($filter_tgl) $whr[] = "j.tanggal = '" . mysqli_real_escape_string($koneksi, $filter_tgl) . "'";

$where_sql = count($whr) > 0 ? "WHERE " . implode(" AND ", $whr) : "";

// PERBAIKAN: Mengambil u.mata_pelajaran AS mapel_guru langsung dari tabel users
$query_jurnal = mysqli_query($koneksi, "
    SELECT j.*, u.nama_lengkap, u.mata_pelajaran AS mapel_guru 
    FROM jurnal_mengajar j 
    JOIN users u ON j.id_user = u.id_user 
    $where_sql 
    ORDER BY j.tanggal DESC, j.id_jurnal DESC
");

// LOGIKA PEMBERSIH DROPDOWN KELAS: Mengambil daftar kelas HANYA dari guru yang aktif saat ini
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
sort($daftar_kelas_bersih); // Mengurutkan kelas sesuai abjad (A-Z)

// Dropdown mapel mengambil data Master dari tabel users
$opt_mapel = mysqli_query($koneksi, "SELECT DISTINCT mata_pelajaran FROM users WHERE role='guru' ORDER BY mata_pelajaran");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Mengajar - Publik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .table-jurnal th { background-color: #198754 !important; color: white !important; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #dee2e6;}
        .table-jurnal td { vertical-align: middle; font-size: 0.95rem; border: 1px solid #dee2e6; }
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

<div class="container mb-5">
    
    <!-- TOMBOL KEMBALI -->
    <div class="mb-3">
        <a href="index.php" class="btn btn-outline-secondary fw-bold btn-kembali shadow-sm">
            <i class="fas fa-arrow-left me-2"></i>Kembali ke Beranda
        </a>
    </div>

    <div class="text-center mb-4">
        <h2 class="text-success fw-bold mb-0">Jurnal Mengajar Harian</h2>
        <p class="text-muted fst-italic">"Disiplin, Berbudaya, Berprestasi"</p>
    </div>

    <!-- KOTAK FILTER PENCARIAN -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-body">
            <form action="" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Filter Kelas</label>
                    <select name="kelas" class="form-select border-success">
                        <option value="">-- Semua Kelas --</option>
                        <!-- Menggunakan daftar kelas bersih yang bersumber dari tabel users -->
                        <?php foreach($daftar_kelas_bersih as $kls): ?>
                            <option value="<?= htmlspecialchars($kls); ?>" <?= ($filter_kelas == $kls) ? 'selected' : ''; ?>><?= htmlspecialchars($kls); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small">Filter Mata Pelajaran</label>
                    <select name="mapel" class="form-select border-success">
                        <option value="">-- Semua Mapel --</option>
                        <?php while($m = mysqli_fetch_assoc($opt_mapel)): ?>
                            <option value="<?= htmlspecialchars($m['mata_pelajaran']); ?>" <?= ($filter_mapel == $m['mata_pelajaran']) ? 'selected' : ''; ?>><?= htmlspecialchars($m['mata_pelajaran']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Tanggal / Bulan / Tahun</label>
                    <input type="date" name="tanggal" class="form-control border-success" value="<?= htmlspecialchars($filter_tgl); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-success fw-bold w-100"><i class="fas fa-search me-2"></i>Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL DATA -->
    <div class="card shadow-sm border-0 border-top border-success border-4">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-jurnal mb-0">
                <thead>
                    <tr>
                        <th width="12%">Tanggal</th>
                        <th width="20%">Guru & Mapel</th>
                        <th width="13%">Kelas / Jam</th>
                        <th width="35%">Uraian Materi / Kegiatan</th>
                        <th width="20%">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php while($row = mysqli_fetch_assoc($query_jurnal)): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                        <td>
                            <strong class="text-success"><?= htmlspecialchars($row['nama_lengkap']); ?></strong><br>
                            <!-- Menampilkan mapel langsung dari profil guru terkini -->
                            <small class="text-dark fw-bold"><?= htmlspecialchars($row['mapel_guru']); ?></small>
                        </td>
                        <td class="text-center">
                            <!-- Menampilkan kelas spesifik tempat guru mengajar pada jam tersebut -->
                            <span class="badge bg-success mb-1 d-block fs-6"><?= htmlspecialchars($row['kelas']); ?></span>
                            <small class="fw-bold text-muted">Jam: <?= htmlspecialchars($row['jam_ke']); ?></small>
                        </td>
                        <td><?= nl2br(htmlspecialchars($row['materi_bahasan'])); ?></td>
                        <td><span class="text-secondary fst-italic"><?= htmlspecialchars($row['keterangan'] ?? '-'); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if(mysqli_num_rows($query_jurnal) == 0): ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">Data Jurnal Mengajar tidak ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>