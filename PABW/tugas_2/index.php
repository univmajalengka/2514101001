<?php
date_default_timezone_set('Asia/Jakarta');

function persenDiskon(int $totalBelanja): int
{
    if ($totalBelanja >= 100000) return 10;
    if ($totalBelanja >= 50000)  return 5;
    return 0;
}

function hitungDiskon(int $totalBelanja): int
{
    return (int) round($totalBelanja * persenDiskon($totalBelanja) / 100);
}

function rupiah(int $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

$input = '';
$error = '';
$hasil = null;
$posisi = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = is_string($_POST['total_belanja'] ?? null) ? $_POST['total_belanja'] : '';
    $angka = preg_replace('/\D/', '', $input);

    if ($angka === '' || strlen($angka) > 12) {
        $error = 'Isi total belanja dengan angka, misalnya 75000.';
    } else {
        $total  = (int) $angka;
        $diskon = hitungDiskon($total);

        $hasil = [
            'total'  => $total,
            'persen' => persenDiskon($total),
            'diskon' => $diskon,
            'bayar'  => $total - $diskon,
            'kurang' => 0,
            'target' => 0,
        ];
        if ($total < 50000) {
            $hasil['kurang'] = 50000 - $total;
            $hasil['target'] = 5;
        } elseif ($total < 100000) {
            $hasil['kurang'] = 100000 - $total;
            $hasil['target'] = 10;
        }

        if ($total < 50000) {
            $posisi = ($total / 50000) / 3;
        } elseif ($total < 100000) {
            $posisi = 1 / 3 + (($total - 50000) / 50000) / 3;
        } else {
            $posisi = 2 / 3 + min(($total - 100000) / 100000, 1) / 3;
        }
        $posisi = round($posisi * 100, 2);
    }
}
$aktif = $hasil['persen'] ?? -1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MENGHITUNG DISKON</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;800&family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="halaman">

    <section class="kiri">
        <h1>Menghitung total diskon</h1>
        <p class="sub">Ketik totalnya, struknya langsung tercetak.</p>

        <form method="post" action="" novalidate>
            <label for="total">Total belanja</label>
            <div class="isian">
                <span>Rp</span>
                <input id="total" name="total_belanja" type="text" inputmode="numeric"
                       autocomplete="off" maxlength="16" placeholder="0"
                       value="<?= htmlspecialchars($input) ?>" autofocus>
            </div>

            <?php if ($error): ?>
                <p class="galat" role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>


            <button class="cetak" type="submit">Cetak struk</button>
        </form>

        <div class="tangga <?= $hasil ? 'terisi' : '' ?>" style="--pos: <?= $posisi ?>%">
            <h2>Tangga diskon</h2>
            <div class="lintasan">
                <div class="isi"></div>
                <div class="penanda"></div>
            </div>
            <div class="batas" aria-hidden="true">
                <span style="left: 33.33%">Rp 50.000</span>
                <span style="left: 66.66%">Rp 100.000</span>
            </div>
            <div class="tingkat">
                <span class="<?= $aktif === 0 ? 'on' : '' ?>">tanpa diskon</span>
                <span class="<?= $aktif === 5 ? 'on' : '' ?>">diskon 5%</span>
                <span class="<?= $aktif === 10 ? 'on' : '' ?>">diskon 10%</span>
            </div>
        </div>
    </section>

    <section class="kanan" aria-live="polite">
        <article class="struk <?= $hasil ? 'baru' : '' ?>">
            <h2>Toko Hemat</h2>
            <p class="meta"><?= date('d/m/Y H:i') ?> WIB</p>

            <?php if ($hasil): ?>
                <dl>
                    <div>
                        <dt>Total belanja</dt>
                        <dd><?= rupiah($hasil['total']) ?></dd>
                    </div>
                    <div>
                        <dt>Diskon <?= $hasil['persen'] ?>%</dt>
                        <dd class="sorot"><?= $hasil['diskon'] > 0 ? '- ' : '' ?><?= rupiah($hasil['diskon']) ?></dd>
                    </div>
                </dl>

                <div class="bayar">
                    <span>Total bayar</span>
                    <strong><?= rupiah($hasil['bayar']) ?></strong>
                </div>

                <p class="catatan">
                    <?php if ($hasil['target'] > 0): ?>
                        Tambah <?= rupiah($hasil['kurang']) ?> lagi, diskon naik jadi <?= $hasil['target'] ?>%.
                    <?php else: ?>
                        Diskon sudah maksimal. Terima kasih sudah belanja!
                    <?php endif; ?>
                </p>

                <?php if ($hasil['diskon'] > 0): ?>
                    <div class="stempel">Hemat<b><?= rupiah($hasil['diskon']) ?></b></div>
                <?php endif; ?>
            <?php else: ?>
                <p class="kosong-teks">Belum ada belanjaan. Isi total di sebelah kiri, lalu klik Cetak struk.</p>
            <?php endif; ?>
        </article>
    </section>

</main>

<script src="script.js"></script>
</body>
</html>
