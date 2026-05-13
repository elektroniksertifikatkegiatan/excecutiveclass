<?php
// admin/pengumuman.php
session_start();
require '../config/koneksi.php';

// Proteksi akses admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { 
    header("Location: ../login.php"); 
    exit; 
}

$pesan = '';
$id_user = $_SESSION['id_user']; // Mengambil ID admin yang sedang login

// 1. AUTO-PATCH: Memastikan tabel pengumuman ada di database
mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS pengumuman (
    id_pengumuman INT(11) PRIMARY KEY AUTO_INCREMENT,
    id_user INT(11) NOT NULL,
    judul VARCHAR(255) NOT NULL,
    isi_pengumuman TEXT NOT NULL,
    gambar VARCHAR(255) NULL,
    tanggal_posting DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Fungsi ekstrak ID GDrive untuk Preview di Tabel Admin
function extractGDriveID($url) {
    if(empty($url)) return '';
    if(preg_match('/[-\w]{25,}/', $url, $matches)) return $matches[0];
    return $url;
}

// 2. LOGIKA SIMPAN PENGUMUMAN BARU
if (isset($_POST['simpan'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    // Teks dari Summernote sudah berupa format HTML yang rapi
    $isi_pengumuman = mysqli_real_escape_string($koneksi, $_POST['isi_pengumuman']);
    $gambar = mysqli_real_escape_string($koneksi, $_POST['gambar']);
    
    $query = "INSERT INTO pengumuman (id_user, judul, isi_pengumuman, gambar, tanggal_posting) 
              VALUES ('$id_user', '$judul', '$isi_pengumuman', '$gambar', NOW())";
              
    if(mysqli_query($koneksi, $query)) {
        $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Pengumuman berhasil dipublikasikan!</div>";
    } else {
        $pesan = "<div class='alert alert-danger fw-bold'>Gagal menyimpan: " . mysqli_error($koneksi) . "</div>";
    }
}

// 3. LOGIKA UPDATE / EDIT PENGUMUMAN
if (isset($_POST['update'])) {
    $id_pengumuman = mysqli_real_escape_string($koneksi, $_POST['id_pengumuman']);
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $isi_pengumuman = mysqli_real_escape_string($koneksi, $_POST['isi_pengumuman']);
    $gambar = mysqli_real_escape_string($koneksi, $_POST['gambar']);
    
    $query = "UPDATE pengumuman SET judul='$judul', isi_pengumuman='$isi_pengumuman', gambar='$gambar' WHERE id_pengumuman='$id_pengumuman'";
              
    if(mysqli_query($koneksi, $query)) {
        $pesan = "<div class='alert alert-info fw-bold'><i class='fas fa-edit me-2'></i>Pengumuman berhasil diperbarui!</div>";
    } else {
        $pesan = "<div class='alert alert-danger fw-bold'>Gagal memperbarui: " . mysqli_error($koneksi) . "</div>";
    }
}

// 4. LOGIKA HAPUS PENGUMUMAN
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM pengumuman WHERE id_pengumuman='$id'");
    header("Location: pengumuman.php"); 
    exit;
}

// Menampilkan data untuk tabel (Diurutkan dari yang terbaru)
$query_tampil = mysqli_query($koneksi, "SELECT * FROM pengumuman ORDER BY tanggal_posting DESC");
$modals_html = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengumuman - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
        /* Memperbaiki tampilan modal agar menu Summernote tidak tertutup */
        .modal-content { background-color: #ffffff !important; z-index: 1055; }
        .note-editor.note-frame { background-color: #ffffff !important; border: 1px solid #a9a9a9; border-radius: 6px;}
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid"><a class="navbar-brand fw-bold" href="index.php">&larr; Kembali ke Dashboard</a></div>
</nav>

<div class="container-fluid px-4 mb-5">
    <h3 class="mb-4 fw-bold text-dark"><i class="fas fa-bullhorn me-2"></i>Kelola Papan Pengumuman</h3>
    <?= $pesan; ?>
    
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-top border-primary border-4 rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold text-primary mb-0"><i class="fas fa-plus-circle me-2"></i>Buat Pengumuman Baru</h6>
                </div>
                <div class="card-body p-4">
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Judul Pengumuman</label>
                            <input type="text" name="judul" class="form-control border-primary" placeholder="Masukkan judul..." required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Isi Pengumuman</label>
                            <textarea name="isi_pengumuman" class="form-control summernote" required></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold">Link Gambar GDrive (Opsional)</label>
                            <input type="url" name="gambar" class="form-control border-primary" placeholder="Tempel link foto Google Drive di sini...">
                        </div>
                        <button type="submit" name="simpan" class="btn btn-primary w-100 fw-bold"><i class="fas fa-paper-plane me-2"></i>Publikasikan</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0 border-top border-dark border-4 rounded-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold text-dark mb-0"><i class="fas fa-list me-2"></i>Daftar Riwayat Pengumuman</h6>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th width="15%" class="text-center">Lampiran</th>
                                <th width="35%">Judul Pengumuman</th>
                                <th width="20%">Tanggal Posting</th>
                                <th width="15%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($query_tampil)): ?>
                            <tr>
                                <td class="text-center">
                                    <?php if(!empty($row['gambar'])): ?>
                                        <img src="https://drive.google.com/thumbnail?id=<?= extractGDriveID($row['gambar']); ?>&sz=w100" class="rounded shadow-sm" style="width: 60px; height: 45px; object-fit: cover;">
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Tanpa Gambar</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="text-primary"><?= htmlspecialchars($row['judul']); ?></strong><br>
                                    <small class="text-muted d-inline-block text-truncate" style="max-width: 200px;">
                                        <?= htmlspecialchars(strip_tags($row['isi_pengumuman'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="fw-bold"><?= date('d M Y', strtotime($row['tanggal_posting'])); ?></span><br>
                                    <small class="text-muted"><?= date('H:i', strtotime($row['tanggal_posting'])); ?> WITA</small>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-warning btn-sm text-dark fw-bold mb-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_pengumuman']; ?>"><i class="fas fa-edit"></i></button>
                                    <a href="pengumuman.php?hapus=<?= $row['id_pengumuman']; ?>" class="btn btn-danger btn-sm fw-bold mb-1" onclick="return confirm('Apakah Anda yakin ingin menghapus pengumuman ini?');"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>

                            <?php ob_start(); ?>
                            <div class="modal fade" id="editModal<?= $row['id_pengumuman']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <form action="" method="POST" class="modal-content border-0 shadow-lg">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title fw-bold text-dark"><i class="fas fa-edit me-2"></i>Edit Pengumuman</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <input type="hidden" name="id_pengumuman" value="<?= $row['id_pengumuman']; ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Judul Pengumuman</label>
                                                <input type="text" name="judul" class="form-control border-warning" value="<?= htmlspecialchars($row['judul']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Isi Pengumuman</label>
                                                <textarea name="isi_pengumuman" class="form-control summernote" required><?= htmlspecialchars($row['isi_pengumuman']); ?></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Link Gambar GDrive Baru</label>
                                                <input type="url" name="gambar" class="form-control border-warning" value="<?= htmlspecialchars($row['gambar']); ?>" placeholder="Biarkan kosong jika tidak ada gambar">
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light border-0">
                                            <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="update" class="btn btn-warning fw-bold text-dark px-4"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php $modals_html .= ob_get_clean(); ?>

                            <?php endwhile; ?>

                            <?php if(mysqli_num_rows($query_tampil) == 0): ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted">Belum ada pengumuman yang dipublikasikan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $modals_html; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

<script>
$(document).ready(function() {
    $('.summernote').summernote({
        placeholder: 'Ketik isi pengumuman dengan rapi di sini...',
        tabsize: 2,
        height: 250,
        dialogsInBody: true, // Mencegah popup menu perataan tertutup modal
        toolbar: [
          // Fitur yang Anda minta: Bold, Italic, Underline, List, Align (Perataan)
          ['style', ['bold', 'italic', 'underline', 'clear']],
          ['para', ['ul', 'ol', 'paragraph']], 
        ]
    });
});
</script>
</body>
</html>