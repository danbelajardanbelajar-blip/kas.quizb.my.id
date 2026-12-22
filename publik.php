<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$t = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
$k = baris('SELECT * FROM komunitas WHERE token = ? AND publik = 1', [$t]) ?? berhenti(404, 'Link kas ini tidak aktif.');
$ini = date('Y-m-01');
$bulan = min(bacaBulan($_GET['bulan'] ?? '') ?? $ini, $ini);
$d = dataLaporan($k, $bulan, $bulan, false);
$c = capaian((int) $k['id'], $bulan);
// Pembayaran warga digabung menjadi satu baris, supaya nama tidak tampil di link umum.
$iuran = array_filter($d['rows'], fn($r) => $r['pembayaran_id']);
$lain = array_filter($d['rows'], fn($r) => !$r['pembayaran_id']);
$l = fn($b) => 'publik.php?t=' . rawurlencode($t) . '&amp;bulan=' . substr($b, 0, 7);
kepala('Kas ' . $k['nama'], '', true);
?>
<h1><?= h($k['nama']) ?></h1><p class="antar">Laporan kas terbuka untuk warga</p>
<section class="saldo"><p>Saldo kas saat ini</p><strong><?= rp(saldo($k)) ?></strong></section>
<nav class="geser" aria-label="Pilih bulan"><a href="<?= $l(geserBulan($bulan, -1)) ?>" aria-label="<?= namaBulan(geserBulan($bulan, -1)) ?>"><?= ikon('kiri') ?></a><strong><?= namaBulan($bulan) ?></strong><?php if ($bulan < $ini): ?><a href="<?= $l(geserBulan($bulan, 1)) ?>" aria-label="<?= namaBulan(geserBulan($bulan, 1)) ?>"><?= ikon('kanan') ?></a><?php else: ?><span><?= ikon('kanan') ?></span><?php endif ?></nav>
<?php if ($c['wajib']): ?><section class="kartu"><h2>Iuran <?= namaBulan($bulan) ?></h2><p class="angka"><?= $c['persen'] ?>% warga sudah lunas</p><progress max="100" value="<?= $c['persen'] ?>"><?= $c['persen'] ?>%</progress></section><?php endif ?>
<dl class="ringkas"><div><dt>Saldo awal</dt><dd><?= rp($d['awal']) ?></dd></div><div><dt>Masuk</dt><dd class="masuk"><?= rp($d['total_masuk']) ?></dd></div><div><dt>Keluar</dt><dd class="keluar"><?= rp($d['total_keluar']) ?></dd></div><div><dt>Saldo akhir</dt><dd><?= rp($d['akhir']) ?></dd></div></dl>
<section class="kartu"><h2>Rincian</h2><?php if (!$d['rows']): ?><?php hampa('buku', 'Belum ada catatan di bulan ini', 'Pilih bulan lain untuk melihat catatannya.') ?><?php else: ?><table><tbody>
<?php if ($iuran): ?><tr><?= $lain ? '<td></td><td>' : '<td colspan="2">' ?>Iuran warga</td><td class="kanan masuk">+<?= rp(array_sum(array_column($iuran, 'nominal'))) ?></td></tr><?php endif ?>
<?php foreach ($lain as $r): ?><tr><td class="redup"><?= (int) substr($r['tanggal'], 8) ?></td><td><?= h($r['keterangan']) ?><br><small class="redup"><?= h($r['kategori']) ?></small></td><td class="kanan <?= $r['jenis'] ?>"><?= $r['jenis'] === 'masuk' ? '+' : '−' ?><?= rp($r['nominal']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?></section>
<p class="redup tengah"><?= $k['bendahara'] ? 'Bendahara: ' . h($k['bendahara']) . '. ' : '' ?>Dibuat dengan <a href="index.php"><?= APP_NAMA ?></a></p>
<?php kaki();
