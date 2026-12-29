# FUNTrip - Aplikasi Pemesanan Paket Wisata

Aplikasi web sederhana (HTML, CSS, JavaScript, PHP, MariaDB) untuk mengelola paket wisata dan pemesanannya.

## Menjalankan (XAMPP)

1. Salin folder ini ke `C:\xampp\htdocs\funtrip`.
2. Nyalakan **Apache** dan **MySQL (MariaDB)** di XAMPP Control Panel.
3. Buka phpMyAdmin, tab **Import**, pilih `schema.sql`, klik **Go**.
4. Kalau user/password MariaDB bukan `root` tanpa password, ubah di `includes/config.php`.
5. Buka `http://localhost/funtrip/`.

## Halaman

| File | Fungsi |
|---|---|
| `index.php` | Beranda: header, menu, daftar paket (gambar, deskripsi, video YouTube) |
| `pemesanan.php` | Form pemesanan (Simpan / Hitung / Reset) dan form edit (`?id=`) |
| `pesanan.php` | Modifikasi Pesanan: daftar, Edit, Delete dengan konfirmasi |
| `schema.sql` | Struktur tabel `paket_wisata` dan `pesanan` beserta data awal |
