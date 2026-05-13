<?php
// admin/siswa.php
session_start();
require '../config/koneksi.php';

// Proteksi halaman admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = '';

// MENGAMBIL DATA DARI MASTER KELAS
$q_master_kelas = mysqli_query($koneksi, "SELECT nama_kelas FROM master_kelas ORDER BY nama_kelas ASC");
$list_master_kelas = [];
while($row = mysqli_fetch_assoc($q_master_kelas)){
    $list_master_kelas[] = strtoupper(trim($row['nama_kelas']));
}

// LOGIKA IMPORT EXCEL (.xlsx) SISWA DENGAN VALIDASI KETAT
if (isset($_POST['import_siswa'])) {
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
                    
                    // PENYESUAIAN URUTAN KOLOM EXCEL (A=No Absen, B=NISN, C=Nama, D=Kelas)
                    $no_absen = isset($cells['A']) ? mysqli_real_escape_string($koneksi, trim($cells['A'])) : '';
                    $nisn = isset($cells['B']) ? mysqli_real_escape_string($koneksi, trim($cells['B'])) : '';
                    $nama = isset($cells['C']) ? mysqli_real_escape_string($koneksi, trim($cells['C'])) : '';
                    $kelas = isset($cells['D']) ? mysqli_real_escape_string($koneksi, strtoupper(trim($cells['D']))) : '';

                    // VALIDASI: Hanya simpan jika NISN, Nama tidak kosong, DAN Kelas terdaftar di Master Kelas!
                    if (!empty($nisn) && !empty($nama) && in_array($kelas, $list_master_kelas)) {
                        $cek = mysqli_query($koneksi, "SELECT nisn FROM siswa WHERE nisn='$nisn'");
                        if(mysqli_num_rows($cek) == 0){
                            mysqli_query($koneksi, "INSERT INTO siswa (nisn, nama_siswa, kelas, no_absen) VALUES ('$nisn', '$nama', '$kelas', '$no_absen')");
                            $sukses++;
                        } else {
                            $gagal++; // Gagal karena NISN ganda
                        }
                    } else {
                        $gagal++; // Gagal karena data kosong atau Kelas TIDAK ADA di Master Kelas
                    }
                }
                $pesan = "<div class='alert alert-success fw-bold shadow-sm'><i class='fas fa-check-circle me-2'></i>Import selesai! $sukses siswa masuk, $gagal dilewati (NISN ganda/kosong, atau Kelas tidak cocok dengan Master Kelas).</div>";
            } else {
                $pesan = "<div class='alert alert-danger fw-bold'>Gagal membaca Sheet 1 pada Excel.</div>";
            }
            $zip->close();
        } else {
            $pesan = "<div class='alert alert-danger fw-bold'>File Excel rusak.</div>";
        }
    } else {
        $pesan = "<div class='alert alert-danger fw-bold'>Gunakan format .xlsx!</div>";
    }
}

// LOGIKA TAMBAH SISWA
if (isset($_POST['tambah_siswa'])) {
    $nisn = mysqli_real_escape_string($koneksi, trim($_POST['nisn']));
    $nama = mysqli_real_escape_string($koneksi, trim($_POST['nama_siswa']));
    $kelas = mysqli_real_escape_string($koneksi, trim($_POST['kelas']));
    $no_absen = mysqli_real_escape_string($koneksi, trim($_POST['no_absen']));

    $cek = mysqli_query($koneksi, "SELECT nisn FROM siswa WHERE nisn='$nisn'");
    if(mysqli_num_rows($cek) > 0){
        $pesan = "<div class='alert alert-danger fw-bold'>Gagal! NISN '$nisn' sudah terdaftar.</div>";
    } else {
        mysqli_query($koneksi, "INSERT INTO siswa (nisn, nama_siswa, kelas, no_absen) VALUES ('$nisn', '$nama', '$kelas', '$no_absen')");
        $pesan = "<div class='alert alert-success fw-bold'>Data Siswa berhasil ditambahkan!</div>";
    }
}

// LOGIKA EDIT SISWA
if (isset($_POST['edit_siswa'])) {
    $id_siswa = mysqli_real_escape_string($koneksi, $_POST['id_siswa']);
    $nisn = mysqli_real_escape_string($koneksi, trim($_POST['nisn']));
    $nama = mysqli_real_escape_string($koneksi, trim($_POST['nama_siswa']));
    $kelas = mysqli_real_escape_string($koneksi, trim($_POST['kelas']));
    $no_absen = mysqli_real_escape_string($koneksi, trim($_POST['no_absen']));

    mysqli_query($koneksi, "UPDATE siswa SET nisn='$nisn', nama_siswa='$nama', kelas='$kelas', no_absen='$no_absen' WHERE id_siswa='$id_siswa'");
    $pesan = "<div class='alert alert-success fw-bold'>Data Siswa berhasil diperbarui!</div>";
}

// LOGIKA HAPUS SISWA
if (isset($_GET['hapus'])) {
    $id_siswa = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM siswa WHERE id_siswa='$id_siswa'");
    $pesan = "<div class='alert alert-success fw-bold'>Data Siswa berhasil dihapus!</div>";
}

// Filter Tampilan Berdasarkan Kelas
$filter_kelas = isset($_GET['filter_kelas']) ? mysqli_real_escape_string($koneksi, $_GET['filter_kelas']) : '';
if($filter_kelas != '') {
    $query_siswa = mysqli_query($koneksi, "SELECT * FROM siswa WHERE kelas='$filter_kelas' ORDER BY no_absen ASC");
} else {
    $query_siswa = mysqli_query($koneksi, "SELECT * FROM siswa ORDER BY kelas ASC, no_absen ASC LIMIT 100");
}

$modals_html = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Siswa - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid"><a class="navbar-brand fw-bold" href="index.php">&larr; Kembali ke Dashboard</a></div>
</nav>

<div class="container-fluid px-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark"><i class="fas fa-users text-success me-2"></i>Manajemen Data Siswa</h3>
        <div>
            <button class="btn btn-success fw-bold shadow-sm me-2" data-bs-toggle="modal" data-bs-target="#modalImport">
                <i class="fas fa-file-excel me-1"></i> Import Excel
            </button>
            <button class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="fas fa-plus-circle me-1"></i> Tambah Siswa Baru
            </button>
        </div>
    </div>

    <?= $pesan; ?>

    <!-- Filter Kelas -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-body">
            <form action="" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold text-muted">Filter Berdasarkan Master Kelas</label>
                    <select name="filter_kelas" class="form-select border-success">
                        <option value="">-- Tampilkan Semua (Maks 100) --</option>
                        <?php foreach($list_master_kelas as $mk): ?>
                            <option value="<?= $mk; ?>" <?= ($filter_kelas == $mk) ? 'selected' : ''; ?>><?= $mk; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100 fw-bold"><i class="fas fa-filter me-2"></i>Filter Data</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 border-top border-success border-4">
        <div class="card-body p-0 table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" width="5%">No. Absen</th>
                        <th width="15%">NISN</th>
                        <th width="35%">Nama Lengkap Siswa</th>
                        <th width="15%">Kelas</th>
                        <th class="text-center" width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($query_siswa)): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= $row['no_absen']; ?></td>
                        <td><?= htmlspecialchars($row['nisn']); ?></td>
                        <td><strong><?= htmlspecialchars($row['nama_siswa']); ?></strong></td>
                        <td><span class="badge bg-success fs-6"><?= htmlspecialchars($row['kelas']); ?></span></td>
                        <td class="text-center">
                            <button class="btn btn-warning btn-sm fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_siswa']; ?>"><i class="fas fa-edit"></i> Edit</button>
                            <a href="?hapus=<?= $row['id_siswa']; ?>" class="btn btn-danger btn-sm fw-bold" onclick="return confirm('Yakin ingin menghapus siswa ini?')"><i class="fas fa-trash"></i> Hapus</a>
                        </td>
                    </tr>

                    <?php ob_start(); ?>
                    <!-- MODAL EDIT SISWA -->
                    <div class="modal fade" id="modalEdit<?= $row['id_siswa']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form action="" method="POST" class="modal-content shadow-lg">
                                <div class="modal-header bg-warning text-dark">
                                    <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Data Siswa</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body bg-white">
                                    <input type="hidden" name="id_siswa" value="<?= $row['id_siswa']; ?>">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">NISN</label>
                                        <input type="text" name="nisn" class="form-control" value="<?= htmlspecialchars($row['nisn']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Nama Lengkap Siswa</label>
                                        <input type="text" name="nama_siswa" class="form-control" value="<?= htmlspecialchars($row['nama_siswa']); ?>" required>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold text-primary">Pilih Master Kelas</label>
                                            <select name="kelas" class="form-select border-primary" required>
                                                <?php foreach($list_master_kelas as $mk): ?>
                                                    <option value="<?= $mk; ?>" <?= ($row['kelas'] == $mk) ? 'selected' : ''; ?>><?= $mk; ?></option>
                                                <?php endforeach; ?>
                                                <?php if(empty($list_master_kelas)) echo "<option value=''>Master Kelas Kosong!</option>"; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">No. Urut Absen</label>
                                            <input type="number" name="no_absen" class="form-control" value="<?= $row['no_absen']; ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light">
                                    <button type="submit" name="edit_siswa" class="btn btn-warning fw-bold text-dark w-100"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php $modals_html .= ob_get_clean(); ?>

                    <?php endwhile; ?>
                    
                    <?php if(mysqli_num_rows($query_siswa) == 0): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">Data Siswa belum tersedia di kelas ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals_html; ?>

<!-- MODAL TAMBAH SISWA -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form action="" method="POST" class="modal-content shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>Tambah Siswa Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white">
                <div class="mb-3">
                    <label class="form-label fw-bold">NISN</label>
                    <input type="text" name="nisn" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Nama Lengkap Siswa</label>
                    <input type="text" name="nama_siswa" class="form-control" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold text-primary">Pilih Master Kelas</label>
                        <select name="kelas" class="form-select border-primary" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach($list_master_kelas as $mk): ?>
                                <option value="<?= $mk; ?>"><?= $mk; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">No. Urut Absen</label>
                        <input type="number" name="no_absen" class="form-control" required>
                    </div>
                </div>
                <?php if(empty($list_master_kelas)): ?>
                    <div class="alert alert-danger small py-2 mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Anda harus membuat Master Data Kelas terlebih dahulu di menu Admin.</div>
                <?php endif; ?>
            </div>
            <div class="modal-footer bg-light">
                <button type="submit" name="tambah_siswa" class="btn btn-primary fw-bold w-100" <?= empty($list_master_kelas) ? 'disabled' : ''; ?>><i class="fas fa-save me-2"></i>Simpan Siswa</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL IMPORT EXCEL .XLSX -->
<div class="modal fade" id="modalImport" tabindex="-1">
    <div class="modal-dialog">
        <form action="" method="POST" enctype="multipart/form-data" class="modal-content shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-file-excel me-2"></i>Import Data Siswa (.xlsx)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white py-4">
                <div class="text-center mb-3">
                    <i class="fas fa-file-excel text-success mb-2" style="font-size: 3rem;"></i>
                    <h6 class="fw-bold">Upload File Excel (Khusus .xlsx)</h6>
                    
                    <!-- TOMBOL UNDUH TEMPLATE SISWA -->
                    <a href="template_siswa.xlsx" download class="btn btn-sm btn-outline-success fw-bold rounded-pill mt-3 mb-2 px-4 shadow-sm">
                        <i class="fas fa-download me-1"></i> Unduh Format Template
                    </a>
                </div>
                <hr>
                <input type="file" name="file_excel" class="form-control mb-3 border-success" accept=".xlsx" required>
                
                <div class="alert alert-info text-start small mb-3 border-0 shadow-sm">
                    <strong>Format Kolom Excel (Sheet 1):</strong><br>
                    <table class="table table-sm table-bordered mt-2 bg-white text-center">
                        <tr><th>A</th><th>B</th><th>C</th><th>D</th></tr>
                        <tr><td>No Absen</td><td>NISN</td><td>Nama Lengkap</td><td>Kelas</td></tr>
                    </table>
                </div>

                <!-- DAFTAR MASTER KELAS SEBAGAI PANDUAN COPY PASTE -->
                <div class="alert alert-warning text-start small mb-0 border-0 shadow-sm">
                    <strong class="text-dark"><i class="fas fa-exclamation-triangle me-1"></i>PENTING:</strong> Sistem hanya menerima nama kelas berikut. Silakan <em>copy-paste</em> teks di bawah ini ke <strong>kolom D</strong> Excel Anda agar tidak gagal saat di-import:<br>
                    <div class="mt-2 fw-bold text-primary" style="word-wrap: break-word;">
                        <?php 
                        if(!empty($list_master_kelas)) {
                            echo implode(', ', $list_master_kelas);
                        } else {
                            echo "<span class='text-danger'>Belum ada Master Kelas yang dibuat.</span>";
                        }
                        ?>
                    </div>
                </div>

            </div>
            <div class="modal-footer bg-light">
                <button type="submit" name="import_siswa" class="btn btn-success fw-bold w-100" <?= empty($list_master_kelas) ? 'disabled' : ''; ?>><i class="fas fa-cloud-upload-alt me-2"></i>Mulai Import Excel</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>