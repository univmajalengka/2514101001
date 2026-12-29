<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

/* Koneksi MariaDB. Sesuaikan dengan server lokal (XAMPP: user root, password kosong). */
define('DB_HOST', getenv('FUNTRIP_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('FUNTRIP_DB_PORT') ?: '3306');
define('DB_NAME', getenv('FUNTRIP_DB_NAME') ?: 'funtrip');
define('DB_USER', getenv('FUNTRIP_DB_USER') ?: 'root');
define('DB_PASS', getenv('FUNTRIP_DB_PASS') ?: '');

/* Label pelayanan paket perjalanan (harga per orang per 1 kali perjalanan, tersimpan per gunung di tabel paket_wisata). */
const LABEL_LAYANAN = [
    'penginapan'   => 'Penginapan / Camp & Basecamp',
    'transportasi' => 'Transportasi',
    'makanan'      => 'Servis / Makanan',
];

const BATAS_PESERTA = 100;

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        error_log('FUNTrip DB: ' . $ex->getMessage());
        http_response_code(500);
        exit('Koneksi database gagal. Pastikan MariaDB berjalan, schema.sql sudah diimpor, dan includes/config.php sudah sesuai.');
    }
    return $pdo;
}

function e(?string $teks): string
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(int $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function angka(int $angka): string
{
    return number_format($angka, 0, ',', '.');
}

/* Ambil daftar tarif layanan (per orang per 1 kali perjalanan) dari satu baris paket_wisata. */
function tarif_paket(array $paket): array
{
    return [
        'penginapan'   => (int) ($paket['harga_penginapan'] ?? 0),
        'transportasi' => (int) ($paket['harga_transportasi'] ?? 0),
        'makanan'      => (int) ($paket['harga_makanan'] ?? 0),
    ];
}

/* Harga paket penuh (semua layanan dipilih) per orang per 1 kali perjalanan. */
function harga_paket_lengkap(array $tarif): int
{
    return $tarif['penginapan'] + $tarif['transportasi'] + $tarif['makanan'];
}

/* Harga paket = jumlah harga pelayanan yang dipilih sesuai tarif gunung. */
function hitung_harga_paket(array $tarif, bool $penginapan, bool $transportasi, bool $makanan): int
{
    return ($penginapan ? (int) $tarif['penginapan'] : 0)
         + ($transportasi ? (int) $tarif['transportasi'] : 0)
         + ($makanan ? (int) $tarif['makanan'] : 0);
}

/* Tagihan = jumlah peserta x harga paket per orang (tidak dikalikan jumlah hari). */
function hitung_tagihan(int $peserta, int $hargaPaket): int
{
    return $peserta * $hargaPaket;
}

/* Ambil jumlah hari dari label paket untuk metadata (mis. 2D1N -> 2, ONE DAY TRIP -> 1). */
function durasi_paket(string $label): int
{
    if (preg_match('/^(\d+)\s*(?:D(?:\d+N)?\b|DAY)/i', trim($label), $cocok)) {
        return max(1, (int) $cocok[1]);
    }
    return 1;
}

/* Teks ringkas tipe perjalanan dari label paket. */
function keterangan_durasi(string $label): string
{
    $teks = strtoupper(trim($label));
    if (preg_match('/^(\d+)D(\d+)N/i', $teks, $cocok)) {
        $ket = $cocok[1] . 'D' . $cocok[2] . 'N';
        $detail = $cocok[1] . ' hari ' . $cocok[2] . ' malam';
        return str_contains($teks, 'CAMP')
            ? $ket . ' / Camp (' . $detail . ')'
            : $ket . ' (' . $detail . ')';
    }
    if (preg_match('/^(\d+)\s*DAY/i', $teks, $cocok)) {
        $hari = (int) $cocok[1];
        $malam = max(0, $hari - 1);
        if ($hari === 2) {
            return str_contains($teks, 'CAMP')
                ? '2D1N / Camp (2 hari 1 malam)'
                : '2D1N (2 hari 1 malam)';
        }
        return $hari . ' hari' . ($malam > 0 ? ' ' . $malam . ' malam' : '');
    }
    if (str_contains($teks, 'ONE DAY')) {
        return 'One Day Trip (1 hari)';
    }
    return $label;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(mixed $kiriman): bool
{
    return is_string($kiriman) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $kiriman);
}

function csrf_wajib(): void
{
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash(): ?array
{
    $isi = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $isi;
}

function redirect(string $tujuan): never
{
    header('Location: ' . $tujuan);
    exit;
}

/* Ambil ID video dari tautan YouTube (watch, youtu.be, embed, shorts). */
function youtube_id(?string $url): ?string
{
    if ($url === null || $url === '') {
        return null;
    }
    $bagian = parse_url(trim($url));
    if (!is_array($bagian) || empty($bagian['host']) || !in_array($bagian['scheme'] ?? '', ['http', 'https'], true)) {
        return null;
    }
    $host = strtolower(preg_replace('/^www\./', '', $bagian['host']));
    $path = $bagian['path'] ?? '';
    $id   = null;

    if ($host === 'youtu.be') {
        $id = ltrim($path, '/');
    } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true)) {
        if ($path === '/watch') {
            parse_str($bagian['query'] ?? '', $query);
            $id = is_string($query['v'] ?? null) ? $query['v'] : null;
        } elseif (preg_match('#^/(?:embed|shorts)/([^/?]+)#', $path, $cocok)) {
            $id = $cocok[1];
        }
    }
    return ($id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) ? $id : null;
}

/* Tautan video promosi: video sungguhan bila ada, selain itu hasil pencarian YouTube. */
function tautan_video(?string $url, string $namaPaket): string
{
    $id = youtube_id($url);
    if ($id !== null) {
        return 'https://www.youtube.com/watch?v=' . $id;
    }
    return 'https://www.youtube.com/results?search_query=' . rawurlencode('pendakian ' . $namaPaket);
}
