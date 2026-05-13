<?php
// guru/jurnal.php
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

// LOGIKA SIMPAN JURNAL BARU
if (isset($_POST['simpan_jurnal'])) {
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $materi = mysqli_real_escape_string($koneksi, $_POST['materi_bahasan']);
    $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']); 
    
    $jam_arr = isset($_POST['jam_ke']) ? $_POST['jam_ke'] : [];
    $jam_ke = mysqli_real_escape_string($koneksi, implode(', ', $jam_arr));

    if(empty($jam_arr)) {
        $pesan = "<div class='alert alert-danger fw-bold shadow-sm'><i class='fas fa-times-circle me-2'></i>Gagal! Anda harus mencentang minimal 1 Jam Pelajaran.</div>";
    } else {
        $query_insert = "INSERT INTO jurnal_mengajar (id_user, tanggal, kelas, mata_pelajaran, jam_ke, materi_bahasan, keterangan) 
                         VALUES ('$id_user', '$tanggal', '$kelas', '$mapel_otomatis', '$jam_ke', '$materi', '$keterangan')";
        if (mysqli_query($koneksi, $query_insert)) {
            $pesan = "<div class='alert alert-success fw-bold shadow-sm'><i class='fas fa-check-circle me-2'></i>Jurnal mengajar berhasil disimpan!</div>";
        } else {
            $pesan = "<div class='alert alert-danger fw-bold shadow-sm'>Gagal: " . mysqli_error($koneksi) . "</div>";
        }
    }
}

// LOGIKA UPDATE / EDIT JURNAL
if (isset($_POST['update_jurnal'])) {
    $id_jurnal = mysqli_real_escape_string($koneksi, $_POST['id_jurnal']);
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $materi = mysqli_real_escape_string($koneksi, $_POST['materi_bahasan']);
    $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    
    $jam_arr = isset($_POST['jam_ke']) ? $_POST['jam_ke'] : [];
    $jam_ke = mysqli_real_escape_string($koneksi, implode(', ', $jam_arr));

    if(empty($jam_arr)) {
        $pesan = "<div class='alert alert-danger fw-bold shadow-sm'><i class='fas fa-times-circle me-2'></i>Update Gagal! Jam Pelajaran tidak boleh kosong.</div>";
    } else {
        $query_update = "UPDATE jurnal_mengajar SET 
                         tanggal='$tanggal', 
                         kelas='$kelas', 
                         jam_ke='$jam_ke', 
                         materi_bahasan='$materi', 
                         keterangan='$keterangan' 
                         WHERE id_jurnal='$id_jurnal' AND id_user='$id_user'";
        
        if (mysqli_query($koneksi, $query_update)) {
            $pesan = "<div class='alert alert-info fw-bold shadow-sm'><i class='fas fa-edit me-2'></i>Data Jurnal berhasil diperbarui!</div>";
        } else {
            $pesan = "<div class='alert alert-danger fw-bold shadow-sm'>Gagal Update: " . mysqli_error($koneksi) . "</div>";
        }
    }
}

// LOGIKA HAPUS JURNAL
if (isset($_GET['hapus'])) {
    $id_jurnal = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM jurnal_mengajar WHERE id_jurnal='$id_jurnal' AND id_user='$id_user'");
    $pesan = "<div class='alert alert-warning fw-bold shadow-sm'><i class='fas fa-trash me-2'></i>Data Jurnal berhasil dihapus!</div>";
}

$query_jurnal = mysqli_query($koneksi, "SELECT * FROM jurnal_mengajar WHERE id_user='$id_user' ORDER BY tanggal DESC, id_jurnal DESC");
$modals_edit_html = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Mengajar - Dashboard Guru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .jam-box { display: inline-block; margin-right: 4px; margin-bottom: 5px; }
        .btn-check-custom:checked + .btn-outline-primary { background-color: #0d6efd; color: white; }
        .table-jurnal th { background-color: #198754 !important; color: white !important; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #dee2e6; }
        .table-jurnal td { vertical-align: middle; font-size: 0.85rem; border: 1px solid #dee2e6; }
        .btn-aksi { width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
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
    <h3 class="text-success fw-bold mb-4"><i class="fas fa-pen-alt me-2"></i>Jurnal Mengajar Harian</h3>
    
    <?= $pesan; ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-top border-success border-4">
                <div class="card-header bg-white py-3"><h5 class="fw-bold text-success mb-0">Isi Jurnal Baru</h5></div>
                <div class="card-body">
                    <?php if(empty($kelas_array)): ?>
                        <div class="alert alert-danger small fw-bold">Admin belum menugaskan Kelas untuk Anda.</div>
                    <?php else: ?>
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Mapel (Otomatis)</label>
                            <input type="text" class="form-control bg-light fw-bold text-success border-success" value="<?= htmlspecialchars($mapel_otomatis); ?>" readonly>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold small">Pilih Kelas</label>
                                <select name="kelas" class="form-select border-success" required>
                                    <option value="">-- Kelas --</option>
                                    <?php foreach($kelas_array as $kls): ?>
                                        <option value="<?= htmlspecialchars($kls); ?>"><?= htmlspecialchars($kls); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small">Tanggal</label>
                                <input type="date" name="tanggal" class="form-control border-success" value="<?= date('Y-m-d'); ?>" max="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="mb-3 border border-success p-2 rounded bg-light">
                            <label class="form-label fw-bold small d-block mb-2">Pilih Jam Ke- (Centang)</label>
                            <div>
                                <?php for($i=1; $i<=9; $i++): ?>
                                <div class="jam-box">
                                    <input type="checkbox" class="btn-check btn-check-custom" name="jam_ke[]" value="<?= $i; ?>" id="add_jam<?= $i; ?>">
                                    <label class="btn btn-sm btn-outline-primary fw-bold" for="add_jam<?= $i; ?>" style="width: 30px;"><?= $i; ?></label>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Uraian / Realisasi Materi</label>
                            <textarea name="materi_bahasan" class="form-control border-success" rows="3" required></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold small">Keterangan / Catatan</label>
                            <input type="text" name="keterangan" class="form-control border-success" placeholder="Cth: Hadir semua">
                        </div>
                        <button type="submit" name="simpan_jurnal" class="btn btn-success fw-bold w-100 shadow-sm"><i class="fas fa-save me-2"></i>Simpan Jurnal</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover table-jurnal mb-0">
                        <thead>
                            <tr>
                                <th width="10%">Tanggal</th>
                                <th width="12%">Kelas / Jam</th>
                                <th width="40%">Uraian Materi / Kegiatan</th>
                                <th width="22%">Keterangan</th>
                                <th width="16%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white">
                            <?php while($row = mysqli_fetch_assoc($query_jurnal)): ?>
                            <tr>
                                <td class="text-center fw-bold"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                <td class="text-center">
                                    <span class="badge bg-success mb-1 d-block"><?= htmlspecialchars($row['kelas']); ?></span>
                                    <small class="fw-bold text-muted">Jam: <?= htmlspecialchars($row['jam_ke']); ?></small>
                                </td>
                                <td><?= nl2br(htmlspecialchars($row['materi_bahasan'])); ?></td>
                                <td><span class="text-secondary fst-italic"><?= htmlspecialchars($row['keterangan'] ?? '-'); ?></span></td>
                                <td class="text-center">
                                    <button class="btn btn-warning btn-aksi text-dark" data-bs-toggle="modal" data-bs-target="#modalEditJurnal<?= $row['id_jurnal']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="?hapus=<?= $row['id_jurnal']; ?>" class="btn btn-danger btn-aksi" onclick="return confirm('Hapus jurnal ini?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>

                            <?php 
                            // MODAL EDIT JURNAL
                            ob_start(); 
                            $jam_diisi = explode(', ', $row['jam_ke']); // Memecah data jam dari DB
                            ?>
                            <div class="modal fade" id="modalEditJurnal<?= $row['id_jurnal']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form action="" method="POST" class="modal-content shadow-lg">
                                        <div class="modal-header bg-warning text-dark">
                                            <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Jurnal Mengajar</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body bg-white text-start">
                                            <input type="hidden" name="id_jurnal" value="<?= $row['id_jurnal']; ?>">
                                            
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <label class="form-label fw-bold small">Pilih Kelas</label>
                                                    <select name="kelas" class="form-select border-warning" required>
                                                        <?php foreach($kelas_array as $kls): ?>
                                                            <option value="<?= $kls; ?>" <?= ($row['kelas'] == $kls) ? 'selected' : ''; ?>><?= $kls; ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label fw-bold small">Tanggal</label>
                                                    <input type="date" name="tanggal" class="form-control border-warning" value="<?= $row['tanggal']; ?>" required>
                                                </div>
                                            </div>

                                            <div class="mb-3 border border-warning p-2 rounded bg-light">
                                                <label class="form-label fw-bold small d-block mb-2">Pilih Jam Ke-</label>
                                                <div>
                                                    <?php for($j=1; $j<=9; $j++): ?>
                                                    <div class="jam-box">
                                                        <input type="checkbox" class="btn-check btn-check-custom" name="jam_ke[]" value="<?= $j; ?>" id="edit_jam_<?= $row['id_jurnal']; ?>_<?= $j; ?>" <?= (in_array($j, $jam_diisi)) ? 'checked' : ''; ?>>
                                                        <label class="btn btn-sm btn-outline-primary fw-bold" for="edit_jam_<?= $row['id_jurnal']; ?>_<?= $j; ?>" style="width: 30px;"><?= $j; ?></label>
                                                    </div>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Uraian / Realisasi Materi</label>
                                                <textarea name="materi_bahasan" class="form-control border-warning" rows="4" required><?= htmlspecialchars($row['materi_bahasan']); ?></textarea>
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label fw-bold small">Keterangan / Catatan</label>
                                                <input type="text" name="keterangan" class="form-control border-warning" value="<?= htmlspecialchars($row['keterangan']); ?>">
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="update_jurnal" class="btn btn-warning fw-bold text-dark px-4 shadow-sm"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php $modals_edit_html .= ob_get_clean(); ?>

                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $modals_edit_html; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>