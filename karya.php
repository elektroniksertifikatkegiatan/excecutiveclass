<?php
// karya.php (Halaman Publik - Root Folder)
require 'config/koneksi.php';
date_default_timezone_set('Asia/Makassar');

// PERBAIKAN TOTAL: Menggunakan fungsi thumbnail yang terbukti 100% berhasil di menu Layanan Admin
function get_drive_thumbnail($url) {
    if(empty($url)) return 'https://via.placeholder.com/800x500?text=Karya+Siswa';
    
    // Memotong ID dengan akurat baik dari format /d/ maupun id=
    if(preg_match('/\/d\/(.*?)\//', $url, $matches) || preg_match('/id=([^&]+)/', $url, $matches)) {
        return "https://drive.google.com/thumbnail?id=" . $matches[1] . "&sz=w1000"; 
    }
    
    // Jika format URL tidak dikenali, kembalikan gambar aslinya (berjaga-jaga jika diisi link selain gdrive)
    return $url;
}

// =========================================================================
// 1. LOGIKA TAMPILAN DETAIL (JIKA ID_KARYA DIPILIH / DIKLIK BACA SELENGKAPNYA)
// =========================================================================
if (isset($_GET['id_karya'])) {
    $id_karya = mysqli_real_escape_string($koneksi, $_GET['id_karya']);
    $query_detail = mysqli_query($koneksi, "
        SELECT k.*, u.nama_lengkap, COALESCE(k.mata_pelajaran, u.mata_pelajaran) AS mapel_tampil 
        FROM karya_siswa k 
        JOIN users u ON k.id_user = u.id_user 
        WHERE k.id_karya = '$id_karya'
    ");
    $detail = mysqli_fetch_assoc($query_detail);

    if (!$detail) {
        header("Location: karya.php");
        exit;
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Karya - <?= htmlspecialchars($detail['nama_pembuat']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .detail-img { width: 100%; max-height: 600px; object-fit: contain; background: #f8f9fa; border-radius: 12px; border: 1px solid #dee2e6; }
        .content-area { line-height: 1.8; font-size: 1.1rem; color: #333; }
        .breadcrumb-item a { text-decoration: none; font-weight: bold; }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container"><a class="navbar-brand fw-bold" href="index.php">Beranda Publik</a></div>
</nav>

<div class="container mb-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb bg-white p-3 shadow-sm rounded">
            <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
            <li class="breadcrumb-item"><a href="karya.php">Galeri Karya</a></li>
            <li class="breadcrumb-item active">Detail Karya</li>
        </ol>
    </nav>

    <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
        <div class="card-body p-lg-5">
            <div class="text-center mb-4">
                <img src="<?= get_drive_thumbnail($detail['link_gdrive']); ?>" class="detail-img shadow-sm" alt="Gambar Karya Siswa">
            </div>

            <div class="row mb-4">
                <div class="col-md-8">
                    <h2 class="fw-bold text-dark mb-1"><?= htmlspecialchars($detail['nama_pembuat']); ?></h2>
                    <p class="text-primary fw-bold fs-5 mb-0"><i class="fas fa-book-open me-2"></i><?= htmlspecialchars($detail['mapel_tampil']); ?></p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <span class="badge bg-dark fs-6 px-3 py-2">Kelas <?= htmlspecialchars($detail['kelas']); ?></span><br>
                    <small class="text-muted fw-bold mt-2 d-inline-block">Diposting: <?= date('d F Y', strtotime($detail['tanggal_posting'] ?: $detail['waktu_upload'])); ?></small>
                </div>
            </div>

            <hr>

            <div class="content-area p-3">
                <?= $detail['deskripsi']; ?>
            </div>

            <div class="mt-5 pt-4 border-top">
                <a href="karya.php" class="btn btn-outline-secondary btn-lg fw-bold px-5 rounded-pill">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Galeri
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
<?php 
exit; 
} 

// =========================================================================
// 2. LOGIKA TAMPILAN GALERI UTAMA (JIKA TIDAK ADA ID_KARYA)
// =========================================================================
$filter_kelas = $_GET['kelas'] ?? '';
$filter_mapel = $_GET['mapel'] ?? ''; 
$filter_tgl   = $_GET['tanggal'] ?? '';

$whr = [];
if ($filter_kelas) $whr[] = "k.kelas = '" . mysqli_real_escape_string($koneksi, $filter_kelas) . "'";
if ($filter_mapel) $whr[] = "COALESCE(k.mata_pelajaran, u.mata_pelajaran) = '" . mysqli_real_escape_string($koneksi, $filter_mapel) . "'";
if ($filter_tgl)   $whr[] = "COALESCE(k.tanggal_posting, DATE(k.waktu_upload)) = '" . mysqli_real_escape_string($koneksi, $filter_tgl) . "'";

$where_sql = count($whr) > 0 ? "WHERE " . implode(" AND ", $whr) : "";

// PAGINATION
$batas = 9; 
$halaman = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$mulai = ($halaman > 1) ? ($halaman * $batas) - $batas : 0;

$query_jumlah = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM karya_siswa k JOIN users u ON k.id_user = u.id_user $where_sql");
$total_data = mysqli_fetch_assoc($query_jumlah)['total'];
$total_halaman = ceil($total_data / $batas);

$query_karya = mysqli_query($koneksi, "
    SELECT k.*, u.nama_lengkap, COALESCE(k.mata_pelajaran, u.mata_pelajaran) AS mapel_tampil 
    FROM karya_siswa k 
    JOIN users u ON k.id_user = u.id_user 
    $where_sql 
    ORDER BY COALESCE(k.tanggal_posting, DATE(k.waktu_upload)) DESC, k.waktu_upload DESC 
    LIMIT $mulai, $batas
");

$opt_kelas = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC");
$opt_mapel = mysqli_query($koneksi, "SELECT DISTINCT mata_pelajaran FROM users WHERE role='guru' ORDER BY mata_pelajaran");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri Karya - Publik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .img-karya { height: 200px; width: 100%; object-fit: contain; background-color: #f1f3f5; border-bottom: 3px solid #0d6efd; padding: 10px; }
        .card-karya { transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .card-karya:hover{ transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
        .btn-baca { border-radius: 20px; font-weight: bold; }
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
    <h3 class="text-primary fw-bold text-center mb-4"><i class="fas fa-paint-brush me-2"></i>Galeri Portofolio & Karya Siswa</h3>

    <div class="card shadow-sm border-0 mb-4 bg-white rounded-3">
        <div class="card-body">
            <form action="" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Kelas</label>
                    <select name="kelas" class="form-select border-primary">
                        <option value="">-- Semua Kelas --</option>
                        <?php while($k = mysqli_fetch_assoc($opt_kelas)): ?>
                            <option value="<?= $k['kelas']; ?>" <?= ($filter_kelas == $k['kelas']) ? 'selected' : ''; ?>><?= $k['kelas']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small">Mata Pelajaran</label>
                    <select name="mapel" class="form-select border-primary">
                        <option value="">-- Semua Mapel --</option>
                        <?php while($m = mysqli_fetch_assoc($opt_mapel)): ?>
                            <option value="<?= $m['mata_pelajaran']; ?>" <?= ($filter_mapel == $m['mata_pelajaran']) ? 'selected' : ''; ?>><?= $m['mata_pelajaran']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">Tgl Publikasi</label>
                    <input type="date" name="tanggal" class="form-control border-primary" value="<?= $filter_tgl; ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold w-100"><i class="fas fa-search me-2"></i>Cari</button>
                    <a href="karya.php" class="btn btn-secondary shadow-sm"><i class="fas fa-sync-alt"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <?php while($row = mysqli_fetch_assoc($query_karya)): 
            $tgl_p = (!empty($row['tanggal_posting']) && $row['tanggal_posting'] != '0000-00-00') ? $row['tanggal_posting'] : $row['waktu_upload'];
        ?>
        <div class="col-lg-4 col-md-6">
            <div class="card card-karya shadow-sm border-0 h-100 overflow-hidden rounded-3">
                <img src="<?= get_drive_thumbnail($row['link_gdrive']); ?>" class="img-karya" alt="Gambar Karya">
                <div class="card-body d-flex flex-column">
                    <div class="w-100 mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge bg-primary px-2">Kelas <?= $row['kelas']; ?></span>
                            <small class="text-muted"><?= date('d/m/Y', strtotime($tgl_p)); ?></small>
                        </div>
                        <h5 class="fw-bold text-dark mb-1"><?= $row['nama_pembuat']; ?></h5>
                        <p class="small text-primary fw-bold mb-3"><?= $row['mapel_tampil']; ?></p>
                        
                        <p class="text-muted small">
                            <?= mb_strimwidth(strip_tags($row['deskripsi']), 0, 100, "..."); ?>
                        </p>
                    </div>
                    <a href="karya.php?id_karya=<?= $row['id_karya']; ?>" class="btn btn-outline-primary btn-sm w-100 mt-auto btn-baca">
                        Baca Selengkapnya <i class="fas fa-chevron-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php if($total_halaman > 1): ?>
    <nav class="mt-5">
        <ul class="pagination justify-content-center shadow-sm">
            <?php for($i = 1; $i <= $total_halaman; $i++): ?>
                <li class="page-item <?= ($halaman == $i) ? 'active' : ''; ?>">
                    <a class="page-link" href="?halaman=<?= $i; ?>&kelas=<?= urlencode($filter_kelas); ?>&mapel=<?= urlencode($filter_mapel); ?>&tanggal=<?= urlencode($filter_tgl); ?>"><?= $i; ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>