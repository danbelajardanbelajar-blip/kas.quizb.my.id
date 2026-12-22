<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
$kid = (int) $k['id'];
$iuran = daftarIuran($kid);
$i = $iuran[(int) ($_GET['iuran'] ?? 0)] ?? (reset($iuran) ?: null);
$tahun = max(2000, min(2099, (int) ($_GET['tahun'] ?? date('Y'))));
$ini = date('Y-m-01');
$batas = geserBulan($ini, 24);
kepala('Checklist', 'checklist');
if (!$i): ?>
<h1>Checklist iuran</h1><section class="kartu"><?php hampa('daftar', 'Belum ada iuran', 'Buat jenis iuran dulu, lalu daftar warga akan muncul di sini.', '<a class="tombol utama" href="iuran.php">Buat iuran</a>') ?></section>
<?php kaki(); exit; endif;
$lunas = petaLunas($kid);
$warga = array_filter(semuaWarga($kid), fn($w) => !$w['selesai_bulan'] || $w['selesai_bulan'] >= "$tahun-01-01");
?>
<h1>Checklist iuran</h1>
<form class="saring" method="get" data-otomatis>
    <label>Iuran <select name="iuran"><?php foreach ($iuran as $x): ?><option value="<?= $x['id'] ?>"<?= $x['id'] == $i['id'] ? ' selected' : '' ?>><?= h($x['nama']) ?></option><?php endforeach ?></select></label>
    <label>Tahun <select name="tahun"><?php for ($t = (int) date('Y') + 2; $t >= min($tahun, (int) substr($i['mulai_bulan'], 0, 4), (int) date('Y') - 1); $t--): ?><option<?= $t === $tahun ? ' selected' : '' ?>><?= $t ?></option><?php endfor ?></select></label>
    <noscript><button>Tampilkan</button></noscript>
    <label class="longgar">Cari <input type="search" data-cari="#kartu-iuran" placeholder="Nama atau nomor rumah"></label>
</form>
<p class="petunjuk"><span><i class="lunas"></i>Lunas</span><span><i></i>Belum dibayar</span><span><i class="nanti"></i>Bulan mendatang</span><span>Ketuk kotak untuk mencatat, ketuk cap untuk melihat bukti.</span></p>
<form method="post" action="bayar.php" data-catat><?= csrf() ?>
<input type="hidden" name="kembali" value="checklist.php?iuran=<?= $i['id'] ?>&amp;tahun=<?= $tahun ?>">
<?php if ($warga): ?><div class="gulir bingkai"><table class="buku" id="kartu-iuran">
<thead><tr><th scope="col">Warga</th><?php foreach (BULAN as $n => $b): ?><th scope="col"<?= sprintf('%d-%02d-01', $tahun, $n) === $ini ? ' class="kini"' : '' ?>><?= mb_substr($b, 0, 3) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach ($warga as $w): ?><tr><th scope="row"><a href="warga_detail.php?id=<?= $w['id'] ?>"><small><?= h($w['nomor_rumah']) ?></small> <?= h($w['nama']) ?></a></th>
<?php foreach (BULAN as $n => $nb):
    $b = sprintf('%d-%02d-01', $tahun, $n);
    $pid = $lunas["{$w['id']}:{$i['id']}:$b"] ?? null; ?>
<td><?php if ($pid): ?><a class="cap" href="pembayaran.php?id=<?= $pid ?>" title="Lunas <?= namaBulan($b) ?>" aria-label="Lunas <?= namaBulan($b) ?>, <?= h($w['nama']) ?>">✓</a>
<?php elseif ($b <= $batas && wajibBayar($i, $w, $b)): ?><label class="kotak<?= $b <= $ini ? ' telat' : '' ?>"><input type="checkbox" name="pilih[]" value="<?= "{$w['id']}:{$i['id']}:" . substr($b, 0, 7) ?>" data-nominal="<?= tarif($i, $b) ?>" aria-label="<?= h($w['nama']) ?> <?= namaBulan($b) ?>"><span></span></label>
<?php else: ?><span class="kosong" title="Tidak ditagih">·</span><?php endif ?></td>
<?php endforeach ?></tr><?php endforeach ?></tbody></table></div>
<?php else: ?><section class="kartu"><?php hampa('warga', 'Belum ada warga', 'Tambahkan warga untuk mulai menandai iuran.', '<a class="tombol utama" href="warga.php">Tambah warga</a>') ?></section><?php endif ?>
<?php bilahCatat() ?></form>
<?php kaki();
