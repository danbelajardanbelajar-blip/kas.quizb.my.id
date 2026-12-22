<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
$p = baris('SELECT p.*, w.nama, w.nomor_rumah, w.no_wa, w.token FROM pembayaran p JOIN warga w ON w.id = p.warga_id WHERE p.id = ? AND p.komunitas_id = ?',
    [(int) ($_GET['id'] ?? 0), $k['id']]) ?? berhenti(404, 'Pembayaran tidak ditemukan.');
if (dikirim()) {
    q('DELETE FROM pembayaran WHERE id = ?', [$p['id']]); // item dan baris kas ikut terhapus
    pesan('sukses', "Pembayaran {$p['nama']} dibatalkan dan dikeluarkan dari kas.");
    ke('warga_detail.php?id=' . $p['warga_id']);
}
$item = semua('SELECT i.*, u.nama FROM pembayaran_item i JOIN iuran u ON u.id = i.iuran_id WHERE i.pembayaran_id = ? ORDER BY u.nama, i.bulan', [$p['id']]);
$wa = "Terima kasih Bapak/Ibu {$p['nama']}. Pembayaran iuran {$k['nama']} sudah kami terima.\n\n"
    . implode("\n", array_map(fn($i) => "- {$i['nama']} " . namaBulan($i['bulan']) . ': ' . rp($i['nominal']), $item))
    . "\n\nTotal: " . rp($p['total']) . "\nTanggal: " . tgl($p['tanggal']) . " ({$p['metode']})\nNo. bukti: {$p['id']}\n\nRiwayat iuran: " . url('saya.php?t=' . $p['token']);
kepala('Bukti pembayaran', 'checklist');
?>
<a class="kembali" href="checklist.php"><?= ikon('kiri') ?>Checklist</a>
<section class="kartu bukti">
    <p class="redup"><?= h($k['nama']) ?> · Bukti no. <?= $p['id'] ?></p>
    <h1>Bukti pembayaran iuran</h1>
    <span class="stempel" aria-hidden="true">LUNAS</span>
    <dl><dt>Diterima dari</dt><dd><?= h($p['nama']) ?> <?= h($p['nomor_rumah']) ?></dd><dt>Tanggal</dt><dd><?= tgl($p['tanggal']) ?></dd><dt>Cara bayar</dt><dd><?= h($p['metode']) ?></dd><dt>Dicatat oleh</dt><dd><?= h($p['dicatat_oleh']) ?></dd></dl>
    <table><tbody><?php foreach ($item as $i): ?><tr><td><?= h($i['nama']) ?> <?= namaBulan($i['bulan']) ?></td><td class="kanan"><?= rp($i['nominal']) ?></td></tr><?php endforeach ?></tbody>
    <tfoot><tr><th>Total</th><th class="kanan"><?= rp($p['total']) ?></th></tr></tfoot></table>
</section>
<div class="aksi tanpa-cetak">
    <?php if ($p['no_wa']): ?><a class="tombol utama" target="_blank" rel="noopener" href="<?= h(tautanWa($p['no_wa'], $wa)) ?>"><?= ikon('pesan') ?>Kirim bukti lewat WA</a><?php endif ?>
    <button type="button" data-cetak><?= ikon('cetak') ?>Cetak</button>
    <form method="post"><?= csrf() ?><button class="bahaya" data-yakin="Batalkan pembayaran ini? Uangnya juga dikeluarkan dari kas.">Batalkan pembayaran</button></form>
</div>
<?php kaki();
