<?php
// guru/nilai.php
session_start();
require '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$nama_guru = $_SESSION['nama_lengkap'];
$pesan = '';

// Fungsi konversi tanggal Excel ke format Database (YYYY-MM-DD)
function excel_to_date($date_val) {
    if (is_numeric($date_val)) {
        // Jika Excel mengirimkan angka serial (misal 45123)
        $unix_date = ($date_val - 25569) * 86400;
        return date("Y-m-d", $unix_date);
    } else {
        // Jika Excel mengirimkan teks, kita coba ubah formatnya
        $timestamp = strtotime(str_replace('/', '-', $date_val));
        return $timestamp ? date("Y-m-d", $timestamp) : date("Y-m-d");
    }
}

// 1. DATA GURU & KELAS
$q_guru = mysqli_query($koneksi, "SELECT mata_pelajaran, kelas_diajar FROM users WHERE id_user='$id_user'");
$data_guru = mysqli_fetch_assoc($q_guru);
$mapel_otomatis = trim($data_guru['mata_pelajaran']);

$kelas_array = !empty($data_guru['kelas_diajar']) && $data_guru['kelas_diajar'] != '-' ? explode(', ', $data_guru['kelas_diajar']) : [];

// 2. AUTO-PATCH: Pastikan kolom tanggal_penilaian ada
mysqli_query($koneksi, "ALTER TABLE nilai_siswa ADD COLUMN IF NOT EXISTS tanggal_penilaian DATE NULL AFTER jenis_nilai");

// 3. LOGIKA DOWNLOAD TEMPLATE (CSV)
if (isset($_GET['download_template'])) {
    $kls = mysqli_real_escape_string($koneksi, $_GET['download_template']);
    $filename = "Template_Nilai_" . $kls . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['No Absen', 'NISN', 'Nama Siswa', 'Kelas', 'Formatif', 'Sumatif', 'Project', 'Unjuk Kerja', 'Tanggal Penilaian (YYYY-MM-DD)']);
    $q_siswa = mysqli_query($koneksi, "SELECT no_absen, nisn, nama_siswa, kelas FROM siswa WHERE kelas='$kls' ORDER BY no_absen ASC");
    while($s = mysqli_fetch_assoc($q_siswa)) {
        fputcsv($output, [$s['no_absen'], $s['nisn'], $s['nama_siswa'], $s['kelas'], '', '', '', '', date('Y-m-d')]);
    }
    fclose($output);
    exit;
}

// 4. LOGIKA IMPORT EXCEL (.xlsx)
if (isset($_POST['import_nilai'])) {
    $file_tmp = $_FILES['file_excel']['tmp_name'];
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
            $is_header = true; $count = 0;
            foreach ($xml->sheetData->row as $row) {
                if ($is_header) { $is_header = false; continue; }
                $cells = [];
                foreach ($row->c as $c) {
                    $r = (string)$c['r']; $col = preg_replace('/[0-9]/', '', $r); $val = (string)$c->v;
                    if (isset($c['t']) && (string)$c['t'] == 's') { $val = $strings[(int)$val]; }
                    $cells[$col] = $val;
                }
                
                $nisn = mysqli_real_escape_string($koneksi, $cells['B'] ?? '');
                $kls_import = mysqli_real_escape_string($koneksi, $cells['D'] ?? '');
                
                // MENGGUNAKAN FUNGSI KONVERSI TANGGAL
                $tgl_raw = $cells['I'] ?? date('Y-m-d');
                $tgl_file = excel_to_date($tgl_raw);
                
                $data_nilai = [
                    'Formatif' => (int)($cells['E'] ?? 0),
                    'Sumatif' => (int)($cells['F'] ?? 0),
                    'Project' => (int)($cells['G'] ?? 0),
                    'Unjuk Kerja' => (int)($cells['H'] ?? 0)
                ];

                foreach ($data_nilai as $jenis => $skor) {
                    if (!empty($nisn)) {
                        $cek = mysqli_query($koneksi, "SELECT id_nilai FROM nilai_siswa WHERE nisn='$nisn' AND mata_pelajaran='$mapel_otomatis' AND jenis_nilai='$jenis'");
                        if (mysqli_num_rows($cek) > 0) {
                            mysqli_query($koneksi, "UPDATE nilai_siswa SET nilai='$skor', tanggal_penilaian='$tgl_file', id_user='$id_user' WHERE nisn='$nisn' AND mata_pelajaran='$mapel_otomatis' AND jenis_nilai='$jenis'");
                        } else {
                            mysqli_query($koneksi, "INSERT INTO nilai_siswa (nisn, mata_pelajaran, kelas, jenis_nilai, tanggal_penilaian, nilai, id_user) VALUES ('$nisn', '$mapel_otomatis', '$kls_import', '$jenis', '$tgl_file', '$skor', '$id_user')");
                        }
                    }
                }
                $count++;
            }
            $pesan = "<div class='alert alert-success fw-bold'>Sukses! Nilai $count siswa berhasil di-import.</div>";
        }
        $zip->close();
    }
}

// 5. LOGIKA SIMPAN MANUAL
if (isset($_POST['simpan_nilai_massal'])) {
    $kelas_terpilih = mysqli_real_escape_string($koneksi, $_POST['kelas_terpilih']);
    $jenis_nilai = mysqli_real_escape_string($koneksi, $_POST['jenis_nilai']);
    $tgl_input = mysqli_real_escape_string($koneksi, $_POST['tanggal_penilaian']);
    foreach ($_POST['nilai'] as $nisn_siswa => $angka_nilai) {
        if ($angka_nilai !== '') {
            $nisn = mysqli_real_escape_string($koneksi, $nisn_siswa);
            $nilai = (int)$angka_nilai;
            $cek = mysqli_query($koneksi, "SELECT id_nilai FROM nilai_siswa WHERE nisn='$nisn' AND mata_pelajaran='$mapel_otomatis' AND jenis_nilai='$jenis_nilai'");
            if (mysqli_num_rows($cek) > 0) {
                mysqli_query($koneksi, "UPDATE nilai_siswa SET nilai='$nilai', tanggal_penilaian='$tgl_input', id_user='$id_user' WHERE nisn='$nisn' AND mata_pelajaran='$mapel_otomatis' AND jenis_nilai='$jenis_nilai'");
            } else {
                mysqli_query($koneksi, "INSERT INTO nilai_siswa (nisn, mata_pelajaran, kelas, jenis_nilai, tanggal_penilaian, nilai, id_user) VALUES ('$nisn', '$mapel_otomatis', '$kelas_terpilih', '$jenis_nilai', '$tgl_input', '$nilai', '$id_user')");
            }
        }
    }
    $pesan = "<div class='alert alert-success fw-bold'>Nilai berhasil disimpan!</div>";
}

$filter_kelas = $_GET['kelas'] ?? '';
$filter_jenis = $_GET['jenis_nilai'] ?? '';
$filter_tgl = $_GET['tanggal_penilaian'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Nilai - Dashboard Guru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary mb-4 shadow-sm"><div class="container-fluid"><a class="navbar-brand fw-bold" href="index.php">← Dashboard</a></div></nav>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h2 class="fw-bold mb-0">Kelola Nilai Siswa</h2><p class="text-primary fw-bold"><?= $mapel_otomatis; ?></p></div>
        <div>
            <?php if($filter_kelas): ?>
                <a href="?download_template=<?= $filter_kelas; ?>" class="btn btn-outline-success fw-bold me-2"><i class="fas fa-download me-1"></i> Template Excel</a>
                <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#modalImport"><i class="fas fa-file-excel me-1"></i> Import Excel</button>
            <?php endif; ?>
        </div>
    </div>
    <?= $pesan; ?>
    <div class="card shadow-sm border-0 mb-4"><div class="card-body">
        <form action="" method="GET" class="row g-3 align-items-end">
            <div class="col-md-3"><label class="form-label fw-bold small">Kelas</label>
                <select name="kelas" class="form-select border-primary fw-bold" required><option value="">-- Pilih --</option>
                <?php foreach($kelas_array as $kls): ?><option value="<?= $kls; ?>" <?= ($filter_kelas == $kls) ? 'selected' : ''; ?>>Kelas <?= $kls; ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label fw-bold small">Jenis Nilai</label>
                <select name="jenis_nilai" class="form-select border-primary fw-bold" required><option value="">-- Pilih --</option>
                <option value="Formatif" <?= ($filter_jenis == 'Formatif') ? 'selected' : ''; ?>>Formatif</option>
                <option value="Sumatif" <?= ($filter_jenis == 'Sumatif') ? 'selected' : ''; ?>>Sumatif</option>
                <option value="Project" <?= ($filter_jenis == 'Project') ? 'selected' : ''; ?>>Project</option>
                <option value="Unjuk Kerja" <?= ($filter_jenis == 'Unjuk Kerja') ? 'selected' : ''; ?>>Unjuk Kerja</option></select></div>
            <div class="col-md-3"><label class="form-label fw-bold small">Tanggal Penilaian</label>
                <input type="date" name="tanggal_penilaian" class="form-control border-primary fw-bold" value="<?= $filter_tgl; ?>" required></div>
            <div class="col-md-3"><button type="submit" class="btn btn-primary fw-bold w-100"><i class="fas fa-search me-2"></i>Tampilkan</button></div>
        </form>
    </div></div>
    <?php if($filter_kelas && $filter_jenis): ?>
    <div class="card shadow-sm border-0 border-top border-primary border-4">
        <form action="" method="POST">
            <input type="hidden" name="kelas_terpilih" value="<?= $filter_kelas; ?>"><input type="hidden" name="jenis_nilai" value="<?= $filter_jenis; ?>"><input type="hidden" name="tanggal_penilaian" value="<?= $filter_tgl; ?>">
            <div class="table-responsive"><table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-dark"><tr><th class="text-center" width="10%">Absen</th><th width="15%">NISN</th><th>Nama Siswa</th><th class="text-center bg-primary" width="15%">Nilai</th></tr></thead>
                <tbody>
                    <?php $q_s = mysqli_query($koneksi, "SELECT nisn, nama_siswa, no_absen FROM siswa WHERE kelas='$filter_kelas' ORDER BY no_absen ASC");
                    while($s = mysqli_fetch_assoc($q_s)):
                        $n_nisn = $s['nisn'];
                        $q_n = mysqli_query($koneksi, "SELECT nilai FROM nilai_siswa WHERE nisn='$n_nisn' AND mata_pelajaran='$mapel_otomatis' AND jenis_nilai='$filter_jenis'");
                        $dn = mysqli_fetch_assoc($q_n); ?>
                    <tr><td class="text-center fw-bold"><?= $s['no_absen']; ?></td><td><?= $s['nisn']; ?></td><td class="fw-bold"><?= $s['nama_siswa']; ?></td><td><input type="number" name="nilai[<?= $n_nisn; ?>]" class="form-control text-center fw-bold border-primary" value="<?= $dn['nilai'] ?? ''; ?>" min="0" max="100"></td></tr>
                    <?php endwhile; ?>
                </tbody>
            </table></div>
            <div class="p-3 bg-light text-end"><button type="submit" name="simpan_nilai_massal" class="btn btn-primary fw-bold px-5">Simpan Semua Nilai</button></div>
        </form>
    </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="modalImport" tabindex="-1"><div class="modal-dialog"><form action="" method="POST" enctype="multipart/form-data" class="modal-content">
    <div class="modal-header bg-success text-white"><h5 class="modal-title fw-bold">Import Nilai Excel (.xlsx)</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p class="small text-muted">Pastikan kolom 'I' berisi tanggal ujian (YYYY-MM-DD).</p><label class="form-label fw-bold">Pilih File</label><input type="file" name="file_excel" class="form-control border-success" accept=".xlsx" required></div>
    <div class="modal-footer"><button type="submit" name="import_nilai" class="btn btn-success fw-bold w-100">Mulai Import</button></div>
</form></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>