<?php
// Titik masuk bersama: konfigurasi, database, sesi, dan fungsi umum.
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

const APP_NAMA = 'KasWarga';
const BATAS_GRATIS = 15;
const HARI_TRIAL = 30;
const JAM_DEMO = 24;
const PAKET = [
    'tahunan' => ['nama' => 'Pro Tahunan', 'harga' => 150000, 'hari' => 365],
    'bulanan' => ['nama' => 'Pro Bulanan', 'harga' => 15000, 'hari' => 30],
];
const METODE = ['Tunai', 'Transfer', 'QRIS'];
const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
    'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const PESAN_WA_BAWAAN = "Assalamu'alaikum/Salam sejahtera Bapak/Ibu {nama},\n\nKami informasikan iuran {komunitas} yang belum tercatat:\n{rincian}\n\nTotal: {total}\n\n{info_bayar}\n\nRincian: {link}\n\nAbaikan pesan ini bila sudah membayar. Terima kasih.";

function env(string $k, string $bawaan = ''): string
{
    static $env = null;
    if ($env === null) {
        $env = [];
        $berkas = __DIR__ . '/../.env';
        foreach (is_file($berkas) ? file($berkas, FILE_IGNORE_NEW_LINES) : [] as $baris) {
            $baris = trim($baris);
            if ($baris === '' || $baris[0] === '#' || !str_contains($baris, '=')) {
                continue;
            }
            [$n, $v] = explode('=', $baris, 2);
            $env[trim($n)] = trim(trim($v), "\"'");
        }
    }
    $v = getenv($k);
    if ($v === false) {
        $v = $env[$k] ?? '';
    }
    return $v === '' ? $bawaan : $v;
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e . "\n");
        exit(1);
    }
    berhenti(500, 'Terjadi gangguan. Silakan coba lagi sebentar lagi.');
});

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $opsi = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (env('DB_DRIVER', 'mysql') === 'sqlite') {
        $berkas = env('DB_SQLITE', __DIR__ . '/../data/kaswarga.sqlite');
        $pdo = new PDO('sqlite:' . $berkas, null, null, $opsi);
        $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
        if (!$pdo->query("SELECT 1 FROM sqlite_master WHERE name = 'users'")->fetch()) {
            $pdo->exec(skemaSqlite());
        }
    } else {
        $pdo = new PDO('mysql:host=' . env('DB_HOST', 'localhost') . ';dbname=' . env('DB_NAME') . ';charset=utf8mb4',
            env('DB_USER'), env('DB_PASS'), $opsi);
    }
    return $pdo;
}

/** Skema MySQL adalah sumber tunggal; ini menerjemahkannya untuk percobaan lokal. */
function skemaSqlite(): string
{
    $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
    return preg_replace([
        '/INT UNSIGNED AUTO_INCREMENT PRIMARY KEY/', '/\) ENGINE=[^;]+;/', '/\n\s+INDEX \([^)]*\),?/',
        '/INT UNSIGNED/', '/,(\s*)\);/',
    ], ['INTEGER PRIMARY KEY AUTOINCREMENT', ');', '', 'INTEGER', '$1);'], $sql);
}

function q(string $sql, array $p = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s;
}
function baris(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function semua(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function nilai(string $sql, array $p = []): mixed { return q($sql, $p)->fetchColumn(); }

function transaksi(callable $f): mixed
{
    db()->beginTransaction();
    try {
        $hasil = $f();
        db()->commit();
        return $hasil;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

// ---------- Tampilan ----------
function h(mixed $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function rp(int|string|null $n): string
{
    $n = (int) $n;
    return ($n < 0 ? '-' : '') . 'Rp' . number_format(abs($n), 0, ',', '.');
}
function tgl(?string $d): string
{
    if (!$d) {
        return '-';
    }
    $t = strtotime($d);
    return (int) date('j', $t) . ' ' . BULAN[(int) date('n', $t)] . ' ' . date('Y', $t);
}
function namaBulan(string $d, bool $pendek = false): string
{
    $n = BULAN[(int) substr($d, 5, 2)];
    return ($pendek ? mb_substr($n, 0, 3) : $n) . ' ' . substr($d, 0, 4);
}
/** Ikon garis 24x24; hiasan saja, jadi disembunyikan dari pembaca layar. */
function ikon(string $nama): string
{
    static $gambar = [
        'bawah' => '<path d="m6 9 6 6 6-6"/>', 'kiri' => '<path d="m15 18-6-6 6-6"/>', 'kanan' => '<path d="m9 18 6-6-6-6"/>',
        'tambah' => '<path d="M12 5v14M5 12h14"/>', 'tutup' => '<path d="M6 6l12 12M18 6 6 18"/>', 'cek' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'unduh' => '<path d="M12 4v11m-5-5 5 5 5-5M4 20h16"/>', 'unggah' => '<path d="M12 16V5m-5 5 5-5 5 5M4 20h16"/>',
        'pesan' => '<path d="M20.5 11.5a8 8 0 0 1-11.7 7.1L4 20l1.4-4.6A8 8 0 1 1 20.5 11.5Z"/>',
        'cetak' => '<path d="M7 9V4h10v5M7 17H4v-7h16v7h-3M7 14h10v6H7z"/>',
        'warga' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.5 2.5-6 6-6s6 2.5 6 6M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5c2 .8 3 2.800 3 5.500"/>',
        'buku' => '<path d="M5 4h14v16H5zM9 4v16M12.500 9H16M12.500 13H16"/>', 'daftar' => '<path d="m4 7 1.500 1.500L8 6M4 16l1.500 1.500L8 15M12 7h8M12 16.500h8"/>',
        'tautan' => '<path d="M10 14a4 4 0 0 0 6 .4l3-3a4 4 0 0 0-5.700-5.700L12 7M14 10a4 4 0 0 0-6-.4l-3 3a4 4 0 0 0 5.700 5.700L12 17"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' . $gambar[$nama] . '</svg>';
}
function url(string $jalur): string { return rtrim(env('APP_URL', 'http://localhost:8088'), '/') . '/' . $jalur; }
function sekarang(): string { return date('Y-m-d H:i:s'); }
function token(): string { return bin2hex(random_bytes(16)); }

function berhenti(int $kode, string $pesan): never
{
    http_response_code($kode);
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . APP_NAMA . '</title><link rel="icon" href="assets/ikon.svg" type="image/svg+xml"><link rel="stylesheet" href="assets/app.css?v=' . filemtime(__DIR__ . '/../assets/app.css') . '"></head>'
        . '<body><main class="gerbang"><section class="kartu"><img src="assets/ikon.svg" alt="" width="52" height="52"><h1>' . h($pesan)
        . '</h1><p class="antar">Kode ' . $kode . '</p><a class="tombol utama" href="index.php">Kembali ke halaman utama</a></section></main></body></html>';
    exit;
}

// ---------- Masukan ----------
/** "2026-07" menjadi "2026-07-01"; null bila tidak sah. */
function bacaBulan(mixed $s): ?string
{
    return is_string($s) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $s) ? $s . '-01' : null;
}
function bacaTanggal(mixed $s): ?string
{
    $d = is_string($s) ? DateTime::createFromFormat('!Y-m-d', $s) : false;
    return $d && $d->format('Y-m-d') === $s && $s >= '2000-01-01' ? $s : null;
}
/** Menerima "25.000", "Rp 25000"; hasil 0 bila tidak sah. */
function bacaRupiah(mixed $s): int
{
    $s = is_string($s) ? preg_replace('/^rp|[\s.]/i', '', trim($s)) : '';
    return ctype_digit($s) && strlen($s) <= 10 && (int) $s <= 4000000000 ? (int) $s : 0;
}
function teks(string $k, int $maks): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $maks) : '';
}
/** 0812…, 812…, +62 812… menjadi 62812…; kosong bila tidak sah. */
function rapikanWa(mixed $s): string
{
    $n = preg_replace('/\D/', '', (string) $s);
    if (str_starts_with($n, '0')) {
        $n = '62' . substr($n, 1);
    } elseif (str_starts_with($n, '8')) {
        $n = '62' . $n;
    }
    return preg_match('/^62\d{8,13}$/', $n) ? $n : '';
}
function tautanWa(string $nomor, string $pesan): string
{
    return 'https://wa.me/' . $nomor . '?text=' . rawurlencode($pesan);
}

// ---------- Sesi dan keamanan ----------
if (PHP_SAPI !== 'cli') {
    $https = str_starts_with(env('APP_URL'), 'https://');
    session_name('kaswarga');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https, 'path' => '/']);
    session_start();
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://*.googleusercontent.com; frame-ancestors 'none'; base-uri 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
/** True untuk POST yang sah; POST dengan token salah dihentikan. */
function dikirim(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        berhenti(403, 'Halaman sudah kedaluwarsa. Muat ulang lalu coba lagi.');
    }
    return true;
}
function pesan(string $jenis, string $isi): void { $_SESSION['pesan'][] = [$jenis, $isi]; }
function ke(string $jalur): never
{
    header('Location: ' . $jalur);
    exit;
}

function mulaiSesi(int $uid): never
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => $uid];
    ke('dashboard.php');
}

function pengguna(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null : baris('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
    }
    return $u;
}
/** Akun demo ditandai di google_id; id Google asli selalu berupa angka. */
function akunDemo(array $u): bool { return str_starts_with($u['google_id'] ?? '', 'demo-'); }
function tolakDemo(array $u, string $kembali): void
{
    if (akunDemo($u)) {
        pesan('gagal', 'Fitur ini tidak tersedia di akun demo. Masuk dengan Google untuk memakainya.');
        ke($kembali);
    }
}
function wajibMasuk(): array { return pengguna() ?? ke('login.php'); }

function proAktif(array $u): bool
{
    return max($u['trial_sampai'], $u['pro_sampai'] ?? '') > sekarang();
}

/** Semua komunitas yang boleh dibuka pengguna: miliknya, lalu yang mengundangnya. */
function daftarKomunitas(array $u): array
{
    return semua('SELECT k.*, p.trial_sampai, p.pro_sampai FROM komunitas k JOIN users p ON p.id = k.pemilik_id
        WHERE k.pemilik_id = ? OR k.id IN (SELECT komunitas_id FROM pengurus WHERE email = ?)
        ORDER BY CASE WHEN k.pemilik_id = ? THEN 0 ELSE 1 END, k.nama', [$u['id'], strtolower($u['email']), $u['id']]);
}

/** Komunitas aktif, selalu diperiksa ulang ke database. */
function komunitas(): array
{
    static $k = null;
    if ($k) {
        return $k;
    }
    $u = wajibMasuk();
    $boleh = array_filter(daftarKomunitas($u), fn($x) => $x['pemilik_id'] == $u['id'] || proAktif($x));
    foreach ($boleh as $x) {
        if ($x['id'] == ($_SESSION['kid'] ?? 0)) {
            $k = $x;
        }
    }
    $k ??= reset($boleh) ?: ke('pengaturan.php?baru=1');
    $k['milik_saya'] = $k['pemilik_id'] == $u['id'];
    $k['pro'] = proAktif($k);
    return $k;
}
function wajibPemilik(): array
{
    $k = komunitas();
    if (!$k['milik_saya']) {
        berhenti(403, 'Halaman ini hanya untuk pemilik akun.');
    }
    return $k;
}

function jumlahAktif(int $kid): int
{
    return (int) nilai('SELECT COUNT(*) FROM warga WHERE komunitas_id = ? AND (selesai_bulan IS NULL OR selesai_bulan >= ?)',
        [$kid, date('Y-m-01')]);
}
/** Data tetap bisa dibaca saat paket habis; yang berhenti hanya pencatatan baru. */
function terkunci(array $k): bool { return !$k['pro'] && jumlahAktif((int) $k['id']) > BATAS_GRATIS; }
function wajibBisaCatat(array $k): void
{
    if (terkunci($k)) {
        pesan('gagal', 'Paket gratis hanya untuk ' . BATAS_GRATIS . ' warga. Aktifkan Pro untuk mencatat lagi. Data lama tetap aman.');
        ke($k['milik_saya'] ? 'billing.php' : 'dashboard.php');
    }
}
