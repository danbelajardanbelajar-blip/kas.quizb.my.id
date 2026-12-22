<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/midtrans.php';
$k = wajibPemilik();
$u = wajibMasuk();
if (dikirim()) {
    tolakDemo($u, 'billing.php');
    $paket = $_POST['paket'] ?? '';
    if (is_string($paket) && isset(PAKET[$paket]) && midtransSiap() && ($tujuan = buatCheckout($u, $paket))) {
        ke($tujuan);
    }
    pesan('gagal', 'Halaman pembayaran belum bisa dibuka. Coba lagi beberapa saat lagi.');
    ke('billing.php');
}
// Cadangan bila notifikasi Midtrans terlambat: tanyakan pesanan terakhir yang belum lunas.
$b = baris("SELECT * FROM langganan_bayar WHERE user_id = ? AND status = 'UNPAID' ORDER BY id DESC LIMIT 1", [$u['id']]);
if ($b && midtransSiap() && cekKeMidtrans($b) === 'PAID') {
    pesan('sukses', 'Pembayaran diterima. Paket Pro sudah aktif.');
    ke('billing.php');
}
$riwayat = semua('SELECT * FROM langganan_bayar WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]);
$status = ['PAID' => 'Lunas', 'UNPAID' => 'Menunggu', 'EXPIRED' => 'Kedaluwarsa', 'FAILED' => 'Gagal', 'REFUND' => 'Dikembalikan'];
$sekarang = sekarang();
$hemat = PAKET['bulanan']['harga'] * 12 - PAKET['tahunan']['harga'];
kepala('Langganan', 'billing');
?>
<h1>Langganan</h1>
<section class="kartu"><h2>Paket Anda</h2>
<?php if (($u['pro_sampai'] ?? '') > $sekarang): ?><p class="angka">Pro</p><p>Aktif sampai <?= tgl($u['pro_sampai']) ?>.</p>
<?php elseif ($u['trial_sampai'] > $sekarang): ?><p class="angka">Masa coba Pro</p><p>Sampai <?= tgl($u['trial_sampai']) ?>. Setelah itu tetap gratis untuk <?= BATAS_GRATIS ?> warga.</p>
<?php else: ?><p class="angka">Gratis</p><p><?= jumlahAktif((int) $k['id']) ?> dari <?= BATAS_GRATIS ?> warga aktif.</p><?php endif ?></section>
<?php if (!midtransSiap()): ?><p class="pesan awas">Pembayaran belum tersedia saat ini.</p><?php endif ?>
<div class="dua harga"><?php foreach (PAKET as $kode => $p): ?><section class="kartu<?= $kode === 'tahunan' ? ' unggul' : '' ?>"><h2><?= $p['nama'] ?></h2><?php if ($kode === 'tahunan'): ?><span class="lencana ungu">Hemat <?= rp($hemat) ?></span><?php endif ?><p class="angka"><?= rp($p['harga']) ?></p>
<p>untuk <?= $p['hari'] ?> hari</p><ul><li><?= ikon('cek') ?>Warga tanpa batas</li><li><?= ikon('cek') ?>Bisa menambah pengurus</li></ul>
<form method="post"><?= csrf() ?><button class="<?= $kode === 'tahunan' ? 'utama' : '' ?>" name="paket" value="<?= $kode ?>"<?= midtransSiap() ? '' : ' disabled' ?>>Pilih <?= $p['nama'] ?></button></form></section><?php endforeach ?></div>
<p class="redup">Masa aktif ditambahkan setelah sisa masa coba atau Pro Anda. Tidak ada penagihan otomatis.</p>
<?php if ($riwayat): ?><section class="kartu"><h2>Riwayat pembayaran</h2><table><tbody><?php foreach ($riwayat as $r): ?><tr><td><?= tgl($r['dibuat']) ?><br><small class="redup"><?= h($r['order_id']) ?></small></td><td><?= h(PAKET[$r['paket']]['nama'] ?? $r['paket']) ?></td><td class="kanan"><?= rp($r['jumlah']) ?></td>
<td class="kanan"><span class="lencana<?= $r['status'] === 'PAID' ? ' hijau' : '' ?>"><?= $status[$r['status']] ?? h($r['status']) ?></span><?php if ($r['status'] === 'UNPAID' && $r['checkout_url']): ?><br><a href="<?= h($r['checkout_url']) ?>">Bayar</a><?php endif ?></td></tr><?php endforeach ?></tbody></table></section><?php endif;
kaki();
