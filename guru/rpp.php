<?php
// guru/rpp.php
session_start();
require '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit;
}

$pesan = '';
$id_user = $_SESSION['id_user'];
$nama_guru = $_SESSION['nama_lengkap'];

// MENGAMBIL DATA OTOMATIS GURU (Mapel & Kelas) DARI DATABASE
$q_guru = mysqli_query($koneksi, "SELECT mata_pelajaran, kelas_diajar FROM users WHERE id_user='$id_user'");
$data_guru = mysqli_fetch_assoc($q_guru);
$mapel_otomatis = $data_guru['mata_pelajaran'];

// Memecah string kelas menjadi Array untuk Dropdown
$kelas_array = [];
if (!empty($data_guru['kelas_diajar']) && $data_guru['kelas_diajar'] != '-') {
    $kelas_array = explode(', ', $data_guru['kelas_diajar']);
}

// LOGIKA SIMPAN RPP BARU
if (isset($_POST['simpan_rpp'])) {
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $tujuan = mysqli_real_escape_string($koneksi, $_POST['tujuan_pembelajaran']);
    $materi = mysqli_real_escape_string($koneksi, $_POST['materi_isi']);
    $metode = mysqli_real_escape_string($koneksi, $_POST['metode_strategi']);
    $media = mysqli_real_escape_string($koneksi, $_POST['media_sumber']);
    $asesmen = mysqli_real_escape_string($koneksi, $_POST['asesmen_evaluasi']);

    mysqli_query($koneksi, "INSERT INTO rpp_guru (id_user, tanggal, kelas, mata_pelajaran, tujuan_pembelajaran, materi_isi, metode_strategi, media_sumber, asesmen_evaluasi) 
                            VALUES ('$id_user', '$tanggal', '$kelas', '$mapel_otomatis', '$tujuan', '$materi', '$metode', '$media', '$asesmen')");
    $pesan = "<div class='alert alert-success fw-bold shadow-sm'><i class='fas fa-check-circle me-2'></i>Rencana Pembelajaran berhasil disimpan!</div>";
}

// LOGIKA UPDATE / EDIT RPP
if (isset($_POST['update_rpp'])) {
    $id_rpp = mysqli_real_escape_string($koneksi, $_POST['id_rpp']);
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $tujuan = mysqli_real_escape_string($koneksi, $_POST['tujuan_pembelajaran']);
    $materi = mysqli_real_escape_string($koneksi, $_POST['materi_isi']);
    $metode = mysqli_real_escape_string($koneksi, $_POST['metode_strategi']);
    $media = mysqli_real_escape_string($koneksi, $_POST['media_sumber']);
    $asesmen = mysqli_real_escape_string($koneksi, $_POST['asesmen_evaluasi']);

    mysqli_query($koneksi, "UPDATE rpp_guru SET 
        tanggal='$tanggal', 
        kelas='$kelas', 
        tujuan_pembelajaran='$tujuan', 
        materi_isi='$materi', 
        metode_strategi='$metode', 
        media_sumber='$media', 
        asesmen_evaluasi='$asesmen' 
        WHERE id_rpp='$id_rpp' AND id_user='$id_user'");
    
    $pesan = "<div class='alert alert-info fw-bold shadow-sm'><i class='fas fa-edit me-2'></i>Rencana Pembelajaran berhasil diperbarui!</div>";
}

// LOGIKA HAPUS RPP
if (isset($_GET['hapus'])) {
    $id_rpp = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM rpp_guru WHERE id_rpp='$id_rpp' AND id_user='$id_user'");
    $pesan = "<div class='alert alert-warning fw-bold shadow-sm'><i class='fas fa-trash me-2'></i>Data RPP berhasil dihapus!</div>";
}

$query_rpp = mysqli_query($koneksi, "SELECT * FROM rpp_guru WHERE id_user='$id_user' ORDER BY tanggal DESC, id_rpp DESC");
$modals_edit_html = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen RPP Guru - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .table-rpp th { background-color: #0d6efd !important; color: white !important; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #dee2e6; }
        .table-rpp td { vertical-align: middle; font-size: 0.85rem; border: 1px solid #dee2e6; }
        .btn-aksi { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="index.php">&larr; Dashboard Guru</a>
        <span class="navbar-text text-light"><i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($nama_guru); ?></span>
    </div>
</nav>

<div class="container-fluid px-4 mb-5">
    <div class="text-center mb-4">
        <h2 class="text-dark fw-bold mb-0">Rencana Pembelajaran Guru</h2>
        <p class="text-muted fst-italic">"Disiplin, Berbudaya, Berprestasi"</p>
    </div>

    <?= $pesan; ?>

    <div class="card shadow-sm border-0 border-top border-primary border-4 mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold text-primary mb-3"><i class="fas fa-plus-circle me-2"></i>Tambah Rencana Pembelajaran Baru</h5>
            <form action="" method="POST">
                <div class="row g-3 mb-3 pb-3 border-bottom bg-light p-2 rounded">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Mapel (Otomatis)</label>
                        <input type="text" class="form-control bg-white fw-bold text-primary border-primary" value="<?= htmlspecialchars($mapel_otomatis); ?>" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Pilih Kelas Diajar</label>
                        <select name="kelas" class="form-select border-primary" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach($kelas_array as $kls): ?>
                                <option value="<?= htmlspecialchars($kls); ?>"><?= htmlspecialchars($kls); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Tanggal Pelaksanaan</label>
                        <input type="date" name="tanggal" class="form-control border-primary" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Tujuan Pembelajaran</label>
                        <textarea name="tujuan_pembelajaran" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Materi / Isi</label>
                        <textarea name="materi_isi" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Metode / Strategi</label>
                        <input type="text" name="metode_strategi" class="form-control" placeholder="Cth: Diskusi, Ceramah" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Media / Sumber</label>
                        <input type="text" name="media_sumber" class="form-control" placeholder="Cth: Buku Paket, Video" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Asesmen / Evaluasi</label>
                        <input type="text" name="asesmen_evaluasi" class="form-control" placeholder="Cth: Tes Tulis, Kinerja" required>
                    </div>
                </div>
                
                <div class="mt-4 text-end">
                    <button type="submit" name="simpan_rpp" class="btn btn-primary fw-bold px-5 shadow-sm"><i class="fas fa-save me-2"></i>Simpan Rencana</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0 table-responsive">
            <table class="table table-bordered table-hover table-rpp mb-0">
                <thead>
                    <tr>
                        <th width="8%">Tanggal</th>
                        <th width="12%">Guru, Mapel & Kelas</th>
                        <th width="18%">Tujuan Pembelajaran</th>
                        <th width="18%">Materi / Isi</th>
                        <th width="12%">Metode / Strategi</th>
                        <th width="12%">Media / Sumber</th>
                        <th width="12%">Asesmen / Evaluasi</th>
                        <th width="8%">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php while($row = mysqli_fetch_assoc($query_rpp)): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                        <td>
                            <strong class="text-primary"><?= htmlspecialchars($nama_guru); ?></strong><br>
                            <small class="text-muted"><?= htmlspecialchars($row['mata_pelajaran']); ?></small><br>
                            <span class="badge bg-success mt-1">Kelas: <?= htmlspecialchars($row['kelas']); ?></span>
                        </td>
                        <td><?= nl2br(htmlspecialchars($row['tujuan_pembelajaran'])); ?></td>
                        <td><?= nl2br(htmlspecialchars($row['materi_isi'])); ?></td>
                        <td><?= htmlspecialchars($row['metode_strategi']); ?></td>
                        <td><?= htmlspecialchars($row['media_sumber']); ?></td>
                        <td><?= htmlspecialchars($row['asesmen_evaluasi']); ?></td>
                        <td class="text-center">
                            <button class="btn btn-warning btn-aksi text-dark mb-1" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_rpp']; ?>" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?hapus=<?= $row['id_rpp']; ?>" class="btn btn-danger btn-aksi mb-1" onclick="return confirm('Hapus RPP ini?')" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>

                    <?php 
                    // MENYIAPKAN MODAL EDIT UNTUK SETIAP BARIS
                    ob_start(); 
                    ?>
                    <div class="modal fade" id="modalEdit<?= $row['id_rpp']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <form action="" method="POST" class="modal-content shadow-lg">
                                <div class="modal-header bg-warning text-dark">
                                    <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Rencana Pembelajaran</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body bg-white">
                                    <input type="hidden" name="id_rpp" value="<?= $row['id_rpp']; ?>">
                                    <div class="row g-3 mb-3 border-bottom pb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold small">Pilih Kelas Diajar</label>
                                            <select name="kelas" class="form-select border-warning" required>
                                                <?php foreach($kelas_array as $kls): ?>
                                                    <option value="<?= htmlspecialchars($kls); ?>" <?= ($row['kelas'] == $kls) ? 'selected' : ''; ?>>
                                                        <?= htmlspecialchars($kls); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold small">Tanggal Pelaksanaan</label>
                                            <input type="date" name="tanggal" class="form-control border-warning" value="<?= $row['tanggal']; ?>" required>
                                        </div>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold small">Tujuan Pembelajaran</label>
                                            <textarea name="tujuan_pembelajaran" class="form-control border-warning" rows="4" required><?= htmlspecialchars($row['tujuan_pembelajaran']); ?></textarea>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold small">Materi / Isi</label>
                                            <textarea name="materi_isi" class="form-control border-warning" rows="4" required><?= htmlspecialchars($row['materi_isi']); ?></textarea>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold small">Metode / Strategi</label>
                                            <input type="text" name="metode_strategi" class="form-control border-warning" value="<?= htmlspecialchars($row['metode_strategi']); ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold small">Media / Sumber</label>
                                            <input type="text" name="media_sumber" class="form-control border-warning" value="<?= htmlspecialchars($row['media_sumber']); ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold small">Asesmen / Evaluasi</label>
                                            <input type="text" name="asesmen_evaluasi" class="form-control border-warning" value="<?= htmlspecialchars($row['asesmen_evaluasi']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light">
                                    <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" name="update_rpp" class="btn btn-warning fw-bold text-dark px-4 shadow-sm"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php 
                    $modals_edit_html .= ob_get_clean(); 
                    ?>

                    <?php endwhile; ?>
                    
                    <?php if(mysqli_num_rows($query_rpp) == 0): ?>
                        <tr><td colspan="8" class="text-center py-5 text-muted">Data Rencana Pembelajaran belum tersedia.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals_edit_html; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>