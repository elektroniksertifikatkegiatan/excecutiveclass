<?php
// login.php (Akses Publik / Root)
session_start();
require 'config/koneksi.php';

// AUTO-PATCH: Memperlebar kapasitas kolom password agar enkripsi tingkat tinggi (Bcrypt) tidak terpotong
mysqli_query($koneksi, "ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL");

// Jika sudah login, langsung tendang ke dashboard masing-masing
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') header("Location: admin/index.php");
    else if ($_SESSION['role'] == 'guru') header("Location: guru/index.php");
    exit;
}

$error = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password_input = $_POST['password'];

    // Cari user berdasarkan username saja terlebih dahulu
    $cek_user = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username'");

    if (mysqli_num_rows($cek_user) === 1) {
        $row = mysqli_fetch_assoc($cek_user);
        
        // LOGIKA CERDAS: Cek Password Enkripsi Baru (password_verify) ATAU Password Text Lama
        if (password_verify($password_input, $row['password']) || $row['password'] == $password_input || $row['password'] == md5($password_input)) {
            
            // Jika user berhasil login pakai password lama, sistem diam-diam akan meng-upgrade passwordnya ke format Enkripsi Baru!
            if (!password_verify($password_input, $row['password'])) {
                $new_hash = password_hash($password_input, PASSWORD_DEFAULT);
                $id_user = $row['id_user'];
                mysqli_query($koneksi, "UPDATE users SET password='$new_hash' WHERE id_user='$id_user'");
            }

            // Set Sesi Login (Session)
            $_SESSION['id_user'] = $row['id_user'];
            $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];

            // Arahkan sesuai jabatan (role)
            if ($row['role'] == 'admin') {
                header("Location: admin/index.php");
            } else if ($row['role'] == 'guru') {
                header("Location: guru/index.php");
            }
            exit;
        } else {
            $error = 'Password yang Anda masukkan salah!';
        }
    } else {
        $error = 'Username tidak ditemukan terdaftar di sistem!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Executive Class</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0d6efd, #0dcaf0);
            height: 100vh;
            display: flex;
            align-items: center;
        }
        .card-login {
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">
                <div class="card card-login border-0">
                    <div class="card-header bg-white text-center py-4 border-0 rounded-top">
                        <i class="fas fa-user-circle text-primary mb-3" style="font-size: 4rem;"></i>
                        <h4 class="fw-bold text-dark mb-0">Login Sistem</h4>
                        <p class="text-muted small mb-0">Executive Class - SMP PGRI 5 Denpasar</p>
                    </div>
                    <div class="card-body p-4 pt-0">
                        
                        <?php if($error != ''): ?>
                            <div class="alert alert-danger fw-bold text-center small py-2"><i class="fas fa-exclamation-triangle me-2"></i><?= $error; ?></div>
                        <?php endif; ?>

                        <form action="" method="POST">
                            <div class="form-floating mb-3">
                                <input class="form-control fw-bold" id="inputUsername" type="text" name="username" placeholder="Username" required />
                                <label for="inputUsername"><i class="fas fa-user text-primary me-2"></i>Username</label>
                            </div>
                            <div class="form-floating mb-4">
                                <input class="form-control fw-bold" id="inputPassword" type="password" name="password" placeholder="Password" required />
                                <label for="inputPassword"><i class="fas fa-lock text-primary me-2"></i>Password</label>
                            </div>
                            
                            <button type="submit" name="login" class="btn btn-primary btn-lg w-100 fw-bold mb-3 shadow-sm">
                                Masuk ke Dashboard <i class="fas fa-sign-in-alt ms-2"></i>
                            </button>
                            
                            <div class="text-center mt-3">
                                <a class="small text-muted text-decoration-none fw-bold" href="index.php">
                                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda Publik
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>