-- FUNTrip - basis data MariaDB / MySQL
-- Cukup impor file ini 1 kali lewat phpMyAdmin (tab Import) atau: mysql -u root -p < schema.sql
-- Aman dijalankan baik pada database baru maupun database lama (data pesanan tidak terhapus).

CREATE DATABASE IF NOT EXISTS funtrip
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE funtrip;

CREATE TABLE IF NOT EXISTS paket_wisata (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama               VARCHAR(100) NOT NULL,
    lokasi             VARCHAR(50)  NOT NULL,
    label              VARCHAR(30)  NOT NULL,
    deskripsi          TEXT         NOT NULL,
    gambar             VARCHAR(100) NOT NULL,
    youtube_url        VARCHAR(255) NULL,
    harga_penginapan   INT UNSIGNED NOT NULL DEFAULT 0,
    harga_transportasi INT UNSIGNED NOT NULL DEFAULT 0,
    harga_makanan      INT UNSIGNED NOT NULL DEFAULT 0,
    urutan             SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    aktif              TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- Migrasi otomatis bila tabel paket_wisata sudah dibuat dari versi lama tanpa kolom harga
SET @db_name = DATABASE();

SET @sql = IF(
    EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'paket_wisata' AND COLUMN_NAME = 'harga_penginapan'
    ),
    'SELECT 1',
    'ALTER TABLE paket_wisata ADD COLUMN harga_penginapan INT UNSIGNED NOT NULL DEFAULT 0 AFTER youtube_url'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'paket_wisata' AND COLUMN_NAME = 'harga_transportasi'
    ),
    'SELECT 1',
    'ALTER TABLE paket_wisata ADD COLUMN harga_transportasi INT UNSIGNED NOT NULL DEFAULT 0 AFTER harga_penginapan'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'paket_wisata' AND COLUMN_NAME = 'harga_makanan'
    ),
    'SELECT 1',
    'ALTER TABLE paket_wisata ADD COLUMN harga_makanan INT UNSIGNED NOT NULL DEFAULT 0 AFTER harga_transportasi'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS pesanan (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    paket_id       INT UNSIGNED NULL,
    nama_pemesan   VARCHAR(100) NOT NULL,
    no_hp          VARCHAR(20)  NOT NULL,
    tanggal_pesan  DATE         NOT NULL,
    jumlah_hari    SMALLINT UNSIGNED NOT NULL,
    jumlah_peserta SMALLINT UNSIGNED NOT NULL,
    penginapan     TINYINT(1)   NOT NULL DEFAULT 0,
    transportasi   TINYINT(1)   NOT NULL DEFAULT 0,
    makanan        TINYINT(1)   NOT NULL DEFAULT 0,
    harga_paket    INT UNSIGNED NOT NULL,
    total_tagihan  BIGINT UNSIGNED NOT NULL,
    dibuat_pada    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pesanan_paket (paket_id),
    CONSTRAINT fk_pesanan_paket FOREIGN KEY (paket_id)
        REFERENCES paket_wisata (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Data awal paket wisata (tidak duplikat bila diimpor ulang)
INSERT INTO paket_wisata (
    nama, lokasi, label, deskripsi, gambar, youtube_url,
    harga_penginapan, harga_transportasi, harga_makanan, urutan
)
SELECT * FROM (
    SELECT 'Gunung Tampomas' AS nama,
           'JAWA BARAT' AS lokasi,
           'ONE DAY TRIP' AS label,
           'Gunung Tampomas merupakan gunung berapi yang terletak di Kabupaten Sumedang, Jawa Barat. Gunung ini memiliki ketinggian sekitar 1.684 MDPL.' AS deskripsi,
           'tampomas.jpg' AS gambar,
           CAST(NULL AS CHAR(255)) AS youtube_url,
           75000 AS harga_penginapan,
           125000 AS harga_transportasi,
           50000 AS harga_makanan,
           1 AS urutan
    UNION ALL
    SELECT 'Gunung Cikuray - Pemancar', 'JAWA BARAT', 'ONE DAY TRIP',
           'Puncaknya sangat populer karena menyajikan panorama sunrise yang ikonik serta hamparan lautan awan yang luas dan dramatis dari ketinggian.',
           'cikuray.webp', CAST(NULL AS CHAR(255)), 100000, 165000, 85000, 2
    UNION ALL
    SELECT 'Gunung Ciremai - Apuy', 'JAWA BARAT', 'ONE DAY TRIP',
           'Menjelang area atas atau sebelum puncak, pendaki akan disuguhi pemandangan khas berupa tumbuhnya bunga edelweiss.',
           'apuy.jpg', CAST(NULL AS CHAR(255)), 115000, 185000, 100000, 3
    UNION ALL
    SELECT 'Gunung Ciremai - Sadarehe', 'JAWA BARAT', '2D1N - CAMP',
           'Padang savana luas dan hamparan bunga edelweis.',
           'sadarehe.jpg', CAST(NULL AS CHAR(255)), 250000, 380000, 220000, 4
) AS data_awal
WHERE NOT EXISTS (
    SELECT 1 FROM paket_wisata p WHERE p.nama = data_awal.nama
);

-- Pastikan label dan harga paket mengikuti referensi open trip terbaru (dihitung per orang, bukan per hari).
-- Catatan: 2D1N = 2 hari 1 malam (camp), tetap dihitung 1 paket per orang.
UPDATE paket_wisata SET harga_penginapan =  75000, harga_transportasi = 125000, harga_makanan =  50000 WHERE nama = 'Gunung Tampomas';
UPDATE paket_wisata SET harga_penginapan = 100000, harga_transportasi = 165000, harga_makanan =  85000 WHERE nama = 'Gunung Cikuray - Pemancar';
UPDATE paket_wisata SET harga_penginapan = 115000, harga_transportasi = 185000, harga_makanan = 100000 WHERE nama = 'Gunung Ciremai - Apuy';
UPDATE paket_wisata SET label = '2D1N - CAMP', harga_penginapan = 250000, harga_transportasi = 380000, harga_makanan = 220000 WHERE nama = 'Gunung Ciremai - Sadarehe';

-- Mengisi video promosi (tempel tautan YouTube asli), contoh:
-- UPDATE paket_wisata SET youtube_url = 'https://www.youtube.com/watch?v=XXXXXXXXXXX' WHERE id = 1;
