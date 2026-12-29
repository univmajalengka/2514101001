<?php
/** @var string $judul    judul halaman */
/** @var string $halaman  beranda | pemesanan | pesanan */
$halaman = $halaman ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> | FUNTrip</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="logo" href="index.php">FUN<span>Trip</span></a>
    <nav>
        <a href="index.php"<?= $halaman === 'beranda' ? ' class="active"' : '' ?>>Beranda</a>
        <a href="index.php#paket">Daftar Paket Wisata</a>
        <a href="pesanan.php"<?= $halaman === 'pesanan' ? ' class="active"' : '' ?>>Modifikasi Pesanan</a>
    </nav>
    <a class="btn btn-small" href="pemesanan.php">Booking</a>
</header>
