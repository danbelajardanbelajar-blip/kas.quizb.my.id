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
<header class="atas"><a class="merek" href="index.php"><img src="assets/ikon.svg" alt="" width="28" height="28"><?= APP_NAMA ?></a><a href="<?= $tujuan ?>"><?= $masuk ? 'Buka kas' : 'Masuk' ?></a></header>
<main>
<section class="sampul"><div><h1>Iuran warga tercatat, saldo kas terbuka</h1>
<p>Tandai siapa yang sudah bayar, ingatkan yang belum lewat WhatsApp, dan bagikan satu link untuk menjawab "uang kas tinggal berapa?"</p>
<a class="tombol utama" href="<?= $tujuan ?>"><?= $masuk ? 'Buka kas' : 'Mulai gratis' ?></a><p class="redup">Gratis untuk <?= BATAS_GRATIS ?> warga. Cukup daftar dengan username dan password.</p></div>
<div class="kartu contoh" aria-label="Contoh kartu iuran"><p><strong>Iuran Keamanan</strong><br><span class="redup">RT 03, contoh</span></p><table class="buku"><thead><tr><th></th><?php foreach (array_slice(BULAN, 0, 6) as $b): ?><th><?= mb_substr($b, 0, 3) ?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach ($nama as $i => $n): ?><tr><th><?= $n ?></th><?php foreach ($cap[$i] as $c): ?><td><?= $c ? '<span class="cap">✓</span>' : '<span class="kotak telat"><span></span></span>' ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></div></section>
<section class="tiga"><div><h2>Checklist per bulan</h2><p>Ketuk bulan yang dibayar, termasuk beberapa bulan sekaligus. Uangnya langsung masuk ke catatan kas.</p></div>
<div><h2>Pengingat WhatsApp</h2><p>Pesan sudah berisi nama, rincian, dan total tunggakan. Anda tinggal menekan kirim dari nomor sendiri.</p></div>
<div><h2>Link transparansi</h2><p>Warga melihat saldo, pemasukan, dan pengeluaran tanpa perlu akun. Nama penunggak tidak ditampilkan.</p></div></section>
<h2 id="harga">Harga</h2>
<div class="tiga harga"><section class="kartu"><h3>Gratis</h3><p class="angka">Rp0</p><p>Sampai <?= BATAS_GRATIS ?> warga, dengan checklist, pengingat WA, link kas, serta laporan PDF dan Word.</p></section>
<?php foreach (PAKET as $p): ?><section class="kartu"><h3><?= $p['nama'] ?></h3><p class="angka"><?= rp($p['harga']) ?></p><p>Untuk <?= $p['hari'] ?> hari. Warga tanpa batas dan bisa menambah pengurus.</p></section><?php endforeach ?></div>
<p class="redup">Akun baru bisa mencoba semua fitur Pro selama <?= HARI_TRIAL ?> hari. Tidak ada penagihan otomatis.</p>
</main>
<footer><a href="syarat.php">Syarat dan pengembalian dana</a><a href="privasi.php">Privasi</a><?php if ($wa): ?><a href="https://wa.me/<?= $wa ?>">WhatsApp <?= h(env('KONTAK_WA')) ?></a><?php endif ?><?php if (env('KONTAK_EMAIL')): ?><a href="mailto:<?= h(env('KONTAK_EMAIL')) ?>"><?= h(env('KONTAK_EMAIL')) ?></a><?php endif ?></footer>
</body></html>
