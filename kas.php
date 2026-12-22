<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
$kid = (int) $k['id'];
$bulan = bacaBulan($_GET['bulan'] ?? '') ?? date('Y-m-01');
$sini = 'kas.php?bulan=' . substr($bulan, 0, 7);
$ubah = isset($_GET['id']) ? baris('SELECT * FROM kas WHERE id = ? AND komunitas_id = ? AND pembayaran_id IS NULL', [(int) $_GET['id'], $kid]) : null;

if (dikirim()) {
    $id = (int) ($_POST['id'] ?? 0);
    // Baris dari iuran hanya bisa diubah lewat bukti pembayarannya.
    if ($id && !nilai('SELECT 1 FROM kas WHERE id = ? AND komunitas_id = ? AND pembayaran_id IS NULL', [$id, $kid])) {
        berhenti(404, 'Catatan kas tidak ditemukan.');
    }
    if (($_POST['aksi'] ?? '') === 'hapus' && $id) {
        q('DELETE FROM kas WHERE id = ?', [$id]);
        pesan('sukses', 'Catatan kas dihapus.');
        ke($sini);
    }
    wajibBisaCatat($k);
    $tanggal = bacaTanggal($_POST['tanggal'] ?? '');
    $jenis = $_POST['jenis'] ?? '';
    $nominal = bacaRupiah($_POST['nominal'] ?? '');
    $ket = teks('keterangan', 250);
    $kat = teks('kategori', 60) ?: 'Lain-lain';
    if (!$tanggal || $tanggal > date('Y-m-d') || !in_array($jenis, ['masuk', 'keluar'], true) || !$nominal || $ket === '') {
        pesan('gagal', 'Periksa lagi tanggal, nominal, dan keterangannya. Tanggal tidak boleh di masa depan.');
        ke($sini);
    }
    if ($id) {
        q('UPDATE kas SET tanggal = ?, jenis = ?, kategori = ?, keterangan = ?, nominal = ? WHERE id = ?', [$tanggal, $jenis, $kat, $ket, $nominal, $id]);
    } else {
        q('INSERT INTO kas (komunitas_id, tanggal, jenis, kategori, keterangan, nominal, dicatat_oleh, dibuat) VALUES (?,?,?,?,?,?,?,?)',
            [$kid, $tanggal, $jenis, $kat, $ket, $nominal, wajibMasuk()['nama'], sekarang()]);
    }
    pesan('sukses', 'Catatan kas disimpan.');
    ke('kas.php?bulan=' . substr($tanggal, 0, 7));
}
$d = dataLaporan($k, $bulan, $bulan, false);
$kategori = semua('SELECT DISTINCT kategori FROM kas WHERE komunitas_id = ? AND pembayaran_id IS NULL', [$kid]);
$kategori = array_unique(array_merge(array_column($kategori, 'kategori'), ['Keamanan', 'Kebersihan', 'Perbaikan', 'Kegiatan', 'Sosial', 'Donasi']));
kepala('Kas', 'kas');
?>
<div class="judul"><h1>Kas</h1><button type="button" class="utama" data-modal="form"><?= ikon('tambah') ?>Tambah catatan</button></div>
<nav class="geser" aria-label="Pilih bulan"><a href="kas.php?bulan=<?= substr(geserBulan($bulan, -1), 0, 7) ?>" aria-label="<?= namaBulan(geserBulan($bulan, -1)) ?>"><?= ikon('kiri') ?></a><strong><?= namaBulan($bulan) ?></strong><a href="kas.php?bulan=<?= substr(geserBulan($bulan, 1), 0, 7) ?>" aria-label="<?= namaBulan(geserBulan($bulan, 1)) ?>"><?= ikon('kanan') ?></a></nav>
<dl class="ringkas"><div><dt>Saldo awal</dt><dd><?= rp($d['awal']) ?></dd></div><div><dt>Masuk</dt><dd class="masuk"><?= rp($d['total_masuk']) ?></dd></div><div><dt>Keluar</dt><dd class="keluar"><?= rp($d['total_keluar']) ?></dd></div><div><dt>Saldo akhir</dt><dd><?= rp($d['akhir']) ?></dd></div></dl>
<section class="kartu"><?php if (!$d['rows']): ?><?php hampa('buku', 'Belum ada catatan di bulan ini', 'Iuran warga masuk otomatis dari checklist.') ?><?php else: ?>
<table class="catatan-kas"><thead><tr><th>Tgl</th><th>Keterangan</th><th class="kanan">Nominal</th><th></th></tr></thead><tbody>
<?php foreach (array_reverse($d['rows']) as $r): ?><tr><td class="redup"><?= (int) substr($r['tanggal'], 8) ?></td><td><?= h($r['keterangan']) ?><br><small class="redup"><?= h($r['kategori']) ?> · <?= h($r['dicatat_oleh']) ?></small></td>
<td class="kanan <?= $r['jenis'] ?>"><?= $r['jenis'] === 'masuk' ? '+' : '−' ?><?= rp($r['nominal']) ?></td>
<td class="kanan"><a href="<?= $r['pembayaran_id'] ? 'pembayaran.php?id=' . $r['pembayaran_id'] : h("$sini&id={$r['id']}") ?>"><?= $r['pembayaran_id'] ? 'Bukti' : 'Ubah' ?></a></td></tr><?php endforeach ?>
</tbody></table><?php endif ?></section>
<?php modalBuka('form', $ubah ? 'Ubah catatan kas' : 'Tambah catatan kas', $ubah ? $sini : '') ?>
<p class="redup">Iuran warga masuk otomatis dari checklist. Catat di sini pengeluaran dan pemasukan lain.</p>
<form method="post" action="<?= h($sini) ?>" class="isian"><?= csrf() ?><input type="hidden" name="id" value="<?= $ubah['id'] ?? '' ?>">
    <label>Jenis<select name="jenis" autofocus><option value="keluar">Uang keluar</option><option value="masuk"<?= ($ubah['jenis'] ?? '') === 'masuk' ? ' selected' : '' ?>>Uang masuk</option></select></label>
    <label>Nominal<input name="nominal" required inputmode="numeric" data-rupiah value="<?= $ubah ? number_format((int) $ubah['nominal'], 0, ',', '.') : '' ?>"></label>
    <label>Tanggal<input type="date" name="tanggal" required max="<?= date('Y-m-d') ?>" value="<?= $ubah['tanggal'] ?? date('Y-m-d') ?>"></label>
    <label>Kategori<input name="kategori" list="kategori" maxlength="60" value="<?= h($ubah['kategori'] ?? '') ?>"><datalist id="kategori"><?php foreach ($kategori as $x): ?><option><?= h($x) ?></option><?php endforeach ?></datalist></label>
    <label class="lebar">Keterangan<input name="keterangan" required maxlength="250" placeholder="Beli lampu jalan 3 buah" value="<?= h($ubah['keterangan'] ?? '') ?>"><small>Terlihat di link transparansi.</small></label>
    <div class="lebar aksi"><button class="utama">Simpan catatan</button><button type="button" data-tutup>Batal</button><?php if ($ubah): ?><button class="bahaya" name="aksi" value="hapus" formnovalidate data-yakin="Hapus catatan kas ini?">Hapus catatan</button><?php endif ?></div>
</form>
<?php modalTutup() ?>
<?php kaki();
