<?php
require __DIR__ . '/includes/app.php';
$masuk = pengguna() !== null;
$tujuan = $masuk ? 'dashboard.php' : 'login.php';
$wa = rapikanWa(env('KONTAK_WA'));
$nama = ['A-1 Budi', 'A-2 Siti', 'A-3 Joko', 'A-4 Rina'];
$cap = [[1, 1, 1, 1, 1, 1], [1, 1, 1, 1, 1, 0], [1, 1, 1, 0, 0, 0], [1, 1, 1, 1, 1, 1]];
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>KasWarga: catat iuran dan kas RT/RW</title>
<meta name="description" content="Catat iuran bulanan warga, kirim pengingat lewat WhatsApp, dan bagikan saldo kas RT/RW secara terbuka. Gratis sampai 15 warga.">
<link rel="icon" href="assets/ikon.svg" type="image/svg+xml"><link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>"></head>
<body class="depan">
<header class="atas garis"><a class="merek" href="index.php"><img src="assets/ikon.svg" alt="" width="30" height="30"><?= APP_NAMA ?></a><a class="tombol kecil" href="<?= $tujuan ?>"><?= $masuk ? 'Buka kas' : 'Masuk' ?></a></header>
<main>
<section class="sampul"><div><h1>Iuran warga tercatat, saldo kas terbuka</h1>
<p class="antar">Tandai siapa yang sudah bayar, ingatkan yang belum lewat WhatsApp, dan bagikan satu link untuk menjawab "uang kas tinggal berapa?"</p>
<div class="aksi"><a class="tombol utama" href="<?= $tujuan ?>"><?= $masuk ? 'Buka kas' : 'Mulai gratis' ?></a><?php if (!$masuk): ?><form method="post" action="login.php"><?= csrf() ?><button name="aksi" value="demo">Coba akun demo</button></form><?php endif ?></div><p class="redup">Gratis untuk <?= BATAS_GRATIS ?> warga. Cukup masuk dengan akun Google.</p></div>
<div class="kartu contoh" aria-label="Contoh kartu iuran"><p><strong>Iuran Keamanan</strong><br><span class="redup">RT 03, contoh</span></p><table class="buku"><thead><tr><th></th><?php foreach (array_slice(BULAN, 0, 6) as $b): ?><th><?= mb_substr($b, 0, 3) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach ($nama as $i => $n): ?><tr><th><?= $n ?></th><?php foreach ($cap[$i] as $c): ?><td><?= $c ? '<span class="cap">✓</span>' : '<span class="kotak telat"><span></span></span>' ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></div></section>
<section class="bagian"><h2>Fitur utama</h2><div class="fitur"><div><?= ikon('daftar') ?><h3>Checklist per bulan</h3><p>Ketuk bulan yang dibayar, termasuk beberapa bulan sekaligus. Uangnya langsung masuk ke catatan kas.</p></div>
<div><?= ikon('pesan') ?><h3>Pengingat WhatsApp</h3><p>Pesan sudah berisi nama, rincian, dan total tunggakan. Anda tinggal menekan kirim dari nomor sendiri.</p></div>
<div><?= ikon('tautan') ?><h3>Link transparansi</h3><p>Warga melihat saldo, pemasukan, dan pengeluaran tanpa perlu akun. Nama penunggak tidak ditampilkan.</p></div></div></section>
<section class="bagian" id="harga"><h2>Harga</h2>
<div class="tiga harga"><section class="kartu"><h3>Gratis</h3><p class="angka">Rp0</p><p>selamanya</p><ul><li><?= ikon('cek') ?>Sampai <?= BATAS_GRATIS ?> warga</li><li><?= ikon('cek') ?>Checklist dan pengingat WA</li><li><?= ikon('cek') ?>Link kas untuk warga</li><li><?= ikon('cek') ?>Laporan PDF dan Word</li></ul><a class="tombol" href="<?= $tujuan ?>"><?= $masuk ? 'Buka kas' : 'Mulai gratis' ?></a></section>
<?php foreach (PAKET as $kode => $p): ?><section class="kartu<?= $kode === 'tahunan' ? ' unggul' : '' ?>"><h3><?= $p['nama'] ?></h3><?php if ($kode === 'tahunan'): ?><span class="lencana ungu">Hemat <?= rp(PAKET['bulanan']['harga'] * 12 - $p['harga']) ?></span><?php endif ?><p class="angka"><?= rp($p['harga']) ?></p><p>untuk <?= $p['hari'] ?> hari</p><ul><li><?= ikon('cek') ?>Semua fitur Gratis</li><li><?= ikon('cek') ?>Warga tanpa batas</li><li><?= ikon('cek') ?>Bisa menambah pengurus</li></ul><a class="tombol<?= $kode === 'tahunan' ? ' utama' : '' ?>" href="<?= $masuk ? 'billing.php' : 'login.php' ?>">Pilih <?= $p['nama'] ?></a></section><?php endforeach ?></div>
<p class="redup">Akun baru bisa mencoba semua fitur Pro selama <?= HARI_TRIAL ?> hari. Tidak ada penagihan otomatis.</p></section>
</main>
<footer><a href="syarat.php">Syarat dan pengembalian dana</a><a href="privasi.php">Privasi</a><?php if ($wa): ?><a href="https://wa.me/<?= $wa ?>">WhatsApp <?= h(env('KONTAK_WA')) ?></a><?php endif ?><?php if (env('KONTAK_EMAIL')): ?><a href="mailto:<?= h(env('KONTAK_EMAIL')) ?>"><?= h(env('KONTAK_EMAIL')) ?></a><?php endif ?></footer>
</body></html>
