<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/demo.php';
if (pengguna()) {
    ke('dashboard.php');
}
$gagal = '';
$google = env('GOOGLE_CLIENT_ID') !== '';
function ambilJson(string $alamat, array $opsi): array
{
    $ch = curl_init($alamat);
    curl_setopt_array($ch, $opsi + [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    return json_decode((string) curl_exec($ch), true) ?: [];
}
if (isset($_GET['code'])) {
    $state = $_GET['state'] ?? '';
    $cocok = is_string($state) && !empty($_SESSION['oauth']) && hash_equals($_SESSION['oauth'], $state);
    unset($_SESSION['oauth']);
    if ($cocok) {
        $t = ambilJson('https://oauth2.googleapis.com/token', [CURLOPT_POSTFIELDS => http_build_query([
            'code' => (string) $_GET['code'], 'client_id' => env('GOOGLE_CLIENT_ID'), 'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect_uri' => url('login.php'), 'grant_type' => 'authorization_code'])]);
        $g = isset($t['access_token']) ? ambilJson('https://openidconnect.googleapis.com/v1/userinfo',
            [CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $t['access_token']]]) : [];
        // Email dipakai untuk hak akses pengurus, jadi harus sudah diverifikasi Google.
        if (!empty($g['sub']) && !empty($g['email']) && !empty($g['email_verified'])) {
            $email = strtolower($g['email']);
            $nama = mb_substr($g['name'] ?? $email, 0, 150);
            $uid = nilai('SELECT id FROM users WHERE google_id = ?', [$g['sub']]);
            if ($uid) {
                q('UPDATE users SET email = ?, nama = ?, avatar = ? WHERE id = ?', [$email, $nama, $g['picture'] ?? null, $uid]);
            } else {
                q('INSERT INTO users (google_id, email, nama, avatar, trial_sampai, dibuat) VALUES (?,?,?,?,?,?)',
                    [$g['sub'], $email, $nama, $g['picture'] ?? null, date('Y-m-d H:i:s', strtotime('+' . HARI_TRIAL . ' days')), sekarang()]);
                $uid = db()->lastInsertId();
            }
            if (env('ADMIN_EMAIL') !== '' && $email === strtolower(env('ADMIN_EMAIL'))) {
                q('UPDATE users SET is_admin = 1 WHERE id = ?', [$uid]);
            }
            mulaiSesi((int) $uid);
        }
        error_log('Login Google gagal: ' . ($t['error'] ?? 'profil tidak lengkap'));
    }
    $gagal = 'Gagal masuk dengan Google. Silakan coba lagi.';
}
$kirim = dikirim();
if ($kirim && ($_POST['aksi'] ?? '') === 'demo') {
    try {
        mulaiSesi(buatAkunDemo());
    } catch (DomainException $e) {
        $gagal = $e->getMessage();
    }
} elseif ($kirim && $google) {
    $_SESSION['oauth'] = bin2hex(random_bytes(16));
    ke('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => env('GOOGLE_CLIENT_ID'), 'redirect_uri' => url('login.php'),
        'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $_SESSION['oauth'], 'prompt' => 'select_account']));
}
kepala('Masuk', '', true);
?>
<section class="kartu"><div class="tengah"><img src="assets/ikon.svg" alt="" width="56" height="56"><h1>Masuk ke <?= APP_NAMA ?></h1></div>
<?php if ($gagal): ?><p class="pesan gagal" role="alert"><?= h($gagal) ?></p><?php endif ?>
<?php if ($google): ?><form method="post" action="login.php" class="isian satu"><?= csrf() ?><button class="utama">Masuk dengan Google</button></form>
<?php else: ?><p class="pesan gagal">Login Google belum diatur. Isi <code>GOOGLE_CLIENT_ID</code> dan <code>GOOGLE_CLIENT_SECRET</code> di <code>.env</code>.</p><?php endif ?>
<form method="post" action="login.php"><?= csrf() ?><p><button name="aksi" value="demo">Coba akun demo</button><br><small class="redup">Langsung masuk tanpa akun Google, berisi data contoh.</small></p></form>
<p class="redup">Belum punya akun? Akun dibuat otomatis saat pertama kali masuk, dengan masa coba Pro <?= HARI_TRIAL ?> hari. Dengan masuk, Anda menyetujui <a href="syarat.php">syarat layanan</a> dan <a href="privasi.php">kebijakan privasi</a>.</p></section>
<?php kaki();
