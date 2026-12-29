
<?php

// Menghubungkan ke database
include("koneksi.php");

// Memeriksa apakah tombol daftar sudah diklik
if (isset($_POST['daftar'])) {

    // Mengambil data dari formulir
    $nama         = $_POST['nama'];
    $alamat       = $_POST['alamat'];
    $jk           = $_POST['jenis_kelamin'];
    $agama        = $_POST['agama'];
    $sekolah      = $_POST['sekolah_asal'];

    // Membuat query untuk menyimpan data
    $sql = "INSERT INTO calon_siswa
            (nama, alamat, jenis_kelamin, agama, sekolah_asal)
            VALUES
            ('$nama', '$alamat', '$jk', '$agama', '$sekolah')";

    // Menjalankan query
    $query = mysqli_query($db, $sql);

    // Memeriksa apakah data berhasil disimpan
    if ($query) {

        // Jika berhasil
        header('Location: index.php?status=sukses');
        exit;

    } else {

        // Jika gagal
        header('Location: index.php?status=gagal');
        exit;

    }

} else {

    // Jika halaman diakses tanpa menekan tombol daftar
    die("Akses dilarang...");

}

?>
