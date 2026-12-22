<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = wajibPemilik();
if (dikirim()) {
    tolakDemo(wajibMasuk(), 'pengurus.php');
    if ($hapus = (int) ($_POST['hapus'] ?? 0)) {
        q('DELETE FROM pengurus WHERE id = ? AND komunitas_id = ?', [$hapus, $k['id']]);
        pesan('sukses', 'Akses pengurus dicabut.');
        ke('pengurus.php');
    }
    if (!$k['pro']) {
        pesan('gagal', 'Menambah pengurus memerlukan paket Pro.');
        ke('billing.php');
    }
    $u = wajibMasuk();
    $email = strtolower(teks('email', 190));
    if ($email === '' || $email === strtolower($u['email'])) {
        pesan('gagal', 'Isi email Google pengurus lain.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        pesan('gagal', 'Email itu tidak sah.');
    } elseif (nilai('SELECT 1 FROM pengurus WHERE komunitas_id = ? AND email = ?', [$k['id'], $email])) {
        pesan('gagal', 'Orang itu sudah menjadi pengurus.');
    } else {
        q('INSERT INTO pengurus (komunitas_id, email, dibuat) VALUES (?,?,?)', [$k['id'], $email, sekarang()]);
        pesan('sukses', "Akses diberikan. Minta $email masuk ke " . url('login.php') . ' dengan akun Google itu.');
    }
    ke('pengurus.php');
}
$daftar = semua('SELECT * FROM pengurus WHERE komunitas_id = ? ORDER BY email', [$k['id']]);
kepala('Pengurus', 'pengurus');
?>
<div class="judul"><h1>Pengurus</h1><button type="button" class="utama" data-modal="tambah"><?= ikon('tambah') ?>Tambah pengurus</button></div><p class="antar">Pengurus bisa mencatat iuran dan kas. Pengaturan dan langganan tetap hanya milik Anda.</p>
<section class="kartu"><?php if (!$daftar): ?><?php hampa('warga', 'Belum ada pengurus lain', 'Ajak sekretaris atau ketua RT dengan email Google mereka.') ?><?php else: ?><table><tbody><?php foreach ($daftar as $p): ?><tr><td><?= h($p['email']) ?></td><td class="kanan"><form method="post"><?= csrf() ?><button class="bahaya kecil" name="hapus" value="<?= $p['id'] ?>" data-yakin="Cabut akses pengurus ini?">Cabut akses</button></form></td></tr><?php endforeach ?></tbody></table><?php endif ?></section>
<?php modalBuka('tambah', 'Tambah pengurus') ?><form method="post" class="isian satu"><?= csrf() ?><label>Email Google<input type="email" name="email" autofocus required maxlength="190" autocapitalize="none" spellcheck="false"></label><button class="utama">Beri akses</button></form>
<?php modalTutup() ?>
<?php kaki();
