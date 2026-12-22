<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$u = wajibMasuk();
if (dikirim()) {
    $_SESSION['kid'] = (int) ($_POST['kid'] ?? 0); // hak akses diperiksa ulang oleh komunitas()
    if (komunitas()['id'] != $_SESSION['kid']) {
        pesan('gagal', 'Kas itu belum bisa dibuka karena paket Pro pemiliknya sudah habis.');
    }
}
ke('dashboard.php');
