
<?php

// ======================================
// KONFIGURASI KONEKSI DATABASE
// ======================================

$server       = "localhost";
$user         = "root";
$password     = "12345";
$nama_database = "pendaftaran_siswa";

// Membuat koneksi ke database
$db = mysqli_connect($server, $user, $password, $nama_database);

// Memeriksa koneksi database
if (!$db) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

?>
