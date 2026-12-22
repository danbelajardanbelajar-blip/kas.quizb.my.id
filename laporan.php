<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/laporan.php';
$k = komunitas();
$dari = bacaBulan($_GET['dari'] ?? '') ?? date('Y-m-01');
$sampai = max($dari, bacaBulan($_GET['sampai'] ?? '') ?? $dari);
$d = dataLaporan($k, $dari, $sampai, isset($_GET['tunggakan']));
$bentuk = $_GET['bentuk'] ?? '';
if ($bentuk === 'pdf' || $bentuk === 'word') {
    require __DIR__ . '/vendor/autoload.php';
    $isi = $bentuk === 'pdf' ? laporanPdf($d) : laporanWord($d);
    $nama = 'laporan-kas-' . substr($dari, 0, 7) . ($sampai !== $dari ? '-sampai-' . substr($sampai, 0, 7) : '') . ($bentuk === 'pdf' ? '.pdf' : '.docx');
    header('Content-Type: ' . ($bentuk === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
    header('Content-Disposition: attachment; filename="' . $nama . '"');
    header('Content-Length: ' . strlen($isi));
    echo $isi;
    exit;
}
kepala('Laporan', 'laporan');
?>
<div class="judul"><h1>Laporan</h1><div><button form="saring" name="bentuk" value="pdf"><?= ikon('unduh') ?>Unduh PDF</button><button form="saring" name="bentuk" value="word"><?= ikon('unduh') ?>Unduh Word</button></div></div>
<form class="saring" id="saring" method="get">
    <label>Dari <input type="month" name="dari" required pattern="20\d\d-\d\d" value="<?= substr($dari, 0, 7) ?>"></label>
    <label>Sampai <input type="month" name="sampai" required pattern="20\d\d-\d\d" value="<?= substr($sampai, 0, 7) ?>"></label>
    <label class="centang"><input type="checkbox" name="tunggakan" <?= isset($_GET['tunggakan']) ? 'checked' : '' ?>> Sertakan daftar tunggakan</label>
    <button class="utama">Tampilkan</button>
</form>
<section class="kartu laporan"><?= laporanHtml($d) ?></section>
<?php kaki();
