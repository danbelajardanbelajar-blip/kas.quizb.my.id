<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
$kid = (int) $k['id'];
$w = baris('SELECT * FROM warga WHERE id = ? AND komunitas_id = ?', [(int) ($_GET['id'] ?? 0), $kid]) ?? berhenti(404, 'Warga tidak ditemukan.');
$sini = 'warga_detail.php?id=' . $w['id'];

if (dikirim()) {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'hapus') {
        if (nilai('SELECT COUNT(*) FROM pembayaran WHERE warga_id = ?', [$w['id']])) {
            pesan('gagal', 'Warga yang sudah pernah membayar tidak bisa dihapus. Isi "Terakhir ditagih" bila sudah pindah.');
            ke($sini);
        }
        q('DELETE FROM warga WHERE id = ?', [$w['id']]);
        pesan('sukses', $w['nama'] . ' dihapus.');
        ke('warga.php');
    }
    if ($aksi === 'link') {
        q('UPDATE warga SET token = ? WHERE id = ?', [token(), $w['id']]);
        pesan('sukses', 'Link pribadi diganti. Link lama tidak bisa dibuka lagi.');
        ke($sini);
    }
    $nama = teks('nama', 150);
    $waAsli = teks('no_wa', 30);
    $wa = rapikanWa($waAsli);
    $mulai = bacaBulan($_POST['mulai'] ?? '');
    $selesai = bacaBulan($_POST['selesai'] ?? '');
    if ($nama === '' || ($waAsli !== '' && $wa === '') || ($mulai && $selesai && $selesai < $mulai)) {
        pesan('gagal', 'Periksa lagi nama, nomor WA, dan urutan bulannya.');
        ke($sini);
    }
    $ini = date('Y-m-01');
    $tadinyaPindah = $w['selesai_bulan'] && $w['selesai_bulan'] < $ini;
    if ($tadinyaPindah && (!$selesai || $selesai >= $ini) && !$k['pro'] && jumlahAktif($kid) >= BATAS_GRATIS) {
        pesan('gagal', 'Paket gratis maksimal ' . BATAS_GRATIS . ' warga aktif.');
        ke($sini);
    }
    q('UPDATE warga SET nama = ?, nomor_rumah = ?, no_wa = ?, mulai_bulan = ?, selesai_bulan = ? WHERE id = ?',
        [$nama, teks('nomor_rumah', 50), $wa, $mulai, $selesai, $w['id']]);
    pesan('sukses', 'Data warga disimpan.');
    ke($sini);
}

$iuran = daftarIuran($kid);
$ini = date('Y-m-01');
$semua = belumBayar($w, $iuran, petaLunas($kid, (int) $w['id']), geserBulan($ini, 11));
$tunggak = array_values(array_filter($semua, fn($i) => $i['bulan'] <= $ini));
$riwayat = semua('SELECT * FROM pembayaran WHERE warga_id = ? ORDER BY tanggal DESC, id DESC', [$w['id']]);
$link = url('saya.php?t=' . $w['token']);
kepala($w['nama'], 'warga');
?>
<a class="kembali" href="warga.php"><?= ikon('kiri') ?>Semua warga</a>
<h1><?= h($w['nama']) ?> <small class="redup"><?= h($w['nomor_rumah']) ?></small></h1>
<form method="post" action="bayar.php" data-catat><?= csrf() ?><input type="hidden" name="kembali" value="<?= h($sini) ?>">
<section class="kartu"><h2>Belum dibayar</h2>
    <?php if (!$tunggak): ?><p><span class="lencana hijau">Lunas</span> Tidak ada tunggakan.</p><?php else:
        $w += ['item' => $tunggak, 'total' => array_sum(array_column($tunggak, 'nominal'))]; ?>
        <div class="kepala-kartu"><p class="angka merah"><?= rp($w['total']) ?></p><div class="aksi">
        <?php if ($w['no_wa']): ?><a class="tombol" target="_blank" rel="noopener" href="<?= h(tautanWa($w['no_wa'], pesanTagihan($k, $w))) ?>"><?= ikon('pesan') ?>Ingatkan lewat WA</a><?php endif ?>
        <button type="button" data-semua>Pilih semua tunggakan</button></div></div>
    <?php endif;
    $tampil = function (array $daftar, bool $tunggakan) use ($w) { ?>
        <div class="pilihan"><?php foreach ($daftar as $i): ?>
        <label class="centang"><input type="checkbox" name="pilih[]" value="<?= "{$w['id']}:{$i['iuran_id']}:" . substr($i['bulan'], 0, 7) ?>" data-nominal="<?= $i['nominal'] ?>"<?= $tunggakan ? ' data-tunggak' : '' ?>>
            <?= h($i['nama']) ?> <?= namaBulan($i['bulan'], true) ?> <span class="redup"><?= rp($i['nominal']) ?></span></label>
        <?php endforeach ?></div>
    <?php };
    $tampil($tunggak, true);
    if ($depan = array_filter($semua, fn($i) => $i['bulan'] > $ini)): ?>
        <details class="lipat"><summary>Bayar di muka<?= ikon('bawah') ?></summary><?php $tampil($depan, false) ?></details>
    <?php endif ?>
</section><?php bilahCatat() ?></form>

<section class="kartu"><h2>Riwayat pembayaran</h2>
    <?php if (!$riwayat): ?><?php hampa('buku', 'Belum ada pembayaran', 'Pembayaran yang dicatat akan muncul di sini.') ?><?php else: ?>
    <table><tbody><?php foreach ($riwayat as $r): ?><tr><td><a href="pembayaran.php?id=<?= $r['id'] ?>"><?= tgl($r['tanggal']) ?></a></td><td><?= h($r['metode']) ?></td><td class="kanan"><?= rp($r['total']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?>
</section>
<section class="kartu"><h2>Link pribadi</h2><p class="redup">Siapa pun yang memegang link ini bisa melihat tagihan dan riwayat <?= h($w['nama']) ?>. Kirim hanya ke orangnya.</p>
    <div class="salin"><input readonly value="<?= h($link) ?>" aria-label="Link pribadi"><button type="button" data-salin>Salin</button></div>
    <form method="post"><?= csrf() ?><button name="aksi" value="link" data-yakin="Ganti link? Link lama akan mati.">Ganti link</button></form></section>
<section class="kartu"><h2>Data warga</h2>
    <form method="post" class="isian"><?= csrf() ?>
        <label>Nama<input name="nama" required maxlength="150" value="<?= h($w['nama']) ?>"></label>
        <label>Nomor rumah<input name="nomor_rumah" maxlength="50" value="<?= h($w['nomor_rumah']) ?>"></label>
        <label>Nomor WA<input name="no_wa" inputmode="tel" maxlength="30" value="<?= h($w['no_wa']) ?>"></label>
        <label>Mulai ditagih<input type="month" name="mulai" pattern="20\d\d-\d\d" placeholder="2026-01" value="<?= substr($w['mulai_bulan'] ?? '', 0, 7) ?>"></label>
        <label>Terakhir ditagih<input type="month" name="selesai" pattern="20\d\d-\d\d" placeholder="2026-12" value="<?= substr($w['selesai_bulan'] ?? '', 0, 7) ?>"><small>Isi bila warga pindah. Tunggakan sampai bulan itu tetap tercatat.</small></label>
        <div class="lebar aksi"><button class="utama">Simpan data</button><button class="bahaya" name="aksi" value="hapus" formnovalidate data-yakin="Hapus warga ini?">Hapus warga</button></div>
    </form></section>
<?php kaki();
