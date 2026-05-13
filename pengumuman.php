<?php
// pengumuman.php (di luar folder / akses Publik)
require 'config/koneksi.php';

// Menangkap nilai filter dari form GET
$filter_tgl = isset($_GET['tgl']) ? $_GET['tgl'] : '';
$filter_bln = isset($_GET['bln']) ? $_GET['bln'] : '';
$filter_thn = isset($_GET['thn']) ? $_GET['thn'] : '';
$urutkan = isset($_GET['urutkan']) ? $_GET['urutkan'] : 'terbaru';

// Menyusun Query Dasar
$sql = "SELECT p.*, u.nama_lengkap FROM pengumuman p JOIN users u ON p.id_user = u.id_user WHERE 1=1 ";

// Logika Filter Tanggal, Bulan, Tahun
if (!empty($filter_tgl)) {
    $sql .= " AND DAY(p.tanggal_posting) = '$filter_tgl' ";
}
if (!empty($filter_bln)) {
    $sql .= " AND MONTH(p.tanggal_posting) = '$filter_bln' ";
}
if (!empty($filter_thn)) {
    $sql .= " AND YEAR(p.tanggal_posting) = '$filter_thn' ";
}

// Logika Pengurutan
if ($urutkan == 'terlama') {
    $sql .= " ORDER BY p.tanggal_posting ASC";
} else {
    $sql .= " ORDER BY p.tanggal_posting DESC"; // Default
}

$query_pengumuman = mysqli_query($koneksi, $sql);

// Fungsi ekstrak ID (sama dengan Admin)
function extractGDriveID($url) {
    if(empty($url)) return '';
    if(preg_match('/[-\w]{25,}/', $url, $matches)) return $matches[0];
    return $url;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengumuman - Executive Class SMP PGRI 5 Denpasar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Tambahan pengaman: Jika admin memasukkan gambar ke dalam teks, ukurannya tidak akan keluar batas */
        .card-text img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">Executive Class</a>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Beranda</a>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        <div class="text-center mb-4">
            <h2 class="fw-bold text-primary">Papan Pengumuman</h2>
            <p class="text-muted fst-italic">"Disiplin, Berbudaya, Berprestasi"</p>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-md-9">
                
                <div class="card shadow-sm border-0 mb-4 bg-white">
                    <div class="card-body p-3">
                        <form action="" method="GET" class="row g-2 align-items-end">
                            <div class="col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1">Tanggal</label>
                                <select name="tgl" class="form-select form-select-sm">
                                    <option value="">Semua</option>
                                    <?php for($i=1; $i<=31; $i++): ?>
                                        <option value="<?= $i; ?>" <?= ($filter_tgl == $i) ? 'selected' : ''; ?>><?= str_pad($i, 2, '0', STR_PAD_LEFT); ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1">Bulan</label>
                                <select name="bln" class="form-select form-select-sm">
                                    <option value="">Semua Bulan</option>
                                    <?php 
                                    $bulan_indo = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                                    foreach($bulan_indo as $index => $nama_bulan): 
                                        $num_bulan = $index + 1;
                                    ?>
                                        <option value="<?= $num_bulan; ?>" <?= ($filter_bln == $num_bulan) ? 'selected' : ''; ?>><?= $nama_bulan; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1">Tahun</label>
                                <select name="thn" class="form-select form-select-sm">
                                    <option value="">Semua</option>
                                    <?php 
                                    $tahun_sekarang = date('Y');
                                    for($t = $tahun_sekarang - 2; $t <= $tahun_sekarang + 2; $t++): 
                                    ?>
                                        <option value="<?= $t; ?>" <?= ($filter_thn == $t) ? 'selected' : ''; ?>><?= $t; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1">Urutkan</label>
                                <select name="urutkan" class="form-select form-select-sm">
                                    <option value="terbaru" <?= ($urutkan == 'terbaru') ? 'selected' : ''; ?>>Paling Baru</option>
                                    <option value="terlama" <?= ($urutkan == 'terlama') ? 'selected' : ''; ?>>Paling Lama</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold"><i class="fas fa-filter me-1"></i>Terapkan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php while($row = mysqli_fetch_assoc($query_pengumuman)): ?>
                <div class="card mb-4 shadow-sm border-0 border-start border-primary border-4">
                    <div class="card-body p-4">
                        <h4 class="card-title text-primary fw-bold mb-2"><?= htmlspecialchars($row['judul']); ?></h4>
                        
                        <p class="text-muted small mb-4">
                            <i class="fas fa-user-edit me-1"></i> Oleh: <strong><?= htmlspecialchars($row['nama_lengkap']); ?></strong> &nbsp;|&nbsp; 
                            <i class="fas fa-calendar-alt me-1"></i> <?= date('d F Y, H:i', strtotime($row['tanggal_posting'])); ?> WITA
                        </p>
                        
                        <?php 
                        if(!empty($row['gambar'])): 
                            $id_gdrive = extractGDriveID($row['gambar']);
                            $gambar_final = "https://drive.google.com/thumbnail?id=" . $id_gdrive . "&sz=w1000";
                        ?>
                            <div class="mb-4 text-center bg-light rounded p-2 border">
                                <img src="<?= $gambar_final; ?>" class="img-fluid rounded shadow-sm" alt="Lampiran Pengumuman" style="max-height: 500px; width: auto;" onerror="this.outerHTML='<div class=\'alert alert-warning small\'><i class=\'fas fa-exclamation-triangle me-2\'></i>Gambar tidak dapat dimuat. Pastikan akses Google Drive disetel ke \'Siapa saja yang memiliki link\'.</div>'">
                            </div>
                        <?php endif; ?>

                        <div class="card-text text-dark" style="line-height: 1.7; font-size: 1.05rem;">
                            <?= $row['isi_pengumuman']; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>

                <?php if(mysqli_num_rows($query_pengumuman) == 0): ?>
                    <div class="alert alert-info text-center py-5 shadow-sm">
                        <i class="fas fa-search fs-1 mb-3 text-secondary"></i>
                        <h5 class="fw-bold mb-0">Pengumuman tidak ditemukan.</h5>
                        <p class="mb-0 text-muted">Coba ubah filter tanggal pencarian Anda.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>