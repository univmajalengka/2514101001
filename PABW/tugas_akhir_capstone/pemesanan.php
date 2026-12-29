<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$pdo = db();

$pakets = $pdo->query(
    'SELECT id, nama, label, harga_penginapan, harga_transportasi, harga_makanan
     FROM paket_wisata WHERE aktif = 1 ORDER BY urutan, id'
)->fetchAll();
$paketMap = [];
foreach ($pakets as $paket) {
    $paketMap[(int) $paket['id']] = $paket;
}
$idPaketValid = array_keys($paketMap);

$kosong = [
    'paket_id'       => '',
    'nama_pemesan'   => '',
    'no_hp'          => '',
    'tanggal_pesan'  => date('Y-m-d'),
    'jumlah_peserta' => '',
    'penginapan'     => 0,
    'transportasi'   => 0,
    'makanan'        => 0,
];
$data = $kosong;

/* Mode edit bila ada ?id=, mode tambah bila tidak. */
$idEdit = null;
if (isset($_GET['id'])) {
    $idEdit = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idEdit === false) {
        flash('galat', 'Pesanan tidak ditemukan.');
        redirect('pesanan.php');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $stmt = $pdo->prepare('SELECT * FROM pesanan WHERE id = ?');
        $stmt->execute([$idEdit]);
        $baris = $stmt->fetch();
        if (!$baris) {
            flash('galat', 'Pesanan tidak ditemukan.');
            redirect('pesanan.php');
        }
        $data = array_intersect_key($baris, $kosong);
    }
} elseif ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['paket'])) {
    $paketDipilih = filter_var($_GET['paket'], FILTER_VALIDATE_INT);
    if ($paketDipilih !== false && in_array($paketDipilih, $idPaketValid, true)) {
        $data['paket_id'] = (string) $paketDipilih;
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();

    $teks = static fn (string $kunci): string => is_string($_POST[$kunci] ?? null) ? trim($_POST[$kunci]) : '';
    $layanan = is_array($_POST['layanan'] ?? null) ? $_POST['layanan'] : [];

    $data = [
        'paket_id'       => $teks('paket_id'),
        'nama_pemesan'   => $teks('nama_pemesan'),
        'no_hp'          => preg_replace('/[\s\-]+/', '', $teks('no_hp')),
        'tanggal_pesan'  => $teks('tanggal_pesan'),
        'jumlah_peserta' => $teks('jumlah_peserta'),
        'penginapan'     => !empty($layanan['penginapan']) ? 1 : 0,
        'transportasi'   => !empty($layanan['transportasi']) ? 1 : 0,
        'makanan'        => !empty($layanan['makanan']) ? 1 : 0,
    ];

    foreach (['paket_id', 'nama_pemesan', 'no_hp', 'tanggal_pesan', 'jumlah_peserta'] as $kolom) {
        if ($data[$kolom] === '') {
            $errors[] = 'Data form pemesanan harus terisi lengkap.';
            break;
        }
    }

    $paketId = filter_var($data['paket_id'], FILTER_VALIDATE_INT);
    if ($data['paket_id'] !== '' && ($paketId === false || !in_array($paketId, $idPaketValid, true))) {
        $errors[] = 'Paket wisata yang dipilih tidak tersedia.';
    }
    if ($data['nama_pemesan'] !== '' && preg_match('/^.{1,100}$/su', $data['nama_pemesan']) !== 1) {
        $errors[] = 'Nama pemesan maksimal 100 karakter.';
    }
    if ($data['no_hp'] !== '' && !preg_match('/^(\+62|62|0)[0-9]{8,13}$/', $data['no_hp'])) {
        $errors[] = 'Nomor HP/Telp tidak valid. Contoh: 081234567890.';
    }
    if ($data['tanggal_pesan'] !== '') {
        $tanggal = DateTime::createFromFormat('!Y-m-d', $data['tanggal_pesan']);
        if (!$tanggal || $tanggal->format('Y-m-d') !== $data['tanggal_pesan']) {
            $errors[] = 'Tanggal pesan tidak valid.';
        }
    }
    $peserta = filter_var($data['jumlah_peserta'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => BATAS_PESERTA]]);
    if ($data['jumlah_peserta'] !== '' && $peserta === false) {
        $errors[] = 'Jumlah peserta harus 1 sampai ' . BATAS_PESERTA . ' orang.';
    }
    if (!$data['penginapan'] && !$data['transportasi'] && !$data['makanan']) {
        $errors[] = 'Pilih minimal satu pelayanan paket perjalanan.';
    }

    if (!$errors) {
        /* Harga dan tagihan dihitung per orang dari tarif gunung terpilih (durasi otomatis dari paket). */
        $paketTerpilih = $paketMap[$paketId];
        $hari  = durasi_paket((string) $paketTerpilih['label']);
        $tarif = tarif_paket($paketTerpilih);
        $harga = hitung_harga_paket($tarif, (bool) $data['penginapan'], (bool) $data['transportasi'], (bool) $data['makanan']);
        $total = hitung_tagihan($peserta, $harga);

        $nilai = [
            $paketId, $data['nama_pemesan'], $data['no_hp'], $data['tanggal_pesan'], $hari, $peserta,
            $data['penginapan'], $data['transportasi'], $data['makanan'], $harga, $total,
        ];

        if ($idEdit !== null) {
            $stmt = $pdo->prepare(
                'UPDATE pesanan SET paket_id = ?, nama_pemesan = ?, no_hp = ?, tanggal_pesan = ?, jumlah_hari = ?,
                        jumlah_peserta = ?, penginapan = ?, transportasi = ?, makanan = ?, harga_paket = ?, total_tagihan = ?
                 WHERE id = ?'
            );
            $stmt->execute([...$nilai, $idEdit]);
            flash('sukses', 'Pesanan atas nama ' . $data['nama_pemesan'] . ' berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO pesanan (paket_id, nama_pemesan, no_hp, tanggal_pesan, jumlah_hari, jumlah_peserta,
                                      penginapan, transportasi, makanan, harga_paket, total_tagihan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute($nilai);
            flash('sukses', 'Pesanan atas nama ' . $data['nama_pemesan'] . ' berhasil disimpan. Total tagihan ' . rupiah($total) . '.');
        }
        redirect('pesanan.php');
    }
}

$modeEdit = $idEdit !== null;
$judul    = $modeEdit ? 'Edit Pesanan' : 'Pemesanan Paket Wisata';
$halaman  = $modeEdit ? 'pesanan' : 'pemesanan';
$aksi     = $modeEdit ? 'pemesanan.php?id=' . $idEdit : 'pemesanan.php';

$idPaketTerpilih = filter_var($data['paket_id'], FILTER_VALIDATE_INT);
$tarifAwal = ($idPaketTerpilih !== false && isset($paketMap[$idPaketTerpilih]))
    ? tarif_paket($paketMap[$idPaketTerpilih])
    : null;
$durasiAwal = ($idPaketTerpilih !== false && isset($paketMap[$idPaketTerpilih]))
    ? keterangan_durasi((string) $paketMap[$idPaketTerpilih]['label'])
    : '';

require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <p class="eyebrow"><?= $modeEdit ? 'MODIFIKASI PESANAN' : 'BOOKING TRIP' ?></p>
    <h1><?= $modeEdit ? 'Edit Pesanan #' . (int) $idEdit : 'Form Pemesanan Paket Wisata' ?></h1>
</section>

<main class="konten">
    <form class="panel" id="formPesanan" method="post" action="<?= e($aksi) ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="alert galat" id="pesanKlien" role="alert" hidden></div>
        <?php if ($errors): ?>
            <div class="alert galat" role="alert">
                <strong>Pesanan belum bisa disimpan:</strong>
                <ul>
                    <?php foreach (array_unique($errors) as $pesan): ?>
                        <li><?= e($pesan) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="field full">
                <label for="paket_id">Paket Wisata</label>
                <select id="paket_id" name="paket_id" required>
                    <option value="">Pilih paket wisata</option>
                    <?php foreach ($pakets as $paket): ?>
                        <?php $tarifOpsi = tarif_paket($paket); ?>
                        <option value="<?= (int) $paket['id'] ?>"
                                data-durasi="<?= e(keterangan_durasi((string) $paket['label'])) ?>"
                                data-penginapan="<?= $tarifOpsi['penginapan'] ?>"
                                data-transportasi="<?= $tarifOpsi['transportasi'] ?>"
                                data-makanan="<?= $tarifOpsi['makanan'] ?>"<?= (string) $data['paket_id'] === (string) $paket['id'] ? ' selected' : '' ?>>
                            <?= e($paket['nama']) ?> (<?= rupiah(harga_paket_lengkap($tarifOpsi)) ?>/orang)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="nama_pemesan">Nama Pemesan</label>
                <input type="text" id="nama_pemesan" name="nama_pemesan" maxlength="100" required
                       value="<?= e((string) $data['nama_pemesan']) ?>">
            </div>

            <div class="field">
                <label for="no_hp">Nomor HP/Telp</label>
                <input type="tel" id="no_hp" name="no_hp" inputmode="tel" maxlength="20" placeholder="081234567890" required
                       value="<?= e((string) $data['no_hp']) ?>">
            </div>

            <div class="field">
                <label for="tanggal_pesan">Tanggal Pesan</label>
                <input type="date" id="tanggal_pesan" name="tanggal_pesan" required
                       value="<?= e((string) $data['tanggal_pesan']) ?>">
            </div>

            <div class="field">
                <label for="durasiPaket">Tipe Perjalanan</label>
                <input type="text" id="durasiPaket" readonly tabindex="-1"
                       value="<?= e($durasiAwal) ?>"
                       placeholder="Otomatis mengikuti paket gunung">
            </div>

            <fieldset class="field full layanan">
                <legend>Pelayanan Paket Perjalanan</legend>
                <p class="layanan-hint">Tarif dihitung per orang sesuai tujuan gunung (tidak dikalikan jumlah hari).</p>
                <?php foreach (LABEL_LAYANAN as $kunci => $label): ?>
                    <?php $hargaAwal = $tarifAwal[$kunci] ?? null; ?>
                    <label class="cek">
                        <input type="checkbox" name="layanan[<?= e($kunci) ?>]" value="1"
                               data-layanan="<?= e($kunci) ?>"
                               data-harga="<?= $hargaAwal !== null ? (int) $hargaAwal : '' ?>"<?= $data[$kunci] ? ' checked' : '' ?>>
                        <span><?= e($label) ?> <small data-harga-label="<?= e($kunci) ?>">(<?= $hargaAwal !== null ? rupiah((int) $hargaAwal) : 'pilih paket terlebih dahulu' ?>)</small></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <div class="field">
                <label for="jumlah_peserta">Jumlah Peserta</label>
                <input type="number" id="jumlah_peserta" name="jumlah_peserta" min="1" max="<?= BATAS_PESERTA ?>" step="1" required
                       value="<?= e((string) $data['jumlah_peserta']) ?>">
            </div>

            <div class="field">
                <label for="hargaPaket">Harga Paket per Orang</label>
                <input type="text" id="hargaPaket" readonly tabindex="-1" placeholder="Pilih pelayanan lalu klik Hitung">
            </div>

            <div class="field full">
                <label for="jumlahTagihan">Jumlah Tagihan</label>
                <input type="text" id="jumlahTagihan" readonly tabindex="-1" placeholder="Jumlah peserta x harga paket per orang">
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn">Simpan</button>
            <button type="button" class="btn btn-secondary" id="tombolHitung">Hitung</button>
            <button type="reset" class="btn btn-danger">Reset</button>
            <?php if ($modeEdit): ?>
                <a class="btn btn-ghost" href="pesanan.php">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
