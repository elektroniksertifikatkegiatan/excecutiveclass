<?php
// admin/pengaturan.php
session_start();
require '../config/koneksi.php';

// Proteksi: Hanya Admin yang boleh masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { 
    header("Location: ../login.php"); exit; 
}

$pesan = '';
$id_admin = $_SESSION['id_user'] ?? '';

// 1. AUTO-PATCH: Memastikan semua kolom teks tersedia di database
mysqli_query($koneksi, "ALTER TABLE pengaturan_web 
    ADD COLUMN IF NOT EXISTS judul_utama VARCHAR(200) NULL,
    ADD COLUMN IF NOT EXISTS sub_judul VARCHAR(200) NULL,
    ADD COLUMN IF NOT EXISTS slogan VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS judul_welcome VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS deskripsi_welcome TEXT NULL,
    ADD COLUMN IF NOT EXISTS judul_tambahan VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS deskripsi_tambahan TEXT NULL,
    ADD COLUMN IF NOT EXISTS logo VARCHAR(255) NULL AFTER sampul_gdrive");

// 2. LOGIKA UPDATE KONTEN TEKS & SAMPUL
if (isset($_POST['update_konten'])) {
    $judul_utama = mysqli_real_escape_string($koneksi, $_POST['judul_utama']);
    $sub_judul = mysqli_real_escape_string($koneksi, $_POST['sub_judul']);
    $slogan = mysqli_real_escape_string($koneksi, $_POST['slogan']);
    $judul_welcome = mysqli_real_escape_string($koneksi, $_POST['judul_welcome']);
    $deskripsi_welcome = mysqli_real_escape_string($koneksi, $_POST['deskripsi_welcome']);
    $judul_tambahan = mysqli_real_escape_string($koneksi, $_POST['judul_tambahan']);
    $deskripsi_tambahan = mysqli_real_escape_string($koneksi, $_POST['deskripsi_tambahan']);
    $sampul_gdrive = mysqli_real_escape_string($koneksi, $_POST['sampul_gdrive']);

    $q = "UPDATE pengaturan_web SET 
            judul_utama='$judul_utama', 
            sub_judul='$sub_judul', 
            slogan='$slogan', 
            judul_welcome='$judul_welcome', 
            deskripsi_welcome='$deskripsi_welcome', 
            judul_tambahan='$judul_tambahan', 
            deskripsi_tambahan='$deskripsi_tambahan', 
            sampul_gdrive='$sampul_gdrive' 
          WHERE id_pengaturan = 1";
    
    if(mysqli_query($koneksi, $q)) {
        $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Semua teks dan sampul berhasil diperbarui!</div>";
    }
}

// 3. LOGIKA UPDATE LOGO (HOSTING + AUTO-COMPRESS)
if (isset($_POST['update_logo'])) {
    $nama_file = $_FILES['logo_file']['name'];
    $tmp_name = $_FILES['logo_file']['tmp_name'];
    $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

    if (in_array($ekstensi, ['jpg', 'jpeg', 'png'])) {
        $folder = "../assets/img/";
        if (!is_dir($folder)) mkdir($folder, 0777, true);
        
        $nama_baru = "logo_sekolah." . $ekstensi;
        $tujuan = $folder . $nama_baru;

        // Proses Kompresi agar web ringan
        if ($ekstensi == 'jpg' || $ekstensi == 'jpeg') {
            $image = imagecreatefromjpeg($tmp_name);
            imagejpeg($image, $tujuan, 70); // Kualitas 70%
        } else {
            $image = imagecreatefrompng($tmp_name);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagepng($image, $tujuan, 7); // Kompresi level 7
        }
        
        mysqli_query($koneksi, "UPDATE pengaturan_web SET logo = '$nama_baru' WHERE id_pengaturan = 1");
        $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Logo berhasil diunggah & dikompres!</div>";
    }
}

// 4. LOGIKA UPDATE AKUN ADMIN
if (isset($_POST['update_akun'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];
    
    if (!empty($password)) {
        $pass_hash = md5($password);
        $q_akun = "UPDATE users SET username='$username', password='$pass_hash' WHERE id_user='$id_admin'";
    } else {
        $q_akun = "UPDATE users SET username='$username' WHERE id_user='$id_admin'";
    }
    
    if (mysqli_query($koneksi, $q_akun)) {
        $pesan = "<div class='alert alert-info fw-bold'><i class='fas fa-user-shield me-2'></i>Kredensial login berhasil diperbarui!</div>";
    }
}

// Ambil data terbaru untuk ditampilkan di form
$data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan_web WHERE id_pengaturan = 1"));
$admin = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT username FROM users WHERE id_user='$id_admin'"));

// Fungsi Preview GDrive Thumbnail
function get_preview_link($url) {
    if(empty($url)) return 'https://via.placeholder.com/800x400?text=Belum+Ada+Gambar'; 
    if(preg_match('/(?:\/d\/|id=)([\w-]+)/', $url, $matches)) {
        return "https://drive.google.com/thumbnail?id=" . $matches[1] . "&sz=w1000";
    }
    return $url;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengaturan Lengkap - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .preview-box { width: 100%; height: 200px; object-fit: contain; background: #f8f9fa; border-radius: 10px; border: 1px dashed #ccc; }
    </style>
</head>
<body class="bg-light pb-5">

<nav class="navbar navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid"><a class="navbar-brand fw-bold" href="index.php">← Dashboard Admin</a></div>
</nav>

<div class="container-fluid px-4">
    <h3 class="fw-bold mb-4 text-dark"><i class="fas fa-tools me-2"></i>Pengaturan Visual & Konten Website</h3>
    
    <?= $pesan; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 border-top border-primary border-4 rounded-4">
                <div class="card-header bg-white py-3"><h6 class="fw-bold text-primary mb-0"><i class="fas fa-edit me-2"></i>Edit Tulisan Halaman Utama</h6></div>
                <div class="card-body p-4">
                    <form action="" method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Judul Utama (Banner)</label>
                                <input type="text" name="judul_utama" class="form-control" value="<?= htmlspecialchars($data['judul_utama'] ?? 'Executive Class'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Sub Judul (Sekolah)</label>
                                <input type="text" name="sub_judul" class="form-control" value="<?= htmlspecialchars($data['sub_judul'] ?? 'SMP PGRI 5 Denpasar'); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small">Slogan</label>
                                <input type="text" name="slogan" class="form-control" value="<?= htmlspecialchars($data['slogan'] ?? '"Disiplin, Berbudaya, Berprestasi"'); ?>">
                            </div>
                            
                            <div class="col-12"><hr></div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Judul Selamat Datang</label>
                                <input type="text" name="judul_welcome" class="form-control" value="<?= htmlspecialchars($data['judul_welcome'] ?? 'Selamat Datang!'); ?>">
                                <label class="form-label fw-bold small mt-3">Deskripsi Selamat Datang</label>
                                <textarea name="deskripsi_welcome" class="form-control" rows="4"><?= htmlspecialchars($data['deskripsi_welcome'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Judul Tambahan (Bawah)</label>
                                <input type="text" name="judul_tambahan" class="form-control" value="<?= htmlspecialchars($data['judul_tambahan'] ?? 'Unggul dalam Prestasi'); ?>">
                                <label class="form-label fw-bold small mt-3">Deskripsi Tambahan</label>
                                <textarea name="deskripsi_tambahan" class="form-control" rows="4"><?= htmlspecialchars($data['deskripsi_tambahan'] ?? ''); ?></textarea>
                            </div>

                            <div class="col-12 mt-4">
                                <label class="form-label fw-bold small text-primary">Gambar Sampul GDrive (Preview):</label>
                                <img src="<?= get_preview_link($data['sampul_gdrive']); ?>" class="preview-box mb-2">
                                <input type="url" name="sampul_gdrive" class="form-control border-primary" value="<?= htmlspecialchars($data['sampul_gdrive'] ?? ''); ?>" placeholder="Tempel link Google Drive di sini...">
                            </div>
                        </div>
                        <button type="submit" name="update_konten" class="btn btn-primary w-100 fw-bold mt-4 shadow-sm">Simpan Perubahan Teks & Sampul</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 border-top border-success border-4 rounded-4 mb-4">
                <div class="card-header bg-white py-3"><h6 class="fw-bold text-success mb-0"><i class="fas fa-image me-2"></i>Logo Sekolah</h6></div>
                <div class="card-body text-center">
                    <img src="../assets/img/<?= $data['logo'] ?: 'default_logo.png'; ?>?t=<?= time(); ?>" class="mb-3" style="max-height: 80px; filter: drop-shadow(0 5px 10px rgba(0,0,0,0.1));">
                    <form action="" method="POST" enctype="multipart/form-data">
                        <input type="file" name="logo_file" class="form-control mb-3" required>
                        <button type="submit" name="update_logo" class="btn btn-success w-100 fw-bold">Ganti & Kompres Logo</button>
                    </form>
                    <small class="text-muted mt-2 d-block">Simpan di Hosting (Ringan & Cepat)</small>
                </div>
            </div>

            <div class="card shadow-sm border-0 border-top border-danger border-4 rounded-4">
                <div class="card-header bg-white py-3"><h6 class="fw-bold text-danger mb-0"><i class="fas fa-user-lock me-2"></i>Akses Admin</h6></div>
                <div class="card-body">
                    <form action="" method="POST">
                        <div class="mb-2">
                            <label class="small fw-bold">Username</label>
                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($admin['username'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="small fw-bold">Password Baru</label>
                            <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ganti">
                        </div>
                        <button type="submit" name="update_akun" class="btn btn-danger w-100 fw-bold">Update Login Admin</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>