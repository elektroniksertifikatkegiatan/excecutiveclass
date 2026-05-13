<?php
// guru/index.php
session_start();
// Proteksi halaman guru
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru - Executive Class</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="index.php">Panel Guru</a>
            <div class="d-flex align-items-center">
                <span class="navbar-text me-3 text-light fw-bold">
                    <i class="fas fa-user-circle me-1"></i> <?= $_SESSION['nama_lengkap']; ?>
                </span>
                <a href="../logout.php" class="btn btn-danger btn-sm fw-bold"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <!-- Konten Dashboard -->
    <div class="container mt-5 mb-5">
        <div class="mb-4">
            <h2 class="fw-bold text-dark">Selamat Datang di Ruang Guru</h2>
            <p class="text-muted">Kelola kegiatan akademik, absensi, dan administrasi kelas Anda di bawah ini.</p>
        </div>
        <hr class="mb-4">
        
        <div class="row g-4">
            <!-- Menu Kelola RPP -->
            <div class="col-md-3">
                <div class="card text-white bg-success h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><i class="fas fa-book me-2"></i>Kelola RPP</h5>
                        <p class="card-text small">Unggah dan kelola Rencana Pelaksanaan Pembelajaran.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="rpp.php" class="btn btn-light btn-sm w-100 fw-bold text-success">Buka Menu</a>
                    </div>
                </div>
            </div>

            <!-- Menu Kelola Jurnal -->
            <div class="col-md-3">
                <div class="card text-white bg-info h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-dark"><i class="fas fa-pen-alt me-2"></i>Jurnal Mengajar</h5>
                        <p class="card-text small text-dark">Isi jurnal kegiatan mengajar harian.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="jurnal.php" class="btn btn-dark btn-sm w-100 fw-bold">Buka Menu</a>
                    </div>
                </div>
            </div>

            <!-- Menu Kelola Nilai -->
            <div class="col-md-3">
                <div class="card text-white bg-warning h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold text-dark"><i class="fas fa-star me-2"></i>Input Nilai</h5>
                        <p class="card-text small text-dark">Masukkan dan kelola nilai evaluasi siswa.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="nilai.php" class="btn btn-dark btn-sm w-100 fw-bold">Buka Menu</a>
                    </div>
                </div>
            </div>

            <!-- Menu Kelola Karya -->
            <div class="col-md-3">
                <div class="card text-white bg-secondary h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><i class="fas fa-images me-2"></i>Hasil Karya</h5>
                        <p class="card-text small">Publikasikan karya atau portofolio siswa kelas.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="karya.php" class="btn btn-light btn-sm w-100 fw-bold text-secondary">Buka Menu</a>
                    </div>
                </div>
            </div>

            <!-- MENU BARU: ABSENSI SISWA -->
            <div class="col-md-3">
                <div class="card text-white bg-primary h-100 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><i class="fas fa-user-check me-2"></i>Absen Siswa</h5>
                        <p class="card-text small">Catat kehadiran harian siswa secara praktis.</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pb-3">
                        <a href="absen.php" class="btn btn-light btn-sm w-100 fw-bold text-primary">Buka Menu</a>
                    </div>
                </div>
            </div>
            
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>