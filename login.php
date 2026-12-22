<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/akun.php';
require __DIR__ . '/includes/demo.php';
if (pengguna()) {
    ke('dashboard.php');
}
$gagal = '';
$daftar = isset($_GET['daftar']);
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
} elseif ($kirim && ($_POST['aksi'] ?? '') !== 'google') {
    // Password dibaca apa adanya: spasi di ujung pun bagian dari password.
    $rahasia = fn(string $k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    try {
        mulaiSesi($daftar
            ? daftarAkun(teks('nama', 150), teks('username', 100), $rahasia('password'), $rahasia('ulang'))
            : periksaMasuk(teks('username', 100), $rahasia('password')));
    } catch (DomainException $e) {
        $gagal = $e->getMessage();
    }
} elseif ($kirim && $google) {
    $_SESSION['oauth'] = bin2hex(random_bytes(16));
    ke('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => env('GOOGLE_CLIENT_ID'), 'redirect_uri' => url('login.php'),
        'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $_SESSION['oauth'], 'prompt' => 'select_account']));
}
kepala($daftar ? 'Daftar' : 'Masuk', '', true);
?>
<section class="kartu"><div class="tengah"><img src="assets/ikon.svg" alt="" width="56" height="56"><h1><?= $daftar ? 'Daftar' : 'Masuk ke' ?> <?= APP_NAMA ?></h1></div>
<?php if ($gagal): ?><p class="pesan gagal" role="alert"><?= h($gagal) ?></p><?php endif ?>
<form method="post" action="login.php<?= $daftar ? '?daftar=1' : '' ?>" class="isian satu"><?= csrf() ?>
<?php if ($daftar): ?><label>Nama Anda<input name="nama" required maxlength="150" autocomplete="name" value="<?= h(teks('nama', 150)) ?>"></label><?php endif ?>
<label>Username<input name="username" required maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= h(teks('username', 30)) ?>"><?php if ($daftar): ?><small>3 sampai 30 karakter: huruf, angka, titik, atau garis bawah.</small><?php endif ?></label>
<label>Password<input type="password" name="password" required <?= $daftar ? 'minlength="8" ' : '' ?>maxlength="72" autocomplete="<?= $daftar ? 'new' : 'current' ?>-password"><?php if ($daftar): ?><small>Minimal 8 karakter.</small><?php endif ?></label>
<?php if ($daftar): ?><label>Ulangi password<input type="password" name="ulang" required minlength="8" maxlength="72" autocomplete="new-password"></label><?php endif ?>
<button class="utama"><?= $daftar ? 'Buat akun' : 'Masuk' ?></button></form>
<p><?php if ($daftar): ?>Sudah punya akun? <a href="login.php">Masuk</a><?php else: ?>Belum punya akun? <a href="login.php?daftar=1">Daftar</a><br>
Lupa password? <?php if ($wa = rapikanWa(env('KONTAK_WA'))): ?><a href="<?= h(tautanWa($wa, 'Saya lupa password ' . APP_NAMA . '. Username saya: ')) ?>">Minta reset lewat WhatsApp</a><?php else: ?>Hubungi admin untuk meresetnya.<?php endif; endif ?></p>
<?php if (!$daftar): ?><form method="post" action="login.php"><?= csrf() ?><p><button name="aksi" value="demo">Coba akun demo</button><br><small class="redup">Langsung masuk tanpa mendaftar, berisi data contoh.</small></p></form><?php endif ?>
<?php if ($google): ?><form method="post" action="login.php"><?= csrf() ?><p><button name="aksi" value="google">Masuk dengan Google</button></p></form><?php endif ?>
<p class="redup">Akun baru mendapat masa coba Pro <?= HARI_TRIAL ?> hari. Dengan <?= $daftar ? 'mendaftar' : 'masuk' ?>, Anda menyetujui <a href="syarat.php">syarat layanan</a> dan <a href="privasi.php">kebijakan privasi</a>.</p></section>
<?php kaki();
