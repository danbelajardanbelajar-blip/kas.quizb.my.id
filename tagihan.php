<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
$daftar = daftarTunggakan((int) $k['id']);
kepala('Tunggakan', 'tagihan');
?>
<h1>Tunggakan</h1>
<?php if (!$daftar): ?><section class="kartu"><?php hampa('cek', 'Semua warga sudah lunas', 'Tidak ada tunggakan sampai ' . namaBulan(date('Y-m-01')) . '.') ?></section><?php else: ?>
<dl class="ringkas"><div><dt>Total tunggakan</dt><dd class="merah"><?= rp(array_sum(array_column($daftar, 'total'))) ?></dd></div><div><dt>Belum lunas</dt><dd><?= count($daftar) ?> warga</dd></div><div><dt>Dihitung sampai</dt><dd><?= namaBulan(date('Y-m-01')) ?></dd></div></dl>
<p class="redup">Tombol WA membuka chat dengan pesan yang sudah terisi. Anda tinggal menekan kirim.</p>
<section class="kartu"><label class="cari"><input type="search" data-cari="#daftar" placeholder="Cari nama atau nomor rumah" aria-label="Cari warga"></label>
<table id="daftar" class="tagih"><thead><tr><th>Warga</th><th class="kanan">Jumlah</th><th></th></tr></thead><tbody>
<?php foreach ($daftar as $w): ?><tr><td><a class="nama-warga" href="warga_detail.php?id=<?= $w['id'] ?>"><?= h(trim($w['nomor_rumah'] . ' ' . $w['nama'])) ?></a><br><small class="redup"><?= h(mb_strimwidth(ringkasItem($w['item']), 0, 140, '…')) ?></small></td>
<td class="kanan merah"><strong><?= rp($w['total']) ?></strong></td>
<td class="kanan"><?php if ($w['no_wa']): ?><a class="tombol kecil" target="_blank" rel="noopener" href="<?= h(tautanWa($w['no_wa'], pesanTagihan($k, $w))) ?>" data-terkirim><?= ikon('pesan') ?>Ingatkan WA</a><?php else: ?><a class="tombol kecil" href="warga_detail.php?id=<?= $w['id'] ?>">Isi nomor WA</a><?php endif ?></td></tr><?php endforeach ?>
</tbody></table></section><?php endif;
kaki();
