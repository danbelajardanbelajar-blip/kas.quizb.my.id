<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$u = wajibMasuk();
$k = baris('SELECT * FROM komunitas WHERE pemilik_id = ?', [$u['id']]);
if (!$k && !isset($_GET['baru'])) {
    berhenti(403, 'Halaman ini hanya untuk pemilik akun.');
}
if (dikirim()) {
    if ($k && ($_POST['aksi'] ?? '') === 'link') {
        q('UPDATE komunitas SET token = ? WHERE id = ?', [token(), $k['id']]);
        pesan('sukses', 'Link transparansi diganti. Link lama tidak bisa dibuka lagi.');
        ke('pengaturan.php');
    }
    $nama = teks('nama', 150);
    $saldoTeks = teks('saldo_awal', 20);
    if ($nama === '' || (!bacaRupiah($saldoTeks) && !in_array($saldoTeks, ['', '0'], true))) {
        pesan('gagal', 'Nama harus diisi dan saldo awal harus berupa angka.');
        ke('pengaturan.php' . ($k ? '' : '?baru=1'));
    }
    $isi = [$nama, teks('alamat', 255), teks('bendahara', 150), teks('info_bayar', 500), bacaRupiah($saldoTeks)];
    if ($k) {
        q('UPDATE komunitas SET nama = ?, alamat = ?, bendahara = ?, info_bayar = ?, saldo_awal = ?, pesan_wa = ?, publik = ? WHERE id = ?',
            [...$isi, teks('pesan_wa', 2000), isset($_POST['publik']) ? 1 : 0, $k['id']]);
        pesan('sukses', 'Pengaturan disimpan.');
        ke('pengaturan.php');
    }
    q('INSERT INTO komunitas (nama, alamat, bendahara, info_bayar, saldo_awal, pemilik_id, token, dibuat) VALUES (?,?,?,?,?,?,?,?)', [...$isi, $u['id'], token(), sekarang()]);
    $_SESSION['kid'] = (int) db()->lastInsertId();
    ke('dashboard.php');
}
kepala($k ? 'Pengaturan' : 'Buat kas', $k ? 'pengaturan' : 'baru');
?>
<h1><?= $k ? 'Pengaturan' : 'Buat kas warga' ?></h1>
<section class="kartu"><form method="post" class="isian"><?= csrf() ?>
    <label>Nama RT, RW, atau paguyuban<input name="nama" required maxlength="150" placeholder="RT 03 RW 05 Griya Asri" value="<?= h($k['nama'] ?? '') ?>"></label>
    <label>Saldo kas awal<input name="saldo_awal" inputmode="numeric" data-rupiah value="<?= number_format((int) ($k['saldo_awal'] ?? 0), 0, ',', '.') ?>"><small>Uang yang sudah ada sebelum memakai <?= APP_NAMA ?>.</small></label>
    <label>Nama bendahara<input name="bendahara" maxlength="150" value="<?= h($k['bendahara'] ?? $u['nama']) ?>"></label>
    <label>Alamat (boleh kosong)<input name="alamat" maxlength="255" value="<?= h($k['alamat'] ?? '') ?>"></label>
    <label class="lebar">Cara warga membayar<textarea name="info_bayar" rows="2" maxlength="500" placeholder="Transfer BCA a.n. Budi, atau tunai ke rumah A-1"><?= h($k['info_bayar'] ?? '') ?></textarea><small>Tampil di pengingat WA dan link pribadi warga.</small></label>
    <?php if ($k): ?>
    <label class="lebar">Pesan pengingat WA<textarea name="pesan_wa" rows="11" maxlength="2000"><?= h($k['pesan_wa'] ?: PESAN_WA_BAWAAN) ?></textarea><small>Terisi otomatis: {nama} {komunitas} {rincian} {total} {info_bayar} {link}</small></label>
    <label class="centang lebar"><input type="checkbox" name="publik" <?= $k['publik'] ? 'checked' : '' ?>> Link transparansi kas bisa dibuka warga</label>
    <?php endif ?>
    <div class="lebar aksi"><button class="utama"><?= $k ? 'Simpan pengaturan' : 'Buat kas' ?></button></div></form></section>
<?php if ($k): ?><section class="kartu"><h2>Ganti link transparansi</h2><p class="redup">Pakai bila link lama tersebar ke orang yang tidak semestinya.</p><form method="post"><?= csrf() ?><button name="aksi" value="link" data-yakin="Ganti link? Link lama akan mati.">Ganti link</button></form></section><?php endif;
kaki();
