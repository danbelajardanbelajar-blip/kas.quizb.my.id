<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
if (!dikirim()) {
    ke('checklist.php');
}
wajibBisaCatat($k);
$kembali = $_POST['kembali'] ?? '';
if (!is_string($kembali) || !preg_match('/^(checklist|warga_detail)\.php\?[a-z0-9=&]*$/', $kembali)) {
    $kembali = 'checklist.php';
}
$tanggal = bacaTanggal($_POST['tanggal'] ?? '');
$metode = $_POST['metode'] ?? '';
if (!$tanggal || $tanggal > date('Y-m-d') || !in_array($metode, METODE, true)) {
    pesan('gagal', 'Tanggal bayar tidak sah atau di masa depan.');
    ke($kembali);
}
try {
    $ids = catatPembayaran($k, array_filter((array) ($_POST['pilih'] ?? []), 'is_string'), $tanggal, $metode, wajibMasuk()['nama']);
} catch (DomainException $e) {
    pesan('gagal', $e->getMessage());
    ke($kembali);
}
if (count($ids) === 1) {
    pesan('sukses', 'Pembayaran dicatat dan masuk ke kas.');
    ke('pembayaran.php?id=' . $ids[0]);
}
pesan('sukses', 'Pembayaran ' . count($ids) . ' warga dicatat dan masuk ke kas.');
ke($kembali);
