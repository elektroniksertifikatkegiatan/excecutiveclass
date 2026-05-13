<?php
// tentang.php (di luar folder / akses Publik)
require 'config/koneksi.php';

// Ambil data profil dan gambar
$query = mysqli_query($koneksi, "SELECT * FROM tentang_kami WHERE id=1");
$data = mysqli_fetch_assoc($query);

$konten_profil = isset($data['konten']) ? $data['konten'] : "Profil belum ditambahkan oleh Admin.";
$gambar_profil = isset($data['gambar']) ? $data['gambar'] : "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - Executive Class SMP PGRI 5 Denpasar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Desain teks yang dihasilkan dari Editor Admin */
        .teks-profil {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #333;
        }
        /* Memperbaiki jarak pada list (bullet/numbering) */
        .teks-profil ul, .teks-profil ol {
            margin-bottom: 1rem;
            padding-left: 2rem;
        }
        .teks-profil p {
            margin-bottom: 1rem;
        }
    </style>
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">Executive Class</a>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Beranda</a>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-primary">Tentang Kami</h2>
                    <p class="text-muted fst-italic">"Disiplin, Berbudaya, Berprestasi"</p>
                </div>
                
                <div class="card shadow-sm border-0 border-top border-primary border-4 overflow-hidden">
                    
                    <!-- Menampilkan Gambar GDrive jika ada -->
                    <?php if(!empty($gambar_profil)): ?>
                        <?php 
                        // Menggunakan endpoint Thumbnail resolusi tinggi (w1200) agar sangat jernih tapi ringan
                        $gambar_final = "https://drive.google.com/thumbnail?id=" . $gambar_profil . "&sz=w1200";
                        ?>
                        <div class="bg-light text-center border-bottom">
                            <!-- object-fit dihapus dan height diubah menjadi auto agar proporsi gambar asli terjaga -->
                            <img src="<?= $gambar_final; ?>" class="img-fluid w-100" alt="Foto Profil" style="height: auto;" onerror="this.style.display='none'">
                        </div>
                    <?php else: ?>
                        <div class="text-center mt-5 mb-3">
                            <i class="fas fa-graduation-cap text-primary" style="font-size: 4rem;"></i>
                        </div>
                    <?php endif; ?>

                    <!-- Menampilkan Teks Profil dari Editor -->
                    <div class="card-body p-4 p-md-5 bg-white">
                        <div class="teks-profil">
                            <!-- Karena formatnya sudah HTML dari Editor, kita cetak langsung tanpa htmlspecialchars -->
                            <?= $konten_profil; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>