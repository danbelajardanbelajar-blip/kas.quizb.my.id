<?php
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/tagihan.php';
require __DIR__ . '/includes/layout.php';
$k = komunitas();
$kid = (int) $k['id'];
$iuran = daftarIuran($kid);
$ubah = $iuran[(int) ($_GET['id'] ?? 0)] ?? null;

if (dikirim()) {
    wajibBisaCatat($k);
    $id = (int) ($_POST['id'] ?? 0);
    if ($id && !isset($iuran[$id])) {
        berhenti(404, 'Iuran tidak ditemukan.');
    }
    if (($_POST['aksi'] ?? '') === 'hapus') {
        if (nilai('SELECT COUNT(*) FROM pembayaran_item WHERE iuran_id = ?', [$id])) {
            pesan('gagal', 'Iuran yang sudah pernah dibayar tidak bisa dihapus. Isi bulan berakhirnya saja.');
        } else {
            q('DELETE FROM iuran WHERE id = ?', [$id]);
            pesan('sukses', 'Iuran dihapus.');
        }
        ke('iuran.php');
    }
    $nama = teks('nama', 100);
    $nominal = bacaRupiah($_POST['nominal'] ?? '');
    $mulai = bacaBulan($_POST['mulai'] ?? '');
    $selesai = isset($_POST['sekali']) ? $mulai : bacaBulan($_POST['selesai'] ?? '');
    $tarifDari = $id ? bacaBulan($_POST['tarif_dari'] ?? '') : $mulai;
    if ($nama === '' || !$nominal || !$mulai || !$tarifDari || ($selesai && $selesai < $mulai)) {
        pesan('gagal', 'Periksa lagi: nama, nominal, dan bulan mulai harus terisi, dan bulan berakhir tidak boleh sebelum mulai.');
        ke('iuran.php' . ($id ? "?id=$id" : ''));
    }
    $warga = array_column(semuaWarga($kid), 'id');
    $ikut = array_map('intval', (array) ($_POST['ikut'] ?? []));
    transaksi(function () use ($id, $kid, $nama, $nominal, $mulai, $selesai, $tarifDari, $warga, $ikut, $iuran) {
        if ($id) {
            q('UPDATE iuran SET nama = ?, mulai_bulan = ?, selesai_bulan = ? WHERE id = ?', [$nama, $mulai, $selesai, $id]);
            if (tarif($iuran[$id], $tarifDari) !== $nominal) {
                q('DELETE FROM iuran_tarif WHERE iuran_id = ? AND berlaku_dari >= ?', [$id, $tarifDari]);
                q('INSERT INTO iuran_tarif (iuran_id, berlaku_dari, nominal) VALUES (?,?,?)', [$id, $tarifDari, $nominal]);
            }
            q('DELETE FROM iuran_bebas WHERE iuran_id = ?', [$id]);
            foreach (array_diff($warga, $ikut) as $w) {
                q('INSERT INTO iuran_bebas (iuran_id, warga_id) VALUES (?,?)', [$id, $w]);
            }
        } else {
            q('INSERT INTO iuran (komunitas_id, nama, mulai_bulan, selesai_bulan, dibuat) VALUES (?,?,?,?,?)', [$kid, $nama, $mulai, $selesai, sekarang()]);
            q('INSERT INTO iuran_tarif (iuran_id, berlaku_dari, nominal) VALUES (?,?,?)', [(int) db()->lastInsertId(), $mulai, $nominal]);
        }
    });
    pesan('sukses', 'Iuran disimpan.');
    ke('iuran.php');
}

kepala('Iuran', 'iuran');
?>
<div class="judul"><h1>Jenis iuran</h1><button type="button" class="utama" data-modal="form"><?= ikon('tambah') ?>Tambah iuran</button></div>
<?php if (!$iuran): ?><section class="kartu"><?php hampa('daftar', 'Belum ada iuran', 'Buat jenis iuran pertama, misalnya Keamanan atau Kebersihan.', '<button type="button" class="utama" data-modal="form">Tambah iuran</button>') ?></section><?php else: ?>
<section class="kartu"><table class="jenis-iuran">
    <thead><tr><th>Iuran</th><th class="kanan">Nominal</th><th>Periode</th><th></th></tr></thead><tbody>
    <?php foreach ($iuran as $i): $sekali = $i['mulai_bulan'] === $i['selesai_bulan']; ?>
    <tr><td><strong><?= h($i['nama']) ?></strong><?php if ($i['bebas']): ?><br><small class="redup"><?= count($i['bebas']) ?> warga bebas iuran</small><?php endif ?></td>
        <td class="kanan"><?= rp(tarif($i, date('Y-m-01'))) ?></td>
        <td><?= $sekali ? 'Sekali, ' . namaBulan($i['mulai_bulan']) : 'Bulanan sejak ' . namaBulan($i['mulai_bulan']) . ($i['selesai_bulan'] ? ' sampai ' . namaBulan($i['selesai_bulan']) : '') ?></td>
        <td class="kanan"><a class="tombol kecil" href="iuran.php?id=<?= $i['id'] ?>">Ubah</a></td></tr>
    <?php endforeach ?></tbody></table></section>
<?php endif ?>
<?php modalBuka('form', $ubah ? 'Ubah ' . $ubah['nama'] : 'Tambah iuran', $ubah ? 'iuran.php' : '') ?>
    <form method="post" class="isian"><?= csrf() ?><input type="hidden" name="id" value="<?= $ubah['id'] ?? '' ?>">
        <label>Nama iuran<input name="nama" autofocus required maxlength="100" placeholder="Keamanan" value="<?= h($ubah['nama'] ?? '') ?>"></label>
        <label>Nominal per bulan<input name="nominal" required inputmode="numeric" data-rupiah placeholder="50.000" value="<?= $ubah ? number_format(tarif($ubah, date('Y-m-01')), 0, ',', '.') : '' ?>"></label>
        <?php if ($ubah): ?>
        <label>Nominal ini berlaku mulai<input type="month" name="tarif_dari" required pattern="20\d\d-\d\d" placeholder="2026-01" value="<?= date('Y-m') ?>"><small>Tunggakan sebelum bulan ini tetap memakai nominal lama.</small></label>
        <?php endif ?>
        <label>Mulai ditagih<input type="month" name="mulai" required pattern="20\d\d-\d\d" placeholder="2026-01" value="<?= substr($ubah['mulai_bulan'] ?? date('Y-m'), 0, 7) ?>"></label>
        <label>Berakhir (boleh kosong)<input type="month" name="selesai" pattern="20\d\d-\d\d" placeholder="2026-12" value="<?= substr($ubah['selesai_bulan'] ?? '', 0, 7) ?>"></label>
        <label class="centang"><input type="checkbox" name="sekali" <?= $ubah && $ubah['mulai_bulan'] === $ubah['selesai_bulan'] ? 'checked' : '' ?>> Hanya sekali, misalnya iuran 17 Agustus</label>
        <?php if ($ubah && ($warga = semuaWarga($kid))): ?>
        <fieldset class="lebar"><legend>Warga yang ikut iuran ini</legend><small>Hapus centang untuk warga yang dibebaskan.</small>
            <div class="pilihan"><?php foreach ($warga as $w): ?>
            <label class="centang"><input type="checkbox" name="ikut[]" value="<?= $w['id'] ?>" <?= isset($ubah['bebas'][$w['id']]) ? '' : 'checked' ?>> <?= h(trim($w['nomor_rumah'] . ' ' . $w['nama'])) ?></label>
            <?php endforeach ?></div></fieldset>
        <?php endif ?>
        <div class="lebar aksi"><button class="utama">Simpan iuran</button>
        <button type="button" data-tutup>Batal</button><?php if ($ubah): ?><button class="bahaya" name="aksi" value="hapus" formnovalidate data-yakin="Hapus iuran ini?">Hapus iuran</button><?php endif ?></div>
    </form>
<?php modalTutup() ?>
<?php kaki();
