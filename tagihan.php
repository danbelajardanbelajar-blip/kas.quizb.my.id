<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
$daftar = daftarTunggakan((int) $k['id']);
kepala('Tunggakan', 'tagihan');
?>
<h1>Tunggakan</h1>
<?php if (!$daftar): ?><section class="kartu"><p>Tidak ada tunggakan sampai <?= namaBulan(date('Y-m-01')) ?>.</p></section><?php else: ?>
<p><strong class="angka merah"><?= rp(array_sum(array_column($daftar, 'total'))) ?></strong> dari <?= count($daftar) ?> warga, sampai <?= namaBulan(date('Y-m-01')) ?>.</p>
<p class="redup">Tombol WA membuka chat dengan pesan yang sudah terisi. Anda tinggal menekan kirim.</p>
<section class="kartu"><label class="cari">Cari warga<input type="search" data-cari="#daftar"></label>
<table id="daftar"><thead><tr><th>Warga</th><th class="kanan">Jumlah</th><th></th></tr></thead><tbody>
<?php foreach ($daftar as $w): ?><tr><td><a href="warga_detail.php?id=<?= $w['id'] ?>"><?= h(trim($w['nomor_rumah'] . ' ' . $w['nama'])) ?></a><br><small class="redup"><?= h(mb_strimwidth(ringkasItem($w['item']), 0, 140, '…')) ?></small></td>
<td class="kanan merah"><?= rp($w['total']) ?></td>
<td class="kanan"><?php if ($w['no_wa']): ?><a class="tombol" target="_blank" rel="noopener" href="<?= h(tautanWa($w['no_wa'], pesanTagihan($k, $w))) ?>" data-terkirim>Ingatkan WA</a><?php else: ?><a href="warga_detail.php?id=<?= $w['id'] ?>">Isi nomor WA</a><?php endif ?></td></tr><?php endforeach ?>
</tbody></table></section><?php endif;
kaki();
