<?php
// guru/absen.php
session_start();
require '../config/koneksi.php';

// Proteksi halaman guru
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit;
}

$pesan = '';

// Mengatur zona waktu (WITA - Bali)
date_default_timezone_set('Asia/Makassar');
$tanggal_hari_ini = date('Y-m-d');

// AUTO-PATCH: Membuat tabel absensi_siswa jika belum ada
$cek_tabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'absensi_siswa'");
if (mysqli_num_rows($cek_tabel) == 0) {
    mysqli_query($koneksi, "CREATE TABLE absensi_siswa (
        id_absen INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_siswa INT(11) NOT NULL,
        id_user INT(11) NOT NULL,
        tanggal DATE NOT NULL,
        keterangan ENUM('Hadir', 'Sakit', 'Izin', 'Alpa') NOT NULL,
        waktu_input TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
}

// Menangkap parameter filter
$kelas_pilih = isset($_GET['kelas']) ? mysqli_real_escape_string($koneksi, $_GET['kelas']) : '';
$tanggal_pilih = isset($_GET['tanggal']) ? mysqli_real_escape_string($koneksi, $_GET['tanggal']) : $tanggal_hari_ini;

// Mengambil daftar kelas
$list_kelas = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC");

// LOGIKA SIMPAN / UPDATE ABSENSI
if (isset($_POST['simpan_absen'])) {
    $tanggal_absen = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $id_user = $_SESSION['id_user']; 
    
    // VALIDASI KEAMANAN: Tolak jika tanggal absen lebih besar dari tanggal hari ini
    if ($tanggal_absen > $tanggal_hari_ini) {
        $pesan = "<div class='alert alert-danger fw-bold'><i class='fas fa-exclamation-triangle me-2'></i>Akses Ditolak: Anda tidak dapat mengisi absensi untuk hari esok atau masa depan!</div>";
    } else {
        foreach ($_POST['keterangan'] as $id_siswa => $keterangan) {
            $id_siswa = mysqli_real_escape_string($koneksi, $id_siswa);
            $keterangan = mysqli_real_escape_string($koneksi, $keterangan);
            
            $cek_absen = mysqli_query($koneksi, "SELECT id_absen FROM absensi_siswa WHERE id_siswa='$id_siswa' AND tanggal='$tanggal_absen'");
            
            if (mysqli_num_rows($cek_absen) > 0) {
                // UPDATE (Tanpa jam datang/pulang agar guru tidak repot)
                mysqli_query($koneksi, "UPDATE absensi_siswa SET keterangan='$keterangan', id_user='$id_user' WHERE id_siswa='$id_siswa' AND tanggal='$tanggal_absen'");
            } else {
                // INSERT
                mysqli_query($koneksi, "INSERT INTO absensi_siswa (id_siswa, id_user, tanggal, keterangan) VALUES ('$id_siswa', '$id_user', '$tanggal_absen', '$keterangan')");
            }
        }
        $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Data absensi berhasil disimpan!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Siswa - Guru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .btn-check + .btn { padding: 0.4rem 1rem; font-weight: bold; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="index.php">&larr; Kembali ke Dashboard Guru</a>
        <span class="navbar-text text-light"><i class="fas fa-user-circle me-1"></i> Halo, <?= $_SESSION['nama_lengkap']; ?></span>
    </div>
</nav>

<div class="container-fluid px-4 mb-5">
    <h3 class="mb-4 text-primary fw-bold">Input Absensi Harian Siswa</h3>
    <?= $pesan; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Pilih Kelas</label>
                    <select name="kelas" class="form-select" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php while($k = mysqli_fetch_assoc($list_kelas)): ?>
                            <option value="<?= $k['kelas']; ?>" <?= ($kelas_pilih == $k['kelas']) ? 'selected' : ''; ?>><?= $k['kelas']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Tanggal Absensi</label>
                    <!-- ATRIBUT MAX: Membatasi kalender agar tidak bisa melewati tanggal hari ini -->
                    <input type="date" name="tanggal" class="form-control" value="<?= $tanggal_pilih; ?>" max="<?= $tanggal_hari_ini; ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary fw-bold w-100"><i class="fas fa-search me-2"></i>Tampilkan Daftar Siswa</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($kelas_pilih != ''): ?>
        <?php
        $query_siswa = mysqli_query($koneksi, "SELECT id_siswa, nisn, no_absen, nama_siswa FROM siswa WHERE kelas='$kelas_pilih' ORDER BY no_absen ASC");
        ?>
        
        <div class="card shadow-sm border-0 border-top border-primary border-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-bold text-primary mb-0">Daftar Siswa Kelas <?= htmlspecialchars($kelas_pilih); ?></h5>
                <span class="badge bg-secondary">Tanggal: <?= date('d/m/Y', strtotime($tanggal_pilih)); ?></span>
            </div>
            <div class="card-body p-0 table-responsive">
                <form action="" method="POST">
                    <input type="hidden" name="tanggal" value="<?= $tanggal_pilih; ?>">
                    <input type="hidden" name="kelas" value="<?= $kelas_pilih; ?>">
                    
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-primary align-middle">
                            <tr>
                                <th class="text-center" width="5%">No</th>
                                <th width="15%">NISN</th>
                                <th width="35%">Nama Lengkap</th>
                                <th class="text-center" width="45%">Keterangan Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($query_siswa)): 
                                $id_siswa = $row['id_siswa'];
                                $cek_ket = mysqli_query($koneksi, "SELECT keterangan FROM absensi_siswa WHERE id_siswa='$id_siswa' AND tanggal='$tanggal_pilih'");
                                $data_ket = mysqli_fetch_assoc($cek_ket);
                                $keterangan_saat_ini = isset($data_ket['keterangan']) ? $data_ket['keterangan'] : 'Hadir'; 
                            ?>
                            <tr>
                                <td class="text-center fw-bold"><?= $row['no_absen']; ?></td>
                                <td><?= htmlspecialchars($row['nisn']); ?></td>
                                <td><strong><?= htmlspecialchars($row['nama_siswa']); ?></strong></td>
                                <td class="text-center">
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check" name="keterangan[<?= $row['id_siswa']; ?>]" id="hadir_<?= $row['id_siswa']; ?>" value="Hadir" <?= ($keterangan_saat_ini == 'Hadir') ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-success" for="hadir_<?= $row['id_siswa']; ?>">Hadir</label>

                                        <input type="radio" class="btn-check" name="keterangan[<?= $row['id_siswa']; ?>]" id="sakit_<?= $row['id_siswa']; ?>" value="Sakit" <?= ($keterangan_saat_ini == 'Sakit') ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-warning text-dark" for="sakit_<?= $row['id_siswa']; ?>">Sakit</label>

                                        <input type="radio" class="btn-check" name="keterangan[<?= $row['id_siswa']; ?>]" id="izin_<?= $row['id_siswa']; ?>" value="Izin" <?= ($keterangan_saat_ini == 'Izin') ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-info text-dark" for="izin_<?= $row['id_siswa']; ?>">Izin</label>

                                        <input type="radio" class="btn-check" name="keterangan[<?= $row['id_siswa']; ?>]" id="alpa_<?= $row['id_siswa']; ?>" value="Alpa" <?= ($keterangan_saat_ini == 'Alpa') ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-danger" for="alpa_<?= $row['id_siswa']; ?>">Alpa</label>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if(mysqli_num_rows($query_siswa) == 0): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Siswa tidak ditemukan untuk kelas ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <?php if(mysqli_num_rows($query_siswa) > 0): ?>
                    <div class="p-3 bg-light text-end border-top">
                        <button type="submit" name="simpan_absen" class="btn btn-success fw-bold px-5 py-2"><i class="fas fa-save me-2"></i>Simpan Data Absensi</button>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>