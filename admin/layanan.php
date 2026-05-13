<?php
// admin/layanan.php
session_start();
require '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { header("Location: ../login.php"); exit; }

$pesan = '';

// 1. AUTO-PATCH: Memastikan kolom gambar ada
$check_col = mysqli_query($koneksi, "SHOW COLUMNS FROM layanan LIKE 'gambar'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($koneksi, "ALTER TABLE layanan ADD gambar VARCHAR(255) NULL AFTER no_whatsapp");
}

// 2. AUTO-PATCH PENTING: Mengubah tipe data 'kategori' dari ENUM menjadi VARCHAR agar bisa diketik manual
mysqli_query($koneksi, "ALTER TABLE layanan MODIFY kategori VARCHAR(150) NOT NULL");

// Fungsi kompresi link GDrive ke thumbnail
function getGDriveLink($url) {
    if(empty($url)) return '';
    if(preg_match('/\/d\/(.*?)\//', $url, $matches) || preg_match('/id=([^&]+)/', $url, $matches)) {
        return "https://drive.google.com/thumbnail?id=" . $matches[1] . "&sz=w300"; 
    }
    return $url;
}

// LOGIKA SIMPAN BARU
if (isset($_POST['simpan'])) {
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $nama_petugas = mysqli_real_escape_string($koneksi, $_POST['nama_petugas']);
    
    $no_whatsapp = preg_replace('/[^0-9]/', '', $_POST['no_whatsapp']);
    if(substr($no_whatsapp, 0, 1) == '0') { $no_whatsapp = '62' . substr($no_whatsapp, 1); }
    
    $gambar = getGDriveLink($_POST['gambar_link']);

    $query = "INSERT INTO layanan (kategori, nama_petugas, no_whatsapp, gambar) VALUES ('$kategori', '$nama_petugas', '$no_whatsapp', '$gambar')";
    
    if(mysqli_query($koneksi, $query)) {
        $pesan = "<div class='alert alert-success fw-bold'>Kontak layanan berhasil disimpan!</div>";
    } else {
        $pesan = "<div class='alert alert-danger fw-bold'>Gagal menyimpan data: " . mysqli_error($koneksi) . "</div>";
    }
}

// LOGIKA UPDATE (EDIT)
if (isset($_POST['update'])) {
    $id_layanan = mysqli_real_escape_string($koneksi, $_POST['id_layanan']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $nama_petugas = mysqli_real_escape_string($koneksi, $_POST['nama_petugas']);
    
    $no_whatsapp = preg_replace('/[^0-9]/', '', $_POST['no_whatsapp']);
    if(substr($no_whatsapp, 0, 1) == '0') { $no_whatsapp = '62' . substr($no_whatsapp, 1); }
    
    $gambar_link = $_POST['gambar_link'];
    $gambar_query = ""; // Default tidak update gambar
    
    // Jika kolom gambar diisi saat edit, update gambarnya
    if (!empty($gambar_link)) {
        $gambar = getGDriveLink($gambar_link);
        $gambar_query = ", gambar='$gambar'";
    }

    $query = "UPDATE layanan SET kategori='$kategori', nama_petugas='$nama_petugas', no_whatsapp='$no_whatsapp' $gambar_query WHERE id_layanan='$id_layanan'";
    
    if(mysqli_query($koneksi, $query)) {
        $pesan = "<div class='alert alert-info fw-bold'>Data kontak layanan berhasil diperbarui!</div>";
    } else {
        $pesan = "<div class='alert alert-danger fw-bold'>Gagal memperbarui data: " . mysqli_error($koneksi) . "</div>";
    }
}

// LOGIKA HAPUS
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM layanan WHERE id_layanan='$id'");
    header("Location: layanan.php"); exit;
}

$query_tampil = mysqli_query($koneksi, "SELECT * FROM layanan ORDER BY kategori ASC, nama_petugas ASC");
$modals_html = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Layanan - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid"><a class="navbar-brand fw-bold" href="index.php">&larr; Kembali ke Dashboard</a></div>
</nav>

<div class="container-fluid px-4 mb-5">
    <h3 class="mb-4 fw-bold">Kelola Layanan Informasi</h3>
    <?= $pesan; ?>
    
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-success border-top border-4">
                <div class="card-header bg-white fw-bold text-success py-3"><i class="fas fa-plus-circle me-2"></i>Tambah Kontak Layanan</div>
                <div class="card-body">
                    <form action="" method="POST">
                        <label class="form-label small fw-bold">Kategori Layanan</label>
                        <input type="text" name="kategori" class="form-control mb-3 border-success" placeholder="Ketik manual (Misal: Layanan BK)" required>
                        
                        <label class="form-label small fw-bold">Nama Petugas / Guru</label>
                        <input type="text" name="nama_petugas" class="form-control mb-3 border-success" placeholder="Nama Lengkap" required>
                        
                        <label class="form-label small fw-bold">Nomor WhatsApp</label>
                        <input type="number" name="no_whatsapp" class="form-control mb-3 border-success" placeholder="Awalan 08 / 62" required>
                        
                        <label class="form-label small fw-bold">Link Foto Google Drive</label>
                        <input type="url" name="gambar_link" class="form-control mb-4 border-success" placeholder="(Opsional) Tempel link di sini">
                        
                        <button type="submit" name="simpan" class="btn btn-success fw-bold w-100"><i class="fas fa-save me-2"></i>Simpan Kontak</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0 border-top border-dark border-4">
                <div class="card-header bg-white fw-bold py-3"><i class="fas fa-address-book me-2"></i>Daftar Kontak Layanan</div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th class="text-center" width="10%">Foto</th>
                                <th width="20%">Kategori</th>
                                <th width="30%">Nama Petugas</th>
                                <th width="25%">WhatsApp</th>
                                <th class="text-center" width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($query_tampil)): ?>
                            <tr>
                                <td class="text-center">
                                    <?php if(!empty($row['gambar'])): ?>
                                        <img src="<?= htmlspecialchars($row['gambar']); ?>" width="45" height="45" class="rounded-circle shadow-sm" style="object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-secondary rounded-circle d-inline-block shadow-sm" style="width:45px; height:45px;"></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-primary fs-6"><?= htmlspecialchars($row['kategori']); ?></span></td>
                                <td><strong><?= htmlspecialchars($row['nama_petugas']); ?></strong></td>
                                <td>
                                    <a href="https://wa.me/<?= htmlspecialchars($row['no_whatsapp']); ?>" target="_blank" class="text-decoration-none text-success fw-bold">
                                        <i class="fab fa-whatsapp me-1"></i>+<?= htmlspecialchars($row['no_whatsapp']); ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-warning btn-sm text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_layanan']; ?>"><i class="fas fa-edit"></i></button>
                                    <a href="layanan.php?hapus=<?= $row['id_layanan']; ?>" class="btn btn-danger btn-sm fw-bold" onclick="return confirm('Yakin ingin menghapus kontak ini?');"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>

                            <?php ob_start(); ?>
                            <div class="modal fade" id="editModal<?= $row['id_layanan']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form action="" method="POST" class="modal-content">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title fw-bold text-dark"><i class="fas fa-edit me-2"></i>Edit Kontak Layanan</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="id_layanan" value="<?= $row['id_layanan']; ?>">
                                            
                                            <label class="form-label small fw-bold">Kategori Layanan</label>
                                            <input type="text" name="kategori" class="form-control mb-3 border-warning" value="<?= htmlspecialchars($row['kategori']); ?>" required>
                                            
                                            <label class="form-label small fw-bold">Nama Petugas / Guru</label>
                                            <input type="text" name="nama_petugas" class="form-control mb-3 border-warning" value="<?= htmlspecialchars($row['nama_petugas']); ?>" required>
                                            
                                            <label class="form-label small fw-bold">Nomor WhatsApp</label>
                                            <input type="number" name="no_whatsapp" class="form-control mb-3 border-warning" value="<?= htmlspecialchars($row['no_whatsapp']); ?>" required>
                                            
                                            <label class="form-label small fw-bold">Update Link Foto (Biarkan kosong jika tidak ingin ganti foto)</label>
                                            <input type="url" name="gambar_link" class="form-control mb-2 border-warning" placeholder="Tempel link Google Drive baru di sini">
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="update" class="btn btn-warning fw-bold text-dark"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php $modals_html .= ob_get_clean(); ?>

                            <?php endwhile; ?>
                            <?php if(mysqli_num_rows($query_tampil) == 0) echo "<tr><td colspan='5' class='text-center py-5 text-muted'>Belum ada data kontak.</td></tr>"; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $modals_html; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>