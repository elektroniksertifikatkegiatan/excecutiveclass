<?php
// guru/karya.php
session_start();
require '../config/koneksi.php';

// Proteksi akses
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit;
}

$pesan = '';
$id_user = $_SESSION['id_user'];
$nama_guru = $_SESSION['nama_lengkap'];

// Fungsi mengubah link gdrive
function get_drive_thumbnail($url) {
    if (preg_match('/(?:\/d\/|id=)([\w-]+)/', $url, $match)) {
        $id = $match[1];
        return "https://lh3.googleusercontent.com/d/$id";
    }
    return "https://via.placeholder.com/150?text=Format+Link+Salah";
}

// Menarik Kelas dan Mata Pelajaran dari Master Data Guru
$q_guru = mysqli_query($koneksi, "SELECT kelas_diajar, mata_pelajaran FROM users WHERE id_user='$id_user'");
$data_guru = mysqli_fetch_assoc($q_guru);
$kelas_array = (!empty($data_guru['kelas_diajar']) && $data_guru['kelas_diajar'] != '-') ? explode(', ', $data_guru['kelas_diajar']) : [];
$mapel_otomatis = trim($data_guru['mata_pelajaran'] ?? '-'); // Mapel ditarik otomatis

// Auto-Patch Tabel Dasar
mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS karya_siswa (
    id_karya INT(11) PRIMARY KEY AUTO_INCREMENT,
    id_user INT(11) NOT NULL,
    nama_pembuat VARCHAR(150) NOT NULL,
    kelas VARCHAR(50) NOT NULL,
    deskripsi TEXT NOT NULL,
    link_gdrive VARCHAR(255) NOT NULL,
    waktu_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// AUTO-PATCH: Tambahan Kolom Tanggal Posting & Mata Pelajaran
$cek_kolom_tgl = mysqli_query($koneksi, "SHOW COLUMNS FROM karya_siswa LIKE 'tanggal_posting'");
if(mysqli_num_rows($cek_kolom_tgl) == 0){
    mysqli_query($koneksi, "ALTER TABLE karya_siswa ADD tanggal_posting DATE NULL AFTER kelas");
}

$cek_kolom_mapel = mysqli_query($koneksi, "SHOW COLUMNS FROM karya_siswa LIKE 'mata_pelajaran'");
if(mysqli_num_rows($cek_kolom_mapel) == 0){
    mysqli_query($koneksi, "ALTER TABLE karya_siswa ADD mata_pelajaran VARCHAR(150) NULL AFTER kelas");
}

// Simpan Karya
if (isset($_POST['simpan_karya'])) {
    $nama_pembuat = mysqli_real_escape_string($koneksi, $_POST['nama_pembuat']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $mata_pelajaran = mysqli_real_escape_string($koneksi, $_POST['mata_pelajaran']); // Ditangkap dari form
    $tanggal_posting = mysqli_real_escape_string($koneksi, $_POST['tanggal_posting']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']); 
    $link_gdrive = mysqli_real_escape_string($koneksi, $_POST['link_gdrive']);

    $q = "INSERT INTO karya_siswa (id_user, nama_pembuat, kelas, mata_pelajaran, tanggal_posting, deskripsi, link_gdrive) VALUES ('$id_user', '$nama_pembuat', '$kelas', '$mata_pelajaran', '$tanggal_posting', '$deskripsi', '$link_gdrive')";
    if (mysqli_query($koneksi, $q)) {
        $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Karya berhasil dipublikasikan!</div>";
    }
}

// Update Karya
if (isset($_POST['update_karya'])) {
    $id_karya = mysqli_real_escape_string($koneksi, $_POST['id_karya']);
    $nama_pembuat = mysqli_real_escape_string($koneksi, $_POST['nama_pembuat']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $mata_pelajaran = mysqli_real_escape_string($koneksi, $_POST['mata_pelajaran']); // Ditangkap dari form
    $tanggal_posting = mysqli_real_escape_string($koneksi, $_POST['tanggal_posting']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $link_gdrive = mysqli_real_escape_string($koneksi, $_POST['link_gdrive']);

    $q = "UPDATE karya_siswa SET nama_pembuat='$nama_pembuat', kelas='$kelas', mata_pelajaran='$mata_pelajaran', tanggal_posting='$tanggal_posting', deskripsi='$deskripsi', link_gdrive='$link_gdrive' WHERE id_karya='$id_karya' AND id_user='$id_user'";
    if (mysqli_query($koneksi, $q)) {
        $pesan = "<div class='alert alert-info fw-bold'><i class='fas fa-edit me-2'></i>Data karya berhasil diperbarui!</div>";
    }
}

// Hapus Karya
if (isset($_GET['hapus'])) {
    $id_karya = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM karya_siswa WHERE id_karya='$id_karya' AND id_user='$id_user'");
    $pesan = "<div class='alert alert-warning fw-bold'><i class='fas fa-trash me-2'></i>Karya berhasil dihapus!</div>";
}

$query_karya = mysqli_query($koneksi, "SELECT * FROM karya_siswa WHERE id_user='$id_user' ORDER BY COALESCE(tanggal_posting, DATE(waktu_upload)) DESC, waktu_upload DESC");
$modals_edit_html = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Portofolio - Dashboard Guru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    
    <style>
        .table-karya th { background-color: #0d6efd !important; color: white !important; text-align: center; font-size: 0.9rem; border: 1px solid #dee2e6;}
        .table-karya td { vertical-align: middle; font-size: 0.85rem; border: 1px solid #dee2e6;}
        .img-preview { width: 100px; height: 70px; object-fit: cover; border-radius: 8px; border: 2px solid #dee2e6; transition: 0.3s; }
        .img-preview:hover { transform: scale(1.1); border-color: #0d6efd; cursor: zoom-in;}
        .btn-aksi { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
        
        .modal-content { background-color: #ffffff !important; opacity: 1 !important; z-index: 1055; }
        .modal-body { background-color: #ffffff !important; }
        .note-editor.note-frame { background-color: #ffffff !important; border: 1px solid #a9a9a9; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="index.php">← Dashboard Guru</a>
        <span class="navbar-text text-light"><i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($nama_guru); ?></span>
    </div>
</nav>

<div class="container-fluid px-4 mb-5">
    <h3 class="text-primary fw-bold mb-4">Kelola Portofolio & Hasil Karya Siswa</h3>
    
    <?= $pesan; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 border-top border-primary border-4">
                <div class="card-header bg-white py-3"><h6 class="fw-bold text-primary mb-0"><i class="fas fa-upload me-2"></i>Unggah Karya Baru</h6></div>
                <div class="card-body">
                    <?php if(empty($kelas_array)): ?>
                        <div class="alert alert-danger small fw-bold">Admin belum menugaskan Kelas untuk Anda.</div>
                    <?php else: ?>
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Nama Siswa / Kelompok</label>
                            <input type="text" name="nama_pembuat" class="form-control border-primary" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold small">Kelas</label>
                                <select name="kelas" class="form-select border-primary" required>
                                    <option value="">-- Pilih --</option>
                                    <?php foreach($kelas_array as $kls): ?>
                                        <option value="<?= $kls; ?>"><?= $kls; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small">Mata Pelajaran</label>
                                <input type="text" name="mata_pelajaran" class="form-control border-primary bg-light" value="<?= htmlspecialchars($mapel_otomatis); ?>" readonly>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tanggal Pemostingan / Karya</label>
                            <input type="date" name="tanggal_posting" class="form-control border-primary" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Deskripsi Karya</label>
                            <textarea name="deskripsi" class="form-control summernote" required></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold small">Link Google Drive</label>
                            <input type="url" name="link_gdrive" class="form-control border-primary mb-1" placeholder="https://drive.google.com/..." required>
                        </div>
                        <button type="submit" name="simpan_karya" class="btn btn-primary fw-bold w-100 shadow-sm"><i class="fas fa-paper-plane me-2"></i>Publikasikan Karya</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white py-3"><h6 class="fw-bold mb-0"><i class="fas fa-images me-2"></i>Galeri Hasil Karya</h6></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover table-karya mb-0">
                        <thead>
                            <tr>
                                <th width="10%">Foto</th>
                                <th width="12%">Tgl Posting</th>
                                <th width="15%">Nama Pembuat</th>
                                <th width="15%">Kelas & Mapel</th>
                                <th width="33%">Deskripsi</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white">
                            <?php while($row = mysqli_fetch_assoc($query_karya)): ?>
                            <tr>
                                <td class="text-center">
                                    <a href="<?= htmlspecialchars($row['link_gdrive']); ?>" target="_blank">
                                        <img src="<?= get_drive_thumbnail($row['link_gdrive']); ?>" class="img-preview shadow-sm" alt="Karya">
                                    </a>
                                </td>
                                <td class="text-center fw-bold text-dark">
                                    <?= (!empty($row['tanggal_posting']) && $row['tanggal_posting'] != '0000-00-00') ? date('d/m/Y', strtotime($row['tanggal_posting'])) : date('d/m/Y', strtotime($row['waktu_upload'])); ?>
                                </td>
                                <td><strong><?= htmlspecialchars($row['nama_pembuat']); ?></strong></td>
                                <td class="text-center">
                                    <span class="badge bg-primary fs-6 mb-1 d-block"><?= htmlspecialchars($row['kelas']); ?></span>
                                    <small class="text-muted fw-bold"><?= htmlspecialchars($row['mata_pelajaran'] ?? '-'); ?></small>
                                </td>
                                <td>
                                    <div class="bg-light p-2 rounded border" style="max-height: 100px; overflow-y: auto;">
                                        <?= $row['deskripsi']; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-warning btn-aksi text-dark mb-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_karya']; ?>"><i class="fas fa-edit"></i></button>
                                    <a href="?hapus=<?= $row['id_karya']; ?>" class="btn btn-danger btn-aksi mb-1" onclick="return confirm('Yakin ingin menghapus karya ini?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>

                            <?php ob_start(); ?>
                            <div class="modal fade" id="editModal<?= $row['id_karya']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <form action="" method="POST" class="modal-content bg-white shadow-lg border-0" style="background-color: #ffffff !important;">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title fw-bold text-dark"><i class="fas fa-edit me-2"></i>Edit Karya Siswa</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body bg-white text-start" style="background-color: #ffffff !important;">
                                            <input type="hidden" name="id_karya" value="<?= $row['id_karya']; ?>">
                                            
                                            <div class="row g-3">
                                                <div class="col-md-3">
                                                    <label class="form-label fw-bold small">Nama Pembuat</label>
                                                    <input type="text" name="nama_pembuat" class="form-control border-warning" value="<?= htmlspecialchars($row['nama_pembuat']); ?>" required>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label fw-bold small">Kelas</label>
                                                    <select name="kelas" class="form-select border-warning" required>
                                                        <?php foreach($kelas_array as $kls): ?>
                                                            <option value="<?= $kls; ?>" <?= ($row['kelas'] == $kls) ? 'selected' : ''; ?>><?= $kls; ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label fw-bold small">Mata Pelajaran</label>
                                                    <input type="text" name="mata_pelajaran" class="form-control border-warning bg-light" value="<?= htmlspecialchars($row['mata_pelajaran'] ? $row['mata_pelajaran'] : $mapel_otomatis); ?>" readonly>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label fw-bold small">Tanggal Posting</label>
                                                    <?php $tgl_edit = (!empty($row['tanggal_posting']) && $row['tanggal_posting'] != '0000-00-00') ? $row['tanggal_posting'] : date('Y-m-d', strtotime($row['waktu_upload'])); ?>
                                                    <input type="date" name="tanggal_posting" class="form-control border-warning" value="<?= $tgl_edit; ?>" required>
                                                </div>
                                                
                                                <div class="col-12">
                                                    <label class="form-label fw-bold small">Deskripsi Karya</label>
                                                    <textarea name="deskripsi" class="form-control summernote" required><?= $row['deskripsi']; ?></textarea>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-bold small">Link Google Drive</label>
                                                    <input type="url" name="link_gdrive" class="form-control border-warning" value="<?= htmlspecialchars($row['link_gdrive']); ?>" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="update_karya" class="btn btn-warning fw-bold text-dark px-5 shadow-sm"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php $modals_edit_html .= ob_get_clean(); ?>

                            <?php endwhile; ?>
                            <?php if(mysqli_num_rows($query_karya) == 0): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada karya yang diunggah.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $modals_edit_html; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

<script>
$(document).ready(function() {
    $('.summernote').summernote({
        placeholder: 'Tulis deskripsi karya di sini...',
        tabsize: 2,
        height: 150,
        dialogsInBody: true, 
        toolbar: [
          ['style', ['bold', 'italic', 'underline', 'clear']],
          ['para', ['ul', 'ol', 'paragraph']],
          ['view', ['undo', 'redo']]
        ]
    });
});
</script>
</body>
</html>