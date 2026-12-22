<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/akun.php';
$u = wajibMasuk();
if ($u['username'] === null) {
    berhenti(403, 'Akun ini masuk dengan Google, jadi tidak memakai password.');
}
if (dikirim()) {
    $rahasia = fn(string $k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    try {
        gantiPassword($u, $rahasia('lama'), $rahasia('password'), $rahasia('ulang'));
        session_regenerate_id(true);
        $_SESSION['sandi'] = sidikSandi(baris('SELECT * FROM users WHERE id = ?', [$u['id']]));
        pesan('sukses', 'Password diganti. Perangkat lain yang masih masuk sudah dikeluarkan.');
    } catch (DomainException $e) {
        pesan('gagal', $e->getMessage());
    }
    ke('akun.php');
}
kepala('Ganti password', 'akun');
?>
<h1>Ganti password</h1><p class="redup">Username Anda: <strong><?= h($u['username']) ?></strong></p>
<section class="kartu"><form method="post" class="isian satu"><?= csrf() ?>
<label>Password sekarang<input type="password" name="lama" required maxlength="72" autocomplete="current-password"></label>
<label>Password baru<input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"><small>Minimal 8 karakter.</small></label>
<label>Ulangi password baru<input type="password" name="ulang" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<button class="utama">Ganti password</button></form></section>
<?php kaki();
