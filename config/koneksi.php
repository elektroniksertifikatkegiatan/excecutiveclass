<?php
// config/koneksi.php
$host     = "localhost";
$user     = "smkx7733_smkpgri4dps"; // Sesuaikan dengan user database Anda
$password = "P6)!5H1OxBa~u5mz";     // Sesuaikan dengan password database Anda
$db       = "smkx7733_executiveclass";

$koneksi = mysqli_connect($host, $user, $password, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>