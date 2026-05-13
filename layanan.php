<?php
// layanan.php (di luar folder / akses Publik)
require 'config/koneksi.php';

// Mengambil data dan mengelompokkannya berdasarkan kategori
$query = mysqli_query($koneksi, "SELECT * FROM layanan ORDER BY kategori ASC, nama_petugas ASC");
$data_layanan = ['Executive Class' => [], 'Layanan BK' => [], 'Layanan Pembelajaran' => []];

while($row = mysqli_fetch_assoc($query)){
    $data_layanan[$row['kategori']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan - Executive Class SMP PGRI 5 Denpasar</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome untuk Logo WhatsApp -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        <div class="text-center mb-5">
            <h2 class="fw-bold">Pusat Layanan Informasi</h2>
            <p class="text-muted fst-italic">"Disiplin, Berbudaya, Berprestasi"</p>
        </div>
        
        <div class="row justify-content-center">
            <?php foreach($data_layanan as $kategori => $petugas_list): ?>
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm h-100 border-0 border-top border-success border-4">
                    <div class="card-header bg-white text-center fw-bold py-3">
                        <h5 class="mb-0 text-success"><?= $kategori; ?></h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if(count($petugas_list) > 0): ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach($petugas_list as $petugas): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                                    <div class="d-flex align-items-center">
                                        <!-- Menampilkan Foto Avatar Guru -->
                                        <?php if(!empty($petugas['gambar'])): ?>
                                            <img src="<?= $petugas['gambar']; ?>" alt="Foto" width="45" height="45" class="rounded-circle me-3 shadow-sm" style="object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-secondary rounded-circle me-3" style="width:45px; height:45px;"></div>
                                        <?php endif; ?>
                                        
                                        <div>
                                            <strong class="d-block text-dark"><?= htmlspecialchars($petugas['nama_petugas']); ?></strong>
                                        </div>
                                    </div>
                                    
                                    <!-- Tombol Pemicu Modal WhatsApp -->
                                    <button type="button" 
                                            class="btn btn-success btn-sm rounded-pill px-3 shadow-sm fs-6" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalWhatsApp"
                                            data-nama="<?= htmlspecialchars($petugas['nama_petugas']); ?>"
                                            data-kategori="<?= htmlspecialchars($kategori); ?>"
                                            data-nomor="<?= $petugas['no_whatsapp']; ?>">
                                        <i class="fab fa-whatsapp fs-5"></i>
                                    </button>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-center text-muted mt-4"><small>Belum ada petugas terdaftar.</small></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal Form Pre-WhatsApp -->
    <div class="modal fade" id="modalWhatsApp" tabindex="-1" aria-labelledby="modalWhatsAppLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold" id="modalWhatsAppLabel">
                        <i class="fab fa-whatsapp me-2"></i>Hubungi Petugas
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <!-- Form ini tidak dikirim ke PHP, melainkan diproses oleh JavaScript -->
                <form id="formPreWA">
                    <div class="modal-body">
                        <div class="alert alert-light border-success text-success small mb-4">
                            Silakan lengkapi data berikut agar petugas kami dapat membantu Anda dengan lebih baik.
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Siswa <span class="text-danger">*</span></label>
                            <input type="text" id="wa_nama_siswa" class="form-control" placeholder="Masukkan nama lengkap siswa" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Orang Tua / Wali <span class="text-danger">*</span></label>
                            <input type="text" id="wa_nama_ortu" class="form-control" placeholder="Masukkan nama orang tua/wali" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Kelas <span class="text-danger">*</span></label>
                            <input type="text" id="wa_kelas" class="form-control" placeholder="Contoh: VII-A" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Deskripsi Pertanyaan <span class="text-danger">*</span></label>
                            <textarea id="wa_deskripsi" class="form-control" rows="4" placeholder="Tuliskan pertanyaan atau keperluan Anda di sini..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success fw-bold"><i class="fas fa-paper-plane me-2"></i>Kirim Pesan via WA</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Script JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalWhatsApp = document.getElementById('modalWhatsApp');
        const formPreWA = document.getElementById('formPreWA');
        
        // Variabel penampung data target guru
        let targetNomor = '';
        let targetNama = '';
        let targetKategori = '';

        // Saat modal akan ditampilkan (diklik dari salah satu tombol guru)
        modalWhatsApp.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            
            // Ambil data atribut dari tombol yang diklik
            targetNomor = button.getAttribute('data-nomor');
            targetNama = button.getAttribute('data-nama');
            targetKategori = button.getAttribute('data-kategori');

            // Ubah judul modal sesuai nama guru
            const modalTitle = modalWhatsApp.querySelector('.modal-title');
            modalTitle.innerHTML = '<i class="fab fa-whatsapp me-2"></i>Kirim Pesan ke ' + targetNama;
        });

        // Saat form disubmit
        formPreWA.addEventListener('submit', function (e) {
            e.preventDefault(); // Mencegah reload halaman

            // Ambil nilai dari inputan user
            const namaSiswa = document.getElementById('wa_nama_siswa').value.trim();
            const namaOrtu = document.getElementById('wa_nama_ortu').value.trim();
            const kelas = document.getElementById('wa_kelas').value.trim();
            const deskripsi = document.getElementById('wa_deskripsi').value.trim();

            // Menyusun format template pesan WhatsApp
            let pesanWA = "Om Swastyastu Bapak/Ibu *" + targetNama + "*,\n";
            pesanWA += "Saya ingin mendapatkan informasi mengenai layanan *" + targetKategori + "*.\n\n";
            pesanWA += "Berikut adalah data diri saya:\n";
            pesanWA += "👤 *Nama Siswa:* " + namaSiswa + "\n";
            pesanWA += "👨‍👩‍👦 *Nama Orang Tua/Wali:* " + namaOrtu + "\n";
            pesanWA += "🏫 *Kelas:* " + kelas + "\n\n";
            pesanWA += "💬 *Deskripsi Pertanyaan/Keperluan:*\n";
            pesanWA += deskripsi + "\n\n";
            pesanWA += "Mohon petunjuk dan arahannya. Terima kasih.";

            // Merakit URL API WhatsApp (encodeURIComponent memastikan spasi dan enter terbaca benar di WA)
            const waURL = "https://wa.me/" + targetNomor + "?text=" + encodeURIComponent(pesanWA);

            // Buka WhatsApp di tab baru
            window.open(waURL, '_blank');

            // Sembunyikan modal dan reset isi form setelah terkirim
            const modalInstance = bootstrap.Modal.getInstance(modalWhatsApp);
            modalInstance.hide();
            formPreWA.reset();
        });
    });
    </script>
</body>
</html>