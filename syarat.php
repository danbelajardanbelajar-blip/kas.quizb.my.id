<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
kepala('Syarat layanan', '', true);
?>
<article class="kartu artikel"><h1>Syarat layanan dan pengembalian dana</h1>
<h2>Layanan</h2><p><?= APP_NAMA ?> adalah alat pencatatan iuran dan kas. Kami tidak menerima, menyimpan, atau menyalurkan uang iuran warga. Uang iuran dibayarkan langsung ke pengurus masing-masing.</p>
<h2>Tanggung jawab pengurus</h2><p>Pengurus bertanggung jawab atas kebenaran catatan, atas izin memakai data warga, dan atas link yang dibagikannya.</p>
<h2>Harga</h2><ul><li>Gratis sampai <?= BATAS_GRATIS ?> warga aktif.</li><?php foreach (PAKET as $p): ?><li><?= $p['nama'] ?>: <?= rp($p['harga']) ?> untuk <?= $p['hari'] ?> hari.</li><?php endforeach ?></ul>
<p>Paket tidak diperpanjang otomatis. Setelah masa aktif habis, data tetap bisa dibuka. Pencatatan baru berhenti bila warga aktif melebihi batas gratis.</p>
<h2>Pengembalian dana</h2><p>Pengembalian dana bisa diminta dalam 7 hari sejak pembayaran bila fitur Pro tidak bisa dipakai karena gangguan dari kami, atau bila terjadi pembayaran ganda. Hubungi kontak di halaman depan dengan menyertakan nomor pesanan.</p></article>
<?php kaki();
