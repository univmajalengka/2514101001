<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$pakets = db()
    ->query('SELECT id, nama, lokasi, label, deskripsi, gambar, youtube_url,
                    harga_penginapan, harga_transportasi, harga_makanan
             FROM paket_wisata WHERE aktif = 1 ORDER BY urutan, id')
    ->fetchAll();

$judul   = 'Jelajahi Puncak Indonesia';
$halaman = 'beranda';
require __DIR__ . '/includes/header.php';
?>

<section class="hero" id="beranda">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <p class="eyebrow">DIMULAI DI SINI</p>
        <h1>Temukan Puncak<br><span>Impianmu.</span></h1>
        <p class="hero-text">
            Paket pendakian gunung dengan itinerary, transportasi,
            perlengkapan, dan guide yang siap menemani perjalananmu.
        </p>
        <div class="hero-actions">
            <a class="btn" href="#paket">Lihat Paket</a>
            <a class="btn btn-outline" href="pemesanan.php">Pesan Sekarang</a>
        </div>
    </div>
    <div class="hero-badge">
        <strong>50+</strong>
        <span>Destinasi<br>Indonesia</span>
    </div>
</section>

<section class="stats">
    <div><strong data-count="80" data-suffix="+">80+</strong><span>Traveler</span></div>
    <div><strong data-count="<?= count($pakets) ?>"><?= count($pakets) ?></strong><span>Paket Trip</span></div>
    <div><strong data-count="4.9" data-decimals="1" data-suffix="/5">4.9/5</strong><span>Rating</span></div>
</section>

<section class="section" id="paket">
    <div class="section-head">
        <div>
            <p class="eyebrow dark">PILIH PETUALANGAN</p>
            <h2>Daftar Paket Wisata</h2>
        </div>
        <p class="section-desc">Pilih perjalanan, lalu klik Daftar Paket untuk mengisi form pemesanan.</p>
    </div>

    <div class="cards">
        <?php foreach ($pakets as $paket): ?>
            <?php $idVideo = youtube_id($paket['youtube_url']); ?>
            <article class="card">
                <div class="card-image">
                    <img src="img/<?= e(basename($paket['gambar'])) ?>" alt="Pemandangan <?= e($paket['nama']) ?>" loading="lazy">
                    <span class="tag"><?= e($paket['label']) ?></span>
                </div>
                <div class="card-body">
                    <p class="location"><?= e($paket['lokasi']) ?></p>
                    <h3><?= e($paket['nama']) ?></h3>
                    <p><?= e($paket['deskripsi']) ?></p>

                    <?php if ($idVideo !== null): ?>
                        <div class="video">
                            <iframe src="https://www.youtube-nocookie.com/embed/<?= e($idVideo) ?>"
                                    title="Video promosi <?= e($paket['nama']) ?>" loading="lazy"
                                    allow="encrypted-media; picture-in-picture" allowfullscreen></iframe>
                        </div>
                    <?php else: ?>
                        <a class="video-link" href="<?= e(tautan_video($paket['youtube_url'], $paket['nama'])) ?>"
                           target="_blank" rel="noopener noreferrer">▶ Video promosi di YouTube</a>
                    <?php endif; ?>

                    <?php
                        $tarif = tarif_paket($paket);
                        $hargaLengkap = harga_paket_lengkap($tarif);
                    ?>
                    <div class="card-footer">
                        <div class="card-price">
                            <small>Paket lengkap / orang</small>
                            <strong><?= rupiah($hargaLengkap) ?></strong>
                        </div>
                        <a class="btn btn-small" href="pemesanan.php?paket=<?= (int) $paket['id'] ?>">Daftar Paket</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>

        <article class="card">
            <div class="card-image">
                <img src="img/comingsoon.gif" alt="Paket baru segera hadir" loading="lazy">
                <span class="tag">COMING SOON</span>
            </div>
            <div class="card-body">
                <p class="location">COMING SOON</p>
                <h3>COMING SOON</h3>
                <p>Destinasi baru sedang disiapkan.</p>
            </div>
        </article>
    </div>
</section>

<section class="feature" id="tentang">
    <div class="feature-image"></div>
    <div class="feature-content">
        <p class="eyebrow dark">KENAPA FUNTrip?</p>
        <h2>Naik gunung tanpa ribet.</h2>
        <p>Kami membantu menyiapkan perjalanan dari awal sampai selesai.</p>
        <ul>
            <li><span>✓</span> Guide berpengalaman</li>
            <li><span>✓</span> Itinerary perjalanan jelas</li>
            <li><span>✓</span> Transportasi sesuai paket</li>
            <li><span>✓</span> Support selama perjalanan</li>
        </ul>
    </div>
</section>

<section class="cta">
    <div>
        <p class="eyebrow">BOOKING TRIP</p>
        <h2>Siap mendaki?</h2>
        <p>Isi form pemesanan, atur pelayanan perjalananmu, dan tagihan langsung terhitung.</p>
    </div>
    <div class="cta-actions">
        <a class="btn" href="pemesanan.php">Pesan Paket Wisata</a>
        <a class="btn btn-outline" href="pesanan.php">Lihat Pesanan</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
