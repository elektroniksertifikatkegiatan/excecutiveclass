<?php
// admin/guru.php
session_start();
require '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = '';

// AUTO-PATCH: Tambah kolom mata_pelajaran dan kelas_diajar
$cek_kolom = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'mata_pelajaran'");
if(mysqli_num_rows($cek_kolom) == 0){
    mysqli_query($koneksi, "ALTER TABLE users ADD mata_pelajaran VARCHAR(100) NULL DEFAULT '-' AFTER nama_lengkap");
    mysqli_query($koneksi, "ALTER TABLE users ADD kelas_diajar VARCHAR(255) NULL DEFAULT '-' AFTER mata_pelajaran");
}

// MENGAMBIL DAFTAR KELAS DARI MASTER_KELAS
$q_kelas = mysqli_query($koneksi, "SELECT nama_kelas FROM master_kelas ORDER BY nama_kelas ASC");
$list_kelas = [];
while($row = mysqli_fetch_assoc($q_kelas)){
    $list_kelas[] = $row['nama_kelas'];
}

// LOGIKA IMPORT GURU DARI EXCEL (.xlsx)
if (isset($_POST['import_guru'])) {
    $file_name = $_FILES['file_excel']['name'];
    $file_tmp = $_FILES['file_excel']['tmp_name'];
    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if ($ext == 'xlsx') {
        $zip = new ZipArchive();
        if ($zip->open($file_tmp) === true) {
            $strings = [];
            if (($index = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                $xml = simplexml_load_string($zip->getFromIndex($index));
                foreach ($xml->si as $val) {
                    $res = '';
                    if (isset($val->t)) $res .= (string)$val->t;
                    elseif (isset($val->r)) { foreach ($val->r as $r) $res .= (string)$r->t; }
                    $strings[] = $res;
                }
            }
            
            if (($index = $zip->locateName('xl/worksheets/sheet1.xml')) !== false) {
                $xml = simplexml_load_string($zip->getFromIndex($index));
                $sukses = 0; $gagal = 0; $is_header = true;
                
                foreach ($xml->sheetData->row as $row) {
                    if ($is_header) { $is_header = false; continue; } 
                    
                    $cells = [];
                    foreach ($row->c as $c) {
                        $r = (string)$c['r']; 
                        $colLetter = preg_replace('/[0-9]/', '', $r); 
                        
                        $val = (string)$c->v;
                        if (isset($c['t']) && (string)$c['t'] == 's') {
                            $val = isset($strings[(int)$val]) ? $strings[(int)$val] : '';
                        }
                        $cells[$colLetter] = $val;
                    }
                    
                    $nama = isset($cells['A']) ? mysqli_real_escape_string($koneksi, $cells['A']) : '';
                    $mapel = isset($cells['B']) ? mysqli_real_escape_string($koneksi, $cells['B']) : '';
                    $kelas_diajar = isset($cells['C']) ? mysqli_real_escape_string($koneksi, strtoupper(trim($cells['C']))) : '';
                    $username = isset($cells['D']) ? mysqli_real_escape_string($koneksi, $cells['D']) : '';
                    $password_raw = isset($cells['E']) ? $cells['E'] : '';

                    if (!empty($username) && !empty($nama)) {
                        $cek = mysqli_query($koneksi, "SELECT username FROM users WHERE username='$username'");
                        if(mysqli_num_rows($cek) == 0){
                            $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);
                            mysqli_query($koneksi, "INSERT INTO users (nama_lengkap, mata_pelajaran, kelas_diajar, username, password, role) VALUES ('$nama', '$mapel', '$kelas_diajar', '$username', '$password_hash', 'guru')");
                            $sukses++;
                        } else {
                            $gagal++;
                        }
                    }
                }
                $pesan = "<div class='alert alert-success fw-bold'><i class='fas fa-check-circle me-2'></i>Import Excel (.xlsx) selesai! $sukses guru masuk, $gagal dilewati.</div>";
            } else {
                $pesan = "<div class='alert alert-danger fw-bold'>Gagal membaca Sheet 1.</div>";
            }
            $zip->close();
        } else {
            $pesan = "<div class='alert alert-danger fw-bold'>File Excel rusak.</div>";
        }
    } else {
        if(isset($_POST['import_guru'])) {
            $pesan = "<div class='alert alert-danger fw-bold'>Gunakan format .xlsx!</div>";
        }
    }
}

// LOGIKA TAMBAH GURU
if (isset($_POST['tambah_guru'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $mapel = mysqli_real_escape_string($koneksi, $_POST['mata_pelajaran']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $kelas_arr = isset($_POST['kelas_diajar']) ? $_POST['kelas_diajar'] : [];
    $kelas_diajar = mysqli_real_escape_string($koneksi, implode(', ', $kelas_arr));

    $cek_username = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username'");
    if(mysqli_num_rows($cek_username) > 0){
        $pesan = "<div class='alert alert-danger fw-bold'>Gagal! Username '$username' sudah digunakan.</div>";
    } else {
        mysqli_query($koneksi, "INSERT INTO users (nama_lengkap, mata_pelajaran, kelas_diajar, username, password, role) VALUES ('$nama', '$mapel', '$kelas_diajar', '$username', '$password', 'guru')");
        $pesan = "<div class='alert alert-success fw-bold'>Data Guru berhasil ditambahkan!</div>";
    }
}

// LOGIKA EDIT GURU
if (isset($_POST['edit_guru'])) {
    $id_user = mysqli_real_escape_string($koneksi, $_POST['id_user']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
    $mapel = mysqli_real_escape_string($koneksi, $_POST['mata_pelajaran']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    
    $kelas_arr = isset($_POST['kelas_diajar']) ? $_POST['kelas_diajar'] : [];
    $kelas_diajar = mysqli_real_escape_string($koneksi, implode(', ', $kelas_arr));

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        mysqli_query($koneksi, "UPDATE users SET nama_lengkap='$nama', mata_pelajaran='$mapel', kelas_diajar='$kelas_diajar', username='$username', password='$password' WHERE id_user='$id_user'");
    } else {
        mysqli_query($koneksi, "UPDATE users SET nama_lengkap='$nama', mata_pelajaran='$mapel', kelas_diajar='$kelas_diajar', username='$username' WHERE id_user='$id_user'");
    }
    $pesan = "<div class='alert alert-success fw-bold'>Data Guru berhasil diperbarui!</div>";
}

// LOGIKA HAPUS GURU
if (isset($_GET['hapus'])) {
    $id_user = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM users WHERE id_user='$id_user' AND role='guru'");
    $pesan = "<div class='alert alert-success fw-bold'>Data Guru berhasil dihapus!</div>";
}

$query_guru = mysqli_query($koneksi, "SELECT * FROM users WHERE role='guru' ORDER BY nama_lengkap ASC");
$modals_edit_html = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Guru - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .kelas-checkbox { padding: 10px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 5px; margin-bottom: 5px; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid"><a class="navbar-brand fw-bold" href="index.php">&larr; Kembali ke Dashboard</a></div>
</nav>

<div class="container-fluid px-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark"><i class="fas fa-chalkboard-teacher text-primary me-2"></i>Manajemen Data Guru</h3>
        <div>
            <button class="btn btn-success fw-bold shadow-sm me-2" data-bs-toggle="modal" data-bs-target="#modalImport">
                <i class="fas fa-file-excel me-1"></i> Import Excel (.xlsx)
            </button>
            <button class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="fas fa-plus-circle me-1"></i> Tambah Guru Baru
            </button>
        </div>
    </div>

    <?= $pesan; ?>

    <div class="card shadow-sm border-0 border-top border-primary border-4">
        <div class="card-body p-0 table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" width="5%">No</th>
                        <th>Nama Lengkap & Akun</th>
                        <th>Mata Pelajaran</th>
                        <th width="25%">Kelas yang Diajar</th>
                        <th class="text-center" width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no=1; while($row = mysqli_fetch_assoc($query_guru)): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= $no++; ?></td>
                        <td>
                            <strong><?= htmlspecialchars($row['nama_lengkap']); ?></strong><br>
                            <small class="text-muted"><i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($row['username']); ?></small>
                        </td>
                        <td><span class="badge bg-info text-dark fs-6"><?= htmlspecialchars($row['mata_pelajaran']); ?></span></td>
                        <td>
                            <?php 
                                if(!empty($row['kelas_diajar']) && $row['kelas_diajar'] != '-') {
                                    $kelas_array = explode(', ', $row['kelas_diajar']);
                                    foreach($kelas_array as $kls) {
                                        echo "<span class='badge bg-secondary me-1 mb-1'>$kls</span>";
                                    }
                                } else {
                                    echo "<span class='text-muted small'>Belum diatur</span>";
                                }
                            ?>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-warning btn-sm fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_user']; ?>"><i class="fas fa-edit"></i> Edit</button>
                            <a href="?hapus=<?= $row['id_user']; ?>" class="btn btn-danger btn-sm fw-bold" onclick="return confirm('Yakin ingin menghapus guru ini?')"><i class="fas fa-trash"></i> Hapus</a>
                        </td>
                    </tr>

                    <?php ob_start(); ?>
                    <!-- MODAL EDIT GURU -->
                    <div class="modal fade" id="modalEdit<?= $row['id_user']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <form action="" method="POST" class="modal-content shadow-lg">
                                <div class="modal-header bg-warning text-dark">
                                    <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Data Guru</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body bg-white">
                                    <input type="hidden" name="id_user" value="<?= $row['id_user']; ?>">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-dark">Nama Lengkap (Beri Gelar)</label>
                                            <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($row['nama_lengkap']); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-dark">Mata Pelajaran</label>
                                            <input type="text" name="mata_pelajaran" class="form-control" value="<?= htmlspecialchars($row['mata_pelajaran']); ?>" required>
                                        </div>
                                        
                                        <div class="col-12 mt-4">
                                            <label class="form-label fw-bold text-primary border-bottom pb-2 d-block">Pilih Kelas yang Diajarkan (Dari Master Kelas)</label>
                                            <div class="row">
                                                <?php 
                                                $kelas_guru_sekarang = explode(', ', $row['kelas_diajar']);
                                                foreach($list_kelas as $kls): 
                                                    $is_checked = in_array($kls, $kelas_guru_sekarang) ? 'checked' : '';
                                                ?>
                                                <div class="col-md-3 col-sm-4 col-6">
                                                    <div class="form-check kelas-checkbox">
                                                        <input class="form-check-input" type="checkbox" name="kelas_diajar[]" value="<?= $kls; ?>" id="edit_kls_<?= $row['id_user']; ?>_<?= $kls; ?>" <?= $is_checked; ?>>
                                                        <label class="form-check-label fw-bold text-dark" for="edit_kls_<?= $row['id_user']; ?>_<?= $kls; ?>"><?= $kls; ?></label>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                                <?php if(empty($list_kelas)) echo "<div class='text-danger small'>Data Master Kelas Kosong! Silakan isi di menu Master Kelas.</div>"; ?>
                                            </div>
                                        </div>

                                        <div class="col-12 mt-4 border-top pt-3">
                                            <label class="form-label fw-bold text-danger">Data Login Akun</label>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-dark">Username Login</label>
                                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($row['username']); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-dark">Password Baru (Kosongkan jika tidak diubah)</label>
                                            <input type="password" name="password" class="form-control" placeholder="******">
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light">
                                    <button type="submit" name="edit_guru" class="btn btn-warning fw-bold text-dark px-4"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php $modals_edit_html .= ob_get_clean(); ?>

                    <?php endwhile; ?>
                    
                    <?php if(mysqli_num_rows($query_guru) == 0): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada data guru.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals_edit_html; ?>

<!-- MODAL TAMBAH GURU -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="" method="POST" class="modal-content shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>Tambah Guru Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Nama Lengkap (Beri Gelar)</label>
                        <input type="text" name="nama_lengkap" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Mata Pelajaran</label>
                        <input type="text" name="mata_pelajaran" class="form-control" required>
                    </div>
                    
                    <div class="col-12 mt-4">
                        <label class="form-label fw-bold text-primary border-bottom pb-2 d-block">Pilih Kelas yang Diajarkan (Dari Master Kelas)</label>
                        <div class="row">
                            <?php foreach($list_kelas as $kls): ?>
                            <div class="col-md-3 col-sm-4 col-6">
                                <div class="form-check kelas-checkbox">
                                    <input class="form-check-input" type="checkbox" name="kelas_diajar[]" value="<?= $kls; ?>" id="add_kls_<?= $kls; ?>">
                                    <label class="form-check-label fw-bold text-dark cursor-pointer" for="add_kls_<?= $kls; ?>"><?= $kls; ?></label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if(empty($list_kelas)) echo "<div class='text-danger small'>Data Master Kelas Kosong! Silakan isi di menu Master Kelas.</div>"; ?>
                        </div>
                    </div>

                    <div class="col-12 mt-4 border-top pt-3">
                        <label class="form-label fw-bold text-danger">Pengaturan Login</label>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-dark">Username Login</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-dark">Password Login</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="submit" name="tambah_guru" class="btn btn-primary fw-bold px-4" <?= empty($list_kelas) ? 'disabled' : ''; ?>><i class="fas fa-save me-2"></i>Simpan Data Guru</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL IMPORT EXCEL .XLSX -->
<div class="modal fade" id="modalImport" tabindex="-1">
    <div class="modal-dialog">
        <form action="" method="POST" enctype="multipart/form-data" class="modal-content shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-file-excel me-2"></i>Import Data Guru (.xlsx)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white py-4">
                <div class="text-center mb-3">
                    <i class="fas fa-file-excel text-success mb-2" style="font-size: 3rem;"></i>
                    <h6 class="fw-bold">Upload File Excel (Khusus .xlsx)</h6>
                    <a href="template_guru.xlsx" download class="btn btn-sm btn-outline-success fw-bold rounded-pill mt-3 mb-2 px-4 shadow-sm">
                        <i class="fas fa-download me-1"></i> Unduh Format Template
                    </a>
                </div>
                <hr>
                <input type="file" name="file_excel" class="form-control mb-3 border-success" accept=".xlsx" required>
                
                <div class="alert alert-info text-start small mb-3 border-0 shadow-sm">
                    <strong>Panduan Pengisian Kolom (Sheet 1):</strong><br>
                    <table class="table table-sm table-bordered mt-2 bg-white text-center">
                        <tr><th>A</th><th>B</th><th>C</th><th>D</th><th>E</th></tr>
                        <tr><td>Nama</td><td>Mapel</td><td>Kelas Diajar</td><td>Username</td><td>Password</td></tr>
                    </table>
                </div>

                <!-- DAFTAR MASTER KELAS SEBAGAI PANDUAN COPY PASTE -->
                <div class="alert alert-warning text-start small mb-0 border-0 shadow-sm">
                    <strong class="text-dark"><i class="fas fa-exclamation-triangle me-1"></i>PENTING:</strong> Sistem merekomendasikan penulisan kelas sesuai dengan daftar Master Kelas di bawah ini. Silakan <em>copy-paste</em> teks berikut ke <strong>kolom C</strong> Excel Anda (pisahkan dengan koma jika lebih dari satu, contoh: <strong>VII-A, VII-B</strong>):<br>
                    <div class="mt-2 fw-bold text-primary" style="word-wrap: break-word;">
                        <?php 
                        if(!empty($list_kelas)) {
                            echo implode(', ', $list_kelas);
                        } else {
                            echo "<span class='text-danger'>Belum ada Master Kelas yang dibuat.</span>";
                        }
                        ?>
                    </div>
                </div>

            </div>
            <div class="modal-footer bg-light">
                <button type="submit" name="import_guru" class="btn btn-success fw-bold w-100" <?= empty($list_kelas) ? 'disabled' : ''; ?>><i class="fas fa-cloud-upload-alt me-2"></i>Mulai Import Excel</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>