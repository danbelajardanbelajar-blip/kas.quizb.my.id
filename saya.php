<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$t = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
$w = baris('SELECT * FROM warga WHERE token = ?', [$t]) ?? berhenti(404, 'Link ini tidak berlaku. Minta link baru ke bendahara.');
$k = baris('SELECT * FROM komunitas WHERE id = ?', [$w['komunitas_id']]);
$kid = (int) $k['id'];
$item = belumBayar($w, daftarIuran($kid), petaLunas($kid, (int) $w['id']), date('Y-m-01'));
$riwayat = semua('SELECT p.tanggal, i.bulan, i.nominal, u.nama FROM pembayaran_item i JOIN pembayaran p ON p.id = i.pembayaran_id JOIN iuran u ON u.id = i.iuran_id WHERE i.warga_id = ? ORDER BY i.bulan DESC, u.nama LIMIT 36', [$w['id']]);
kepala('Iuran saya', '', true);
?>
<h1><?= h($w['nama']) ?> <small class="redup"><?= h($w['nomor_rumah']) ?></small></h1><p class="antar"><?= h($k['nama']) ?></p>
<section class="kartu"><h2>Belum dibayar</h2>
<?php if (!$item): ?><p class="angka masuk">Lunas</p><p class="redup">Tidak ada tagihan sampai <?= namaBulan(date('Y-m-01')) ?>.</p><?php else: ?>
<p class="angka merah"><?= rp(array_sum(array_column($item, 'nominal'))) ?></p>
<table><tbody><?php foreach ($item as $i): ?><tr><td><?= h($i['nama']) ?> <?= namaBulan($i['bulan']) ?></td><td class="kanan"><?= rp($i['nominal']) ?></td></tr><?php endforeach ?></tbody></table>
<?php if ($k['info_bayar']): ?><h2>Cara membayar</h2><p><?= nl2br(h($k['info_bayar'])) ?></p><?php endif; endif ?></section>
<section class="kartu"><h2>Sudah dibayar</h2><?php if (!$riwayat): ?><?php hampa('buku', 'Belum ada pembayaran', 'Pembayaran yang dicatat bendahara akan muncul di sini.') ?><?php else: ?>
<table><tbody><?php foreach ($riwayat as $r): ?><tr><td><?= h($r['nama']) ?> <?= namaBulan($r['bulan']) ?><br><small class="redup">dibayar <?= tgl($r['tanggal']) ?></small></td><td class="kanan"><?= rp($r['nominal']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?></section>
<?php if ($k['publik']): ?><p class="tengah"><a href="publik.php?t=<?= h($k['token']) ?>">Lihat kas <?= h($k['nama']) ?></a></p><?php endif;
kaki();
