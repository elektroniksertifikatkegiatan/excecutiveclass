<?php
// admin/index.php
session_start();

// Proteksi halaman admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Executive Class</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="index.php">Panel Admin</a>
            <div class="d-flex align-items-center">
                <span class="navbar-text me-3 text-light"><i class="fas fa-user-shield me-1"></i> Halo, <?= $_SESSION['nama_lengkap']; ?></span>
                <a href="../logout.php" class="btn btn-danger btn-sm fw-bold"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        <div class="mb-4">
            <h2 class="fw-bold text-dark">Selamat Datang di Dashboard Admin</h2>
            <p class="text-muted">Kelola data website Executive Class secara dinamis dan terpusat.</p>
        </div>
        <hr class="mb-4">
        
        <div class="row g-4">
            
            <div class="col-md-3">
                <div class="card text-white bg-danger h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><i class="fas fa-sitemap me-2"></i>Master Kelas</h5>
                        <p class="card-text small">Kelola penamaan dan daftar kelas agar seragam di seluruh sistem.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="kelas.php" class="btn btn-light btn-sm w-100 fw-bold text-danger">Buka Menu</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card text-white bg-success h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><i class="fas fa-users me-2"></i>Data Siswa</h5>
                        <p class="card-text small">Kelola Master Data Siswa Executive Class (NISN, Nama, Kelas).</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="siswa.php" class="btn btn-light btn-sm w-100 fw-bold text-success">Buka Menu</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card text-white bg-primary h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><i class="fas fa-chalkboard-teacher me-2"></i>Kelola Guru</h5>
                        <p class="card-text small">Tambah, Edit, Hapus Akun akses Guru.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="guru.php" class="btn btn-light btn-sm w-100 fw-bold text-primary">Buka Menu</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card text-white bg-info h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-dark"><i class="fas fa-bullhorn me-2"></i>Pengumuman</h5>
                        <p class="card-text small text-dark">Buat dan kelola papan pengumuman untuk publik.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="pengumuman.php" class="btn btn-dark btn-sm w-100 fw-bold">Buka Menu</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card text-white bg-warning h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-dark"><i class="fab fa-whatsapp me-2"></i>Layanan Kontak</h5>
                        <p class="card-text small text-dark">Kelola direktori kontak WhatsApp petugas/guru.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="layanan.php" class="btn btn-dark btn-sm w-100 fw-bold">Buka Menu</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card text-white bg-secondary h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><i class="fas fa-building me-2"></i>Tentang Kami</h5>
                        <p class="card-text small">Edit profil, visi, dan sejarah sekolah.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="tentang.php" class="btn btn-light btn-sm w-100 fw-bold text-secondary">Buka Menu</a>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card text-white bg-dark h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><i class="fas fa-cog me-2"></i>Pengaturan Web</h5>
                        <p class="card-text small">Atur gambar sampul utama (Hero Image) dan visual website.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="pengaturan.php" class="btn btn-light btn-sm w-100 fw-bold text-dark">Buka Menu</a>
                    </div>
                </div>
            </div>

        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>