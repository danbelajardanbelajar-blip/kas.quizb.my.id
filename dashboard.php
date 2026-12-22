<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
$kid = (int) $k['id'];
$bulan = date('Y-m-01');
$c = capaian($kid, $bulan);
$tunggak = daftarTunggakan($kid);
$adaWarga = nilai('SELECT COUNT(*) FROM warga WHERE komunitas_id = ?', [$kid]);
$adaIuran = nilai('SELECT COUNT(*) FROM iuran WHERE komunitas_id = ?', [$kid]);
$kas = semua('SELECT * FROM kas WHERE komunitas_id = ? ORDER BY tanggal DESC, id DESC LIMIT 6', [$kid]);
kepala('Beranda', 'dashboard');
?>
<section class="saldo">
    <p>Saldo kas</p>
    <strong><?= rp(saldo($k)) ?></strong>
</section>
<?php if (!$adaWarga || !$adaIuran): ?>
<section class="kartu">
    <h2>Mulai dari sini</h2>
    <ol class="langkah">
        <li class="<?= $adaIuran ? 'beres' : '' ?>"><a href="iuran.php">Buat jenis iuran</a>, misalnya Keamanan Rp50.000 per bulan</li>
        <li class="<?= $adaWarga ? 'beres' : '' ?>"><a href="warga.php">Masukkan data warga</a>, satu per satu atau dari Excel</li>
        <li>Tandai yang sudah bayar di <a href="checklist.php">Checklist</a></li>
    </ol>
</section>
<?php else: ?>
<div class="dua">
    <section class="kartu">
        <h2>Iuran <?= namaBulan($bulan) ?></h2>
        <p class="angka"><?= $c['lunas'] ?> dari <?= $c['wajib'] ?> warga lunas</p>
        <progress max="100" value="<?= $c['persen'] ?>"><?= $c['persen'] ?>%</progress>
        <p class="redup"><?= rp($c['terkumpul']) ?> terkumpul dari <?= rp($c['target']) ?></p>
        <a href="checklist.php">Buka checklist</a>
    </section>
    <section class="kartu">
        <h2>Tunggakan</h2>
        <p class="angka<?= $tunggak ? ' merah' : '' ?>"><?= rp(array_sum(array_column($tunggak, 'total'))) ?></p>
        <p class="redup"><?= $tunggak ? count($tunggak) . ' warga, termasuk tagihan bulan ini' : 'Semua warga sudah lunas.' ?></p>
        <?php if ($tunggak): ?><a href="tagihan.php">Lihat dan ingatkan</a><?php endif ?>
    </section>
</div>
<?php endif ?>
<section class="kartu">
    <h2>Link transparansi kas</h2>
    <?php if ($k['publik']): $l = url('publik.php?t=' . $k['token']); ?>
        <p class="redup">Bagikan ke grup warga. Isinya saldo dan arus kas, tanpa nama penunggak.</p>
        <div class="salin"><input readonly value="<?= h($l) ?>" aria-label="Link transparansi"><button type="button" data-salin>Salin</button>
        <a class="tombol" href="<?= h(tautanWa('', "Laporan kas {$k['nama']} bisa dilihat di sini:\n$l")) ?>" target="_blank" rel="noopener">Kirim ke WA</a></div>
    <?php else: ?><p class="redup">Link sedang dimatikan. Pemilik akun bisa menyalakannya di Pengaturan.</p><?php endif ?>
</section>
<section class="kartu">
    <h2>Kas terbaru</h2>
    <?php if (!$kas): ?><p class="redup">Belum ada catatan kas.</p><?php else: ?>
    <table><tbody><?php foreach ($kas as $r): ?>
        <tr><td class="redup"><?= tgl($r['tanggal']) ?></td><td><?= h($r['keterangan']) ?></td>
        <td class="kanan <?= $r['jenis'] ?>"><?= $r['jenis'] === 'masuk' ? '+' : '−' ?><?= rp($r['nominal']) ?></td></tr>
    <?php endforeach ?></tbody></table><a href="kas.php">Semua catatan kas</a><?php endif ?>
</section>
<?php kaki();
