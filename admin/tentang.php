<?php
// admin/tentang.php
session_start();
require '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { header("Location: ../login.php"); exit; }

$pesan = '';

// AUTO-PATCH 1: Membuat tabel tentang_kami secara otomatis jika belum ada
$cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'tentang_kami'");
if(mysqli_num_rows($cek_tabel) == 0){
    mysqli_query($koneksi, "CREATE TABLE tentang_kami (id INT(11) PRIMARY KEY AUTO_INCREMENT, konten LONGTEXT NOT NULL)");
    mysqli_query($koneksi, "INSERT INTO tentang_kami (konten) VALUES ('Selamat datang di Executive Class.')");
}

// AUTO-PATCH 2: Menambahkan kolom gambar jika belum ada
$cek_kolom = mysqli_query($koneksi, "SHOW COLUMNS FROM tentang_kami LIKE 'gambar'");
if(mysqli_num_rows($cek_kolom) == 0){
    mysqli_query($koneksi, "ALTER TABLE tentang_kami ADD gambar VARCHAR(255) NULL AFTER konten");
}

// Fungsi ekstrak ID GDrive yang tahan banting
function extractGDriveID($url) {
    if(empty($url)) return '';
    if(preg_match('/[-\w]{25,}/', $url, $matches)) return $matches[0];
    return $url;
}

// LOGIKA UPDATE TENTANG KAMI
if (isset($_POST['simpan'])) {
    $konten_baru = mysqli_real_escape_string($koneksi, $_POST['konten']);
    $gambar_id = extractGDriveID($_POST['gambar_link']);
    
    // Update data (ID selalu 1)
    if(mysqli_query($koneksi, "UPDATE tentang_kami SET konten='$konten_baru', gambar='$gambar_id' WHERE id=1")) {
        $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Profil dan Gambar berhasil diperbarui!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menyimpan: " . mysqli_error($koneksi) . "</div>";
    }
}

// Mengambil data profil saat ini
$query_profil = mysqli_query($koneksi, "SELECT * FROM tentang_kami WHERE id=1");
$data_profil = mysqli_fetch_assoc($query_profil);

// Merakit kembali link GDrive untuk ditampilkan di form
$link_gdrive_sekarang = !empty($data_profil['gambar']) ? "https://drive.google.com/file/d/" . $data_profil['gambar'] . "/view" : "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Tentang Kami - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Library jQuery & Summernote (Untuk Editor Teks ala MS Word) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid"><a class="navbar-brand fw-bold" href="index.php">&larr; Kembali ke Dashboard</a></div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h3 class="mb-4 fw-bold text-dark">Kelola Profil "Tentang Kami"</h3>
            <?= $pesan; ?>
            
            <div class="card shadow-sm border-0 border-top border-primary border-4 mb-5">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title fw-bold text-primary mb-0"><i class="fas fa-edit me-2"></i>Edit Konten & Gambar Profil</h5>
                </div>
                <div class="card-body">
                    <form action="" method="POST">
                        
                        <!-- Input Link Gambar Google Drive -->
                        <div class="mb-4 p-3 bg-light rounded border">
                            <label class="form-label fw-bold text-dark"><i class="fas fa-image me-2"></i>Link Gambar / Foto Google Drive</label>
                            <input type="url" name="gambar_link" class="form-control" placeholder="Tempel link Google Drive di sini..." value="<?= $link_gdrive_sekarang; ?>">
                            <small class="text-danger fw-bold mt-1 d-block">PENTING: Pastikan akses link diubah menjadi "Siapa saja yang memiliki link" (Anyone with the link).</small>
                        </div>

                        <!-- Area Teks Editor -->
                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark"><i class="fas fa-align-left me-2"></i>Deskripsi Profil (Bisa Atur Paragraf, Bullet, Bold, dll)</label>
                            <textarea name="konten" id="editor" required><?= htmlspecialchars($data_profil['konten'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" name="simpan" class="btn btn-primary fw-bold px-5"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Inisialisasi Summernote Editor
    $(document).ready(function() {
        $('#editor').summernote({
            placeholder: 'Tuliskan profil, visi, misi, atau sejarah Executive Class di sini...',
            tabsize: 2,
            height: 400, // Tinggi editor
            toolbar: [
                // [Grup Menu, [Daftar Tombol]]
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['font', ['strikethrough']],
                ['para', ['ul', 'ol', 'paragraph']], // Bullet, Numbering, Rata Kiri/Tengah/Kanan/Justify
                ['view', ['fullscreen', 'codeview']]
            ]
        });
    });
</script>
</body>
</html>