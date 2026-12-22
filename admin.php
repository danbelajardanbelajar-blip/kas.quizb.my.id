<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/midtrans.php';
require __DIR__ . '/includes/akun.php';
$u = wajibMasuk();
if (!$u['is_admin']) {
    berhenti(403, 'Halaman ini hanya untuk admin.');
}
if (dikirim()) {
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['aksi'] ?? '') === 'reset') {
        $x = baris('SELECT * FROM users WHERE id = ?', [$id]);
        if (!$x || $id === (int) $u['id'] || ($sandi = resetPassword($id)) === null) {
            pesan('gagal', 'Password akun itu tidak bisa direset di sini.');
        } else {
            pesan('sukses', "Password sementara {$x['username']}: $sandi (hanya tampil sekali). Minta pemiliknya segera mengganti lewat menu Ganti password.");
        }
        ke('admin.php');
    }
    $hari = (int) ($_POST['hari'] ?? 0);
    if ($hari >= 1 && $hari <= 730 && baris('SELECT id FROM users WHERE id = ?', [$id])) {
        tambahPro($id, $hari);
        pesan('sukses', "Masa Pro ditambah $hari hari.");
    } else {
        pesan('gagal', 'Isi jumlah hari antara 1 dan 730.');
    }
    ke('admin.php');
}
$cari = is_string($_GET['cari'] ?? null) ? trim($_GET['cari']) : '';
$users = semua('SELECT u.*, k.nama AS kas, (SELECT COUNT(*) FROM warga w WHERE w.komunitas_id = k.id) AS warga FROM users u LEFT JOIN komunitas k ON k.pemilik_id = u.id
    WHERE (u.google_id IS NULL OR u.google_id NOT LIKE \'demo-%\') AND (u.email LIKE ? OR u.username LIKE ? OR u.nama LIKE ?) ORDER BY u.id DESC LIMIT 200', ["%$cari%", "%$cari%", "%$cari%"]);
$bayar = semua('SELECT b.*, u.email, u.username FROM langganan_bayar b JOIN users u ON u.id = b.user_id ORDER BY b.id DESC LIMIT 50');
kepala('Admin', 'admin');
?>
<h1>Panel admin</h1>
<dl class="ringkas"><div><dt>Pengguna</dt><dd><?= nilai("SELECT COUNT(*) FROM users WHERE google_id IS NULL OR google_id NOT LIKE 'demo-%'") ?></dd></div><div><dt>Pro aktif</dt><dd><?= nilai('SELECT COUNT(*) FROM users WHERE pro_sampai > ?', [sekarang()]) ?></dd></div>
<div><dt>Pendapatan bulan ini</dt><dd><?= rp(nilai("SELECT COALESCE(SUM(jumlah),0) FROM langganan_bayar WHERE status = 'PAID' AND dibayar >= ?", [date('Y-m-01')])) ?></dd></div><div><dt>Total pendapatan</dt><dd><?= rp(nilai("SELECT COALESCE(SUM(jumlah),0) FROM langganan_bayar WHERE status = 'PAID'")) ?></dd></div></dl>
<section class="kartu"><h2>Pengguna</h2><form class="saring"><label>Cari nama, username, atau email <input type="search" name="cari" value="<?= h($cari) ?>"></label><button>Cari</button></form>
<div class="gulir"><table><thead><tr><th>Pengguna</th><th>Kas</th><th>Coba sampai</th><th>Pro sampai</th><th>Tambah Pro</th><th>Password</th></tr></thead><tbody><?php foreach ($users as $x): ?><tr><td><?= h($x['nama']) ?><br><small class="redup"><?= h($x['email'] ?: $x['username']) ?></small></td><td><?= h($x['kas'] ?? '-') ?><br><small class="redup"><?= (int) $x['warga'] ?> warga</small></td><td><?= tgl($x['trial_sampai']) ?></td><td><?= tgl($x['pro_sampai']) ?></td>
<td><form method="post" class="baris"><?= csrf() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><input type="number" name="hari" min="1" max="730" value="30" aria-label="Jumlah hari"><button>Tambah</button></form></td>
<td><?php if ($x['username'] !== null && $x['id'] != $u['id']): ?><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button name="aksi" value="reset" data-yakin="Reset password <?= h($x['username']) ?>? Password lamanya tidak berlaku lagi.">Reset</button></form><?php endif ?></td></tr><?php endforeach ?></tbody></table></div></section>
<section class="kartu"><h2>Pembayaran terbaru</h2><?php if (!$bayar): ?><p class="redup">Belum ada pembayaran.</p><?php else: ?><div class="gulir"><table><tbody><?php foreach ($bayar as $b): ?><tr><td><?= tgl($b['dibuat']) ?></td><td><?= h($b['email'] ?: $b['username']) ?><br><small class="redup"><?= h($b['order_id']) ?></small></td><td class="kanan"><?= rp($b['jumlah']) ?></td><td><?= h($b['status']) ?></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
<?php kaki();
