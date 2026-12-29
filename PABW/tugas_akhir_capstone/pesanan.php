<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (($_POST['aksi'] ?? '') === 'hapus' && $id !== false) {
        $stmt = $pdo->prepare('DELETE FROM pesanan WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() > 0) {
            flash('sukses', 'Pesanan berhasil dihapus.');
        } else {
            flash('galat', 'Pesanan tidak ditemukan atau sudah dihapus.');
        }
    }
    redirect('pesanan.php');
}

$daftar = $pdo->query(
    'SELECT p.*, w.nama AS nama_paket, w.label AS label_paket
     FROM pesanan p LEFT JOIN paket_wisata w ON w.id = p.paket_id
     ORDER BY p.id DESC'
)->fetchAll();

$notif   = ambil_flash();
$judul   = 'Daftar Pesanan';
$halaman = 'pesanan';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <p class="eyebrow">MODIFIKASI PESANAN</p>
    <h1>Daftar Pesanan</h1>
</section>

<main class="konten lebar">
    <?php if ($notif): ?>
        <div class="alert <?= $notif['tipe'] === 'sukses' ? 'sukses' : 'galat' ?>" role="status"><?= e($notif['pesan']) ?></div>
    <?php endif; ?>

    <?php if (!$daftar): ?>
        <div class="panel kosong">
            <p>Belum ada pesanan.</p>
            <a class="btn" href="pemesanan.php">Buat Pesanan Pertama</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="pesanan">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Phone</th>
                        <th>Jumlah Peserta</th>
                        <th>Tipe Paket</th>
                        <th>Akomodasi</th>
                        <th>Transportasi</th>
                        <th>Service/Makanan</th>
                        <th>Harga Paket</th>
                        <th>Total Tagihan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $baris): ?>
                        <tr>
                            <td>
                                <?= e($baris['nama_pemesan']) ?>
                                <small class="sub-paket"><?= e($baris['nama_paket'] ?? 'Paket dihapus') ?></small>
                            </td>
                            <td><?= e($baris['no_hp']) ?></td>
                            <td><?= (int) $baris['jumlah_peserta'] ?></td>
                            <td>
                                <?php
                                    if (!empty($baris['label_paket'])) {
                                        echo e(keterangan_durasi((string) $baris['label_paket']));
                                    } else {
                                        $jh = (int) $baris['jumlah_hari'];
                                        echo $jh === 2 ? '2D1N / Camp (2 hari 1 malam)' : ($jh === 1 ? 'One Day Trip (1 hari)' : $jh . ' hari');
                                    }
                                ?>
                            </td>
                            <td><span class="yn <?= $baris['penginapan'] ? 'y' : 'n' ?>"><?= $baris['penginapan'] ? 'Y' : 'N' ?></span></td>
                            <td><span class="yn <?= $baris['transportasi'] ? 'y' : 'n' ?>"><?= $baris['transportasi'] ? 'Y' : 'N' ?></span></td>
                            <td><span class="yn <?= $baris['makanan'] ? 'y' : 'n' ?>"><?= $baris['makanan'] ? 'Y' : 'N' ?></span></td>
                            <td class="angka"><?= angka((int) $baris['harga_paket']) ?></td>
                            <td class="angka"><strong><?= angka((int) $baris['total_tagihan']) ?></strong></td>
                            <td class="aksi">
                                <a class="btn btn-small" href="pemesanan.php?id=<?= (int) $baris['id'] ?>">Edit</a>
                                <form method="post" action="pesanan.php" data-konfirmasi="Anda yakin akan hapus?">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int) $baris['id'] ?>">
                                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
