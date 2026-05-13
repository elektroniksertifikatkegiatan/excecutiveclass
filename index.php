<?php
// index.php
require 'config/koneksi.php';

$q_web = mysqli_query($koneksi, "SELECT * FROM pengaturan_web LIMIT 1");
$data = mysqli_fetch_assoc($q_web);

function get_sampul_link($url) {
    if(empty($url)) return ''; 
    if(preg_match('/(?:\/d\/|id=)([\w-]+)/', $url, $matches)) {
        return "https://drive.google.com/thumbnail?id=" . $matches[1] . "&sz=w1500";
    }
    return $url;
}
$bg_image = get_sampul_link($data['sampul_gdrive'] ?? '');
$logo_path = "assets/img/" . ($data['logo'] ?? '');

// Menentukan teks default jika database kosong
$judul_utama = $data['judul_utama'] ?: 'Executive Class';
$sub_judul   = $data['sub_judul'] ?: 'SMP PGRI 5 Denpasar';
$slogan      = $data['slogan'] ?: '"Disiplin, Berbudaya, Berprestasi"';
$welcome_h   = $data['judul_welcome'] ?: 'Selamat Datang!';
$welcome_p   = $data['deskripsi_welcome'] ?: 'Silakan pilih menu di navigasi atas untuk melihat informasi akademik, pengumuman, dan layanan seputar Executive Class.';
$extra_h     = $data['judul_tambahan'] ?: 'Unggul dalam Prestasi, Santun dalam Budi';
$extra_p     = $data['deskripsi_tambahan'] ?: 'Portal akademik Executive Class dirancang untuk mendukung transparansi pembelajaran dan memudahkan akses informasi bagi seluruh civitas akademika.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_utama); ?> - <?= htmlspecialchars($sub_judul); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .navbar-nav .nav-link { white-space: nowrap; }
        
        .hero-section {
            position: relative; padding: 160px 0 120px; text-align: center; color: white; background: #0d6efd; overflow: hidden;
            <?php if($bg_image): ?>
            background-image: url('<?= $bg_image; ?>'); background-size: cover; background-position: center; background-attachment: fixed;
            <?php endif; ?>
        }
        .hero-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(135deg, rgba(13, 71, 161, 0.85), rgba(0, 172, 193, 0.75)); z-index: 1; }
        
        .hero-glass { 
            position: relative; z-index: 2; display: inline-block; padding: 40px 60px; 
            background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); 
            border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 30px; 
            box-shadow: 0 25px 50px rgba(0,0,0,0.2); animation: fadeIn 1.5s ease-out; 
        }
        .hero-logo { max-height: 120px; margin-bottom: 25px; filter: drop-shadow(0 10px 15px rgba(0,0,0,0.3)); animation: float 4s ease-in-out infinite; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        
        .hero-section::after { 
            content: ''; position: absolute; top: 0; left: -150%; width: 50%; height: 100%; 
            background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.15) 50%, rgba(255,255,255,0) 100%); 
            transform: skewX(-25deg); animation: shine 8s infinite; z-index: 3; pointer-events: none; 
        }
        @keyframes shine { 0% { left: -150%; } 30% { left: 250%; } 100% { left: 250%; } }

        .footer-watermark { font-size: 0.75rem; color: #6c757d; margin-top: 10px; }
        .footer-watermark a { color: #ffffff; text-decoration: none; opacity: 0.6; transition: 0.3s; }
        .footer-watermark a:hover { opacity: 1; color: #0dcaf0; }

        /* =========================================================================
           KODE KHUSUS RESPONSIVE HP (Mobile) - Maksimal lebar layar 576px
           ========================================================================= */
        @media (max-width: 576px) {
            /* Memperkecil padding efek kaca agar teks punya ruang lebih luas di HP */
            .hero-glass {
                padding: 30px 15px;
                width: 95%;
            }
            /* Memaksa Judul Utama menjadi 1 baris dan mengecilkan font-nya */
            .judul-hero {
                font-size: 2.1rem !important;
                white-space: nowrap;
            }
            /* Memaksa Sub Judul menjadi 1 baris dan mengecilkan font-nya */
            .subjudul-hero {
                font-size: 1.2rem !important;
                white-space: nowrap;
            }
            /* Menyesuaikan ukuran logo sedikit lebih kecil di HP */
            .hero-logo {
                max-height: 90px;
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm sticky-top">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold text-primary" href="index.php"><?= htmlspecialchars($judul_utama); ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto gap-2">
                    <li class="nav-item"><a class="nav-link fw-bold text-dark" href="tentang.php">Tentang Kami</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold text-primary" href="pengumuman.php">Pengumuman</a></li>
                    <li class="nav-item dropdown"><a class="nav-link dropdown-toggle fw-bold text-success" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">Akademik</a>
                        <ul class="dropdown-menu shadow-sm border-0 mt-2">
                            <li><a class="dropdown-item fw-bold text-primary py-2" href="rpp.php"><i class="fas fa-book me-2"></i>Rencana Pembelajaran Guru</a></li>
                            <li><a class="dropdown-item fw-bold text-primary py-2" href="jurnal.php"><i class="fas fa-pen-alt me-2"></i>Jurnal Mengajar</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item fw-bold text-danger py-2" href="absen.php"><i class="fas fa-user-check me-2"></i>Absen Siswa</a></li>
                            <li><a class="dropdown-item fw-bold text-success py-2" href="nilai.php"><i class="fas fa-star me-2"></i>Nilai Siswa</a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link fw-bold text-success" href="karya.php">Hasil Karya</a></li>
                    <li class="nav-item"><a class="nav-link text-muted fw-bold" href="#">Tes Sumatif</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold text-dark" href="layanan.php">Layanan</a></li>
                </ul>
                <a href="login.php" class="btn btn-outline-primary fw-bold ms-lg-3"><i class="fas fa-sign-in-alt me-2"></i>Login</a>
            </div>
        </div>
    </nav>

    <section class="hero-section">
        <div class="hero-overlay"></div>
        <div class="container">
            <div class="hero-glass">
                <?php if(file_exists($logo_path) && !empty($data['logo'])): ?>
                    <img src="<?= $logo_path; ?>?t=<?= time(); ?>" class="hero-logo" alt="Logo">
                <?php endif; ?>
                
                <h1 class="display-3 fw-bold mb-0 judul-hero"><?= htmlspecialchars($judul_utama); ?></h1>
                <h3 class="fw-normal opacity-90 subjudul-hero"><?= htmlspecialchars($sub_judul); ?></h3>
                
                <div class="mt-4 pt-3 border-top border-white border-opacity-25">
                    <p class="lead fst-italic mb-0" style="letter-spacing: 2px;"><?= htmlspecialchars($slogan); ?></p>
                </div>
            </div>
        </div>
    </section>

    <div class="container mt-5 mb-5 text-center flex-grow-1">
        <h3 class="fw-bold"><?= htmlspecialchars($welcome_h); ?></h3>
        <p class="text-muted mx-auto" style="max-width: 800px;"><?= nl2br(htmlspecialchars($welcome_p)); ?></p>
        
        <div class="mt-5 pt-4 border-top">
            <h4 class="fw-bold"><?= htmlspecialchars($extra_h); ?></h4>
            <p class="text-muted mx-auto" style="max-width: 700px;"><?= nl2br(htmlspecialchars($extra_p)); ?></p>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-auto">
        <div class="container">
            <p class="mb-0 fw-bold" style="letter-spacing: 1px;">
                <span class="d-block d-sm-inline"><?= strtoupper($judul_utama); ?></span>
                <span class="d-none d-sm-inline"> </span>
                <span class="d-block d-sm-inline"><?= strtoupper($sub_judul); ?></span>
            </p>
            
            <div class="footer-watermark">powered by <a href="https://shantinareswari.id" target="_blank" class="text-white text-decoration-none opacity-50">shantinareswari.id</a></div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>