<?php
// admin/kelas.php
session_start();
require '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = '';

// AUTO-PATCH: Membuat tabel master_kelas jika belum ada
$cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'master_kelas'");
if (mysqli_num_rows($cek_tabel) == 0) {
    mysqli_query($koneksi, "CREATE TABLE master_kelas (
        id_kelas INT(11) PRIMARY KEY AUTO_INCREMENT,
        nama_kelas VARCHAR(50) NOT NULL UNIQUE
    )");
    
    // Memasukkan data awal (dummy) agar tabel tidak kosong
    mysqli_query($koneksi, "INSERT INTO master_kelas (nama_kelas) VALUES ('VII-A'), ('VII-B'), ('VIII-A')");
}

// LOGIKA TAMBAH KELAS
if (isset($_POST['tambah_kelas'])) {
    $nama_kelas = mysqli_real_escape_string($koneksi, strtoupper($_POST['nama_kelas']));
    
    $cek = mysqli_query($koneksi, "SELECT * FROM master_kelas WHERE nama_kelas='$nama_kelas'");
    if(mysqli_num_rows($cek) > 0){
        $pesan = "<div class='alert alert-danger fw-bold'><i class='fas fa-times-circle me-2'></i>Gagal! Kelas '$nama_kelas' sudah ada di database.</div>";
    } else {
        mysqli_query($koneksi, "INSERT INTO master_kelas (nama_kelas) VALUES ('$nama_kelas')");
        $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Kelas berhasil ditambahkan!</div>";
    }
}

// LOGIKA EDIT KELAS
if (isset($_POST['edit_kelas'])) {
    $id_kelas = mysqli_real_escape_string($koneksi, $_POST['id_kelas']);
    $nama_kelas = mysqli_real_escape_string($koneksi, strtoupper($_POST['nama_kelas']));
    
    // Cek apakah nama kelas baru bertabrakan dengan kelas lain
    $cek = mysqli_query($koneksi, "SELECT * FROM master_kelas WHERE nama_kelas='$nama_kelas' AND id_kelas != '$id_kelas'");
    if(mysqli_num_rows($cek) > 0){
        $pesan = "<div class='alert alert-danger fw-bold'><i class='fas fa-times-circle me-2'></i>Gagal Update! Kelas '$nama_kelas' sudah digunakan.</div>";
    } else {
        mysqli_query($koneksi, "UPDATE master_kelas SET nama_kelas='$nama_kelas' WHERE id_kelas='$id_kelas'");
        
        // (Opsional tapi canggih) Otomatis update juga nama kelas di tabel siswa jika kelas ini diubah
        // mysqli_query($koneksi, "UPDATE siswa SET kelas='$nama_kelas' WHERE kelas=(SELECT nama_kelas FROM master_kelas WHERE id_kelas='$id_kelas')"); 
        
        $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Nama Kelas berhasil diperbarui!</div>";
    }
}

// LOGIKA HAPUS KELAS
if (isset($_GET['hapus'])) {
    $id_kelas = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM master_kelas WHERE id_kelas='$id_kelas'");
    $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Kelas berhasil dihapus dari Master Data!</div>";
}

$query_kelas = mysqli_query($koneksi, "SELECT * FROM master_kelas ORDER BY nama_kelas ASC");
$modals_html = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data Kelas - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid"><a class="navbar-brand fw-bold" href="index.php">&larr; Kembali ke Dashboard</a></div>
</nav>

<div class="container mb-5" style="max-width: 800px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark"><i class="fas fa-sitemap text-primary me-2"></i>Master Data Kelas</h3>
        <button class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="fas fa-plus-circle me-1"></i> Tambah Kelas Baru
        </button>
    </div>

    <?= $pesan; ?>

    <div class="card shadow-sm border-0 border-top border-primary border-4">
        <div class="card-body p-0 table-responsive">
            <table class="table table-striped table-hover align-middle mb-0 text-center">
                <thead class="table-dark">
                    <tr>
                        <th width="10%">No</th>
                        <th width="50%">Nama Kelas</th>
                        <th width="40%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no=1; while($row = mysqli_fetch_assoc($query_kelas)): ?>
                    <tr>
                        <td class="fw-bold"><?= $no++; ?></td>
                        <td><span class="badge bg-primary fs-6 px-4 py-2"><?= htmlspecialchars($row['nama_kelas']); ?></span></td>
                        <td>
                            <button class="btn btn-warning btn-sm fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_kelas']; ?>"><i class="fas fa-edit"></i> Edit</button>
                            <a href="?hapus=<?= $row['id_kelas']; ?>" class="btn btn-danger btn-sm fw-bold" onclick="return confirm('Yakin ingin menghapus kelas ini?')"><i class="fas fa-trash"></i> Hapus</a>
                        </td>
                    </tr>

                    <?php ob_start(); ?>
                    <!-- MODAL EDIT KELAS -->
                    <div class="modal fade" id="modalEdit<?= $row['id_kelas']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form action="" method="POST" class="modal-content shadow-lg">
                                <div class="modal-header bg-warning text-dark">
                                    <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Kelas</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body bg-white text-start">
                                    <input type="hidden" name="id_kelas" value="<?= $row['id_kelas']; ?>">
                                    <label class="form-label fw-bold">Nama Kelas</label>
                                    <input type="text" name="nama_kelas" class="form-control text-uppercase" value="<?= htmlspecialchars($row['nama_kelas']); ?>" required>
                                    <small class="text-muted">Gunakan format seragam, contoh: VII-A atau VII A</small>
                                </div>
                                <div class="modal-footer bg-light">
                                    <button type="submit" name="edit_kelas" class="btn btn-warning fw-bold text-dark w-100"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php $modals_html .= ob_get_clean(); ?>

                    <?php endwhile; ?>
                    
                    <?php if(mysqli_num_rows($query_kelas) == 0): ?>
                        <tr><td colspan="3" class="text-center py-4 text-muted">Belum ada data Master Kelas. Silakan tambah baru.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals_html; ?>

<!-- MODAL TAMBAH KELAS -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form action="" method="POST" class="modal-content shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Tambah Kelas Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white">
                <label class="form-label fw-bold">Nama Kelas</label>
                <input type="text" name="nama_kelas" class="form-control text-uppercase" placeholder="Contoh: VII-C" required>
                <small class="text-muted">Huruf akan otomatis menjadi kapital.</small>
            </div>
            <div class="modal-footer bg-light">
                <button type="submit" name="tambah_kelas" class="btn btn-primary fw-bold w-100"><i class="fas fa-save me-2"></i>Simpan Kelas</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>